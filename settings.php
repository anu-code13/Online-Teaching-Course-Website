<?php
// Include database connection
require_once('config.php');


// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn && isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';

// Redirect to login if not logged in
if (!$isLoggedIn) {
    header("Location: login.php");
    exit();
}

// Initialize variables
$success = "";
$error = "";
$userData = [];

// Fetch user data from database
if ($isLoggedIn) {
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT user_name, email, date_created FROM register WHERE id = ?");
    
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $userData = $result->fetch_assoc();
        }
        $stmt->close();
    } else {
        $error = "❌ Database error. Please try again later.";
    }
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Update profile information
    if (isset($_POST['update_profile'])) {
        $newUsername = htmlspecialchars(trim($_POST['username']));
        $newEmail = htmlspecialchars(trim($_POST['email']));
        
        if (empty($newUsername) || empty($newEmail)) {
            $error = "❌ Please fill in all required fields.";
        } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $error = "❌ Please enter a valid email address.";
        } else {
            $stmt = $conn->prepare("UPDATE register SET user_name = ?, email = ? WHERE id = ?");
            
            if ($stmt) {
                $stmt->bind_param("ssi", $newUsername, $newEmail, $user_id);
                
                if ($stmt->execute()) {
                    $success = "✅ Profile updated successfully!";
                    $_SESSION['user_name'] = $newUsername;
                    $userData['user_name'] = $newUsername;
                    $userData['email'] = $newEmail;
                } else {
                    $error = "❌ Error updating profile. Please try again.";
                }
                $stmt->close();
            } else {
                $error = "❌ Database error. Please try again later.";
            }
        }
    }
    
    // Change password
    if (isset($_POST['change_password'])) {
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];
        
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $error = "❌ Please fill in all password fields.";
        } elseif ($newPassword !== $confirmPassword) {
            $error = "❌ New passwords do not match.";
        } else {
            // Verify current password
            $stmt = $conn->prepare("SELECT password FROM register WHERE id = ?");
            
            if ($stmt) {
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $user = $result->fetch_assoc();
                    
                    if (password_verify($currentPassword, $user['password'])) {
                        // Update password
                        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare("UPDATE register SET password = ? WHERE id = ?");
                        
                        if ($stmt) {
                            $stmt->bind_param("si", $hashedPassword, $user_id);
                            
                            if ($stmt->execute()) {
                                $success = "✅ Password updated successfully!";
                            } else {
                                $error = "❌ Error updating password. Please try again.";
                            }
                            $stmt->close();
                        } else {
                            $error = "❌ Database error. Please try again later.";
                        }
                    } else {
                        $error = "❌ Current password is incorrect.";
                    }
                }
                $stmt->close();
            } else {
                $error = "❌ Database error. Please try again later.";
            }
        }
    }
    
    // Update notification preferences
    if (isset($_POST['update_notifications'])) {
        $emailNotifications = isset($_POST['email_notifications']) ? 1 : 0;
        $courseUpdates = isset($_POST['course_updates']) ? 1 : 0;
        $newsletter = isset($_POST['newsletter']) ? 1 : 0;
        
        
        if ($conn->query($createTableSQL)) {
            // Check if preferences exist
            $stmt = $conn->prepare("SELECT user_id FROM user_preferences WHERE user_id = ?");
            
            if ($stmt) {
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                
                if ($result->num_rows > 0) {
                    // Update existing preferences
                    $stmt = $conn->prepare("UPDATE user_preferences SET email_notifications = ?, course_updates = ?, newsletter = ? WHERE user_id = ?");
                } else {
                    // Insert new preferences
                    $stmt = $conn->prepare("INSERT INTO user_preferences (user_id, email_notifications, course_updates, newsletter) VALUES (?, ?, ?, ?)");
                }
                
                if ($stmt) {
                    if ($result->num_rows > 0) {
                        $stmt->bind_param("iiii", $emailNotifications, $courseUpdates, $newsletter, $user_id);
                    } else {
                        $stmt->bind_param("iiii", $user_id, $emailNotifications, $courseUpdates, $newsletter);
                    }
                    
                    if ($stmt->execute()) {
                        $success = "✅ Notification preferences updated!";
                    } else {
                        $error = "❌ Error updating notification preferences.";
                    }
                    $stmt->close();
                } else {
                    $error = "❌ Database error. Please try again later.";
                }
            } else {
                $error = "❌ Database error. Please try again later.";
            }
        } else {
            $error = "❌ Error creating preferences table.";
        }
    }
}

