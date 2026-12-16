<?php
require 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Pagination settings
$courses_per_page = 5;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) $current_page = 1;

// Handle filter parameters
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Build base query with filters
$query = "
    SELECT c.*, cat.name AS category_name 
    FROM courses c 
    LEFT JOIN categories cat ON c.category_id = cat.category_id 
    WHERE 1=1
";

$count_query = "SELECT COUNT(*) as total FROM courses c WHERE 1=1";

if (!empty($category_filter)) {
    $query .= " AND c.category_id = $category_filter";
    $count_query .= " AND c.category_id = $category_filter";
}

if ($status_filter === 'featured') {
    $query .= " AND c.is_featured = 1";
    $count_query .= " AND c.is_featured = 1";
} elseif ($status_filter === 'regular') {
    $query .= " AND c.is_featured = 0";
    $count_query .= " AND c.is_featured = 0";
}

// Get total number of courses
$total_courses = 0;
$count_result = $conn->query($count_query);
if ($count_result) {
    $total_courses = $count_result->fetch_assoc()['total'];
}

// Calculate total pages
$total_pages = ceil($total_courses / $courses_per_page);
if ($current_page > $total_pages && $total_pages > 0) {
    $current_page = $total_pages;
}

// Calculate offset
$offset = ($current_page - 1) * $courses_per_page;

$query .= " ORDER BY c.created_at DESC LIMIT $courses_per_page OFFSET $offset";

// Handle course deletion
if (isset($_GET['delete_id'])) {
    $course_id = (int)$_GET['delete_id'];
    $delete_sql = "DELETE FROM courses WHERE course_id = $course_id";
    if ($conn->query($delete_sql)) {
        $success_message = "Course deleted successfully!";
        // Refresh page to update the list
        header("Location: manage_courses.php?page=" . $current_page);
        exit();
    } else {
        $error_message = "Error deleting course: " . $conn->error;
    }
}

// Handle course status toggle
if (isset($_GET['toggle_status'])) {
    $course_id = (int)$_GET['toggle_status'];
    
    // Get current status
    $status_sql = "SELECT is_featured FROM courses WHERE course_id = $course_id";
    $result = $conn->query($status_sql);
    
    if ($result->num_rows > 0) {
        $course = $result->fetch_assoc();
        $new_status = $course['is_featured'] ? 0 : 1;
        
        $update_sql = "UPDATE courses SET is_featured = $new_status WHERE course_id = $course_id";
        if ($conn->query($update_sql)) {
            $success_message = "Course status updated successfully!";
            // Refresh page to update the list
            header("Location: manage_courses.php?page=" . $current_page);
            exit();
        } else {
            $error_message = "Error updating course status: " . $conn->error;
        }
    }
}

