/**
 * Custom JavaScript for Car Rental Agency
 */

// Calculate total cost dynamically
function calculateTotalCost() {
    const rentPerDay = parseFloat(document.getElementById('rentPerDay')?.value || 0);
    const days = parseInt(document.getElementById('days')?.value || 0);
    
    if (rentPerDay > 0 && days > 0) {
        const total = rentPerDay * days;
        const totalElement = document.getElementById('totalCost');
        if (totalElement) {
            totalElement.textContent = '₹' + total.toFixed(2);
        }
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
    
    // Calculate total cost when days input changes
    const daysInput = document.getElementById('days');
    if (daysInput) {
        daysInput.addEventListener('input', calculateTotalCost);
        daysInput.addEventListener('change', calculateTotalCost);
    }
    
    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
    
    // Confirm delete actions
    const deleteButtons = document.querySelectorAll('.btn-delete');
    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this item?')) {
                e.preventDefault();
            }
        });
    });
});

// Format date input to today's date as minimum
document.addEventListener('DOMContentLoaded', function() {
    // Set minimum date for all start_date inputs
    const startDateInputs = document.querySelectorAll('input[name="start_date"]');
    const today = new Date().toISOString().split('T')[0];
    
    startDateInputs.forEach(function(input) {
        input.setAttribute('min', today);
        
        // Validate on change
        input.addEventListener('change', function() {
            const selectedDate = new Date(this.value);
            const todayDate = new Date();
            todayDate.setHours(0, 0, 0, 0);
            
            if (selectedDate < todayDate) {
                alert('Start date must be today or a future date.');
                this.value = today;
            }
        });
    });
});
