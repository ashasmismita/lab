<?php
if ( ! defined('ABSPATH') ) exit;
add_filter('single_product_archive_thumbnail', function($html){
    global $product;
    if (!is_object($product)) return $html;
    $link = labmarket_get_vendor_shop_link($product->get_id());
    if ($link) $html .= '<div style="margin-top:.5rem"><a href="'.esc_url($link).'">Visit vendor shop</a></div>';
    return $html;
});
function labmarket_get_vendor_shop_link($product_id){
    if ( function_exists('dokan_get_seller_id_by_product') ){
        $seller_id = dokan_get_seller_id_by_product($product_id);
        if ($seller_id) return dokan_get_store_url($seller_id);
    }
    if ( function_exists('wcfmmp_get_vendor_store') ){
        $terms = wp_get_post_terms($product_id, 'wcfmmp-vendors');
        if (!empty($terms)) return get_term_link($terms[0]);
    }
    return false;
}
