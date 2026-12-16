<?php
require 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Get course ID from URL
$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$course_id) {
    header("Location: manage_courses.php");
    exit();
}

// Fetch course data
$course = null;
$stmt = $conn->prepare("SELECT * FROM courses WHERE course_id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: manage_courses.php");
    exit();
}

$course = $result->fetch_assoc();

// Handle form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $duration_hours = (int)$_POST['duration_hours'];
    $category_id = (int)$_POST['category_id'];
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    // Handle image upload
    $image_url = $course['image_url']; // Keep existing image by default
    
    if (!empty($_FILES['course_image']['name'])) {
        $target_dir = "../images/courses/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['course_image']['name'], PATHINFO_EXTENSION));
        $file_name = uniqid() . '_' . time() . '.' . $file_extension;
        $target_file = $target_dir . $file_name;
        
        // Check if image file is actual image
        $check = getimagesize($_FILES['course_image']['tmp_name']);
        if ($check !== false) {
            if (move_uploaded_file($_FILES['course_image']['tmp_name'], $target_file)) {
                // Delete old image if it's not the default
                if ($image_url !== 'images/default-course.jpg' && file_exists("../" . $image_url)) {
                    unlink("../" . $image_url);
                }
                $image_url = 'images/courses/' . $file_name;
            } else {
                $error = "Sorry, there was an error uploading your file.";
            }
        } else {
            $error = "File is not an image.";
        }
    }
    
    if (empty($error)) {
        // Update course in database
        $stmt = $conn->prepare("UPDATE courses SET title = ?, description = ?, price = ?, duration_hours = ?, category_id = ?, is_featured = ?, image_url = ? WHERE course_id = ?");
        $stmt->bind_param("ssdiissi", $title, $description, $price, $duration_hours, $category_id, $is_featured, $image_url, $course_id);
        
        if ($stmt->execute()) {
            $success = "Course updated successfully!";
            // Refresh course data
            $stmt = $conn->prepare("SELECT * FROM courses WHERE course_id = ?");
            $stmt->bind_param("i", $course_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $course = $result->fetch_assoc();
        } else {
            $error = "Error updating course: " . $conn->error;
        }
    }
}

