<!-- Footer -->
<footer class="bg-light text-center text-muted py-3 mt-5">
    <div class="container">
        <p class="mb-0">
            &copy; <?php echo date('Y'); ?> <?php echo COMPANY_NAME; ?>.
            Sistem Pengajuan Cuti v<?php echo APP_VERSION; ?>
        </p>
    </div>
</footer>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom JavaScript -->
<script>
    // Auto-hide alerts after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            setTimeout(function() {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }, 5000);
        });
    });

    // Confirm delete actions
    function confirmDelete(message = 'Apakah Anda yakin ingin menghapus data ini?') {
        return confirm(message);
    }

    // Form validation
    function validateForm(formId) {
        const form = document.getElementById(formId);
        if (!form) return true;

        const requiredFields = form.querySelectorAll('[required]');
        let isValid = true;

        requiredFields.forEach(function(field) {
            if (!field.value.trim()) {
                field.classList.add('is-invalid');
                isValid = false;
            } else {
                field.classList.remove('is-invalid');
            }
        });

        return isValid;
    }

    // Date validation for leave application
    function validateDateRange() {
        const startDate = document.getElementById('tanggal_mulai');
        const endDate = document.getElementById('tanggal_selesai');

        if (startDate && endDate) {
            const start = new Date(startDate.value);
            const end = new Date(endDate.value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            // Check if start date is not in the past
            if (start < today) {
                alert('Tanggal mulai tidak boleh kurang dari hari ini');
                startDate.focus();
                return false;
            }

            // Check if end date is after start date
            if (end < start) {
                alert('Tanggal selesai harus setelah tanggal mulai');
                endDate.focus();
                return false;
            }

            // Check if date range is not too long (max 30 days)
            const diffTime = Math.abs(end - start);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;

            if (diffDays > 30) {
                alert('Pengajuan cuti maksimal 30 hari');
                return false;
            }
        }

        return true;
    }

    // Auto-calculate working days
    function calculateWorkingDays() {
        const startDate = document.getElementById('tanggal_mulai');
        const endDate = document.getElementById('tanggal_selesai');
        const workingDaysSpan = document.getElementById('working_days');

        if (startDate && endDate && startDate.value && endDate.value) {
            const start = new Date(startDate.value);
            const end = new Date(endDate.value);

            let workingDays = 0;
            let currentDate = new Date(start);

            while (currentDate <= end) {
                const dayOfWeek = currentDate.getDay();
                // 0 = Sunday, 6 = Saturday
                if (dayOfWeek !== 0 && dayOfWeek !== 6) {
                    workingDays++;
                }
                currentDate.setDate(currentDate.getDate() + 1);
            }

            if (workingDaysSpan) {
                workingDaysSpan.textContent = workingDays + ' hari kerja';
            }
        }
    }

    // Add event listeners for date inputs
    document.addEventListener('DOMContentLoaded', function() {
        const startDateInput = document.getElementById('tanggal_mulai');
        const endDateInput = document.getElementById('tanggal_selesai');

        if (startDateInput) {
            startDateInput.addEventListener('change', calculateWorkingDays);
        }

        if (endDateInput) {
            endDateInput.addEventListener('change', calculateWorkingDays);
        }
    });

    // Print function
    function printPage() {
        window.print();
    }

    // Export functions
    function exportToPDF(url) {
        window.open(url, '_blank');
    }

    function exportToExcel(url) {
        window.location.href = url;
    }
</script>
</body>

</html>