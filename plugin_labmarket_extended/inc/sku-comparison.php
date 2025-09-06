<?php
if ( ! defined('ABSPATH') ) exit;
// Returns products with same SKU across vendors
add_action('rest_api_init', function(){
    register_rest_route('labmarket/v1', '/sku-compare', [
        'methods'=>'GET',
        'callback'=>'labmarket_sku_compare',
        'permission_callback'=>function(){ return true; }
    ]);
});
function labmarket_sku_compare($request){
    $sku = sanitize_text_field($request->get_param('sku'));
    if (!$sku) return new WP_Error('no_sku','SKU required', ['status'=>400]);
    global $wpdb;
    $results = $wpdb->get_results($wpdb->prepare("SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON p.ID=m.post_id WHERE m.meta_key='_sku' AND m.meta_value=%s", $sku));
    $items = [];
    foreach($results as $r){
        $p = wc_get_product($r->ID);
        $items[] = ['id'=>$r->ID,'title'=>get_the_title($r->ID),'price'=>$p ? $p->get_price() : '','vendor'=>labmarket_get_vendor_shop_link($r->ID),'link'=>get_permalink($r->ID)];
    }
    return rest_ensure_response(['items'=>$items]);
}
