<?php
if (!defined('ABSPATH')) {
    exit;
}

function appointment_booking_get_available_dates() {
    $dates = array();
    $today = date('Y-m-d');
    
    for ($i = 0; $i < 30; $i++) {
        $date = date('Y-m-d', strtotime($today . ' + ' . $i . ' days'));
        $slots = AppointmentBookingDatabase::generate_slots_for_date($date);
        $available_slots = array_filter($slots, function($slot) {
            return $slot['status'] === 'available';
        });
        
        if (!empty($available_slots)) {
            $dates[] = $date;
        }
    }
    
    return $dates;
}

function appointment_booking_format_time($time) {
    return date('g:i A', strtotime($time));
}

function appointment_booking_format_date($date) {
    return date('F j, Y', strtotime($date));
}

function appointment_booking_cleanup_old_slots() {
    AppointmentBookingDatabase::cleanup_past_slots();
}

add_action('appointment_booking_daily_cleanup', 'appointment_booking_cleanup_old_slots');

if (!wp_next_scheduled('appointment_booking_daily_cleanup')) {
    wp_schedule_event(time(), 'daily', 'appointment_booking_daily_cleanup');
}
?>