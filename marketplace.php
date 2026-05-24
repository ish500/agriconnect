<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "agri_marketplace");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get user data
$user_id = $_SESSION['farmer_id'];
$user_query = "SELECT * FROM farmers WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();

// Fetch products
$products_query = "SELECT p.*, f.name as seller_name, f.district as seller_district 
                   FROM products p 
                   JOIN farmers f ON p.farmer_id = f.id 
                   WHERE p.status = 'active' 
                   ORDER BY p.created_at DESC 
                   LIMIT 8";
$products_result = $conn->query($products_query);

// Fetch user listings
$listings_query = "SELECT * FROM products WHERE farmer_id = ? AND status = 'active' LIMIT 3";
$stmt = $conn->prepare($listings_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$listings_result = $stmt->get_result();

// Fetch messages
$messages_query = "SELECT m.*, f.name as sender_name 
                   FROM messages m 
                   JOIN farmers f ON m.sender_id = f.id 
                   WHERE m.receiver_id = ? 
                   ORDER BY m.created_at DESC LIMIT 3";
$stmt = $conn->prepare($messages_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$messages_result = $stmt->get_result();

// Unread count
$unread_query = "SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0";
$stmt = $conn->prepare($unread_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$unread_result = $stmt->get_result();
$unread_count = $unread_result->fetch_assoc()['count'];

// Districts array
$districts = [
    "Rusizi", "Nyagatare", "Rwamagana", "Kamonyi", "Burera", 
    "Nyaruguru", "Bugesera", "Gatsibo", "Ngoma", "Kirehe",
    "Kayonza", "Gicumbi", "Rulindo", "Musanze", "Nyamagabe",
    "Muhanga", "Ruhango", "Nyanza", "Huye", "Gisagara",
    "Karongi", "Kicukiro", "Nyarugenge", "Gasabo", "Rubavu",
    "Rutsiro", "Nyabihu", "Gakenke", "Ngororero", "Nyamasheke"
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>AgriConnect Rwanda - Farmer Marketplace</title>
    
    <!-- Font Awesome 6 (Free) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<!-- Leaflet Routing Machine (for route calculation) -->
<link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.css" />
<link rel="stylesheet" href="style.css">
<script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>
   
<!-- Select2 CSS for searchable dropdowns -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<!-- Custom styling for Select2 -->
<style>
    .select2-container .select2-selection--single {
        height: 46px;
        border: 2px solid #e9ecef;
        border-radius: 10px;
        padding: 5px;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 34px;
        color: #1a2a1f;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 42px;
    }
    .select2-dropdown {
        border-radius: 10px;
        border-color: #e9ecef;
    }
    .select2-search__field {
        border-radius: 8px !important;
        border: 1px solid #e9ecef !important;
        padding: 8px !important;
    }
    .select2-results__option--highlighted {
        background-color: #2d6a2e !important;
    }
</style>
</head>
<body>

<!-- TOP NAVBAR -->
<nav class="top-navbar">
    <div class="navbar-left">
        <button class="mobile-menu-btn" id="mobileMenuBtn">
            <i class="fas fa-bars"></i>
        </button>
        <div class="search-bar">
            <input type="text" placeholder="Search products, shops, farmers..." id="searchInput">
            <button class="search-btn"><i class="fas fa-search"></i></button>
        </div>
    </div>
    
    <div class="navbar-center">
        <div class="district-selector">
            <select id="districtSelect">
                <option value=""> All Districts</option>
                <?php foreach ($districts as $district): ?>
                    <option value="<?php echo strtolower($district); ?>"><?php echo $district; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="navbar-right">
        <div class="notification-icon">
            <i class="far fa-bell"></i>
            <span class="badge">3</span>
        </div>
        <div class="message-icon">
            <i class="far fa-comment-dots"></i>
            <span class="badge"><?php echo $unread_count; ?></span>
        </div>
        <div class="user-profile">
            <img src="assets/avatars/images.jpg" alt="<?php echo htmlspecialchars($user['name']); ?>">
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($user['name']); ?></span>
                <span class="user-role"><i class="fas fa-tractor"></i> Farmer</span>
            </div>
        </div>
    </div>
</nav>

<!-- MAIN LAYOUT -->
<div class="main-layout">
    <!-- LEFT SIDEBAR -->
    <aside class="left-sidebar" id="leftSidebar">
        <div class="sidebar-logo">
            <div class="logo-icon">🌾</div>
            <span>AgriConnect Rwanda</span>
        </div>
        
        <nav class="sidebar-menu">
            <a href="marketplace.php" class="menu-item active">
                <i class="fas fa-store menu-icon"></i>
                <span>Marketplace</span>
            </a>
            <a href="my_products.php" class="menu-item">
                 <i class="fas fa-box menu-icon"></i>
                        <span>My Products</span>
                     </a>
            
            <div class="menu-group">
                <a href="#" class="menu-item" onclick="toggleSubmenu(event)">
                    <i class="fas fa-store-alt menu-icon"></i>
                    <span>Shops</span>
                    <i class="fas fa-chevron-down arrow"></i>
                </a>
                <div class="submenu">
                    <a href="fertilizers.php" class="submenu-item"><i class="fas fa-flask"></i> Fertilizer</a>
                    <a href="pesticides.php" class="submenu-item"><i class="fas fa-biohazard"></i> Pesticide</a>
                    <a href="fungicides.php" class="submenu-item"><i class="fas fa-apple-alt"></i> Fungicide</a>
                    <a href="seeds.php" class="submenu-item"><i class="fas fa-seedling"></i> Seeds</a>
                </div>
            </div>
            
            <a href="entreprenuers.php" class="menu-item">
                <i class="fas fa-handshake menu-icon"></i>
                <span>Entrepreneurs</span>
            </a>
            <a href="orders.php" class="menu-item">
                <i class="fas fa-clipboard-list menu-icon"></i>
                <span>Orders</span>
                <span class="menu-badge">5</span>
            </a>
            <a href="messages.php" class="menu-item">
                <i class="fas fa-envelope menu-icon"></i>
                <span>Messages</span>
                <span class="menu-badge"><?php echo $unread_count; ?></span>
            </a>
            <a href="delivery.php" class="menu-item">
                <i class="fas fa-truck menu-icon"></i>
                <span>Delivery</span>
            </a>
            <a href="profile.php" class="menu-item">
                <i class="fas fa-user-circle menu-icon"></i>
                <span>Profile</span>
            </a>
            <a href="settings.php" class="menu-item">
                <i class="fas fa-sliders-h menu-icon"></i>
                <span>Settings</span>
            </a>
            <a href="logout.php" class="menu-item logout">
                <i class="fas fa-sign-out-alt menu-icon"></i>
                <span>Logout</span>
            </a>
        </nav>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="marketplace-header">
            <div>
                <h1><i class="fas fa-store"></i> Marketplace</h1>
                <p><i class="fas fa-leaf"></i> Buy, sell and grow together</p>
            </div>
            <button class="btn-primary" onclick="openPostProductModal()">
                <i class="fas fa-plus"></i> Post New Product
            </button>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <select id="categoryFilter" class="filter-select">
                <option value="">All Categories</option>
                <option value="beans">Beans</option>
                <option value="maize">Maize</option>
                <option value="bananas">Bananas</option>
                <option value="avocados">Avocados</option>
                <option value="potatoes">Potatoes</option>
                <option value="rice">Rice</option>
            </select>
            
            <select id="filterDistrict" class="filter-select">
                <option value="">All Districts</option>
                <?php foreach ($districts as $district): ?>
                    <option value="<?php echo strtolower($district); ?>"><?php echo $district; ?></option>
                <?php endforeach; ?>
            </select>
            
            <input type="number" id="minPrice" class="filter-input" placeholder="Min RWF">
            <input type="number" id="maxPrice" class="filter-input" placeholder="Max RWF">
            
            <button class="btn-filter" onclick="applyFilters()">
                <i class="fas fa-filter"></i> Apply
            </button>
        </div>

        <!-- Product Grid -->
        <div class="section-title">
            <i class="fas fa-fire"></i> Fresh From Farms
        </div>
                           <div class="product-grid" id="productGrid">
                        <?php if ($products_result && $products_result->num_rows > 0): ?>
                            <?php while ($product = $products_result->fetch_assoc()): ?>
                                <div class="product-card" data-category="<?php echo strtolower($product['name']); ?>" 
                                     data-district="<?php echo strtolower($product['district']); ?>" 
                                     data-price="<?php echo $product['price']; ?>">
                                    
                                    <?php if ($product['is_featured']): ?>
                                        <span class="featured-label"><i class="fas fa-star"></i> Featured</span>
                                    <?php endif; ?>
                                    
                                    <div class="product-image">
                                        <?php
                                        // Use uploaded image if exists, otherwise use default mapping
                                        $uploaded_image = $product['image_url'] ?? '';
                                        $uploaded_image_path = "assets/products/" . $uploaded_image;
                                        
                                        if (!empty($uploaded_image) && file_exists($uploaded_image_path) && $uploaded_image != 'default-product.jpg') {
                                            // Product has its own uploaded image
                                            $img_path = $uploaded_image_path;
                                        } else {
                                            // Fallback to keyword-based mapping
                                            $keyword_map = [
                                                'bean' => 'assets/product/beans.png',
                                                'maize' => 'maize (2).png', 
                                                'banana' => 'banana.png',
                                                'potato' => 'potatoes.png',
                                                'tomato' => 'tomatoes.png',
                                                'onion' => 'onions.png',
                                                'rice' => 'rice.png'
                                            ];
                                            
                                            $img_file = 'banana.png';
                                            $product_lower = strtolower($product['name']);
                                            
                                            foreach ($keyword_map as $keyword => $img) {
                                                if (strpos($product_lower, $keyword) !== false) {
                                                    $img_file = $img;
                                                    break;
                                                }
                                            }
                                            $img_path = "assets/product/" . $img_file;
                                        }
                                        ?>
                                        <img src="<?php echo $img_path; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width:100%; height:180px; object-fit:cover;">
                                    </div>
                                    
                                    <div class="product-info">
                                        <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                        <div class="price">RWF <?php echo number_format($product['price']); ?>/kg</div>
                                        <div class="quantity"><i class="fas fa-weight-hanging"></i> <?php echo number_format($product['quantity']); ?> kg</div>
                                        <div class="location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($product['district']); ?></div>
                                        
                                        <div class="seller-info">
                                            <img src="assets/avatars/images.jpg" alt="Seller" style="width:32px; height:32px; border-radius:50%; object-fit:cover;">
                                            <div>
                                                <span><?php echo htmlspecialchars($product['seller_name']); ?></span>
                                                <span class="role"><i class="fas fa-tractor"></i> Farmer</span>
                                            </div>
                                        </div>
                                        
                                        <div class="product-actions">
                                             <button class="btn-buy" onclick="buyProduct(<?php echo $product['id']; ?>)">
                                                    <i class="fas fa-shopping-cart"></i> Buy
                                             </button>
                                             <button class="btn-message" onclick="messageSeller(<?php echo $product['farmer_id']; ?>)">
                                                                  <i class="far fa-comment"></i> Chat
                                                 </button>
                                               <?php if ($product['farmer_id'] == $user_id): ?>
                                                          <button class="btn-delete" onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')">
                                                                          <i class="fas fa-trash-alt"></i> Delete
                                                           </button>
                                                  <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p style="grid-column: 1/-1; text-align: center; padding: 3rem;">No products found. <a href="#" onclick="openPostProductModal()">Post your first product</a></p>
                        <?php endif; ?>
                    </div>

        <!-- Shops Section -->
        <div class="section-title">
            <i class="fas fa-store"></i> Trusted Agro-Shops
        </div>
        <div class="shops-grid">
            <div class="shop-card">
                <div class="shop-image"><img src="assets/shops/shop11.jpg" alt="AgroCare"></div>
                <div class="shop-info">
                    <h4>AgroCare Rusizi</h4>
                    <p class="categories"><i class="fas fa-flask"></i> Fertilizer, Pesticide</p>
                    <p class="location"><i class="fas fa-map-marker-alt"></i> Rusizi</p>
                    <div class="rating"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i> 4.8</div>
                </div>
            </div>
            <div class="shop-card">
                <div class="shop-image"><img src="assets/shops/shop12.jpg" alt="FarmChoice"></div>
                <div class="shop-info">
                    <h4>Farmers Choice</h4>
                    <p class="categories"><i class="fas fa-seedling"></i> Seeds, Fungicide</p>
                    <p class="location"><i class="fas fa-map-marker-alt"></i> Nyagatare</p>
                    <div class="rating"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="far fa-star"></i> 4.5</div>
                </div>
            </div>
            <div class="shop-card">
                <div class="shop-image"><img src="assets/shops/shop13.jpg" alt="GreenGrocers"></div>
                <div class="shop-info">
                    <h4>Green Grocers</h4>
                    <p class="categories"><i class="fas fa-tractor"></i> Organic Fertilizer</p>
                    <p class="location"><i class="fas fa-map-marker-alt"></i> Gasabo</p>
                    <div class="rating"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i> 5.0</div>
                </div>
            </div>
        </div>

        <!-- Entrepreneurs Section -->
        <div class="section-title">
            <i class="fas fa-handshake"></i> Verified Buyers
        </div>
        <div class="entrepreneurs-grid">
            <div class="entrepreneur-card">
                <div class="entrepreneur-image"><img src="assets/entrepreneurs/seller.jpg" alt="Buyer"></div>
                <div class="entrepreneur-info">
                    <h4>Nyagatare Agro Ltd</h4>
                    <p class="company">Wholesale Buyer</p>
                    <p class="location"><i class="fas fa-map-marker-alt"></i> Nyagatare</p>
                    <button class="btn-negotiate" onclick="startNegotiation(1)"><i class="fas fa-chart-line"></i> Negotiate</button>
                </div>
            </div>
            <div class="entrepreneur-card">
                <div class="entrepreneur-image"><img src="assets/entrepreneurs/seller2.jpg" alt="Buyer"></div>
                <div class="entrepreneur-info">
                    <h4>Rwanda Farm Hub</h4>
                    <p class="company">Export Company</p>
                    <p class="location"><i class="fas fa-map-marker-alt"></i> Kigali</p>
                    <button class="btn-negotiate" onclick="startNegotiation(2)"><i class="fas fa-chart-line"></i> Negotiate</button>
                </div>
            </div>
            <div class="entrepreneur-card">
                <div class="entrepreneur-image"><img src="assets/entrepreneurs/buyer.jpg" alt="Buyer"></div>
                <div class="entrepreneur-info">
                    <h4>AgriExport Ltd</h4>
                    <p class="company">International Buyer</p>
                    <p class="location"><i class="fas fa-map-marker-alt"></i> Rusizi</p>
                    <button class="btn-negotiate" onclick="startNegotiation(3)"><i class="fas fa-chart-line"></i> Negotiate</button>
                </div>
            </div>
        </div>

        <!-- Feature Strip -->
        <div class="feature-strip">
            <div class="feature-item">
                <i class="fas fa-shield-alt feature-icon"></i>
                <span>Safe Transactions</span>
            </div>
            <div class="feature-item">
                <i class="fas fa-hand-holding-usd feature-icon"></i>
                <span>Fair Prices</span>
            </div>
            <div class="feature-item">
                <i class="fas fa-rocket feature-icon"></i>
                <span>Fast Delivery</span>
            </div>
            <div class="feature-item">
                <i class="fas fa-headset feature-icon"></i>
                <span>24/7 Farmer Support</span>
            </div>
        </div>
    </main>

    <!-- RIGHT PANEL -->
    <aside class="right-panel">
       <div class="panel-card delivery-card">
    <h3><i class="fas fa-truck-fast"></i> Delivery Across Rwanda</h3>
    <p>From <strong id="fromDistrictDisplay">Rusizi</strong> to <strong id="toDistrictDisplay">Nyagatare</strong> — all 30 districts covered</p>
    
    <!-- Real Map Container -->
    <div id="rwandaDeliveryMap" style="height: 250px; border-radius: 12px; margin: 12px 0; border: 1px solid #e9ecef;"></div>
    
    <!-- District Selection Controls -->
    <div style="display: flex; gap: 8px; margin: 12px 0;">
        <select id="fromDistrict" class="filter-select" style="flex: 1; font-size: 0.75rem;">
            <option value="">From District</option>
        </select>
        <select id="toDistrict" class="filter-select" style="flex: 1; font-size: 0.75rem;">
            <option value="">To District</option>
        </select>
        <button id="updateRouteBtn" class="btn-filter" style="padding: 0.5rem 1rem;">
            <i class="fas fa-route"></i>
        </button>
    </div>
    
    <!-- Distance & Cost Info -->
    <div id="deliveryInfo" style="background: #e8f5e9; padding: 10px; border-radius: 10px; margin: 10px 0; font-size: 0.8rem; display: none;">
        <div><i class="fas fa-road"></i> <strong>Distance:</strong> <span id="distanceKm">0</span> km</div>
        <div><i class="fas fa-clock"></i> <strong>Est. Time:</strong> <span id="estTime">0</span> days</div>
        <div><i class="fas fa-money-bill-wave"></i> <strong>Delivery Cost:</strong> RWF <span id="deliveryCost">0</span></div>
    </div>
    
    <button class="btn-delivery" onclick="calculateDeliveryWithMap()">
        <i class="fas fa-calculator"></i> Calculate Delivery
    </button>
</div>

        <div class="panel-card">
            <h3><i class="fas fa-boxes"></i> My Active Listings</h3>
            <div class="listings-container">
                <?php if ($listings_result && $listings_result->num_rows > 0): ?>
                    <?php while ($listing = $listings_result->fetch_assoc()): ?>
                    <div class="listing-item">
                        <div class="listing-info">
                            <h4><?php echo htmlspecialchars($listing['name']); ?></h4>
                            <p><?php echo number_format($listing['quantity']); ?> kg @ RWF <?php echo number_format($listing['price']); ?>/kg</p>
                        </div>
                        <span class="status-badge status-active"><i class="fas fa-check-circle"></i> Active</span>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; padding: 1rem; color: #6c757d;">No active listings</p>
                <?php endif; ?>
            </div>
            <button class="btn-add-listing" onclick="openPostProductModal()">
                <i class="fas fa-plus"></i> Add New Listing
            </button>
        </div>

        <div class="panel-card">
            <h3><i class="far fa-comments"></i> Recent Messages</h3>
            <div class="messages-container">
                <?php if ($messages_result && $messages_result->num_rows > 0): ?>
                    <?php while ($msg = $messages_result->fetch_assoc()): ?>
                    <div class="message-item">
                        <img src="assets/default-avatar.png" alt="Sender">
                        <div class="message-content">
                            <p class="sender-name"><?php echo htmlspecialchars($msg['sender_name']); ?></p>
                            <p class="message-preview"><?php echo htmlspecialchars(substr($msg['content'], 0, 35)); ?>...</p>
                            <span class="message-time"><i class="far fa-clock"></i> <?php echo time_ago($msg['created_at']); ?></span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; padding: 1rem; color: #6c757d;">No messages yet</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel-card negotiation-card">
            <h3><i class="fas fa-hand-holding-heart"></i> Negotiate Best Prices</h3>
            <p><i class="fas fa-users"></i> Connect with top buyers and get better rates</p>
            <button class="btn-negotiate-primary" onclick="openNegotiationModal()">
                <i class="fas fa-chart-line"></i> Start Negotiation
            </button>
        </div>
    </aside>
</div>

<!-- Modal -->
<div id="postModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <span class="modal-close" onclick="closeModal()"><i class="fas fa-times"></i></span>
        <h2 style="margin-bottom: 1.5rem;"><i class="fas fa-plus-circle"></i> Post New Product</h2>
        
        <form id="postProductForm" action="add_product.php" method="POST" enctype="multipart/form-data">
            
            <!-- Product Name -->
            <div class="form-group-modal">
                <label><i class="fas fa-tag"></i> Product Name *</label>
                <input type="text" name="name" placeholder="e.g., Fresh Beans, Organic Maize" required>
                <small style="color: #6c757d;">Be descriptive to attract buyers</small>
            </div>
            
            <!-- Category - CAN TYPE OR SELECT -->
            <div class="form-group-modal">
                <label><i class="fas fa-list"></i> Category *</label>
                <select id="categorySelect" name="category" style="width: 100%;">
                    <option value="">-- Type or Select Category --</option>
                    <option value="Beans">🌱 Beans</option>
                    <option value="Maize">🌽 Maize / Corn</option>
                    <option value="Bananas">🍌 Bananas</option>
                    <option value="Avocados">🥑 Avocados</option>
                    <option value="Potatoes">🥔 Potatoes</option>
                    <option value="Sweet Potatoes">🍠 Sweet Potatoes</option>
                    <option value="Rice">🍚 Rice</option>
                    <option value="Tomatoes">🍅 Tomatoes</option>
                    <option value="Onions">🧅 Onions</option>
                    <option value="Garlic">🧄 Garlic</option>
                    <option value="Cabbage">🥬 Cabbage</option>
                    <option value="Carrots">🥕 Carrots</option>
                    <option value="Peppers">🌶️ Peppers</option>
                    <option value="Spinach">🥬 Spinach</option>
                    <option value="Lettuce">🥬 Lettuce</option>
                    <option value="Eggplant">🍆 Eggplant</option>
                    <option value="Pumpkin">🎃 Pumpkin</option>
                    <option value="Pineapple">🍍 Pineapple</option>
                    <option value="Mangoes">🥭 Mangoes</option>
                    <option value="Oranges">🍊 Oranges</option>
                    <option value="Lemons">🍋 Lemons</option>
                    <option value="Coffee">☕ Coffee</option>
                    <option value="Tea">🍃 Tea</option>
                    <option value="Cassava">🌿 Cassava</option>
                    <option value="Sorghum">🌾 Sorghum</option>
                    <option value="Wheat">🌾 Wheat</option>
                    <option value="Soybeans">🫘 Soybeans</option>
                    <option value="Groundnuts">🥜 Groundnuts</option>
                    <option value="Sunflower">🌻 Sunflower</option>
                </select>
                <small style="color: #6c757d;">Start typing or select from list. You can also type your own category.</small>
            </div>
            
            <!-- District - SEARCHABLE DROPDOWN -->
            <div class="form-group-modal">
                <label><i class="fas fa-map-marker-alt"></i> District *</label>
                <select id="districtSelect" name="district" style="width: 100%;">
                    <option value="">-- Type or Select District --</option>
                    <option value="Rusizi">Rusizi</option>
                    <option value="Nyagatare">Nyagatare</option>
                    <option value="Rwamagana">Rwamagana</option>
                    <option value="Kamonyi">Kamonyi</option>
                    <option value="Burera">Burera</option>
                    <option value="Nyaruguru">Nyaruguru</option>
                    <option value="Bugesera">Bugesera</option>
                    <option value="Gatsibo">Gatsibo</option>
                    <option value="Ngoma">Ngoma</option>
                    <option value="Kirehe">Kirehe</option>
                    <option value="Kayonza">Kayonza</option>
                    <option value="Gicumbi">Gicumbi</option>
                    <option value="Rulindo">Rulindo</option>
                    <option value="Musanze">Musanze</option>
                    <option value="Nyamagabe">Nyamagabe</option>
                    <option value="Muhanga">Muhanga</option>
                    <option value="Ruhango">Ruhango</option>
                    <option value="Nyanza">Nyanza</option>
                    <option value="Huye">Huye</option>
                    <option value="Gisagara">Gisagara</option>
                    <option value="Karongi">Karongi</option>
                    <option value="Kicukiro">Kicukiro</option>
                    <option value="Nyarugenge">Nyarugenge</option>
                    <option value="Gasabo">Gasabo</option>
                    <option value="Rubavu">Rubavu</option>
                    <option value="Rutsiro">Rutsiro</option>
                    <option value="Nyabihu">Nyabihu</option>
                    <option value="Gakenke">Gakenke</option>
                    <option value="Ngororero">Ngororero</option>
                    <option value="Nyamasheke">Nyamasheke</option>
                </select>
                <small style="color: #6c757d;">Start typing district name to search quickly</small>
            </div>
            
            <!-- Quantity and Price Row -->
            <div class="form-row-modal">
                <div class="form-group-modal half">
                    <label><i class="fas fa-weight-hanging"></i> Quantity (kg) *</label>
                    <input type="number" name="quantity" step="0.01" placeholder="e.g., 500" required>
                </div>
                
                <div class="form-group-modal half">
                    <label><i class="fas fa-money-bill-wave"></i> Price (Rwf/kg) *</label>
                    <input type="number" name="price" step="0.01" placeholder="e.g., 850" required>
                </div>
            </div>
            
            <!-- Image Upload -->
            <div class="form-group-modal">
                <label><i class="fas fa-image"></i> Product Image (Optional)</label>
                <input type="file" name="image" accept="image/*" id="modalImageInput">
                <small style="color: #6c757d;">Accepted: JPG, PNG, GIF (Max 5MB)</small>
                <div class="image-preview-modal" id="modalImagePreview" style="display: none; margin-top: 10px;">
                    <img id="modalPreviewImg" src="#" alt="Preview" style="max-width: 150px; border-radius: 8px;">
                </div>
            </div>
            
            <button type="submit" class="btn-primary" style="width: 100%; margin-top: 1rem;">
                <i class="fas fa-cloud-upload-alt"></i> Publish Product
            </button>
        </form>
    </div>
</div>

<script>
// Mobile menu toggle
const mobileBtn = document.getElementById('mobileMenuBtn');
const sidebar = document.getElementById('leftSidebar');
if (mobileBtn) {
    mobileBtn.addEventListener('click', () => {
        sidebar.classList.toggle('show');
    });
}

// Submenu toggle
function toggleSubmenu(event) {
    event.preventDefault();
    const parent = event.currentTarget.closest('.menu-group');
    const submenu = parent.querySelector('.submenu');
    const arrow = parent.querySelector('.arrow');
    submenu.classList.toggle('show');
    if (arrow) {
        arrow.style.transform = submenu.classList.contains('show') ? 'rotate(180deg)' : 'rotate(0)';
    }
}

// Filter products
function applyFilters() {
    const category = document.getElementById('categoryFilter').value.toLowerCase();
    const district = document.getElementById('filterDistrict').value.toLowerCase();
    const minPrice = parseInt(document.getElementById('minPrice').value) || 0;
    const maxPrice = parseInt(document.getElementById('maxPrice').value) || Infinity;
    
    const products = document.querySelectorAll('.product-card');
    let visibleCount = 0;
    
    products.forEach(product => {
        let show = true;
        const productCat = product.dataset.category || '';
        const productDistrict = product.dataset.district || '';
        const productPrice = parseInt(product.dataset.price) || 0;
        
        if (category && !productCat.includes(category)) show = false;
        if (district && productDistrict !== district) show = false;
        if (productPrice < minPrice || productPrice > maxPrice) show = false;
        
        product.style.display = show ? 'block' : 'none';
        if (show) visibleCount++;
    });
    
    const grid = document.getElementById('productGrid');
    const noResults = document.getElementById('noResultsMsg');
    if (visibleCount === 0 && !noResults) {
        const msg = document.createElement('p');
        msg.id = 'noResultsMsg';
        msg.style.gridColumn = '1/-1';
        msg.style.textAlign = 'center';
        msg.style.padding = '3rem';
        msg.innerHTML = '<i class="fas fa-search"></i> No products match your filters. Try adjusting them!';
        grid.appendChild(msg);
    } else if (visibleCount > 0 && noResults) {
        noResults.remove();
    }
}

// Search
const searchInput = document.getElementById('searchInput');
if (searchInput) {
    searchInput.addEventListener('input', function(e) {
        const term = e.target.value.toLowerCase();
        const products = document.querySelectorAll('.product-card');
        products.forEach(product => {
            const name = product.querySelector('h3')?.textContent.toLowerCase() || '';
            const seller = product.querySelector('.seller-info span')?.textContent.toLowerCase() || '';
            if (name.includes(term) || seller.includes(term)) {
                product.style.display = 'block';
            } else {
                product.style.display = 'none';
            }
        });
    });
}

// District filter
const districtSelect = document.getElementById('districtSelect');
if (districtSelect) {
    districtSelect.addEventListener('change', function(e) {
        document.getElementById('filterDistrict').value = e.target.value;
        applyFilters();
    });
}

// Modal functions
function openPostProductModal() {
    document.getElementById('postModal').classList.add('show');
}

function closeModal() {
    document.getElementById('postModal').classList.remove('show');
}

function buyProduct(productId) {
    alert(`Proceeding to checkout for product #${productId}`);
}

function messageSeller(sellerId) {
    alert(`Opening chat with farmer #${sellerId}`);
}

function startNegotiation(entrepreneurId) {
    const offer = prompt('Enter your offer price per kg (RWF):');
    if (offer) alert(`Your offer of ${offer} RWF/kg has been sent!`);
}

function checkDeliveryOptions() {
    const from = prompt('From which district? (e.g., Rusizi)');
    const to = prompt('To which district? (e.g., Nyagatare)');
    if (from && to) alert(`Delivery from ${from} to ${to}\nEstimated: 2-4 days\nCost: ~5,000-12,000 RWF`);
}

function openNegotiationModal() {
    alert('Connect with top buyers for better prices! We\'ll match you soon.');
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('postModal');
    if (event.target === modal) closeModal();
}

console.log('AgriConnect Rwanda — Marketplace ready 🇷🇼');
// ========== RWANDA INTERACTIVE MAP WITH DISTRICTS ==========
let deliveryMap;
let routeControl;
let currentRoute = null;

// Rwanda district coordinates (center points for each district)
const districtCoordinates = {
    "Rusizi": [-2.485, 28.848],
    "Nyagatare": [-1.299, 30.314],
    "Rwamagana": [-1.948, 30.434],
    "Kamonyi": [-2.019, 29.891],
    "Burera": [-1.5, 29.8],
    "Nyaruguru": [-2.816, 29.6],
    "Bugesera": [-2.283, 30.1],
    "Gatsibo": [-1.6, 30.4],
    "Ngoma": [-2.233, 30.4],
    "Kirehe": [-2.283, 30.85],
    "Kayonza": [-1.933, 30.516],
    "Gicumbi": [-1.6, 29.9],
    "Rulindo": [-1.7, 29.95],
    "Musanze": [-1.5, 29.633],
    "Nyamagabe": [-2.466, 29.466],
    "Muhanga": [-2.083, 29.75],
    "Ruhango": [-2.2, 29.75],
    "Nyanza": [-2.35, 29.733],
    "Huye": [-2.6, 29.733],
    "Gisagara": [-2.65, 29.783],
    "Karongi": [-2.15, 29.35],
    "Kicukiro": [-1.978, 30.089],
    "Nyarugenge": [-1.945, 30.061],
    "Gasabo": [-1.883, 30.1],
    "Rubavu": [-1.683, 29.35],
    "Rutsiro": [-1.85, 29.333],
    "Nyabihu": [-1.65, 29.55],
    "Gakenke": [-1.65, 29.75],
    "Ngororero": [-1.85, 29.63],
    "Nyamasheke": [-2.333, 29.15]
};

// Delivery cost calculation (RWF per km)
const COST_PER_KM = 650; // Approximate cost per km in RWF
const AVERAGE_SPEED_KMH = 40; // Average delivery truck speed

// Initialize the map
function initDeliveryMap() {
    if (deliveryMap) {
        deliveryMap.remove();
    }
    
    // Center of Rwanda
    deliveryMap = L.map('rwandaDeliveryMap').setView([-1.94, 29.87], 8);
    
    // Add OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 18,
        minZoom: 7
    }).addTo(deliveryMap);
    
    // Add Rwanda boundary highlight (approximate)
    L.rectangle([[-2.9, 28.7], [-1.0, 30.9]], {
        color: "#2d6a2e",
        weight: 2,
        fill: false,
        dashArray: "5, 5"
    }).addTo(deliveryMap);
    
    // Add markers for major districts
    Object.keys(districtCoordinates).forEach(district => {
        const coords = districtCoordinates[district];
        const marker = L.marker(coords).addTo(deliveryMap);
        marker.bindPopup(`
            <b>${district}</b><br>
            <i class="fas fa-tractor"></i> Agricultural Hub<br>
            <button onclick="selectDistrictForDelivery('${district}')" 
                    style="background: #2d6a2e; color: white; border: none; padding: 4px 8px; border-radius: 6px; margin-top: 5px; cursor: pointer;">
                Set as destination
            </button>
        `);
    });
    
    // Add scale bar
    L.control.scale({ metric: true, imperial: false }).addTo(deliveryMap);
}

// Populate district dropdowns
function populateDistrictDropdowns() {
    const fromSelect = document.getElementById('fromDistrict');
    const toSelect = document.getElementById('toDistrict');
    
    const districts = Object.keys(districtCoordinates).sort();
    
    districts.forEach(district => {
        const option1 = document.createElement('option');
        option1.value = district;
        option1.textContent = district;
        fromSelect.appendChild(option1);
        
        const option2 = document.createElement('option');
        option2.value = district;
        option2.textContent = district;
        toSelect.appendChild(option2);
    });
    
    // Set default values
    fromSelect.value = 'Rusizi';
    toSelect.value = 'Nyagatare';
    document.getElementById('fromDistrictDisplay').textContent = 'Rusizi';
    document.getElementById('toDistrictDisplay').textContent = 'Nyagatare';
}

// Calculate distance between two points (Haversine formula)
function calculateDistance(lat1, lon1, lat2, lon2) {
    const R = 6371; // Earth's radius in km
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
              Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
              Math.sin(dLon/2) * Math.sin(dLon/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    return R * c;
}

// Show route between two districts
function showRoute(fromDistrict, toDistrict) {
    if (!districtCoordinates[fromDistrict] || !districtCoordinates[toDistrict]) {
        alert('Please select valid districts');
        return;
    }
    
    const fromCoords = districtCoordinates[fromDistrict];
    const toCoords = districtCoordinates[toDistrict];
    
    // Remove existing route
    if (routeControl) {
        deliveryMap.removeControl(routeControl);
    }
    
    // Add route using Leaflet Routing Machine
    routeControl = L.Routing.control({
        waypoints: [
            L.latLng(fromCoords[0], fromCoords[1]),
            L.latLng(toCoords[0], toCoords[1])
        ],
        routeWhileDragging: false,
        showAlternatives: false,
        lineOptions: {
            styles: [{ color: '#2d6a2e', weight: 4, opacity: 0.7 }]
        },
        createMarker: function() { return null; }, // Don't add extra markers
        addWaypoints: false,
        draggableWaypoints: false
    }).addTo(deliveryMap);
    
    // Calculate distance and cost
    const distance = calculateDistance(fromCoords[0], fromCoords[1], toCoords[0], toCoords[1]);
    const cost = distance * COST_PER_KM;
    const timeHours = distance / AVERAGE_SPEED_KMH;
    const timeDays = Math.ceil(timeHours / 8); // Assuming 8 hours of driving per day
    
    // Update delivery info
    document.getElementById('distanceKm').textContent = Math.round(distance);
    document.getElementById('deliveryCost').textContent = Math.round(cost).toLocaleString();
    document.getElementById('estTime').textContent = timeDays;
    document.getElementById('deliveryInfo').style.display = 'block';
    
    // Fit map to show both points
    const bounds = L.latLngBounds([fromCoords, toCoords]);
    deliveryMap.fitBounds(bounds, { padding: [50, 50] });
    
    // Add custom markers
    L.marker(fromCoords, {
        icon: L.divIcon({
            html: '<div style="background: #2d6a2e; color: white; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-store" style="font-size: 14px;"></i></div>',
            iconSize: [30, 30],
            className: 'custom-marker'
        })
    }).addTo(deliveryMap).bindPopup(`<b>${fromDistrict}</b><br>Starting point`);
    
    L.marker(toCoords, {
        icon: L.divIcon({
            html: '<div style="background: #dc3545; color: white; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-flag-checkered" style="font-size: 14px;"></i></div>',
            iconSize: [30, 30],
            className: 'custom-marker'
        })
    }).addTo(deliveryMap).bindPopup(`<b>${toDistrict}</b><br>Destination`);
    
    // Store current route for reference
    currentRoute = { from: fromDistrict, to: toDistrict, distance: distance, cost: cost };
}

// Calculate delivery with selected districts
function calculateDeliveryWithMap() {
    const fromDistrict = document.getElementById('fromDistrict').value;
    const toDistrict = document.getElementById('toDistrict').value;
    
    if (!fromDistrict || !toDistrict) {
        alert('Please select both districts');
        return;
    }
    
    if (fromDistrict === toDistrict) {
        alert('Please select different districts');
        return;
    }
    
    // Update displays
    document.getElementById('fromDistrictDisplay').textContent = fromDistrict;
    document.getElementById('toDistrictDisplay').textContent = toDistrict;
    
    // Show route
    showRoute(fromDistrict, toDistrict);
}

// Helper function to select district from popup
function selectDistrictForDelivery(district) {
    const toSelect = document.getElementById('toDistrict');
    toSelect.value = district;
    calculateDeliveryWithMap();
}

// Update route when districts change
document.getElementById('updateRouteBtn')?.addEventListener('click', calculateDeliveryWithMap);

// Auto-calculate when either district changes
document.getElementById('fromDistrict')?.addEventListener('change', function() {
    if (this.value && document.getElementById('toDistrict').value) {
        calculateDeliveryWithMap();
    }
});

document.getElementById('toDistrict')?.addEventListener('change', function() {
    if (this.value && document.getElementById('fromDistrict').value) {
        calculateDeliveryWithMap();
    }
});

// Initialize everything when page loads
document.addEventListener('DOMContentLoaded', function() {
    populateDistrictDropdowns();
    initDeliveryMap();
    
    // Auto-calculate default route (Rusizi to Nyagatare)
    setTimeout(() => {
        calculateDeliveryWithMap();
    }, 1000);
});

// Override the old checkDeliveryOptions function
window.checkDeliveryOptions = function() {
    calculateDeliveryWithMap();
};
// Delete product function with confirmation
function deleteProduct(productId, productName) {
    if (confirm(`Are you sure you want to delete "${productName}"? This action cannot be undone.`)) {
        // Show loading indicator
        const btn = event.target.closest('.btn-delete');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
        btn.disabled = true;
        
        // Redirect to delete script
        window.location.href = `delete_product.php?id=${productId}`;
    }
}

// Show success/error messages
<?php if (isset($_SESSION['delete_success'])): ?>
    alert('<?php echo $_SESSION['delete_success']; ?>');
    <?php unset($_SESSION['delete_success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['delete_error'])): ?>
    alert('<?php echo $_SESSION['delete_error']; ?>');
    <?php unset($_SESSION['delete_error']); ?>
<?php endif; ?>
// Initialize Select2 for category (searchable + allows custom values)
$(document).ready(function() {
    // Category Select2 - allows custom typing
    $('#categorySelect').select2({
        placeholder: "-- Type or Select Category --",
        allowClear: true,
        tags: true,  // This allows users to type custom categories!
        theme: 'default',
        width: '100%',
        language: {
            noResults: function() {
                return "Type to add new category...";
            }
        }
    });
    
    // District Select2 - searchable dropdown
    $('#districtSelect').select2({
        placeholder: "-- Type or Select District --",
        allowClear: true,
        theme: 'default',
        width: '100%'
    });
});

// Also handle when modal opens (reinitialize Select2)
function openPostProductModal() {
    document.getElementById('postModal').classList.add('show');
    
    // Reinitialize Select2 for the modal (fixes any issues)
    setTimeout(function() {
        $('#categorySelect').select2({
            tags: true,
            placeholder: "-- Type or Select Category --",
            dropdownParent: $('#postModal')
        });
        $('#districtSelect').select2({
            placeholder: "-- Type or Select District --",
            dropdownParent: $('#postModal')
        });
    }, 100);
}

</script>

<?php
function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    return floor($diff / 86400) . ' days ago';
}
?>

</body>
</html>

<?php $conn->close(); ?>