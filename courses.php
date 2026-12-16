<?php
require_once 'config.php';

// Initialize session variables to avoid undefined key errors
if (!isset($_SESSION['user_id'])) $_SESSION['user_id'] = null;
if (!isset($_SESSION['username'])) $_SESSION['username'] = '';
if (!isset($_SESSION['email'])) $_SESSION['email'] = '';

// Check if user is logged in
$logged_in = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
$user_id = $logged_in ? $_SESSION['user_id'] : null;

// Handle course enrollment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['enroll_course'])) {
    if (!$logged_in) {
        $_SESSION['pending_enrollment'] = $_POST['enroll_course'];
        header("Location: login.php");
        exit();
    }
    
    $course_name = $conn->real_escape_string($_POST['enroll_course']);
    $enrollment_date = date('Y-m-d H:i:s');
    
    // Check if already enrolled
    $check_sql = "SELECT * FROM enrollments WHERE user_id = $user_id AND course_name = '$course_name'";
    if ($conn->query($check_sql)->num_rows == 0) {
        $insert_sql = "INSERT INTO enrollments (user_id, course_name, enrollment_date) 
                      VALUES ($user_id, '$course_name', '$enrollment_date')";
        if ($conn->query($insert_sql)) {
            $enroll_success = true;
        } else {
            $error = "Enrollment failed: " . $conn->error;
        }
    } else {
        $error = "You're already enrolled in this course";
    }
}

// Handle bookmarking
if (isset($_GET['bookmark']) && $logged_in) {
    $course_id = (int)$_GET['bookmark'];
    
    // Check if already bookmarked
    $check_sql = "SELECT * FROM bookmarks WHERE user_id = $user_id AND course_id = $course_id";
    if ($conn->query($check_sql)->num_rows == 0) {
        $insert_sql = "INSERT INTO bookmarks (user_id, course_id) VALUES ($user_id, $course_id)";
        if ($conn->query($insert_sql)) {
            $bookmark_success = true;
        }
    }
}

// Get user's enrolled courses for badges
$enrolled_courses = [];
if ($logged_in) {
    $enrolled_result = $conn->query("SELECT course_name FROM enrollments WHERE user_id = $user_id");
    while ($row = $enrolled_result->fetch_assoc()) {
        $enrolled_courses[] = $row['course_name'];
    }
}

// Get user's bookmarks for icons
$bookmarked_courses = [];
if ($logged_in) {
    $bookmarked_result = $conn->query("SELECT course_id FROM bookmarks WHERE user_id = $user_id");
    while ($row = $bookmarked_result->fetch_assoc()) {
        $bookmarked_courses[] = $row['course_id'];
    }
}

