<?php
require 'config.php';


if (isset($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit();
}


$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    if (!empty($username) && !empty($password)) {
       
        $sql = "SELECT * FROM admins WHERE username = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) { 
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_role'] = $admin['role'];
                header("Location: admin_dashboard.php");
                exit();
            } else {
                $error = "Invalid username or password!";
            }
        } else {
            $error = "Invalid username or password!";
        }
    } else {
        $error = "Please enter both username and password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LearnIT - Admin Login</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary: #6c63ff;
      --secondary: #4d44db;
      --accent: #ff6584;
      --dark: #2c3e50;
      --light: #f8f9fa;
    }
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    body {
      background-color: #f5f7fb;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
    }
    .login-container {
      display: flex;
      width: 900px;
      height: 500px;
      background: white;
      border-radius: 15px;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    }
    .login-left {
      flex: 1;
      background: linear-gradient(135deg, var(--primary), var(--secondary));
      color: white;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      padding: 40px;
    }
    .login-left h2 {
      font-size: 28px;
      margin-bottom: 20px;
    }
    .login-left p {
      text-align: center;
      line-height: 1.6;
    }
    .login-right {
      flex: 1;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      padding: 40px;
    }
    .login-logo {
      margin-bottom: 30px;
      text-align: center;
    }
    .login-logo h1 {
      color: var(--dark);
      font-size: 32px;
    }
    .login-logo span {
      color: var(--primary);
    }
    .login-form {
      width: 100%;
      max-width: 320px;
    }
    .form-group {
      margin-bottom: 20px;
      position: relative;
    }
    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 500;
      color: var(--dark);
    }
    .form-control {
      width: 100%;
      padding: 12px 15px 12px 40px;
      border: 1px solid #d1d5db;
      border-radius: 5px;
      font-size: 16px;
      transition: border-color 0.3s;
    }
    .form-control:focus {
      border-color: var(--primary);
      outline: none;
    }
    .form-icon {
      position: absolute;
      left: 15px;
      top: 38px;
      color: #6b7280;
    }
    .btn-login {
      width: 100%;
      padding: 12px;
      background: var(--primary);
      color: white;
      border: none;
      border-radius: 5px;
      font-size: 16px;
      font-weight: 500;
      cursor: pointer;
      transition: background 0.3s;
    }
    .btn-login:hover {
      background: var(--secondary);
    }
    .login-footer {
      margin-top: 20px;
      text-align: center;
      color: #6b7280;
    }
    .alert {
      padding: 12px;
      border-radius: 5px;
      margin-bottom: 20px;
      text-align: center;
    }
    .alert-error {
      background: #fee2e2;
      color: #b91c1c;
      border: 1px solid #fecaca;
    }
    @media (max-width: 768px) {
      .login-container {
        flex-direction: column;
        width: 100%;
        height: auto;
        margin: 20px;
      }
      .login-left {
        padding: 30px 20px;
      }
    }
  </style>
</head>
<body>
  <div class="login-container">
    <div class="login-left">
      <h2><i class="fas fa-graduation-cap"></i> LearnIT Admin</h2>
      <p>Welcome to the LearnIT Admin Portal. Manage courses, students, enrollments, and track your educational platform's performance.</p>
      <div style="margin-top: 30px;">
        <div style="display: flex; align-items: center; margin-bottom: 15px;">
          <i class="fas fa-book" style="background: rgba(255,255,255,0.2); width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 10px;"></i>
          <span>Manage Courses & Content</span>
        </div>
        <div style="display: flex; align-items: center; margin-bottom: 15px;">
          <i class="fas fa-users" style="background: rgba(255,255,255,0.2); width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 10px;"></i>
          <span>Track Student Progress</span>
        </div>
        <div style="display: flex; align-items: center; margin-bottom: 15px;">
          <i class="fas fa-chart-bar" style="background: rgba(255,255,255,0.2); width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 10px;"></i>
          <span>View Analytics & Reports</span>
        </div>
      </div>
    </div>
    <div class="login-right">
      <div class="login-logo">
        <h1>Learn<span>IT</span></h1>
        <p>Administrator Login</p>
      </div>
      <?php if (!empty($error)): ?>
        <div class="alert alert-error">
          <?php echo $error; ?>
        </div>
      <?php endif; ?>
      <form class="login-form" method="POST" action="">
        <div class="form-group">
          <label for="username">Username</label>
          <i class="fas fa-user form-icon"></i>
          <input type="text" id="username" name="username" class="form-control" placeholder="Enter your username" required>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <i class="fas fa-lock form-icon"></i>
          <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
        </div> 
        <button type="submit" class="btn-login">Sign In</button>
      </form>
      <div class="login-footer">
        <p>© 2023 LearnIT. All rights reserved.</p>
      </div>
    </div>
  </div>
</body>
</html>