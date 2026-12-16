<?php

require_once 'config.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user data from register table
$user_sql = "SELECT * FROM register WHERE id = $user_id";
$user_result = $conn->query($user_sql);
$user = $user_result->fetch_assoc();

// Get bookmarked courses count
$bookmarked_sql = "SELECT COUNT(*) as count FROM bookmarks WHERE user_id = $user_id";
$bookmarked_result = $conn->query($bookmarked_sql);
$bookmarked_count = $bookmarked_result->fetch_assoc()['count'];

// Get enrolled courses count
$enrolled_sql = "SELECT COUNT(*) as count FROM enrollments WHERE user_id = $user_id";
$enrolled_result = $conn->query($enrolled_sql);
$enrolled_count = $enrolled_result->fetch_assoc()['count'];

// Get completed courses count - REMOVED PROGRESS COLUMN REFERENCE
$completed_sql = "SELECT COUNT(*) as count FROM enrollments WHERE user_id = $user_id";
$completed_result = $conn->query($completed_sql);
$completed_count = $completed_result->fetch_assoc()['count'];

// Handle profile update
$update_message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        // Handle profile update logic here
        $update_message = '<div class="success-message">Profile updated successfully!</div>';
    }
    elseif (isset($_POST['change_password'])) {
        // Handle password change logic here
        $update_message = '<div class="success-message">Password changed successfully!</div>';
    }
}

// Handle bookmark removal
if (isset($_GET['remove_bookmark'])) {
    $course_id = (int)$_GET['remove_bookmark'];
    $delete_sql = "DELETE FROM bookmarks WHERE user_id = $user_id AND course_id = $course_id";
    if ($conn->query($delete_sql)) {
        header("Location: profile.php?removed=true");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - LearnIT</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap');
        
        :root {
            --primary: #6366f1;
            --primary-gradient: linear-gradient(135deg, #6366f1, #8b5cf6);
            --secondary: #f8f9fc;
            --accent: #10b981;
            --text-dark: #1f2937;
            --text-light: #6b7280;
            --card-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Nunito', sans-serif;
            background: var(--secondary);
            color: var(--text-dark);
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: var(--primary-gradient);
            color: white;
            padding: 20px 40px;
            box-shadow: var(--card-shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-radius: 0 0 15px 15px;
        }
        
        .logo {
            color: white;
            font-weight: 800;
            font-size: 1.8rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .nav-links {
            display: flex;
            gap: 25px;
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            padding: 10px 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .nav-links a:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .profile-container {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
            margin-bottom: 50px;
        }
        
        .profile-sidebar {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--card-shadow);
            text-align: center;
        }
        
        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--accent);
            margin: 20px auto;
        }
        
        .profile-name {
            font-size: 1.8rem;
            font-weight: 800;
            margin-bottom: 10px;
        }
        
        .profile-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin: 25px 0;
        }
        
        .stat {
            background: var(--secondary);
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary);
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: var(--text-light);
        }
        
        .profile-content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--card-shadow);
        }
        
        .section-title {
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--secondary);
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .info-card {
            background: var(--secondary);
            padding: 20px;
            border-radius: 10px;
        }
        
        .info-label {
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 8px;
            font-size: 0.9rem;
        }
        
        .info-value {
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: var(--primary-gradient);
            color: white;
        }
        
        .success-message {
            background: #d1fae5;
            color: #065f46;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #10b981;
        }
        
        @media (max-width: 968px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header>
        <a href="homepage.php" class="logo">
            <i class="fas fa-graduation-cap"></i>
            LearnIT
        </a>
        <div class="nav-links">
            <a href="user-dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="courses.php"><i class="fas fa-book"></i> Courses</a>
            <a href="homepage.php"><i class="fas fa-home"></i> Home</a>
        </div>
    </header>
    
    <div class="container">
        <?php 
        if (isset($_GET['removed'])) {
            echo '<div class="success-message"><i class="fas fa-check-circle"></i> Bookmark removed successfully!</div>';
        }
        echo $update_message; 
        ?>
        
        <div class="profile-container">
            <!-- Profile Sidebar -->
            <div class="profile-sidebar">
                <img src="https://www.gravatar.com/avatar/<?= md5($user['email']) ?>?d=mp&s=150" class="profile-picture" alt="Profile Picture">
                <h2 class="profile-name"><?= htmlspecialchars($user['user_name']) ?></h2>
                <p style="color: var(--text-light); margin-bottom: 20px;">
                    <i class="fas fa-envelope"></i> <?= htmlspecialchars($user['email']) ?>
                </p>
                
                <div class="profile-stats">
                    <div class="stat">
                        <div class="stat-number"><?= $enrolled_count ?></div>
                        <div class="stat-label">Courses</div>
                    </div>
                    <div class="stat">
                        <div class="stat-number"><?= $bookmarked_count ?></div>
                        <div class="stat-label">Bookmarks</div>
                    </div>
                </div>
                
            </div>
            
            <!-- Profile Content -->
            <div class="profile-content">
                <!-- Account Information -->
                <h3 class="section-title">
                    <i class="fas fa-user-circle"></i> Account Information
                </h3>
                
                <div class="info-grid">
                    <div class="info-card">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?= htmlspecialchars($user['user_name']) ?></div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Email Address</div>
                        <div class="info-value"><?= htmlspecialchars($user['email']) ?></div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Member Since</div>
                        <div class="info-value"><?= date('F j, Y', strtotime($user['date_created'])) ?></div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Account Status</div>
                        <div class="info-value"><?= $user['is_active'] ? 'Active' : 'Inactive' ?></div>
                    </div>
                </div>
                
                <!-- Update Profile Form -->
                <h3 class="section-title">
                    <i class="fas fa-edit"></i> Update Profile
                </h3>
                
                <form method="POST" action="profile.php">
                    <div class="info-grid">
                        <div class="form-group">
                            <label for="fullName">Full Name</label>
                            <input type="text" id="fullName" name="full_name" value="<?= htmlspecialchars($user['user_name']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                </form>
                
                <!-- Change Password -->
                <h3 class="section-title" style="margin-top: 40px;">
                    <i class="fas fa-lock"></i> Change Password
                </h3>
                
                <form method="POST" action="profile.php">
                    <div class="info-grid">
                        <div class="form-group">
                            <label for="currentPassword">Current Password</label>
                            <input type="password" id="currentPassword" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="newPassword">New Password</label>
                            <input type="password" id="newPassword" name="new_password" required>
                        </div>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn btn-primary">
                        <i class="fas fa-key"></i> Change Password
                    </button>
                </form>
                
                <!-- Account Actions -->
                <h3 class="section-title" style="margin-top: 40px;">
                    <i class="fas fa-cog"></i> Account Actions
                </h3>
                
                <div style="display: flex; gap: 15px; margin-top: 20px;">
                    <button class="btn" style="background: #ef4444; color: white;">
                        <i class="fas fa-trash"></i> Delete Account
                    </button>
                    
                    <button class="btn" style="background: #f59e0b; color: white;">
                        <i class="fas fa-download"></i> Export Data
                    </button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>