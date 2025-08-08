<?php
/**
 * A4 Integrated Label Template
 *
 * This template combines WebToffee invoice data with DHL shipping label
 * in A4 format (210×297mm) for professional documentation.
 *
 * @package MT_Integrated_Labels
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<div class="mt-integrated-label mt-label-a4">
    <!-- Header Section with Company Branding -->
    <div class="mt-header-section">
        <?php if ( ! empty( $company_logo ) ) : ?>
            <div class="mt-company-logo">
                <img src="{{company_logo}}" alt="{{company_name}}" style="max-height: 60px; max-width: 200px;" />
            </div>
        <?php endif; ?>
        <div class="mt-company-info">
            <h1 class="mt-company-name">{{company_name}}</h1>
            <div class="mt-company-address">
                {{company_address}}<br>
                {{company_city}}, {{company_postcode}}<br>
                {{company_country}}<br>
                Email: {{company_email}}<br>
                Phone: {{company_phone}}
            </div>
        </div>
        <div class="mt-document-info">
            <div class="mt-invoice-header">
                <h2>INVOICE</h2>
                <p><strong>Invoice #:</strong> {{invoice_number}}</p>
                <p><strong>Date:</strong> {{invoice_date}}</p>
                <p><strong>Order #:</strong> {{order_number}}</p>
            </div>
        </div>
    </div>

    <!-- Customer and Billing Information -->
    <div class="mt-customer-section">
        <div class="mt-billing-info">
            <h3>Bill To:</h3>
            <div class="mt-address">
                <strong>{{customer_first_name}} {{customer_last_name}}</strong><br>
                <?php if ( ! empty( $customer_company ) ) : ?>
                    {{customer_company}}<br>
                <?php endif; ?>
                {{billing_address_1}}<br>
                <?php if ( ! empty( $billing_address_2 ) ) : ?>
                    {{billing_address_2}}<br>
                <?php endif; ?>
                {{billing_city}}, {{billing_state}} {{billing_postcode}}<br>
                {{billing_country}}<br>
                <br>
                <strong>Email:</strong> {{customer_email}}<br>
                <strong>Phone:</strong> {{customer_phone}}
            </div>
        </div>

        <div class="mt-shipping-info">
            <h3>Ship To:</h3>
            <div class="mt-address">
                <strong>{{shipping_first_name}} {{shipping_last_name}}</strong><br>
                <?php if ( ! empty( $shipping_company ) ) : ?>
                    {{shipping_company}}<br>
                <?php endif; ?>
                {{shipping_address_1}}<br>
                <?php if ( ! empty( $shipping_address_2 ) ) : ?>
                    {{shipping_address_2}}<br>
                <?php endif; ?>
                {{shipping_city}}, {{shipping_state}} {{shipping_postcode}}<br>
                {{shipping_country}}
            </div>
        </div>
    </div>

    <!-- Order Items Table -->
    <div class="mt-items-section">
        <h3>Order Items</h3>
        <table class="mt-items-table">
            <thead>
                <tr>
                    <th class="mt-item-name">Item</th>
                    <th class="mt-item-sku">SKU</th>
                    <th class="mt-item-qty">Qty</th>
                    <th class="mt-item-price">Price</th>
                    <th class="mt-item-total">Total</th>
                </tr>
            </thead>
            <tbody>
                <!-- Order items will be populated dynamically -->
                {{order_items}}
            </tbody>
        </table>
    </div>

    <!-- Order Totals -->
    <div class="mt-totals-section">
        <table class="mt-totals-table">
            <tr>
                <td class="mt-total-label">Subtotal:</td>
                <td class="mt-total-value">{{order_totals.subtotal}}</td>
            </tr>
            <?php if ( ! empty( $order_totals['discount_total'] ) && $order_totals['discount_total'] > 0 ) : ?>
            <tr>
                <td class="mt-total-label">Discount:</td>
                <td class="mt-total-value">-{{order_totals.discount_total}}</td>
            </tr>
            <?php endif; ?>
            <tr>
                <td class="mt-total-label">Shipping:</td>
                <td class="mt-total-value">{{order_totals.shipping_total}}</td>
            </tr>
            <tr>
                <td class="mt-total-label">Tax:</td>
                <td class="mt-total-value">{{order_totals.tax_total}}</td>
            </tr>
            <tr class="mt-total-final">
                <td class="mt-total-label"><strong>Total:</strong></td>
                <td class="mt-total-value"><strong>{{order_total}}</strong></td>
            </tr>
        </table>
    </div>

    <!-- Payment Information -->
    <div class="mt-payment-section">
        <p><strong>Payment Method:</strong> {{payment_method}}</p>
        <p><strong>Order Status:</strong> {{order_status}}</p>
    </div>

    <!-- Separation Line -->
    <div class="mt-section-separator"></div>

    <!-- DHL Shipping Label Section -->
    <div class="mt-shipping-section">
        <div class="mt-shipping-header">
            <h2>SHIPPING LABEL</h2>
            <div class="mt-dhl-branding">
                <strong>DHL Service</strong>
            </div>
        </div>

        <div class="mt-shipping-details">
            <div class="mt-shipping-info-left">
                <div class="mt-tracking-info">
                    <h3>Tracking Information</h3>
                    <p><strong>Tracking Number:</strong></p>
                    <div class="mt-tracking-number">{{dhl_tracking_number}}</div>
                    <p><strong>Service Type:</strong> {{dhl_service_type}}</p>
                    <?php if ( ! empty( $dhl_delivery_date ) ) : ?>
                        <p><strong>Expected Delivery:</strong> {{dhl_delivery_date}}</p>
                    <?php endif; ?>
                </div>

                <div class="mt-shipping-cost">
                    <?php if ( ! empty( $dhl_shipping_cost ) ) : ?>
                        <p><strong>Shipping Cost:</strong> {{dhl_shipping_cost}}</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-shipping-info-right">
                <div class="mt-shipping-addresses">
                    <div class="mt-from-address">
                        <h4>FROM:</h4>
                        <div class="mt-address-small">
                            {{company_name}}<br>
                            {{company_address}}<br>
                            {{company_city}}, {{company_postcode}}<br>
                            {{company_country}}
                        </div>
                    </div>

                    <div class="mt-to-address">
                        <h4>TO:</h4>
                        <div class="mt-address-large">
                            <strong>{{shipping_first_name}} {{shipping_last_name}}</strong><br>
                            <?php if ( ! empty( $shipping_company ) ) : ?>
                                {{shipping_company}}<br>
                            <?php endif; ?>
                            {{shipping_address_1}}<br>
                            <?php if ( ! empty( $shipping_address_2 ) ) : ?>
                                {{shipping_address_2}}<br>
                            <?php endif; ?>
                            {{shipping_city}}, {{shipping_state}} {{shipping_postcode}}<br>
                            {{shipping_country}}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barcode Section -->
        <?php if ( ! empty( $dhl_barcode_data ) ) : ?>
        <div class="mt-barcode-section">
            <div class="mt-barcode-placeholder">
                <!-- Barcode will be generated here -->
                <div class="mt-barcode-text">{{dhl_tracking_number}}</div>
                <div class="mt-barcode-visual">||||| ||||| ||||| ||||| |||||</div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <div class="mt-footer-section">
        <div class="mt-footer-info">
            <p><strong>Generated:</strong> {{current_datetime}}</p>
            <p><strong>Document:</strong> Integrated Invoice & Shipping Label</p>
        </div>
    </div>
</div>

<style>
.mt-integrated-label {
    font-family: Arial, sans-serif;
    font-size: 11px;
    line-height: 1.3;
    color: #333;
    max-width: 210mm;
    margin: 0 auto;
    padding: 10mm;
}

.mt-header-section {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 20px;
    border-bottom: 2px solid #2c3e50;
    padding-bottom: 15px;
}

.mt-company-logo img {
    max-height: 60px;
    max-width: 200px;
}

.mt-company-name {
    font-size: 24px;
    color: #2c3e50;
    margin: 0 0 10px 0;
}

.mt-company-address {
    font-size: 10px;
    line-height: 1.4;
}

.mt-document-info {
    text-align: right;
}

.mt-invoice-header h2 {
    font-size: 20px;
    color: #2c3e50;
    margin: 0 0 10px 0;
}

.mt-customer-section {
    display: flex;
    justify-content: space-between;
    margin-bottom: 20px;
}

.mt-billing-info, .mt-shipping-info {
    width: 48%;
}

.mt-billing-info h3, .mt-shipping-info h3 {
    color: #2c3e50;
    margin: 0 0 10px 0;
    border-bottom: 1px solid #ddd;
    padding-bottom: 5px;
}

.mt-address {
    line-height: 1.4;
}

.mt-items-section {
    margin-bottom: 20px;
}

.mt-items-section h3 {
    color: #2c3e50;
    margin: 0 0 10px 0;
}

.mt-items-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 10px;
}

.mt-items-table th,
.mt-items-table td {
    border: 1px solid #ddd;
    padding: 8px;
    text-align: left;
}

.mt-items-table th {
    background-color: #f5f5f5;
    font-weight: bold;
    color: #2c3e50;
}

.mt-item-qty,
.mt-item-price,
.mt-item-total {
    text-align: right;
    width: 80px;
}

.mt-totals-section {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 20px;
}

.mt-totals-table {
    width: 300px;
}

.mt-totals-table td {
    padding: 5px 10px;
    border: none;
}

.mt-total-label {
    text-align: right;
    font-weight: normal;
}

.mt-total-value {
    text-align: right;
    font-weight: bold;
    width: 100px;
}

.mt-total-final {
    border-top: 2px solid #2c3e50;
    font-size: 12px;
}

.mt-payment-section {
    margin-bottom: 20px;
    padding: 10px;
    background-color: #f9f9f9;
    border-left: 4px solid #3498db;
}

.mt-section-separator {
    height: 3px;
    background: linear-gradient(to right, #2c3e50, #3498db);
    margin: 30px 0;
}

.mt-shipping-section {
    background-color: #f8f9fa;
    padding: 15px;
    border: 2px solid #2c3e50;
}

.mt-shipping-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    border-bottom: 1px solid #ddd;
    padding-bottom: 10px;
}

.mt-shipping-header h2 {
    color: #2c3e50;
    margin: 0;
    font-size: 18px;
}

.mt-dhl-branding {
    color: #d40511;
    font-size: 14px;
    font-weight: bold;
}

.mt-shipping-details {
    display: flex;
    justify-content: space-between;
}

.mt-shipping-info-left {
    width: 45%;
}

.mt-shipping-info-right {
    width: 50%;
}

.mt-tracking-info h3 {
    color: #2c3e50;
    margin: 0 0 10px 0;
    font-size: 14px;
}

.mt-tracking-number {
    font-size: 16px;
    font-weight: bold;
    background-color: #fff;
    padding: 8px;
    border: 2px solid #2c3e50;
    text-align: center;
    margin: 5px 0 10px 0;
    letter-spacing: 2px;
}

.mt-shipping-addresses {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.mt-from-address h4,
.mt-to-address h4 {
    color: #2c3e50;
    margin: 0 0 5px 0;
    font-size: 12px;
}

.mt-address-small {
    font-size: 10px;
    line-height: 1.3;
}

.mt-address-large {
    font-size: 12px;
    line-height: 1.4;
    background-color: #fff;
    padding: 10px;
    border: 1px solid #ddd;
}

.mt-barcode-section {
    margin-top: 20px;
    text-align: center;
    background-color: #fff;
    padding: 15px;
    border: 1px solid #ddd;
}

.mt-barcode-text {
    font-size: 14px;
    font-weight: bold;
    margin-bottom: 10px;
    letter-spacing: 3px;
}

.mt-barcode-visual {
    font-family: "Courier New", monospace;
    font-size: 20px;
    letter-spacing: 1px;
    line-height: 1;
}

.mt-footer-section {
    margin-top: 20px;
    text-align: center;
    font-size: 9px;
    color: #666;
    border-top: 1px solid #ddd;
    padding-top: 10px;
}

@media print {
    .mt-integrated-label {
        padding: 0;
        margin: 0;
    }
    
    .mt-section-separator {
        page-break-inside: avoid;
    }
    
    .mt-shipping-section {
        page-break-inside: avoid;
    }
}
</style>