jQuery(document).ready(function($) {
    let timeRangeIndex = $('.time-range-row').length;
    
    $('#add-time-range').on('click', function() {
        const newRow = `
            <div class="time-range-row">
                <input type="time" name="time_ranges[${timeRangeIndex}][start]" value="09:00" required>
                <span> to </span>
                <input type="time" name="time_ranges[${timeRangeIndex}][end]" value="17:00" required>
                <button type="button" class="button remove-time-range">Remove</button>
            </div>
        `;
        
        $('#time-ranges-container').append(newRow);
        $('.remove-time-range').prop('disabled', false);
        timeRangeIndex++;
    });
    
    $(document).on('click', '.remove-time-range', function() {
        if ($('.time-range-row').length > 1) {
            $(this).closest('.time-range-row').remove();
        }
        
        if ($('.time-range-row').length === 1) {
            $('.remove-time-range').prop('disabled', true);
        }
    });
    
    $('.cancel-booking').on('click', function(e) {
        e.preventDefault();
        const bookingId = $(this).data('booking-id');
        const nonce = '<?php echo wp_create_nonce("booking_action_"); ?>' + bookingId;
        
        $('#cancel-booking-id').val(bookingId);
        $('#cancel-nonce').val(nonce);
        $('#cancel-modal').show();
    });
    
    $('.cancel-modal-close').on('click', function() {
        $('#cancel-modal').hide();
    });
    
    $(window).on('click', function(e) {
        if ($(e.target).is('#cancel-modal')) {
            $('#cancel-modal').hide();
        }
    });
    
    setInterval(function() {
        $.ajax({
            url: appointment_booking_admin_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'get_booking_stats',
                nonce: appointment_booking_admin_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    $('.stat-box:nth-child(1) p').text(response.data.today);
                    $('.stat-box:nth-child(2) p').text(response.data.pending);
                    $('.stat-box:nth-child(3) p').text(response.data.confirmed_today);
                }
            }
        });
    }, 30000);
});