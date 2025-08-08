<?php
/**
 * S16 Integrated Label Template - Simple Clean Layout
 * Order info and products on left/below, DHL label in designated area
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Handle order data from different sources
if ( isset( $template_data ) && isset( $template_data['order'] ) ) {
    $order = $template_data['order'];
    $order_id = $order->get_id();
} elseif ( ! isset( $order_id ) ) {
    global $order_id;
    if ( ! $order_id ) {
        return;
    }
}

// Get the order object
if ( ! isset( $order ) || ! $order ) {
    $order = wc_get_order( $order_id );
}
if ( ! $order ) {
    return;
}

// Get DHL tracking number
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

// Get items
$items = $order->get_items();
?>

<style type="text/css">
    @page { margin: 0; }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { 
        font-family: Arial, helvetica, sans-serif;
        margin: 0;
        padding: 0;
    }
    
    .page { 
        width: 210mm; 
        height: 297mm;
        padding: 10mm;
    }
    
    .content-wrapper {
        width: 100%;
        height: 100%;
    }
    
    .top-section {
        margin-bottom: 10mm;
    }
    
    .order-info {
        font-size: 11pt;
        margin-bottom: 5mm;
    }
    
    .ship-to {
        background: #f5f5f5;
        padding: 4mm;
        margin-bottom: 5mm;
        border-radius: 2mm;
    }
    
    .ship-to h3 {
        font-size: 11pt;
        margin-bottom: 2mm;
        font-weight: bold;
    }
    
    .ship-to-address {
        font-size: 10pt;
        line-height: 1.4;
    }
    
    .products-table { 
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10mm;
        font-size: 10pt;
    }
    
    .products-table th { 
        background: #e8e8e8;
        border: 1px solid #ccc;
        padding: 3mm;
        text-align: left;
        font-weight: bold;
    }
    
    .products-table td { 
        border: 1px solid #ddd;
        padding: 3mm;
        vertical-align: middle;
    }
    
    .products-table .col-image { 
        width: 15%;
        text-align: center;
    }
    
    .products-table .col-product { 
        width: 70%;
    }
    
    .products-table .col-qty { 
        width: 15%;
        text-align: center;
        font-weight: bold;
        font-size: 11pt;
    }
    
    .product-image {
        max-width: 50px;
        max-height: 50px;
        width: auto;
        height: auto;
        object-fit: contain;
    }
    
    .dhl-section {
        border-top: 2px dashed #999;
        padding-top: 10mm;
    }
    
    .dhl-label-container {
        max-width: 152mm;
        max-height: 102mm;
        margin: 0 auto;
        text-align: center;
    }
    
    .dhl-label-container img {
        max-width: 100%;
        max-height: 100%;
        width: auto;
        height: auto;
    }
    
    .dhl-fallback {
        border: 2px solid #d40511;
        padding: 10mm;
        text-align: center;
        max-width: 152mm;
        margin: 0 auto;
    }
    
    @media print {
        .page { page-break-after: always; }
    }
</style>

<div class="page">
    <div class="content-wrapper">
        <!-- Top Section with Order Info -->
        <div class="top-section">
            <div class="order-info">
                <strong>Order:</strong> #<?php echo esc_html( $order->get_order_number() ); ?><br/>
                <strong>Date:</strong> <?php echo esc_html( $order->get_date_created()->format( 'd-m-Y' ) ); ?>
            </div>
            
            <div class="ship-to">
                <h3>Ship To:</h3>
                <div class="ship-to-address">
                    <?php echo esc_html( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ); ?><br/>
                    <?php echo esc_html( $order->get_shipping_address_1() ); ?>
                    <?php if ( $order->get_shipping_address_2() ) : ?>
                        , <?php echo esc_html( $order->get_shipping_address_2() ); ?>
                    <?php endif; ?><br/>
                    <?php echo esc_html( $order->get_shipping_city() . ', ' . $order->get_shipping_postcode() ); ?><br/>
                    <?php 
                    $shipping_country = $order->get_shipping_country();
                    echo esc_html( isset( WC()->countries->countries[ $shipping_country ] ) ? WC()->countries->countries[ $shipping_country ] : $shipping_country ); 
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
                foreach ( $items as $item_id => $item ) : 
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
                            } else {
                                echo '-';
                            }
                        } else {
                            echo '-';
                        }
                        ?>
                    </td>
                    <td class="col-product">
                        <?php echo esc_html( $item->get_name() ); ?>
                        <?php if ( $product->get_sku() ) : ?>
                            <br/><small style="color: #666;">SKU: <?php echo esc_html( $product->get_sku() ); ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="col-qty"><?php echo esc_html( $item->get_quantity() ); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <!-- DHL Label Section -->
        <div class="dhl-section">
            <?php if ( $dhl_label_image ) : ?>
                <div class="dhl-label-container">
                    <img src="<?php echo $dhl_label_image; ?>" />
                </div>
            <?php elseif ( $dhl_tracking ) : ?>
                <div class="dhl-fallback">
                    <h2 style="color: #d40511;">DHL Express Worldwide</h2>
                    <p style="font-size: 14pt; margin: 5mm 0;">
                        Tracking: <strong><?php echo esc_html( $dhl_tracking ); ?></strong>
                    </p>
                </div>
            <?php else : ?>
                <div class="dhl-fallback" style="border-style: dashed;">
                    <h2 style="color: #999;">DHL Label Pending</h2>
                    <p style="color: #666;">Label will be generated when order is processed</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>