<?php
session_start();

// Check if user is logged in
$is_logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LearnIT - Home</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f8fafc;
            color: #2d3748;
            line-height: 1.6;
        }

        /* Header Styles */
        .header {
            background: linear-gradient(120deg, #6366f1, #8b5cf6);
            color: white;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .logo {
            display: flex;
            align-items: center;
        }

        .logo h1 {
            font-size: 28px;
            font-weight: 700;
            margin-left: 10px;
        }

        .logo i {
            font-size: 32px;
        }

        .nav-container {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .nav-menu {
            display: flex;
            list-style: none;
        }

        .nav-item {
            margin: 0 12px;
        }

        .nav-item a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            padding: 8px 12px;
            border-radius: 6px;
        }

        .nav-item a:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        .nav-item a.active {
            background: rgba(255, 255, 255, 0.2);
        }

        .nav-icons {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-icon {
            color: white;
            font-size: 20px;
            transition: all 0.3s;
            padding: 8px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
        }

        .nav-icon:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }

        .icon-button {
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            color: #6366f1;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            text-decoration: none;
            font-weight: 600;
            transition: all ;
            box-shadow: 0 4px 10px rgba(99, 102, 241, 0.3);
        }

        .icon-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(99, 102, 241, 0.4);
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-4.0.3&auto=format&fit=crop&w=1600&q=80') no-repeat center center;
            background-size: cover;
            padding: 100px 40px;
            text-align: center;
            color: white;
        }

        .hero-content {
            max-width: 800px;
            margin: 0 auto;
        }

        .hero h2 {
            font-size: 42px;
            margin-bottom: 20px;
            color: white;
            font-weight: 700;
            text-shadow: 1px px 3px rgba(0, 0, 0, 0.5);
        }

        .hero p {
            font-size: 18px;
            margin-bottom: 30px;
            color: #e2e8f0;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
        }

        .cta-button {
            background: linear-gradient(120deg, #6366f1, #8b5cf6);
            color: white;
            padding: 15px 35px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            font-size: 18px;
            display: inline-block;
            transition: all 0.3s;
            box-shadow: 0 6px 15px rgba(99, 102, 241, 4);
        }

        .cta-button:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(99, 102, 241, 0.5);
        }

        /* Features Section */
        .features {
            padding: 80px 40px;
            background: white;
        }

        .section-title {
            text-align: center;
            font-size: 36px;
            margin-bottom: 60px;
            color: #4c1d95;
            font-weight: 700;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .feature-card {
            background: #f8fafc;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(99, 102, 241, 0.15);
        }

        .feature-card i {
            font-size: 48px;
            color: #6366f1;
            margin-bottom: 20px;
        }

        .feature-card h3 {
            font-size: 22px;
            margin-bottom: 15px;
            color: #4c1d95;
        }

        .feature-card p {
            color: #64748b;
        }

        /* Courses Section */
        .courses {
            padding: 80px 40px;
            background: #f1f5f9;
        }

        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .course-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .course-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(99, 102, 241, 0.15);
        }

        .course-image {
            height: 200px;
            background: linear-gradient(120deg, #6366f1, #8b5cf6);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            font-weight: 600;
        }

        .course-content {
            padding: 25px;
        }

        .course-content h3 {
            font-size: 20px;
            margin-bottom: 15px;
            color: #4c1d95;
        }

        .course-content p {
            color: #64748b;
            margin-bottom: 20px;
        }

        .course-meta {
            display: flex;
            justify-content: space-between;
            color: #94a3b8;
            font-size: 14px;
        }

        /* Testimonials */
        .testimonials {
            padding: 80px 40px;
            background: white;
            text-align: center;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .testimonial-card {
            background: #f8fafc;
            padding: 30px;
            border-radius: 15px;
            text-align: left;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .testimonial-text {
            font-style: italic;
            margin-bottom: 20px;
            color: #475569;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
        }

        .author-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #6366f1;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            margin-right: 15px;
        }

        .author-info h4 {
            color: #4c1d95;
            margin-bottom: 5px;
        }

        .author-info p {
            color: #64748b;
            font-size: 14px;
        }

        /* Footer */
        .footer {
            background: #1e293b;
            color: white;
            padding: 60px 40px 30px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto 40px;
        }

        .footer-column h3 {
            font-size: 20px;
            margin-bottom: 20px;
            color: #8b5cf6;
        }

        .footer-column ul {
            list-style: none;
        }

        .footer-column ul li {
            margin-bottom: 12px;
        }

        .footer-column ul li a {
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.3s;
        }

        .footer-column ul li a:hover {
            color: #8b5cf6;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid #334155;
            color: #94a3b8;
            font-size: 14px;
        }

        /* Responsive Styles */
        @media (max-width: 992px) {
            .header {
                flex-direction: column;
                padding: 15px 20px;
            }
            
            .nav-container {
                flex-direction: column;
                gap: 15px;
                width: 100%;
                margin-top: 15px;
            }
            
            .nav-menu {
                order: 2;
                margin-top: 15px;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .nav-icons {
                order: 1;
                justify-content: center;
                width: 100%;
            }
            
            .nav-item {
                margin: 5px;
            }
        }
        
        @media (max-width: 768px) {
            .hero {
                padding: 60px 20px;
            }
            
            .hero h2 {
                font-size: 32px;
            }
            
            .features, .courses, .testimonials {
                padding: 60px 20px;
            }
        }
        .notification-toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(120deg, #4ade80, #22c55e);
            color: white;
            padding: 15px 25px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.5s ease, fadeOut 0.5s ease 2.5s forwards;
        }

        @keyframes slideIn {
            from { transform: translateX(100px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; visibility: hidden; }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">
            <i class="fas fa-graduation-cap"></i>
            <h1>LearnIT</h1>
        </div>
        
        <div class="nav-container">
            <ul class="nav-menu">
                <li class="nav-item"><a href="courses.php">Courses</a></li>
                <?php if ($is_logged_in): ?>
                    <li class="nav-item"><a href="user-dashboard.php">Dashboard</a></li>
                <?php endif; ?>
                <li class="nav-item"><a href="aboutus.php">About Us</a></li>
                <li class="nav-item"><a href="contactus.php">Contact Us</a></li>
                <li class="nav-item"><a href="settings.php">Setting</a></li>
            </ul>

            <div class="nav-icons">
                <?php if ($is_logged_in): ?>
                    <!-- Logged in state - Show user icons -->
                    <a href="profile.php" title="Profile" class="nav-icon">
                        <i class="fas fa-user-circle"></i>
                    </a>
                    
                    <!-- Logout icon - Only shown when user is logged in -->
                    <a href="logout.php" title="Logout" class="nav-icon">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                    
                <?php else: ?>
                    <!-- Logged out state - Show user login icon and admin login icon -->
                    <a href="login.php" title="User Login" class="nav-icon">
                        <i class="fas fa-user"></i>
                    </a>
                    <a href="register.php" title="User Register" class="nav-icon">
                        <i class="fas fa-user-plus"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h2>Level Up Your Skills with LearnIT</h2>
            <p>Discover thousands of courses and gain valuable skills for your career advancement. Start your learning journey today!</p>
            <a href="<?php echo $is_logged_in ? 'courses.php' : 'register.php'; ?>" class="cta-button">
                <?php echo $is_logged_in ? 'Explore Courses' : 'Get Started'; ?>
            </a>
        </div>
    </section>

    <!-- Courses Section -->
    <section class="courses">
        <h2 class="section-title">Popular Courses</h2>
        <div class="courses-grid">
            <div class="course-card">
                <div class="course-image">JavaScript</div>
                <div class="course-content">
                    <h3>JavaScript for Beginners</h3>
                    <p>Learn JS from scratch and build your own web apps. Perfect for those starting their programming journey.</p>
                    <div class="course-meta">
                        <span>⭐ 4.8 (120 reviews)</span>
                        <span>🕒 12 hours</span>
                    </div>
                </div>
            </div>
            
            <div class="course-card">
                <div class="course-image"><a href="courses.php" >UI/UX Design</a></div>
                <div class="course-content">
                    <h3>UI/UX Fundamentals</h3>
                    <p>Master the art of creating beautiful user interfaces. Learn design principles and practical techniques.</p>
                    <div class="course-meta">
                        <span>⭐ 4.9 (95 reviews)</span>
                        <span>🕒 15 hours</span>
                    </div>
                </div>
            </div>
            
            <div class="course-card">
                <div class="course-image">Digital Marketing</div>
                <div class="course-content">
                    <h3>Digital Marketing Basics</h3>
                    <p>Boost your brand's reach and online presence. Learn SEO, social media marketing, and more.</p>
                    <div class="course-meta">
                        <span>⭐ 4.7 (85 reviews)</span>
                        <span>🕒 10 hours</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <h2 class="section-title">Why Choose LearnIT</h2>
        <div class="features-grid">
            <div class="feature-card">
                <i class="fas fa-laptop-code"></i>
                <h3>Quality Content</h3>
                <p>Access well-structured courses with up-to-date information and practical knowledge.</p>
            </div>
            
            <div class="feature-card">
                <i class="fas fa-certificate"></i>
                <h3>Certification</h3>
                <p>Earn valuable certificates to showcase your skills to employers.</p>
            </div>
            
            <div class="feature-card">
                <i class="fas fa-clock"></i>
                <h3>Learn at Your Pace</h3>
                <p>Study whenever and wherever you want with our flexible learning platform.</p>
            </div>
        </div>
    </section>


    <!-- Footer -->
    <footer class="footer">
        <div class="footer-grid">
            <div class="footer-column">
                <h3>LearnIT</h3>
                <p>Empowering students to reach their full potential through quality education.</p>
            </div>
            
            <div class="footer-column">
                <h3>Categories</h3>
                <ul>
                    <li><a href="#">Programming</a></li>
                    <li><a href="#">Design</a></li>
                    <li><a href="#">Business</a></li>
                    <li><a href="#">Marketing</a></li>
                </ul>
            </div>
            
        </div>
        
        <div class="footer-bottom">
            <p>&copy; 2023 LearnIT. All rights reserved.</p>
        </div>
    </footer>
</body>
</html> 