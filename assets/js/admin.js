/**
 * MediaTronixs Integrated Labels - Admin Interface JavaScript
 *
 * This file handles all JavaScript functionality for the plugin's admin interface
 * including AJAX requests, form validation, progress indicators, bulk processing,
 * and WordPress admin integration.
 *
 * @package MT_Integrated_Labels
 * @since   1.0.0
 */

(function($) {
    'use strict';

    /**
     * Main admin object for MT Integrated Labels
     */
    var MTLabelsAdmin = {
        
        // Configuration
        config: {
            ajaxTimeout: 30000,
            progressUpdateInterval: 1000,
            maxRetries: 3
        },

        // Cache jQuery objects
        cache: {},

        // Current processing state
        state: {
            isProcessing: false,
            currentRetry: 0,
            bulkQueue: [],
            bulkProgress: 0
        },

        /**
         * Initialize the admin interface
         */
        init: function() {
            this.cacheElements();
            this.bindEvents();
            this.initializeComponents();
        },

        /**
         * Cache frequently used DOM elements
         */
        cacheElements: function() {
            this.cache = {
                $document: $(document),
                $body: $('body'),
                $adminWrap: $('.mt-admin-wrap'),
                $orderMetabox: $('.mt-order-metabox'),
                $templateSelector: $('.mt-template-selector'),
                $generateButtons: $('.mt-generate-label-btn'),
                $bulkActionsForm: $('#mt-bulk-actions-form'),
                $bulkProcessBtn: $('#mt-bulk-process-btn'),
                $progressContainer: $('.mt-progress-container'),
                $progressBar: $('.mt-progress-bar'),
                $progressFill: $('.mt-progress-fill'),
                $progressText: $('.mt-progress-text'),
                $notices: $('.mt-notice'),
                $statusItems: $('.mt-status-item')
            };
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            var self = this;

            // Label generation buttons
            this.cache.$document.on('click', '.mt-generate-label-btn', function(e) {
                e.preventDefault();
                var $btn = $(this);
                var orderId = $btn.data('order-id');
                var template = $btn.data('template') || self.getSelectedTemplate();
                
                self.generateLabel(orderId, template, $btn);
            });

            // Template selection
            this.cache.$document.on('change', '.mt-template-selector input[type="radio"]', function() {
                self.handleTemplateSelection($(this));
            });

            // Bulk processing
            this.cache.$bulkProcessBtn.on('click', function(e) {
                e.preventDefault();
                self.handleBulkProcessing();
            });

            // Settings form submission
            this.cache.$document.on('submit', '#mt-settings-form', function(e) {
                e.preventDefault();
                self.saveSettings($(this));
            });

            // Order actions in WooCommerce admin
            this.cache.$document.on('click', '.mt-order-action', function(e) {
                e.preventDefault();
                var $btn = $(this);
                var action = $btn.data('action');
                var orderId = $btn.data('order-id');
                
                self.handleOrderAction(action, orderId, $btn);
            });

            // Dismiss notices
            this.cache.$document.on('click', '.mt-notice .notice-dismiss', function() {
                $(this).closest('.mt-notice').fadeOut();
            });

            // Prevent double submissions
            this.cache.$document.on('submit', 'form', function() {
                var $form = $(this);
                var $submit = $form.find('input[type="submit"], button[type="submit"]');
                
                if ($submit.prop('disabled')) {
                    return false;
                }
                
                $submit.prop('disabled', true);
                setTimeout(function() {
                    $submit.prop('disabled', false);
                }, 2000);
            });
        },

        /**
         * Initialize components
         */
        initializeComponents: function() {
            this.updateOrderStatuses();
            this.initializeTooltips();
            this.checkSystemStatus();
        },

        /**
         * Generate integrated label for an order
         */
        generateLabel: function(orderId, template, $button) {
            if (this.state.isProcessing) {
                this.showNotice('Another operation is in progress. Please wait.', 'warning');
                return;
            }

            if (!orderId) {
                this.showNotice('Order ID is required.', 'error');
                return;
            }

            var self = this;
            var originalText = $button.text();
            
            this.state.isProcessing = true;
            $button.addClass('mt-loading').text('Generating...');

            var data = {
                action: 'mt_generate_integrated_label',
                order_id: orderId,
                template: template || 'a4',
                nonce: mtLabelsAdmin.nonce
            };

            $.ajax({
                url: mtLabelsAdmin.ajaxurl,
                type: 'POST',
                data: data,
                timeout: this.config.ajaxTimeout,
                success: function(response) {
                    self.handleLabelResponse(response, $button, originalText);
                },
                error: function(xhr, status, error) {
                    self.handleAjaxError(xhr, status, error, $button, originalText);
                }
            });
        },

        /**
         * Handle label generation response
         */
        handleLabelResponse: function(response, $button, originalText) {
            this.state.isProcessing = false;
            $button.removeClass('mt-loading').text(originalText);

            if (response.success) {
                this.showNotice('Label generated successfully!', 'success');
                
                if (response.data.download_url) {
                    // Create download link
                    var $downloadLink = $('<a>')
                        .attr('href', response.data.download_url)
                        .attr('target', '_blank')
                        .addClass('mt-btn primary')
                        .text('Download PDF');
                    
                    $button.after($downloadLink);
                    
                    // Auto-download if preference is set
                    if (mtLabelsAdmin.autoDownload) {
                        window.open(response.data.download_url, '_blank');
                    }
                }

                // Update order status if provided
                if (response.data.status_update) {
                    this.updateOrderStatus(response.data.order_id, response.data.status_update);
                }
            } else {
                var message = response.data && response.data.message ? 
                    response.data.message : 'Failed to generate label.';
                this.showNotice(message, 'error');
            }
        },

        /**
         * Handle AJAX errors
         */
        handleAjaxError: function(xhr, status, error, $button, originalText) {
            this.state.isProcessing = false;
            $button.removeClass('mt-loading').text(originalText);

            var message = 'An error occurred while processing your request.';
            
            if (status === 'timeout') {
                message = 'Request timed out. Please try again.';
            } else if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                message = xhr.responseJSON.data.message;
            }

            this.showNotice(message, 'error');

            // Retry logic for certain errors
            if (this.state.currentRetry < this.config.maxRetries && status !== 'abort') {
                this.state.currentRetry++;
                setTimeout(function() {
                    $button.click();
                }, 2000);
            } else {
                this.state.currentRetry = 0;
            }
        },

        /**
         * Handle template selection
         */
        handleTemplateSelection: function($radio) {
            var template = $radio.val();
            var $container = $radio.closest('.mt-template-selector');
            
            // Update visual selection
            $container.find('.mt-template-option').removeClass('selected');
            $radio.closest('.mt-template-option').addClass('selected');

            // Update preview if available
            this.updateTemplatePreview(template);

            // Store selection in local storage
            localStorage.setItem('mt_preferred_template', template);
        },

        /**
         * Get currently selected template
         */
        getSelectedTemplate: function() {
            var $selected = $('.mt-template-selector input[type="radio"]:checked');
            if ($selected.length) {
                return $selected.val();
            }
            
            // Fallback to stored preference
            return localStorage.getItem('mt_preferred_template') || 'a4';
        },

        /**
         * Update template preview
         */
        updateTemplatePreview: function(template) {
            var $preview = $('.mt-template-preview-container');
            if ($preview.length) {
                $preview.attr('data-template', template);
                // Additional preview logic can be added here
            }
        },

        /**
         * Handle bulk processing
         */
        handleBulkProcessing: function() {
            var $form = this.cache.$bulkActionsForm;
            var $checkedOrders = $form.find('input[name="order_ids[]"]:checked');
            
            if ($checkedOrders.length === 0) {
                this.showNotice('Please select at least one order.', 'warning');
                return;
            }

            var orderIds = [];
            $checkedOrders.each(function() {
                orderIds.push($(this).val());
            });

            if (!confirm('Generate labels for ' + orderIds.length + ' orders?')) {
                return;
            }

            this.processBulkOrders(orderIds);
        },

        /**
         * Process orders in bulk
         */
        processBulkOrders: function(orderIds) {
            this.state.bulkQueue = orderIds.slice();
            this.state.bulkProgress = 0;
            
            this.showProgressBar();
            this.processBulkQueue();
        },

        /**
         * Process bulk queue
         */
        processBulkQueue: function() {
            if (this.state.bulkQueue.length === 0) {
                this.hideProgressBar();
                this.showNotice('Bulk processing completed!', 'success');
                return;
            }

            var self = this;
            var orderId = this.state.bulkQueue.shift();
            var template = this.getSelectedTemplate();

            var data = {
                action: 'mt_generate_integrated_label',
                order_id: orderId,
                template: template,
                bulk: true,
                nonce: mtLabelsAdmin.nonce
            };

            $.ajax({
                url: mtLabelsAdmin.ajaxurl,
                type: 'POST',
                data: data,
                timeout: this.config.ajaxTimeout,
                success: function(response) {
                    self.updateBulkProgress();
                    setTimeout(function() {
                        self.processBulkQueue();
                    }, 500); // Small delay to prevent overwhelming server
                },
                error: function() {
                    self.updateBulkProgress();
                    // Continue with next order even if one fails
                    setTimeout(function() {
                        self.processBulkQueue();
                    }, 500);
                }
            });
        },

        /**
         * Update bulk progress
         */
        updateBulkProgress: function() {
            var total = this.state.bulkQueue.length + this.state.bulkProgress + 1;
            this.state.bulkProgress++;
            var percentage = Math.round((this.state.bulkProgress / total) * 100);
            
            this.cache.$progressFill.css('width', percentage + '%');
            this.cache.$progressText.text('Processing... ' + this.state.bulkProgress + '/' + total);
        },

        /**
         * Show progress bar
         */
        showProgressBar: function() {
            this.cache.$progressContainer.show();
            this.cache.$bulkProcessBtn.prop('disabled', true);
        },

        /**
         * Hide progress bar
         */
        hideProgressBar: function() {
            this.cache.$progressContainer.hide();
            this.cache.$bulkProcessBtn.prop('disabled', false);
            this.cache.$progressFill.css('width', '0%');
            this.cache.$progressText.text('');
        },

        /**
         * Save plugin settings
         */
        saveSettings: function($form) {
            var self = this;
            var $submitBtn = $form.find('input[type="submit"]');
            var originalText = $submitBtn.val();
            
            $submitBtn.val('Saving...').prop('disabled', true);

            $.ajax({
                url: mtLabelsAdmin.ajaxurl,
                type: 'POST',
                data: $form.serialize() + '&action=mt_save_settings&nonce=' + mtLabelsAdmin.nonce,
                success: function(response) {
                    $submitBtn.val(originalText).prop('disabled', false);
                    
                    if (response.success) {
                        self.showNotice('Settings saved successfully!', 'success');
                    } else {
                        var message = response.data && response.data.message ? 
                            response.data.message : 'Failed to save settings.';
                        self.showNotice(message, 'error');
                    }
                },
                error: function() {
                    $submitBtn.val(originalText).prop('disabled', false);
                    self.showNotice('An error occurred while saving settings.', 'error');
                }
            });
        },

        /**
         * Handle order actions
         */
        handleOrderAction: function(action, orderId, $button) {
            var self = this;
            var data = {
                action: 'mt_order_action',
                order_action: action,
                order_id: orderId,
                nonce: mtLabelsAdmin.nonce
            };

            $button.addClass('mt-loading');

            $.ajax({
                url: mtLabelsAdmin.ajaxurl,
                type: 'POST',
                data: data,
                success: function(response) {
                    $button.removeClass('mt-loading');
                    
                    if (response.success) {
                        self.showNotice('Action completed successfully!', 'success');
                        
                        // Refresh page if needed
                        if (response.data.reload) {
                            location.reload();
                        }
                    } else {
                        var message = response.data && response.data.message ? 
                            response.data.message : 'Action failed.';
                        self.showNotice(message, 'error');
                    }
                },
                error: function() {
                    $button.removeClass('mt-loading');
                    self.showNotice('An error occurred while performing the action.', 'error');
                }
            });
        },

        /**
         * Update order statuses
         */
        updateOrderStatuses: function() {
            var self = this;
            var $statusItems = this.cache.$statusItems;
            
            if ($statusItems.length === 0) return;

            var orderIds = [];
            $statusItems.each(function() {
                var orderId = $(this).data('order-id');
                if (orderId) {
                    orderIds.push(orderId);
                }
            });

            if (orderIds.length === 0) return;

            $.ajax({
                url: mtLabelsAdmin.ajaxurl,
                type: 'POST',
                data: {
                    action: 'mt_check_order_statuses',
                    order_ids: orderIds,
                    nonce: mtLabelsAdmin.nonce
                },
                success: function(response) {
                    if (response.success && response.data) {
                        self.updateStatusDisplay(response.data);
                    }
                }
            });
        },

        /**
         * Update status display
         */
        updateStatusDisplay: function(statusData) {
            var self = this;
            
            $.each(statusData, function(orderId, status) {
                var $statusItem = $('.mt-status-item[data-order-id="' + orderId + '"]');
                
                if ($statusItem.length) {
                    $statusItem.removeClass('ready pending error')
                           .addClass(status.class);
                    
                    $statusItem.find('.mt-status-text').text(status.text);
                }
            });
        },

        /**
         * Update single order status
         */
        updateOrderStatus: function(orderId, statusUpdate) {
            var $statusItem = $('.mt-status-item[data-order-id="' + orderId + '"]');
            
            if ($statusItem.length && statusUpdate) {
                $statusItem.removeClass('ready pending error')
                           .addClass(statusUpdate.class);
                
                $statusItem.find('.mt-status-text').text(statusUpdate.text);
            }
        },

        /**
         * Show notice message
         */
        showNotice: function(message, type) {
            type = type || 'info';
            
            var $notice = $('<div class="mt-notice ' + type + '">')
                .html('<div class="mt-notice-message">' + message + '</div>')
                .hide();
            
            // Add to page
            if (this.cache.$adminWrap.length) {
                this.cache.$adminWrap.prepend($notice);
            } else {
                $('body').prepend($notice);
            }
            
            $notice.slideDown();
            
            // Auto-hide after 5 seconds for success/info messages
            if (type === 'success' || type === 'info') {
                setTimeout(function() {
                    $notice.slideUp(function() {
                        $notice.remove();
                    });
                }, 5000);
            }
        },

        /**
         * Initialize tooltips
         */
        initializeTooltips: function() {
            // Simple tooltip implementation
            this.cache.$document.on('mouseenter', '[data-tooltip]', function() {
                var $this = $(this);
                var tooltipText = $this.data('tooltip');
                
                if (tooltipText) {
                    var $tooltip = $('<div class="mt-tooltip">')
                        .text(tooltipText)
                        .appendTo('body');
                    
                    var offset = $this.offset();
                    $tooltip.css({
                        top: offset.top - $tooltip.outerHeight() - 5,
                        left: offset.left + ($this.outerWidth() / 2) - ($tooltip.outerWidth() / 2)
                    }).fadeIn(200);
                    
                    $this.data('tooltip-element', $tooltip);
                }
            });
            
            this.cache.$document.on('mouseleave', '[data-tooltip]', function() {
                var $tooltip = $(this).data('tooltip-element');
                if ($tooltip) {
                    $tooltip.fadeOut(200, function() {
                        $tooltip.remove();
                    });
                }
            });
        },

        /**
         * Check system status
         */
        checkSystemStatus: function() {
            var self = this;
            
            $.ajax({
                url: mtLabelsAdmin.ajaxurl,
                type: 'POST',
                data: {
                    action: 'mt_check_system_status',
                    nonce: mtLabelsAdmin.nonce
                },
                success: function(response) {
                    if (response.success && response.data) {
                        self.updateSystemStatus(response.data);
                    }
                }
            });
        },

        /**
         * Update system status display
         */
        updateSystemStatus: function(statusData) {
            // Update dependency status indicators
            if (statusData.dependencies) {
                $.each(statusData.dependencies, function(key, status) {
                    var $indicator = $('.mt-dependency-status[data-dependency="' + key + '"]');
                    if ($indicator.length) {
                        $indicator.removeClass('ready error')
                                 .addClass(status.available ? 'ready' : 'error');
                    }
                });
            }
        }
    };

    // Initialize when document is ready
    $(function() {
        // Only initialize if we're on a MediaTronixs Labels admin page
        if (typeof mtLabelsAdmin !== 'undefined') {
            MTLabelsAdmin.init();
        }
    });

    // Expose to global scope for external access
    window.MTLabelsAdmin = MTLabelsAdmin;

})(jQuery);