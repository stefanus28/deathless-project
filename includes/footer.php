        </div> <!-- End main-content -->
    </div> <!-- End dashboard -->
    
    <script>
    // Common JavaScript functions
    function confirmDelete(message = 'Are you sure you want to delete this item?') {
        return confirm(message);
    }

    function showAlert(message, type = 'success') {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type}`;
        alertDiv.textContent = message;
        document.querySelector('.main-content').insertBefore(alertDiv, document.querySelector('.dashboard-stats'));
        
        setTimeout(() => {
            alertDiv.remove();
        }, 5000);
    }

    // Form validation
    function validateForm(formId) {
        const form = document.getElementById(formId);
        if (!form) return true;

        let isValid = true;
        const requiredFields = form.querySelectorAll('[required]');
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                field.classList.add('error');
                isValid = false;
            } else {
                field.classList.remove('error');
            }
        });

        return isValid;
    }

    // Add event listeners
    document.addEventListener('DOMContentLoaded', function() {
        // Remove alerts after 5 seconds
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.remove();
            }, 5000);
        });

        // Add form validation
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                if (!validateForm(this.id)) {
                    e.preventDefault();
                    showAlert('Please fill in all required fields', 'danger');
                }
            });
        });
    });
    </script>
</body>
</html> 