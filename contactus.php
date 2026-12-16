<?php
// Include database connection
require_once('config.php');


// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn && isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';

// Redirect to login if not logged in and trying to submit form
if ($_SERVER["REQUEST_METHOD"] === "POST" && !$isLoggedIn) {
    header("Location: login.php");
    exit();
}

// Handle form submission
$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && $isLoggedIn) {
    $name = htmlspecialchars(trim($_POST['name']));
    $email = htmlspecialchars(trim($_POST['email']));
    $message = htmlspecialchars(trim($_POST['message']));

    // Validate inputs
    if (empty($name) || empty($email) || empty($message)) {
        $error = "❌ Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "❌ Please enter a valid email address.";
    } else {
        // Insert into database - REMOVED user_id since it doesn't exist in your table
        $stmt = $conn->prepare("INSERT INTO contact_submissions (name, email, message) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $email, $message);
        
        if ($stmt->execute()) {
            $success = "✅ Your message has been sent successfully! We'll get back to you soon.";
        } else {
            $error = "❌ Sorry, there was an error sending your message. Please try again later.";
        }
        
        $stmt->close();
    }
}

// Fetch recent submissions to display
$recent_submissions = [];
$result = $conn->query("SELECT name, email, message, submission_date FROM contact_submissions ORDER BY submission_date DESC LIMIT 5");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $recent_submissions[] = $row;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Contact Us - Learn It</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "Segoe UI", sans-serif;
    }

    body {
      background: rgba(230, 230, 250, 0.9);
      min-height: 100vh;
      padding: 40px 20px;
    }

    /* Header Styles */
    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 15px 10%;
      background-color: white;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1000;
    }

    .logo {
      font-size: 1.8rem;
      font-weight: bold;
      color: #3b0a80;
    }

    .nav-icons {
      display: flex;
      gap: 20px;
      align-items: center;
    }

    .user-info {
      margin-right: 10px;
      color: #3b0a80;
      font-weight: 500;
    }

    .nav-icons a {
      color: #3b0a80;
      font-size: 1.4rem;
      text-decoration: none;
      transition: all 0.3s ease;
      padding: 8px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      width: 40px;
      height: 40px;
    }

    .nav-icons a:hover {
      background-color: #f0f0f0;
      transform: scale(1.1);
    }

    /* Login Prompt */
    .login-prompt {
      text-align: center;
      padding: 30px;
      background: white;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      margin: 100px auto;
      max-width: 500px;
    }

    .login-prompt h2 {
      color: #3b0a80;
      margin-bottom: 20px;
    }

    .login-prompt p {
      margin-bottom: 25px;
      color: #555;
    }

    .login-btn {
      background: #9c56f7;
      color: white;
      padding: 12px 25px;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      cursor: pointer;
      transition: 0.3s;
      text-decoration: none;
      display: inline-block;
    }

    .login-btn:hover {
      actual: #5c6bc0;
    }

    /* Main Content */
    .main-content {
      margin-top: 80px;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .container {
      display: flex;
      max-width: 1200px;
      width: 100%;
      background: #ffffff;
      border-radius: 15px;
      overflow: hidden;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
    }

    .left-panel {
      flex: 1;
      padding: 40px;
      background: #fff;
    }

    .right-panel {
      flex: 1;
      padding: 40px;
    }

    .notification {
      padding: 15px;
      margin: 20px 0;
      border-radius: 8px;
      text-align: center;
      font-weight: 500;
      animation: fadeIn 0.5s ease;
    }

    .success {
      background-color: #f0fff4;
      color: #2d8c4e;
      border: 1px solid #9ae6b4;
    }

    .error {
      background-color: #fff5f5;
      color: #e53e3e;
      border: 1px solid #fc8181;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-10px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .creator-message {
      font-size: 1.1rem;
      color: #444;
      background-color: rgba(255, 255, 255, 0.7);
      padding: 15px 20px;
      border-left: 4px solid #5c6bc0;
      border-radius: 8px;
      margin-bottom: 25px;
      line-height: 1.6;
    }

    form {
      display: flex;
      flex-direction: column;
      gap: 15px;
      margin-bottom: 30px;
    }

    input,
    textarea {
      padding: 12px 15px;
      border: 1px solid #ccc;
      border-radius: 8px;
      font-size: 14px;
      resize: none;
    }

    input:focus,
    textarea:focus {
      border-color: #9c56f7;
      outline: none;
    }

    button {
      background: #9c56f7;
      color: white;
      padding: 12px;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      cursor: pointer;
      transition: 0.3s;
      width: 150px;
    }

    button:hover {
      background: #5c6bc0;
    }

    .contact-info-row {
      display: flex;
      justify-content: space-between;
      gap: 20px;
      margin-top: 35px;
      flex-wrap: wrap;
    }

    .info-box {
      flex: 1 1 30%;
      background: #f8f8ff;
      padding: 20px;
      text-align: center;
      border-radius: 12px;
      box-shadow: 0 3px 6px rgba(0, 0, 0, 0.08);
    }

    .info-box i {
      font-size: 28px;
      color: #9c56f7;
      margin-bottom: 10px;
    }

    .info-box h4 {
      margin-bottom: 5px;
      font-size: 18px;
      color: #222;
    }

    .info-box p {
      font-size: 14px;
      color: #555;
    }

    .submissions-panel {
      margin-top: 40px;
      background: #f8f8ff;
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 3px 6px rgba(0, 0, 0, 0.08);
    }

    .submissions-panel h3 {
      text-align: center;
      color: #3b0a80;
      margin-bottom: 20px;
      font-size: 22px;
    }

    .submission-item {
      background: white;
      padding: 15px;
      margin-bottom: 15px;
      border-radius: 8px;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    .submission-header {
      display: flex;
      justify-content: space-between;
      margin-bottom: 10px;
      font-weight: 500;
    }

    .submission-name {
      color: #3b0a80;
    }

    .submission-time {
      color: #777;
      font-size: 0.9em;
    }

    .submission-message {
      color: #555;
      line-height: 1.5;
    }

    h2 {
      font-size: 24px;
      color: #3b0a80;
      margin-bottom: 20px;
      text-align: center;
    }

    @media (max-width: 900px) {
      .container {
        flex-direction: column;
      }
      
      .contact-info-row {
        flex-direction: column;
      }
      
      .navbar {
        padding: 15px 5%;
      }
      
      .nav-icons {
        margin-top: 15px;
      }
    }

    @media (max-width: 600px) {
      .navbar {
        flex-direction: column;
        text-align: center;
      }
      
      .logo {
        margin-bottom: 10px;
      }
    }
  </style>
</head>
<body>
  <header>
    <div class="navbar">
      <div class="logo">Learn IT</div>
      <div class="nav-icons">
        <?php if ($isLoggedIn && !empty($userName)): ?>
          <span class="user-info">Hello, <?php echo htmlspecialchars($userName); ?></span>
        <?php endif; ?>
        <a href="homepage.php" title="Home"><i class="fas fa-home"></i></a>
        <a href="settings.php" title="Settings"><i class="fas fa-cog"></i></a>
        <?php if ($isLoggedIn): ?>
          <a href="logout.php" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        <?php else: ?>
          <a href="login.php" title="Login"><i class="fas fa-sign-in-alt"></i></a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <div class="main-content">
    <?php if (!$isLoggedIn): ?>
      <div class="login-prompt">
        <h2>Login Required</h2>
        <p>You need to be logged in to submit feedback or contact us. Please log in to continue.</p>
        <a href="login.php" class="login-btn">Login Now</a>
      </div>
    <?php else: ?>
      <div class="container">
        <div class="left-panel">
          <h2>Contact Learn It</h2>
          
          <p class="creator-message">
            Thank you for visiting Learn It! 🌟<br>
            This platform was created with the goal of making quality education accessible and engaging for everyone.  
            If you have any questions, feedback, or just want to say hello — we'd love to hear from you!  
            <br><br>
            — The Creator
          </p>

          <div class="contact-info-row">
            <div class="info-box">
              <i class="fas fa-map-marker-alt"></i>
              <h4>Address</h4>
              <p>Creator, SYIT<br>SPK Sawantwadi</p>
            </div>
            <div class="info-box">
              <i class="fas fa-phone"></i>
              <h4>Phone</h4>
              <p>+0068 9823 5343<br>+0098 2323 5343</p>
            </div>
            <div class="info-box">
              <i class="fas fa-envelope"></i>
              <h4>Email</h4>
              <p>learnit@gmail.com<br>info.learnit@gmail.com</p>
            </div>
          </div>
        </div>

        <div class="right-panel">
          <?php if (!empty($success)): ?>
            <div class="notification success"><?php echo $success; ?></div>
          <?php endif; ?>
          
          <?php if (!empty($error)): ?>
            <div class="notification error"><?php echo $error; ?></div>
          <?php endif; ?>

          <form method="POST" action="">
            <input type="text" name="name" placeholder="Enter your name" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : htmlspecialchars($userName); ?>">
            <input type="email" name="email" placeholder="Enter your email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            <textarea name="message" rows="4" placeholder="Enter your message" required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
            <button type="submit">Send Now</button>
          </form>

          <?php if (!empty($recent_submissions)): ?>
          <div class="submissions-panel">
            <h3>Recent Submissions</h3>
            <?php foreach ($recent_submissions as $submission): ?>
              <div class="submission-item">
                <div class="submission-header">
                  <span class="submission-name"><?php echo htmlspecialchars($submission['name']); ?></span>
                  <span class="submission-time">
                    <?php 
                    if ($submission['submission_date'] != '0000-00-00 00:00:00') {
                      echo date('M j, Y g:i A', strtotime($submission['submission_date']));
                    } else {
                      echo 'Recently';
                    }
                    ?>
                  </span>
                </div>
                <div class="submission-message"><?php echo htmlspecialchars($submission['message']); ?></div>
              </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <script>
    // Add some interactive effects
    document.addEventListener('DOMContentLoaded', function() {
      const inputs = document.querySelectorAll('input, textarea');
      
      inputs.forEach(input => {
        // Save values to localStorage on input
        input.addEventListener('input', function() {
          localStorage.setItem(input.name, input.value);
        });
        
        // Load values from localStorage if available
        const savedValue = localStorage.getItem(input.name);
        if (savedValue) {
          input.value = savedValue;
        }
      });
      
      // Clear form on successful submission
      <?php if (!empty($success)): ?>
        document.querySelector('form').reset();
        localStorage.clear();
      <?php endif; ?>
    });
  </script>
  
  <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js"></script>
</body>
</html>