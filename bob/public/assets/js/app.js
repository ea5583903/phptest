// FakeBank Client-Side JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Password confirmation validation
    const registerForm = document.querySelector('form[action*="register.php"]');
    if (registerForm) {
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');

        confirmPassword.addEventListener('input', function() {
            if (password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Passwords do not match');
            } else {
                confirmPassword.setCustomValidity('');
            }
        });

        password.addEventListener('input', function() {
            if (confirmPassword.value && password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Passwords do not match');
            } else {
                confirmPassword.setCustomValidity('');
            }
        });
    }

    // Transfer form enhancements
    const transferForm = document.getElementById('transferForm');
    if (transferForm) {
        const fromAccountSelect = document.getElementById('from_account_id');
        const amountInput = document.getElementById('amount');
        const summaryDiv = document.getElementById('transferSummary');
        const summaryAmount = document.getElementById('summaryAmount');
        const summaryBalance = document.getElementById('summaryBalance');
        const summaryNewBalance = document.getElementById('summaryNewBalance');

        function updateSummary() {
            const selectedOption = fromAccountSelect.options[fromAccountSelect.selectedIndex];
            const balance = parseFloat(selectedOption.dataset.balance || 0);
            const amount = parseFloat(amountInput.value || 0);

            if (selectedOption.value && amount > 0) {
                summaryDiv.style.display = 'block';
                summaryAmount.textContent = '$' + amount.toFixed(2);
                summaryBalance.textContent = '$' + balance.toFixed(2);

                const newBalance = balance - amount;
                summaryNewBalance.textContent = '$' + newBalance.toFixed(2);

                // Color code based on whether transfer is possible
                if (newBalance < 0) {
                    summaryNewBalance.style.color = 'var(--error-color)';
                } else {
                    summaryNewBalance.style.color = 'var(--success-color)';
                }
            } else {
                summaryDiv.style.display = 'none';
            }
        }

        fromAccountSelect.addEventListener('change', updateSummary);
        amountInput.addEventListener('input', updateSummary);

        // Validate on submit
        transferForm.addEventListener('submit', function(e) {
            const selectedOption = fromAccountSelect.options[fromAccountSelect.selectedIndex];
            const balance = parseFloat(selectedOption.dataset.balance || 0);
            const amount = parseFloat(amountInput.value || 0);

            if (amount > balance) {
                e.preventDefault();
                alert('Insufficient funds! Your balance is $' + balance.toFixed(2));
                return false;
            }

            // Confirm transfer
            const toAccount = document.getElementById('to_account_number').value;
            const confirmed = confirm(
                'Confirm transfer of $' + amount.toFixed(2) + ' to account ' + toAccount + '?'
            );

            if (!confirmed) {
                e.preventDefault();
                return false;
            }
        });
    }

    // Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.remove();
            }, 500);
        }, 5000);
    });

    // Format currency inputs
    const currencyInputs = document.querySelectorAll('input[type="number"][step="0.01"]');
    currencyInputs.forEach(function(input) {
        input.addEventListener('blur', function() {
            if (this.value) {
                const value = parseFloat(this.value);
                if (!isNaN(value)) {
                    this.value = value.toFixed(2);
                }
            }
        });
    });

    // Account number formatting
    const accountNumberInput = document.getElementById('to_account_number');
    if (accountNumberInput) {
        accountNumberInput.addEventListener('input', function() {
            // Only allow digits
            this.value = this.value.replace(/\D/g, '');

            // Limit to 10 digits
            if (this.value.length > 10) {
                this.value = this.value.slice(0, 10);
            }
        });
    }

    // Username validation on registration
    const usernameInput = document.getElementById('username');
    if (usernameInput && registerForm) {
        usernameInput.addEventListener('input', function() {
            // Only allow alphanumeric and underscore
            this.value = this.value.replace(/[^a-zA-Z0-9_]/g, '');
        });
    }

    // Confirmation before logout
    const logoutLinks = document.querySelectorAll('a[href="logout.php"]');
    logoutLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            const confirmed = confirm('Are you sure you want to logout?');
            if (!confirmed) {
                e.preventDefault();
            }
        });
    });
});
