<?php
session_start();
require_once 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    
    $query = "SELECT * FROM farmers WHERE email = '$email'";
    $result = mysqli_query($conn, $query);
    
    if ($row = mysqli_fetch_assoc($result)) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['farmer_id'] = $row['id'];
            $_SESSION['farmer_name'] = $row['name'];
            header("Location: marketplace.php");
            exit();
        }
    }
    
    $error = "Invalid email or password";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - AgriConnect Rwanda</title>
    <link rel="stylesheet" href="style.css">
</head>
<body style="display: flex; justify-content: center; align-items: center; height: 100vh;">
    <div style="background: white; padding: 40px; border-radius: 12px; width: 350px;">
        <h2 style="color: #2e7d32; text-align: center;">AgriConnect Rwanda</h2>
        <h3 style="text-align: center;">Farmer Login</h3>
        
        <?php if(isset($error)): ?>
            <div style="background: #ffebee; color: #c62828; padding: 10px; border-radius: 6px; margin: 10px 0;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="email" name="email" placeholder="Email" required style="width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 6px;">
            <input type="password" name="password" placeholder="Password" required style="width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 6px;">
            <button type="submit" style="width: 100%; background: #2e7d32; color: white; border: none; padding: 12px; border-radius: 6px; cursor: pointer;">Login</button>
        </form>
    </div>
</body>
</html>