<?php
require_once 'db_connection.php';

// First, check if farmer exists
$email = 'jean@example.com';
$check_query = "SELECT * FROM farmers WHERE email = '$email'";
$result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($result) > 0) {
    // Farmer exists, update password
    $new_password = 'password123';
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    $update_query = "UPDATE farmers SET password = '$hashed_password' WHERE email = '$email'";
    
    if (mysqli_query($conn, $update_query)) {
        echo "✅ Password fixed successfully!<br>";
        echo "Email: jean@example.com<br>";
        echo "Password: password123<br>";
        echo "<br><a href='login.php' style='background: #2e7d32; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page →</a>";
    } else {
        echo "❌ Error updating: " . mysqli_error($conn);
    }
} else {
    // Farmer doesn't exist, create new one
    $name = 'Jean Paul';
    $email = 'jean@example.com';
    $phone = '0788888888';
    $password = 'password123';
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $district = 'Rusizi';
    
    $insert_query = "INSERT INTO farmers (name, email, phone, password, district) 
                     VALUES ('$name', '$email', '$phone', '$hashed_password', '$district')";
    
    if (mysqli_query($conn, $insert_query)) {
        echo "✅ New farmer created successfully!<br>";
        echo "Email: jean@example.com<br>";
        echo "Password: password123<br>";
        echo "<br><a href='login.php' style='background: #2e7d32; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page →</a>";
    } else {
        echo "❌ Error creating: " . mysqli_error($conn);
    }
}
?>