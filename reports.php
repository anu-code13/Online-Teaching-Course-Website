<?php
require 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Get date range for filtering
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01', strtotime('-5 months'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// Initialize variables
$error_message = '';
$stats = [];
$revenue_data = [];
$enrollment_data = [];
$popular_courses = [];
$recent_payments = [];

try {
    // 1. Get Overall Statistics
    // Total students (from register table)
    $result = $conn->query("SELECT COUNT(*) as total FROM register");
    $stats['total_students'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    // Total courses (count distinct course names from enrollments)
    $result = $conn->query("SELECT COUNT(DISTINCT course_name) as total FROM enrollments");
    $stats['total_courses'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    // Total enrollments
    $result = $conn->query("SELECT COUNT(*) as total FROM enrollments");
    $stats['total_enrollments'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    // Total revenue
    $result = $conn->query("SELECT SUM(amount) as total FROM payments WHERE payment_status = 'completed'");
    if ($result) {
        $revenue_row = $result->fetch_assoc();
        $stats['total_revenue'] = $revenue_row['total'] ?? 0;
    } else {
        $stats['total_revenue'] = 0;
    }
    
    // Active enrollments (in progress) - using progress_percentage
    $result = $conn->query("SELECT COUNT(*) as total FROM enrollments WHERE progress_percentage > 0 AND progress_percentage < 100");
    $stats['active_enrollments'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    // Completed enrollments
    $result = $conn->query("SELECT COUNT(*) as total FROM enrollments WHERE progress_percentage >= 100");
    $stats['completed_enrollments'] = $result ? $result->fetch_assoc()['total'] : 0;

    // 2. Get Monthly Revenue Data for Chart
    $revenue_query = $conn->prepare("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            COALESCE(SUM(amount), 0) as revenue
        FROM payments 
        WHERE payment_status = 'completed' 
        AND created_at BETWEEN ? AND ?
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month
    ");
    
    if ($revenue_query) {
        $revenue_query->bind_param("ss", $start_date, $end_date);
        $revenue_query->execute();
        $revenue_result = $revenue_query->get_result();
        
        while ($row = $revenue_result->fetch_assoc()) {
            $revenue_data[] = $row;
        }
        $revenue_query->close();
    }

    // 3. Get Enrollment Growth Data
    $enrollment_query = $conn->prepare("
        SELECT 
            DATE_FORMAT(enrollment_date, '%Y-%m') as month,
            COUNT(*) as enrollments
        FROM enrollments
        WHERE enrollment_date BETWEEN ? AND ?
        GROUP BY DATE_FORMAT(enrollment_date, '%Y-%m')
        ORDER BY month
    ");
    
    if ($enrollment_query) {
        $enrollment_query->bind_param("ss", $start_date, $end_date);
        $enrollment_query->execute();
        $enrollment_result = $enrollment_query->get_result();
        
        while ($row = $enrollment_result->fetch_assoc()) {
            $enrollment_data[] = $row;
        }
        $enrollment_query->close();
    }

    // 4. Get Popular Courses
    $popular_query = $conn->prepare("
        SELECT 
            course_name as title,
            COUNT(*) as enrollment_count,
            COALESCE(AVG(progress_percentage), 0) as avg_progress
        FROM enrollments
        GROUP BY course_name
        ORDER BY enrollment_count DESC
        LIMIT 5
    ");
    
    if ($popular_query) {
        $popular_query->execute();
        $popular_result = $popular_query->get_result();
        
        while ($row = $popular_result->fetch_assoc()) {
            $popular_courses[] = $row;
        }
        $popular_query->close();
    }

    // 5. Get Recent Payments with student names
    $payments_query = $conn->prepare("
        SELECT 
            p.*,
            r.user_name as username,
            r.email,
            e.course_name
        FROM payments p
        LEFT JOIN register r ON p.user_id = r.id
        LEFT JOIN enrollments e ON p.user_id = e.user_id AND p.course_id = e.id
        WHERE p.payment_status = 'completed'
        ORDER BY p.created_at DESC
        LIMIT 5
    ");
    
    if ($payments_query) {
        $payments_query->execute();
        $payments_result = $payments_query->get_result();
        
        while ($row = $payments_result->fetch_assoc()) {
            $recent_payments[] = $row;
        }
        $payments_query->close();
    }

} catch (Exception $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
}

// Prepare chart data as JavaScript arrays
$revenue_labels_js = "[]";
$revenue_values_js = "[]";
if (!empty($revenue_data)) {
    $labels = [];
    $values = [];
    foreach ($revenue_data as $data) {
        $labels[] = "'" . date('M Y', strtotime($data['month'] . '-01')) . "'";
        $values[] = $data['revenue'];
    }
    $revenue_labels_js = "[" . implode(", ", $labels) . "]";
    $revenue_values_js = "[" . implode(", ", $values) . "]";
} else {
    // Sample data if no real data
    $revenue_labels_js = "['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun']";
    $revenue_values_js = "[12000, 19000, 15000, 25000, 22000, 30000]";
}

$enrollment_labels_js = "[]";
$enrollment_values_js = "[]";
if (!empty($enrollment_data)) {
    $labels = [];
    $values = [];
    foreach ($enrollment_data as $data) {
        $labels[] = "'" . date('M Y', strtotime($data['month'] . '-01')) . "'";
        $values[] = $data['enrollments'];
    }
    $enrollment_labels_js = "[" . implode(", ", $labels) . "]";
    $enrollment_values_js = "[" . implode(", ", $values) . "]";
} else {
    // Sample data if no real data
    $enrollment_labels_js = "['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun']";
    $enrollment_values_js = "[5, 8, 6, 12, 10, 15]";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - LearnIT Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #6c63ff;
            --success: #10b981;
            --warning: #f59e0b;
            --info: #3b82f6;
            --dark: #2c3e50;
            --light: #f8f9fa;
            --gray: #6b7280;
            --light-gray: #e5e7eb;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fb;
            min-height: 100vh;
            color: var(--dark);
        }
        
        /* Sidebar Styles */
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
        
        /* Main Content */
        .main {
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .header h1 {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .filter-form {
            display: flex;
            gap: 15px;
            align-items: end;
            flex-wrap: wrap;
        }
        
        .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--gray);
        }
        
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--light-gray);
            border-radius: 6px;
            font-size: 14px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-secondary {
            background: var(--light-gray);
            color: var(--dark);
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }
        
        .stat-title {
            font-size: 16px;
            color: var(--gray);
            font-weight: 500;
        }
        
        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: 700;
        }
        
        /* Charts Section */
        .charts-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 24px;
        }
        
        .chart-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .chart-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 16px;
        }
        
        .chart-area {
            height: 300px;
        }
        
        /* Data Tables */
        .data-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .data-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .data-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 16px;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th {
            text-align: left;
            padding: 12px 0;
            border-bottom: 1px solid var(--light-gray);
            color: var(--gray);
            font-weight: 500;
        }
        
        .data-table td {
            padding: 12px 0;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .data-table tr:last-child td {
            border-bottom: none;
        }
        
        .progress-container {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .progress-bar {
            width: 80px;
            height: 6px;
            background: var(--light-gray);
            border-radius: 3px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: var(--primary);
            border-radius: 3px;
        }
        
        /* Error Message */
        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        
        .no-data {
            text-align: center;
            padding: 20px;
            color: var(--gray);
            font-style: italic;
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .charts-container,
            .data-section {
                grid-template-columns: 1fr;
            }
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
            
            .filter-form {
                flex-direction: column;
            }
            
            .form-group {
                min-width: 100%;
            }
            
            .dashboard-grid {
                grid-template-columns: 1fr;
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
    <a href="reports.php" class="nav-item active">
        <i class="fas fa-chart-bar"></i> Reports
    </a>
</div>

<!-- Main Content -->
<div class="main">
    <!-- Header -->
    <div class="header">
        <h1>Analytics Dashboard</h1>
        <div class="user-info">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)); ?>
            </div>
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></span>
        </div>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <!-- Date Filter -->
    <div class="filter-section">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label for="start_date">Start Date</label>
                <input type="date" name="start_date" id="start_date" value="<?php echo $start_date; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="end_date">End Date</label>
                <input type="date" name="end_date" id="end_date" value="<?php echo $end_date; ?>" required>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Apply Filter
                </button>
                <button type="button" class="btn btn-secondary" onclick="setDateRange('month')">
                    This Month
                </button>
                <button type="button" class="btn btn-secondary" onclick="setDateRange('year')">
                    This Year
                </button>
            </div>
        </form>
    </div>

    <!-- Stats Overview -->
    <div class="dashboard-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">Total Revenue</div>
                <div class="stat-icon" style="background: var(--primary);">
                    <i class="fas fa-dollar-sign"></i>
                </div>
            </div>
            <div class="stat-value">₹<?php echo number_format($stats['total_revenue'], 2); ?></div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">Total Students</div>
                <div class="stat-icon" style="background: var(--info);">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            <div class="stat-value"><?php echo number_format($stats['total_students']); ?></div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">Total Courses</div>
                <div class="stat-icon" style="background: var(--success);">
                    <i class="fas fa-book"></i>
                </div>
            </div>
            <div class="stat-value"><?php echo number_format($stats['total_courses']); ?></div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">Total Enrollments</div>
                <div class="stat-icon" style="background: var(--warning);">
                    <i class="fas fa-clipboard-list"></i>
                </div>
            </div>
            <div class="stat-value"><?php echo number_format($stats['total_enrollments']); ?></div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="charts-container">
        <div class="chart-card">
            <div class="chart-title">Revenue Overview</div>
            <div class="chart-area">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
        
        <div class="chart-card">
            <div class="chart-title">Enrollment Growth</div>
            <div class="chart-area">
                <canvas id="enrollmentChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Data Tables -->
    <div class="data-section">
        <div class="data-card">
            <div class="data-title">Popular Courses</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Course Name</th>
                        <th>Enrollments</th>
                        <th>Progress</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($popular_courses)): ?>
                        <?php foreach ($popular_courses as $course): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($course['title']); ?></td>
                            <td><?php echo $course['enrollment_count']; ?></td>
                            <td>
                                <div class="progress-container">
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $course['avg_progress']; ?>%"></div>
                                    </div>
                                    <span><?php echo round($course['avg_progress']); ?>%</span>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="no-data">No course data available</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="data-card">
            <div class="data-title">Recent Transactions</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recent_payments)): ?>
                        <?php foreach ($recent_payments as $payment): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($payment['username'] ?? 'Unknown'); ?></td>
                            <td><?php echo htmlspecialchars($payment['course_name'] ?? 'Unknown Course'); ?></td>
                            <td>₹<?php echo number_format($payment['amount'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="no-data">No payment data available</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    // Set date range function
    function setDateRange(range) {
        const today = new Date();
        let startDate, endDate;
        
        switch (range) {
            case 'month':
                startDate = new Date(today.getFullYear(), today.getMonth(), 1);
                endDate = new Date(today.getFullYear(), today.getMonth() + 1, 0);
                break;
            case 'year':
                startDate = new Date(today.getFullYear(), 0, 1);
                endDate = new Date(today.getFullYear(), 11, 31);
                break;
            default:
                startDate = new Date(today.getFullYear(), today.getMonth(), 1);
                endDate = new Date(today.getFullYear(), today.getMonth() + 1, 0);
        }
        
        document.getElementById('start_date').value = formatDate(startDate);
        document.getElementById('end_date').value = formatDate(endDate);
    }
    
    function formatDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return year + '-' + month + '-' + day;
    }

    // Revenue Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    const revenueChart = new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: <?php echo $revenue_labels_js; ?>,
            datasets: [{
                label: 'Revenue (₹)',
                data: <?php echo $revenue_values_js; ?>,
                backgroundColor: 'rgba(108, 99, 255, 0.2)',
                borderColor: '#6c63ff',
                borderWidth: 2,
                tension: 0.3,
                fill: true,
                pointBackgroundColor: '#6c63ff',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₹' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // Enrollment Chart
    const enrollmentCtx = document.getElementById('enrollmentChart').getContext('2d');
    const enrollmentChart = new Chart(enrollmentCtx, {
        type: 'line',
        data: {
            labels: <?php echo $enrollment_labels_js; ?>,
            datasets: [{
                label: 'Enrollments',
                data: <?php echo $enrollment_values_js; ?>,
                backgroundColor: 'rgba(16, 185, 129, 0.2)',
                borderColor: '#10b981',
                borderWidth: 2,
                tension: 0.3,
                fill: true,
                pointBackgroundColor: '#10b981',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>
</body>
</html>