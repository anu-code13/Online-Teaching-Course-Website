<?php
require '../config.php';

// Get course ID from URL
$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$course_id) {
    header("Location: ../courses.php");
    exit();
}

// Fetch course data with category information
$course = null;
$stmt = $conn->prepare("
    SELECT c.*, cat.name AS category_name, cat.icon AS category_icon 
    FROM courses c 
    LEFT JOIN categories cat ON c.category_id = cat.category_id 
    WHERE c.course_id = ?
");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: ../courses.php");
    exit();
}

$course = $result->fetch_assoc();

// Check if user is logged in (for enrollment status)
$is_enrolled = false;
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

if ($user_id) {
    $enrollment_check = $conn->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
    $enrollment_check->bind_param("ii", $user_id, $course_id);
    $enrollment_check->execute();
    $is_enrolled = $enrollment_check->get_result()->num_rows > 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LearnIT - <?= htmlspecialchars($course['title']) ?></title>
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
      color: #333;
      line-height: 1.6;
    }
    
    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 20px;
    }
    
    .header {
      background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
      color: white;
      padding: 20px 0;
    }
    
    .header-content {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .logo {
      font-size: 24px;
      font-weight: bold;
    }
    
    .back-btn {
      color: white;
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    
    .back-btn:hover {
      text-decoration: underline;
    }
    
    .course-hero {
      background: white;
      border-radius: 10px;
      margin: 20px 0;
      overflow: hidden;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    }
    
    .course-image {
      width: 100%;
      height: 300px;
      object-fit: cover;
    }
    
    .course-info {
      padding: 30px;
    }
    
    .course-title {
      font-size: 2rem;
      margin-bottom: 15px;
      color: var(--dark);
    }
    
    .course-meta {
      display: flex;
      gap: 20px;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }
    
    .meta-item {
      display: flex;
      align-items: center;
      gap: 8px;
      color: #666;
    }
    
    .course-price {
      font-size: 1.5rem;
      color: var(--primary);
      font-weight: bold;
      margin: 15px 0;
    }
    
    .course-description {
      margin: 25px 0;
      line-height: 1.8;
    }
    
    .action-buttons {
      display: flex;
      gap: 15px;
      margin: 30px 0;
      flex-wrap: wrap;
    }
    
    .btn {
      padding: 12px 25px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
      font-weight: 600;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.3s;
    }
    
    .btn-primary {
      background: var(--primary);
      color: white;
    }
    
    .btn-primary:hover {
      background: var(--secondary);
      transform: translateY(-2px);
    }
    
    .btn-secondary {
      background: #6c757d;
      color: white;
    }
    
    .btn-secondary:hover {
      background: #5a6268;
    }
    
    .btn-success {
      background: #10b981;
      color: white;
    }
    
    .btn-success:hover {
      background: #0d966c;
    }
    
    .btn:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }
    
    .course-details {
      background: white;
      border-radius: 10px;
      padding: 30px;
      margin: 20px 0;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    }
    
    .detail-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      margin-top: 20px;
    }
    
    .detail-card {
      background: #f8f9fa;
      padding: 20px;
      border-radius: 8px;
      border-left: 4px solid var(--primary);
    }
    
    .detail-card h4 {
      color: var(--dark);
      margin-bottom: 10px;
    }
    
    .enrollment-badge {
      background: #10b981;
      color: white;
      padding: 8px 15px;
      border-radius: 20px;
      font-size: 14px;
      font-weight: 600;
      display: inline-block;
      margin-left: 15px;
    }
    
    @media (max-width: 768px) {
      .course-title {
        font-size: 1.5rem;
      }
      
      .action-buttons {
        flex-direction: column;
      }
      
      .btn {
        width: 100%;
        justify-content: center;
      }
      
      .course-image {
        height: 200px;
      }
    }
  </style>
