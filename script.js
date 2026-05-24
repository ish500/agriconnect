// Filter Products Function
function filterProducts() {
    const category = document.getElementById('categoryFilter').value;
    const district = document.getElementById('districtProductFilter').value;
    const minPrice = document.getElementById('minPrice').value;
    const maxPrice = document.getElementById('maxPrice').value;
    
    const products = document.querySelectorAll('.product-card');
    
    products.forEach(product => {
        let show = true;
        
        if (category && product.dataset.category !== category) {
            show = false;
        }
        
        if (district && product.dataset.district !== district) {
            show = false;
        }
        
        const price = parseInt(product.dataset.price);
        if (minPrice && price < parseInt(minPrice)) {
            show = false;
        }
        
        if (maxPrice && price > parseInt(maxPrice)) {
            show = false;
        }
        
        product.style.display = show ? 'block' : 'none';
    });
}

// Search Functionality
document.getElementById('searchInput')?.addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const products = document.querySelectorAll('.product-card');
    
    products.forEach(product => {
        const productName = product.querySelector('h3')?.textContent.toLowerCase();
        const sellerName = product.querySelector('.seller-name')?.textContent.toLowerCase();
        
        if (productName?.includes(searchTerm) || sellerName?.includes(searchTerm)) {
            product.style.display = 'block';
        } else {
            product.style.display = 'none';
        }
    });
});

// Open Post Product Modal
function openPostProduct() {
    const modal = document.getElementById('postProductModal');
    if (modal) {
        modal.style.display = 'block';
    }
}

// Close Modal
document.querySelector('.close')?.addEventListener('click', function() {
    document.getElementById('postProductModal').style.display = 'none';
});

// Buy Product Function
function buyProduct(productId) {
    // Redirect to checkout or show modal
    alert(`Proceeding to checkout for product ID: ${productId}`);
    // window.location.href = `checkout.php?product_id=${productId}`;
}

// Message Seller Function
function messageSeller(farmerId) {
    alert(`Opening chat with farmer ID: ${farmerId}`);
    // window.location.href = `messages.php?user_id=${farmerId}`;
}

// Negotiate Price Function
function negotiatePrice(entrepreneurId) {
    const price = prompt('Enter your offer price (Rwf per kg):');
    if (price) {
        alert(`Your offer of ${price} Rwf/kg has been sent to the entrepreneur!`);
        // Send negotiation request via AJAX
    }
}

// Check Delivery Function
function checkDelivery() {
    const fromDistrict = prompt('Enter your district (e.g., Rusizi):');
    const toDistrict = prompt('Enter destination district (e.g., Nyagatare):');
    
    if (fromDistrict && toDistrict) {
        // Calculate approximate delivery cost
        alert(`Delivery from ${fromDistrict} to ${toDistrict}:\nEstimated cost: 5,000 - 15,000 Rwf\nEstimated time: 2-5 days`);
    }
}

// Open Negotiation
function openNegotiation() {
    window.location.href = 'negotiation.php';
}

// District Selector Change
document.getElementById('districtFilter')?.addEventListener('change', function(e) {
    console.log('District changed to:', e.target.value);
    // Could trigger product filtering based on district
});

// Notification Badge Update (Example)
setInterval(() => {
    // Simulate checking for new messages
    fetch('check_messages.php')
        .then(response => response.json())
        .then(data => {
            if (data.unread_count > 0) {
                const badge = document.querySelector('.nav-item .badge');
                if (badge) {
                    badge.textContent = data.unread_count;
                    badge.style.display = 'inline-block';
                }
            }
        })
        .catch(error => console.error('Error:', error));
}, 30000); // Check every 30 seconds

// Smooth Hover Effects
document.querySelectorAll('.product-card').forEach(card => {
    card.addEventListener('mouseenter', function() {
        this.style.transition = 'all 0.3s ease';
    });
});

// Dynamic Product Loading (Infinite Scroll example)
let page = 1;
let loading = false;

window.addEventListener('scroll', function() {
    if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 500 && !loading) {
        loading = true;
        page++;
        
        // Load more products via AJAX
        fetch(`load_more_products.php?page=${page}`)
            .then(response => response.json())
            .then(products => {
                const productGrid = document.querySelector('.product-grid');
                products.forEach(product => {
                    productGrid.innerHTML += createProductCard(product);
                });
                loading = false;
            })
            .catch(error => {
                console.error('Error loading more products:', error);
                loading = false;
            });
    }
});

// Helper function to create product card HTML
function createProductCard(product) {
    return `
        <div class="product-card" data-category="${product.category}" data-district="${product.district}" data-price="${product.price}">
            ${product.is_featured ? '<div class="featured-badge">Featured</div>' : ''}
            <img src="${product.image_url}" alt="${product.name}" class="product-image">
            <div class="product-info">
                <h3>${product.name}</h3>
                <div class="product-quantity">📦 ${product.quantity} kg</div>
                <div class="product-price">${product.price.toLocaleString()} Rwf/kg</div>
                <div class="product-location">📍 ${product.district}</div>
                <div class="seller-info">
                    <img src="assets/seller-avatar.jpg" alt="Seller">
                    <div>
                        <div class="seller-name">${product.farmer_name}</div>
                        <div class="seller-type">Farmer</div>
                    </div>
                </div>
                <div class="product-actions">
                    <button class="btn-buy" onclick="buyProduct(${product.id})">Buy Now</button>
                    <button class="btn-message" onclick="messageSeller(${product.farmer_id})">Message</button>
                </div>
            </div>
        </div>
    `;
}

// Auto-save filter preferences
document.querySelectorAll('.filter-bar select, .filter-bar input').forEach(element => {
    element.addEventListener('change', () => {
        localStorage.setItem(element.id, element.value);
    });
    
    // Load saved preferences
    const savedValue = localStorage.getItem(element.id);
    if (savedValue) {
        element.value = savedValue;
    }
});

// Initialize tooltips or any initial setup
document.addEventListener('DOMContentLoaded', function() {
    console.log('AgriConnect Rwanda Marketplace Ready!');
    
    // Apply saved filters on load
    if (document.getElementById('categoryFilter')?.value) {
        filterProducts();
    }
});

// Click outside modal to close
window.onclick = function(event) {
    const modal = document.getElementById('postProductModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
}