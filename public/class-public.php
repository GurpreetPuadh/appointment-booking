<?php
if (!defined('ABSPATH')) {
    exit;
}

class AppointmentBookingPublic {
    
    public function __construct() {
        add_shortcode('appointment_booking', array($this, 'booking_shortcode'));
    }
    
    public function booking_shortcode($atts) {
        wp_enqueue_script('appointment-booking-public');
        wp_enqueue_style('appointment-booking-public');
        
        ob_start();
        ?>
        <div id="appointment-booking-wrapper">
            <div class="booking-steps">
                <div class="step active" data-step="1">
                    <span class="step-number">1</span>
                    <span class="step-label">Select Date</span>
                </div>
                <div class="step" data-step="2">
                    <span class="step-number">2</span>
                    <span class="step-label">Select Time</span>
                </div>
                <div class="step" data-step="3">
                    <span class="step-number">3</span>
                    <span class="step-label">Your Details</span>
                </div>
            </div>
            
            <form id="appointment-booking-form">
                <div class="step-content step-1 active">
                    <h3>Select a Date</h3>
                    <div class="form-group">
                        <label for="appointment-date">Choose Date *</label>
                        <input type="date" id="appointment-date" name="appointment_date" min="<?php echo date('Y-m-d'); ?>" required>
                        <p class="description">Only future dates are available for booking</p>
                    </div>
                    <div class="step-actions">
                        <button type="button" class="button next-step" data-next="2">Next: Choose Time</button>
                    </div>
                </div>
                
                <div class="step-content step-2">
                    <h3>Select a Time Slot</h3>
                    <div class="form-group">
                        <label>Available Time Slots</label>
                        <div id="time-slots-container">
                            <p class="info-message">Please select a date first to see available time slots.</p>
                        </div>
                        <div id="loading-slots" style="display: none;">
                            <p>Loading available time slots...</p>
                        </div>
                    </div>
                    <div class="step-actions">
                        <button type="button" class="button prev-step" data-prev="1">← Previous</button>
                        <button type="button" class="button next-step" data-next="3" disabled>Next: Your Details</button>
                    </div>
                </div>
                
                <div class="step-content step-3">
                    <h3>Your Information</h3>
                    <div id="booking-summary" class="booking-summary"></div>
                    
                    <div class="form-group">
                        <label for="customer-name">Full Name *</label>
                        <input type="text" id="customer-name" name="customer_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="customer-email">Email Address *</label>
                        <input type="email" id="customer-email" name="customer_email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="customer-phone">Phone Number *</label>
                        <input type="tel" id="customer-phone" name="customer_phone" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="customer-remarks">Additional Remarks (Optional)</label>
                        <textarea id="customer-remarks" name="customer_remarks" rows="4" placeholder="Any special requirements or notes..."></textarea>
                    </div>
                    
                    <div class="step-actions">
                        <button type="button" class="button prev-step" data-prev="2">← Previous</button>
                        <button type="submit" class="button button-primary">Book Appointment</button>
                    </div>
                </div>
                
                <?php wp_nonce_field('appointment_booking_nonce', 'booking_nonce'); ?>
            </form>
            
            <div id="booking-message"></div>
        </div>
        <?php
        return ob_get_clean();
    }
}
?>