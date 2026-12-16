<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$payment_id = isset($_GET['payment_id']) ? (int)$_GET['payment_id'] : 0;
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

// Fetch ACTUAL payment details
$payment = null;
$course_data = null;
if ($payment_id > 0) {
    $payment_sql = "SELECT p.*, c.title as course_title, c.image_url 
                   FROM payments p 
                   JOIN courses c ON p.course_id = c.course_id 
                   WHERE p.id = $payment_id AND p.user_id = {$_SESSION['user_id']}";
    $payment_result = $conn->query($payment_sql);
    $payment = $payment_result->fetch_assoc();
    
    if ($payment) {
        $course_data = [
            'title' => $payment['course_title'],
            'image_url' => $payment['image_url'],
            'price' => $payment['amount']
        ];
    }
}

// If no payment found but course_id provided, get course details
if (!$payment && $course_id > 0) {
    $course_sql = "SELECT * FROM courses WHERE course_id = $course_id";
    $course_result = $conn->query($course_sql);
    if ($course_result->num_rows > 0) {
        $course_data = $course_result->fetch_assoc();
    }
}

// If still no data, redirect to courses
if (!$course_data) {
    header("Location: courses.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - LearnIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap');
        
        :root {
            --success: #1cc88a;
            --success-gradient: linear-gradient(135deg, #1cc88a 0%, #17a673 100%);
            --primary: #924edfff;
            --light-bg: #f8f9fc;
            --dark-text: #2d3748;
        }
        
        body {
            font-family: 'Nunito', sans-serif;
            background: var(--light-bg);
            color: var(--dark-text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }
        
        .success-container {
            max-width: 600px;
            width: 100%;
            text-align: center;
            position: relative;
            z-index: 10;
        }
        
        .success-card {
            background: white;
            border-radius: 25px;
            padding: 50px 40px;
            box-shadow: 0 20px 50px rgba(28, 200, 138, 0.2);
            position: relative;
            overflow: hidden;
        }
        
        .success-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(28, 200, 138, 0.1) 0%, transparent 70%);
            animation: pulse 2s ease-in-out infinite;
            z-index: -1;
        }
        
        .success-icon {
            width: 100px;
            height: 100px;
            background: var(--success-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            position: relative;
            animation: bounce 1s ease-in-out;
        }
        
        .success-icon i {
            font-size: 3rem;
            color: white;
        }
        
        .confetti {
            position: fixed;
            width: 15px;
            height: 15px;
            background: var(--success);
            opacity: 0.7;
            animation: confettiFall 5s linear infinite;
            z-index: 1;
            pointer-events: none;
        }
        
        .course-badge {
            background: var(--light-bg);
            padding: 20px;
            border-radius: 15px;
            margin: 30px 0;
            display: flex;
            align-items: center;
            gap: 15px;
            text-align: left;
        }
        
        .course-image {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            object-fit: cover;
        }
        
        .details-card {
            background: #f8f9fc;
            border-radius: 15px;
            padding: 25px;
            margin: 25px 0;
            text-align: left;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .detail-item:last-child {
            border-bottom: none;
            font-weight: 700;
            font-size: 1.1em;
        }
        
        .btn-success {
            background: var(--success-gradient);
            border: none;
            padding: 15px 30px;
            font-size: 1.1rem;
            font-weight: 700;
            border-radius: 12px;
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            margin: 10px;
            position: relative;
            z-index: 20;
        }
        
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(28, 200, 138, 0.3);
            color: white;
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid var(--success);
            color: var(--success);
            padding: 15px 30px;
            font-size: 1.1rem;
            font-weight: 700;
            border-radius: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            margin: 10px;
            position: relative;
            z-index: 20;
        }
        
        .btn-outline:hover {
            background: var(--success);
            color: white;
            transform: translateY(-2px);
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {transform: translateY(0);}
            40% {transform: translateY(-20px);}
            60% {transform: translateY(-10px);}
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.05); opacity: 0.7; }
        }
        
        @keyframes confettiFall {
            0% { 
                transform: translateY(-100px) rotate(0deg); 
                opacity: 1;
            }
            100% { 
                transform: translateY(100vh) rotate(360deg); 
                opacity: 0;
            }
        }
        
        .celebrate-text {
            font-size: 3.5rem;
            font-weight: 800;
            background: var(--success-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
            animation: scaleText 2s ease-in-out;
        }
        
        @keyframes scaleText {
            0% { transform: scale(0.5); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        
        .floating-icons {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 2;
        }
        
        .floating-icon {
            position: absolute;
            font-size: 24px;
            opacity: 0.1;
            color: var(--success);
            animation: float 6s ease-in-out infinite;
            pointer-events: none;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(10deg); }
        }
        
        .debug-panel {
            background: #f8d7da;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            text-align: left;
            display: none;
            position: relative;
            z-index: 20;
        }
        
        .debug-toggle {
            color: #721c24;
            text-decoration: underline;
            cursor: pointer;
            font-size: 0.9rem;
            margin-top: 15px;
            display: inline-block;
            position: relative;
            z-index: 20;
        }
        
        .btn-test {
            position: relative;
            z-index: 20;
        }
        
        /* Status indicator */
        .status-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 8px;
        }
        
        .status-online {
            background-color: var(--success);
        }
        
        .status-offline {
            background-color: #e74a3b;
        }
        
        .connection-test {
            background: #e9ecef;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <!-- Confetti Animation -->
    <div class="floating-icons">
        <?php for ($i = 0; $i < 15; $i++): ?>
            <div class="confetti" style="
                left: <?php echo rand(5, 95); ?>%;
                animation-delay: <?php echo rand(0, 3); ?>s;
                background: <?php echo ['#1cc88a', '#924ede', '#e74a3b', '#f39c12', '#3498db'][rand(0, 4)]; ?>;
                width: <?php echo rand(8, 20); ?>px;
                height: <?php echo rand(8, 20); ?>px;
                border-radius: <?php echo rand(0, 50); ?>%;
            "></div>
        <?php endfor; ?>
        
        <!-- Floating Icons -->
        <div class="floating-icon" style="top: 10%; left: 5%; animation-delay: 0s;">🎉</div>
        <div class="floating-icon" style="top: 20%; right: 10%; animation-delay: 1s;">🎓</div>
        <div class="floating-icon" style="top: 60%; left: 15%; animation-delay: 2s;">⭐</div>
        <div class="floating-icon" style="top: 40%; right: 5%; animation-delay: 3s;">💫</div>
    </div>

    <div class="success-container">
        <div class="success-card">
            <div class="success-icon">
                <i class="fas fa-check"></i>
            </div>
            
            <h1 class="celebrate-text">Congratulations!</h1>
            <p class="lead mb-4">Your enrollment was successful! 🎉</p>
            
            <div class="course-badge">
                <img src="<?php echo htmlspecialchars($course_data['image_url']); ?>" 
                     alt="<?php echo htmlspecialchars($course_data['title']); ?>" class="course-image">
                <div>
                    <h5 class="mb-1"><?php echo htmlspecialchars($course_data['title']); ?></h5>
                    <p class="text-muted mb-0">Successfully enrolled</p>
                </div>
            </div>
            
            <div class="details-card">
                <h5 class="mb-3"><i class="fas fa-receipt"></i> Payment Details</h5>
                <div class="detail-item">
                    <span>Transaction ID:</span>
                    <span><?php echo $payment ? htmlspecialchars($payment['transaction_id']) : 'N/A'; ?></span>
                </div>
                <div class="detail-item">
                    <span>Amount Paid:</span>
                    <span>₹<?php echo number_format($course_data['price'], 2); ?></span>
                </div>
                <div class="detail-item">
                    <span>Payment Method:</span>
                    <span><?php echo $payment ? ucfirst(str_replace('_', ' ', $payment['payment_method'])) : 'Credit Card'; ?></span>
                </div>
                <div class="detail-item">
                    <span>Status:</span>
                    <span class="badge bg-success"><?php echo $payment ? ucfirst($payment['payment_status']) : 'Completed'; ?></span>
                </div>
                <div class="detail-item">
                    <span>Date:</span>
                    <span><?php echo $payment ? date('M j, Y g:i A', strtotime($payment['created_at'])) : date('M j, Y g:i A'); ?></span>
                </div>
            </div>
            
            <div class="mt-4">
                <a href="user-dashboard.php" class="btn-success" id="dashboardBtn">
                    <i class="fas fa-tachometer-alt"></i> Go to Dashboard
                </a>
                <a href="content.php?course=<?php echo urlencode($course_data['title']); ?>" class="btn-success">
                    <i class="fas fa-play-circle"></i> Start Learning
                </a>
                <a href="courses.php" class="btn-outline" id="coursesBtn">
                    <i class="fas fa-book"></i> Browse More Courses
                </a>
            </div>
            
            <div class="mt-4 text-muted">
                <small>
                    <i class="fas fa-envelope"></i> A confirmation email has been sent to your registered email address.
                </small>
            </div>
            
            <div class="debug-toggle" id="debugToggle">
                <i class="fas fa-question-circle"></i> Having issues? Click here to troubleshoot
            </div>
            
            <div class="debug-panel" id="debugPanel">
                <h5><i class="fas fa-bug"></i> Troubleshooting</h5>
                <p>If you can't click the buttons, try these solutions:</p>
                
                <div class="connection-test">
                    <h6><i class="fas fa-plug"></i> Connection Test</h6>
                    <p>
                        <span class="status-indicator status-online"></span>
                        <span id="clickTest">Click this text to test if clicks work</span>
                    </p>
                    <p id="clickResult" class="text-success"></p>
                </div>
                
                <ol>
                    <li>Check if your browser is blocking JavaScript</li>
                    <li>Try refreshing the page</li>
                    <li>Clear your browser cache and cookies</li>
                    <li>Check if there are any browser extensions interfering</li>
                    <li>Try using a different browser</li>
                </ol>
                
                <div class="mt-3">
                    <button class="btn btn-sm btn-outline-danger btn-test" id="forceRedirect">
                        <i class="fas fa-exclamation-triangle"></i> Force Redirect to Dashboard
                    </button>
                    <a href="1login.php" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-sign-in-alt"></i> Re-login
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add more confetti
        function addConfetti() {
            const container = document.querySelector('.floating-icons');
            const colors = ['#1cc88a', '#924ede', '#e74a3b', '#f39c12', '#3498db'];
            const symbols = ['🎉', '🎓', '⭐', '💫', '🎯', '💎'];
            
            for (let i = 0; i < 20; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 95 + '%';
                confetti.style.animationDelay = Math.random() * 5 + 's';
                confetti.style.animationDuration = (3 + Math.random() * 4) + 's';
                confetti.style.background = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.width = (8 + Math.random() * 12) + 'px';
                confetti.style.height = (8 + Math.random() * 12) + 'px';
                confetti.style.borderRadius = Math.random() * 50 + '%';
                container.appendChild(confetti);
            }
        }
        
        addConfetti();
        
        // Add floating icons
        function addFloatingIcons() {
            const floatingIcons = ['🎉', '🎓', '⭐', '💫', '🎯', '💎', '📚', '💻'];
            const container = document.querySelector('.floating-icons');
            
            for (let i = 0; i < 8; i++) {
                const icon = document.createElement('div');
                icon.className = 'floating-icon';
                icon.textContent = floatingIcons[Math.floor(Math.random() * floatingIcons.length)];
                icon.style.left = Math.random() * 90 + '%';
                icon.style.top = Math.random() * 90 + '%';
                icon.style.animationDelay = Math.random() * 4 + 's';
                icon.style.animationDuration = (3 + Math.random() * 3) + 's';
                container.appendChild(icon);
            }
        }
        
        addFloatingIcons();
        
        // Debug panel toggle
        document.getElementById('debugToggle').addEventListener('click', function() {
            const panel = document.getElementById('debugPanel');
            panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
        });
        
        // Click test
        document.getElementById('clickTest').addEventListener('click', function() {
            document.getElementById('clickResult').textContent = '✓ Clicks are working!';
            setTimeout(() => {
                document.getElementById('clickResult').textContent = '';
            }, 3000);
        });
        
        // Force redirect
        document.getElementById('forceRedirect').addEventListener('click', function() {
            window.location.href = 'user-dashboard.php';
        });
        
        // Test if buttons are clickable
        document.getElementById('dashboardBtn').addEventListener('click', function(e) {
            console.log('Dashboard button clicked');
            // Let the default link behavior happen
        });
        
        document.getElementById('coursesBtn').addEventListener('click', function(e) {
            console.log('Courses button clicked');
            // Let the default link behavior happen
        });
        
        // Check if there's any element blocking clicks
        document.addEventListener('click', function(e) {
            console.log('Click detected at:', e.clientX, e.clientY);
        });
    </script>
</body>
</html>