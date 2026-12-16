<?php
// manage_videos.php - Add this to your admin navigation
require 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Handle adding new video
if (isset($_POST['add_video'])) {
    $course_id = (int)$_POST['course_id'];
    $title = $conn->real_escape_string($_POST['title']);
    $youtube_id = $conn->real_escape_string($_POST['youtube_id']);
    $sort_order = (int)$_POST['sort_order'];
    
    $stmt = $conn->prepare("INSERT INTO videos (course_id, title, youtube_id, sort_order) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("issi", $course_id, $title, $youtube_id, $sort_order);
    
    if ($stmt->execute()) {
        $success_message = "Video added successfully!";
    } else {
        $error_message = "Error adding video: " . $conn->error;
    }
}

// Handle deleting video - FIXED: Delete by id instead of youtube_id
if (isset($_GET['delete_video'])) {
    $video_id = (int)$_GET['delete_video'];
    
    $delete_sql = "DELETE FROM videos WHERE id = $video_id";
    if ($conn->query($delete_sql)) {
        $success_message = "Video deleted successfully!";
    } else {
        $error_message = "Error deleting video: " . $conn->error;
    }
}

// Get all courses for dropdown
$courses_result = $conn->query("SELECT course_id, title FROM courses ORDER BY title");

// Get all videos with course names
$videos_result = $conn->query("
    SELECT v.*, c.title as course_name 
    FROM videos v 
    LEFT JOIN courses c ON v.course_id = c.course_id 
    ORDER BY c.title, v.sort_order
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Videos - LearnIT Admin</title>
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
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            background: var(--dark);
            color: white;
            height: 100vh;
            position: fixed;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .nav-item {
            display: block;
            padding: 15px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        
        .nav-item:hover, .nav-item.active {
            background: rgba(255,255,255,0.1);
            border-left: 4px solid var(--primary);
        }
        
        .nav-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .main {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
        }
        
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-info img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            background: #ddd;
        }
        
        .logout-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .logout-btn:hover {
            background: var(--secondary);
        }
        
        .container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        h1 {
            margin-bottom: 20px;
            color: var(--dark);
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #d1d5db;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-right: 10px;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-danger {
            background: var(--accent);
            color: white;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        th {
            background: #f9fafb;
            font-weight: 600;
        }
        
        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>

  <!-- Sidebar Navigation -->
  <div class="sidebar">
    <div class="sidebar-header">
      <h2><i class="fas fa-graduation-cap"></i> LearnIT Admin</h2>
    </div>
    <a href="admin_dashboard.php" class="nav-item">
      <i class="fas fa-tachometer-alt"></i> Dashboard
    </a>
    <a href="manage_courses.php" class="nav-item">
      <i class="fas fa-book"></i> Manage Courses
    </a>
    <a href="manage_categories.php" class="nav-item">
      <i class="fas fa-tags"></i> Categories
    </a>
    <a href="students.php" class="nav-item">
      <i class="fas fa-users"></i> Students
    </a>
    <a href="enrollments.php" class="nav-item">
      <i class="fas fa-clipboard-list"></i> Enrollments
    </a>
    <a href="manage_videos.php" class="nav-item">
      <i class="fas fa-video"></i> Manage Videos
    </a>
  </div>

  <!-- Main Content -->
  <div class="main">
    <div class="topbar">
      <h1>Manage Course Videos</h1>
      <div class="user-info">
        <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI0MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDI0IDI0IiBmaWxsPSJub25lIiBzdHJva2U9ImN1cnJlbnRDb2xvciIgc3Ryb2tlLXdpZHRoPSIyIiBc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIj48cGF0aCBkPSJNMjAgMjF2LTJhNCA0IDAgMCAwLTQtNEg4YTQgNCAwIDAgMC00IDR2MiI+PC9wYXRoPjxjaXJjbGUgY3g9IjEyIiBjeT0iNyIgcj0iNCI+PC9jaXJjbGU+PC9zdmc+" alt="Admin">
        <span>Welcome, <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></span>
        <button class="logout-btn" onclick="location.href='logout.php'">
          <i class="fas fa-sign-out-alt"></i> Logout
        </button>
      </div>
    </div>

    <!-- Success/Error Messages -->
    <?php if (isset($success_message)): ?>
      <div class="alert alert-success"><?= $success_message ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
      <div class="alert alert-error"><?= $error_message ?></div>
    <?php endif; ?>

    <div class="container">
        <h2>Add New Video</h2>
        <form method="POST">
            <div class="form-group">
                <label for="course_id">Course</label>
                <select name="course_id" id="course_id" required>
                    <option value="">Select a Course</option>
                    <?php if ($courses_result && $courses_result->num_rows > 0): ?>
                        <?php while ($course = $courses_result->fetch_assoc()): ?>
                            <option value="<?= $course['course_id'] ?>"><?= htmlspecialchars($course['title']) ?></option>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <option value="">No courses available</option>
                    <?php endif; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="title">Video Title</label>
                <input type="text" name="title" id="title" required>
            </div>
            
            <div class="form-group">
                <label for="youtube_id">YouTube Video ID</label>
                <input type="text" name="youtube_id" id="youtube_id" required placeholder="e.g., YYXdXT2l-Gg">
                <small>Just the video ID, not the full URL</small>
            </div>
            
            <div class="form-group">
                <label for="sort_order">Sort Order</label>
                <input type="number" name="sort_order" id="sort_order" value="1" min="1" required>
            </div>
            
            <button type="submit" name="add_video" class="btn btn-primary">Add Video</button>
        </form>
    </div>

    <div class="container">
        <h2>Existing Videos</h2>
        <?php if ($videos_result && $videos_result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Video Title</th>
                        <th>Video ID</th>
                        <th>Order</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($video = $videos_result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($video['course_name']) ?></td>
                            <td><?= htmlspecialchars($video['title']) ?></td>
                            <td><?= htmlspecialchars($video['youtube_id']) ?></td>
                            <td><?= $video['sort_order'] ?></td>
                            <td class="action-buttons">
                                <a href="?delete_video=<?= $video['id'] ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this video?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No videos found. Add some videos using the form above.</p>
        <?php endif; ?>
        
        <div style="margin-top: 20px;">
            <a href="admin_dashboard.php" class="btn btn-primary">Back to Dashboard</a>
            <a href="enrollments.php" class="btn btn-primary">View Enrollments</a>
        </div>
    </div>
  </div>

  <script>
    // Simple form validation
    document.querySelector('form').addEventListener('submit', function(e) {
        const courseId = document.getElementById('course_id').value;
        const title = document.getElementById('title').value.trim();
        const youtubeId = document.getElementById('youtube_id').value.trim();
        
        if (!courseId || !title || !youtubeId) {
            e.preventDefault();
            alert('Please fill all required fields.');
        }
    });
  </script>
</body>
</html>