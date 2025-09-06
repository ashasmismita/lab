<?php
/**
 * LabMarket Extended - All-in-one plugin for marketplace features
 * Version: 1.0.0
 */

if ( ! defined('ABSPATH') ) exit;

require_once __DIR__ . '/inc/bulk-import.php';
require_once __DIR__ . '/inc/ajax-filters.php';
require_once __DIR__ . '/inc/vendor-helpers.php';
require_once __DIR__ . '/inc/shiprocket-connector.php';
require_once __DIR__ . '/inc/razorpay-helper.php';
require_once __DIR__ . '/inc/sku-comparison.php';
require_once __DIR__ . '/inc/image-zoom.php';

register_activation_hook(__FILE__, function(){ flush_rewrite_rules(); });
register_deactivation_hook(__FILE__, function(){ flush_rewrite_rules(); });
