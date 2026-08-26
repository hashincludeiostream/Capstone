document.addEventListener('DOMContentLoaded', function() {
    // Account type toggle functionality for register page
    const accountOptions = document.querySelectorAll('.account-option');
    if (accountOptions.length > 0) {
        accountOptions.forEach(option => {
            option.addEventListener('click', function() {
                // Remove active class from all options
                accountOptions.forEach(opt => opt.classList.remove('active'));
                // Add active class to clicked option
                this.classList.add('active');
                
                // You can add form field changes based on account type here
                const accountType = this.dataset.type;
                console.log('Selected account type:', accountType);
                
                // Example: Show/hide different fields based on account type
                if (accountType === 'salon-owner') {
                    // Add salon-specific fields if needed
                    addSalonFields();
                } else {
                    // Remove salon-specific fields
                    removeSalonFields();
                }
            });
        });
    }

    // Form validation for registration
    const registrationForm = document.querySelector('.registration-form');
    if (registrationForm) {
        registrationForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            
            if (password !== confirmPassword) {
                showError('Passwords do not match!');
                return;
            }
            
            // Get form data
            const formData = {
                fullname: document.getElementById('fullname').value,
                email: document.getElementById('email').value,
                phone: document.getElementById('phone').value,
                password: password,
                accountType: document.querySelector('.account-option.active').dataset.type
            };
            
            console.log('Registration data:', formData);
            showSuccess('Account created successfully!');
            
            // Redirect to signin page after successful registration
            setTimeout(() => {
                window.location.href = 'signin.html';
            }, 2000);
        });
    }

    // Sign in form functionality
    const signinForm = document.querySelector('.signin-form');
    if (signinForm) {
        signinForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const remember = document.getElementById('remember').checked;
            
            // Simple validation
            if (!email || !password) {
                showError('Please fill in all fields!');
                return;
            }
            
            // Get form data
            const formData = {
                email: email,
                password: password,
                remember: remember
            };
            
            console.log('Sign in data:', formData);
            showSuccess('Sign in successful!');
            
            // Redirect to dashboard after successful sign in
            setTimeout(() => {
                // window.location.href = 'dashboard.html'; // Uncomment when dashboard is ready
                console.log('Redirecting to dashboard...');
            }, 2000);
        });
    }

    // Quick access buttons functionality
    const quickButtons = document.querySelectorAll('.quick-btn');
    if (quickButtons.length > 0) {
        quickButtons.forEach(button => {
            button.addEventListener('click', function() {
                const userType = this.textContent.trim().toLowerCase();
                console.log('Quick access for:', userType);
                
                // Pre-fill form based on user type
                if (userType === 'customer') {
                    // Redirect to customer login or show customer-specific form
                    console.log('Redirecting to customer login...');
                } else if (userType === 'salon owner') {
                    // Redirect to salon owner login
                    console.log('Redirecting to salon owner login...');
                } else if (userType === 'admin') {
                    // Redirect to admin login
                    console.log('Redirecting to admin login...');
                }
            });
        });
    }

    // Landing page CTA buttons
    const bookNowBtn = document.querySelector('.btn-primary');
    const registerSalonBtn = document.querySelector('.btn-secondary');
    
    if (bookNowBtn) {
        bookNowBtn.addEventListener('click', function() {
            window.location.href = 'register.html';
        });
    }
    
    if (registerSalonBtn) {
        registerSalonBtn.addEventListener('click', function() {
            window.location.href = 'register.html';
        });
    }

    // Learn more button
    const learnMoreBtn = document.querySelector('.learn-more-btn');
    if (learnMoreBtn) {
        learnMoreBtn.addEventListener('click', function() {
            // Scroll to about section or navigate to about page
            console.log('Learn more clicked');
            // window.location.href = '#about'; // Uncomment when about section is ready
        });
    }

    // Forgot password functionality
    const forgotPasswordLink = document.querySelector('.forgot-password');
    if (forgotPasswordLink) {
        forgotPasswordLink.addEventListener('click', function(e) {
            e.preventDefault();
            const email = prompt('Enter your email address for password reset:');
            if (email) {
                console.log('Password reset requested for:', email);
                showSuccess('Password reset link sent to your email!');
            }
        });
    }
});

// Helper functions
function showError(message) {
    // Create or update error message
    let errorDiv = document.querySelector('.error-message');
    if (!errorDiv) {
        errorDiv = document.createElement('div');
        errorDiv.className = 'error-message';
        errorDiv.style.cssText = `
            background-color: #ff6b6b;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            text-align: center;
        `;
        
        // Insert after the first form or at the top of the container
        const form = document.querySelector('form');
        if (form) {
            form.parentNode.insertBefore(errorDiv, form);
        }
    }
    
    errorDiv.textContent = message;
    errorDiv.style.display = 'block';
    
    // Hide after 3 seconds
    setTimeout(() => {
        errorDiv.style.display = 'none';
    }, 3000);
}

function showSuccess(message) {
    // Create or update success message
    let successDiv = document.querySelector('.success-message');
    if (!successDiv) {
        successDiv = document.createElement('div');
        successDiv.className = 'success-message';
        successDiv.style.cssText = `
            background-color: #51cf66;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            text-align: center;
        `;
        
        // Insert after the first form or at the top of the container
        const form = document.querySelector('form');
        if (form) {
            form.parentNode.insertBefore(successDiv, form);
        }
    }
    
    successDiv.textContent = message;
    successDiv.style.display = 'block';
    
    // Hide after 3 seconds
    setTimeout(() => {
        successDiv.style.display = 'none';
    }, 3000);
}

function addSalonFields() {
    // Add salon-specific fields if they don't exist
    const form = document.querySelector('.registration-form');
    const existingSalonFields = document.querySelector('.salon-fields');
    
    if (!existingSalonFields) {
        const salonFields = document.createElement('div');
        salonFields.className = 'salon-fields';
        salonFields.innerHTML = `
            <div class="form-row">
                <div class="form-group">
                    <label for="salon-name">Salon Name</label>
                    <input type="text" id="salon-name" name="salon-name" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="salon-address">Salon Address</label>
                    <input type="text" id="salon-address" name="salon-address" required>
                </div>
            </div>
        `;
        
        // Insert before the password fields
        const phoneField = document.getElementById('phone').closest('.form-row');
        phoneField.parentNode.insertBefore(salonFields, phoneField.nextSibling);
    }
}

function removeSalonFields() {
    // Remove salon-specific fields
    const salonFields = document.querySelector('.salon-fields');
    if (salonFields) {
        salonFields.remove();
    }
}

// Smooth scroll for navigation links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth'
            });
        }
    });
});

// Add some interactive animations
function addScrollAnimations() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);

    // Observe elements for animation
    document.querySelectorAll('.form-container, .brand-info, .content-container > div').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(el);
    });
}

// Initialize animations when page loads
window.addEventListener('load', addScrollAnimations);