// Get categories for dropdown
$categories = [];
try {
    $categories_result = $conn->query("SELECT * FROM categories ORDER BY name");
    if ($categories_result) {
        $categories = $categories_result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    $error = "Error loading categories: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LearnIT - Edit Course</title>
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
    
    .form-container {
      background: white;
      border-radius: 10px;
      padding: 30px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    }
    
    .form-container h2 {
      margin-bottom: 25px;
      color: var(--dark);
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .form-group {
      margin-bottom: 25px;
    }
    
    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 500;
      color: var(--dark);
    }
    
    .form-control {
      width: 100%;
      padding: 12px 15px;
      border: 1px solid #d1d5db;
      border-radius: 5px;
      font-size: 16px;
      transition: border-color 0.3s;
    }
    
    .form-control:focus {
      border-color: var(--primary);
      outline: none;
    }
    
    textarea.form-control {
      min-height: 120px;
      resize: vertical;
    }
    
    .btn-primary {
      background: var(--primary);
      color: white;
      padding: 12px 25px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
      transition: background 0.3s;
    }
    
    .btn-primary:hover {
      background: var(--secondary);
    }
    
    .btn-secondary {
      background: #6c757d;
      color: white;
      padding: 12px 25px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
      text-decoration: none;
      display: inline-block;
      margin-right: 15px;
    }
    
    .btn-secondary:hover {
      background: #5a6268;
    }
    
    .alert {
      padding: 15px;
      border-radius: 5px;
      margin-bottom: 25px;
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
    
    .checkbox-group {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .checkbox-group input[type="checkbox"] {
      width: 18px;
      height: 18px;
    }
    
    .image-preview {
      width: 200px;
      height: 150px;
      border: 2px dashed #d1d5db;
      border-radius: 5px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-top: 10px;
      overflow: hidden;
    }
    
    .image-preview img {
      max-width: 100%;
      max-height: 100%;
      object-fit: cover;
    }
    
    .form-row {
      display: flex;
      gap: 20px;
      margin-bottom: 25px;
    }
    
    .form-col {
      flex: 1;
    }
    
    @media (max-width: 768px) {
      .form-row {
        flex-direction: column;
        gap: 0;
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
    <a href="manage_courses.php" class="nav-item active">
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
      <h1>Edit Course</h1>
      <div class="user-info">
        <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI0MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDI0IDI0IiBmaWxsPSJub25lIiBzdHJva2U9ImN1cnJlbnRDb2xvciIgc3Ryb2tlLXdpZHRoPSIyIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiPjxwYXRoIGQ9Ik0yMCAyMXYtMmE0IDQgMCA0IDAtNC00SDhhNCA0IDAgMCAwLTQgNHYyIj48L3BhdGg+PGNpcmNsZSBjeD0iMTIiIGN5PSI3IiByPSI0Ij48L2NpcmNsZT48L3N2Zz4=" alt="Admin">
        <span>Welcome, <?= htmlspecialchars($_SESSION['admin_name']) ?></span>
        <button class="logout-btn" onclick="location.href='logout.php'">
          <i class="fas fa-sign-out-alt"></i> Logout
        </button>
      </div>
    </div>

    <!-- Success/Error Messages -->
    <?php if (!empty($success)): ?>
      <div class="alert alert-success">
        <?= $success ?>
      </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
      <div class="alert alert-error">
        <?= $error ?>
      </div>
    <?php endif; ?>

    <div class="form-container">
      <h2><i class="fas fa-edit"></i> Edit Course: <?= htmlspecialchars($course['title']) ?></h2>
      
      <form method="POST" enctype="multipart/form-data">
        <div class="form-row">
          <div class="form-col">
            <div class="form-group">
              <label for="title">Course Title *</label>
              <input type="text" id="title" name="title" class="form-control" required 
                     value="<?= htmlspecialchars($course['title']) ?>">
            </div>
          </div>
          
          <div class="form-col">
            <div class="form-group">
              <label for="category_id">Category *</label>
              <select id="category_id" name="category_id" class="form-control" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $category): ?>
                  <option value="<?= $category['category_id'] ?>" 
                          <?= ($course['category_id'] == $category['category_id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($category['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
        
        <div class="form-group">
          <label for="description">Course Description *</label>
          <textarea id="description" name="description" class="form-control" required><?= htmlspecialchars($course['description']) ?></textarea>
        </div>
        
        <div class="form-row">
          <div class="form-col">
            <div class="form-group">
              <label for="price">Price (₹) *</label>
              <input type="number" id="price" name="price" class="form-control" step="0.01" min="0" required 
                     value="<?= htmlspecialchars($course['price']) ?>">
            </div>
          </div>
          
          <div class="form-col">
            <div class="form-group">
              <label for="duration_hours">Duration (hours) *</label>
              <input type="number" id="duration_hours" name="duration_hours" class="form-control" min="1" required 
                     value="<?= htmlspecialchars($course['duration_hours']) ?>">
            </div>
          </div>
        </div>
        
        <div class="form-group">
          <label for="course_image">Course Image</label>
          <input type="file" id="course_image" name="course_image" class="form-control" accept="image/*" onchange="previewImage(event)">
          <div class="image-preview" id="imagePreview">
            <?php if ($course['image_url'] && file_exists("../" . $course['image_url'])): ?>
              <img src="../<?= $course['image_url'] ?>" alt="Current course image">
            <?php else: ?>
              <span>No image available</span>
            <?php endif; ?>
          </div>
          <small>Current: <?= $course['image_url'] ?></small>
        </div>
        
        <div class="form-group">
          <div class="checkbox-group">
            <input type="checkbox" id="is_featured" name="is_featured" value="1" 
                   <?= $course['is_featured'] ? 'checked' : '' ?>>
            <label for="is_featured">Feature this course on homepage</label>
          </div>
        </div>
        
        <div style="display: flex; gap: 15px; margin-top: 30px;">
          <a href="manage_courses.php" class="btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Courses
          </a>
          <button type="submit" class="btn-primary">
            <i class="fas fa-save"></i> Update Course
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function previewImage(event) {
      const preview = document.getElementById('imagePreview');
      const file = event.target.files[0];
      
      if (file) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
          preview.innerHTML = '';
          const img = document.createElement('img');
          img.src = e.target.result;
          preview.appendChild(img);
        }
        
        reader.readAsDataURL(file);
      }
    }
    
    // Basic form validation
    document.querySelector('form').addEventListener('submit', function(e) {
      const title = document.getElementById('title').value.trim();
      const description = document.getElementById('description').value.trim();
      const price = document.getElementById('price').value;
      const duration = document.getElementById('duration_hours').value;
      const category = document.getElementById('category_id').value;
      
      if (!title || !description || !price || !duration || !category) {
        e.preventDefault();
        alert('Please fill in all required fields.');
        return false;
      }
      
      if (price <= 0) {
        e.preventDefault();
        alert('Price must be greater than 0.');
        return false;
      }
      
      if (duration <= 0) {
        e.preventDefault();
        alert('Duration must be greater than 0.');
        return false;
      }
    });
  </script>
</body>
</html>