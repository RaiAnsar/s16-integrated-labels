<?php
/**
 * 6×4 Integrated Label Template
 *
 * This template combines WebToffee invoice data with DHL shipping label
 * in 6×4 inch format (152×102mm) optimized for thermal printing.
 *
 * @package MT_Integrated_Labels
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<div class="mt-integrated-label mt-label-6x4">
    <div class="mt-left-section">
        <!-- Invoice Summary -->
        <div class="mt-invoice-summary">
            <div class="mt-invoice-header">
                <h2>INV #{{invoice_number}}</h2>
                <div class="mt-order-info">Order: {{order_number}}</div>
                <div class="mt-date">{{invoice_date}}</div>
            </div>

            <div class="mt-customer-brief">
                <div class="mt-customer-name">{{customer_first_name}} {{customer_last_name}}</div>
                <?php if ( ! empty( $customer_company ) ) : ?>
                    <div class="mt-company">{{customer_company}}</div>
                <?php endif; ?>
                <div class="mt-contact">{{customer_email}}</div>
            </div>

            <div class="mt-total-summary">
                <div class="mt-total-line">
                    <span class="mt-label">Total:</span>
                    <span class="mt-value">{{order_total}}</span>
                </div>
                <div class="mt-payment-info">{{payment_method}}</div>
            </div>

            <?php if ( ! empty( $company_logo ) ) : ?>
                <div class="mt-company-logo-small">
                    <img src="{{company_logo}}" alt="{{company_name}}" />
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-right-section">
        <!-- Shipping Label -->
        <div class="mt-shipping-label">
            <div class="mt-shipping-header">
                <div class="mt-service-type">{{dhl_service_type}}</div>
                <div class="mt-dhl-logo">DHL</div>
            </div>

            <div class="mt-tracking-display">
                <div class="mt-tracking-label">Tracking:</div>
                <div class="mt-tracking-number">{{dhl_tracking_number}}</div>
            </div>

            <div class="mt-addresses">
                <div class="mt-from">
                    <div class="mt-address-label">FROM:</div>
                    <div class="mt-address-content">
                        {{company_name}}<br>
                        {{company_city}}, {{company_postcode}}
                    </div>
                </div>

                <div class="mt-to">
                    <div class="mt-address-label">TO:</div>
                    <div class="mt-address-content">
                        <strong>{{shipping_first_name}} {{shipping_last_name}}</strong><br>
                        <?php if ( ! empty( $shipping_company ) ) : ?>
                            {{shipping_company}}<br>
                        <?php endif; ?>
                        {{shipping_address_1}}<br>
                        <?php if ( ! empty( $shipping_address_2 ) ) : ?>
                            {{shipping_address_2}}<br>
                        <?php endif; ?>
                        {{shipping_city}}, {{shipping_postcode}}<br>
                        {{shipping_country}}
                    </div>
                </div>
            </div>

            <!-- Barcode Section -->
            <?php if ( ! empty( $dhl_barcode_data ) ) : ?>
            <div class="mt-barcode">
                <div class="mt-barcode-visual">||||| ||||| ||||| |||||</div>
                <div class="mt-barcode-text">{{dhl_tracking_number}}</div>
            </div>
            <?php endif; ?>

            <div class="mt-shipping-footer">
                <div class="mt-footer-left">
                    <?php if ( ! empty( $dhl_delivery_date ) ) : ?>
                        <div class="mt-delivery-date">Est: {{dhl_delivery_date}}</div>
                    <?php endif; ?>
                </div>
                <div class="mt-footer-right">
                    <div class="mt-generated-date">{{current_date}}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.mt-integrated-label.mt-label-6x4 {
    font-family: Arial, sans-serif;
    font-size: 9px;
    line-height: 1.2;
    color: #000;
    width: 152mm;
    height: 102mm;
    margin: 0;
    padding: 3mm;
    box-sizing: border-box;
    display: flex;
    border: 1px solid #000;
}

.mt-left-section {
    width: 50%;
    padding-right: 2mm;
    border-right: 1px solid #ccc;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.mt-right-section {
    width: 50%;
    padding-left: 2mm;
}

/* Invoice Section Styles */
.mt-invoice-header h2 {
    font-size: 12px;
    font-weight: bold;
    margin: 0 0 2px 0;
    color: #000;
}

