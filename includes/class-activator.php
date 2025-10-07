<?php
if (!defined('ABSPATH')) {
    exit;
}

class AppointmentBookingActivator {
    
    public static function activate() {
    require_once APPOINTMENT_BOOKING_PLUGIN_PATH . 'includes/class-database.php';
    AppointmentBookingDatabase::create_tables();
    
    $default_settings = array(
        'price_per_hour' => 50,
        'admin_email' => get_option('admin_email'),
        'time_ranges' => json_encode(array(array('start' => '09:00', 'end' => '17:00'))),
        'date_specific_ranges' => array()
    );
    
    foreach ($default_settings as $key => $value) {
        if (!get_option('appointment_booking_' . $key)) {
            update_option('appointment_booking_' . $key, $value);
        }
    }
    
    if (!wp_next_scheduled('appointment_booking_daily_cleanup')) {
        wp_schedule_event(time(), 'daily', 'appointment_booking_daily_cleanup');
    }
}
}
?>