<?php
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get course_id from URL and validate it
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

if ($course_id === 0) {
    header("Location: courses.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch course details
$course_sql = "SELECT * FROM courses WHERE course_id = $course_id";
$course_result = $conn->query($course_sql);

if ($course_result->num_rows === 0) {
    header("Location: courses.php");
    exit();
}

$course = $course_result->fetch_assoc();

// Check if user is already enrolled
$check_enrollment = $conn->query("SELECT * FROM enrollments 
                                 WHERE user_id = $user_id 
                                 AND course_name = '{$conn->real_escape_string($course['title'])}'");
$already_enrolled = $check_enrollment->num_rows > 0;

// Initialize variables
$error = "";
$card_number = $expiry = $cvv = $card_holder = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$already_enrolled) {
    // Get form data safely
    $card_number = isset($_POST['card_number']) ? trim($_POST['card_number']) : '';
    $expiry = isset($_POST['expiry']) ? trim($_POST['expiry']) : '';
    $cvv = isset($_POST['cvv']) ? trim($_POST['cvv']) : '';
    $card_holder = isset($_POST['card_holder']) ? trim($_POST['card_holder']) : '';
    
    // Validate required fields
    if (empty($card_number) || empty($expiry) || empty($cvv) || empty($card_holder)) {
        $error = "Please fill in all payment fields";
    } else {
        // Simulate payment processing
        $payment_success = false;
        
        // Mock payment validation rules - more flexible
        $clean_card_number = preg_replace('/\s+/', '', $card_number);
        
        // PURPOSEFUL ERROR CONDITIONS - Add specific test cases
        $test_card_numbers = [
            '4111111111111111', // Common test Visa
            '1234567890123456', // Invalid pattern
            '0000000000000000', // All zeros
            '1111222233334444'  // Another test pattern
        ];
        
        $invalid_names = [
            'test',
            'demo',
            'admin',
            'user'
        ];
        
        // Check for specific test card numbers that should show errors
        if (in_array($clean_card_number, $test_card_numbers)) {
            $error = "Invalid card number. This card is not accepted. Please use a different card.";
        } 
        // Check for invalid card holder names
        elseif (in_array(strtolower($card_holder), $invalid_names)) {
            $error = "Invalid card holder name. Please enter the name as it appears on your card.";
        }
        // More flexible card validation
        elseif (!preg_match('/^[0-9]{13,19}$/', $clean_card_number)) {
            $error = "Invalid card number. Please enter 13-19 digits";
        } 
        // More flexible expiry date validation
        elseif (!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $expiry)) {
            $error = "Invalid expiry date format (MM/YY)";
        } 
        // CVV validation
        elseif (!preg_match('/^[0-9]{3,4}$/', $cvv)) {
            $error = "Invalid CVV (3-4 digits required)";
        } 
        // Name validation
        elseif (strlen(trim($card_holder)) < 2) {
            $error = "Please enter a cardholder name (at least 2 characters)";
        } 
        // Check if card is expired
        else {
            // Parse expiry date
            list($month, $year) = explode('/', $expiry);
            $current_year = date('y');
            $current_month = date('m');
            
            if ($year < $current_year || ($year == $current_year && $month < $current_month)) {
                $error = "Card has expired";
            } else {
                // Simulate successful payment 90% of the time
                $payment_success = (rand(1, 10) <= 9); // 90% success rate
                
                if ($payment_success) {
                    // Generate fake transaction ID
                    $transaction_id = 'TXN_' . time() . '_' . rand(1000, 9999);
                    $payment_status = 'completed';
                } else {
                    $error = "Payment declined. Please try another card.";
                    $payment_status = 'failed';
                }
            }
        }
        
        if ($payment_success && empty($error)) {
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // 1. Insert payment record
                $payment_sql = "INSERT INTO payments (user_id, course_id, amount, payment_method, transaction_id, payment_status) 
                               VALUES (?, ?, ?, 'credit_card', ?, ?)";
                $stmt = $conn->prepare($payment_sql);
                
                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                
                $stmt->bind_param("iidss", $user_id, $course_id, $course['price'], $transaction_id, $payment_status);
                
                if (!$stmt->execute()) {
                    throw new Exception("Execute failed: " . $stmt->error);
                }
                
                $payment_id = $stmt->insert_id;
                
                // 2. Enroll the user
                $enrollment_date = date('Y-m-d H:i:s');
                $enroll_sql = "INSERT INTO enrollments (user_id, course_name, enrollment_date) 
                              VALUES (?, ?, ?)";
                $stmt = $conn->prepare($enroll_sql);
                
                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                
                $stmt->bind_param("iss", $user_id, $course['title'], $enrollment_date);
                
                if (!$stmt->execute()) {
                    throw new Exception("Execute failed: " . $stmt->error);
                }
                
                // Commit transaction
                $conn->commit();
                
                // Redirect to success page
                header("Location: payment_success.php?payment_id=$payment_id&course_id=$course_id");
                exit();
                
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                $error = "Payment processing failed: " . $e->getMessage();
                
                // Log the error for debugging
                error_log("Payment Error: " . $e->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enroll in <?php echo htmlspecialchars($course['title']); ?> - LearnIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap');
        
        :root {
            --primary: #924edfff;
            --primary-gradient: linear-gradient(135deg, #924ede 0%, #6a3d9e 100%);
            --accent: #1cc88a;
            --accent-gradient: linear-gradient(135deg, #1cc88a 0%, #17a673 100%);
            --danger: #e74a3b;
            --light-bg: #f8f9fc;
            --dark-text: #2d3748;
            --light-text: #718096;
            --shadow: 0 10px 30px rgba(0,0,0,0.1);
            --card-shadow: 0 15px 35px rgba(146, 78, 223, 0.2);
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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .payment-wrapper {
            width: 100%;
            max-width: 1200px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin: 20px;
        }
        
        .course-summary {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: var(--shadow);
            height: fit-content;
            position: sticky;
            top: 20px;
        }
        
        .payment-container {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .payment-header {
            background: var(--primary-gradient);
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .payment-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 3s ease-in-out infinite;
        }
        
        .payment-body {
            padding: 40px;
        }
        
        .course-card {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
            padding: 20px;
            background: var(--light-bg);
            border-radius: 15px;
            transition: transform 0.3s ease;
        }
        
        .course-card:hover {
            transform: translateY(-2px);
        }
        
        .course-image {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            object-fit: cover;
        }
        
        .course-price {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary);
            margin: 20px 0;
            text-align: center;
        }
        
        .price-breakdown {
            background: var(--light-bg);
            padding: 20px;
            border-radius: 15px;
            margin: 25px 0;
        }
        
        .price-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .price-item:last-child {
            border-bottom: none;
            font-weight: 700;
            font-size: 1.2em;
        }
        
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-text);
        }
        
        .form-control {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(146, 78, 223, 0.1);
            transform: translateY(-1px);
        }
        
        .form-control.error {
            border-color: var(--danger);
            box-shadow: 0 0 0 3px rgba(231, 74, 59, 0.1);
        }
        
        .error-message {
            color: var(--danger);
            font-size: 0.875rem;
            margin-top: 5px;
            display: none;
        }
        
        .card-icons {
            position: absolute;
            right: 15px;
            top: 45px;
            display: flex;
            gap: 8px;
        }
        
        .card-icon {
            width: 32px;
            height: 24px;
            background: #f1f5f9;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            color: var(--light-text);
        }
        
        .btn-pay {
            background: var(--accent-gradient);
            color: white;
            border: none;
            padding: 18px 30px;
            font-size: 1.1rem;
            font-weight: 700;
            border-radius: 15px;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn-pay::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn-pay:hover::before {
            left: 100%;
        }
        
        .btn-pay:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(28, 200, 138, 0.3);
        }
        
        .btn-pay:active {
            transform: translateY(0);
        }
        
        .security-badge {
            text-align: center;
            margin-top: 25px;
            padding: 15px;
            background: #f7fafc;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }
        
        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.9);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid var(--accent);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.05); opacity: 0.7; }
        }
        
        .alert {
            border-radius: 12px;
            border: none;
            padding: 16px 20px;
            margin-bottom: 20px;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from { transform: translateY(-10px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .feature-list {
            list-style: none;
            margin: 20px 0;
        }
        
        .feature-list li {
            padding: 10px 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .feature-list li i {
            color: var(--accent);
            font-size: 1.2em;
        }
        
        @media (max-width: 968px) {
            .payment-wrapper {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .course-summary {
                position: static;
            }
        }
        
        .floating-icons {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }
        
        .floating-icon {
            position: absolute;
            font-size: 24px;
            opacity: 0.1;
            color: var(--primary);
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(10deg); }
        }
        
        /* Calendar picker styles */
        .calendar-icon {
            position: absolute;
            right: 15px;
            top: 45px;
            color: var(--light-text);
            cursor: pointer;
            z-index: 5;
        }
        
        .expiry-input-group {
            position: relative;
        }
        
        /* Customize flatpickr calendar */
        .flatpickr-calendar {
            border-radius: 15px;
            box-shadow: var(--shadow);
            border: none;
            font-family: 'Nunito', sans-serif;
        }
        
        .flatpickr-month {
            border-radius: 15px 15px 0 0;
            background: var(--primary-gradient);
            color: white;
            height: 50px;
        }
        
        .flatpickr-weekdays {
            background: var(--light-bg);
        }
        
        .flatpickr-day.selected {
            background: var(--accent);
            border-color: var(--accent);
        }
        
        .flatpickr-day.today {
            border-color: var(--primary);
        }
        
        .flatpickr-day.today:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }
        
        .test-info {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
        
        .test-info h6 {
            color: #1976d2;
            margin-bottom: 8px;
        }
        
        .test-info ul {
            margin: 0;
            padding-left: 20px;
        }
    </style>
</head>
<body>
    <!-- Floating Background Icons -->
    <div class="floating-icons">
        <div class="floating-icon" style="top: 10%; left: 5%; animation-delay: 0s;">💳</div>
        <div class="floating-icon" style="top: 20%; right: 10%; animation-delay: 1s;">🔒</div>
        <div class="floating-icon" style="top: 60%; left: 15%; animation-delay: 2s;">🎓</div>
        <div class="floating-icon" style="top: 40%; right: 5%; animation-delay: 3s;">📚</div>
    </div>

    <div class="payment-wrapper">
        <!-- Course Summary -->
        <div class="course-summary">
            <div class="text-center mb-4">
                <div style="font-size: 3rem; color: var(--primary); margin-bottom: 10px;">🎯</div>
                <h2>Course Enrollment</h2>
                <p class="text-muted">You're one step away from learning!</p>
            </div>
            
            <div class="course-card">
                <img src="<?php echo htmlspecialchars($course['image_url']); ?>" alt="<?php echo htmlspecialchars($course['title']); ?>" class="course-image">
                <div>
                    <h5><?php echo htmlspecialchars($course['title']); ?></h5>
                    <p class="text-muted mb-0"><?php echo $course['duration_hours']; ?> hours</p>
                </div>
            </div>
            
            <div class="course-price">
                ₹<?php echo number_format($course['price'], 2); ?>
            </div>
            
            <div class="price-breakdown">
                <div class="price-item">
                    <span>Course fee</span>
                    <span>₹<?php echo number_format($course['price'], 2); ?></span>
                </div>
                <div class="price-item">
                    <span>Platform fee</span>
                    <span>₹0.00</span>
                </div>
                <div class="price-item">
                    <span>Tax</span>
                    <span>₹0.00</span>
                </div>
                <div class="price-item">
                    <span>Total</span>
                    <span>₹<?php echo number_format($course['price'], 2); ?></span>
                </div>
            </div>
            
            <div class="feature-list">
                <li><i class="fas fa-check-circle"></i> Lifetime access</li>
                <li><i class="fas fa-check-circle"></i> Certificate of completion</li>
                <li><i class="fas fa-check-circle"></i> 24/7 support</li>
                <li><i class="fas fa-check-circle"></i> Downloadable resources</li>
            </div>
        </div>

        <!-- Payment Form -->
        <div class="payment-container">
            <div class="payment-header">
                <h2><i class="fas fa-lock"></i> Secure Payment</h2>
                <p class="mb-0">Complete your enrollment</p>
            </div>
            
            <div class="payment-body">
                <?php if ($already_enrolled): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> You are already enrolled in this course!
                    </div>
                    <div class="text-center">
                        <a href="user-dashboard.php" class="btn btn-primary btn-lg me-3">
                            <i class="fas fa-tachometer-alt"></i> Go to Dashboard
                        </a>
                        <a href="courses.php" class="btn btn-outline-primary btn-lg">
                            <i class="fas fa-book"></i> Browse Courses
                        </a>
                    </div>
                <?php else: ?>
                    
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form id="paymentForm" method="POST">
                        <div class="form-group">
                            <label class="form-label">Card Holder Name</label>
                            <input type="text" class="form-control" name="card_holder" 
                                   placeholder="John Doe" required value="<?php echo htmlspecialchars($card_holder); ?>">
                            <div class="error-message" id="cardHolderError">Please enter a valid card holder name</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Card Number</label>
                            <input type="text" class="form-control" name="card_number"
                                   placeholder="4242 4242 4242 4242" required
                                   value="<?php echo htmlspecialchars($card_number); ?>">
                            <div class="card-icons">
                                <div class="card-icon">VISA</div>
                                <div class="card-icon">MC</div>
                                <div class="card-icon">AMEX</div>
                            </div>
                            <div class="error-message" id="cardNumberError">Please enter a valid card number</div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group expiry-input-group">
                                    <label class="form-label">Expiry Date</label>
                                    <input type="text" class="form-control" id="expiryDate" name="expiry"
                                           placeholder="Click to select date" required readonly
                                           value="<?php echo htmlspecialchars($expiry); ?>">
                                    <i class="fas fa-calendar-alt calendar-icon" id="calendarTrigger"></i>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">CVV</label>
                                    <input type="text" class="form-control" name="cvv"
                                           placeholder="123" required
                                           value="<?php echo htmlspecialchars($cvv); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-pay">
                            <i class="fas fa-lock"></i> Pay Securely - ₹<?php echo number_format($course['price'], 2); ?>
                        </button>
                    </form>
                    
                    <div class="security-badge">
                        <i class="fas fa-shield-alt"></i>
                        <small>256-bit SSL encryption. Your payment information is secure.</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner"></div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Initialize calendar picker for expiry date
        const expiryInput = document.getElementById('expiryDate');
        
        // Create a flatpickr instance with proper configuration
        const calendar = flatpickr(expiryInput, {
            dateFormat: "m/y",
            minDate: "today",
            defaultDate: "today",
            static: true,
            onReady: function(selectedDates, dateStr, instance) {
                // Customize the calendar appearance
                instance.calendarContainer.style.borderRadius = "15px";
                instance.calendarContainer.style.boxShadow = "0 10px 30px rgba(0,0,0,0.1)";
            },
            onChange: function(selectedDates, dateStr, instance) {
                // Format the selected date as MM/YY
                if (selectedDates.length > 0) {
                    const month = String(selectedDates[0].getMonth() + 1).padStart(2, '0');
                    const year = String(selectedDates[0].getFullYear()).slice(-2);
                    expiryInput.value = `${month}/${year}`;
                    
                    // Validate if the selected date is not in the past
                    const now = new Date();
                    const selectedDate = selectedDates[0];
                    
                    if (selectedDate < now) {
                        alert("Please select a future expiry date");
                        expiryInput.value = "";
                        instance.clear();
                    }
                }
            },
            onOpen: function(selectedDates, dateStr, instance) {
                // Position the calendar properly
                const rect = expiryInput.getBoundingClientRect();
                instance.calendarContainer.style.position = 'fixed';
                instance.calendarContainer.style.top = (rect.bottom + window.scrollY + 5) + 'px';
                instance.calendarContainer.style.left = (rect.left + window.scrollX) + 'px';
                instance.calendarContainer.style.zIndex = '9999';
            }
        });

        // Open calendar when clicking the input or calendar icon
        expiryInput.addEventListener('click', function() {
            calendar.open();
        });
        
        document.getElementById('calendarTrigger').addEventListener('click', function() {
            calendar.open();
        });

        // Format card number
        const cardNumberInput = document.querySelector('input[name="card_number"]');
        cardNumberInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            value = value.replace(/(\d{4})/g, '$1 ').trim();
            e.target.value = value.substring(0, 19);
            
            // Real-time validation for test card numbers
            const cleanValue = value.replace(/\s/g, '');
            const testCards = ['4111111111111111', '1234567890123456', '0000000000000000', '1111222233334444'];
            
            if (testCards.includes(cleanValue)) {
                cardNumberInput.classList.add('error');
                document.getElementById('cardNumberError').style.display = 'block';
                document.getElementById('cardNumberError').textContent = 'This card number is not accepted. Please use a different card.';
            } else {
                cardNumberInput.classList.remove('error');
                document.getElementById('cardNumberError').style.display = 'none';
            }
        });
        
        // Real-time validation for card holder name
        const cardHolderInput = document.querySelector('input[name="card_holder"]');
        cardHolderInput.addEventListener('input', function(e) {
            const value = e.target.value.toLowerCase().trim();
            const invalidNames = ['test', 'demo', 'admin', 'user'];
            
            if (invalidNames.includes(value)) {
                cardHolderInput.classList.add('error');
                document.getElementById('cardHolderError').style.display = 'block';
                document.getElementById('cardHolderError').textContent = 'This card holder name is not valid. Please use your actual name.';
            } else {
                cardHolderInput.classList.remove('error');
                document.getElementById('cardHolderError').style.display = 'none';
            }
        });
        
        // Form submission with loading animation
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const cardNumber = cardNumberInput.value.replace(/\s/g, '');
            const expiry = expiryInput.value;
            const cvv = document.querySelector('input[name="cvv"]').value;
            const cardHolder = document.querySelector('input[name="card_holder"]').value;
            
            // Test card numbers that should show errors
            const testCards = ['4111111111111111', '1234567890123456', '0000000000000000', '1111222233334444'];
            const invalidNames = ['test', 'demo', 'admin', 'user'];
            
            // Simple validation
            let isValid = true;
            let errorMessage = '';
            
            if (testCards.includes(cardNumber)) {
                isValid = false;
                errorMessage = 'Invalid card number. This card is not accepted. Please use a different card.';
            } else if (invalidNames.includes(cardHolder.toLowerCase().trim())) {
                isValid = false;
                errorMessage = 'Invalid card holder name. Please enter the name as it appears on your card.';
            } else if (!/^\d{13,19}$/.test(cardNumber)) {
                isValid = false;
                errorMessage = 'Please enter a valid card number (13-19 digits)';
            } else if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(expiry)) {
                isValid = false;
                errorMessage = 'Please select a valid expiry date';
            } else if (!/^\d{3,4}$/.test(cvv)) {
                isValid = false;
                errorMessage = 'Please enter a valid CVV (3-4 digits)';
            } else if (cardHolder.trim().length < 3) {
                isValid = false;
                errorMessage = 'Please enter valid card holder name';
            }
            
            if (!isValid) {
                e.preventDefault();
                alert(errorMessage);
                return false;
            }
            
            // Show loading animation
            document.getElementById('loadingOverlay').style.display = 'flex';
        });
        
        // Add random floating icons
        function addFloatingIcons() {
            const floatingIcons = ['💳', '🔒', '📚', '🎓', '💻', '📝', '🎯', '⭐'];
            const container = document.querySelector('.floating-icons');
            
            for (let i = 0; i < 12; i++) {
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
    </script>
</body>
</html>