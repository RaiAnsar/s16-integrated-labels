<?php
/**
 * S16 Integrated Label Template - ACTUALLY WORKING
 * ONE PAGE PER ORDER - NO EXCEPTIONS
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Handle order data
if ( isset( $template_data ) && isset( $template_data['order'] ) ) {
    $order = $template_data['order'];
    $order_id = $order->get_id();
} elseif ( ! isset( $order_id ) ) {
    global $order_id;
    if ( ! $order_id ) return;
}

if ( ! isset( $order ) || ! $order ) {
    $order = wc_get_order( $order_id );
}
if ( ! $order ) return;

// Get CDON order ID
$cdon_order_id = '';
$order_notes = wc_get_order_notes( array( 'order_id' => $order_id ) );
foreach ( $order_notes as $note ) {
    if ( strpos( $note->content, 'CDON Order ID:' ) !== false ) {
        preg_match( '/CDON Order ID:\s*(\d+)/', $note->content, $matches );
        if ( isset( $matches[1] ) ) {
            $cdon_order_id = $matches[1];
            break;
        }
    }
}

// Get DHL tracking
$dhl_tracking = '';
$tracking_data = get_post_meta( $order_id, '_pr_shipment_dhl_label_tracking', true );
if ( is_array( $tracking_data ) && isset( $tracking_data['tracking_number'] ) ) {
    $dhl_tracking = $tracking_data['tracking_number'];
} elseif ( ! empty( $tracking_data ) && is_string( $tracking_data ) ) {
    $dhl_tracking = $tracking_data;
}
if ( empty( $dhl_tracking ) ) {
    $dhl_tracking = get_post_meta( $order_id, 'pr_dhl_dp_item_barcode', true );
}

// Get DHL label image
$dhl_label_image = '';
if ( $dhl_tracking ) {
    $upload_dir = wp_upload_dir();
    $dhl_pdf_path = $upload_dir['basedir'] . '/woocommerce_dhl_label/dhl-label-' . $dhl_tracking . '.pdf';
    
    if ( file_exists( $dhl_pdf_path ) ) {
        $temp_image = sys_get_temp_dir() . '/dhl-' . $order_id . '-' . uniqid() . '.png';
        $command = sprintf(
            'convert -density 150 "%s[0]" -quality 90 -background white -alpha remove "%s" 2>&1',
            $dhl_pdf_path,
            $temp_image
        );
        exec( $command, $output, $return_var );
        
        if ( $return_var === 0 && file_exists( $temp_image ) ) {
            $image_data = file_get_contents( $temp_image );
            $dhl_label_image = 'data:image/png;base64,' . base64_encode( $image_data );
            @unlink( $temp_image );
        }
    }
}

$items = $order->get_items();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style type="text/css">
@page { size: A4; margin: 0; }
* { margin: 0; padding: 0; box-sizing: border-box; }
body { 
    font-family: Arial, sans-serif;
    font-size: 10pt;
}

.page { 
    width: 210mm; 
    height: 297mm;
    padding: 10mm;
    page-break-after: always;
    overflow: hidden;
}

/* Header with TRUE 30/70 split on SAME ROW */
.header {
    width: 100%;
    margin-bottom: 5mm;
}

.header-row {
    display: flex;
    width: 100%;
}

.header-left {
    width: 30%;
    padding-right: 5mm;
}

.header-right {
    width: 70%;
    background: #f5f5f5;
    padding: 3mm;
    border-radius: 2mm;
}

.order-line {
    margin-bottom: 1mm;
    font-size: 10pt;
}

.ship-title {
    font-weight: bold;
    margin-bottom: 2mm;
}

/* Products table */
.products-table { 
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 5mm;
}

.products-table th { 
    background: #e0e0e0;
    border: 1px solid #999;
    padding: 2mm;
    text-align: center;
    font-weight: bold;
}

.products-table td { 
    border: 1px solid #ccc;
    padding: 2mm;
    vertical-align: middle;
}

