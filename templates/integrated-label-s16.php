<?php
/**
 * S16 Integrated Label Template - Final Optimized Version
 * Full A4 with packing slip and DHL label - no From/Bill To sections
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get the order object - return empty if not found to prevent empty PDFs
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

// Get DHL label PDF and convert to base64 image
$dhl_label_image = '';
if ( $dhl_tracking ) {
    $upload_dir = wp_upload_dir();
    $dhl_pdf_path = $upload_dir['basedir'] . '/woocommerce_dhl_label/dhl-label-' . $dhl_tracking . '.pdf';
    
    if ( file_exists( $dhl_pdf_path ) ) {
        $temp_image = sys_get_temp_dir() . '/dhl-' . $order_id . '-' . uniqid() . '.png';
        
        // Convert with proper dimensions for label area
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

// Company info
$company_name = 'MediaTronixs';
$company_address = '21 Cambridge Road, North Harrow';
$company_postcode = 'London, HA2 7LA, UK';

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

// Calculate weight
$total_weight = 0;
$items = $order->get_items();
foreach ( $items as $item ) {
    $product = $item->get_product();
    if ( $product ) {
        $weight = floatval( $product->get_weight() ) ?: 10;
        $total_weight += $weight * $item->get_quantity();
    }
}
?>

<style type="text/css">
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: helvetica, arial, sans-serif; }
    .page { width: 210mm; height: 297mm; }
    
    /* Compact packing slip area */
    .packing-slip { padding: 5mm 10mm 2mm 10mm; }
    .dhl-label-section { padding: 2mm 10mm; page-break-inside: avoid; }
    
    h1.packing-title { 
        color: #00b3e3; 
        font-size: 16pt; 
        margin-bottom: 2mm; 
    }
    
    .order-header {
        display: table;
        width: 100%;
        margin-bottom: 3mm;
        font-size: 9pt;
    }
    
    .order-header > div {
        display: table-cell;
        vertical-align: top;
    }
    
    .ship-to-section {
        background: #f8f9fa;
        padding: 3mm;
        border-radius: 2mm;
        margin-bottom: 3mm;
    }
    
    .ship-to-section h3 {
        font-size: 10pt;
        margin-bottom: 1mm;
        color: #333;
    }
    
    .ship-address {
        font-size: 9pt;
        line-height: 1.3;
    }
    
    /* Compact table */
    .products-table { 
        margin-bottom: 2mm; 
        font-size: 8pt; 
        width: 100%; 
        border-collapse: collapse; 
        table-layout: fixed;
    }
    
    .products-table th { 
        background-color: #f8f9fa; 
        border: 1px solid #dee2e6; 
        padding: 1.5mm 2mm; 
        text-align: left; 
        font-weight: bold;
    }
    
    .products-table td { 
        border: 1px solid #e9ecef; 
        padding: 2mm; 
        vertical-align: middle; 
    }
    
    /* Optimized column widths */
    .col-image { width: 55px; text-align: center !important; }
    .col-product { width: auto; }
    .col-qty { width: 35px; text-align: center !important; }
    .col-weight { width: 50px; text-align: right !important; }
    
    .product-image {
        width: 50px;
        height: 50px;
        object-fit: contain;
        display: block;
        margin: 0 auto;
    }
    
    .customer-note { 
        background-color: #fff9e6; 
        border-left: 3px solid #ffc107; 
        padding: 2mm; 
        margin: 2mm 0; 
        font-size: 8pt;
    }
    
    .separator { 
        border-top: 2px dashed #999; 
        margin: 3mm 0; 
    }
    
    .dhl-label-container { 
        text-align: center; 
        padding: 2mm 0; 
    }
    
    .dhl-label-image { 
        max-width: 190mm; 
        max-height: 100mm; 
        width: auto; 
        height: auto; 
    }
    
    .totals-row {
        font-size: 8pt;
        color: #666;
        margin-top: 2mm;
        text-align: right;
    }
</style>

