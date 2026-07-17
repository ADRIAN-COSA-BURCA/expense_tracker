// Password strength checker
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('new_password');
    const strengthIndicator = document.getElementById('password-strength');
    
    if (passwordInput && strengthIndicator) {
        passwordInput.addEventListener('input', function() {
            const password = passwordInput.value;
            const strength = calculatePasswordStrength(password);
            
            updateStrengthIndicator(strength);
        });
    }
});

function calculatePasswordStrength(password) {
    let strength = 0;
    
    if (password.length >= 8) strength += 20;
    if (password.length >= 12) strength += 10;
    if (/[a-z]/.test(password)) strength += 20;
    if (/[A-Z]/.test(password)) strength += 20;
    if (/[0-9]/.test(password)) strength += 15;
    if (/[^A-Za-z0-9]/.test(password)) strength += 15;
    
    return strength;
}

function updateStrengthIndicator(strength) {
    const strengthIndicator = document.getElementById('password-strength');
    
    let strengthText = '';
    let strengthClass = '';
    
    if (strength < 40) {
        strengthText = 'Weak';
        strengthClass = 'strength-weak';
    } else if (strength < 70) {
        strengthText = 'Medium';
        strengthClass = 'strength-medium';
    } else {
        strengthText = 'Strong';
        strengthClass = 'strength-strong';
    }
    
    strengthIndicator.innerHTML = `
        <div class="strength-bar ${strengthClass}">
            <div class="strength-fill" style="width: ${strength}%"></div>
        </div>
        <span class="strength-text ${strengthClass}">${strengthText}</span>
    `;
}