.col-image { 
    width: 60px;
    text-align: center;
}

.col-product { 
    width: auto;
}

.col-qty { 
    width: 60px;
    text-align: center;
    font-weight: bold;
    font-size: 12pt;
}

.product-image {
    max-width: 50px;
    max-height: 50px;
    object-fit: contain;
}

/* DHL section - SAME PAGE */
.dhl-section {
    border-top: 2px dashed #999;
    padding-top: 5mm;
    text-align: center;
}

.dhl-label-image {
    max-width: 100%;
    max-height: 100mm;
}

.dhl-box {
    border: 2px solid #d40511;
    padding: 10mm;
    display: inline-block;
}

/* NO PAGE BREAKS */
@media print {
    .page { page-break-inside: avoid; }
}
</style>
</head>
<body>

<div class="page">
    <!-- Header Section - TRUE 30/70 SPLIT ON SAME ROW -->
    <div class="header">
        <div class="header-row">
            <div class="header-left">
                <div class="order-line"><strong>Order:</strong> #<?php echo esc_html( $order->get_order_number() ); ?></div>
                <div class="order-line"><strong>Date:</strong> <?php echo esc_html( $order->get_date_created()->format( 'd-m-Y' ) ); ?></div>
                <?php if ( $cdon_order_id ) : ?>
                <div class="order-line"><strong>CDON:</strong> <?php echo esc_html( $cdon_order_id ); ?></div>
                <?php endif; ?>
            </div>
            <div class="header-right">
                <div class="ship-title">Ship To:</div>
                <?php echo esc_html( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ); ?><br/>
                <?php echo esc_html( $order->get_shipping_address_1() ); ?>
                <?php if ( $order->get_shipping_address_2() ) : ?>
                    , <?php echo esc_html( $order->get_shipping_address_2() ); ?>
                <?php endif; ?><br/>
                <?php echo esc_html( $order->get_shipping_city() . ', ' . $order->get_shipping_postcode() ); ?><br/>
                <?php 
                $country = $order->get_shipping_country();
                echo esc_html( isset( WC()->countries->countries[ $country ] ) ? WC()->countries->countries[ $country ] : $country ); 
                ?>
            </div>
        </div>
    </div>
    
    <!-- Products Table -->
    <table class="products-table">
        <thead>
            <tr>
                <th class="col-image">Image</th>
                <th class="col-product">Product</th>
                <th class="col-qty">Quantity</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            foreach ( $items as $item ) : 
                $product = $item->get_product();
                if ( ! $product ) continue;
            ?>
            <tr>
                <td class="col-image">
                    <?php 
                    $image_id = $product->get_image_id();
                    if ( $image_id ) {
                        $image_url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
                        if ( $image_url ) {
                            echo '<img src="' . esc_url( $image_url ) . '" class="product-image" />';
                        }
                    }
                    ?>
                </td>
                <td class="col-product">
                    <?php echo esc_html( $item->get_name() ); ?>
                    <?php if ( $product->get_sku() ) : ?>
                        <br/><small style="color:#666;">SKU: <?php echo esc_html( $product->get_sku() ); ?></small>
                    <?php endif; ?>
                </td>
                <td class="col-qty"><?php echo esc_html( $item->get_quantity() ); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- DHL Label - SAME PAGE -->
    <div class="dhl-section">
        <?php if ( $dhl_label_image ) : ?>
            <img src="<?php echo $dhl_label_image; ?>" class="dhl-label-image" />
        <?php elseif ( $dhl_tracking ) : ?>
            <div class="dhl-box">
                <h2 style="color: #d40511;">DHL Express Worldwide</h2>
                <p style="font-size: 14pt; margin-top: 5mm;">Tracking: <strong><?php echo esc_html( $dhl_tracking ); ?></strong></p>
            </div>
        <?php else : ?>
            <div class="dhl-box" style="border-style: dashed; border-color: #999;">
                <h2 style="color: #999;">DHL Label Pending</h2>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>