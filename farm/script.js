// ===================================
// FORM VALIDATION FUNCTIONS
// ===================================

// Validate Registration Form
function validateRegister() {
    const name     = document.getElementById('name').value.trim();
    const email    = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirm  = document.getElementById('confirm_password').value;
    const role     = document.getElementById('role').value;

    // Check empty fields
    if(!name || !email || !password || !confirm || !role) {
        alert('Please fill in all fields.');
        return false;
    }

    // Validate name length
    if(name.length < 2) {
        alert('Name must be at least 2 characters.');
        return false;
    }

    // Validate email format
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if(!emailRegex.test(email)) {
        alert('Please enter a valid email address.');
        return false;
    }

    // Validate password length
    if(password.length < 6) {
        alert('Password must be at least 6 characters.');
        return false;
    }

    // Check password match
    if(password !== confirm) {
        alert('Passwords do not match.');
        return false;
    }

    return true;
}

// Validate Login Form
function validateLogin() {
    const email    = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;

    if(!email || !password) {
        alert('Please fill in all fields.');
        return false;
    }

    // Validate email format
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if(!emailRegex.test(email)) {
        alert('Please enter a valid email address.');
        return false;
    }

    return true;
}

// Validate Product Form (Add/Edit)
function validateProduct() {
    const name  = document.getElementById('prod_name').value.trim();
    const price = parseFloat(document.getElementById('prod_price').value);
    const qty   = parseInt(document.getElementById('prod_qty').value);

    if(!name) {
        alert('Please enter a product name.');
        return false;
    }

    if(isNaN(price) || price <= 0) {
        alert('Please enter a valid price greater than 0.');
        return false;
    }

    if(isNaN(qty) || qty <= 0) {
        alert('Please enter a valid quantity greater than 0.');
        return false;
    }

    return true;
}


// ===================================
// PRODUCT SEARCH FUNCTIONALITY
// ===================================

function searchProducts() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const products   = document.querySelectorAll('.product-card');

    products.forEach(function(card) {
        const productName = card.getAttribute('data-name');
        if(productName && productName.includes(searchTerm)) {
            card.style.display = 'block';
        } else if(productName) {
            card.style.display = 'none';
        }
    });
}


// ===================================
// AUTO-HIDE ALERTS AFTER 3 SECONDS
// ===================================

document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.style.display = 'none';
            }, 500);
        }, 3000);
    });
});

