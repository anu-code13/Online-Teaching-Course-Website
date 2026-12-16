<?php
require_once 'config.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle bookmark removal
if (isset($_GET['remove'])) {
    $bookmark_id = (int)$_GET['remove'];
    $delete_sql = "DELETE FROM bookmarks WHERE id = $bookmark_id AND user_id = $user_id";
    if ($conn->query($delete_sql)) {
        $success_message = "Bookmark removed successfully!";
    } else {
        $error_message = "Error removing bookmark: " . $conn->error;
    }
}

// Handle clear all bookmarks
if (isset($_POST['clear_all'])) {
    $clear_sql = "DELETE FROM bookmarks WHERE user_id = $user_id";
    if ($conn->query($clear_sql)) {
        $success_message = "All bookmarks cleared successfully!";
    } else {
        $error_message = "Error clearing bookmarks: " . $conn->error;
    }
}

// Get user's bookmarks with course details
$bookmarks = [];
$bookmarks_query = "
    SELECT b.id as bookmark_id, b.course_id, b.created_at, 
           c.course_id, c.title as course_name, c.description, 
           c.price, c.duration_hours, c.image_url, 
           cat.name as category_name, cat.icon as category_icon, cat.color as category_color
    FROM bookmarks b
    LEFT JOIN courses c ON b.course_id = c.course_id
    LEFT JOIN categories cat ON c.category_id = cat.category_id
    WHERE b.user_id = $user_id
    ORDER BY b.created_at DESC
";

