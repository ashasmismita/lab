<?php
if ( ! defined('ABSPATH') ) exit;
// Twilio OTP skeleton: send OTP and verify
add_action('rest_api_init', function(){
    register_rest_route('labmarket/v1','/otp/send', ['methods'=>'POST','callback'=>'labmarket_send_otp','permission_callback'=>function(){return true;}]);
    register_rest_route('labmarket/v1','/otp/verify', ['methods'=>'POST','callback'=>'labmarket_verify_otp','permission_callback'=>function(){return true;}]);
});

function labmarket_get_twilio_creds(){
    return ['sid'=>get_option('lab_twilio_sid'), 'token'=>get_option('lab_twilio_token'), 'from'=>get_option('lab_twilio_from')];
}

// Note: This requires Twilio PHP SDK ideally. Here we use wp_remote_post to Twilio API (simple example).
function labmarket_send_otp($request){
    $params = $request->get_json_params();
    $phone = preg_replace('/\D+/', '', $params['phone'] ?? '');
    if (!$phone) return new WP_Error('no_phone','Phone required', ['status'=>400]);
    $otp = rand(100000,999999);
    // Store OTP in transient for 10 minutes keyed by phone
    set_transient('lab_otp_'. $phone, $otp, 10 * MINUTE_IN_SECONDS);
    // Send via Twilio REST API if creds set (skeleton)
    $creds = labmarket_get_twilio_creds();
    if (empty($creds['sid']) || empty($creds['token'])) return rest_ensure_response(['status'=>'otp_generated','otp'=>$otp,'note'=>'No Twilio creds set; returning OTP for testing only']);
    $url = 'https://api.twilio.com/2010-04-01/Accounts/'.$creds['sid'].'/Messages.json';
    $body = ['From'=>$creds['from'],'To'=>$phone,'Body'=>'Your LabMarket OTP is '.$otp];
    $res = wp_remote_post($url, ['body'=>$body, 'headers'=>['Authorization'=>'Basic '.base64_encode($creds['sid'].':'.$creds['token'])]]);
    if (is_wp_error($res)) return new WP_Error('twilio_fail','Failed to send', ['status'=>500]);
    return rest_ensure_response(['status'=>'sent']);
}

function labmarket_verify_otp($request){
    $params = $request->get_json_params();
    $phone = preg_replace('/\D+/', '', $params['phone'] ?? '');
    $otp = $params['otp'] ?? '';
    if (!$phone || !$otp) return new WP_Error('bad_request','phone & otp required', ['status'=>400]);
    $stored = get_transient('lab_otp_'. $phone);
    if ($stored && strval($stored) === strval($otp)){
        // OTP OK - create or fetch user by phone, return a token (simple wp_create_user or meta-based)
        delete_transient('lab_otp_'. $phone);
        return rest_ensure_response(['status'=>'verified']);
    }
    return new WP_Error('invalid_otp','Invalid OTP', ['status'=>401]);
}