<div class="page">
    <!-- PACKING SLIP SECTION -->
    <div class="packing-slip">
        <h1 class="packing-title">Packing Slip</h1>
        
        <div class="order-header">
            <div style="width: 40%;">
                <strong>Order:</strong> #<?php echo esc_html( $order->get_order_number() ); ?><br/>
                <strong>Date:</strong> <?php echo esc_html( $order->get_date_created()->format( 'd-m-Y' ) ); ?>
            </div>
            <div style="width: 60%; text-align: right;">
                <strong>From:</strong> <?php echo esc_html( $company_name ); ?>, <?php echo esc_html( $company_postcode ); ?>
            </div>
        </div>
        
        <!-- Ship To Only (removed From and Bill To) -->
        <div class="ship-to-section">
            <h3>Ship To:</h3>
            <div class="ship-address">
                <strong><?php echo esc_html( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ); ?></strong><br/>
                <?php echo esc_html( $order->get_shipping_address_1() ); ?>
                <?php if ( $order->get_shipping_address_2() ) : ?>
                    , <?php echo esc_html( $order->get_shipping_address_2() ); ?>
                <?php endif; ?><br/>
                <?php echo esc_html( $order->get_shipping_city() . ', ' . $order->get_shipping_postcode() ); ?><br/>
                <?php 
                $shipping_country = $order->get_shipping_country();
                echo esc_html( isset( WC()->countries->countries[ $shipping_country ] ) ? WC()->countries->countries[ $shipping_country ] : $shipping_country ); 
                ?>
                <?php if ( $order->get_billing_phone() ) : ?>
                    <br/>Tel: <?php echo esc_html( $order->get_billing_phone() ); ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Products Table -->
        <table class="products-table">
            <thead>
                <tr>
                    <th class="col-image">Image</th>
                    <th class="col-product">Product</th>
                    <th class="col-qty">Qty</th>
                    <th class="col-weight">Weight</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $item_count = 0;
                foreach ( $items as $item_id => $item ) : 
                    $product = $item->get_product();
                    if ( ! $product ) continue;
                    
                    $weight = floatval( $product->get_weight() ) ?: 10;
                    $item_total_weight = $weight * $item->get_quantity();
                    $item_count++;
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
                            <span style="color: #666; font-size: 7pt;"> (<?php echo esc_html( $product->get_sku() ); ?>)</span>
                        <?php endif; ?>
                    </td>
                    <td class="col-qty"><?php echo esc_html( $item->get_quantity() ); ?></td>
                    <td class="col-weight"><?php echo esc_html( number_format( $item_total_weight, 0 ) ); ?>g</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="totals-row">
            Total Items: <?php echo $item_count; ?> | Total Weight: <?php echo number_format( $total_weight / 1000, 2 ); ?>kg
        </div>
        
        <?php if ( $cdon_order_id || $order->get_customer_note() ) : ?>
        <div class="customer-note">
            <?php if ( $cdon_order_id ) : ?>
                <strong>Note:</strong> CDON Order ID: <?php echo esc_html( $cdon_order_id ); ?>
            <?php elseif ( $order->get_customer_note() ) : ?>
                <strong>Note:</strong> <?php echo esc_html( $order->get_customer_note() ); ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- SEPARATOR -->
    <div class="separator"></div>
    
    <!-- DHL LABEL SECTION -->
    <div class="dhl-label-section">
        <?php if ( $dhl_label_image ) : ?>
            <div class="dhl-label-container">
                <img src="<?php echo $dhl_label_image; ?>" class="dhl-label-image" />
            </div>
        <?php elseif ( $dhl_tracking ) : ?>
            <div style="padding: 5mm; text-align: center; border: 2px solid #d40511;">
                <h2 style="color: #d40511; margin-bottom: 3mm;">DHL Express Worldwide</h2>
                <p style="font-size: 14pt; margin: 3mm 0;">
                    Tracking: <strong><?php echo esc_html( $dhl_tracking ); ?></strong>
                </p>
                <div style="margin-top: 5mm; text-align: left; font-size: 9pt;">
                    <strong>FROM:</strong> <?php echo esc_html( $company_name . ', ' . $company_postcode ); ?><br/>
                    <strong>TO:</strong> <?php echo esc_html( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ); ?>, 
                    <?php echo esc_html( $order->get_shipping_city() . ', ' . $order->get_shipping_postcode() . ', ' . $order->get_shipping_country() ); ?>
                </div>
            </div>
        <?php else : ?>
            <div style="padding: 10mm; text-align: center; border: 2px dashed #999;">
                <h2 style="color: #999;">DHL Label Pending</h2>
                <p style="font-size: 9pt; color: #666;">Label will be generated when order is processed</p>
            </div>
        <?php endif; ?>
    </div>
</div>