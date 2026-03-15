<?php
/**
 * Remote Error Reporter for Login Logout Menu & Redirect.
 *
 * Catches plugin errors, detects conflicts, and sends diagnostic reports
 * plus daily heartbeat pings to lmscrafter.com.
 *
 * @package LMSCrafter_User_Menu_Redirects
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LMSC_RSUM_Error_Reporter {

	const RECEIVER_URL   = 'https://lmscrafter.com/wp-json/lmsc-receiver/v1/report';
	const HEARTBEAT_URL  = 'https://lmscrafter.com/wp-json/lmsc-receiver/v1/heartbeat';
	const PRODUCT        = 'user-menu-redirects';
	const CRON_HOOK      = 'lmsc_rsum_send_error_report';
	const HB_CRON_HOOK   = 'lmsc_rsum_heartbeat';
	const QUEUE_KEY      = 'lmsc_rsum_error_queue';
	const RATE_KEY       = 'lmsc_rsum_last_report_sent';
	const HASH_OPT       = 'lmsc_rsum_sent_error_hashes';

	private $registered = false;
	private $previous_handler = null;

	/**
	 * Initialize — only if opted in via settings.
	 */
	public function init() {
		$options = get_option( 'lmsc_rsum_options', array() );
		if ( empty( $options['enable_diagnostics'] ) ) {
			return;
		}

		if ( $this->registered ) {
			return;
		}
		$this->registered = true;

		// Error handlers.
		$this->previous_handler = set_error_handler( array( $this, 'handle_error' ) );
		register_shutdown_function( array( $this, 'handle_shutdown' ) );

		// Hourly error report cron.
		add_action( self::CRON_HOOK, array( $this, 'maybe_send_report' ) );
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time(), 'hourly', self::CRON_HOOK );
		}

		// Daily heartbeat cron.
		add_action( self::HB_CRON_HOOK, array( $this, 'send_heartbeat' ) );
		if ( ! wp_next_scheduled( self::HB_CRON_HOOK ) ) {
			wp_schedule_event( time(), 'daily', self::HB_CRON_HOOK );
		}

		// Immediate heartbeat on first run.
		if ( ! get_transient( 'lmsc_rsum_heartbeat_sent' ) ) {
			$this->send_heartbeat();
			set_transient( 'lmsc_rsum_heartbeat_sent', 1, DAY_IN_SECONDS );
		}
	}

	/* ── Error Handling ─────────────────────────────────── */

	public function handle_error( $errno, $errstr, $errfile, $errline ) {
		if ( strpos( $errfile, 'lmscrafter-user-menu-redirects' ) === false
			&& strpos( $errfile, 'lmsc-rsum' ) === false
			&& strpos( $errfile, 'class-lmsc-rsum' ) === false ) {
			if ( $this->previous_handler ) {
				return call_user_func( $this->previous_handler, $errno, $errstr, $errfile, $errline );
			}
			return false;
		}

		$skip = array( E_NOTICE, E_DEPRECATED, E_STRICT, E_USER_NOTICE, E_USER_DEPRECATED );
		if ( in_array( $errno, $skip, true ) ) {
			if ( $this->previous_handler ) {
				return call_user_func( $this->previous_handler, $errno, $errstr, $errfile, $errline );
			}
			return false;
		}

		$this->queue_error( array(
			'type'    => $this->error_label( $errno ),
			'message' => $errstr,
			'file'    => basename( $errfile ),
			'line'    => $errline,
			'count'   => 1,
		) );

		if ( $this->previous_handler ) {
			return call_user_func( $this->previous_handler, $errno, $errstr, $errfile, $errline );
		}
		return false;
	}

	public function handle_shutdown() {
		$error = error_get_last();
		if ( ! $error || ! in_array( $error['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR ), true ) ) {
			return;
		}
		if ( strpos( $error['file'], 'lmscrafter-user-menu-redirects' ) === false
			&& strpos( $error['file'], 'lmsc-rsum' ) === false
			&& strpos( $error['file'], 'class-lmsc-rsum' ) === false ) {
			return;
		}

		$this->queue_error( array(
			'type'    => 'E_FATAL',
			'message' => $error['message'],
			'file'    => basename( $error['file'] ),
			'line'    => $error['line'],
			'count'   => 1,
		) );
		$this->maybe_send_report( true );
	}

	/* ── Queue ──────────────────────────────────────────── */

	private function queue_error( $error ) {
		$hash = md5( $error['type'] . $error['message'] . $error['file'] . $error['line'] );
		$error['hash'] = $hash;

		$sent = get_option( self::HASH_OPT, array() );
		if ( in_array( $hash, $sent, true ) ) {
			return;
		}

		$queue = get_transient( self::QUEUE_KEY );
		if ( ! is_array( $queue ) ) {
			$queue = array();
		}

		foreach ( $queue as &$e ) {
			if ( isset( $e['hash'] ) && $e['hash'] === $hash ) {
				$e['count'] = ( $e['count'] ?? 1 ) + 1;
				set_transient( self::QUEUE_KEY, $queue, DAY_IN_SECONDS );
				return;
			}
		}
		unset( $e );

		$queue[] = $error;
		if ( count( $queue ) > 50 ) {
			$queue = array_slice( $queue, -50 );
		}
		set_transient( self::QUEUE_KEY, $queue, DAY_IN_SECONDS );
	}

	/* ── Send Report ────────────────────────────────────── */

	public function maybe_send_report( $force = false ) {
		$queue = get_transient( self::QUEUE_KEY );
		if ( empty( $queue ) || ! is_array( $queue ) ) {
			return;
		}
		if ( ! $force && get_transient( self::RATE_KEY ) ) {
			return;
		}

		$env     = $this->get_env();
		$payload = array_merge( $env, array(
			'errors'    => $queue,
			'timestamp' => current_time( 'mysql' ),
		) );

		$success = $this->post( self::RECEIVER_URL, $payload );

		if ( $success ) {
			$sent = get_option( self::HASH_OPT, array() );
			foreach ( $queue as $e ) {
				if ( ! empty( $e['hash'] ) ) {
					$sent[] = $e['hash'];
				}
			}
			update_option( self::HASH_OPT, array_slice( $sent, -500 ), false );
			delete_transient( self::QUEUE_KEY );
			set_transient( self::RATE_KEY, 1, HOUR_IN_SECONDS );
		}
	}

	/* ── Heartbeat ──────────────────────────────────────── */

	public function send_heartbeat() {
		try {
			$this->post( self::HEARTBEAT_URL, $this->get_env() );
		} catch ( \Exception $e ) {
			// Silent.
		}
	}

	/* ── Environment ────────────────────────────────────── */

	private function get_env() {
		$theme   = wp_get_theme();
		$plugins = array_map( function ( $p ) {
			return explode( '/', $p )[0];
		}, get_option( 'active_plugins', array() ) );

		return array(
			'product'        => self::PRODUCT,
			'license_key'    => '',
			'site_url'       => home_url(),
			'admin_email'    => get_option( 'admin_email', '' ),
			'plugin_version' => defined( 'LMSC_RSUM_VERSION' ) ? LMSC_RSUM_VERSION : 'unknown',
			'wp_version'     => get_bloginfo( 'version' ),
			'php_version'    => phpversion(),
			'ld_version'     => defined( 'LEARNDASH_VERSION' ) ? LEARNDASH_VERSION : 'not_active',
			'active_theme'   => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
			'active_plugins' => $plugins,
			'multisite'      => is_multisite(),
		);
	}

	/* ── HTTP ───────────────────────────────────────────── */

	private function post( $url, $payload ) {
		try {
			$identity = ! empty( $payload['license_key'] ) ? $payload['license_key'] : home_url();
			$token    = hash( 'sha256', $identity . 'lmsc_error_reporter_salt_2026' );

			$response = wp_remote_post( $url, array(
				'timeout'   => 5,
				'blocking'  => true,
				'headers'   => array(
					'Content-Type' => 'application/json',
					'X-LMSC-Token' => $token,
				),
				'body'      => wp_json_encode( $payload ),
				'sslverify' => true,
			) );

			if ( is_wp_error( $response ) ) {
				return false;
			}
			$code = wp_remote_retrieve_response_code( $response );
			return ( $code >= 200 && $code < 300 );
		} catch ( \Exception $e ) {
			return false;
		}
	}

	/* ── Helpers ─────────────────────────────────────────── */

	private function error_label( $errno ) {
		$map = array(
			E_ERROR => 'E_ERROR', E_WARNING => 'E_WARNING', E_NOTICE => 'E_NOTICE',
			E_DEPRECATED => 'E_DEPRECATED', E_USER_ERROR => 'E_USER_ERROR',
			E_USER_WARNING => 'E_USER_WARNING', E_STRICT => 'E_STRICT',
		);
		return isset( $map[ $errno ] ) ? $map[ $errno ] : 'E_UNKNOWN';
	}

	/* ── Cleanup ─────────────────────────────────────────── */

	public static function cleanup() {
		delete_transient( self::QUEUE_KEY );
		delete_transient( self::RATE_KEY );
		delete_transient( 'lmsc_rsum_heartbeat_sent' );
		delete_option( self::HASH_OPT );

		$ts = wp_next_scheduled( self::CRON_HOOK );
		if ( $ts ) { wp_unschedule_event( $ts, self::CRON_HOOK ); }

		$hb = wp_next_scheduled( self::HB_CRON_HOOK );
		if ( $hb ) { wp_unschedule_event( $hb, self::HB_CRON_HOOK ); }
	}
}
