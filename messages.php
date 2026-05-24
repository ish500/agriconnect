<?php
session_start();
if (!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "agri_marketplace");
$farmer_id = $_SESSION['farmer_id'];

// Create messages table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS farmer_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message TEXT,
    is_read BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Get all conversations
$conversations = $conn->query("
    SELECT DISTINCT 
        CASE 
            WHEN sender_id = $farmer_id THEN receiver_id 
            ELSE sender_id 
        END as other_id,
        u.name as other_name,
        u.district as other_district,
        (SELECT message FROM farmer_messages WHERE (sender_id = $farmer_id AND receiver_id = other_id) OR (sender_id = other_id AND receiver_id = $farmer_id) ORDER BY created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM farmer_messages WHERE (sender_id = $farmer_id AND receiver_id = other_id) OR (sender_id = other_id AND receiver_id = $farmer_id) ORDER BY created_at DESC LIMIT 1) as last_time,
        (SELECT COUNT(*) FROM farmer_messages WHERE receiver_id = $farmer_id AND sender_id = other_id AND is_read = 0) as unread
    FROM farmer_messages 
    JOIN farmers u ON u.id = CASE WHEN sender_id = $farmer_id THEN receiver_id ELSE sender_id END
    WHERE sender_id = $farmer_id OR receiver_id = $farmer_id
    ORDER BY last_time DESC
");

// Handle sending message
$send_success = '';
$send_error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['message']) && isset($_POST['receiver_id'])) {
    $receiver_id = intval($_POST['receiver_id']);
    $message = mysqli_real_escape_string($conn, trim($_POST['message']));
    
    if (!empty($message)) {
        $insert = $conn->prepare("INSERT INTO farmer_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $insert->bind_param("iis", $farmer_id, $receiver_id, $message);
        if ($insert->execute()) {
            $send_success = "Message sent!";
        } else {
            $send_error = "Failed to send message.";
        }
    }
}

// Get entrepreneurs list for new conversation
$entrepreneurs = $conn->query("SELECT id, name, district, phone FROM farmers WHERE role = 'entrepreneur' OR id IN (SELECT DISTINCT farmer_id FROM products) LIMIT 20");

$selected_chat = isset($_GET['chat']) ? intval($_GET['chat']) : 0;
$messages = [];
if ($selected_chat) {
    $messages_result = $conn->query("
        SELECT m.*, u.name as sender_name 
        FROM farmer_messages m
        JOIN farmers u ON u.id = m.sender_id
        WHERE (sender_id = $farmer_id AND receiver_id = $selected_chat) OR (sender_id = $selected_chat AND receiver_id = $farmer_id)
        ORDER BY created_at ASC
    ");
    while ($row = $messages_result->fetch_assoc()) {
        $messages[] = $row;
    }
    // Mark messages as read
    $conn->query("UPDATE farmer_messages SET is_read = 1 WHERE sender_id = $selected_chat AND receiver_id = $farmer_id");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Messages - AgriConnect Rwanda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fb; }
        .top-navbar { background: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e9ecef; }
        .logo h2 { color: #2d6a2e; }
        .nav-links a { text-decoration: none; color: #4a5a48; margin: 0 1rem; }
        .main-layout { display: flex; height: calc(100vh - 70px); }
        .sidebar { width: 280px; background: white; border-right: 1px solid #e9ecef; overflow-y: auto; }
        .sidebar-header { padding: 1rem; border-bottom: 1px solid #e9ecef; font-weight: 600; }
        .conversation-item { display: flex; align-items: center; gap: 0.8rem; padding: 1rem; border-bottom: 1px solid #e9ecef; cursor: pointer; transition: background 0.2s; }
        .conversation-item:hover { background: #f8f9fa; }
        .conversation-item.active { background: #e8f5e9; border-left: 3px solid #2d6a2e; }
        .conversation-avatar { width: 45px; height: 45px; background: #2d6a2e; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; }
        .conversation-info { flex: 1; }
        .conversation-name { font-weight: 600; }
        .conversation-last { font-size: 0.75rem; color: #6c757d; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 150px; }
        .conversation-time { font-size: 0.7rem; color: #adb5bd; }
        .unread-badge { background: #2d6a2e; color: white; border-radius: 50%; padding: 2px 6px; font-size: 0.7rem; }
        .chat-area { flex: 1; display: flex; flex-direction: column; background: #f8f9fa; }
        .chat-header { background: white; padding: 1rem; border-bottom: 1px solid #e9ecef; display: flex; align-items: center; gap: 1rem; }
        .chat-header-avatar { width: 40px; height: 40px; background: #2d6a2e; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; }
        .messages-container { flex: 1; overflow-y: auto; padding: 1rem; display: flex; flex-direction: column; gap: 0.8rem; }
        .message { max-width: 70%; padding: 0.7rem 1rem; border-radius: 18px; }
        .message-sent { align-self: flex-end; background: #2d6a2e; color: white; border-bottom-right-radius: 4px; }
        .message-received { align-self: flex-start; background: white; color: #1a2a1f; border-bottom-left-radius: 4px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .message-time { font-size: 0.65rem; margin-top: 0.2rem; opacity: 0.7; }
        .chat-input { background: white; padding: 1rem; border-top: 1px solid #e9ecef; display: flex; gap: 0.5rem; }
        .chat-input input { flex: 1; padding: 0.7rem; border: 1px solid #e9ecef; border-radius: 30px; outline: none; }
        .chat-input button { background: #2d6a2e; color: white; border: none; padding: 0.7rem 1.5rem; border-radius: 30px; cursor: pointer; }
        .entrepreneurs-list { width: 280px; background: white; border-left: 1px solid #e9ecef; overflow-y: auto; }
        .entrepreneur-card { display: flex; align-items: center; gap: 0.8rem; padding: 1rem; border-bottom: 1px solid #e9ecef; cursor: pointer; transition: background 0.2s; }
        .entrepreneur-card:hover { background: #f8f9fa; }
        .entrepreneur-avatar { width: 40px; height: 40px; background: #ffc107; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
        .call-btn { background: #28a745; color: white; border: none; padding: 0.3rem 0.8rem; border-radius: 20px; cursor: pointer; font-size: 0.7rem; }
        @media (max-width: 768px) { .entrepreneurs-list { display: none; } .sidebar { position: absolute; left: -280px; z-index: 100; transition: left 0.3s; } .sidebar.show { left: 0; } }
    </style>
</head>
<body>
    <nav class="top-navbar">
        <div class="logo"><h2>🌾 AgriConnect Rwanda</h2></div>
        <div class="nav-links">
            <a href="marketplace.php">Marketplace</a>
            <a href="messages.php" style="color:#2d6a2e;">Messages</a>
            <a href="entrepreneurs.php">Entrepreneurs</a>
            <a href="profile.php">Profile</a>
        </div>
    </nav>

    <div class="main-layout">
        <!-- Conversations Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header"><i class="fas fa-comments"></i> Conversations</div>
            <?php while ($conv = $conversations->fetch_assoc()): ?>
            <div class="conversation-item <?php echo ($selected_chat == $conv['other_id']) ? 'active' : ''; ?>" onclick="location.href='messages.php?chat=<?php echo $conv['other_id']; ?>'">
                <div class="conversation-avatar"><i class="fas fa-user"></i></div>
                <div class="conversation-info">
                    <div class="conversation-name"><?php echo $conv['other_name']; ?></div>
                    <div class="conversation-last"><?php echo substr($conv['last_message'], 0, 30); ?></div>
                </div>
                <div>
                    <?php if($conv['unread'] > 0): ?><span class="unread-badge"><?php echo $conv['unread']; ?></span><?php endif; ?>
                    <div class="conversation-time"><?php echo date('H:i', strtotime($conv['last_time'])); ?></div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <!-- Chat Area -->
        <div class="chat-area">
            <?php if ($selected_chat): 
                $chat_user = $conn->query("SELECT name, district, phone FROM farmers WHERE id = $selected_chat")->fetch_assoc();
            ?>
            <div class="chat-header">
                <div class="chat-header-avatar"><i class="fas fa-user"></i></div>
                <div>
                    <h3><?php echo $chat_user['name']; ?></h3>
                    <p style="font-size: 0.8rem; color: #6c757d;"><i class="fas fa-map-marker-alt"></i> <?php echo $chat_user['district']; ?></p>
                </div>
                <button class="call-btn" onclick="makeCall('<?php echo $chat_user['phone']; ?>')"><i class="fas fa-phone"></i> Call</button>
            </div>
            <div class="messages-container" id="messagesContainer">
                <?php foreach ($messages as $msg): ?>
                <div class="message <?php echo ($msg['sender_id'] == $farmer_id) ? 'message-sent' : 'message-received'; ?>">
                    <?php echo htmlspecialchars($msg['message']); ?>
                    <div class="message-time"><?php echo date('H:i', strtotime($msg['created_at'])); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <form method="POST" class="chat-input">
                <input type="hidden" name="receiver_id" value="<?php echo $selected_chat; ?>">
                <input type="text" name="message" placeholder="Type your message..." required autocomplete="off">
                <button type="submit"><i class="fas fa-paper-plane"></i> Send</button>
            </form>
            <?php else: ?>
            <div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #6c757d;">
                <div style="text-align: center;"><i class="fas fa-comments fa-4x"></i><h3>Select a conversation to start messaging</h3></div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Entrepreneurs List -->
        <div class="entrepreneurs-list">
            <div class="sidebar-header"><i class="fas fa-handshake"></i> Entrepreneurs Near You</div>
            <?php while ($ent = $entrepreneurs->fetch_assoc()): ?>
            <div class="entrepreneur-card" onclick="location.href='messages.php?chat=<?php echo $ent['id']; ?>'">
                <div class="entrepreneur-avatar"><i class="fas fa-building"></i></div>
                <div>
                    <div><strong><?php echo $ent['name']; ?></strong></div>
                    <div style="font-size: 0.7rem; color: #6c757d;"><i class="fas fa-map-marker-alt"></i> <?php echo $ent['district']; ?></div>
                </div>
                <button class="call-btn" onclick="event.stopPropagation(); makeCall('<?php echo $ent['phone']; ?>')"><i class="fas fa-phone"></i></button>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <script>
        function makeCall(phone) {
            window.location.href = `tel:${phone}`;
        }
        // Auto-scroll to bottom of messages
        const container = document.getElementById('messagesContainer');
        if (container) container.scrollTop = container.scrollHeight;
        
        // Mobile menu toggle
        document.querySelector('.logo')?.addEventListener('click', () => {
            document.getElementById('sidebar')?.classList.toggle('show');
        });
    </script>
</body>
</html>