// Get course ratings
$course_ratings = [];
$ratings_result = $conn->query("
    SELECT course_id, AVG(rating) as avg_rating, COUNT(*) as rating_count 
    FROM course_ratings 
    GROUP BY course_id
");
while ($row = $ratings_result->fetch_assoc()) {
    $course_ratings[$row['course_id']] = [
        'avg_rating' => round($row['avg_rating'], 1),
        'rating_count' => $row['rating_count']
    ];
}

// Check for pending enrollment after login
$show_enroll_modal = false;
if (isset($_GET['offer_enroll']) && $logged_in) {
    $enroll_course_name = urldecode($_GET['offer_enroll']);
    $show_enroll_modal = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Courses</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap');
        :root {
            --primary: #924edfff;
            --secondary: #f8f9fc;
            --accent: #1cc88a;
            --text-dark: #060a25ff;
            --text-light: #d1d3e2;
        }
        body {
            font-family: 'Nunito', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #93a8e6ff;
            color: var(--text-dark);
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
        .search-container {
            padding: 20px;
            background-color: white;
            text-align: center;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        }
        .search-container input {
            padding: 12px 20px;
            width: 60%;
            border: 1px solid #d1d3e2;
            border-radius: 30px;
            font-size: 16px;
            background-color: var(--secondary);
        }
        #searchButton {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 4px;
            transition: background-color 0.3s;
        }
        #searchButton:hover {
            background-color: #d6dbdf;
        }
        .category {
            margin: 30px 10%;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            overflow: hidden;
        }
        .category-header {
            background-color: #42047cff;
            color: white;
            padding: 15px 25px;
            font-size: 1.3em;
            font-weight: 600;
        }
        .courses-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-start;
            gap: 20px;
            padding: 20px;
        }
        .course-card {
            width: calc(25% - 20px);
            min-width: 250px;
            border: 1px solid #e3e6f0;
            border-radius: 8px;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s;
            cursor: pointer;
            position: relative;
        }
        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1.5rem 0 rgba(58, 59, 69, 0.2);
        }
        .course-image {
            width: 100%;
            height: 150px;
            object-fit: cover;
        }
        .course-info {
            padding: 15px;
        }
        .course-title {
            font-weight: 700;
            font-size: 1.1em;
            margin-bottom: 10px;
        }
        .course-price {
            color: var(--accent);
            font-weight: bold;
            margin: 10px 0;
        }
        .course-duration {
            color: #b7b9cc;
            font-size: 0.9em;
        }
        .course-rating {
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .stars {
            color: #d1d3e2;
            font-size: 0.9em;
        }
        .stars .active {
            color: #f1c40f;
        }
        .rating-text {
            font-size: 0.8em;
            color: #777;
        }
        footer {
            text-align: center;
            padding: 25px;
            background-color: white;
            color: var(--text-dark);
            box-shadow: 0 -0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            margin-top: 40px;
        }
        .return-home {
            display: block;
            text-align: center;
            margin: 40px auto;
            padding: 12px 30px;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 30px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: fit-content;
            text-decoration: none;
        }
        .return-home:hover {
            background-color: #224abe;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        /* User Section Styles */
        .user-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .auth-links {
            display: flex;
            gap: 15px;
        }
        .login-btn, .register-btn {
            padding: 8px 16px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        .login-btn {
            color: white;
            border: 1px solid white;
        }
        .login-btn:hover {
            background-color: rgba(255,255,255,0.1);
        }
        .register-btn {
            background-color: var(--accent);
            color: white;
        }
        .register-btn:hover {
            background-color: #17a673;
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
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 100;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
        }
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 10px;
            width: 60%;
            max-width: 700px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            position: relative;
        }
        .close-modal {
            position: absolute;
            right: 25px;
            top: 15px;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: #aaa;
        }
        .close-modal:hover {
            color: #333;
        }
        .modal-course-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .modal-price-duration {
            display: flex;
            gap: 20px;
            margin: 15px 0;
            font-weight: bold;
        }
        .modal-price {
            color: var(--accent);
        }
        .modal-rating {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0;
        }
        .modal-rating .stars {
            color: #f1c40f;
        }
        .modal-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        .bookmark-btn, .join-btn {
            padding: 12px 25px;
            border: none;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .bookmark-btn {
            background-color: #f8f9fc;
            color: var(--text-dark);
        }
        .join-btn {
            background-color: var(--accent);
            color: white;
        }
        .bookmark-btn:hover {
            background-color: #e9ecef;
        }
        .join-btn:hover {
            background-color: #17a673;
        }
        .join-btn.disabled {
            background-color: #6c757d;
            cursor: not-allowed;
        }
        /* Enrollment Badge */
        .enrollment-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: var(--accent);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: bold;
            z-index: 1;
        }
        /* Bookmark Icon */
        .bookmark-icon {
            position: absolute;
            top: 10px;
            left: 10px;
            color: gold;
            font-size: 1.5em;
            text-shadow: 0 0 3px rgba(0,0,0,0.5);
            z-index: 1;
        }
        /* Enrollment Modal */
        .enroll-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
        }
        .enroll-modal .modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 20px;
            border-radius: 8px;
            width: 80%;
            max-width: 500px;
            text-align: center;
        }
        .enroll-btn {
            background-color: var(--accent);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 10px;
        }
        .cancel-btn {
            background-color: #6c757d;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        /* Responsive Design */
        @media (max-width: 1200px) {
            .course-card {
                width: calc(33.33% - 20px);
            }
        }
        @media (max-width: 768px) {
            .course-card {
                width: calc(50% - 20px);
            }
            .modal-content {
                width: 80%;
            }
        }
        @media (max-width: 480px) {
            .course-card {
                width: 100%;
            }
            .modal-content {
                width: 90%;
                padding: 20px;
            }
            .modal-actions {
                flex-direction: column;
            }
        }
        /* Success Message */
        .success-message {
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: var(--accent);
            color: white;
            padding: 15px;
            border-radius: 5px;
            z-index: 1000;
            animation: fadeInOut 3s forwards;
            display: none;
        }
        @keyframes fadeInOut {
            0% { opacity: 0; transform: translateY(-20px); }
            10% { opacity: 1; transform: translateY(0); }
            90% { opacity: 1; transform: translateY(0); }
            100% { opacity: 0; transform: translateY(-20px); }
        }
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin: 20px auto;
            max-width: 80%;
            text-align: center;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header>
        <div class="logo">LearnIT</div>
        <h1>Our Courses</h1>
        <div class="user-section">
            <?php if($logged_in): ?>
                <div class="user-profile">
                    <span class="username"><?= htmlspecialchars($_SESSION['username']) ?></span>
                    <img src="https://www.gravatar.com/avatar/<?= md5($_SESSION['email']) ?>?d=mp" class="avatar" alt="Profile">
                    <div class="dropdown-menu">
                        <a href="homepage.php">Home</a>
                        <a href="user-dashboard.php">Dashboard</a>
                        <a href="logout.php">Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="auth-links">
                    <a href="login.php" class="login-btn">Login</a>
                    <a href="register.php" class="register-btn">Register</a>
                </div>
            <?php endif; ?>
        </div>
    </header>
    <!-- After the header in courses.php -->
    <?php
        if (isset($_GET['error']) && $_GET['error'] == 'not_enrolled') {
        $course_name = isset($_GET['course']) ? urldecode($_GET['course']) : '';
        echo '<div class="error-message" style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 20px auto; max-width: 80%; text-align: center; animation: fadeIn 0.5s ease;">';
        echo 'You need to enroll in "' . htmlspecialchars($course_name) . '" to access its content.';
        echo '</div>';
        }
    ?>

    <div class="search-container">
        <input type="text" id="searchInput" placeholder="Search courses..." onkeyup="searchCourses()" />
        <button id="searchButton" onclick="searchCourses()"><i class="fas fa-search"></i></button>
    </div>
    <!-- Programming Category -->
    <div class="category">
        <div class="category-header">Programming</div>
        <div class="courses-container">
            <div class="course-card" data-course-id="1" data-description="Learn Python from scratch with hands-on projects. Perfect for beginners looking to start programming.">
                <?php if (in_array("Python for Beginners", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(1, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://images.unsplash.com/photo-1542831371-29b0f74f9713?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" alt="Python" class="course-image">
                <div class="course-info">
                    <div class="course-title">Python for Beginners</div>
                    <div class="course-price">₹1,299.00</div>
                    <div class="course-duration">Duration: 12 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[1])): 
                            $rating = $course_ratings[1]['avg_rating'];
                            $count = $course_ratings[1]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="2" data-description="Become a full-stack developer with HTML, CSS, JavaScript and modern frameworks like React and Node.js.">
                <?php if (in_array("Web Development Bootcamp", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(2, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://images.unsplash.com/photo-1621839673705-6617adf9e890?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" alt="Web Development" class="course-image">
                <div class="course-info">
                    <div class="course-title">Web Development Bootcamp</div>
                    <div class="course-price">₹1,999.00</div>
                    <div class="course-duration">Duration: 20 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[2])): 
                            $rating = $course_ratings[2]['avg_rating'];
                            $count = $course_ratings[2]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="3" data-description="Master JavaScript fundamentals and advanced concepts to build interactive web applications.">
                <?php if (in_array("JavaScript Mastery", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(3, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://images.unsplash.com/photo-1555066931-4365d14bab8c?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" alt="JavaScript" class="course-image">
                <div class="course-info">
                    <div class="course-title">JavaScript Mastery</div>
                    <div class="course-price">₹1,799.00</div>
                    <div class="course-duration">Duration: 18 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[3])): 
                            $rating = $course_ratings[3]['avg_rating'];
                            $count = $course_ratings[3]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="4" data-description="Learn C++ programming for system/software development and game programming.">
                <?php if (in_array("C++ Programming", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(4, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://images.unsplash.com/photo-1580927752452-89d86da3fa0a?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" alt="C++" class="course-image">
                <div class="course-info">
                    <div class="course-title">C++ Programming</div>
                    <div class="course-price">₹1,699.00</div>
                    <div class="course-duration">Duration: 16 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[4])): 
                            $rating = $course_ratings[4]['avg_rating'];
                            $count = $course_ratings[4]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Design Category -->
    <div class="category">
        <div class="category-header">Design</div>
        <div class="courses-container">
            <div class="course-card" data-course-id="5" data-description="Master user interface and experience design principles for digital products.">
                <?php if (in_array("UI/UX Design Fundamentals", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(5, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://images.unsplash.com/photo-1618005198919-d3d4b5a92ead?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" alt="UI/UX Design" class="course-image">
                <div class="course-info">
                    <div class="course-title">UI/UX Design Fundamentals</div>
                    <div class="course-price">₹1,799.00</div>
                    <div class="course-duration">Duration: 12 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[5])): 
                            $rating = $course_ratings[5]['avg_rating'];
                            $count = $course_ratings[5]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="6" data-description="Learn core graphic design principles, typography, and color theory for stunning visuals.">
                <?php if (in_array("Graphic Design Principles", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(6, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://images.unsplash.com/photo-1626785774573-4b799315345d?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" alt="Graphic Design" class="course-image">
                <div class="course-info">
                    <div class="course-title">Graphic Design Principles</div>
                    <div class="course-price">₹1,599.00</div>
                    <div class="course-duration">Duration: 14 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[6])): 
                            $rating = $course_ratings[6]['avg_rating'];
                            $count = $course_ratings[6]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="7" data-description="Professional photo editing and digital art creation with Adobe Photoshop.">
                <?php if (in_array("Adobe Photoshop Pro", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(7, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://images.unsplash.com/photo-1547658719-da2b51169166?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" alt="Adobe Photoshop" class="course-image">
                <div class="course-info">
                    <div class="course-title">Adobe Photoshop Pro</div>
                    <div class="course-price">₹1,899.00</div>
                    <div class="course-duration">Duration: 15 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[7])): 
                            $rating = $course_ratings[7]['avg_rating'];
                            $count = $course_ratings[7]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="8" data-description="Design and prototype modern user interfaces with Figma's collaborative tools.">
                <?php if (in_array("Figma for Beginners", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(8, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://cdn.prod.website-files.com/65c1ae21fb2191466dd6ce72/66027beff9359d328dd30bf7_64a58568b465070c8fc01b13_6234d60806fd0306fa58be6c_FreeCodeCamp-1024x576.jpeg" alt="Figma" class="course-image">
                <div class="course-info">
                    <div class="course-title">Figma for Beginners</div>
                    <div class="course-price">₹1,499.00</div>
                    <div class="course-duration">Duration: 10 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[8])): 
                            $rating = $course_ratings[8]['avg_rating'];
                            $count = $course_ratings[8]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Business Category -->
    <div class="category">
        <div class="category-header">Business</div>
        <div class="courses-container">
            <div class="course-card" data-course-id="9" data-description="Learn digital marketing strategies including SEO, social media, and content marketing.">
                <?php if (in_array("Digital Marketing 101", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(9, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://images.unsplash.com/photo-1434626881859-194d67b2b86f?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" alt="Digital Marketing" class="course-image">
                <div class="course-info">
                    <div class="course-title">Digital Marketing 101</div>
                    <div class="course-price">₹1,299.00</div>
                    <div class="course-duration">Duration: 10 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[9])): 
                            $rating = $course_ratings[9]['avg_rating'];
                            $count = $course_ratings[9]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="10" data-description="Essential knowledge for starting and running your own successful business.">
                <?php if (in_array("Entrepreneurship Basics", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(10, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://images.unsplash.com/photo-1551288049-bebda4e38f71?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" alt="Entrepreneurship" class="course-image">
                <div class="course-info">
                    <div class="course-title">Entrepreneurship Basics</div>
                    <div class="course-price">₹1,499.00</div>
                    <div class="course-duration">Duration: 12 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[10])): 
                            $rating = $course_ratings[10]['avg_rating'];
                            $count = $course_ratings[10]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="11" data-description="Personal and business financial planning, budgeting, and investment strategies.">
                <?php if (in_array("Financial Planning", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(11, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://images.unsplash.com/photo-1450101499163-c8848c66ca85?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" alt="Financial Planning" class="course-image">
                <div class="course-info">
                    <div class="course-title">Financial Planning</div>
                    <div class="course-price">₹1,699.00</div>
                    <div class="course-duration">Duration: 14 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[11])): 
                            $rating = $course_ratings[11]['avg_rating'];
                            $count = $course_ratings[11]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="12" data-description="Project management methodologies and tools for successful project delivery.">
                <?php if (in_array("Project Management", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(12, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://images.unsplash.com/photo-1554224155-6726b3ff858f?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" alt="Project Management" class="course-image">
                <div class="course-info">
                    <div class="course-title">Project Management</div>
                    <div class="course-price">₹1,599.00</div>
                    <div class="course-duration">Duration: 16 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[12])): 
                            $rating = $course_ratings[12]['avg_rating'];
                            $count = $course_ratings[12]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Science Category -->
    <div class="category">
        <div class="category-header">Data Science</div>
        <div class="courses-container">
            <div class="course-card" data-course-id="13" data-description="Fundamentals of data analysis, visualization, and statistical modeling.">
                <?php if (in_array("Data Science Essentials", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(13, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://images.unsplash.com/photo-1551288049-bebda4e38f71?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" alt="Data Science" class="course-image">
                <div class="course-info">
                    <div class="course-title">Data Science Essentials</div>
                    <div class="course-price">₹2,499.00</div>
                    <div class="course-duration">Duration: 25 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[13])): 
                            $rating = $course_ratings[13]['avg_rating'];
                            $count = $course_ratings[13]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="14" data-description="Introduction to machine learning algorithms and predictive modeling.">
                <?php if (in_array("Machine Learning Basics", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(14, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://images.unsplash.com/photo-1460925895917-afdab827c52f?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" alt="Machine Learning" class="course-image">
                <div class="course-info">
                    <div class="course-title">Machine Learning Basics</div>
                    <div class="course-price">₹2,799.00</div>
                    <div class="course-duration">Duration: 30 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[14])): 
                            $rating = $course_ratings[14]['avg_rating'];
                            $count = $course_ratings[14]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="15" data-description="Create effective data visualizations and dashboards for business insights.">
                <?php if (in_array("Data Visualization", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(15, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://images.unsplash.com/photo-1620712943543-bcc4688e7485?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" alt="Data Visualization" class="course-image">
                <div class="course-info">
                    <div class="course-title">Data Visualization</div>
                    <div class="course-price">₹1,399.00</div>
                    <div class="course-duration">Duration: 16 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[15])): 
                            $rating = $course_ratings[15]['avg_rating'];
                            $count = $course_ratings[15]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                                                        <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="16" data-description="Working with large datasets and distributed computing frameworks.">
                <?php if (in_array("Big Data Fundamentals", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(16, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://cdn.prod.website-files.com/65a790f0493b6806e60d6e21/666ac55c4eef5e4bda5c2a1b_big-data-image.jpg" alt="Big Data" class="course-image">
                <div class="course-info">
                    <div class="course-title">Big Data Fundamentals</div>
                    <div class="course-price">₹2,999.00</div>
                    <div class="course-duration">Duration: 28 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[16])): 
                            $rating = $course_ratings[16]['avg_rating'];
                            $count = $course_ratings[16]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cyber Security Category -->
    <div class="category">
        <div class="category-header">Cyber Security</div>
        <div class="courses-container">
            <div class="course-card" data-course-id="17" data-description="Ethical hacking techniques to identify and fix security vulnerabilities.">
                <?php if (in_array("Ethical Hacking", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(17, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://cyberoctet.com/wp-content/uploads/2025/05/Ethical-Hacking-Large.webp" alt="Ethical Hacking" class="course-image">
                <div class="course-info">
                    <div class="course-title">Ethical Hacking</div>
                    <div class="course-price">₹2,199.00</div>
                    <div class="course-duration">Duration: 18 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[17])): 
                            $rating = $course_ratings[17]['avg_rating'];
                            $count = $course_ratings[17]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="18" data-description="Protect network infrastructure from cyber threats and attacks.">
                <?php if (in_array("Network Security", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(18, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://media.istockphoto.com/id/1412282189/photo/lock-network-technology-concept.jpg?s=612x612&w=0&k=20&c=hripuxLs9pS_7Ln6YWQR-Ow2_-BU5RdQ4vOY8s1q1iQ=" alt="Network Security" class="course-image">
                <div class="course-info">
                    <div class="course-title">Network Security</div>
                    <div class="course-price">₹2,399.00</div>
                    <div class="course-duration">Duration: 20 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[18])): 
                            $rating = $course_ratings[18]['avg_rating'];
                            $count = $course_ratings[18]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="19" data-description="Modern defense strategies against evolving cyber threats.">
                <?php if (in_array("Cyber Defense Strategies", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(19, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://managex.ae/wp-content/uploads/2024/04/The-Evolution-of-Cyber-Threats-Modern-Defense-Strategies-for-Your-Business.jpg" alt="Cyber Defense" class="course-image">
                <div class="course-info">
                    <div class="course-title">Cyber Defense Strategies</div>
                    <div class="course-price">₹2,599.00</div>
                    <div class="course-duration">Duration: 22 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[19])): 
                            $rating = $course_ratings[19]['avg_rating'];
                            $count = $course_ratings[19]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="course-card" data-course-id="20" data-description="Fundamentals of encryption and secure communication protocols.">
                <?php if (in_array("Cryptography Basics", $enrolled_courses)): ?>
                    <div class="enrollment-badge">Enrolled</div>
                <?php endif; ?>
                <?php if (in_array(20, $bookmarked_courses)): ?>
                    <div class="bookmark-icon"><i class="fas fa-bookmark"></i></div>
                <?php endif; ?>
                <img src="https://cdn.britannica.com/36/241736-050-D40F2AEC/Abstract-cryptocurrency-with-gold-bitcoin-background.jpg" alt="Cryptography" class="course-image">
                <div class="course-info">
                    <div class="course-title">Cryptography Basics</div>
                    <div class="course-price">₹2,299.00</div>
                    <div class="course-duration">Duration: 16 hours</div>
                    <div class="course-rating">
                        <?php if (isset($course_ratings[20])): 
                            $rating = $course_ratings[20]['avg_rating'];
                            $count = $course_ratings[20]['rating_count'];
                        ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= round($rating) ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $count ?> reviews)</span>
                        <?php else: ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Return to Homepage Button -->
    <div style="text-align: center; margin: 40px 0;">
        <a href="Homepage.php" class="return-home">Return to Homepage</a>
    </div>

    <!-- Footer -->
    <footer>
        &copy; 2025 LearnIT. All rights reserved.
    </footer>

    <!-- Course Modal -->
<div id="courseModal" class="modal">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <img id="modalCourseImage" class="modal-course-image" src="" alt="Course Image">
        <h2 id="modalCourseTitle"></h2>
        <div class="modal-price-duration">
            <span id="modalCoursePrice" class="modal-price"></span>
            <span id="modalCourseDuration"></span>
        </div>
        <div id="modalCourseRating" class="modal-rating"></div>
        <p id="modalCourseDescription"></p>
        <!-- In the modal section of courses.php -->
        <div class="modal-actions">
            <?php if ($logged_in): ?>
                <form method="GET" style="display: inline;">
                    <input type="hidden" name="bookmark" id="modalCourseId" value="">
                    <button type="submit" class="bookmark-btn" id="bookmarkButton">
                        <i class="fas fa-bookmark"></i> 
                        <span id="bookmarkText">Bookmark</span>
                    </button>
                </form>
            <?php endif; ?>
    
            <?php
                 // Get the course name from the modal (this will be set by JavaScript)
                $course_name_from_modal = ""; // This will be set by JavaScript
                $isEnrolled = false;
                if ($logged_in && !empty($course_name_from_modal)) {
                    $isEnrolled = in_array($course_name_from_modal, $enrolled_courses);
                }
                if ($isEnrolled): ?>
                    <a href="content.php?course=<?= urlencode($course_name_from_modal) ?>" class="join-btn">
                        <i class="fas fa-play-circle"></i> View Content
                    </a>
            <?php else: ?>
                <form method="GET" action="payment.php" style="display: inline;">
                    <input type="hidden" name="course_id" id="modalCourseIdInput" value="">
                    <button type="submit" class="join-btn" id="joinButton">
                        <i class="fas fa-sign-in-alt"></i> 
                        <span id="joinButtonText">Join Course</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

    <!-- Enrollment Offer Modal -->
    <?php if ($show_enroll_modal): ?>
    <div id="enrollModal" class="enroll-modal" style="display: block;">
        <div class="modal-content">
            <h3>Enroll in <?= htmlspecialchars($enroll_course_name) ?>?</h3>
            <form method="POST">
                <input type="hidden" name="enroll_course" value="<?= htmlspecialchars($enroll_course_name) ?>">
                <button type="submit" class="enroll-btn">Enroll Now</button>
                <button type="button" onclick="closeEnrollModal()" class="cancel-btn">Cancel</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Success Message -->
    <div id="successMessage" class="success-message"></div>

    <script>
        // Search functionality
        function searchCourses() {
            const input = document.getElementById('searchInput');
            const filter = input.value.trim().toLowerCase();
            const courses = document.querySelectorAll('.course-card');
            let hasMatches = false;
            
            courses.forEach(course => {
                const title = course.querySelector('.course-title').textContent.toLowerCase();
                const category = course.closest('.category').querySelector('.category-header').textContent.toLowerCase();
                
                if (title.includes(filter) || category.includes(filter)) {
                    course.style.display = "";
                    hasMatches = true;
                } else {
                    course.style.display = "none";
                }
            });
            
            document.querySelectorAll('.category').forEach(category => {
                const hasVisibleCourses = Array.from(category.querySelectorAll('.course-card'))
                    .some(card => window.getComputedStyle(card).display !== 'none');
                category.style.display = hasVisibleCourses ? "" : "none";
            });
            
            const noResults = document.getElementById('noResults');
            if (noResults) noResults.remove();
            
            if (!hasMatches && filter !== '') {
                const noResults = document.createElement('div');
                noResults.id = 'noResults';
                noResults.textContent = 'No courses found matching your search.';
                noResults.style.textAlign = 'center';
                noResults.style.padding = '20px';
                noResults.style.color = '#666';
                document.querySelector('header').after(noResults);
            }
        }

        // Modal functionality
        document.querySelectorAll('.course-card').forEach(card => {
            card.addEventListener('click', function() {
                const modal = document.getElementById('courseModal');
                const title = this.querySelector('.course-title').textContent;
                const price = this.querySelector('.course-price').textContent;
                const duration = this.querySelector('.course-duration').textContent;
                const image = this.querySelector('.course-image').src;
                const description = this.dataset.description;
                const courseId = this.dataset.courseId;
                const isEnrolled = this.querySelector('.enrollment-badge') !== null;
                const isBookmarked = this.querySelector('.bookmark-icon') !== null;
            
                document.getElementById('modalCourseImage').src = image;
                document.getElementById('modalCourseTitle').textContent = title;
                document.getElementById('modalCoursePrice').textContent = price;
                document.getElementById('modalCourseDuration').textContent = duration;
                document.getElementById('modalCourseDescription').textContent = description;
            
                // Set both hidden inputs
                document.getElementById('modalCourseId').value = courseId;
                document.getElementById('modalCourseIdInput').value = courseId;
                
                // Set the course name as a data attribute
                modal.setAttribute('data-course-name', title);
            
                // Set rating
                const ratings = <?php echo json_encode($course_ratings); ?>;
                const rating = ratings[courseId];
                if (rating) {
                    document.getElementById('modalCourseRating').innerHTML = `
                        <div class="stars">
                            ${Array.from({length: 5}, (_, i) => 
                                `<i class="fas fa-star ${i < Math.round(rating.avg_rating) ? 'active' : ''}"></i>`
                            ).join('')}
                        </div>
                        <span>${rating.avg_rating} (${rating.rating_count} reviews)</span>
                    `;
                } else {
                    document.getElementById('modalCourseRating').innerHTML = `
                        <div class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <span>No ratings yet</span>
                    `;
                }
            
                const joinButton = document.getElementById('joinButton');
                const joinButtonText = document.getElementById('joinButtonText');
                const bookmarkButton = document.getElementById('bookmarkButton');
                const bookmarkText = document.getElementById('bookmarkText');
                
                if (isEnrolled) {
                    joinButton.classList.add('disabled');
                    joinButtonText.textContent = 'Already Enrolled';
                    // Change the form action to content.php
                    joinButton.closest('form').setAttribute('action', 'content.php');
                    // Add a hidden input for the course name
                    if (!joinButton.closest('form').querySelector('input[name="course"]')) {
                        const courseInput = document.createElement('input');
                        courseInput.type = 'hidden';
                        courseInput.name = 'course';
                        courseInput.value = title;
                        joinButton.closest('form').appendChild(courseInput);
                    }
                } else {
                    joinButton.classList.remove('disabled');
                    joinButtonText.textContent = 'Join Course';
                    // Ensure the form action is payment.php
                    joinButton.closest('form').setAttribute('action', 'payment.php');
                    // Remove any course name input if it exists
                    const courseInput = joinButton.closest('form').querySelector('input[name="course"]');
                    if (courseInput) {
                        courseInput.remove();
                    }
                }
                
                if (isBookmarked) {
                    bookmarkText.textContent = 'Bookmarked';
                } else {
                    bookmarkText.textContent = 'Bookmark';
                }
                
                modal.style.display = "block";
            });
        });

        // Close modal
        document.querySelector('.close-modal').addEventListener('click', function() {
            document.getElementById('courseModal').style.display = "none";
        });

        // Close when clicking outside modal
        window.addEventListener('click', function(event) {
            if (event.target == document.getElementById('courseModal')) {
                document.getElementById('courseModal').style.display = "none";
            }
            if (event.target == document.getElementById('enrollModal')) {
                closeEnrollModal();
            }
        });

        // Close enrollment modal
        function closeEnrollModal() {
            document.getElementById('enrollModal').style.display = 'none';
        }

        // Show success message
        function showSuccessMessage(message) {
            const successMsg = document.getElementById('successMessage');
            successMsg.textContent = message;
            successMsg.style.display = 'block';
            setTimeout(() => {
                successMsg.style.display = 'none';
            }, 3000);
        }

        // Check for success messages from server
        <?php if (isset($enroll_success) && $enroll_success): ?>
            showSuccessMessage('Successfully enrolled in course!');
        <?php endif; ?>
        
        <?php if (isset($bookmark_success) && $bookmark_success): ?>
            showSuccessMessage('Course bookmarked successfully!');
        <?php endif; ?>
    </script>
</body>
</html>