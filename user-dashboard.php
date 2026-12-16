<?php
require 'config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user details
$user_sql = "SELECT * FROM register WHERE id = ?";
$stmt = $conn->prepare($user_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();

// Fetch learning statistics
$enrollments_count_sql = "SELECT COUNT(*) as count FROM enrollments WHERE user_id = ?";
$stmt = $conn->prepare($enrollments_count_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$enrollments_count_result = $stmt->get_result();
$enrollments_count = $enrollments_count_result->fetch_assoc()['count'];

$bookmarks_count_sql = "SELECT COUNT(*) as count FROM bookmarks WHERE user_id = ?";
$stmt = $conn->prepare($bookmarks_count_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bookmarks_count_result = $stmt->get_result();
$bookmarks_count = $bookmarks_count_result->fetch_assoc()['count'];

// REMOVED PROGRESS-RELATED QUERIES
$completed_count = 0; // Placeholder since we don't have progress tracking
$overall_progress = 0; // Placeholder

// Fetch recent courses
$recent_courses_sql = "SELECT e.*, c.image_url, c.description 
                      FROM enrollments e 
                      LEFT JOIN courses c ON e.course_name = c.title 
                      WHERE e.user_id = ? 
                      ORDER BY e.enrollment_date DESC 
                      LIMIT 4";
$stmt = $conn->prepare($recent_courses_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_courses_result = $stmt->get_result();

// Fetch recommended courses
$recommended_sql = "SELECT * FROM courses WHERE course_id NOT IN (
                    SELECT course_id FROM enrollments WHERE user_id = ?) 
                    ORDER BY RAND() LIMIT 3";
$stmt = $conn->prepare($recommended_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recommended_result = $stmt->get_result();

// Check for enrollment success
$enrollment_success = isset($_GET['enrolled']) && $_GET['enrolled'] == '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Dashboard - LearnIT</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap');
        
        :root {
            --primary: #6366f1;
            --primary-gradient: linear-gradient(135deg, #6366f1, #8b5cf6);
            --accent: #10b981;
            --light-bg: #f8f9fc;
            --dark-text: #1f2937;
            --card-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            --secondary: #f8f9fc;
            --text-light: #6b7280;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Nunito', sans-serif;
            background: var(--light-bg);
            color: var(--dark-text);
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
        
        .dashboard-header {
            background: var(--primary-gradient);
            color: white;
            padding: 50px 0 30px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: var(--primary);
        }
        
        .stat-number {
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--text-light);
            font-weight: 600;
        }
        
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin: 30px 0;
        }
        
        .course-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: transform 0.3s ease;
        }
        
        .course-card:hover {
            transform: translateY(-5px);
        }
        
        .course-image {
            width: 100%;
            height: 160px;
            object-fit: cover;
        }
        
        .course-content {
            padding: 20px;
        }
        
        .course-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: var(--primary-gradient);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(99, 102, 241, 0.3);
        }
        
        .section-title {
            font-size: 1.8rem;
            font-weight: 800;
            margin: 40px 0 20px;
            color: var(--dark-text);
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Profile Page Header -->
    <header>
        <a href="homepage.php" class="logo">
            <i class="fas fa-graduation-cap"></i>
            LearnIT
        </a>
        <div class="nav-links">
            <a href="homepage.php"><i class="fas fa-home"></i> Home</a>
            <a href="courses.php"><i class="fas fa-book"></i> Courses</a>
            <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
        </div>
    </header>

    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div class="container">
            <h1>Welcome back, <?= htmlspecialchars($user['user_name']) ?>! 👋</h1>
            <p>Continue your learning journey</p>
        </div>
    </div>

    <div class="container">
        <?php if ($enrollment_success): ?>
        <div class="alert">
            <i class="fas fa-check-circle"></i> Successfully enrolled in the course!
        </div>
        <?php endif; ?>

        <!-- Learning Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-number"><?= $enrollments_count ?></div>
                <div class="stat-label">Enrolled Courses</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-bookmark"></i>
                </div>
                <div class="stat-number"><?= $bookmarks_count ?></div>
                <div class="stat-label">Bookmarked Courses</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number"><?= $enrollments_count * 5 ?></div>
                <div class="stat-label">Learning Hours</div>
            </div>
        </div>

        <!-- Recent Courses -->
        <h2 class="section-title">Continue Learning</h2>
        <div class="courses-grid">
            <?php if ($recent_courses_result->num_rows > 0): ?>
                <?php while ($course = $recent_courses_result->fetch_assoc()): ?>
                <div class="course-card">
                    <img src="<?= !empty($course['image_url']) ? htmlspecialchars($course['image_url']) : 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=80' ?>" 
                         alt="Course Image" class="course-image">
                    <div class="course-content">
                        <h3 class="course-title"><?= htmlspecialchars($course['course_name']) ?></h3>
                        <a href="content.php?course=<?= urlencode($course['course_name']) ?>" class="btn btn-primary">
                            Continue Learning
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <h3>No courses yet</h3>
                    <p>You haven't enrolled in any courses yet.</p>
                    <a href="courses.php" class="btn btn-primary">Browse Courses</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recommended Courses -->
        <h2 class="section-title">Recommended for You</h2>
        <div class="courses-grid">
            <?php if ($recommended_result->num_rows > 0): ?>
                <?php while ($course = $recommended_result->fetch_assoc()): ?>
                <div class="course-card">
                    <img src="<?= !empty($course['image_url']) ? htmlspecialchars($course['image_url']) : 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=80' ?>" 
                         alt="Course Image" class="course-image">
                    <div class="course-content">
                        <h3 class="course-title"><?= htmlspecialchars($course['title']) ?></h3>
                        <a href="courses.php?course_id=<?= $course['course_id'] ?>" class="btn btn-primary">
                            View Course
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <h3>No recommendations</h3>
                    <p>Enroll in courses to get personalized recommendations!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>