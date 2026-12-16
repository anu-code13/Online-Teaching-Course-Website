<?php
require 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Handle category deletion
if (isset($_GET['delete_id'])) {
    $category_id = (int)$_GET['delete_id'];
    
    // Check if category has courses
    $check_sql = "SELECT COUNT(*) as course_count FROM courses WHERE category_id = $category_id";
    $result = $conn->query($check_sql);
    $course_count = $result->fetch_assoc()['course_count'];
    
    if ($course_count > 0) {
        $error_message = "Cannot delete category. It has $course_count courses assigned to it.";
    } else {
        $delete_sql = "DELETE FROM categories WHERE category_id = $category_id";
        if ($conn->query($delete_sql)) {
            $success_message = "Category deleted successfully!";
        } else {
            $error_message = "Error deleting category: " . $conn->error;
        }
    }
}

// Handle category status (if you add an active/inactive field later)
if (isset($_GET['toggle_status'])) {
    $category_id = (int)$_GET['toggle_status'];
    // This would toggle an 'active' field if you add one to your categories table
}

// Handle add/edit category form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description'] ?? '');
    $icon = trim($_POST['icon'] ?? 'fa-tag');
    $color = trim($_POST['color'] ?? '#6c63ff');
    
    if (empty($name)) {
        $error_message = "Category name is required!";
    } else {
        if (isset($_POST['category_id']) && !empty($_POST['category_id'])) {
            // Update existing category
            $category_id = (int)$_POST['category_id'];
            $stmt = $conn->prepare("UPDATE categories SET name = ?, description = ?, icon = ?, color = ? WHERE category_id = ?");
            $stmt->bind_param("ssssi", $name, $description, $icon, $color, $category_id);
            
            if ($stmt->execute()) {
                $success_message = "Category updated successfully!";
            } else {
                $error_message = "Error updating category: " . $conn->error;
            }
        } else {
            // Add new category
            $stmt = $conn->prepare("INSERT INTO categories (name, description, icon, color) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $description, $icon, $color);
            
            if ($stmt->execute()) {
                $success_message = "Category added successfully!";
                // Clear form
                $_POST = array();
            } else {
                $error_message = "Error adding category: " . $conn->error;
            }
        }
    }
}

// Get category for editing if ID is provided
$edit_category = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $result = $conn->query("SELECT * FROM categories WHERE category_id = $edit_id");
    if ($result->num_rows > 0) {
        $edit_category = $result->fetch_assoc();
    }
}

