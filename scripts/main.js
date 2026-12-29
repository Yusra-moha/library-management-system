// Modal open and close
document.querySelectorAll('[data-open]').forEach(button => {
    button.addEventListener('click', () => document.getElementById(button.dataset.open).classList.add('open'));
});

document.querySelectorAll('[data-close]').forEach(button => {
    button.addEventListener('click', () => button.closest('.modal').classList.remove('open'));
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        document.querySelectorAll('.modal.open').forEach(modal => modal.classList.remove('open'));
    }
});

// Password visibility
document.querySelectorAll('[data-toggle-password]').forEach(button => {
    button.addEventListener('click', () => {
        const fields = button.closest('form').querySelectorAll('[name$="password"]');
        fields.forEach(field => field.type = field.type === 'password' ? 'text' : 'password');
    });
});

// Form validation
document.querySelectorAll('form[data-validate]').forEach(form => {
    form.addEventListener('submit', event => {
        for (const field of form.elements) {
            if (field.willValidate) {
                field.setCustomValidity(field.required && !field.value.trim() ? 'This field is required.' : '');
            }
        }

        const newPassword = form.elements['new_password'];
        const currentPassword = form.elements['current_password'];
        if (newPassword && newPassword.value && !currentPassword.value) {
            currentPassword.setCustomValidity('Enter your current password.');
        }

        if (!form.reportValidity()) event.preventDefault();
    });

    form.addEventListener('input', () => {
        for (const field of form.elements) {
            if (field.willValidate) field.setCustomValidity('');
        }
    });
});

// Confirmation before delete, borrow or return
document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!confirm(form.dataset.confirm)) event.preventDefault();
    });
});

// Session countdown
const countdown = document.getElementById('countdown');

if (countdown) {
    const endTime = Date.now() + Number(countdown.dataset.seconds) * 1000;

    const timer = setInterval(() => {
        const left = Math.max(0, Math.round((endTime - Date.now()) / 1000));
        countdown.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');

        if (left === 0) {
            clearInterval(timer);
            setTimeout(() => window.location.href = '../login.php', 2000);
        }
    }, 1000);
}