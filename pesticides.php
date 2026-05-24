<?php
session_start();
if (!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "agri_marketplace");

$conn->query("CREATE TABLE IF NOT EXISTS pesticides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    target_pests TEXT,
    price DECIMAL(10,2),
    discount_price DECIMAL(10,2),
    quantity_ml INT,
    application_rate VARCHAR(100),
    manufacturer VARCHAR(100),
    stock INT DEFAULT 0,
    image_url VARCHAR(255)
)");

$pesticides = [
    ['ROCKET (48% EC)', 'Aphids, bollworms, leaf miners', 12500, 11250, 500, '15-20ml per 20L water', 'Adama Agricultural', 300],
    ['DUDU (Lambda-cyhalothrin)', 'Cutworms, armyworms, aphids', 9800, 8820, 250, '10-15ml per 20L water', 'Syngenta', 250],
    ['CYPRO (Profenofos)', 'Caterpillars, mites, thrips', 15500, 13950, 500, '20-25ml per 20L water', 'Bayer', 200],
    ['KIYODA (Cypermethrin)', 'Stem borers, pod borers', 8900, 8010, 250, '10ml per 20L water', 'Local Production', 400],
    ['ACEPHATE 75% SP', 'Whiteflies, leaf miners', 11200, 10080, 200, '15g per 20L water', 'India Import', 180],
    ['CONFIDOR (Imidacloprid)', 'Sucking pests, termites', 18500, 16650, 250, '5ml per 20L water', 'Bayer', 150],
    ['MATCH (Lufenuron)', 'Leaf miners, caterpillars', 22000, 19800, 250, '10ml per 20L water', 'Syngenta', 120],
    ['VERTIMEC (Abamectin)', 'Mites, leaf miners', 19500, 17550, 250, '8ml per 20L water', 'Syngenta', 130]
];

$insert = $conn->prepare("INSERT INTO pesticides (name, target_pests, price, discount_price, quantity_ml, application_rate, manufacturer, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($pesticides as $p) {
    $insert->bind_param("ssddissi", $p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $p[7]);
    $insert->execute();
}

$products = $conn->query("SELECT * FROM pesticides WHERE stock > 0 ORDER BY name");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pesticides - AgriConnect Rwanda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f7f9fc; }
        .navbar { background: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e9ecef; }
        .logo h2 { color: #2d6a2e; }
        .nav-links { display: flex; gap: 2rem; align-items: center; }
        .nav-links a { text-decoration: none; color: #4a5a48; font-weight: 500; }
        .nav-links a:hover, .nav-links a.active { color: #2d6a2e; }
        .container { max-width: 1400px; margin: 0 auto; padding: 2rem; }
        .page-header { text-align: center; margin-bottom: 2rem; }
        .page-header h1 { color: #2d6a2e; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1.5rem; }
        .product-card { background: white; border-radius: 16px; padding: 1.2rem; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .product-title { font-size: 1.1rem; font-weight: 600; margin-bottom: 0.5rem; color: #2d6a2e; }
        .target-pests { background: #fff3cd; padding: 0.3rem; border-radius: 8px; font-size: 0.8rem; margin: 0.5rem 0; }
        .price { font-size: 1.3rem; font-weight: 700; color: #2d6a2e; }
        .old-price { text-decoration: line-through; color: #dc3545; font-size: 0.9rem; }
        .application { font-size: 0.8rem; color: #6c757d; margin: 0.5rem 0; }
        .quantity { margin: 0.5rem 0; display: flex; align-items: center; gap: 0.5rem; }
        .quantity input { width: 70px; padding: 0.3rem; border: 1px solid #e9ecef; border-radius: 8px; }
        .btn-add { width: 100%; background: #2d6a2e; color: white; border: none; padding: 0.6rem; border-radius: 30px; cursor: pointer; font-weight: 600; }
        .btn-add:hover { background: #1e4a1f; }
        @media (max-width: 768px) { .container { padding: 1rem; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo"><h2>🌾 AgriConnect Rwanda</h2></div>
        <div class="nav-links">
            <a href="marketplace.php">Marketplace</a>
            <a href="fertilizers.php">Fertilizers</a>
            <a href="pesticides.php" class="active">Pesticides</a>
            <a href="fungicides.php">Fungicides</a>
            <a href="delivery.php">Delivery</a>
            <a href="cart.php"><i class="fas fa-shopping-cart"></i> Cart (<span id="cartCount">0</span>)</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-biohazard"></i> Common Pesticides in Rwanda</h1>
            <p>Effective pest control for healthy crops</p>
        </div>

        <div class="product-grid">
            <?php while ($p = $products->fetch_assoc()): ?>
            <div class="product-card">
                <h3 class="product-title"><?php echo $p['name']; ?></h3>
                <div class="target-pests"><i class="fas fa-bug"></i> Targets: <?php echo $p['target_pests']; ?></div>
                <div>
                    <span class="price">RWF <?php echo number_format($p['price']); ?></span>
                    <span class="old-price">RWF <?php echo number_format($p['price'] * 1.1); ?></span>
                </div>
                <div class="application"><i class="fas fa-tachometer-alt"></i> Application: <?php echo $p['application_rate']; ?></div>
                <p><small>Volume: <?php echo $p['quantity_ml']; ?>ml | Stock: <?php echo $p['stock']; ?></small></p>
                <div class="quantity">
                    <label>Qty:</label>
                    <input type="number" id="qty_<?php echo $p['id']; ?>" min="1" max="<?php echo $p['stock']; ?>" value="1">
                </div>
                <button class="btn-add" onclick="addToCart('pesticide', <?php echo $p['id']; ?>, '<?php echo $p['name']; ?>', <?php echo $p['price']; ?>)">
                    <i class="fas fa-shopping-cart"></i> Add to Cart
                </button>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <script>
        let cart = JSON.parse(localStorage.getItem('cart') || '[]');
        function updateCartCount() { document.getElementById('cartCount').innerText = cart.length; }
        function addToCart(type, id, name, price) {
            const qty = document.getElementById(`qty_${id}`)?.value || 1;
            cart.push({ type, id, name, price, quantity: parseInt(qty) });
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartCount();
            alert(`${name} added to cart!`);
        }
        updateCartCount();
    </script>
</body>
</html>