<?php
require_once 'config.php';
$_SESSION = array();
session_destroy();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LearnIT - Logout</title>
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
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            justify-content: center;
            align-items: center;
        }
        .logout-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 500px;
            width: 90%;
        }
        .logout-icon {
            font-size: 64px;
            color: #6366f1;
            margin-bottom: 20px;
        }
        .logout-title {
            font-size: 28px;
            margin-bottom: 15px;
            color: #4c1d95;
        }
        .logout-message {
            font-size: 18px;
            margin-bottom: 30px;
            color: #64748b;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(120deg, #6366f1, #8b5cf6);
            color: white;
            text-decoration: none;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3);
        }
        .countdown {
            margin-top: 20px;
            font-size: 14px;
            color: #94a3b8;
        }
        @media (max-width: 768px) {
            .logout-container {
                padding: 30px 20px;
            }
            .logout-title {
                font-size: 24px;
            }
            .logout-message {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="logout-container">
        <div class="logout-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <h2 class="logout-title">Logged Out Successfully</h2>
        <p class="logout-message">You have been successfully logged out of your account. Thank you for using LearnIT!</p>
        <a href="homepage.php" class="btn">Return to Homepage</a>
        <div class="countdown">Redirecting to homepage in <span id="countdown">5</span> seconds...</div>
    </div>
    <script>
        let seconds = 5;
        const countdownElement = document.getElementById('countdown');
        const countdown = setInterval(function() {
            seconds--;
            countdownElement.textContent = seconds;
            if (seconds <= 0) {
                clearInterval(countdown);
                window.location.href = 'homepage.php';
            }
        }, 1000);
    </script>
</body>
</html>
<?php exit(); ?>