<?php
session_start();
if (!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "agri_marketplace");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$farmer_id = $_SESSION['farmer_id'];
$farmer = $conn->query("SELECT * FROM farmers WHERE id = $farmer_id")->fetch_assoc();

// Create fertilizers table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS fertilizers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type VARCHAR(50),
    price DECIMAL(10,2),
    discount_price DECIMAL(10,2),
    quantity_kg DECIMAL(10,2),
    description TEXT,
    usage_instructions TEXT,
    manufacturer VARCHAR(100),
    smart_discount INT DEFAULT 10,
    stock INT DEFAULT 0,
    image_url VARCHAR(255)
)");

// Check if table has data, insert if empty
$check = $conn->query("SELECT COUNT(*) as count FROM fertilizers");
$count = $check->fetch_assoc()['count'];

if ($count == 0) {
    $fertilizers_data = [
        ['NPK 17-17-17', 'Granular', 18500, 16650, 50, 'Balanced fertilizer for all crops - contains Nitrogen, Phosphorus, Potassium', 'Apply 100-150kg per hectare at planting', 'Rwanda Fertilizer Company', 10, 500],
        ['DAP (Diammonium Phosphate)', 'Granular', 22000, 19800, 50, 'High phosphorus for root development and early growth', 'Apply at planting time, 50-100kg per hectare', 'Morocco Import', 10, 300],
        ['UREA 46%', 'Granular', 16500, 14850, 50, 'High nitrogen content for leafy growth and vegetative development', 'Top dressing application, 50-80kg per hectare', 'Egypt Import', 10, 400],
        ['Foliar Fertilizer', 'Liquid', 8500, 7650, 1, 'For spraying directly on plant leaves - quick nutrient absorption', 'Mix 5ml per liter of water, spray every 2 weeks', 'Smart Inkuganire', 15, 1000],
        ['Mavuno Special', 'Granular', 19500, 17550, 50, 'Specially formulated for Rwandan soils with micronutrients', 'Apply 100kg per hectare during land preparation', 'Yara International', 10, 250],
        ['Potassium Chloride (MOP)', 'Granular', 14500, 13050, 50, 'Potassium for fruit development and disease resistance', 'Apply during flowering stage, 50-80kg per hectare', 'Canada Import', 10, 200],
        ['Liquid Bio-Fertilizer', 'Liquid', 12000, 10800, 1, 'Organic fertilizer with beneficial microorganisms', 'Mix 10ml per liter, apply every 3 weeks', 'Local Production', 20, 500],
        ['Goat Manure (Organic)', 'Organic', 8500, 7650, 25, 'Natural organic fertilizer improves soil structure', 'Mix with soil before planting, 5-10 tons per hectare', 'Local Farmers', 15, 200],
        ['Triple Super Phosphate (TSP)', 'Granular', 19800, 17820, 50, 'High phosphorus for flowering and fruiting', 'Apply 50-100kg per hectare', 'Morocco Import', 10, 150],
        ['Sulphate of Ammonia', 'Granular', 17500, 15750, 50, 'Nitrogen + Sulphur for protein formation', 'Apply 50-80kg per hectare', 'Egypt Import', 10, 180]
    ];
    
    $insert = $conn->prepare("INSERT INTO fertilizers (name, type, price, discount_price, quantity_kg, description, usage_instructions, manufacturer, smart_discount, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($fertilizers_data as $f) {
        $insert->bind_param("ssddssssii", $f[0], $f[1], $f[2], $f[3], $f[4], $f[5], $f[6], $f[7], $f[8], $f[9]);
        $insert->execute();
    }
}

// Handle add to cart via GET
if (isset($_GET['add_to_cart'])) {
    $id = intval($_GET['add_to_cart']);
    $product = $conn->query("SELECT * FROM fertilizers WHERE id = $id")->fetch_assoc();
    if ($product) {
        // Store in session cart or you can use localStorage via JavaScript
        $_SESSION['cart'][] = [
            'type' => 'fertilizer',
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => $product['discount_price'],
            'quantity' => 1
        ];
        $cart_success = "Added to cart!";
    }
}

