<?php

require 'config.php';


if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: profile.php");
    exit();
}

$register_error = '';
$register_success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($user_name) || empty($email) || empty($password) || empty($confirm_password)) {
        $register_error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $register_error = "Please enter a valid email address.";
    } elseif ($password !== $confirm_password) {
        $register_error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $register_error = "Password must be at least 6 characters long.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM register WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $register_error = "Email already exists. Please use a different email.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $insert_stmt = $conn->prepare(
                "INSERT INTO register (user_name, email, password_hash, date_created, is_active) 
                 VALUES (?, ?, ?, NOW(), 1)"
            );
            $insert_stmt->bind_param("sss", $user_name, $email, $password_hash);

            if ($insert_stmt->execute()) {
                
                $new_user_id = $insert_stmt->insert_id;
                $_SESSION['user_id'] = $new_user_id;
                $_SESSION['user_name'] = $user_name;
                $_SESSION['logged_in'] = true;
                $_SESSION['is_admin'] = false;
                
                header("Location: profile.php");
                exit();
            } else {
                $register_error = "Registration failed. Please try again.";
            }

            $insert_stmt->close();
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register - Learn IT</title>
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

    .register-box {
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

    .register-box h2 {
      margin-bottom: 25px;
      font-size: 24px;
      font-weight: bold;
      color: #222;
    }

    .register-box input {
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

    .register-box input::placeholder {
      color: #555;
    }

    .register-box button {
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

    .register-box .extra {
      margin-top: 15px;
      font-size: 13px;
      color: #222;
    }

    .register-box .extra a {
      color: #ff4da6;
      font-weight: 600;
      text-decoration: none;
      transition: color 0.3s ease;
    }

    .register-box .extra a:hover {
      color: #7b2cbf;
    }

    .message {
      padding: 10px;
      border-radius: 8px;
      font-size: 13px;
      margin-bottom: 15px;
    }
    .error { background: rgba(200,0,0,0.15); color: #a30000; }
    .success { background: rgba(0,200,0,0.15); color: #006600; }
  </style>
</head>
<body>
  <div class="register-box">
    <h2>Create Account</h2>

    <?php if (!empty($register_error)): ?>
      <div class="message error"><?= $register_error; ?></div>
    <?php endif; ?>

    <form method="POST" action="register.php" id="registerForm">
      <input type="text" name="full_name" placeholder="Full Name" 
             value="<?= isset($user_name) ? htmlspecialchars($user_name) : ''; ?>" required>
      <input type="email" name="email" placeholder="Email" 
             value="<?= isset($email) ? htmlspecialchars($email) : ''; ?>" required>
      <input type="password" name="password" placeholder="Password" required>
      <input type="password" name="confirm_password" placeholder="Confirm Password" required>
      <button type="submit">Register</button>
      <div class="extra">
        <p>Already have an account? <a href="login.php">Login here</a></p>
      </div>
    </form>
  </div>
</body>
</html>