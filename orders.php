<?php
session_start();
if (!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "agri_marketplace");
$farmer_id = $_SESSION['farmer_id'];

// Create orders table
$conn->query("CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT NOT NULL,
    order_type VARCHAR(50) NOT NULL,
    product_name VARCHAR(100),
    quantity DECIMAL(10,2),
    price DECIMAL(10,2),
    total DECIMAL(10,2),
    status VARCHAR(50) DEFAULT 'pending',
    delivery_address TEXT,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Get orders made by this farmer (purchases)
$purchases = $conn->query("SELECT * FROM orders WHERE farmer_id = $farmer_id AND order_type != 'sell' ORDER BY order_date DESC");

// Get orders made on farmer's products (sales)
$sales = $conn->query("SELECT o.*, p.name as product_name, f.name as buyer_name 
    FROM orders o 
    JOIN products p ON o.product_id = p.id 
    JOIN farmers f ON o.buyer_id = f.id 
    WHERE p.farmer_id = $farmer_id 
    ORDER BY o.order_date DESC");

// Count pending sales
$pending_sales = $conn->query("SELECT COUNT(*) as count FROM orders o JOIN products p ON o.product_id = p.id WHERE p.farmer_id = $farmer_id AND o.status = 'pending'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Orders - AgriConnect Rwanda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fb; }
        .navbar { background: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e9ecef; }
        .logo h2 { color: #2d6a2e; }
        .nav-links a { text-decoration: none; color: #4a5a48; margin: 0 1rem; }
        .container { max-width: 1400px; margin: 0 auto; padding: 2rem; }
        .page-header { margin-bottom: 2rem; }
        .tabs { display: flex; gap: 1rem; margin-bottom: 2rem; border-bottom: 1px solid #e9ecef; }
        .tab { padding: 0.8rem 1.5rem; cursor: pointer; border: none; background: none; font-weight: 600; }
        .tab.active { color: #2d6a2e; border-bottom: 3px solid #2d6a2e; }
        .orders-table { background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid #e9ecef; }
        th { background: #f8f9fa; font-weight: 600; }
        .status { padding: 0.2rem 0.8rem; border-radius: 20px; font-size: 0.7rem; font-weight: 600; display: inline-block; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cfe2ff; color: #084298; }
        .status-shipped { background: #cff4fc; color: #055160; }
        .status-delivered { background: #d1e7dd; color: #0f5132; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .btn-update { background: #2d6a2e; color: white; border: none; padding: 0.3rem 0.8rem; border-radius: 20px; cursor: pointer; }
        .search-bar { display: flex; gap: 1rem; margin-bottom: 2rem; }
        .search-bar input { flex: 1; padding: 0.7rem; border: 1px solid #e9ecef; border-radius: 30px; }
        .search-bar button { background: #2d6a2e; color: white; border: none; padding: 0.7rem 1.5rem; border-radius: 30px; cursor: pointer; }
        @media (max-width: 768px) { .container { padding: 1rem; } table { font-size: 0.8rem; } th, td { padding: 0.5rem; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo"><h2>🌾 AgriConnect Rwanda</h2></div>
        <div class="nav-links">
            <a href="marketplace.php">Marketplace</a>
            <a href="orders.php" style="color:#2d6a2e;">My Orders</a>
            <a href="cart.php">Cart</a>
            <a href="profile.php">Profile</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-clipboard-list"></i> My Orders</h1>
            <p>Track your purchases and sales</p>
            <?php if($pending_sales > 0): ?>
            <div class="alert" style="background:#fff3cd; padding:0.8rem; border-radius:12px; margin-top:1rem;">
                <i class="fas fa-bell"></i> You have <?php echo $pending_sales; ?> new order<?php echo $pending_sales > 1 ? 's' : ''; ?> on your products!
            </div>
            <?php endif; ?>
        </div>

        <div class="search-bar">
            <input type="text" id="searchInput" placeholder="Search orders by product name...">
            <button onclick="searchOrders()"><i class="fas fa-search"></i> Search</button>
        </div>

        <div class="tabs">
            <button class="tab active" onclick="showTab('purchases')">📦 My Purchases</button>
            <button class="tab" onclick="showTab('sales')">💰 Sales (Orders on my products)</button>
        </div>

        <!-- Purchases Section -->
        <div id="purchasesSection">
            <div class="orders-table">
                <table>
                    <thead>
                        <tr><th>Order ID</th><th>Product</th><th>Quantity</th><th>Total Price</th><th>Status</th><th>Order Date</th><th>Action</th></tr>
                    </thead>
                    <tbody id="purchasesBody">
                        <?php if($purchases->num_rows > 0): ?>
                            <?php while($order = $purchases->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $order['id']; ?></td>
                                <td><?php echo $order['product_name']; ?></td>
                                <td><?php echo $order['quantity']; ?> kg</td>
                                <td>RWF <?php echo number_format($order['total']); ?></td>
                                <td><span class="status status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                <td><button class="btn-update" onclick="trackOrder(<?php echo $order['id']; ?>)">Track</button></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align:center;">No purchases yet. <a href="fertilizers.php">Shop now</a></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Sales Section -->
        <div id="salesSection" style="display: none;">
            <div class="orders-table">
                <table>
                    <thead>
                        <tr><th>Order ID</th><th>Product</th><th>Buyer</th><th>Quantity</th><th>Total</th><th>Status</th><th>Order Date</th><th>Action</th></tr>
                    </thead>
                    <tbody id="salesBody">
                        <?php if($sales->num_rows > 0): ?>
                            <?php while($sale = $sales->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $sale['id']; ?></td>
                                <td><?php echo $sale['product_name']; ?></td>
                                <td><?php echo $sale['buyer_name']; ?></td>
                                <td><?php echo $sale['quantity']; ?> kg</td>
                                <td>RWF <?php echo number_format($sale['total']); ?></td>
                                <td><span class="status status-<?php echo $sale['status']; ?>"><?php echo ucfirst($sale['status']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($sale['order_date'])); ?></td>
                                <td>
                                    <?php if($sale['status'] == 'pending'): ?>
                                    <button class="btn-update" onclick="updateOrderStatus(<?php echo $sale['id']; ?>, 'processing')">Accept</button>
                                    <?php elseif($sale['status'] == 'processing'): ?>
                                    <button class="btn-update" onclick="updateOrderStatus(<?php echo $sale['id']; ?>, 'shipped')">Mark Shipped</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="8" style="text-align:center;">No sales yet. Post products to get orders!</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function showTab(tab) {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            if(tab === 'purchases') {
                document.getElementById('purchasesSection').style.display = 'block';
                document.getElementById('salesSection').style.display = 'none';
                event.target.classList.add('active');
            } else {
                document.getElementById('purchasesSection').style.display = 'none';
                document.getElementById('salesSection').style.display = 'block';
                event.target.classList.add('active');
            }
        }
        
        function searchOrders() {
            const term = document.getElementById('searchInput').value.toLowerCase();
            document.querySelectorAll('#purchasesBody tr, #salesBody tr').forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        }
        
        function trackOrder(orderId) {
            alert(`Tracking order #${orderId}. Your order is being processed. Delivery expected in 3-5 days.`);
        }
        
        function updateOrderStatus(orderId, status) {
            if(confirm(`Update order #${orderId} to ${status}?`)) {
                alert(`Order #${orderId} updated to ${status}!`);
                location.reload();
            }
        }
    </script>
</body>
</html>