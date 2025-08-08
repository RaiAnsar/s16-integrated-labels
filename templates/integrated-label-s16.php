<?php
/**
 * S16 TRUE Integrated Label Template - Clean Version
 * A4 page with 6"x4" (152x102mm) label positioned 10mm from right, 10mm from top
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get the order object
$order = wc_get_order( $order_id );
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
        
        // Convert to fit S16 label area (152x102mm = 540x360px at 90dpi)
        $command = sprintf(
            'convert -density 200 "%s[0]" -resize 540x360 -quality 90 -background white -alpha remove "%s" 2>&1',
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
        font-family: helvetica, arial, sans-serif;
        margin: 0;
        padding: 0;
    }
    
    /* A4 page container */
    .page { 
        width: 210mm; 
        height: 297mm;
        position: relative;
        page-break-after: always;
    }
    
    /* TRUE S16 Label Area: 152x102mm positioned 48mm from left (210-152-10), 10mm from top */
    .s16-label-area {
        position: absolute;
        top: 10mm;
        left: 48mm;
        width: 152mm;
        height: 102mm;
        border: 1px dashed #ccc;
        overflow: hidden;
    }
    
    /* Packing content area - left side and below label */
    .packing-content {
        padding: 10mm;
        width: 45mm;
    }
    
    .packing-below {
        position: absolute;
        top: 115mm;
        left: 10mm;
        right: 10mm;
        padding: 5mm 0;
    }
    
    /* Order header */
    .order-header {
        font-size: 10pt;
        margin-bottom: 5mm;
        font-weight: bold;
    }
    
    /* Ship to section */
    .ship-to {
        background: #f8f9fa;
        padding: 3mm;
        border-radius: 2mm;
        margin-bottom: 5mm;
        font-size: 9pt;
    }
    
    .ship-to h3 {
        font-size: 10pt;
        margin-bottom: 2mm;
        color: #333;
    }
    
    /* Products table */
    .products-table { 
        font-size: 9pt; 
        width: 100%; 
        border-collapse: collapse;
    }
    
    .products-table th { 
        background: #f0f0f0;
        border: 1px solid #ddd;
        padding: 2mm;
        text-align: left;
        font-weight: bold;
    }
    
    .products-table td { 
        border: 1px solid #e9ecef;
        padding: 2mm;
        vertical-align: middle;
    }
    
    .col-image { width: 60px; text-align: center !important; }
    .col-product { width: auto; }
    .col-qty { width: 60px; text-align: center !important; font-weight: bold; font-size: 10pt; }
    
    .product-image {
        max-width: 50px;
        max-height: 50px;
        width: auto;
        height: auto;
        object-fit: contain;
    }
    
    /* DHL label in the S16 area */
    .dhl-content {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .dhl-content img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }
</style>

<div class="page">
    <!-- Packing info on left side -->
    <div class="packing-content">
        <div class="order-header">
            Order: #<?php echo esc_html( $order->get_order_number() ); ?><br/>
            Date: <?php echo esc_html( $order->get_date_created()->format( 'd-m-Y' ) ); ?>
        </div>
        
        <div class="ship-to">
            <h3>Ship To:</h3>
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
    
    <!-- S16 LABEL AREA (6"x4" positioned 10mm from right, 10mm from top) -->
    <div class="s16-label-area">
        <?php if ( $dhl_label_image ) : ?>
            <div class="dhl-content">
                <img src="<?php echo $dhl_label_image; ?>" />
            </div>
        <?php else : ?>
            <!-- Fallback DHL label layout -->
            <div style="padding: 5mm; height: 100%; display: flex; flex-direction: column;">
                <div style="border-bottom: 2px solid #d40511; padding-bottom: 2mm; margin-bottom: 2mm;">
                    <span style="background: #d40511; color: #ffcc00; font-weight: bold; padding: 1mm 3mm; font-size: 14pt;">DHL</span>
                    <span style="margin-left: 5mm; font-size: 10pt;">EXPRESS WORLDWIDE</span>
                </div>
                
                <?php if ( $dhl_tracking ) : ?>
                    <div style="font-size: 11pt; margin-bottom: 3mm;">
                        Tracking: <strong><?php echo esc_html( $dhl_tracking ); ?></strong>
                    </div>
                <?php endif; ?>
                
                <div style="flex: 1; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <strong style="font-size: 9pt;">TO:</strong><br/>
                        <span style="font-size: 10pt; font-weight: bold;">
                            <?php echo esc_html( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ); ?><br/>
                            <?php echo esc_html( $order->get_shipping_address_1() ); ?><br/>
                            <?php if ( $order->get_shipping_address_2() ) : ?>
                                <?php echo esc_html( $order->get_shipping_address_2() ); ?><br/>
                            <?php endif; ?>
                            <?php echo esc_html( $order->get_shipping_city() . ', ' . $order->get_shipping_postcode() ); ?><br/>
                            <?php echo esc_html( $order->get_shipping_country() ); ?>
                        </span>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Products table below label -->
    <div class="packing-below">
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
                $max_rows = 10; // Limit rows to ensure it fits
                $row_count = 0;
                foreach ( $items as $item_id => $item ) : 
                    if ( $row_count >= $max_rows ) break;
                    $product = $item->get_product();
                    if ( ! $product ) continue;
                    $row_count++;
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
                                echo '<span style="color: #999; font-size: 7pt;">No image</span>';
                            }
                        } else {
                            echo '<span style="color: #999; font-size: 7pt;">No image</span>';
                        }
                        ?>
                    </td>
                    <td class="col-product">
                        <?php echo esc_html( $item->get_name() ); ?>
                        <?php if ( $product->get_sku() ) : ?>
                            <span style="color: #666; font-size: 7pt;"><br/>SKU: <?php echo esc_html( $product->get_sku() ); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="col-qty"><?php echo esc_html( $item->get_quantity() ); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>