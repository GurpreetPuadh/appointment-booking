<?php
if (!defined('ABSPATH')) {
    exit;
}

class AppointmentBookingEmail {
    
    public function __construct() {
        add_action('appointment_booking_status_updated', array($this, 'send_status_notification'), 10, 2);
    }
    
    public function send_status_notification($booking_id, $new_status) {
        $booking = AppointmentBookingDatabase::get_booking($booking_id);
        
        if (!$booking) {
            return;
        }
        
        $customer_email = $booking['customer_email'];
        $customer_name = $booking['customer_name'];
        
        switch ($new_status) {
            case 'confirmed':
                $subject = 'Your Appointment Has Been Confirmed';
                $message = $this->get_confirmation_email($booking);
                break;
                
            case 'cancelled':
                $subject = 'Your Appointment Has Been Cancelled';
                $message = $this->get_cancellation_email($booking);
                break;
                
            default:
                return;
        }
        
        $headers = array('Content-Type: text/html; charset=UTF-8');
        
        wp_mail($customer_email, $subject, $message, $headers);
    }
    
    private function get_confirmation_email($booking) {
        $date = date('F j, Y', strtotime($booking['appointment_date']));
        $start_time = date('g:i A', strtotime($booking['start_time']));
        $end_time = date('g:i A', strtotime($booking['end_time']));
        $price = number_format($booking['total_price'], 2);
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #0073aa; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
                .content { padding: 20px; background: #f9f9f9; border: 1px solid #ddd; border-top: none; }
                .footer { padding: 20px; text-align: center; font-size: 12px; color: #666; }
                .booking-details { background: white; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #0073aa; }
                .button { display: inline-block; padding: 10px 20px; background: #0073aa; color: white; text-decoration: none; border-radius: 4px; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>Appointment Confirmed</h1>
            </div>
            <div class="content">
                <p>Dear <?php echo esc_html($booking['customer_name']); ?>,</p>
                
                <p>Your appointment has been confirmed. Here are your booking details:</p>
                
                <div class="booking-details">
                    <h3 style="margin-top: 0; color: #0073aa;">Appointment Details</h3>
                    <p><strong>Date:</strong> <?php echo $date; ?></p>
                    <p><strong>Time:</strong> <?php echo $start_time; ?> - <?php echo $end_time; ?></p>
                    <p><strong>Total Price:</strong> $<?php echo $price; ?></p>
                    <?php if (!empty($booking['admin_remarks'])): ?>
                    <p><strong>Additional Information:</strong><br><?php echo nl2br(esc_html($booking['admin_remarks'])); ?></p>
                    <?php endif; ?>
                </div>
                
                <p>If you need to make any changes to your appointment or have any questions, please contact us.</p>
                
                <p>We look forward to seeing you!</p>
            </div>
            <div class="footer">
                <p>Thank you for choosing our service!</p>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
    
    private function get_cancellation_email($booking) {
        $date = date('F j, Y', strtotime($booking['appointment_date']));
        $start_time = date('g:i A', strtotime($booking['start_time']));
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #dc3232; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
                .content { padding: 20px; background: #f9f9f9; border: 1px solid #ddd; border-top: none; }
                .footer { padding: 20px; text-align: center; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>Appointment Cancelled</h1>
            </div>
            <div class="content">
                <p>Dear <?php echo esc_html($booking['customer_name']); ?>,</p>
                
                <p>We're sorry to inform you that your appointment scheduled for <strong><?php echo $date; ?> at <?php echo $start_time; ?></strong> has been cancelled.</p>
                
                <?php if (!empty($booking['admin_remarks'])): ?>
                <p><strong>Reason:</strong><br><?php echo nl2br(esc_html($booking['admin_remarks'])); ?></p>
                <?php endif; ?>
                
                <p>If you have any questions or would like to schedule a new appointment, please don't hesitate to contact us.</p>
            </div>
            <div class="footer">
                <p>We hope to serve you in the future!</p>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
}

new AppointmentBookingEmail();
?>