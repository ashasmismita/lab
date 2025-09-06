<?php
if ( ! defined('ABSPATH') ) exit;
add_action('wp_ajax_labmarket_filter_products', 'labmarket_filter_products');
add_action('wp_ajax_nopriv_labmarket_filter_products', 'labmarket_filter_products');
function labmarket_filter_products(){
    check_ajax_referer('labmarket_ajax_nonce','nonce');
    $term = sanitize_text_field($_POST['q'] ?? '');
    $cat = sanitize_text_field($_POST['cat'] ?? '');
    $min = floatval($_POST['min_price'] ?? 0);
    $max = floatval($_POST['max_price'] ?? 0);
    $args = ['post_type'=>'product','posts_per_page'=>24,'s'=>$term];
    if ($cat) $args['tax_query'] = [['taxonomy'=>'product_cat','field'=>'slug','terms'=>$cat]];
    if ($min || $max){
        $price_q = ['key'=>'_price','type'=>'NUMERIC'];
        if ($min && $max) { $price_q['value'] = [$min,$max]; $price_q['compare'] = 'BETWEEN'; }
        elseif ($min) { $price_q['value'] = $min; $price_q['compare'] = '>='; }
        elseif ($max) { $price_q['value'] = $max; $price_q['compare'] = '<='; }
        $args['meta_query'] = [$price_q];
    }
    $q = new WP_Query($args);
    $results = [];
    while($q->have_posts()){ $q->the_post(); $p = wc_get_product(get_the_ID()); $results[] = [
        'id'=>get_the_ID(),'title'=>get_the_title(),'price'=> $p ? $p->get_price_html() : '','link'=>get_permalink()
    ]; }
    wp_reset_postdata();
    wp_send_json(['items'=>$results]);
}