// Fetch user preferences
$userPreferences = [
    'email_notifications' => 0,
    'course_updates' => 0,
    'newsletter' => 0
];

if ($isLoggedIn) {
    // Check if preferences table exists
    $tableCheck = $conn->query("SHOW TABLES LIKE 'user_preferences'");
    if ($tableCheck && $tableCheck->num_rows > 0) {
        $stmt = $conn->prepare("SELECT email_notifications, course_updates, newsletter FROM user_preferences WHERE user_id = ?");
        
        if ($stmt) {
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $userPreferences = $result->fetch_assoc();
            }
            $stmt->close();
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Settings - Learn It</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "Segoe UI", sans-serif;
    }

    body {
      background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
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
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1000;
      backdrop-filter: blur(10px);
    }

    .logo {
      font-size: 1.8rem;
      font-weight: bold;
      background: linear-gradient(to right, #9c56f7, #5c6bc0);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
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
      position: relative;
    }

    .nav-icons a:hover, .nav-icons a.active {
      background-color: #f0f0f0;
      transform: translateY(-3px);
      box-shadow: 0 4px 8px rgba(156, 86, 247, 0.2);
    }

    .nav-icons a::after {
      content: '';
      position: absolute;
      bottom: -5px;
      left: 50%;
      transform: translateX(-50%);
      width: 0;
      height: 3px;
      background: linear-gradient(to right, #9c56f7, #5c6bc0);
      transition: width 0.3s ease;
    }

    .nav-icons a.active::after {
      width: 70%;
    }

    /* Main Content */
    .main-content {
      margin-top: 80px;
      display: flex;
      justify-content: center;
    }

    .settings-container {
      max-width: 1000px;
      width: 100%;
      background: #ffffff;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
      padding: 40px;
    }

    .settings-header {
      text-align: center;
      margin-bottom: 40px;
      position: relative;
    }

    .settings-header h1 {
      font-size: 32px;
      color: #3b0a80;
      margin-bottom: 15px;
      position: relative;
      display: inline-block;
    }

    .settings-header h1::after {
      content: '';
      position: absolute;
      bottom: -10px;
      left: 50%;
      transform: translateX(-50%);
      width: 60px;
      height: 4px;
      background: linear-gradient(to right, #9c56f7, #5c6bc0);
      border-radius: 2px;
    }

    .settings-header p {
      color: #666;
      font-size: 1.1rem;
    }

    .notification {
      padding: 15px 20px;
      margin: 25px 0;
      border-radius: 12px;
      text-align: center;
      font-weight: 500;
      animation: fadeIn 0.5s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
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

    .account-info {
      background: linear-gradient(135deg, #f8f8ff 0%, #f0f0ff 100%);
      padding: 25px;
      border-radius: 16px;
      margin-bottom: 35px;
      border-left: 5px solid #9c56f7;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }

    .account-info p {
      margin-bottom: 12px;
      color: #555;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .account-info strong {
      color: #3b0a80;
      min-width: 150px;
      display: inline-block;
    }

    .account-info i {
      color: #9c56f7;
      width: 20px;
    }

    .settings-section {
      margin-bottom: 45px;
      padding-bottom: 35px;
      border-bottom: 1px solid #eee;
      position: relative;
    }

    .settings-section:last-child {
      border-bottom: none;
    }

    .settings-section h2 {
      font-size: 24px;
      color: #3b0a80;
      margin-bottom: 25px;
      padding-bottom: 15px;
      border-bottom: 2px solid #f0f0f0;
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .settings-section h2 i {
      color: #9c56f7;
      font-size: 1.3em;
    }

    .form-group {
      margin-bottom: 25px;
      position: relative;
    }

    .form-group label {
      display: block;
      margin-bottom: 10px;
      font-weight: 500;
      color: #333;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .form-group label i {
      color: #9c56f7;
    }

    .form-group input[type="text"],
    .form-group input[type="email"],
    .form-group input[type="password"] {
      width: 100%;
      padding: 15px 20px;
      border: 2px solid #e0e0e0;
      border-radius: 12px;
      font-size: 16px;
      transition: all 0.3s ease;
      background: #fafafa;
    }

    .form-group input:focus {
      border-color: #9c56f7;
      outline: none;
      background: #fff;
      box-shadow: 0 0 0 3px rgba(156, 86, 247, 0.1);
      transform: translateY(-2px);
    }

    .checkbox-group {
      display: flex;
      align-items: center;
      margin-bottom: 20px;
      padding: 15px;
      background: #fafafa;
      border-radius: 12px;
      transition: all 0.3s ease;
      cursor: pointer;
    }

    .checkbox-group:hover {
      background: #f0f0f0;
      transform: translateX(5px);
    }

    .checkbox-group input[type="checkbox"] {
      margin-right: 15px;
      width: 22px;
      height: 22px;
      accent-color: #9c56f7;
      cursor: pointer;
    }

    .checkbox-group label {
      margin-bottom: 0;
      cursor: pointer;
      font-weight: 500;
      color: #444;
      flex: 1;
    }

    .toggle-switch {
      position: relative;
      display: inline-block;
      width: 50px;
      height: 26px;
    }

    .toggle-switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }

    .toggle-slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #ccc;
      transition: .4s;
      border-radius: 34px;
    }

    .toggle-slider:before {
      position: absolute;
      content: "";
      height: 18px;
      width: 18px;
      left: 4px;
      bottom: 4px;
      background-color: white;
      transition: .4s;
      border-radius: 50%;
    }

    input:checked + .toggle-slider {
      background-color: #9c56f7;
    }

    input:checked + .toggle-slider:before {
      transform: translateX(24px);
    }

    button {
      background: linear-gradient(to right, #9c56f7, #5c6bc0);
      color: white;
      padding: 15px 30px;
      border: none;
      border-radius: 12px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(156, 86, 247, 0.3);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    button:hover {
      transform: translateY(-3px);
      box-shadow: 0 6px 20px rgba(156, 86, 247, 0.4);
    }

    button:active {
      transform: translateY(0);
    }

    .danger-zone {
      background: linear-gradient(135deg, #fff5f5 0%, #ffecec 100%);
      padding: 25px;
      border-radius: 16px;
      border: 2px solid #fc8181;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }

    .danger-zone h3 {
      color: #e53e3e;
      margin-bottom: 15px;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .danger-zone p {
      margin-bottom: 20px;
      color: #777;
    }

    .danger-btn {
      background: linear-gradient(to right, #e53e3e, #c53030);
      box-shadow: 0 4px 15px rgba(229, 62, 62, 0.3);
    }

    .danger-btn:hover {
      box-shadow: 0 6px 20px rgba(229, 62, 62, 0.4);
    }

    .tab-container {
      display: flex;
      margin-bottom: 30px;
      border-bottom: 2px solid #f0f0f0;
    }

    .tab {
      padding: 15px 25px;
      cursor: pointer;
      font-weight: 500;
      color: #666;
      border-bottom: 3px solid transparent;
      transition: all 0.3s ease;
    }

    .tab.active {
      color: #9c56f7;
      border-bottom: 3px solid #9c56f7;
    }

    .tab:hover {
      color: #7d3dc8;
    }

    .tab-content {
      display: none;
    }

    .tab-content.active {
      display: block;
      animation: fadeIn 0.5s ease;
    }

    @media (max-width: 900px) {
      .settings-container {
        padding: 25px;
      }
      
      .navbar {
        padding: 15px 5%;
      }
      
      .tab-container {
        overflow-x: auto;
        white-space: nowrap;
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
      
      .settings-header h1 {
        font-size: 26px;
      }
      
      .account-info p {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
      }
      
      .account-info strong {
        min-width: auto;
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
        <a href="Homepage.php" title="Home"><i class="fas fa-home"></i></a>
        <a href="contactus.php" title="Contact"><i class="fas fa-envelope"></i></a>
        <a href="settings.php" title="Settings" class="active"><i class="fas fa-cog"></i></a>
        <?php if ($isLoggedIn): ?>
          <a href="logout.php" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        <?php else: ?>
          <a href="login.php" title="Login"><i class="fas fa-sign-in-alt"></i></a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <div class="main-content">
    <div class="settings-container">
      <div class="settings-header">
        <h1><i class="fas fa-cog"></i> Account Settings</h1>
        <p>Manage your account preferences and settings</p>
      </div>

      <?php if (!empty($success)): ?>
        <div class="notification success">
          <i class="fas fa-check-circle"></i> <?php echo $success; ?>
        </div>
      <?php endif; ?>
      
      <?php if (!empty($error)): ?>
        <div class="notification error">
          <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
      <?php endif; ?>

      <div class="account-info">
        <p><i class="fas fa-calendar-alt"></i><strong>Account Created:</strong> <?php echo date('F j, Y', strtotime($userData['date_created'])); ?></p>
        <p><i class="fas fa-user"></i><strong>Username:</strong> <?php echo htmlspecialchars($userData['user_name']); ?></p>
        <p><i class="fas fa-envelope"></i><strong>Email:</strong> <?php echo htmlspecialchars($userData['email']); ?></p>
      </div>

      <div class="tab-container">
        <div class="tab active" data-tab="profile">Profile</div>
        <div class="tab" data-tab="password">Password</div>
        <div class="tab" data-tab="notifications">Notifications</div>
        <div class="tab" data-tab="danger">Danger Zone</div>
      </div>

      <!-- Profile Settings -->
      <div class="tab-content active" id="profile-tab">
        <div class="settings-section">
          <h2><i class="fas fa-user-edit"></i> Profile Information</h2>
          <form method="POST" action="">
            <div class="form-group">
              <label for="username"><i class="fas fa-user"></i> Username</label>
              <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($userData['user_name']); ?>" required>
            </div>
            <div class="form-group">
              <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
              <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($userData['email']); ?>" required>
            </div>
            <button type="submit" name="update_profile"><i class="fas fa-save"></i> Update Profile</button>
          </form>
        </div>
      </div>

      <!-- Password Settings -->
      <div class="tab-content" id="password-tab">
        <div class="settings-section">
          <h2><i class="fas fa-lock"></i> Change Password</h2>
          <form method="POST" action="">
            <div class="form-group">
              <label for="current_password"><i class="fas fa-key"></i> Current Password</label>
              <input type="password" id="current_password" name="current_password" required>
            </div>
            <div class="form-group">
              <label for="new_password"><i class="fas fa-unlock"></i> New Password</label>
              <input type="password" id="new_password" name="new_password" required>
            </div>
            <div class="form-group">
              <label for="confirm_password"><i class="fas fa-check-circle"></i> Confirm New Password</label>
              <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" name="change_password"><i class="fas fa-sync-alt"></i> Change Password</button>
          </form>
        </div>
      </div>

      <!-- Notification Settings -->
      <div class="tab-content" id="notifications-tab">
        <div class="settings-section">
          <h2><i class="fas fa-bell"></i> Notification Preferences</h2>
          <form method="POST" action="">
            <div class="checkbox-group">
              <input type="checkbox" id="email_notifications" name="email_notifications" value="1" <?php echo $userPreferences['email_notifications'] ? 'checked' : ''; ?>>
              <label for="email_notifications">Email Notifications</label>
            </div>
            <div class="checkbox-group">
              <input type="checkbox" id="course_updates" name="course_updates" value="1" <?php echo $userPreferences['course_updates'] ? 'checked' : ''; ?>>
              <label for="course_updates">Course Updates</label>
            </div>
            <button type="submit" name="update_notifications"><i class="fas fa-bell"></i> Save Preferences</button>
          </form>
        </div>
      </div>

      <!-- Danger Zone -->
      <div class="tab-content" id="danger-tab">
        <div class="settings-section">
          <h2><i class="fas fa-exclamation-triangle"></i> Danger Zone</h2>
          <div class="danger-zone">
            <h3><i class="fas fa-trash-alt"></i> Delete Account</h3>
            <p>Once you delete your account, there is no going back. Please be certain.</p>
            <button class="danger-btn" onclick="showDeleteConfirmation()"><i class="fas fa-trash-alt"></i> Delete Account</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Tab functionality
    document.addEventListener('DOMContentLoaded', function() {
      const tabs = document.querySelectorAll('.tab');
      const tabContents = document.querySelectorAll('.tab-content');
      
      tabs.forEach(tab => {
        tab.addEventListener('click', function() {
          const tabId = this.getAttribute('data-tab');
          
          // Remove active class from all tabs and contents
          tabs.forEach(t => t.classList.remove('active'));
          tabContents.forEach(c => c.classList.remove('active'));
          
          // Add active class to clicked tab and corresponding content
          this.classList.add('active');
          document.getElementById(`${tabId}-tab`).classList.add('active');
        });
      });
      
      // Add password confirmation validation
      const changePasswordForm = document.querySelector('form[name="change_password"]');
      
      if (changePasswordForm) {
        changePasswordForm.addEventListener('submit', function(e) {
          const newPassword = document.getElementById('new_password').value;
          const confirmPassword = document.getElementById('confirm_password').value;
          
          if (newPassword !== confirmPassword) {
            e.preventDefault();
            alert('New passwords do not match!');
          }
        });
      }
    });
    
    function showDeleteConfirmation() {
      if (confirm('Are you sure you want to delete your account? This action cannot be undone.')) {
        alert('Account deletion would be processed here. In a real application, this would permanently delete your account.');
      }
    }
  </script>
  
  <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js"></script>
</body>
</html>