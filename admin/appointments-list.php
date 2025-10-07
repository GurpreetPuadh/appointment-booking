<?php
if (!defined('ABSPATH')) {
    exit;
}

$bookings = AppointmentBookingDatabase::get_all_bookings();
?>

<div class="wrap">
    <h1>All Appointments</h1>
    
    <?php if (isset($_GET['updated'])): ?>
    <div class="notice notice-success is-dismissible">
        <p>Appointment updated successfully!</p>
    </div>
    <?php endif; ?>
    
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Customer Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Date & Time</th>
                <th>Duration</th>
                <th>Price</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($bookings)): ?>
            <tr>
                <td colspan="9" style="text-align: center;">No appointments found.</td>
            </tr>
            <?php else: ?>
            <?php foreach ($bookings as $booking): ?>
            <tr>
                <td><?php echo $booking['id']; ?></td>
                <td><?php echo esc_html($booking['customer_name']); ?></td>
                <td><?php echo esc_html($booking['customer_email']); ?></td>
                <td><?php echo esc_html($booking['customer_phone']); ?></td>
                <td>
                    <?php echo date('M j, Y', strtotime($booking['appointment_date'])); ?><br>
                    <?php echo date('g:i A', strtotime($booking['start_time'])); ?> - <?php echo date('g:i A', strtotime($booking['end_time'])); ?>
                </td>
                <td>1 hour</td>
                <td>$<?php echo number_format($booking['total_price'], 2); ?></td>
                <td>
                    <span class="status-badge status-<?php echo $booking['status']; ?>">
                        <?php echo ucfirst($booking['status']); ?>
                    </span>
                </td>
                <td>
                    <div class="row-actions">
                        <?php if ($booking['status'] === 'pending'): ?>
                        <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=appointment-booking-appointments&action=confirm&booking_id=' . $booking['id']), 'booking_action_' . $booking['id']); ?>" class="button button-small">Confirm</a>
                        <a href="#" class="button button-small cancel-booking" data-booking-id="<?php echo $booking['id']; ?>">Cancel</a>
                        <?php endif; ?>
                        <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=appointment-booking-appointments&action=delete&booking_id=' . $booking['id']), 'booking_action_' . $booking['id']); ?>" class="button button-small button-link-delete" onclick="return confirm('Are you sure you want to delete this booking?')">Delete</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div id="cancel-modal" style="display: none;">
    <div class="cancel-modal-content">
        <h3>Cancel Appointment</h3>
        <form id="cancel-form" method="get">
            <input type="hidden" name="page" value="appointment-booking-appointments">
            <input type="hidden" name="action" value="cancel">
            <input type="hidden" name="booking_id" id="cancel-booking-id">
            <input type="hidden" name="_wpnonce" id="cancel-nonce">
            
            <p>
                <label for="cancel-remarks">Reason for cancellation (optional):</label>
                <textarea id="cancel-remarks" name="remarks" rows="4" style="width: 100%;"></textarea>
            </p>
            
            <p>
                <button type="submit" class="button button-primary">Confirm Cancellation</button>
                <button type="button" class="button cancel-modal-close">Cancel</button>
            </p>
        </form>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    $('.cancel-booking').on('click', function(e) {
        e.preventDefault();
        const bookingId = $(this).data('booking-id');
        const nonce = '<?php echo wp_create_nonce("booking_action_" . "' + bookingId + '"); ?>';
        
        $('#cancel-booking-id').val(bookingId);
        $('#cancel-nonce').val(nonce);
        $('#cancel-modal').show();
    });
    
    $('.cancel-modal-close').on('click', function() {
        $('#cancel-modal').hide();
    });
});
</script>