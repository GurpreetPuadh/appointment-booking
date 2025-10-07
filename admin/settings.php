<?php
if (!defined('ABSPATH')) {
    exit;
}

$price_per_hour = AppointmentBookingDatabase::get_price_per_hour();
$admin_email = AppointmentBookingDatabase::get_admin_email();
?>

<div class="wrap">
    <h1>General Settings</h1>
    
    <?php if (isset($_GET['saved'])): ?>
    <div class="notice notice-success is-dismissible">
        <p>Settings saved successfully!</p>
    </div>
    <?php endif; ?>
    
    <form method="post" action="">
        <?php wp_nonce_field('save_general_settings'); ?>
        
        <table class="form-table">
            <tr>
                <th scope="row">Price Per Hour</th>
                <td>
                    <input type="number" name="price_per_hour" value="<?php echo esc_attr($price_per_hour); ?>" step="0.01" min="0" required>
                    <p class="description">Set the hourly rate for appointments</p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">Admin Notification Email</th>
                <td>
                    <input type="email" name="admin_email" value="<?php echo esc_attr($admin_email); ?>" required>
                    <p class="description">Email address where new booking notifications will be sent</p>
                </td>
            </tr>
        </table>
        
        <p class="submit">
            <input type="submit" name="save_general_settings" class="button button-primary" value="Save Settings">
        </p>
    </form>
</div>