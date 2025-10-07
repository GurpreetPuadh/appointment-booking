<?php
if (!defined('ABSPATH')) {
    exit;
}

class AppointmentBookingPublicAjax {
    
    public function __construct() {
        add_action('wp_ajax_get_available_slots', array($this, 'get_available_slots'));
        add_action('wp_ajax_nopriv_get_available_slots', array($this, 'get_available_slots'));
        add_action('wp_ajax_submit_booking', array($this, 'submit_booking'));
        add_action('wp_ajax_nopriv_submit_booking', array($this, 'submit_booking'));
    }
    
    public function get_available_slots() {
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
    
    public function submit_booking() {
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
}

new AppointmentBookingPublicAjax();
?>