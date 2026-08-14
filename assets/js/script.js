/**
 * Online Voting System - Custom JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
    // Password visibility toggle
    document.querySelectorAll('.password-toggle').forEach(function (toggle) {
        toggle.addEventListener('click', function () {
            const target = document.querySelector(this.getAttribute('data-target'));
            if (target) {
                const type = target.getAttribute('type') === 'password' ? 'text' : 'password';
                target.setAttribute('type', type);
                this.classList.toggle('bi-eye');
                this.classList.toggle('bi-eye-slash');
            }
        });
    });

    // Delete confirmation (works with data-confirm attribute)
    document.querySelectorAll('[data-confirm]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            const message = this.getAttribute('data-confirm') || 'Are you sure you want to delete this item?';
            if (!confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Vote candidate selection
    window.selectCandidate = function (radio) {
        // Remove selected class from all candidate cards in this group
        const form = radio.closest('form');
        if (form) {
            form.querySelectorAll('.candidate-card').forEach(function (card) {
                card.classList.remove('selected');
            });
        }
        // Add selected class to the parent card
        const card = radio.closest('.candidate-card');
        if (card) {
            card.classList.add('selected');
        }
    };

    // Confirm vote before submission
    window.confirmVote = function (candidateName) {
        return confirm('Are you sure you want to vote for ' + candidateName + '? This action cannot be undone.');
    };

    // Live search/filter for tables
    window.filterTable = function (input, tableId) {
        const filter = input.value.toLowerCase();
        const table = document.getElementById(tableId);
        if (!table) return;

        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(function (row) {
            const text = row.textContent.toLowerCase();
            row.style.display = text.indexOf(filter) > -1 ? '' : 'none';
        });
    };

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function () {
        document.querySelectorAll('.alert-dismissible').forEach(function (alert) {
            if (alert) {
                // Use Bootstrap's alert dismiss
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }
        });
    }, 5000);

    // Election date validation on forms
    const electionStart = document.getElementById('start_date');
    const electionEnd = document.getElementById('end_date');
    if (electionStart && electionEnd) {
        electionEnd.addEventListener('change', function () {
            if (electionStart.value && electionEnd.value) {
                if (new Date(electionEnd.value) < new Date(electionStart.value)) {
                    alert('End date cannot be before start date.');
                    electionEnd.value = '';
                }
            }
        });
    }

    // File input preview for candidate photos
    const photoInput = document.getElementById('photo');
    const photoPreview = document.getElementById('photo_preview');
    if (photoInput && photoPreview) {
        photoInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function (event) {
                    photoPreview.src = event.target.result;
                    photoPreview.style.display = 'block';
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    }
});