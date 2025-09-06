<?php
if ( ! defined('ABSPATH') ) exit;
// Bulk Import skeleton - supports CSV/TSV and basic XLSX via SimpleXLSX (included)
add_action('admin_menu', function(){
    add_submenu_page('edit.php?post_type=product', 'LabMarket Import', 'LabMarket Import', 'manage_woocommerce', 'labmarket-import', 'labmarket_import_page');
});
function labmarket_import_page(){
    if ( ! current_user_can('manage_woocommerce') ) wp_die('Insufficient permissions');
    if ( isset($_FILES['lm_file']) && check_admin_referer('lm_import','lm_import_nonce') ){
        $file = $_FILES['lm_file']['tmp_name'];
        $delim = $_POST['delimiter'] ?? 'auto';
        $rows = labmarket_read_rows($file, $delim);
        if ( count($rows) < 2 ) echo '<div class="notice notice-error"><p>No rows found</p></div>';
        else {
            $headers = array_map('strtolower', array_map('trim', $rows[0]));
            $created=0;$errors=0;
            for ($i=1;$i<count($rows);$i++){
                list($ok,$msg) = labmarket_upsert_from_row($headers,$rows[$i]);
                if ($ok===true) $created++; else $errors++;
            }
            echo '<div class="notice notice-success"><p>Import finished. Created: '.intval($created).' Errors: '.intval($errors).'</p></div>';
        }
    }
    ?>
    <div class="wrap"><h1>LabMarket Import</h1>
    <form method="post" enctype="multipart/form-data"><?php wp_nonce_field('lm_import','lm_import_nonce'); ?>
      <input type="file" name="lm_file" accept=".csv,.tsv,.txt,.xlsx" required />
      <select name="delimiter"><option value="auto">Auto</option><option value=",">Comma</option><option value="\t">Tab</option><option value="|">Pipe</option></select>
      <button class="button button-primary" type="submit">Import</button>
    </form></div>
    <?php
}

function labmarket_read_rows($file_path, $delimiter='auto'){
    $ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
    if ($ext === 'xlsx' || $ext === 'xls'){
        if (!class_exists('ZipArchive')) return [];
        if (file_exists(__DIR__.'/simplexlsx.php')){
            require_once __DIR__.'/simplexlsx.php';
            $xlsx = SimpleXLSX::parse($file_path);
            if (!$xlsx) return [];
            return $xlsx->rows();
        }
        return [];
    }
    $content = file_get_contents($file_path);
    if ($delimiter === 'auto'){
        $cands = array(',',"\t",';','|'); $best = ','; $max = -1;
        foreach($cands as $c){ $count = substr_count(substr($content,0,1000), $c); if ($count>$max){$max=$count;$best=$c;} }
        $delimiter = $best;
    } else if ($delimiter === '\t') $delimiter = "\t";
    $lines = preg_split('/\r\n|\r|\n/', trim($content));
    $rows = array_map(function($line) use($delimiter){ return str_getcsv($line, $delimiter); }, $lines);
    return $rows;
}

function labmarket_upsert_from_row($headers, $row){
    $map = []; foreach($headers as $i=>$h) $map[strtolower(trim($h))] = $row[$i] ?? '';
    if (empty($map['name'])) return [false,'Missing name'];
    $sku = $map['sku'] ?? '';
    $existing = $sku ? wc_get_product_id_by_sku($sku) : 0;
    $post = [
      'post_title' => $map['name'],
      'post_content' => $map['description'] ?? '',
      'post_status' => 'publish',
      'post_type' => 'product'
    ];
    if ($existing){ $post['ID'] = $existing; wp_update_post($post); $pid = $existing; } else { $pid = wp_insert_post($post); }
    if (!$pid) return [false,'Failed'];
    $product = wc_get_product($pid);
    if ($product){
        if (!empty($map['sku'])) $product->set_sku($map['sku']);
        if (!empty($map['regular_price'])) $product->set_regular_price($map['regular_price']);
        if (!empty($map['sale_price'])) $product->set_sale_price($map['sale_price']);
        if (!empty($map['stock'])) { $product->set_manage_stock(true); $product->set_stock_quantity(intval($map['stock'])); }
        $product->save();
    }
    return [true, $pid];
}
