<?php
if ( ! defined('ABSPATH') ) exit;
/**
 * Shiprocket Connector - create shipment & webhook handler
 * Requires options: lab_ship_email, lab_ship_password, lab_ship_token (token cached optionally)
 */

add_action('rest_api_init', function(){
    register_rest_route('labmarket/v1', '/shiprocket/rates', [
        'methods' => 'POST',
        'callback' => 'labmarket_shiprocket_get_rates',
        'permission_callback' => function(){ return current_user_can('manage_woocommerce'); }
    ]);
    register_rest_route('labmarket/v1', '/shiprocket/create_shipment', [
        'methods' => 'POST',
        'callback' => 'labmarket_shiprocket_create_shipment',
        'permission_callback' => function(){ return current_user_can('manage_woocommerce'); }
    ]);
    register_rest_route('labmarket/v1', '/shiprocket/webhook', [
        'methods' => 'POST',
        'callback' => 'labmarket_shiprocket_webhook',
        'permission_callback' => function(){ return true; }
    ]);
});

function labmarket_get_shiprocket_credentials(){
    return [
        'email' => get_option('lab_ship_email'),
        'password' => get_option('lab_ship_password'),
        'api_base' => 'https://apiv2.shiprocket.in/v1/external'
    ];
}

function labmarket_shiprocket_get_token(){
    $creds = labmarket_get_shiprocket_credentials();
    $url = $creds['api_base'].'/auth/login';
    $body = json_encode(['email'=>$creds['email'],'password'=>$creds['password']]);
    $res = wp_remote_post($url, ['body'=>$body,'headers'=>['Content-Type'=>'application/json']]);
    if (is_wp_error($res)) return false;
    $data = json_decode(wp_remote_retrieve_body($res), true);
    if (!empty($data['token'])){
        update_option('lab_ship_token',$data['token']);
        return $data['token'];
    }
    return false;
}

function labmarket_shiprocket_request($endpoint, $method='GET', $body=null){
    $token = get_option('lab_ship_token');
    if (!$token) $token = labmarket_shiprocket_get_token();
    if (!$token) return new WP_Error('no_token','Shiprocket token failed', ['status'=>500]);
    $url = 'https://apiv2.shiprocket.in/v1/external'.$endpoint;
    $args = ['headers'=>['Content-Type'=>'application/json','Authorization'=>'Bearer '.$token]];
    if ($body) $args['body'] = json_encode($body);
    if ($method === 'POST') $res = wp_remote_post($url, $args);
    else $res = wp_remote_get($url, $args);
    if (is_wp_error($res)) return $res;
    return json_decode(wp_remote_retrieve_body($res), true);
}

/**
 * POST /wp-json/labmarket/v1/shiprocket/create_shipment
 * Body: { order_id: INT, pickup_location: {name,phone,address,pincode,state}, order_items: [...] }
 */
function labmarket_shiprocket_create_shipment($request){
    $params = $request->get_json_params();
    if (empty($params['order_id'])) return new WP_Error('no_order','order_id required', ['status'=>400]);
    $order_id = intval($params['order_id']);
    $order = wc_get_order($order_id);
    if (!$order) return new WP_Error('no_order','Order not found', ['status'=>404]);

    // Build payload for Shiprocket create shipment API (sample format)
    $payload = [
        'order_id' => 'LM'.$order_id.'-'.time(),
        'order_amount' => floatval($order->get_total()),
        'customer_details' => [
            'name' => $order->get_billing_first_name().' '.$order->get_billing_last_name(),
            'phone' => $order->get_billing_phone(),
            'email' => $order->get_billing_email(),
            'address' => $order->get_billing_address_1().' '.$order->get_billing_address_2(),
            'address_2' => '',
            'city' => $order->get_billing_city(),
            'state' => $order->get_billing_state(),
            'pincode' => $order->get_billing_postcode(),
        ],
        'order_items' => []
    ];
    foreach($order->get_items() as $item){
        $product = $item->get_product();
        $payload['order_items'][] = [
            'name' => $item->get_name(),
            'sku' => $product ? $product->get_sku() : '',
            'units' => intval($item->get_quantity()),
            'selling_price' => floatval($item->get_total() / max(1,intval($item->get_quantity())))
        ];
    }

    $res = labmarket_shiprocket_request('/orders/create/adhoc', 'POST', $payload);
    if (is_wp_error($res)) return $res;
    // Store Shiprocket response in order meta for tracking
    update_post_meta($order_id, '_shiprocket_create_response', $res);
    if (!empty($res['tracking_number'])) update_post_meta($order_id, '_shiprocket_tracking', $res['tracking_number']);
    return rest_ensure_response($res);
}

/**
 * Webhook endpoint for Shiprocket updates (public)
 */
function labmarket_shiprocket_webhook($request){
    $payload = $request->get_json_params();
    if (empty($payload)) return new WP_Error('no_payload','No payload', ['status'=>400]);
    // Example payload handling: lookup local order by order_id (Shiprocket's order_id field)
    $ship_order_id = $payload['order_id'] ?? ($payload['shipment']['order_id'] ?? '');
    // We used LM{order_id}-{ts} earlier; attempt to extract numeric order id
    if ($ship_order_id && preg_match('/LM(\d+)-/', $ship_order_id, $m)) {
        $order_id = intval($m[1]);
        $status = $payload['status'] ?? ($payload['shipment']['status'] ?? '');
        if ($order_id){
            $order = wc_get_order($order_id);
            if ($order){
                // Save status and add order note
                update_post_meta($order_id, '_shiprocket_status', $status);
                $order->add_order_note('Shiprocket update: '.json_encode($payload));
                // Optionally update order status based on mapping
                if (in_array($status, ['delivered'])) $order->update_status('completed', 'Shipment delivered via Shiprocket');
                elseif (in_array($status, ['shipped','in_transit'])) $order->update_status('processing', 'Shipment in transit');
            }
        }
    }
    return rest_ensure_response(['received'=>true]);
}
