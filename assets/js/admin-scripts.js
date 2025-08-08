jQuery(document).ready(function($) {
    'use strict';

    // Handle individual label generation
    $(document).on('click', '.mt-generate-label', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var orderId = $button.data('order-id');
        var template = $button.data('template');
        
        // Disable button and show loading
        $button.prop('disabled', true).text(mtIntegratedLabels.strings.generating);
        
        // Make AJAX request
        $.ajax({
            url: mtIntegratedLabels.ajaxurl,
            type: 'POST',
            data: {
                action: 'mt_generate_integrated_label',
                order_id: orderId,
                template: template,
                nonce: mtIntegratedLabels.nonce
            },
            success: function(response) {
                if (response.success) {
                    // Create temporary download link
                    var downloadLink = $('<a>')
                        .attr('href', response.data.download_url)
                        .attr('download', response.data.filename)
                        .css('display', 'none');
                    
                    $('body').append(downloadLink);
                    downloadLink[0].click();
                    downloadLink.remove();
                    
                    // Show success message
                    if (response.data.message) {
                        showNotice(response.data.message, 'success');
                    }
                } else {
                    showNotice(response.data.message || mtIntegratedLabels.strings.error, 'error');
                }
            },
            error: function() {
                showNotice(mtIntegratedLabels.strings.error, 'error');
            },
            complete: function() {
                // Re-enable button and restore text
                $button.prop('disabled', false).text(template.toUpperCase());
            }
        });
    });

    // Handle bulk generation
    $('#mt-bulk-generate').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var orderIds = [];
        var template = $('#mt-bulk-template').val();
        
        // Collect selected orders
        $('.mt-order-checkbox:checked').each(function() {
            orderIds.push($(this).val());
        });
        
        if (orderIds.length === 0) {
            showNotice('Please select at least one order.', 'error');
            return;
        }
        
        // Show progress
        $('#mt-bulk-progress').show();
        updateProgress(0, orderIds.length);
        
        // Disable button
        $button.prop('disabled', true).text(mtIntegratedLabels.strings.bulk_processing);
        
        // Make AJAX request
        $.ajax({
            url: mtIntegratedLabels.ajaxurl,
            type: 'POST',
            data: {
                action: 'mt_bulk_generate_labels',
                order_ids: orderIds,
                template: template,
                nonce: mtIntegratedLabels.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotice(response.data.message, 'success');
                    
                    // Trigger download if file is ready
                    if (response.data.download_url) {
                        window.location.href = response.data.download_url;
                    }
                } else {
                    showNotice(response.data.message || mtIntegratedLabels.strings.error, 'error');
                }
            },
            error: function() {
                showNotice(mtIntegratedLabels.strings.error, 'error');
            },
            complete: function() {
                // Re-enable button
                $button.prop('disabled', false).text(mtIntegratedLabels.strings.bulk_complete);
                $('#mt-bulk-progress').hide();
            }
        });
    });

    // Handle cache clearing
    $('#mt-clear-cache').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm(mtIntegratedLabels.strings.confirm_cache)) {
            return;
        }
        
        var $button = $(this);
        $button.prop('disabled', true);
        
        $.ajax({
            url: mtIntegratedLabels.ajaxurl,
            type: 'POST',
            data: {
                action: 'mt_clear_cache',
                nonce: mtIntegratedLabels.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotice(mtIntegratedLabels.strings.cache_cleared, 'success');
                } else {
                    showNotice(response.data.message || 'Error clearing cache.', 'error');
                }
            },
            error: function() {
                showNotice('Error clearing cache.', 'error');
            },
            complete: function() {
                $button.prop('disabled', false);
            }
        });
    });

    // Helper function to show notices
    function showNotice(message, type) {
        var noticeClass = type === 'success' ? 'notice-success' : 'notice-error';
        var $notice = $('<div class="notice ' + noticeClass + ' is-dismissible"><p>' + message + '</p></div>');
        
        $('.wrap > h1').after($notice);
        
        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            $notice.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
        
        // Make dismissible
        $notice.on('click', '.notice-dismiss', function() {
            $notice.remove();
        });
    }

    // Helper function to update progress
    function updateProgress(current, total) {
        var percentage = Math.round((current / total) * 100);
        $('.progress-fill').css('width', percentage + '%');
        $('.progress-text').text(current + ' / ' + total + ' (' + percentage + '%)');
    }

    // Select all/none functionality for bulk operations
    $('#mt-select-all').on('change', function() {
        $('.mt-order-checkbox').prop('checked', $(this).is(':checked'));
    });

    // Tab switching
    $('.nav-tab').on('click', function(e) {
        if ($(this).hasClass('nav-tab-active')) {
            e.preventDefault();
        }
    });
});