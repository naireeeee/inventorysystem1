<?php
session_start();
require_once 'db_connect.php';

// Hardcoded Users (Plain Text para sa mabilis na testing)
$static_users = [
    'superadmin' => [
        'password' => 'super123', 
        'role' => 'Super Admin'
    ],
    'admin' => [
        'password' => 'admin123', 
        'role' => 'Admin'
    ],
    'staff'=> [
        'password' => 'staff123', 
        'role' => 'Regular'
    ]
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = htmlspecialchars(trim($_POST['username']));
    $password = $_POST['password'];

    // 1. Check sa Static Array
    if (array_key_exists($username, $static_users) && $password === $static_users[$username]['password']) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = 'STATIC_' . $username;
        $_SESSION['role'] = $static_users[$username]['role'];
        $_SESSION['username'] = $username;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        
        header("Location: dashboard.php");
        exit();
    } 
    
    // 2. Check sa Database (Plain Text comparison)
    else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'Active'");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            // Direct comparison lang, walang password_verify()
            if ($user && $password === $user['password']) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid username or password!";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Inventory System - Login</title>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h2>Inventory System</h2>
            <p>Developer Mode: Plain Text Auth</p>
        </div>

        <?php if(isset($error)): ?>
            <div class="error-msg"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="input-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Username" required autofocus>
            </div>
            
            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Password" required>
            </div>

            <button type="submit" class="login-btn">Sign In</button>
        </form>

        <div style="margin-top: 15px; font-size: 0.7rem; color: #999; text-align: center;">
            Testing Accounts:<br>
            superadmin / super123<br>
            admin01 / admin123<br>
            staff01 / staff123
        </div>
    </div>
</body>
</html>