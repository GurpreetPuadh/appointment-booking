<?php
/*
Plugin Name: Appointment Booking
Plugin URI: https://github.com/GurpreetPuadh/appointment-booking
Description: A complete appointment booking system with admin availability management and email notifications
Version: 1.0.0
Author: Gurpreet Saini
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: appointment-booking
*/
if (!defined('ABSPATH')) {
    exit;
}

define('APPOINTMENT_BOOKING_VERSION', '1.0.0');
define('APPOINTMENT_BOOKING_PLUGIN_URL', plugin_dir_url(__FILE__));
define('APPOINTMENT_BOOKING_PLUGIN_PATH', plugin_dir_path(__FILE__));

// Include required files
require_once APPOINTMENT_BOOKING_PLUGIN_PATH . 'includes/class-database.php';
require_once APPOINTMENT_BOOKING_PLUGIN_PATH . 'includes/class-email.php';
require_once APPOINTMENT_BOOKING_PLUGIN_PATH . 'includes/functions.php';
require_once APPOINTMENT_BOOKING_PLUGIN_PATH . 'includes/class-activator.php';

class AppointmentBookingPlugin {
    
    public function __construct() {
        register_activation_hook(__FILE__, array($this, 'activate_plugin'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate_plugin'));
        
        add_action('init', array($this, 'init_plugin'));
    }
    
    public function activate_plugin() {
        AppointmentBookingActivator::activate();
    }
    
    public function deactivate_plugin() {
        wp_clear_scheduled_hook('appointment_booking_daily_cleanup');
    }
    
    public function init_plugin() {
        // Load admin and public classes
        if (is_admin()) {
            require_once APPOINTMENT_BOOKING_PLUGIN_PATH . 'admin/class-admin.php';
            new AppointmentBookingAdmin();
        }
        
        require_once APPOINTMENT_BOOKING_PLUGIN_PATH . 'public/class-public.php';
        new AppointmentBookingPublic();
        
        // Load AJAX handlers
        $this->load_ajax_handlers();
        
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }
    
    private function load_ajax_handlers() {
        // Public AJAX handlers
        add_action('wp_ajax_get_available_slots', array($this, 'ajax_get_available_slots'));
        add_action('wp_ajax_nopriv_get_available_slots', array($this, 'ajax_get_available_slots'));
        add_action('wp_ajax_submit_booking', array($this, 'ajax_submit_booking'));
        add_action('wp_ajax_nopriv_submit_booking', array($this, 'ajax_submit_booking'));
        
        // Admin AJAX handlers
        add_action('wp_ajax_get_booking_details', array($this, 'ajax_get_booking_details'));
        add_action('wp_ajax_get_booking_stats', array($this, 'ajax_get_booking_stats'));
    }
    
    // Public AJAX Methods
    public function ajax_get_available_slots() {
        // Check nonce first
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'appointment_booking_nonce')) {
            wp_send_json_error('Security check failed');
        }
        
        // Check if date is set
        if (!isset($_POST['date']) || empty($_POST['date'])) {
            wp_send_json_error('Date is required');
        }
        
        $date = sanitize_text_field($_POST['date']);
        
        // Validate date format and ensure it's not in the past
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) < strtotime(date('Y-m-d'))) {
            wp_send_json_error('Invalid date selected');
        }
        
        try {
            $slots = AppointmentBookingDatabase::generate_slots_for_date($date);
            $available_slots = array_filter($slots, function($slot) {
                return $slot['status'] === 'available';
            });
            
            if (empty($available_slots)) {
                wp_send_json_error('No available slots for the selected date. Please choose another date.');
            }
            
            $price_per_hour = AppointmentBookingDatabase::get_price_per_hour();
            $html = '<div class="time-slots-grid">';
            
            foreach ($available_slots as $slot) {
                $start_time = date('g:i A', strtotime($slot['start_time']));
                $end_time = date('g:i A', strtotime($slot['end_time']));
                $price = number_format($price_per_hour, 2);
                
                $html .= '
                    <div class="time-slot" data-date="' . esc_attr($date) . '" 
                         data-start="' . esc_attr($slot['start_time']) . '" 
                         data-end="' . esc_attr($slot['end_time']) . '" 
                         data-price="' . esc_attr($price_per_hour) . '">
                        <div class="slot-time">' . $start_time . ' - ' . $end_time . '</div>
                        <div class="slot-price">$' . $price . '</div>
                        <div class="slot-duration">1 hour</div>
                    </div>';
            }
            
            $html .= '</div>';
            
            wp_send_json_success($html);
            
        } catch (Exception $e) {
            wp_send_json_error('Error loading time slots. Please try again.');
        }
    }
    
    public function ajax_submit_booking() {
        // Check nonce first
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'appointment_booking_nonce')) {
            wp_send_json_error('Security check failed');
        }
        
        // Validate required fields
        $required_fields = array('customer_name', 'customer_email', 'customer_phone', 'appointment_date', 'start_time', 'end_time', 'total_price');
        foreach ($required_fields as $field) {
            if (!isset($_POST[$field]) || empty($_POST[$field])) {
                wp_send_json_error('Please fill all required fields');
            }
        }
        
        $booking_data = array(
            'name' => sanitize_text_field($_POST['customer_name']),
            'email' => sanitize_email($_POST['customer_email']),
            'phone' => sanitize_text_field($_POST['customer_phone']),
            'remarks' => isset($_POST['customer_remarks']) ? sanitize_textarea_field($_POST['customer_remarks']) : '',
            'date' => sanitize_text_field($_POST['appointment_date']),
            'start_time' => sanitize_text_field($_POST['start_time']),
            'end_time' => sanitize_text_field($_POST['end_time']),
            'total_price' => floatval($_POST['total_price'])
        );
        
        // Additional validation
        if (empty($booking_data['name']) || empty($booking_data['email']) || empty($booking_data['phone'])) {
            wp_send_json_error('Please fill all required fields');
        }
        
        if (!is_email($booking_data['email'])) {
            wp_send_json_error('Please enter a valid email address');
        }
        
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $booking_data['date']) || strtotime($booking_data['date']) < strtotime(date('Y-m-d'))) {
            wp_send_json_error('Invalid date selected');
        }
        
        try {
            $booking_id = AppointmentBookingDatabase::create_booking($booking_data);
            
            if ($booking_id) {
                $this->send_admin_notification($booking_data, $booking_id);
                wp_send_json_success('Your appointment request has been submitted successfully! We will contact you soon to confirm your booking.');
            } else {
                wp_send_json_error('Sorry, there was an error processing your booking. Please try again.');
            }
            
        } catch (Exception $e) {
            wp_send_json_error('Database error occurred. Please try again.');
        }
    }
    
    // Admin AJAX Methods
    public function ajax_get_booking_details() {
        if (!wp_verify_nonce($_POST['nonce'], 'appointment_booking_admin_nonce')) {
            wp_send_json_error('Security check failed');
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $booking_id = intval($_POST['booking_id']);
        $booking = AppointmentBookingDatabase::get_booking($booking_id);
        
        if (!$booking) {
            wp_send_json_error('Booking not found');
        }
        
        $html = '
            <h3>Booking Details #' . $booking['id'] . '</h3>
            <table class="widefat">
                <tr>
                    <th>Customer Name:</th>
                    <td>' . esc_html($booking['customer_name']) . '</td>
                </tr>
                <tr>
                    <th>Email:</th>
                    <td>' . esc_html($booking['customer_email']) . '</td>
                </tr>
                <tr>
                    <th>Phone:</th>
                    <td>' . esc_html($booking['customer_phone']) . '</td>
                </tr>
                <tr>
                    <th>Date:</th>
                    <td>' . date('F j, Y', strtotime($booking['appointment_date'])) . '</td>
                </tr>
                <tr>
                    <th>Time:</th>
                    <td>' . date('g:i A', strtotime($booking['start_time'])) . ' - ' . date('g:i A', strtotime($booking['end_time'])) . '</td>
                </tr>
                <tr>
                    <th>Price:</th>
                    <td>$' . number_format($booking['total_price'], 2) . '</td>
                </tr>
                <tr>
                    <th>Status:</th>
                    <td>' . ucfirst($booking['status']) . '</td>
                </tr>';
        
        if (!empty($booking['remarks'])) {
            $html .= '
                <tr>
                    <th>Customer Remarks:</th>
                    <td>' . nl2br(esc_html($booking['remarks'])) . '</td>
                </tr>';
        }
        
        if (!empty($booking['admin_remarks'])) {
            $html .= '
                <tr>
                    <th>Admin Remarks:</th>
                    <td>' . nl2br(esc_html($booking['admin_remarks'])) . '</td>
                </tr>';
        }
        
        $html .= '
                <tr>
                    <th>Booked On:</th>
                    <td>' . date('F j, Y g:i A', strtotime($booking['created_at'])) . '</td>
                </tr>
            </table>';
        
        wp_send_json_success($html);
    }
    
    public function ajax_get_booking_stats() {
        if (!wp_verify_nonce($_POST['nonce'], 'appointment_booking_admin_nonce')) {
            wp_send_json_error('Security check failed');
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        global $wpdb;
        $table_bookings = $wpdb->prefix . 'appointment_bookings';
        $today = date('Y-m-d');
        
        $stats = array(
            'today' => $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_bookings WHERE appointment_date = %s", $today)),
            'pending' => $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_bookings WHERE status = %s", 'pending')),
            'confirmed_today' => $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_bookings WHERE appointment_date = %s AND status = %s", $today, 'confirmed'))
        );
        
        wp_send_json_success($stats);
    }
    
    private function send_admin_notification($booking_data, $booking_id) {
        $admin_email = AppointmentBookingDatabase::get_admin_email();
        $subject = 'New Appointment Booking Request - #' . $booking_id;
        
        $message = "New appointment booking request received:\n\n";
        $message .= "Booking ID: #" . $booking_id . "\n";
        $message .= "Customer Name: " . $booking_data['name'] . "\n";
        $message .= "Email: " . $booking_data['email'] . "\n";
        $message .= "Phone: " . $booking_data['phone'] . "\n";
        $message .= "Date: " . date('F j, Y', strtotime($booking_data['date'])) . "\n";
        $message .= "Time: " . date('g:i A', strtotime($booking_data['start_time'])) . " - " . date('g:i A', strtotime($booking_data['end_time'])) . "\n";
        $message .= "Total Price: $" . number_format($booking_data['total_price'], 2) . "\n";
        
        if (!empty($booking_data['remarks'])) {
            $message .= "Remarks: " . $booking_data['remarks'] . "\n";
        }
        
        $message .= "\nPlease login to your WordPress admin to confirm or cancel this appointment.";
        
        wp_mail($admin_email, $subject, $message);
    }
    
    public function enqueue_public_scripts() {
        wp_enqueue_style('appointment-booking-public', APPOINTMENT_BOOKING_PLUGIN_URL . 'assets/css/public-style.css', array(), APPOINTMENT_BOOKING_VERSION);
        wp_enqueue_script('appointment-booking-public', APPOINTMENT_BOOKING_PLUGIN_URL . 'assets/js/public-script.js', array('jquery'), APPOINTMENT_BOOKING_VERSION, true);
        
        wp_localize_script('appointment-booking-public', 'appointment_booking_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('appointment_booking_nonce')
        ));
    }
    
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'appointment-booking') === false) {
            return;
        }
        
        wp_enqueue_style('appointment-booking-admin', APPOINTMENT_BOOKING_PLUGIN_URL . 'assets/css/admin-style.css', array(), APPOINTMENT_BOOKING_VERSION);
        wp_enqueue_script('appointment-booking-admin', APPOINTMENT_BOOKING_PLUGIN_URL . 'assets/js/admin-script.js', array('jquery'), APPOINTMENT_BOOKING_VERSION, true);
        
        wp_localize_script('appointment-booking-admin', 'appointment_booking_admin_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('appointment_booking_admin_nonce')
        ));
    }
}

new AppointmentBookingPlugin();
?>