.mt-order-info {
    font-size: 8px;
    margin-bottom: 1px;
}

.mt-date {
    font-size: 8px;
    color: #666;
    margin-bottom: 8px;
}

.mt-customer-brief {
    margin-bottom: 8px;
}

.mt-customer-name {
    font-weight: bold;
    font-size: 10px;
    margin-bottom: 1px;
}

.mt-company {
    font-size: 8px;
    margin-bottom: 1px;
}

.mt-contact {
    font-size: 7px;
    color: #666;
}

.mt-total-summary {
    margin-bottom: 8px;
    padding: 3px;
    background-color: #f5f5f5;
    border: 1px solid #ddd;
}

.mt-total-line {
    display: flex;
    justify-content: space-between;
    font-weight: bold;
    font-size: 10px;
    margin-bottom: 2px;
}

.mt-payment-info {
    font-size: 7px;
    color: #666;
    text-align: center;
}

.mt-company-logo-small {
    text-align: center;
    margin-top: auto;
}

.mt-company-logo-small img {
    max-width: 60px;
    max-height: 20px;
}

/* Shipping Section Styles */
.mt-shipping-label {
    height: 100%;
    display: flex;
    flex-direction: column;
}

.mt-shipping-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 6px;
    padding-bottom: 3px;
    border-bottom: 1px solid #000;
}

.mt-service-type {
    font-size: 9px;
    font-weight: bold;
}

.mt-dhl-logo {
    font-size: 12px;
    font-weight: bold;
    color: #d40511;
}

.mt-tracking-display {
    text-align: center;
    margin-bottom: 8px;
    background-color: #fff;
    border: 2px solid #000;
    padding: 3px;
}

.mt-tracking-label {
    font-size: 7px;
    margin-bottom: 1px;
}

.mt-tracking-number {
    font-size: 11px;
    font-weight: bold;
    letter-spacing: 1px;
}

.mt-addresses {
    flex: 1;
    margin-bottom: 6px;
}

.mt-from {
    margin-bottom: 6px;
}

.mt-to {
    background-color: #f9f9f9;
    padding: 3px;
    border: 1px solid #ddd;
}

.mt-address-label {
    font-size: 7px;
    font-weight: bold;
    margin-bottom: 1px;
    color: #666;
}

.mt-address-content {
    font-size: 8px;
    line-height: 1.2;
}

.mt-from .mt-address-content {
    font-size: 7px;
}

.mt-to .mt-address-content {
    font-size: 9px;
}

.mt-barcode {
    text-align: center;
    margin-bottom: 6px;
    background-color: #fff;
    padding: 3px;
    border: 1px solid #ccc;
}

.mt-barcode-visual {
    font-family: "Courier New", monospace;
    font-size: 14px;
    line-height: 1;
    letter-spacing: 0.5px;
    margin-bottom: 2px;
}

.mt-barcode-text {
    font-size: 7px;
    letter-spacing: 1px;
}

.mt-shipping-footer {
    display: flex;
    justify-content: space-between;
    font-size: 6px;
    color: #666;
    margin-top: auto;
}

.mt-delivery-date {
    font-size: 7px;
}

.mt-generated-date {
    font-size: 6px;
}

/* Print Optimizations */
@media print {
    .mt-integrated-label.mt-label-6x4 {
        margin: 0;
        padding: 2mm;
        border: none;
    }
    
    .mt-left-section {
        border-right: 1px solid #000;
    }
    
    .mt-total-summary,
    .mt-to {
        background-color: transparent !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}

/* Thermal Printer Optimizations */
@media (max-resolution: 203dpi) {
    .mt-integrated-label.mt-label-6x4 {
        font-size: 10px;
    }
    
    .mt-tracking-number {
        font-size: 12px;
    }
    
    .mt-barcode-visual {
        font-size: 16px;
    }
}
</style>