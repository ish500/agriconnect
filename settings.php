<?php
session_start();
if (!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "agri_marketplace");
$farmer_id = $_SESSION['farmer_id'];

$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        $user = $conn->query("SELECT password FROM farmers WHERE id=$farmer_id")->fetch_assoc();
        if (password_verify($current, $user['password'])) {
            if ($new == $confirm && strlen($new) >= 6) {
                $new_hash = password_hash($new, PASSWORD_DEFAULT);
                $conn->query("UPDATE farmers SET password='$new_hash' WHERE id=$farmer_id");
                $message = "Password changed successfully!";
            } else {
                $message = "Passwords don't match or too short!";
            }
        } else {
            $message = "Current password is incorrect!";
        }
    }
    
    if (isset($_POST['update_notifications'])) {
        $email_notify = isset($_POST['email_notify']) ? 1 : 0;
        $sms_notify = isset($_POST['sms_notify']) ? 1 : 0;
        $conn->query("UPDATE farmers SET email_notifications=$email_notify, sms_notifications=$sms_notify WHERE id=$farmer_id");
        $message = "Notification settings updated!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Settings - AgriConnect Rwanda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fb; }
        .navbar { background: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e9ecef; }
        .logo h2 { color: #2d6a2e; }
        .nav-links a { text-decoration: none; color: #4a5a48; margin: 0 1rem; }
        .container { max-width: 800px; margin: 0 auto; padding: 2rem; }
        .settings-card { background: white; border-radius: 24px; padding: 2rem; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .setting-item { display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid #e9ecef; }
        .btn-save { background: #2d6a2e; color: white; border: none; padding: 0.8rem 1.5rem; border-radius: 12px; cursor: pointer; }
        .alert { background: #d1e7dd; color: #0f5132; padding: 1rem; border-radius: 12px; margin-bottom: 1rem; }
        input[type="password"] { width: 100%; padding: 0.8rem; border: 2px solid #e9ecef; border-radius: 12px; margin: 0.5rem 0; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo"><h2>🌾 AgriConnect Rwanda</h2></div>
        <div class="nav-links">
            <a href="marketplace.php">Marketplace</a>
            <a href="profile.php">Profile</a>
            <a href="settings.php" style="color:#2d6a2e;">Settings</a>
        </div>
    </nav>

    <div class="container">
        <?php if($message): ?>
        <div class="alert"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <div class="settings-card">
            <h2><i class="fas fa-lock"></i> Change Password</h2>
            <form method="POST">
                <input type="password" name="current_password" placeholder="Current Password" required>
                <input type="password" name="new_password" placeholder="New Password (min 6 characters)" required>
                <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
                <button type="submit" name="change_password" class="btn-save">Update Password</button>
            </form>
        </div>
        
        <div class="settings-card">
            <h2><i class="fas fa-bell"></i> Notification Settings</h2>
            <form method="POST">
                <div class="setting-item">
                    <span><i class="fas fa-envelope"></i> Email Notifications</span>
                    <label><input type="checkbox" name="email_notify" checked> Enable</label>
                </div>
                <div class="setting-item">
                    <span><i class="fas fa-sms"></i> SMS Notifications</span>
                    <label><input type="checkbox" name="sms_notify"> Enable</label>
                </div>
                <button type="submit" name="update_notifications" class="btn-save" style="margin-top:1rem;">Save Preferences</button>
            </form>
        </div>
        
        <div class="settings-card">
            <h2><i class="fas fa-language"></i> Language Preference</h2>
            <div class="setting-item">
                <span>Display Language</span>
                <select style="padding:0.5rem; border-radius:8px;">
                    <option>English</option>
                    <option>Kinyarwanda</option>
                    <option>French</option>
                </select>
            </div>
        </div>
        
        <div class="settings-card">
            <h2><i class="fas fa-trash-alt"></i> Account Management</h2>
            <div class="setting-item">
                <span>Delete my account</span>
                <button class="btn-save" style="background:#dc3545;" onclick="confirmDelete()">Request Deletion</button>
            </div>
        </div>
    </div>
    
    <script>
        function confirmDelete() {
            if(confirm('⚠️ WARNING: This will permanently delete your account and all data. Are you sure?')) {
                alert('Request submitted. You will be contacted within 48 hours.');
            }
        }
    </script>
</body>
</html>