$result = $conn->query($bookmarks_query);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $bookmarks[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookmarks - LearnIT</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #924edfff;
            --secondary: #f8f9fc;
            --accent: #1cc88a;
            --text-dark: #060a25ff;
            --text-light: #d1d3e2;
            --danger: #e74a3b;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Nunito', sans-serif;
        }
        
        body {
            background-color: var(--secondary);
            color: var(--text-dark);
            line-height: 1.6;
        }
        
        header {
            background-color: #21042aff;
            color: var(--text-light);
            padding: 15px 30px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            color: var(--text-light);
            font-weight: 800;
            font-size: 1.5rem;
        }
        
        .user-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-profile {
            position: relative;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }
        
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
        }
        
        .username {
            color: white;
            font-weight: 600;
        }
        
        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            min-width: 180px;
            z-index: 100;
            overflow: hidden;
        }
        
        .dropdown-menu a {
            display: block;
            padding: 12px 16px;
            color: var(--text-dark);
            text-decoration: none;
            transition: background-color 0.3s;
        }
        
        .dropdown-menu a:hover {
            background-color: #f8f9fa;
        }
        
        .user-profile:hover .dropdown-menu {
            display: block;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e3e6f0;
        }
        
        .page-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-dark);
        }
        
        .clear-all-btn {
            background-color: var(--danger);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s;
        }
        
        .clear-all-btn:hover {
            background-color: #c53030;
        }
        
        .bookmarks-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .bookmark-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s;
            position: relative;
        }
        
        .bookmark-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1.5rem 0 rgba(58, 59, 69, 0.2);
        }
        
        .bookmark-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }
        
        .bookmark-content {
            padding: 20px;
        }
        
        .bookmark-category {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 8px;
            padding: 4px 10px;
            border-radius: 15px;
        }
        
        .bookmark-title {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--text-dark);
        }
        
        .bookmark-description {
            color: #6c757d;
            margin-bottom: 15px;
            font-size: 0.95rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .bookmark-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .bookmark-price {
            color: var(--accent);
            font-weight: 700;
            font-size: 1.1rem;
        }
        
        .bookmark-duration {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .bookmark-date {
            color: #adb5bd;
            font-size: 0.8rem;
            margin-bottom: 15px;
        }
        
        .bookmark-actions {
            display: flex;
            justify-content: space-between;
        }
        
        .view-course-btn {
            background-color: var(--primary);
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: 600;
            transition: background-color 0.3s;
            flex-grow: 1;
            text-align: center;
            margin-right: 10px;
        }
        
        .view-course-btn:hover {
            background-color: #7a3fc4;
            color: white;
        }
        
        .remove-bookmark-btn {
            background-color: #f8f9fc;
            color: var(--danger);
            border: 1px solid #e3e6f0;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .remove-bookmark-btn:hover {
            background-color: var(--danger);
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #d1d3e2;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 15px;
            color: #6c757d;
        }
        
        .empty-state p {
            color: #adb5bd;
            margin-bottom: 25px;
        }
        
        .browse-courses-btn {
            display: inline-block;
            background-color: var(--primary);
            color: white;
            text-decoration: none;
            padding: 12px 25px;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .browse-courses-btn:hover {
            background-color: #7a3fc4;
            transform: translateY(-2px);
        }
        
        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 25px;
            animation: fadeIn 0.5s ease;
        }
        
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 25px;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        footer {
            text-align: center;
            padding: 25px;
            background-color: white;
            color: var(--text-dark);
            box-shadow: 0 -0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            margin-top: 40px;
        }
        
        @media (max-width: 768px) {
            .bookmarks-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
        }
        
        @media (max-width: 576px) {
            .bookmarks-grid {
                grid-template-columns: 1fr;
            }
            
            .bookmark-actions {
                flex-direction: column;
                gap: 10px;
            }
            
            .view-course-btn {
                margin-right: 0;
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="logo">LearnIT</div>
        <div class="user-section">
            <div class="user-profile">
                <span class="username"><?= htmlspecialchars($_SESSION['username']) ?></span>
                <img src="https://www.gravatar.com/avatar/<?= md5($_SESSION['email']) ?>?d=mp" class="avatar" alt="Profile">
                <div class="dropdown-menu">
                    <a href="user-dashboard.php">Dashboard</a>
                    <a href="courses.php">Browse Courses</a>
                    <a href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="page-header">
            <h1 class="page-title">My Bookmarks</h1>
            <?php if (!empty($bookmarks)): ?>
                <form method="POST" onsubmit="return confirm('Are you sure you want to clear all bookmarks?');">
                    <button type="submit" name="clear_all" class="clear-all-btn">
                        <i class="fas fa-trash"></i> Clear All
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?= $success_message ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?= $error_message ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($bookmarks)): ?>
            <div class="bookmarks-grid">
                <?php foreach ($bookmarks as $bookmark): 
                    $category_color = $bookmark['category_color'] ?? '#6c63ff';
                    $category_icon = $bookmark['category_icon'] ?? 'fa-book';
                ?>
                    <div class="bookmark-card">
                        <img src="<?= htmlspecialchars($bookmark['image_url'] ?? 'https://images.unsplash.com/photo-1542831371-29b0f74f9713?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60') ?>" 
                             alt="<?= htmlspecialchars($bookmark['course_name']) ?>" class="bookmark-image">
                        <div class="bookmark-content">
                            <div class="bookmark-category" style="background-color: <?= $category_color ?>20; color: <?= $category_color ?>;">
                                <i class="fas <?= $category_icon ?>"></i>
                                <?= htmlspecialchars($bookmark['category_name'] ?? 'Course') ?>
                            </div>
                            <h3 class="bookmark-title"><?= htmlspecialchars($bookmark['course_name']) ?></h3>
                            <p class="bookmark-description"><?= htmlspecialchars($bookmark['description'] ?? 'No description available.') ?></p>
                            
                            <div class="bookmark-meta">
                                <span class="bookmark-price">₹<?= number_format($bookmark['price'], 2) ?></span>
                                <span class="bookmark-duration"><?= htmlspecialchars($bookmark['duration_hours']) ?> hours</span>
                            </div>
                            
                            <div class="bookmark-date">
                                Bookmarked on <?= date('M j, Y', strtotime($bookmark['created_at'])) ?>
                            </div>
                            
                            <div class="bookmark-actions">
                                <a href="course-detail.php?id=<?= $bookmark['course_id'] ?>" class="view-course-btn">
                                    <i class="fas fa-eye"></i> View Course
                                </a>
                                <a href="bookmarks.php?remove=<?= $bookmark['bookmark_id'] ?>" class="remove-bookmark-btn" 
                                   onclick="return confirm('Remove this bookmark?');">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-bookmark"></i>
                <h3>No bookmarks yet</h3>
                <p>You haven't bookmarked any courses. Start exploring and save your favorites!</p>
                <a href="courses.php" class="browse-courses-btn">
                    <i class="fas fa-search"></i> Browse Courses
                </a>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        &copy; 2025 LearnIT. All rights reserved.
    </footer>

    <script>
        // Confirm before clearing all bookmarks
        document.querySelector('.clear-all-btn')?.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to clear all bookmarks? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>