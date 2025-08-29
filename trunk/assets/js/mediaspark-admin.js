jQuery(document).ready(function($) {
    function initBulkActions() {
        try {
            var form = $('form#posts-filter, form[action*="upload.php"]');
            if (!form.length) {
                return false;
            }
            var selectors = form.find('.tablenav.top .bulkactions select[name="action"], .tablenav.bottom .bulkactions select[name="action2"]');
            if (!selectors.length) {
                return false;
            }
            selectors.off('change').on('change', function() {
                form.find('.mediaspark-bulk-input, .mediaspark-action-flag').remove();
                var action = $(this).val();
                var container = $(this).closest('.bulkactions');
                if (!container.length) {
                    container = form.find('.tablenav.top');
                }
                if (action === 'mediaspark_bulk_tag') {
                    container.append('<input type="text" name="mediaspark_bulk_tag" class="mediaspark-bulk-input" placeholder="' + mediasparkAdmin.placeholders.tag + '" style="margin-left: 10px; width: 200px; padding: 5px;" />');
                } else if (action === 'mediaspark_bulk_alt') {
                    container.append('<input type="text" name="mediaspark_bulk_alt" class="mediaspark-bulk-input" placeholder="' + mediasparkAdmin.placeholders.alt + '" style="margin-left: 10px; width: 200px; padding: 5px;" />');
                } else if (action === 'mediaspark_bulk_folder') {
                    container.append('<input type="text" name="mediaspark_bulk_folder" class="mediaspark-bulk-input" placeholder="' + mediasparkAdmin.placeholders.folder + '" style="margin-left: 10px; width: 200px; padding: 5px;" />');
                }
                container.append('<input type="hidden" class="mediaspark-action-flag" name="mediaspark_action" value="' + action + '" />');
                form.off('submit').on('submit', function(e) {
                    var selectedItems = form.find('input[name="media[]"]:checked').length;
                    if (selectedItems > 5) {
                        e.preventDefault();
                        alert(mediasparkAdmin.bulkLimitMessage);
                        return false;
                    }
                });
            });
            return true;
        } catch (e) {
            return false;
        }
    }

    // Poll for DOM readiness
    var attempts = 0;
    var maxAttempts = 20; // 10 seconds at 500ms intervals
    var pollInterval = setInterval(function() {
        attempts++;
        if (initBulkActions()) {
            clearInterval(pollInterval);
        } else if (attempts >= maxAttempts) {
            clearInterval(pollInterval);
        }
    }, 500);
});