// Get all categories
$categories = [];
try {
    $categories_result = $conn->query("
        SELECT c.*, COUNT(co.course_id) as course_count 
        FROM categories c 
        LEFT JOIN courses co ON c.category_id = co.category_id 
        GROUP BY c.category_id 
        ORDER BY c.name
    ");
    
    if ($categories_result) {
        $categories = $categories_result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    $error_message = "Error fetching categories: " . $e->getMessage();
}

// Common FontAwesome icons for categories
$common_icons = [
    'fa-code', 'fa-laptop-code', 'fa-paint-brush', 'fa-palette', 
    'fa-chart-line', 'fa-chart-bar', 'fa-database', 'fa-server',
    'fa-mobile-alt', 'fa-globe', 'fa-cloud', 'fa-shield-alt',
    'fa-lock', 'fa-network-wired', 'fa-brain', 'fa-robot',
    'fa-gamepad', 'fa-video', 'fa-music', 'fa-book',
    'fa-graduation-cap', 'fa-briefcase', 'fa-dollar-sign', 'fa-users'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LearnIT - Manage Categories</title>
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
    
    .table-container {
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      margin-bottom: 20px;
    }
    
    .table-container h2 {
      margin-bottom: 15px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    
    table {
      width: 100%;
      border-collapse: collapse;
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
    
    .action-btn {
      padding: 6px 12px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      margin-right: 5px;
      font-size: 12px;
      transition: opacity 0.3s;
    }
    
    .action-btn:hover {
      opacity: 0.8;
    }
    
    .edit-btn {
      background: var(--primary);
      color: white;
    }
    
    .delete-btn {
      background: var(--accent);
      color: white;
    }
    
    .btn-primary {
      background: var(--primary);
      color: white;
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
    }
    
    .btn-primary:hover {
      background: var(--secondary);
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
    
    .form-container {
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      margin-bottom: 20px;
    }
    
    .form-container h3 {
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .form-group {
      margin-bottom: 20px;
    }
    
    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 500;
    }
    
    .form-control {
      width: 100%;
      padding: 10px 15px;
      border: 1px solid #d1d5db;
      border-radius: 5px;
      font-size: 16px;
    }
    
    .form-control:focus {
      border-color: var(--primary);
      outline: none;
    }
    
    textarea.form-control {
      min-height: 100px;
      resize: vertical;
    }
    
    .form-row {
      display: flex;
      gap: 20px;
    }
    
    .form-col {
      flex: 1;
    }
    
    .category-icon-preview {
      width: 60px;
      height: 60px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      margin-top: 10px;
    }
    
    .icon-options {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(40px, 1fr));
      gap: 10px;
      margin-top: 10px;
      max-height: 150px;
      overflow-y: auto;
      padding: 10px;
      border: 1px solid #e5e7eb;
      border-radius: 5px;
    }
    
    .icon-option {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 5px;
      cursor: pointer;
      transition: all 0.3s;
      font-size: 18px;
    }
    
    .icon-option:hover {
      background: #f3f4f6;
      transform: scale(1.1);
    }
    
    .icon-option.selected {
      background: var(--primary);
      color: white;
    }
    
    .color-options {
      display: flex;
      gap: 10px;
      margin-top: 10px;
      flex-wrap: wrap;
    }
    
    .color-option {
      width: 30px;
      height: 30px;
      border-radius: 50%;
      cursor: pointer;
      transition: all 0.3s;
      border: 2px solid transparent;
    }
    
    .color-option:hover {
      transform: scale(1.1);
    }
    
    .color-option.selected {
      border-color: #333;
      transform: scale(1.1);
    }
    
    .category-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 12px;
      border-radius: 20px;
      font-weight: 500;
    }
    
    .course-count {
      background: #e5e7eb;
      color: #4b5563;
      padding: 2px 8px;
      border-radius: 10px;
      font-size: 12px;
    }
    
    @media (max-width: 768px) {
      .form-row {
        flex-direction: column;
        gap: 0;
      }
    }
    
    .modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.5);
      z-index: 1000;
      justify-content: center;
      align-items: center;
    }
    
    .modal-content {
      background: white;
      border-radius: 10px;
      width: 400px;
      max-width: 90%;
      padding: 20px;
    }
    
    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }
    
    .close {
      font-size: 24px;
      cursor: pointer;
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
    <a href="manage_categories.php" class="nav-item active">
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
      <h1>Manage Categories</h1>
      <div class="user-info">
        <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRo=" alt="Admin">
        <span>Welcome, <?= htmlspecialchars($_SESSION['admin_name']) ?></span>
        <button class="logout-btn" onclick="location.href='logout.php'">
          <i class="fas fa-sign-out-alt"></i> Logout
        </button>
      </div>
    </div>

    <!-- Success/Error Messages -->
    <?php if (isset($success_message)): ?>
      <div class="alert alert-success">
        <?= $success_message ?>
      </div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
      <div class="alert alert-error">
        <?= $error_message ?>
      </div>
    <?php endif; ?>

    <!-- Add/Edit Category Form -->
    <div class="form-container">
      <h3>
        <i class="fas fa-<?= $edit_category ? 'edit' : 'plus' ?>"></i>
        <?= $edit_category ? 'Edit Category' : 'Add New Category' ?>
      </h3>
      
      <form method="POST" action="">
        <?php if ($edit_category): ?>
          <input type="hidden" name="category_id" value="<?= $edit_category['category_id'] ?>">
        <?php endif; ?>
        
        <div class="form-row">
          <div class="form-col">
            <div class="form-group">
              <label for="name">Category Name *</label>
              <input type="text" id="name" name="name" class="form-control" required 
                     value="<?= htmlspecialchars($edit_category['name'] ?? $_POST['name'] ?? '') ?>">
            </div>
          </div>
          
          <div class="form-col">
            <div class="form-group">
              <label for="color">Color</label>
              <input type="text" id="color" name="color" class="form-control" 
                     value="<?= htmlspecialchars($edit_category['color'] ?? $_POST['color'] ?? '#6c63ff') ?>">
              
              <div class="color-options">
                <div class="color-option" style="background: #6c63ff;" data-color="#6c63ff"></div>
                <div class="color-option" style="background: #4d44db;" data-color="#4d44db"></div>
                <div class="color-option" style="background: #ff6584;" data-color="#ff6584"></div>
                <div class="color-option" style="background: #10b981;" data-color="#10b981"></div>
                <div class="color-option" style="background: #f59e0b;" data-color="#f59e0b"></div>
                <div class="color-option" style="background: #ef4444;" data-color="#ef4444"></div>
                <div class="color-option" style="background: #8b5cf6;" data-color="#8b5cf6"></div>
                <div class="color-option" style="background: #06b6d4;" data-color="#06b6d4"></div>
              </div>
            </div>
          </div>
        </div>
        
        <div class="form-group">
          <label for="description">Description</label>
          <textarea id="description" name="description" class="form-control"><?= htmlspecialchars(($edit_category['description'] ?? $_POST['description'] ?? '') ?: '') ?></textarea>
        </div>
        
        <div class="form-group">
          <label for="icon">Icon</label>
          <input type="text" id="icon" name="icon" class="form-control" 
                 value="<?= htmlspecialchars($edit_category['icon'] ?? $_POST['icon'] ?? 'fa-tag') ?>">
          
          <div class="icon-options">
            <?php foreach ($common_icons as $icon): ?>
              <div class="icon-option" data-icon="<?= $icon ?>">
                <i class="fas <?= $icon ?>"></i>
              </div>
            <?php endforeach; ?>
          </div>
          
          <div class="category-icon-preview" id="iconPreview" 
               style="background: <?= htmlspecialchars($edit_category['color'] ?? $_POST['color'] ?? '#6c63ff') ?>; color: white;">
            <i class="fas <?= htmlspecialchars($edit_category['icon'] ?? $_POST['icon'] ?? 'fa-tag') ?>"></i>
          </div>
        </div>
        
        <div style="display: flex; gap: 15px;">
          <?php if ($edit_category): ?>
            <a href="manage_categories.php" class="btn-secondary" style="background: #6c757d; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none;">
              Cancel Edit
            </a>
          <?php endif; ?>
          <button type="submit" class="btn-primary">
            <i class="fas fa-save"></i> <?= $edit_category ? 'Update Category' : 'Add Category' ?>
          </button>
        </div>
      </form>
    </div>

    <!-- Categories Table -->
    <div class="table-container">
      <h2>
        <span><i class="fas fa-tags"></i> All Categories</span>
        <span class="course-count"><?= count($categories) ?> categories</span>
      </h2>
      
      <table>
        <thead>
          <tr>
            <th>Category</th>
            <th>Description</th>
            <th>Courses</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($categories)): ?>
            <?php foreach ($categories as $category): ?>
              <tr>
                <td>
                  <div class="category-badge" style="background: <?= $category['color'] ?>20; color: <?= $category['color'] ?>;">
                    <i class="fas <?= $category['icon'] ?>"></i>
                    <?= htmlspecialchars($category['name']) ?>
                  </div>
                </td>
                <td><?= htmlspecialchars(($category['description'] ?? '') ?: 'No description') ?></td>
                <td>
                  <span class="course-count"><?= $category['course_count'] ?> courses</span>
                </td>
                <td>
                  <a href="manage_categories.php?edit_id=<?= $category['category_id'] ?>" class="action-btn edit-btn">
                    <i class="fas fa-edit"></i> Edit
                  </a>
                  <button class="action-btn delete-btn" onclick="confirmDelete(<?= $category['category_id'] ?>)">
                    <i class="fas fa-trash"></i> Delete
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="4" style="text-align: center; padding: 20px;">
                No categories found. <a href="#" onclick="document.getElementById('name').focus(); return false;">Add your first category</a>.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div id="deleteModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Confirm Delete</h3>
        <span class="close" onclick="closeModal('deleteModal')">&times;</span>
      </div>
      <p>Are you sure you want to delete this category? This action cannot be undone.</p>
      <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
        <button class="logout-btn" onclick="closeModal('deleteModal')">Cancel</button>
        <a href="#" id="confirmDeleteBtn" class="action-btn delete-btn">Delete</a>
      </div>
    </div>
  </div>

  <script>
    // Set up color options
    document.querySelectorAll('.color-option').forEach(option => {
      option.addEventListener('click', function() {
        document.querySelectorAll('.color-option').forEach(opt => opt.classList.remove('selected'));
        this.classList.add('selected');
        document.getElementById('color').value = this.dataset.color;
        updatePreview();
      });
      
      // Select the current color if it matches
      if (option.dataset.color === document.getElementById('color').value) {
        option.classList.add('selected');
      }
    });
    
    // Set up icon options
    document.querySelectorAll('.icon-option').forEach(option => {
      option.addEventListener('click', function() {
        document.querySelectorAll('.icon-option').forEach(opt => opt.classList.remove('selected'));
        this.classList.add('selected');
        document.getElementById('icon').value = this.dataset.icon;
        updatePreview();
      });
      
      // Select the current icon if it matches
      if (option.dataset.icon === document.getElementById('icon').value) {
        option.classList.add('selected');
      }
    });
    
    // Update preview when inputs change
    document.getElementById('color').addEventListener('input', updatePreview);
    document.getElementById('icon').addEventListener('input', updatePreview);
    
    function updatePreview() {
      const color = document.getElementById('color').value;
      const icon = document.getElementById('icon').value;
      const preview = document.getElementById('iconPreview');
      
      preview.style.background = color;
      preview.innerHTML = `<i class="fas ${icon}"></i>`;
    }
    
    // Delete confirmation
    function confirmDelete(categoryId) {
      document.getElementById('confirmDeleteBtn').href = `manage_categories.php?delete_id=${categoryId}`;
      document.getElementById('deleteModal').style.display = 'flex';
    }
    
    function closeModal(modalId) {
      document.getElementById(modalId).style.display = 'none';
    }
    
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
      if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
      }
    });
    
    // Initialize preview
    updatePreview();
  </script>
</body>
</html>