// Get courses with pagination and filters
$courses = [];
try {
    $courses_result = $conn->query($query);
    
    if ($courses_result) {
        $courses = $courses_result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    $error_message = "Error fetching courses: " . $e->getMessage();
}

// Get categories for dropdown
$categories = [];
try {
    $categories_result = $conn->query("SELECT * FROM categories ORDER BY name");
    if ($categories_result) {
        $categories = $categories_result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    // Silently fail - categories dropdown will be empty
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LearnIT - Manage Courses</title>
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
    
    .status-badge {
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
    }
    
    .status-active {
      background: #d1fae5;
      color: #065f46;
    }
    
    .status-inactive {
      background: #fee2e2;
      color: #b91c1c;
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
    
    .feature-btn {
      background: #f59e0b;
      color: white;
    }
    
    .view-btn {
      background: #10b981;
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
    
    .search-filter {
      display: flex;
      justify-content: space-between;
      margin-bottom: 20px;
      gap: 15px;
    }
    
    .search-box {
      flex: 1;
    }
    
    .search-box input {
      width: 100%;
      padding: 10px 15px;
      border: 1px solid #d1d5db;
      border-radius: 5px;
      font-size: 16px;
    }
    
    .filter-box {
      width: 200px;
    }
    
    .filter-box select {
      width: 100%;
      padding: 10px 15px;
      border: 1px solid #d1d5db;
      border-radius: 5px;
      font-size: 16px;
    }
    
    .pagination {
      display: flex;
      justify-content: center;
      margin-top: 20px;
      gap: 10px;
    }
    
    .pagination a {
      padding: 8px 12px;
      border: 1px solid #d1d5db;
      border-radius: 5px;
      text-decoration: none;
      color: var(--dark);
    }
    
    .pagination a.active {
      background: var(--primary);
      color: white;
      border-color: var(--primary);
    }
    
    .course-image {
      width: 60px;
      height: 40px;
      object-fit: cover;
      border-radius: 4px;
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
      width: 500px;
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
    
    textarea.form-control {
      min-height: 100px;
      resize: vertical;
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
      <h1>Manage Courses</h1>
      <div class="user-info">
        <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI0MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDI0IDI0IiBmaWxsPSJub25lIiBzdHJva2U9ImN1cnJlbnRDb2xvciIgc3Ryb2tlLXdpZHRoPSIyIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiPjxwYXRoIGQ9Ik0yMCAyMXYtMmE0IDQgMCAwIDAtNC00SDhhNCA0IDAgMCAwLTQgNHYyIj48L3BhdGg+PGNpcmNsZSBjeD0iMTIiIGN5PSI3IiByPSI0Ij48L2NpcmNsZT48L3N2Zz4=" alt="Admin">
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

    <div class="table-container">
      <h2>
        <span><i class="fas fa-book"></i> All Courses</span>
        <a href="add_course.php" class="btn-primary">
          <i class="fas fa-plus"></i> Add New Course
        </a>
      </h2>
      
      <div class="search-filter">
        <div class="search-box">
          <input type="text" placeholder="Search courses..." id="searchInput">
        </div>
        <div class="filter-box">
          <select id="categoryFilter">
            <option value="">All Categories</option>
            <?php foreach ($categories as $category): ?>
              <option value="<?= $category['category_id'] ?>" <?= $category_filter == $category['category_id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($category['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-box">
          <select id="statusFilter">
            <option value="">All Status</option>
            <option value="featured" <?= $status_filter === 'featured' ? 'selected' : '' ?>>Featured</option>
            <option value="regular" <?= $status_filter === 'regular' ? 'selected' : '' ?>>Regular</option>
          </select>
        </div>
      </div>
      
      <table id="coursesTable">
        <thead>
          <tr>
            <th>Image</th>
            <th>Title</th>
            <th>Category</th>
            <th>Price</th>
            <th>Duration</th>
            <th>Status</th>
            <th>Created</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($courses)): ?>
            <?php foreach ($courses as $course): ?>
              <tr>
                <td>
                                    <img src="../<?= htmlspecialchars($course['image_url'] ?? 'images/default-course.jpg') ?>" 
                       alt="<?= htmlspecialchars($course['title']) ?>" class="course-image">
                </td>
                <td><?= htmlspecialchars($course['title']) ?></td>
                <td data-category-id="<?= $course['category_id'] ?>">
                    <?= htmlspecialchars($course['category_name'] ?? 'Uncategorized') ?>
                </td>
                <td>₹<?= number_format($course['price'], 2) ?></td>
                <td><?= $course['duration_hours'] ?> hours</td>
                <td>
                  <span class="status-badge <?= $course['is_featured'] ? 'status-active' : 'status-inactive' ?>">
                    <?= $course['is_featured'] ? 'Featured' : 'Regular' ?>
                  </span>
                </td>
                <td><?= date('M j, Y', strtotime($course['created_at'])) ?></td>
                <td>
                  <button class="action-btn view-btn" onclick="viewCourse(<?= $course['course_id'] ?>)">
                    <i class="fas fa-eye"></i>
                  </button>
                  <button class="action-btn edit-btn" onclick="editCourse(<?= $course['course_id'] ?>)">
                    <i class="fas fa-edit"></i>
                  </button>
                  <button class="action-btn feature-btn" onclick="toggleFeature(<?= $course['course_id'] ?>)">
                    <i class="fas fa-star"></i>
                  </button>
                  <button class="action-btn delete-btn" onclick="confirmDelete(<?= $course['course_id'] ?>)">
                    <i class="fas fa-trash"></i>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="8" style="text-align: center; padding: 20px;">
                <?php if ($total_courses > 0): ?>
                  No courses found matching your criteria.
                <?php else: ?>
                  No courses found. <a href="add_course.php">Add your first course</a>.
                <?php endif; ?>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
      
      <?php if ($total_pages > 1): ?>
      <div class="pagination">
        <?php
        // Build base URL with filters
        $base_url = "?";
        if (!empty($category_filter)) $base_url .= "category=$category_filter&";
        if (!empty($status_filter)) $base_url .= "status=$status_filter&";
        ?>
        
        <?php if ($current_page > 1): ?>
          <a href="<?= $base_url ?>page=<?= $current_page - 1 ?>">Previous</a>
        <?php endif; ?>
        
        <?php
        // Show page numbers with a maximum of 5 visible at a time
        $start_page = max(1, $current_page - 2);
        $end_page = min($total_pages, $start_page + 4);
        
        if ($end_page - $start_page < 4) {
          $start_page = max(1, $end_page - 4);
        }
        
        for ($i = $start_page; $i <= $end_page; $i++): ?>
          <a href="<?= $base_url ?>page=<?= $i ?>" class="<?= $i == $current_page ? 'active' : '' ?>">
            <?= $i ?>
          </a>
        <?php endfor; ?>
        
        <?php if ($current_page < $total_pages): ?>
          <a href="<?= $base_url ?>page=<?= $current_page + 1 ?>">Next</a>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div id="deleteModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Confirm Delete</h3>
        <span class="close" onclick="closeModal('deleteModal')">&times;</span>
      </div>
      <p>Are you sure you want to delete this course? This action cannot be undone.</p>
      <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
        <button class="logout-btn" onclick="closeModal('deleteModal')">Cancel</button>
        <button class="action-btn delete-btn" id="confirmDeleteBtn">Delete</button>
      </div>
    </div>
  </div>

  <script>
    let currentCourseId = null;
    
    // Search functionality
    document.getElementById('searchInput').addEventListener('input', function() {
      const searchValue = this.value.toLowerCase();
      const rows = document.querySelectorAll('#coursesTable tbody tr');
      
      rows.forEach(row => {
        const title = row.cells[1].textContent.toLowerCase();
        const category = row.cells[2].textContent.toLowerCase();
        
        if (title.includes(searchValue) || category.includes(searchValue)) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      });
    });
    
    // Filter functionality
    document.getElementById('categoryFilter').addEventListener('change', function() {
      applyFilters();
    });
    
    document.getElementById('statusFilter').addEventListener('change', function() {
      applyFilters();
    });
    
    function applyFilters() {
      const categoryValue = document.getElementById('categoryFilter').value;
      const statusValue = document.getElementById('statusFilter').value;
      
      // Build URL with current page and filters
      let url = "?";
      if (categoryValue) url += "category=" + categoryValue + "&";
      if (statusValue) url += "status=" + statusValue + "&";
      url += "page=1"; // Reset to first page when filtering
      
      window.location.href = url;
    }
    
    // Course actions
    function viewCourse(courseId) {
      window.open(`../course_preview.php?id=${courseId}`, '_blank');
    }
    
    function editCourse(courseId) {
      window.location.href = `edit_course.php?id=${courseId}`;
    }
    
    function toggleFeature(courseId) {
      window.location.href = `manage_courses.php?toggle_status=${courseId}&page=<?= $current_page ?>`;
    }
    
    function confirmDelete(courseId) {
      currentCourseId = courseId;
      document.getElementById('deleteModal').style.display = 'flex';
    }
    
    function closeModal(modalId) {
      document.getElementById(modalId).style.display = 'none';
    }
    
    // Set up delete confirmation
    document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
      if (currentCourseId) {
        window.location.href = `manage_courses.php?delete_id=${currentCourseId}&page=<?= $current_page ?>`;
      }
    });
    
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
      if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
      }
    });
  </script>
</body>
</html>