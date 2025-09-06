<?php
if ( ! defined('ABSPATH') ) exit;
// Razorpay helper - stores keys and verifies signatures for webhook (skeleton)
add_action('admin_menu', function(){
    add_options_page('LabMarket Payment Settings', 'LabMarket Payments', 'manage_options', 'labmarket-payments', 'labmarket_payments_page');
});
function labmarket_payments_page(){
    if (!current_user_can('manage_options')) wp_die('No access');
    if (isset($_POST['lab_save']) && check_admin_referer('lab_pay_save','lab_pay_nonce')){
        update_option('lab_razor_key', sanitize_text_field($_POST['lab_razor_key']));
        update_option('lab_razor_secret', sanitize_text_field($_POST['lab_razor_secret']));
        echo '<div class="updated"><p>Saved</p></div>';
    }
    $key = esc_attr(get_option('lab_razor_key',''));
    ?>
    <div class="wrap"><h1>LabMarket Payments</h1>
    <form method="post"><?php wp_nonce_field('lab_pay_save','lab_pay_nonce'); ?>
      <table class="form-table"><tr><th>Razorpay Key</th><td><input name="lab_razor_key" value="<?php echo $key; ?>" class="regular-text" /></td></tr></table>
      <p><button class="button button-primary" name="lab_save">Save</button></p>
    </form></div>
    <?php
}
