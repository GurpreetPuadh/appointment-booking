<?php
if (!defined('ABSPATH')) {
    exit;
}

class AppointmentBookingDatabase {

    public static function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $table_slots = $wpdb->prefix . 'appointment_slots';
        $table_bookings = $wpdb->prefix . 'appointment_bookings';

        $sql_slots = "CREATE TABLE $table_slots (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            slot_date date NOT NULL,
            start_time time NOT NULL,
            end_time time NOT NULL,
            status varchar(20) DEFAULT 'available',
            price decimal(10,2) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY slot_date (slot_date),
            KEY status (status)
        ) $charset_collate;";

        $sql_bookings = "CREATE TABLE $table_bookings (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            customer_name varchar(255) NOT NULL,
            customer_email varchar(255) NOT NULL,
            customer_phone varchar(20) NOT NULL,
            remarks text,
            appointment_date date NOT NULL,
            start_time time NOT NULL,
            end_time time NOT NULL,
            total_price decimal(10,2) NOT NULL,
            status varchar(20) DEFAULT 'pending',
            admin_remarks text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY appointment_date (appointment_date),
            KEY status (status),
            KEY customer_email (customer_email)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql_slots);
        dbDelta($sql_bookings);
    }

    public static function save_time_ranges($time_ranges) {
        return update_option('appointment_booking_time_ranges', json_encode($time_ranges));
    }

    public static function get_time_ranges() {
        $ranges = get_option('appointment_booking_time_ranges', '[]');
        return json_decode($ranges, true);
    }

    public static function save_price_per_hour($price) {
        return update_option('appointment_booking_price_per_hour', floatval($price));
    }

    public static function get_price_per_hour() {
        return floatval(get_option('appointment_booking_price_per_hour', 50));
    }

    public static function save_admin_email($email) {
        return update_option('appointment_booking_admin_email', sanitize_email($email));
    }

    public static function get_admin_email() {
        return get_option('appointment_booking_admin_email', get_option('admin_email'));
    }

    public static function get_slots_for_date($date) {
        global $wpdb;
        $table_slots = $wpdb->prefix . 'appointment_slots';

        return $wpdb->get_results($wpdb->prepare("
            SELECT * FROM $table_slots 
            WHERE slot_date = %s 
            ORDER BY start_time ASC
        ", $date), ARRAY_A);
    }

    public static function create_booking($booking_data) {
        global $wpdb;
        $table_bookings = $wpdb->prefix . 'appointment_bookings';

        $result = $wpdb->insert(
            $table_bookings,
            array(
                'customer_name' => sanitize_text_field($booking_data['name']),
                'customer_email' => sanitize_email($booking_data['email']),
                'customer_phone' => sanitize_text_field($booking_data['phone']),
                'remarks' => sanitize_textarea_field($booking_data['remarks']),
                'appointment_date' => $booking_data['date'],
                'start_time' => $booking_data['start_time'],
                'end_time' => $booking_data['end_time'],
                'total_price' => floatval($booking_data['total_price']),
                'status' => 'pending'
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%s')
        );

        if ($result) {
            self::update_slot_status($booking_data['date'], $booking_data['start_time'], 'booked');
            return $wpdb->insert_id;
        }

        return false;
    }

    public static function update_slot_status($date, $start_time, $status) {
        global $wpdb;
        $table_slots = $wpdb->prefix . 'appointment_slots';

        return $wpdb->update(
            $table_slots,
            array('status' => $status),
            array(
                'slot_date' => $date,
                'start_time' => $start_time
            ),
            array('%s'),
            array('%s', '%s')
        );
    }

    public static function get_booking($booking_id) {
        global $wpdb;
        $table_bookings = $wpdb->prefix . 'appointment_bookings';

        return $wpdb->get_row($wpdb->prepare("
            SELECT * FROM $table_bookings 
            WHERE id = %d
        ", $booking_id), ARRAY_A);
    }

    public static function get_all_bookings() {
        global $wpdb;
        $table_bookings = $wpdb->prefix . 'appointment_bookings';

        return $wpdb->get_results("
            SELECT * FROM $table_bookings 
            ORDER BY appointment_date DESC, start_time DESC
        ", ARRAY_A);
    }

    public static function update_booking_status($booking_id, $status, $admin_remarks = '') {
        global $wpdb;
        $table_bookings = $wpdb->prefix . 'appointment_bookings';

        $data = array('status' => $status);
        $format = array('%s');

        if (!empty($admin_remarks)) {
            $data['admin_remarks'] = sanitize_textarea_field($admin_remarks);
            $format[] = '%s';
        }

        $result = $wpdb->update(
            $table_bookings,
            $data,
            array('id' => $booking_id),
            $format,
            array('%d')
        );

        if ($result) {
            $booking = self::get_booking($booking_id);
            if ($booking) {
                if ($status === 'confirmed') {
                    self::update_slot_status($booking['appointment_date'], $booking['start_time'], 'booked');
                } elseif ($status === 'cancelled') {
                    self::update_slot_status($booking['appointment_date'], $booking['start_time'], 'available');
                }
            }
        }

        return $result;
    }

    public static function delete_booking($booking_id) {
        global $wpdb;
        $table_bookings = $wpdb->prefix . 'appointment_bookings';
        $booking = self::get_booking($booking_id);

        if ($booking) {
            self::update_slot_status($booking['appointment_date'], $booking['start_time'], 'available');
        }

        return $wpdb->delete(
            $table_bookings,
            array('id' => $booking_id),
            array('%d')
        );
    }

    public static function cleanup_past_slots() {
        global $wpdb;
        $table_slots = $wpdb->prefix . 'appointment_slots';
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        return $wpdb->query($wpdb->prepare("
            DELETE FROM $table_slots 
            WHERE slot_date < %s
        ", $yesterday));
    }

    public static function save_date_specific_ranges($date, $time_ranges) {
        $all_ranges = get_option('appointment_booking_date_specific_ranges', array());
        $all_ranges[$date] = $time_ranges;
        return update_option('appointment_booking_date_specific_ranges', $all_ranges);
    }

    public static function get_date_specific_ranges() {
        return get_option('appointment_booking_date_specific_ranges', array());
    }

    public static function get_date_specific_ranges_for_date($date) {
        $all_ranges = self::get_date_specific_ranges();
        return isset($all_ranges[$date]) ? $all_ranges[$date] : array();
    }

    public static function delete_date_specific_ranges($date) {
        $all_ranges = get_option('appointment_booking_date_specific_ranges', array());
        if (isset($all_ranges[$date])) {
            unset($all_ranges[$date]);
            return update_option('appointment_booking_date_specific_ranges', $all_ranges);
        }
        return false;
    }

    public static function generate_slots_for_date($date) {
        global $wpdb;

        $existing_slots = self::get_slots_for_date($date);
        if (!empty($existing_slots)) {
            return $existing_slots;
        }

        // Check for date-specific ranges first
        $date_specific_ranges = self::get_date_specific_ranges_for_date($date);
        $time_ranges = !empty($date_specific_ranges) ? $date_specific_ranges : self::get_time_ranges();

        if (empty($time_ranges)) {
            return array();
        }

        $price_per_hour = self::get_price_per_hour();
        $table_slots = $wpdb->prefix . 'appointment_slots';

        foreach ($time_ranges as $range) {
            $start_time = $range['start'];
            $end_time = $range['end'];

            $current_time = strtotime($start_time);
            $end_timestamp = strtotime($end_time);

            while ($current_time < $end_timestamp) {
                $slot_start = date('H:i:s', $current_time);
                $slot_end = date('H:i:s', $current_time + 3600);

                if (strtotime($slot_end) <= $end_timestamp) {
                    $wpdb->insert(
                        $table_slots,
                        array(
                            'slot_date' => $date,
                            'start_time' => $slot_start,
                            'end_time' => $slot_end,
                            'status' => 'available',
                            'price' => $price_per_hour
                        ),
                        array('%s', '%s', '%s', '%s', '%f')
                    );
                }

                $current_time += 3600;
            }
        }

        return self::get_slots_for_date($date);
    }
}
?>