// Get all fertilizers
$fertilizers = $conn->query("SELECT * FROM fertilizers WHERE stock > 0 ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fertilizers - AgriConnect Rwanda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f5f7fb;
            color: #1a2a1f;
        }

        /* Top Navbar */
        .top-navbar {
            background: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e9ecef;
            position: sticky;
            top: 0;
            z-index: 100;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .logo h2 {
            color: #2d6a2e;
            font-size: 1.3rem;
        }

        .logo h2 i {
            margin-right: 0.5rem;
        }

        .search-bar {
            flex: 1;
            max-width: 400px;
        }

        .search-bar input {
            width: 100%;
            padding: 0.6rem 1rem;
            border: 1px solid #e9ecef;
            border-radius: 30px;
            outline: none;
            font-family: 'Inter', sans-serif;
        }

        .search-bar input:focus {
            border-color: #2d6a2e;
        }

        .nav-links {
            display: flex;
            gap: 1.5rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .nav-links a {
            text-decoration: none;
            color: #4a5a48;
            font-weight: 500;
            transition: color 0.2s;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: #2d6a2e;
        }

        .cart-icon {
            position: relative;
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -12px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.7rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            background: #f8f9fa;
            padding: 0.3rem 1rem;
            border-radius: 40px;
        }

        .user-info i {
            font-size: 1.5rem;
            color: #2d6a2e;
        }

        /* Layout */
        .main-layout {
            display: flex;
            min-height: calc(100vh - 70px);
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: white;
            border-right: 1px solid #e9ecef;
            padding: 1.5rem 0;
            position: fixed;
            height: calc(100vh - 70px);
            overflow-y: auto;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 0.2rem;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.7rem 1.5rem;
            color: #4a5a48;
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.9rem;
        }

        .sidebar-menu a:hover {
            background: #e8f5e9;
            color: #2d6a2e;
        }

        .sidebar-menu a.active {
            background: #e8f5e9;
            color: #2d6a2e;
            border-left: 3px solid #2d6a2e;
        }

        .sidebar-menu i {
            width: 24px;
            font-size: 1.1rem;
        }

        /* Main Content */
        .content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
        }

        /* Page Header */
        .page-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .page-header h1 {
            color: #2d6a2e;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .page-header h1 i {
            margin-right: 0.5rem;
        }

        .smart-badge {
            background: linear-gradient(135deg, #ffd700, #ff8c00);
            color: #1a2a1f;
            padding: 0.3rem 1rem;
            border-radius: 30px;
            display: inline-block;
            margin-top: 0.5rem;
            font-size: 0.8rem;
            font-weight: 600;
        }

        /* Filter Bar */
        .filter-bar {
            background: white;
            padding: 1rem;
            border-radius: 16px;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 2rem;
            justify-content: center;
        }

        .filter-bar select,
        .filter-bar input {
            padding: 0.6rem 1rem;
            border: 1px solid #e9ecef;
            border-radius: 30px;
            font-family: 'Inter', sans-serif;
            min-width: 150px;
        }

        .filter-bar button {
            background: #2d6a2e;
            color: white;
            border: none;
            padding: 0.6rem 1.5rem;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 500;
        }

        /* Product Grid */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 1.5rem;
        }

        .product-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .product-image {
            height: 160px;
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-image i {
            font-size: 3.5rem;
            color: #2d6a2e;
        }

        .product-info {
            padding: 1.2rem;
        }

        .product-title {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.3rem;
            color: #1a2a1f;
        }

        .product-type {
            font-size: 0.75rem;
            color: #6c757d;
            margin-bottom: 0.5rem;
        }

        .price-section {
            margin: 0.5rem 0;
        }

        .current-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2d6a2e;
        }

        .old-price {
            font-size: 0.8rem;
            color: #dc3545;
            text-decoration: line-through;
            margin-left: 0.5rem;
        }

        .discount-badge {
            background: #ffc107;
            color: #1a2a1f;
            padding: 0.2rem 0.5rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-left: 0.5rem;
        }

        .smart-price {
            background: #e8f5e9;
            padding: 0.3rem 0.5rem;
            border-radius: 8px;
            font-size: 0.75rem;
            margin: 0.5rem 0;
        }

        .description {
            font-size: 0.8rem;
            color: #6c757d;
            margin: 0.5rem 0;
            line-height: 1.4;
        }

        .stock {
            font-size: 0.7rem;
            color: #28a745;
            margin: 0.5rem 0;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0.8rem 0;
        }

        .quantity-selector label {
            font-size: 0.8rem;
            font-weight: 500;
        }

        .quantity-selector input {
            width: 70px;
            padding: 0.3rem;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            text-align: center;
        }

        .btn-add {
            width: 100%;
            background: #2d6a2e;
            color: white;
            border: none;
            padding: 0.7rem;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.2s;
        }

        .btn-add:hover {
            background: #1e4a1f;
        }

        /* Alert */
        .alert {
            background: #d1e7dd;
            color: #0f5132;
            padding: 0.8rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            text-align: center;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            .content {
                margin-left: 0;
                padding: 1rem;
            }
            .top-navbar {
                flex-direction: column;
            }
            .search-bar {
                max-width: 100%;
            }
            .product-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- TOP NAVBAR -->
    <nav class="top-navbar">
        <div class="logo">
            <h2><i class="fas fa-seedling"></i> AgriConnect Rwanda</h2>
        </div>
        <div class="search-bar">
            <input type="text" id="searchInput" placeholder="🔍 Search fertilizers by name or type...">
        </div>
        <div class="nav-links">
            <a href="marketplace.php"><i class="fas fa-store"></i> Marketplace</a>
            <a href="fertilizers.php" class="active"><i class="fas fa-flask"></i> Fertilizers</a>
            <a href="pesticides.php"><i class="fas fa-biohazard"></i> Pesticides</a>
            <a href="fungicides.php"><i class="fas fa-apple-alt"></i> Fungicides</a>
            <a href="seeds.php"><i class="fas fa-seedling"></i> Seeds</a>
            <a href="cart.php" class="cart-icon"><i class="fas fa-shopping-cart"></i> <span class="cart-count" id="cartCount">0</span></a>
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['farmer_name']); ?></span>
            </div>
        </div>
    </nav>

    <!-- MAIN LAYOUT -->
    <div class="main-layout">
        <!-- LEFT SIDEBAR -->
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="marketplace.php"><i class="fas fa-store"></i> Marketplace</a></li>
                <li><a href="my_products.php"><i class="fas fa-box"></i> My Products</a></li>
                <li><a href="orders.php"><i class="fas fa-clipboard-list"></i> Orders</a></li>
                <li><a href="messages.php"><i class="fas fa-envelope"></i> Messages</a></li>
                <li><a href="entrepreneurs.php"><i class="fas fa-handshake"></i> Entrepreneurs</a></li>
                <li><a href="fertilizers.php" class="active"><i class="fas fa-flask"></i> Fertilizers</a></li>
                <li><a href="pesticides.php"><i class="fas fa-biohazard"></i> Pesticides</a></li>
                <li><a href="fungicides.php"><i class="fas fa-apple-alt"></i> Fungicides</a></li>
                <li><a href="seeds.php"><i class="fas fa-seedling"></i> Seeds</a></li>
                <li><a href="delivery.php"><i class="fas fa-truck"></i> Delivery</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="content">
            <!-- Page Header -->
            <div class="page-header">
                <h1><i class="fas fa-flask"></i> Fertilizers in Rwanda</h1>
                <p>Quality fertilizers for better harvests | Smart Inkuganire members get extra discount</p>
                <div class="smart-badge">
                    <i class="fas fa-star"></i> Smart Inkuganire Members: Additional 10-20% Discount!
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar">
                <select id="typeFilter">
                    <option value="">All Types</option>
                    <option value="Granular">Granular</option>
                    <option value="Liquid">Liquid</option>
                    <option value="Organic">Organic</option>
                </select>
                <input type="number" id="minPrice" placeholder="Min Price (RWF)">
                <input type="number" id="maxPrice" placeholder="Max Price (RWF)">
                <button onclick="filterProducts()"><i class="fas fa-filter"></i> Apply Filters</button>
                <button onclick="resetFilters()" style="background:#6c757d;"><i class="fas fa-undo"></i> Reset</button>
            </div>

            <!-- Product Grid -->
            <div class="product-grid" id="productGrid">
                <?php if ($fertilizers && $fertilizers->num_rows > 0): ?>
                    <?php while ($product = $fertilizers->fetch_assoc()): ?>
                    <div class="product-card" data-type="<?php echo $product['type']; ?>" data-price="<?php echo $product['discount_price']; ?>">
                        <div class="product-image">
                            <i class="fas fa-seedling"></i>
                        </div>
                        <div class="product-info">
                            <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="product-type">
                                <i class="fas fa-tag"></i> <?php echo $product['type']; ?> | <?php echo $product['quantity_kg']; ?>kg
                            </div>
                            <div class="price-section">
                                <span class="current-price">RWF <?php echo number_format($product['discount_price']); ?></span>
                                <span class="old-price">RWF <?php echo number_format($product['price']); ?></span>
                                <span class="discount-badge">Save <?php echo round((($product['price'] - $product['discount_price']) / $product['price']) * 100); ?>%</span>
                            </div>
                            <div class="smart-price">
                                <i class="fas fa-star" style="color: #ffc107;"></i> 
                                Smart Inkuganire Price: RWF <?php echo number_format($product['discount_price'] - ($product['discount_price'] * $product['smart_discount'] / 100)); ?>
                            </div>
                            <div class="description">
                                <i class="fas fa-info-circle"></i> <?php echo htmlspecialchars(substr($product['description'], 0, 80)); ?>...
                            </div>
                            <div class="stock">
                                <i class="fas fa-boxes"></i> In Stock: <?php echo $product['stock']; ?> bags
                            </div>
                            <div class="quantity-selector">
                                <label>Quantity (bags):</label>
                                <input type="number" id="qty_<?php echo $product['id']; ?>" min="1" max="<?php echo $product['stock']; ?>" value="1">
                            </div>
                            <button class="btn-add" onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['discount_price']; ?>)">
                                <i class="fas fa-cart-plus"></i> Add to Cart
                            </button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; grid-column: 1/-1; padding: 3rem;">No fertilizers available at the moment.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Cart functionality using localStorage
        let cart = JSON.parse(localStorage.getItem('cart') || '[]');
        
        function updateCartCount() {
            const cartCountElem = document.getElementById('cartCount');
            if (cartCountElem) {
                cartCountElem.innerText = cart.length;
            }
        }
        
        function addToCart(id, name, price) {
            const qtyInput = document.getElementById(`qty_${id}`);
            const quantity = qtyInput ? parseInt(qtyInput.value) : 1;
            
            cart.push({
                type: 'fertilizer',
                id: id,
                name: name,
                price: price,
                quantity: quantity,
                timestamp: Date.now()
            });
            
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartCount();
            alert(`${name} added to cart! Quantity: ${quantity} bag(s)`);
        }
        
        function filterProducts() {
            const typeFilter = document.getElementById('typeFilter').value;
            const minPrice = parseInt(document.getElementById('minPrice').value) || 0;
            const maxPrice = parseInt(document.getElementById('maxPrice').value) || Infinity;
            
            const products = document.querySelectorAll('.product-card');
            let visibleCount = 0;
            
            products.forEach(product => {
                let show = true;
                const productType = product.dataset.type;
                const productPrice = parseInt(product.dataset.price);
                
                if (typeFilter && productType !== typeFilter) show = false;
                if (productPrice < minPrice || productPrice > maxPrice) show = false;
                
                product.style.display = show ? 'block' : 'none';
                if (show) visibleCount++;
            });
            
            const grid = document.getElementById('productGrid');
            let noResultsMsg = document.getElementById('noResultsMsg');
            
            if (visibleCount === 0 && !noResultsMsg) {
                const msg = document.createElement('p');
                msg.id = 'noResultsMsg';
                msg.style.gridColumn = '1/-1';
                msg.style.textAlign = 'center';
                msg.style.padding = '3rem';
                msg.style.color = '#6c757d';
                msg.innerHTML = '<i class="fas fa-search"></i> No fertilizers match your filters. Try adjusting them!';
                grid.appendChild(msg);
            } else if (visibleCount > 0 && noResultsMsg) {
                noResultsMsg.remove();
            }
        }
        
        function resetFilters() {
            document.getElementById('typeFilter').value = '';
            document.getElementById('minPrice').value = '';
            document.getElementById('maxPrice').value = '';
            
            document.querySelectorAll('.product-card').forEach(product => {
                product.style.display = 'block';
            });
            
            const noResultsMsg = document.getElementById('noResultsMsg');
            if (noResultsMsg) noResultsMsg.remove();
        }
        
        // Search functionality
        document.getElementById('searchInput')?.addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            const products = document.querySelectorAll('.product-card');
            
            products.forEach(product => {
                const title = product.querySelector('.product-title')?.textContent.toLowerCase() || '';
                const type = product.querySelector('.product-type')?.textContent.toLowerCase() || '';
                const description = product.querySelector('.description')?.textContent.toLowerCase() || '';
                
                if (title.includes(term) || type.includes(term) || description.includes(term)) {
                    product.style.display = 'block';
                } else {
                    product.style.display = 'none';
                }
            });
        });
        
        // Initialize cart count
        updateCartCount();
    </script>
</body>
</html>