<?php
if (!defined('ABSPATH')) {
    exit;
}

$time_ranges = AppointmentBookingDatabase::get_time_ranges();
$date_specific_ranges = AppointmentBookingDatabase::get_date_specific_ranges();
?>

<div class="wrap">
    <h1>Availability Settings</h1>
    
    <?php if (isset($_GET['saved'])): ?>
    <div class="notice notice-success is-dismissible">
        <p>Settings saved successfully!</p>
    </div>
    <?php endif; ?>
    
    <div class="availability-tabs">
        <h2 class="nav-tab-wrapper">
            <a href="#general-availability" class="nav-tab nav-tab-active">General Availability</a>
            <a href="#date-specific-availability" class="nav-tab">Date Specific Availability</a>
        </h2>
        
        <div id="general-availability" class="tab-content active">
            <form method="post" action="">
                <?php wp_nonce_field('save_general_availability_settings'); ?>
                <input type="hidden" name="save_general_availability" value="1">
                
                <table class="form-table">
                    <tr>
                        <th scope="row">Default Time Ranges</th>
                        <td>
                            <div id="time-ranges-container">
                                <?php if (empty($time_ranges)): ?>
                                <div class="time-range-row">
                                    <input type="time" name="time_ranges[0][start]" value="09:00" required>
                                    <span> to </span>
                                    <input type="time" name="time_ranges[0][end]" value="17:00" required>
                                    <button type="button" class="button remove-time-range">Remove</button>
                                </div>
                                <?php else: ?>
                                <?php foreach ($time_ranges as $index => $range): ?>
                                <div class="time-range-row">
                                    <input type="time" name="time_ranges[<?php echo $index; ?>][start]" value="<?php echo esc_attr($range['start']); ?>" required>
                                    <span> to </span>
                                    <input type="time" name="time_ranges[<?php echo $index; ?>][end]" value="<?php echo esc_attr($range['end']); ?>" required>
                                    <button type="button" class="button remove-time-range" <?php echo count($time_ranges) <= 1 ? 'disabled' : ''; ?>>Remove</button>
                                </div>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <button type="button" id="add-time-range" class="button">Add Time Range</button>
                            <p class="description">These time ranges will be used for all dates unless overridden by date-specific settings.</p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <input type="submit" name="save_general_availability_settings" class="button button-primary" value="Save General Settings">
                </p>
            </form>
        </div>
        
        <div id="date-specific-availability" class="tab-content">
            <form method="post" action="" id="date-specific-form">
                <?php wp_nonce_field('save_date_specific_settings'); ?>
                <input type="hidden" name="save_date_specific_availability" value="1">
                
                <table class="form-table">
                    <tr>
                        <th scope="row">Select Date</th>
                        <td>
                            <input type="date" id="specific-date" name="specific_date" min="<?php echo date('Y-m-d'); ?>" required>
                            <p class="description">Select a date to set specific time ranges</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Time Ranges for Selected Date</th>
                        <td>
                            <div id="date-specific-ranges-container">
                                <div class="time-range-row">
                                    <input type="time" name="date_specific_ranges[0][start]" value="09:00" required>
                                    <span> to </span>
                                    <input type="time" name="date_specific_ranges[0][end]" value="17:00" required>
                                    <button type="button" class="button remove-date-specific-range">Remove</button>
                                </div>
                            </div>
                            <button type="button" id="add-date-specific-range" class="button">Add Time Range</button>
                            <p class="description">Set custom time ranges for this specific date. Leave empty to use general availability.</p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <input type="submit" name="save_date_specific_settings" class="button button-primary" value="Save Date Specific Settings">
                </p>
            </form>
            
            <hr>
            
            <h3>Saved Date Specific Settings</h3>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time Ranges</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($date_specific_ranges)): ?>
                    <tr>
                        <td colspan="3" style="text-align: center;">No date-specific settings saved.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($date_specific_ranges as $date => $ranges): ?>
                    <tr>
                        <td><?php echo date('F j, Y', strtotime($date)); ?></td>
                        <td>
                            <?php foreach ($ranges as $range): ?>
                            <span class="time-range-badge">
                                <?php echo date('g:i A', strtotime($range['start'])); ?> - <?php echo date('g:i A', strtotime($range['end'])); ?>
                            </span>
                            <?php endforeach; ?>
                        </td>
                        <td>
                            <a href="#" class="button edit-date-specific" data-date="<?php echo $date; ?>">Edit</a>
                            <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=appointment-booking-availability&action=delete_date_specific&date=' . $date), 'delete_date_specific_' . $date); ?>" class="button button-link-delete" onclick="return confirm('Are you sure you want to delete settings for this date?')">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    let timeRangeIndex = <?php echo empty($time_ranges) ? 1 : count($time_ranges); ?>;
    let dateSpecificRangeIndex = 1;
    
    // Tab functionality
    $('.nav-tab').on('click', function(e) {
        e.preventDefault();
        $('.nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        
        $('.tab-content').removeClass('active');
        $($(this).attr('href')).addClass('active');
    });
    
    // General availability time ranges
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
    
    // Date specific time ranges
    $('#add-date-specific-range').on('click', function() {
        const newRow = `
            <div class="time-range-row">
                <input type="time" name="date_specific_ranges[${dateSpecificRangeIndex}][start]" value="09:00" required>
                <span> to </span>
                <input type="time" name="date_specific_ranges[${dateSpecificRangeIndex}][end]" value="17:00" required>
                <button type="button" class="button remove-date-specific-range">Remove</button>
            </div>
        `;
        
        $('#date-specific-ranges-container').append(newRow);
        dateSpecificRangeIndex++;
    });
    
    $(document).on('click', '.remove-date-specific-range', function() {
        if ($('#date-specific-ranges-container .time-range-row').length > 1) {
            $(this).closest('.time-range-row').remove();
        }
    });
    
    // Edit date specific settings
    $('.edit-date-specific').on('click', function(e) {
        e.preventDefault();
        const date = $(this).data('date');
        
        $('#specific-date').val(date);
        $('.nav-tab').removeClass('nav-tab-active');
        $('.tab-content').removeClass('active');
        $('[href="#date-specific-availability"]').addClass('nav-tab-active');
        $('#date-specific-availability').addClass('active');
        
        // Scroll to form
        $('html, body').animate({
            scrollTop: $('#date-specific-form').offset().top - 20
        }, 500);
    });
    
    // Set min date for date picker
    const today = new Date().toISOString().split('T')[0];
    $('#specific-date').attr('min', today);
});
</script>