</head>
<body>
  <div class="header">
    <div class="header-content">
      <div class="logo">LearnIT</div>
      <a href="courses.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Back to Courses
      </a>
    </div>
  </div>

  <div class="container">
    <div class="course-hero">
      <img src="../<?= htmlspecialchars($course['image_url']) ?>" 
           alt="<?= htmlspecialchars($course['title']) ?>" 
           class="course-image"
           onerror="this.src='../images/default-course.jpg'">
      
      <div class="course-info">
        <h1 class="course-title">
          <?= htmlspecialchars($course['title']) ?>
          <?php if ($is_enrolled): ?>
            <span class="enrollment-badge">Enrolled</span>
          <?php endif; ?>
        </h1>
        
        <div class="course-meta">
          <div class="meta-item">
            <i class="fas fa-tag"></i>
            <span><?= htmlspecialchars($course['category_name'] ?? 'Uncategorized') ?></span>
          </div>
          <div class="meta-item">
            <i class="fas fa-clock"></i>
            <span><?= $course['duration_hours'] ?> hours</span>
          </div>
          <div class="meta-item">
            <i class="fas fa-star"></i>
            <span><?= $course['is_featured'] ? 'Featured Course' : 'Regular Course' ?></span>
          </div>
        </div>
        
        <div class="course-price">₹<?= number_format($course['price'], 2) ?></div>
        
        <div class="course-description">
          <?= nl2br(htmlspecialchars($course['description'])) ?>
        </div>
        
        <div class="action-buttons">
          <?php if ($is_enrolled): ?>
            <a href="../learning.php?course_id=<?= $course_id ?>" class="btn btn-success">
              <i class="fas fa-play"></i> Continue Learning
            </a>
          <?php else: ?>
            <a href="../payment.php?course_id=<?= $course_id ?>" class="btn btn-primary">
              <i class="fas fa-shopping-cart"></i> Enroll Now
            </a>
          <?php endif; ?>
          
          <form method="GET" action="../courses.php" style="display: inline;">
            <input type="hidden" name="bookmark" value="<?= $course_id ?>">
            <button type="submit" class="btn btn-secondary">
              <i class="fas fa-bookmark"></i> Bookmark
            </button>
          </form>
        </div>
      </div>
    </div>
    
    <div class="course-details">
      <h2>Course Details</h2>
      
      <div class="detail-grid">
        <div class="detail-card">
          <h4><i class="fas fa-graduation-cap"></i> What You'll Learn</h4>
          <p>Master the fundamentals and advanced concepts of this comprehensive course designed for all skill levels.</p>
        </div>
        
        <div class="detail-card">
          <h4><i class="fas fa-certificate"></i> Certificate</h4>
          <p>Receive a certificate of completion upon finishing all course modules and assessments.</p>
        </div>
        
        <div class="detail-card">
          <h4><i class="fas fa-infinity"></i> Lifetime Access</h4>
          <p>Get lifetime access to all course materials, including future updates and additional content.</p>
        </div>
        
        <div class="detail-card">
          <h4><i class="fas fa-support"></i> Support</h4>
          <p>24/7 support from our team of instructors and access to our community of learners.</p>
        </div>
      </div>
    </div>
    
    <div class="course-details">
      <h2>Course Curriculum</h2>
      <p>This course includes <?= $course['duration_hours'] ?> hours of comprehensive content covering:</p>
      
      <ul style="margin: 15px 0 15px 20px; line-height: 1.8;">
        <li>Introduction to core concepts</li>
        <li>Hands-on practical exercises</li>
        <li>Real-world projects and case studies</li>
        <li>Quizzes and assessments</li>
        <li>Advanced techniques and best practices</li>
      </ul>
      
      <p><strong>Prerequisites:</strong> Basic computer skills and enthusiasm to learn!</p>
    </div>
  </div>

  <script>
    // Add interactive elements if needed
    document.addEventListener('DOMContentLoaded', function() {
      // You can add JavaScript functionality here
      console.log('Course preview page loaded');
    });
  </script>
</body>
</html>