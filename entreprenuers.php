<?php
session_start();
if (!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "agri_marketplace");
$farmer_id = $_SESSION['farmer_id'];

// Create entrepreneurs table
$conn->query("CREATE TABLE IF NOT EXISTS entrepreneurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    company VARCHAR(100),
    district VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100),
    wants_to_buy TEXT,
    budget_range VARCHAR(50),
    rating DECIMAL(2,1) DEFAULT 4.0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Insert sample entrepreneurs
$check = $conn->query("SELECT COUNT(*) as count FROM entrepreneurs");
if ($check->fetch_assoc()['count'] == 0) {
    $entrepreneurs_data = [
        ['Jean Paul Ndayisaba', 'Nyagatare Agro Ltd', 'Nyagatare', '0788123456', 'jean@nyagatareagro.rw', 'Beans, Maize, Potatoes', '1M - 5M RWF', 4.8],
        ['Marie Claire Uwase', 'Rwanda Farm Hub', 'Gasabo', '0788234567', 'marie@rwandafarm.rw', 'Avocados, Coffee, Tea', '5M - 20M RWF', 4.9],
        ['John Bosco Habimana', 'AgriExport Ltd', 'Rusizi', '0788345678', 'john@agriexport.rw', 'Bananas, Pineapples, Cassava', '2M - 10M RWF', 4.7],
        ['Alice Mukamana', 'Kigali Fresh Market', 'Kicukiro', '0788456789', 'alice@kigalifresh.rw', 'Tomatoes, Onions, Cabbage', '500K - 2M RWF', 4.6],
        ['Peter Ntawukuriryayo', 'Eastern Cooperative', 'Rwamagana', '0788567890', 'peter@easterncoop.rw', 'Maize, Rice, Soybeans', '10M - 50M RWF', 4.9],
        ['Grace Uwitonze', 'Green Harvest Ltd', 'Muhanga', '0788678901', 'grace@greenharvest.rw', 'Vegetables, Fruits', '1M - 3M RWF', 4.5]
    ];
    
    $insert = $conn->prepare("INSERT INTO entrepreneurs (name, company, district, phone, email, wants_to_buy, budget_range, rating) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($entrepreneurs_data as $e) {
        $insert->bind_param("sssssssd", $e[0], $e[1], $e[2], $e[3], $e[4], $e[5], $e[6], $e[7]);
        $insert->execute();
    }
}

// Get filter parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$district_filter = isset($_GET['district']) ? $_GET['district'] : '';

$query = "SELECT * FROM entrepreneurs WHERE 1=1";
if ($search) $query .= " AND (name LIKE '%$search%' OR company LIKE '%$search%' OR wants_to_buy LIKE '%$search%')";
if ($district_filter) $query .= " AND district = '$district_filter'";
$query .= " ORDER BY rating DESC";
$entrepreneurs = $conn->query($query);

