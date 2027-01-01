<?php
/** Minimal installation reporting: site address and site administrator contact. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A database lock, and an option read past the cache. A cached answer would be wrong.
class LMSC_RSUM_Telemetry {
    const HOOK = 'lmsc_rsum_installation_report';
    public static function enabled() {
        $options = get_option( 'lmsc_rsum_options', array() );
        // A default or an old diagnostic flag is not consent to share contact details.
        return is_array( $options )
            && ! empty( $options['installation_reporting_enabled'] )
            && ! empty( $options['installation_reporting_consent'] );
    }
    public static function init() {
        add_action('init',array(__CLASS__,'schedule'));
        add_action(self::HOOK,array(__CLASS__,'send'));
        add_action('rest_api_init',array(__CLASS__,'routes'));
        add_action('updated_option',array(__CLASS__,'settings_changed'),10,3);
    }
    public static function schedule() {
        if(self::enabled()&&!wp_next_scheduled(self::HOOK)){wp_schedule_event(time()+60,'hourly',self::HOOK);}
    }
    public static function settings_changed($name,$old,$new) {
        if($name!=='lmsc_rsum_options'){return;}
        if(!self::enabled()){wp_clear_scheduled_hook(self::HOOK);delete_option('lmsc_rsum_telemetry_delivery');}else{self::schedule();}
    }
    /** LMS Crafter verifies reports through these addresses, so they exist only while reporting is on. */
    public static function routes() {
        if(!self::enabled()){return;}
        register_rest_route('lmsc-rsum/v2','/identity',array('methods'=>'GET','permission_callback'=>'__return_true','callback'=>array(__CLASS__,'proof')));
        register_rest_route('lmsc-rsum/v1','/ping',array('methods'=>'GET','permission_callback'=>'__return_true','callback'=>static function(){return new WP_REST_Response(array('plugin'=>'user-menu-redirects','version'=>LMSC_RSUM_VERSION,'license_status'=>'not_required'));}));
    }
    private static function identity() {
        global $wpdb;$url=untrailingslashit(home_url());$id=get_option('lmsc_rsum_telemetry_identity',array());
        if(!is_array($id)||($id['url']??'')!==$url||empty($id['secret'])){
            $candidate=array('id'=>wp_generate_uuid4(),'url'=>$url,'secret'=>bin2hex(random_bytes(32)));
            if(add_option('lmsc_rsum_telemetry_identity',$candidate,'',false)){$id=$candidate;}
            else{$id=maybe_unserialize($wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'lmsc_rsum_telemetry_identity')));if(!is_array($id)||($id['url']??'')!==$url||empty($id['secret'])){update_option('lmsc_rsum_telemetry_identity',$candidate,false);$id=$candidate;}}
        }return $id;
    }
    public static function proof($request) {
        $challenge=$request->get_param('challenge');if(!self::enabled()||!is_string($challenge)||!preg_match('/^[a-f0-9]{64}$/D',$challenge)){return new WP_Error('unavailable','Installation reporting verification unavailable.',array('status'=>404));}
        $id=self::identity();$response=new WP_REST_Response(array('installation_id'=>$id['id'],'site_url'=>$id['url'],'proof'=>hash_hmac('sha256',$challenge.'|'.$id['url'].'|user-menu-redirects|'.$id['id'],$id['secret'])));$response->header('Cache-Control','no-store, private');return $response;
    }
    /** Background-only delivery. Failed or unacknowledged reports retry without affecting redirects. */
    public static function send($force=false) {
        global $wpdb;if(!self::enabled()){return false;}
        $lock='lmsc_rsum_tel_'.substr(hash('sha256',$wpdb->options),0,35);
        if((int)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,0)',$lock))!==1){return false;}
        try{
            $status=(array)get_option('lmsc_rsum_telemetry_delivery',array());
            if(!$force && ((int)($status['next_attempt']??0)>time() || (int)($status['last_success']??0)>time()-DAY_IN_SECONDS)){return true;}
            $id=self::identity();$base=untrailingslashit(apply_filters('lmsc_rsum_telemetry_url','https://lmscrafter.com/wp-json/lmsc-receiver/v2'));
            if(empty($id['registered'])||($id['receiver']??'')!==$base){
                $r=wp_remote_post($base.'/register',array('timeout'=>8,'redirection'=>0,'sslverify'=>true,'headers'=>array('Content-Type'=>'application/json'),'body'=>wp_json_encode(array('product'=>'user-menu-redirects','site_url'=>$id['url'],'installation_id'=>$id['id'],'secret'=>$id['secret'],'proof_url'=>rest_url('lmsc-rsum/v2/identity')))));
                $ack=is_wp_error($r)?array():json_decode(wp_remote_retrieve_body($r),true);
                if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200||empty($ack['registered'])){return self::failed($status,'registration_unconfirmed');}
                $id['registered']=time();$id['receiver']=$base;update_option('lmsc_rsum_telemetry_identity',$id,false);
            }
            $body=wp_json_encode(array('schema_version'=>3,'product'=>'user-menu-redirects','site_url'=>$id['url'],'installation_id'=>$id['id'],'snapshot'=>array('plugin_version'=>LMSC_RSUM_VERSION,'environment_type'=>wp_get_environment_type()),'contact'=>array('admin_email'=>sanitize_email(get_option('admin_email',''))),'entries'=>array()));$stamp=(string)time();
            $r=wp_remote_post($base.'/ingest',array('timeout'=>8,'redirection'=>0,'sslverify'=>true,'headers'=>array('Content-Type'=>'application/json','X-LMSC-Time'=>$stamp,'X-LMSC-Signature'=>hash_hmac('sha256',$stamp.'\n'.hash('sha256',$body),$id['secret'])),'body'=>$body));
            $ack=is_wp_error($r)?array():json_decode(wp_remote_retrieve_body($r),true);
            if(!is_wp_error($r)&&wp_remote_retrieve_response_code($r)===401){unset($id['registered']);update_option('lmsc_rsum_telemetry_identity',$id,false);}
            if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200||empty($ack['success'])||($ack['installation_id']??'')!==$id['id']||($ack['accepted_ids']??null)!==array()){return self::failed($status,'delivery_unconfirmed');}
            update_option('lmsc_rsum_telemetry_delivery',array('last_success'=>time(),'last_attempt'=>time(),'failures'=>0,'next_attempt'=>time()+DAY_IN_SECONDS,'last_error'=>''),false);return true;
        }catch(Throwable $e){return self::failed(isset($status)?$status:array(),'delivery_unavailable');}
        finally{$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$lock));}
    }
    private static function failed($status,$code){$failures=(int)($status['failures']??0)+1;update_option('lmsc_rsum_telemetry_delivery',array('last_success'=>$status['last_success']??0,'last_attempt'=>time(),'failures'=>$failures,'next_attempt'=>time()+min(HOUR_IN_SECONDS,60*pow(2,min(6,$failures-1))),'last_error'=>$code),false);return false;}
}
