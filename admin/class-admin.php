<?php
if (!defined('ABSPATH')) {
    exit;
}

class AppointmentBookingAdmin {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'handle_admin_actions'));
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'Appointment Booking',
            'Appointment Booking',
            'manage_options',
            'appointment-booking',
            array($this, 'admin_dashboard_page'),
            'dashicons-calendar-alt',
            30
        );
        
        add_submenu_page(
            'appointment-booking',
            'All Appointments',
            'All Appointments',
            'manage_options',
            'appointment-booking-appointments',
            array($this, 'appointments_page')
        );
        
        add_submenu_page(
            'appointment-booking',
            'Availability Settings',
            'Availability Settings',
            'manage_options',
            'appointment-booking-availability',
            array($this, 'availability_page')
        );
        
        add_submenu_page(
            'appointment-booking',
            'Settings',
            'Settings',
            'manage_options',
            'appointment-booking-settings',
            array($this, 'settings_page')
        );
    }
    
    public function admin_dashboard_page() {
        ?>
        <div class="wrap">
            <h1>Appointment Booking Dashboard</h1>
            <div class="appointment-booking-stats">
                <div class="stat-box">
                    <h3>Today's Appointments</h3>
                    <p><?php echo $this->get_todays_appointments_count(); ?></p>
                </div>
                <div class="stat-box">
                    <h3>Pending Requests</h3>
                    <p><?php echo $this->get_pending_appointments_count(); ?></p>
                </div>
                <div class="stat-box">
                    <h3>Confirmed Today</h3>
                    <p><?php echo $this->get_confirmed_today_count(); ?></p>
                </div>
            </div>
        </div>
        <?php
    }
    
    public function appointments_page() {
        require_once APPOINTMENT_BOOKING_PLUGIN_PATH . 'admin/appointments-list.php';
    }
    
    public function availability_page() {
        require_once APPOINTMENT_BOOKING_PLUGIN_PATH . 'admin/availability-settings.php';
    }
    
    public function settings_page() {
        require_once APPOINTMENT_BOOKING_PLUGIN_PATH . 'admin/settings.php';
    }
    
    public function handle_admin_actions() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        if (isset($_POST['save_general_availability'])) {
            $this->save_general_availability_settings();
        }
        
        if (isset($_POST['save_date_specific_availability'])) {
            $this->save_date_specific_settings();
        }
        
        if (isset($_POST['save_general_settings'])) {
            $this->save_general_settings();
        }
        
        if (isset($_GET['action']) && $_GET['action'] === 'delete_date_specific' && isset($_GET['date'])) {
            $this->delete_date_specific_settings();
        }
        
        if (isset($_GET['action']) && isset($_GET['booking_id'])) {
            $this->handle_booking_action();
        }
    }
    
    private function save_general_availability_settings() {
        if (!wp_verify_nonce($_POST['_wpnonce'], 'save_general_availability_settings')) {
            wp_die('Security check failed');
        }
        
        $time_ranges = isset($_POST['time_ranges']) ? $_POST['time_ranges'] : array();
        $sanitized_ranges = array();
        
        foreach ($time_ranges as $range) {
            if (!empty($range['start']) && !empty($range['end'])) {
                $sanitized_ranges[] = array(
                    'start' => sanitize_text_field($range['start']),
                    'end' => sanitize_text_field($range['end'])
                );
            }
        }
        
        AppointmentBookingDatabase::save_time_ranges($sanitized_ranges);
        wp_redirect(admin_url('admin.php?page=appointment-booking-availability&saved=1'));
        exit;
    }
    
    private function save_date_specific_settings() {
        if (!wp_verify_nonce($_POST['_wpnonce'], 'save_date_specific_settings')) {
            wp_die('Security check failed');
        }
        
        $date = sanitize_text_field($_POST['specific_date']);
        $time_ranges = isset($_POST['date_specific_ranges']) ? $_POST['date_specific_ranges'] : array();
        $sanitized_ranges = array();
        
        foreach ($time_ranges as $range) {
            if (!empty($range['start']) && !empty($range['end'])) {
                $sanitized_ranges[] = array(
                    'start' => sanitize_text_field($range['start']),
                    'end' => sanitize_text_field($range['end'])
                );
            }
        }
        
        if (!empty($sanitized_ranges)) {
            AppointmentBookingDatabase::save_date_specific_ranges($date, $sanitized_ranges);
            
            // Regenerate slots for this date
            AppointmentBookingDatabase::generate_slots_for_date($date);
        }
        
        wp_redirect(admin_url('admin.php?page=appointment-booking-availability&saved=1'));
        exit;
    }
    
    private function delete_date_specific_settings() {
        $date = sanitize_text_field($_GET['date']);
        
        if (!wp_verify_nonce($_GET['_wpnonce'], 'delete_date_specific_' . $date)) {
            wp_die('Security check failed');
        }
        
        AppointmentBookingDatabase::delete_date_specific_ranges($date);
        
        // Regenerate slots for this date using general availability
        AppointmentBookingDatabase::generate_slots_for_date($date);
        
        wp_redirect(admin_url('admin.php?page=appointment-booking-availability&saved=1'));
        exit;
    }
    
    private function save_general_settings() {
        if (!wp_verify_nonce($_POST['_wpnonce'], 'save_general_settings')) {
            wp_die('Security check failed');
        }
        
        $price_per_hour = floatval($_POST['price_per_hour']);
        $admin_email = sanitize_email($_POST['admin_email']);
        
        AppointmentBookingDatabase::save_price_per_hour($price_per_hour);
        AppointmentBookingDatabase::save_admin_email($admin_email);
        
        wp_redirect(admin_url('admin.php?page=appointment-booking-settings&saved=1'));
        exit;
    }
    
    private function handle_booking_action() {
        $booking_id = intval($_GET['booking_id']);
        $action = sanitize_text_field($_GET['action']);
        
        if (!wp_verify_nonce($_GET['_wpnonce'], 'booking_action_' . $booking_id)) {
            wp_die('Security check failed');
        }
        
        switch ($action) {
            case 'confirm':
                AppointmentBookingDatabase::update_booking_status($booking_id, 'confirmed', '');
                do_action('appointment_booking_status_updated', $booking_id, 'confirmed');
                break;
                
            case 'cancel':
                $remarks = isset($_GET['remarks']) ? sanitize_textarea_field($_GET['remarks']) : '';
                AppointmentBookingDatabase::update_booking_status($booking_id, 'cancelled', $remarks);
                do_action('appointment_booking_status_updated', $booking_id, 'cancelled');
                break;
                
            case 'delete':
                AppointmentBookingDatabase::delete_booking($booking_id);
                break;
        }
        
        wp_redirect(admin_url('admin.php?page=appointment-booking-appointments&updated=1'));
        exit;
    }
    
    private function get_todays_appointments_count() {
        global $wpdb;
        $table_bookings = $wpdb->prefix . 'appointment_bookings';
        $today = date('Y-m-d');
        
        return $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) FROM $table_bookings 
            WHERE appointment_date = %s
        ", $today));
    }
    
    private function get_pending_appointments_count() {
        global $wpdb;
        $table_bookings = $wpdb->prefix . 'appointment_bookings';
        
        return $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) FROM $table_bookings 
            WHERE status = %s
        ", 'pending'));
    }
    
    private function get_confirmed_today_count() {
        global $wpdb;
        $table_bookings = $wpdb->prefix . 'appointment_bookings';
        $today = date('Y-m-d');
        
        return $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) FROM $table_bookings 
            WHERE appointment_date = %s AND status = %s
        ", $today, 'confirmed'));
    }
}
?>