$districts = $conn->query("SELECT DISTINCT district FROM entrepreneurs UNION SELECT DISTINCT district FROM farmers");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Entrepreneurs - AgriConnect Rwanda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fb; }
        .top-navbar { background: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e9ecef; flex-wrap: wrap; gap: 1rem; }
        .logo h2 { color: #2d6a2e; }
        .nav-links a { text-decoration: none; color: #4a5a48; margin: 0 1rem; }
        .nav-links a.active { color: #2d6a2e; font-weight: 600; }
        .container { max-width: 1400px; margin: 0 auto; padding: 2rem; }
        .page-header { text-align: center; margin-bottom: 2rem; }
        .page-header h1 { color: #2d6a2e; font-size: 2rem; }
        .filter-bar { background: white; padding: 1rem; border-radius: 16px; display: flex; gap: 1rem; margin-bottom: 2rem; flex-wrap: wrap; justify-content: center; }
        .filter-bar input, .filter-bar select { padding: 0.7rem 1rem; border: 1px solid #e9ecef; border-radius: 30px; min-width: 200px; }
        .filter-bar button { background: #2d6a2e; color: white; border: none; padding: 0.7rem 1.5rem; border-radius: 30px; cursor: pointer; }
        .entrepreneur-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 1.5rem; }
        .entrepreneur-card { background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: transform 0.2s; }
        .entrepreneur-card:hover { transform: translateY(-4px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .card-header { background: linear-gradient(135deg, #2d6a2e, #66bb6a); color: white; padding: 1rem; position: relative; }
        .rating { position: absolute; top: 1rem; right: 1rem; background: #ffc107; color: #1a2a1f; padding: 0.2rem 0.5rem; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .card-body { padding: 1.2rem; }
        .company-name { font-size: 1.1rem; font-weight: 600; color: #2d6a2e; margin-bottom: 0.5rem; }
        .wish-list { background: #fff3cd; padding: 0.8rem; border-radius: 12px; margin: 1rem 0; }
        .wish-list h4 { margin-bottom: 0.3rem; font-size: 0.8rem; color: #856404; }
        .wish-items { display: flex; flex-wrap: wrap; gap: 0.3rem; }
        .wish-tag { background: #ffeeba; padding: 0.2rem 0.5rem; border-radius: 20px; font-size: 0.7rem; }
        .budget { font-size: 0.8rem; color: #28a745; font-weight: 600; margin: 0.5rem 0; }
        .location { font-size: 0.8rem; color: #6c757d; margin-bottom: 1rem; }
        .action-buttons { display: flex; gap: 0.5rem; margin-top: 1rem; }
        .btn-message { flex: 1; background: #2d6a2e; color: white; border: none; padding: 0.6rem; border-radius: 30px; cursor: pointer; font-weight: 600; }
        .btn-call { flex: 1; background: #28a745; color: white; border: none; padding: 0.6rem; border-radius: 30px; cursor: pointer; }
        .btn-sell { background: #ffc107; color: #1a2a1f; border: none; padding: 0.6rem; border-radius: 30px; cursor: pointer; font-weight: 600; width: 100%; margin-top: 0.5rem; }
        @media (max-width: 768px) { .container { padding: 1rem; } .filter-bar input, .filter-bar select { min-width: 100%; } }
    </style>
</head>
<body>
    <nav class="top-navbar">
        <div class="logo"><h2>🌾 AgriConnect Rwanda</h2></div>
        <div class="nav-links">
            <a href="marketplace.php">Marketplace</a>
            <a href="messages.php">Messages</a>
            <a href="entrepreneurs.php" class="active">Entrepreneurs</a>
            <a href="profile.php">Profile</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-handshake"></i> Meet Entrepreneurs & Buyers</h1>
            <p>Connect with businesses that want to buy your harvest at fair prices</p>
        </div>

        <form method="GET" class="filter-bar">
            <input type="text" name="search" placeholder="Search by name, company or crop..." value="<?php echo htmlspecialchars($search); ?>">
            <select name="district">
                <option value="">All Districts</option>
                <?php while($d = $districts->fetch_assoc()): ?>
                <option value="<?php echo $d['district']; ?>" <?php echo ($district_filter == $d['district']) ? 'selected' : ''; ?>><?php echo $d['district']; ?></option>
                <?php endwhile; ?>
            </select>
            <button type="submit"><i class="fas fa-search"></i> Find Buyers</button>
            <?php if($search || $district_filter): ?>
            <a href="entrepreneurs.php" style="background:#6c757d; color:white; padding:0.7rem 1.5rem; border-radius:30px; text-decoration:none;">Clear</a>
            <?php endif; ?>
        </form>

        <div class="entrepreneur-grid">
            <?php while ($ent = $entrepreneurs->fetch_assoc()): ?>
            <div class="entrepreneur-card">
                <div class="card-header">
                    <h3><?php echo $ent['name']; ?></h3>
                    <div class="rating"><i class="fas fa-star"></i> <?php echo $ent['rating']; ?></div>
                </div>
                <div class="card-body">
                    <div class="company-name"><i class="fas fa-building"></i> <?php echo $ent['company']; ?></div>
                    <div class="location"><i class="fas fa-map-marker-alt"></i> <?php echo $ent['district']; ?></div>
                    
                    <div class="wish-list">
                        <h4><i class="fas fa-shopping-cart"></i> Looking to buy:</h4>
                        <div class="wish-items">
                            <?php 
                            $wants = explode(',', $ent['wants_to_buy']);
                            foreach ($wants as $item): ?>
                            <span class="wish-tag"><?php echo trim($item); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="budget"><i class="fas fa-money-bill-wave"></i> Budget: <?php echo $ent['budget_range']; ?></div>
                    
                    <div class="action-buttons">
                        <button class="btn-message" onclick="location.href='messages.php?chat=<?php echo $ent['id']; ?>'"><i class="fas fa-envelope"></i> Message</button>
                        <button class="btn-call" onclick="makeCall('<?php echo $ent['phone']; ?>')"><i class="fas fa-phone"></i> Call</button>
                    </div>
                    
                    <button class="btn-sell" onclick="showSellProposal(<?php echo $ent['id']; ?>, '<?php echo $ent['name']; ?>', '<?php echo $ent['wants_to_buy']; ?>')">
                        <i class="fas fa-hand-holding-usd"></i> Send Sell Offer
                    </button>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <script>
        function makeCall(phone) {
            window.location.href = `tel:${phone}`;
        }
        
        function showSellProposal(entrepreneurId, name, wantsToBuy) {
            let product = prompt(`What product do you want to sell to ${name}?\nThey are looking for: ${wantsToBuy}`);
            if (product) {
                let quantity = prompt("Quantity (kg):");
                let price = prompt("Price per kg (RWF):");
                if (quantity && price) {
                    alert(`Thank you! Your offer of ${quantity}kg of ${product} at RWF ${price}/kg has been sent to ${name}. They will contact you soon.`);
                    // Here you can save to database
                }
            }
        }
    </script>
</body>
</html>