<?php

require 'config.php'; 

// Check if user is already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: profile.php");
    exit();
}

$login_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (!empty($email) && !empty($password)) {
        $stmt = $conn->prepare("SELECT id, user_name, password_hash FROM register WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['user_name'];
                $_SESSION['logged_in'] = true;
                $_SESSION['is_admin'] = false; // Regular users are not admins
                
                $update_stmt = $conn->prepare("UPDATE register SET last_login = NOW() WHERE id = ?");
                $update_stmt->bind_param("i", $user['id']);
                $update_stmt->execute();
                $update_stmt->close();
                
                header("Location: profile.php");
                exit();
            } else {
                $login_error = "Invalid email or password.";
            }
        } else {
            $login_error = "Invalid email or password.";
        }
        
        $stmt->close();
    } else {
        $login_error = "Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Learn IT</title>
  <style>
    body {
      margin: 0;
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      font-family: 'Segoe UI', sans-serif;
      background: url('https://assets-cdn.calibr.ai/blogs/blogs_mky24fzp7m5pgvs.jpeg') no-repeat center center/cover;
    }

    .login-box {
      width: 350px;
      padding: 40px;
      border-radius: 20px;
      background: rgba(255, 255, 255, 0.25);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
      text-align: center;
      color: #222;
    }

    .login-box h2 {
      margin-bottom: 25px;
      font-size: 24px;
      font-weight: bold;
      color: #222;
    }

    .login-box input {
      width: 100%;
      padding: 12px;
      margin: 12px 0;
      border: none;
      border-radius: 10px;
      background: rgba(255, 255, 255, 0.8);
      color: #000;
      font-size: 14px;
      outline: none;
    }

    .login-box input::placeholder {
      color: #555;
    }

    .login-box button {
      width: 100%;
      padding: 12px;
      margin-top: 10px;
      border: none;
      border-radius: 10px;
      background: linear-gradient(135deg, #a18cd1, #fbc2eb);
      color: #fff;
      font-size: 16px;
      font-weight: bold;
      cursor: pointer;
      transition: transform 0.2s ease;
    }

    .login-box .extra {
      margin-top: 15px;
      font-size: 13px;
      color: #222;
    }

    .login-box .extra a {
      color: #ff4da6;
      font-weight: 600;
      text-decoration: none;
      transition: color 0.3s ease;
    }

    .login-box .extra a:hover {
      color: #7b2cbf;
    }

    .error {
      color: #a30000;
      background: rgba(200,0,0,0.15);
      padding: 10px;
      border-radius: 8px;
      font-size: 13px;
      margin-bottom: 15px;
    }
  </style>
</head>
<body>
  <div class="login-box">
    <h2>Welcome Back</h2>
    
    <?php if (!empty($login_error)): ?>
      <div class="error"><?php echo $login_error; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="login.php">
      <input type="email" name="email" placeholder="Email" required>
      <input type="password" name="password" placeholder="Password" required>
      <button type="submit">Login</button>
      <div class="extra">
        <p>Don't have an account? <a href="register.php">Register now</a></p>
      </div>
    </form>
  </div>
</body>
</html>