<?php
if ( ! defined('ABSPATH') ) exit;
// Enqueue image zoom script (simple)
add_action('wp_enqueue_scripts', function(){
    wp_enqueue_script('lab_image_zoom', plugin_dir_url(__FILE__) . 'image-zoom.js', ['jquery'], null, true);
});
