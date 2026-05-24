<?php
session_start();
if (!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Seeds - AgriConnect Rwanda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fb; }
        .navbar { background: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e9ecef; }
        .logo h2 { color: #2d6a2e; }
        .nav-links a { text-decoration: none; color: #4a5a48; margin: 0 1rem; }
        .container { max-width: 1400px; margin: 0 auto; padding: 2rem; }
        .page-header { text-align: center; margin-bottom: 2rem; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.5rem; }
        .product-card { background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.05); padding: 1.2rem; text-align: center; }
        .product-image { width: 100px; height: 100px; background: #e8f5e9; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; }
        .product-image i { font-size: 3rem; color: #2d6a2e; }
        .btn-add { background: #2d6a2e; color: white; border: none; padding: 0.6rem 1.5rem; border-radius: 30px; cursor: pointer; margin-top: 1rem; }
        .seeds-list { margin-top: 2rem; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo"><h2>🌾 AgriConnect Rwanda</h2></div>
        <div class="nav-links">
            <a href="marketplace.php">Marketplace</a>
            <a href="fertilizers.php">Fertilizers</a>
            <a href="seeds.php" style="color:#2d6a2e;">Seeds</a>
            <a href="cart.php">Cart</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-seedling"></i> Quality Seeds for Rwandan Farmers</h1>
            <p>High-yield, disease-resistant seeds from trusted suppliers</p>
        </div>

        <div class="product-grid">
            <?php
            $seeds = [
                ['Maize Seed (H629)', 'High yield, drought tolerant', 12500, 50, 'maize'],
                ['Bean Seed (RWR 2245)', 'Disease resistant, high protein', 8900, 25, 'bean'],
                ['Rice Seed (NERICA 4)', 'Drought tolerant, high yield', 15600, 25, 'rice'],
                ['Potato Seed (Kinigi)', 'Certified disease-free', 18500, 30, 'potato'],
                ['Tomato Seed (Tengeru 97)', 'High yield, disease resistant', 4500, 10, 'tomato'],
                ['Onion Seed (Red Creole)', 'Long shelf life, high yield', 3500, 10, 'onion'],
                ['Cabbage Seed (Copenhagen)', 'Large heads, disease resistant', 2800, 10, 'cabbage'],
                ['Carrot Seed (Nantes)', 'Sweet taste, high yield', 3200, 10, 'carrot'],
                ['Pepper Seed (California Wonder)', 'Sweet pepper, high yield', 4200, 10, 'pepper'],
                ['Soybean Seed (SB 24)', 'High protein, nitrogen fixing', 9800, 25, 'soybean']
            ];
            foreach($seeds as $seed): ?>
            <div class="product-card">
                <div class="product-image"><i class="fas fa-seedling"></i></div>
                <h3><?php echo $seed[0]; ?></h3>
                <p style="color:#6c757d; font-size:0.8rem; margin:0.5rem 0;"><?php echo $seed[1]; ?></p>
                <p><strong>RWF <?php echo number_format($seed[2]); ?></strong> / <?php echo $seed[3]; ?>kg bag</p>
                <input type="number" id="seed_qty" min="1" value="1" style="width:60px; padding:0.3rem; margin:0.5rem;">
                <button class="btn-add" onclick="addSeedToCart('<?php echo $seed[0]; ?>', <?php echo $seed[2]; ?>)"><i class="fas fa-cart-plus"></i> Add to Cart</button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        function addSeedToCart(name, price) {
            let cart = JSON.parse(localStorage.getItem('cart') || '[]');
            let qty = document.getElementById('seed_qty')?.value || 1;
            cart.push({ type: 'seed', name: name, price: price, quantity: parseInt(qty), timestamp: Date.now() });
            localStorage.setItem('cart', JSON.stringify(cart));
            alert(`${name} added to cart!`);
        }
    </script>
</body>
</html>