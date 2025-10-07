jQuery(document).ready(function($) {
    let selectedSlot = null;
    let currentStep = 1;
    
    function navigateToStep(step) {
        $('.step-content').removeClass('active');
        $('.step-content.step-' + step).addClass('active');
        
        $('.step').removeClass('active');
        $('.step[data-step="' + step + '"]').addClass('active');
        
        currentStep = step;
        
        if (step === 2) {
            const selectedDate = $('#appointment-date').val();
            if (selectedDate) {
                loadTimeSlots(selectedDate);
            }
        }
        
        if (step === 3 && selectedSlot) {
            updateBookingSummary();
        }
    }
    
    function loadTimeSlots(date) {
        $('#time-slots-container').html('<div id="loading-slots"><p>Loading available time slots...</p></div>');
        $('#loading-slots').show();
        
        $('.next-step[data-next="3"]').prop('disabled', true);
        
        $.ajax({
            url: appointment_booking_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'get_available_slots',
                date: date,
                nonce: appointment_booking_ajax.nonce
            },
            success: function(response) {
                $('#loading-slots').hide();
                
                if (response.success) {
                    $('#time-slots-container').html(response.data);
                    attachSlotClickHandler();
                } else {
                    $('#time-slots-container').html('<div class="info-message">' + response.data + '</div>');
                }
            },
            error: function(xhr, status, error) {
                $('#loading-slots').hide();
                console.error('AJAX Error:', status, error);
                $('#time-slots-container').html('<div class="booking-error">Failed to load time slots. Please try again.</div>');
            }
        });
    }
    
    function attachSlotClickHandler() {
        $('.time-slot').on('click', function() {
            $('.time-slot').removeClass('selected');
            $(this).addClass('selected');
            
            selectedSlot = {
                date: $(this).data('date'),
                start: $(this).data('start'),
                end: $(this).data('end'),
                price: $(this).data('price')
            };
            
            $('.next-step[data-next="3"]').prop('disabled', false);
        });
    }
    
    function updateBookingSummary() {
        const date = new Date(selectedSlot.date).toLocaleDateString('en-US', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
        
        const startTime = new Date('1970-01-01T' + selectedSlot.start + 'Z').toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
        });
        
        const endTime = new Date('1970-01-01T' + selectedSlot.end + 'Z').toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
        });
        
        const summaryHTML = `
            <div class="booking-summary-details">
                <h4>Appointment Summary</h4>
                <p><strong>Date:</strong> ${date}</p>
                <p><strong>Time:</strong> ${startTime} - ${endTime}</p>
                <p><strong>Duration:</strong> 1 hour</p>
                <p><strong>Total Price:</strong> $${selectedSlot.price}</p>
            </div>
        `;
        
        $('#booking-summary').html(summaryHTML);
    }
    
    function validateStep(step) {
        switch (step) {
            case 1:
                return $('#appointment-date').val() !== '';
            case 2:
                return selectedSlot !== null;
            case 3:
                const name = $('#customer-name').val().trim();
                const email = $('#customer-email').val().trim();
                const phone = $('#customer-phone').val().trim();
                return name !== '' && email !== '' && phone !== '';
            default:
                return true;
        }
    }
    
    $('.next-step').on('click', function() {
        const nextStep = $(this).data('next');
        
        if (!validateStep(currentStep)) {
            alert('Please complete the current step before proceeding.');
            return;
        }
        
        navigateToStep(nextStep);
    });
    
    $('.prev-step').on('click', function() {
        const prevStep = $(this).data('prev');
        navigateToStep(prevStep);
    });
    
    $('#appointment-date').on('change', function() {
        const selectedDate = $(this).val();
        if (selectedDate) {
            selectedSlot = null;
            $('.next-step[data-next="3"]').prop('disabled', true);
        }
    });
    
    $('#appointment-booking-form').on('submit', function(e) {
        e.preventDefault();
        
        if (!selectedSlot) {
            alert('Please select a time slot');
            return;
        }
        
        if (!validateStep(3)) {
            alert('Please fill all required fields');
            return;
        }
        
        // Prepare form data
        const formData = {
            action: 'submit_booking',
            customer_name: $('#customer-name').val().trim(),
            customer_email: $('#customer-email').val().trim(),
            customer_phone: $('#customer-phone').val().trim(),
            customer_remarks: $('#customer-remarks').val().trim(),
            appointment_date: selectedSlot.date,
            start_time: selectedSlot.start,
            end_time: selectedSlot.end,
            total_price: selectedSlot.price,
            nonce: $('input[name="booking_nonce"]').val()
        };
        
        // Validate email format
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(formData.customer_email)) {
            alert('Please enter a valid email address');
            return;
        }
        
        $('button[type="submit"]').prop('disabled', true).text('Booking...');
        
        $.ajax({
            url: appointment_booking_ajax.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                console.log('Success Response:', response);
                
                if (response.success) {
                    $('#appointment-booking-form').hide();
                    $('#booking-message').html(`
                        <div class="booking-success">
                            <h3>Booking Request Submitted!</h3>
                            <p>${response.data}</p>
                            <p>A confirmation email will be sent to you once your appointment is confirmed.</p>
                            <p><strong>Reference:</strong> ${formData.customer_name} - ${selectedSlot.date} at ${formData.start_time}</p>
                        </div>
                    `);
                } else {
                    $('#booking-message').html(`
                        <div class="booking-error">
                            <h3>Booking Failed</h3>
                            <p>${response.data}</p>
                        </div>
                    `);
                    $('button[type="submit"]').prop('disabled', false).text('Book Appointment');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                console.error('XHR Response:', xhr.responseText);
                
                $('#booking-message').html(`
                    <div class="booking-error">
                        <h3>Booking Failed</h3>
                        <p>An error occurred while processing your request. Please try again.</p>
                        <p><small>Error: ${status} - ${error}</small></p>
                    </div>
                `);
                $('button[type="submit"]').prop('disabled', false).text('Book Appointment');
            }
        });
    });
    
    // Set min date for date picker
    const today = new Date().toISOString().split('T')[0];
    $('#appointment-date').attr('min', today);
});