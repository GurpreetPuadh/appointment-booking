<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$table_slots = $wpdb->prefix . 'appointment_slots';
$table_bookings = $wpdb->prefix . 'appointment_bookings';

$wpdb->query("DROP TABLE IF EXISTS $table_slots");
$wpdb->query("DROP TABLE IF EXISTS $table_bookings");

delete_option('appointment_booking_time_ranges');
delete_option('appointment_booking_price_per_hour');
delete_option('appointment_booking_admin_email');
delete_option('appointment_booking_date_specific_ranges');
?>