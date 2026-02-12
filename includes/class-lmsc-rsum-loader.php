<?php
/**
 * Plugin Loader Class
 *
 * Manages WordPress hooks and filters registration.
 *
 * @package LMSCRSUMRedirection
 * @since   3.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Loader
 *
 * Maintains lists of all hooks registered with WordPress.
 *
 * @since 3.0.0
 */
class LMSC_RSUM_Loader {

    /**
     * Actions registered with WordPress.
     *
     * @since  3.0.0
     * @access protected
     * @var    array<int, array<string, mixed>>
     */
    protected array $actions = [];

    /**
     * Filters registered with WordPress.
     *
     * @since  3.0.0
     * @access protected
     * @var    array<int, array<string, mixed>>
     */
    protected array $filters = [];

    /**
     * Add a new action to the collection.
     *
     * @since 3.0.0
     *
     * @param string   $hook          The name of the WordPress action.
     * @param object   $component     Reference to the instance of the object.
     * @param string   $callback      The name of the function.
     * @param int      $priority      The priority at which the function should fire.
     * @param int      $accepted_args The number of arguments.
     * @return void
     */
    public function add_action( 
        string $hook, 
        object $component, 
        string $callback, 
        int $priority = 10, 
        int $accepted_args = 1 
    ): void {
        $this->actions = $this->add( $this->actions, $hook, $component, $callback, $priority, $accepted_args );
    }

    /**
     * Add a new filter to the collection.
     *
     * @since 3.0.0
     *
     * @param string   $hook          The name of the WordPress filter.
     * @param object   $component     Reference to the instance of the object.
     * @param string   $callback      The name of the function.
     * @param int      $priority      The priority at which the function should fire.
     * @param int      $accepted_args The number of arguments.
     * @return void
     */
    public function add_filter( 
        string $hook, 
        object $component, 
        string $callback, 
        int $priority = 10, 
        int $accepted_args = 1 
    ): void {
        $this->filters = $this->add( $this->filters, $hook, $component, $callback, $priority, $accepted_args );
    }

    /**
     * Utility function for registering hooks.
     *
     * @since  3.0.0
     * @access private
     *
     * @param array<int, array<string, mixed>> $hooks         The collection of hooks.
     * @param string                           $hook          The name of the WordPress hook.
     * @param object                           $component     Reference to the instance of the object.
     * @param string                           $callback      The name of the function.
     * @param int                              $priority      The priority.
     * @param int                              $accepted_args The number of arguments.
     * @return array<int, array<string, mixed>> The updated collection of hooks.
     */
    private function add( 
        array $hooks, 
        string $hook, 
        object $component, 
        string $callback, 
        int $priority, 
        int $accepted_args 
    ): array {
        $hooks[] = [
            'hook'          => $hook,
            'component'     => $component,
            'callback'      => $callback,
            'priority'      => $priority,
            'accepted_args' => $accepted_args,
        ];

        return $hooks;
    }

    /**
     * Register all filters and actions with WordPress.
     *
     * @since 3.0.0
     * @return void
     */
    public function run(): void {
        foreach ( $this->filters as $hook ) {
            add_filter(
                $hook['hook'],
                [ $hook['component'], $hook['callback'] ],
                $hook['priority'],
                $hook['accepted_args']
            );
        }

        foreach ( $this->actions as $hook ) {
            add_action(
                $hook['hook'],
                [ $hook['component'], $hook['callback'] ],
                $hook['priority'],
                $hook['accepted_args']
            );
        }
    }
}
