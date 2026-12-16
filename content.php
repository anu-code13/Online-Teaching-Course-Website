<?php
require_once 'config.php';

// Redirect if not logged in
if (empty($_SESSION['user_id'])) {
    if (isset($_GET['course'])) {
        $_SESSION['redirect_after_login'] = 'content.php?course='.urlencode($_GET['course']);
    }
    header("Location: login.php");
    exit();
}

// Check if course parameter is provided
if (!isset($_GET['course'])) {
    header("Location: courses.php");
    exit();
}

$course_name = $_GET['course'];
$user_id = $_SESSION['user_id'];

// Verify enrollment
$enrollment_check = $conn->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_name = ?");
$enrollment_check->bind_param("is", $user_id, $course_name);
$enrollment_check->execute();
$enrollment_result = $enrollment_check->get_result();

if ($enrollment_result->num_rows === 0) {
    // Not enrolled - redirect with error
    header("Location: courses.php?error=not_enrolled&course=" . urlencode($course_name));
    exit();
}

// Get course details from database - FIXED
$course_query = $conn->prepare("SELECT course_id, title, description, price, duration_hours FROM courses WHERE title = ?");
$course_query->bind_param("s", $course_name);
$course_query->execute();
$course_result = $course_query->get_result();

if ($course_result->num_rows === 0) {
    // Course not found in database
    header("Location: courses.php?error=course_not_found");
    exit();
}

$course_data = $course_result->fetch_assoc();

// Handle rating submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['rating'])) {
    $rating = (int)$_POST['rating'];
    $course_id = (int)$_POST['course_id'];
    
    // Validate rating value
    if ($rating < 1 || $rating > 5) {
        $rating_error = "Please select a valid rating between 1 and 5 stars.";
    } else {
        // Check if user has already rated this course
        $check_rating = $conn->prepare("SELECT id, rating FROM course_ratings WHERE user_id = ? AND course_id = ?");
        $check_rating->bind_param("ii", $user_id, $course_id);
        $check_rating->execute();
        $rating_result = $check_rating->get_result();
        
        if ($rating_result->num_rows > 0) {
            // User has already rated this course
            $rating_error = "You have already rated this course. You can only rate a course once.";
        } else {
            // Insert new rating - user hasn't rated before
            $insert_rating = $conn->prepare("INSERT INTO course_ratings (user_id, course_id, rating, created_at) VALUES (?, ?, ?, NOW())");
            $insert_rating->bind_param("iii", $user_id, $course_id, $rating);
            if ($insert_rating->execute()) {
                $rating_success = "Thank you for your rating!";
            } else {
                $rating_error = "Error submitting rating: " . $conn->error;
            }
        }
        
        // Refresh the rating data after submission
        $get_user_rating = $conn->prepare("SELECT rating FROM course_ratings WHERE user_id = ? AND course_id = ?");
        $get_user_rating->bind_param("ii", $user_id, $course_id);
        $get_user_rating->execute();
        $user_rating_result = $get_user_rating->get_result();
        if ($user_rating_result->num_rows > 0) {
            $user_rating = $user_rating_result->fetch_assoc()['rating'];
        }
        
        $avg_rating_result = $conn->query("
            SELECT AVG(rating) as avg_rating, COUNT(*) as rating_count 
            FROM course_ratings 
            WHERE course_id = $course_id
        ");
        
        if ($avg_rating_result && $avg_rating_result->num_rows > 0) {
            $avg_rating_data = $avg_rating_result->fetch_assoc();
            $avg_rating = round($avg_rating_data['avg_rating'], 1);
            $rating_count = $avg_rating_data['rating_count'];
        }
    }
}

// Get current user's rating for this course
$user_rating = 0;
$get_user_rating = $conn->prepare("SELECT rating FROM course_ratings WHERE user_id = ? AND course_id = ?");
$get_user_rating->bind_param("ii", $user_id, $course_data['course_id']);
$get_user_rating->execute();
$user_rating_result = $get_user_rating->get_result();
if ($user_rating_result->num_rows > 0) {
    $user_rating = $user_rating_result->fetch_assoc()['rating'];
}

// Get average rating for this course - FIXED SQL QUERY
$course_id = (int)$course_data['course_id'];
$avg_rating_result = $conn->query("
    SELECT AVG(rating) as avg_rating, COUNT(*) as rating_count 
    FROM course_ratings 
    WHERE course_id = $course_id
");

// Initialize default values
$avg_rating = 0;
$rating_count = 0;

if ($avg_rating_result && $avg_rating_result->num_rows > 0) {
    $avg_rating_data = $avg_rating_result->fetch_assoc();
    $avg_rating = round($avg_rating_data['avg_rating'], 1);
    $rating_count = $avg_rating_data['rating_count'];
}

// Define content for all courses
$playlist = array();
$resources = array();

// Set content based on course title
switch($course_name) {
    case "Python for Beginners":
    $playlist = array(
        array("title" => "Python Installation & Setup", "videoId" => "YYXdXT2l-Gg"),
        array("title" => "Variables & Data Types", "videoId" => "RSQjxL5WRNM"), 
        array("title" => "Control Flow & Loops", "videoId" => "hbIXis4Y_O0"),
        array("title" => "Python Functions", "videoId" => "BVfCWuca9nw"),
        array("title" => "Build a Calculator App", "videoId" => "do0hUPjayQ4")
    );
    $resources = array(
        array("name" => "Python Cheat Sheet PDF", "type" => "PDF", "size" => "2.1 MB", "icon" => "file-pdf"),
        array("name" => "Exercise Files & Code", "type" => "ZIP", "size" => "3.5 MB", "icon" => "file-code"),
        array("name" => "Official Python Documentation", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Python syntax and basic programming concepts",
        "Variables, data types, and operators",
        "Control flow with conditionals and loops",
        "Functions and modular programming",
        "File handling and error management", 
        "Build a complete calculator application"
    );
    break;
        
    case "Web Development Bootcamp":
    $playlist = array(
        array("title" => "HTML5 Crash Course", "videoId" => "PlxWf493en4"),
        array("title" => "CSS3 Fundamentals", "videoId" => "1PnVor36_40"),
        array("title" => "JavaScript Basics", "videoId" => "W6NZfCO5SIk"),
        array("title" => "Responsive Design", "videoId" => "srvUrASNj0s"),
        array("title" => "Build a Portfolio Website", "videoId" => "xV7S8BhIeBo")
    );
    $resources = array(
        array("name" => "Web Development Handbook", "type" => "PDF", "size" => "3.2 MB", "icon" => "file-pdf"),
        array("name" => "Project Starter Files", "type" => "ZIP", "size" => "4.8 MB", "icon" => "file-code"),
        array("name" => "MDN Web Docs Reference", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "HTML5 semantic markup and structure",
        "CSS3 styling and layout techniques",
        "JavaScript programming fundamentals",
        "Responsive web design principles",
        "Modern CSS frameworks and preprocessors",
        "Build a complete portfolio website"
    );
    break;
        
    case "JavaScript Mastery":
    $playlist = array(
        array("title" => "JavaScript Basics", "videoId" => "W6NZfCO5SIk"),
        array("title" => "DOM Manipulation", "videoId" => "FIORjGvT0kk"),
        array("title" => "Async JavaScript & APIs", "videoId" => "fvowySuuEIw"),
        array("title" => "Modern ES6+ Features", "videoId" => "NCwa_xi0Uuc"),
        array("title" => "Build a Weather App", "videoId" => "KqZGuzrY9D4")
    );
    $resources = array(
        array("name" => "JavaScript Reference Guide", "type" => "PDF", "size" => "2.8 MB", "icon" => "file-pdf"),
        array("name" => "Code Examples", "type" => "ZIP", "size" => "3.7 MB", "icon" => "file-code"),
        array("name" => "JavaScript Documentation", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Modern JavaScript syntax and features",
        "DOM manipulation and event handling",
        "Asynchronous programming with Promises",
        "ES6+ features like arrow functions, destructuring",
        "API integration and JSON handling",
        "Build a complete weather application"
    );
    break;
        
    case "C++ Programming":
    $playlist = array(
        array("title" => "C++ Setup & First Program", "videoId" => "ZzaPdXTrSb8"),
        array("title" => "Variables & Data Types", "videoId" => "8jLOx1hD3_o"),
        array("title" => "Functions & OOP Basics", "videoId" => "wN0x9eZLix4"),
        array("title" => "STL & Templates", "videoId" => "okhdtEk1iKk"),
        array("title" => "Build a Bank System", "videoId" => "Rub-JsjMhWY")
    );
    $resources = array(
        array("name" => "C++ Cheat Sheet", "type" => "PDF", "size" => "1.9 MB", "icon" => "file-pdf"),
        array("name" => "Code Samples", "type" => "ZIP", "size" => "4.5 MB", "icon" => "file-code"),
        array("name" => "C++ Reference", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "C++ syntax and compilation process",
        "Variables, data types, and memory management",
        "Object-Oriented Programming principles",
        "Standard Template Library (STL) usage",
        "Template programming basics",
        "Build a banking system application"
    );
    break;
        
    case "UI/UX Design Fundamentals":
    $playlist = array(
        array("title" => "Design Principles", "videoId" => "c9Wg6Cb_YlU"),
        array("title" => "User Research Methods", "videoId" => "ZK86XQ1iFVs"),
        array("title" => "Wireframing & Prototyping", "videoId" => "_2LLXnUdUIc"),
        array("title" => "Figma Tutorial", "videoId" => "uQsyobT2Rv8"),
        array("title" => "Design Portfolio Project", "videoId" => "agbh1wbfJt8")
    );
    $resources = array(
        array("name" => "UI/UX Resources", "type" => "PDF", "size" => "2.4 MB", "icon" => "file-pdf"),
        array("name" => "Design Templates", "type" => "ZIP", "size" => "3.1 MB", "icon" => "file-code"),
        array("name" => "Design Inspiration", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Design thinking and user-centered approach",
        "User research and persona creation",
        "Wireframing and prototyping techniques",
        "Figma tool mastery",
        "Color theory and typography principles",
        "Build a professional design portfolio"
    );
    break;
        
    case "Graphic Design Principles":
    $playlist = array(
        array("title" => "Color Theory", "videoId" => "YeI6Wqn4I78"),
        array("title" => "Typography Guide", "videoId" => "bD7whayQgYg"),
        array("title" => "Layout Design", "videoId" => "a5KYlHNKQB8"),
        array("title" => "Brand Identity", "videoId" => "9EPTM91TBDU"),
        array("title" => "Logo Design", "videoId" => "l9_BM1opTj8") 
    );
    $resources = array(
        array("name" => "Design Principles Guide", "type" => "PDF", "size" => "2.2 MB", "icon" => "file-pdf"),
        array("name" => "Design Assets", "type" => "ZIP", "size" => "4.8 MB", "icon" => "file-code"),
        array("name" => "Design Resources", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Color theory and psychology",
        "Typography principles and pairing",
        "Layout and composition techniques",
        "Brand identity development",
        "Visual hierarchy and balance",
        "Create a professional logo design"
    );
    break;
        
    case "Adobe Photoshop Pro":
    $playlist = array(
        array("title" => "Photoshop Interface", "videoId" => "Dam4wNiyPII"),
        array("title" => "Photo Editing Techniques", "videoId" => "dVThXY45jGI"),
        array("title" => "Advanced Selections", "videoId" => "X-4IFMG-_nQ"),
        array("title" => "Layers & Masking", "videoId" => "sbS5oUuGbGY"),
        array("title" => "Digital Painting Project", "videoId" => "ZOQ0A46IAGI")
    );
    $resources = array(
        array("name" => "Photoshop Shortcuts", "type" => "PDF", "size" => "1.5 MB", "icon" => "file-pdf"),
        array("name" => "Practice Files", "type" => "ZIP", "size" => "6.2 MB", "icon" => "file-code"),
        array("name" => "Adobe Help Center", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Photoshop interface and tools mastery",
        "Professional photo editing techniques",
        "Advanced selection and masking",
        "Layer management and blending modes",
        "Digital painting and drawing skills",
        "Complete photo restoration project"
    );
    break;
        
    case "Figma for Beginners":
    $playlist = array(
        array("title" => "Figma Basics", "videoId" => "bI6q16ffdgQ&t=160s"),
        array("title" => "Components & variants", "videoId" => "aGvWDDPsjUM"),
        array("title" => "Prototyping", "videoId" => "UUsysuFmVrA"),
        array("title" => "Collaboration Features", "videoId" => "d7eRJN8FuLQ"),
        array("title" => "Mobile App Design", "videoId" => "PeGfX7W1mJk")
    );
    $resources = array(
        array("name" => "Figma Handbook", "type" => "PDF", "size" => "2.3 MB", "icon" => "file-pdf"),
        array("name" => "UI Kit", "type" => "ZIP", "size" => "3.9 MB", "icon" => "file-code"),
        array("name" => "Figma Community", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Figma interface and tools",
        "Component-based design systems",
        "Interactive prototyping",
        "Team collaboration workflows",
        "Design handoff to developers",
        "Design a complete mobile app interface"
    );
    break;
        
    case "Digital Marketing 101":
    $playlist = array(
        array("title" => "Marketing Fundamentals", "videoId" => "h95cQkEWBx0"),
        array("title" => "SEO Strategies", "videoId" => "xsVTqzratPs"),
        array("title" => "Social Media Marketing", "videoId" => "RmwI_QqcPQc"),
        array("title" => "Google Ads Basics", "videoId" => "_47prikuh_I"),
        array("title" => "Create Marketing Campaign", "videoId" => "0VtSDWsqJbM")
    );
    $resources = array(
        array("name" => "Marketing Guide", "type" => "PDF", "size" => "2.1 MB", "icon" => "file-pdf"),
        array("name" => "Templates", "type" => "极速飞艇", "size" => "3.5 MB", "icon"=> "file-code"),
        array("name" => "Industry Resources", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Digital marketing fundamentals",
        "SEO optimization techniques",
        "Social media strategy development",
        "Google Ads campaign management",
        "Content marketing principles",
        "Create a complete marketing plan"
    );
    break;
    
    case "Entrepreneurship Basics":
    $playlist = array(
        array("title" => "Business Ideation", "videoId" => "aozlwC3XwfY"),
        array("title" => "Business Planning", "videoId" => "ZEMbKzy7FD8"),
        array("title" => "Funding Strategies", "videoId" => "2b-H6HWRtBo"),
        array("title" => "Marketing & Sales", "videoId" => "ZYw52nVZl_0"),
        array("title" => "Pitch Deck Creation", "videoId" => "SB16xgtFmco")
    );
    $resources = array(
        array("name" => "Business Plan Template", "type" => "PDF", "size" => "1.9 MB", "icon" => "file-pdf"),
        array("name" => "Financial Models", "type" => "ZIP", "size" => "3.8 MB", "icon" => "file-code"),
        array("name" => "Startup Resources", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Business idea validation",
        "Business plan development",
        "Funding and investment strategies",
        "Market research techniques",
        "Sales and marketing fundamentals",
        "Create an investor pitch deck"
    );
    break;
        
    case "Financial Planning":
    $playlist = array(
        array("title" => "Personal Finance Basics", "videoId" => "UcAY6qRHlw0"),
        array("title" => "Investment Strategies", "videoId" => "8zWQ9aXmeaY"),
        array("title" => "Retirement Planning", "videoId" => "hRhKNiu6k7A"),
        array("title" => "Tax Optimization", "videoId" => "Se2aQUbRuwI"),
        array("title" => "Financial Plan Project", "videoId" => "QSlta0EnGJo")
    );
    $resources = array(
        array("name" => "Financial Planning Guide", "type" => "PDF", "size" => "2.2 MB", "icon" => "file-pdf"),
        array("name" => "Budget Templates", "type" => "ZIP", "size" => "2.9 MB", "icon" => "file-code"),
        array("name" => "Financial Calculators", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Personal financial management",
        "Investment portfolio building",
        "Retirement planning strategies",
        "Tax optimization techniques",
        "Risk management principles",
        "Create a comprehensive financial plan"
    );
    break;
        
    case "Project Management":
    $playlist = array(
        array("title" => "PM Fundamentals", "videoId" => "ThDdHETxA-g"),
        array("title" => "Agile Methodology", "videoId" => "WjwEh15M5Rw"),
        array("title" => "Risk Management", "videoId" => "kXkVV7PFWgE"),
        array("title" => "Team Leadership", "videoId" => "ypLw8he1Xh0"),
        array("title" => "Project Plan Development", "videoId" => "qb80N-HfKbk")
    );
    $resources = array(
        array("name" => "PM Templates", "type" => "PDF", "size" => "2.5 MB", "icon" => "file-pdf"),
        array("name" => "Project Documents", "type" => "ZIP", "size" => "4.1 MB", "icon" => "file-code"),
        array("name" => "PMI Resources", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Project management methodologies",
        "Agile and Scrum frameworks",
        "Risk identification and mitigation",
        "Team leadership and communication",
        "Project scheduling and budgeting",
        "Develop complete project plans"
    );
    break;
        
    case "Data Science Essentials":
    $playlist = array(
        array("title" => "Data Analysis Basics", "videoId" => "yZvFH7B6gKI"),
        array("title" => "Statistical Methods", "videoId" => "d2vZ4UevNcs"),
        array("title" => "Data Visualization", "videoId" => "l7cAdp0f4X0"),
        array("title" => "Machine Learning Intro", "videoId" => "ukzFI9rgwfU"),
        array("title" => "Data Science Project", "videoId" => "YAwiLoY8i-s")
    );
    $resources = array(
        array("name" => "Data Science Handbook", "type" => "PDF", "size" => "2.5 MB", "icon" => "file-pdf"),
        array("name" => "Dataset Files", "type" => "ZIP", "size" => "5.2 MB", "icon" => "file-code"),
        array("name" => "Data Science Community", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Data analysis fundamentals",
        "Statistical modeling techniques",
        "Data visualization principles",
        "Machine learning basics",
        "Python for data science",
        "Complete data analysis project"
    );
    break;
        
    case "Machine Learning Basics":
    $playlist = array(
        array("title" => "ML Introduction", "videoId" => "KNAWp2S3w94"),
        array("title" => "Supervised Learning", "videoId" => "LKlOH8OLLcw"),
        array("title" => "Neural Networks", "videoId" => "mlk0rddP3L4"),
        array("title" => "Model Evaluation", "videoId" => "lt1YxJ_8Jzs"),
        array("title" => "ML Project", "videoId" => "Hr06nSA-qww")
    );
    $resources = array(
        array("name" => "ML Algorithms Guide", "type" => "PDF", "size" => "2.8 MB", "icon" => "file-pdf"),
        array("name" => "Code Examples", "type" => "ZIP", "size" => "6.5 MB", "icon" => "file-code"),
        array("name" => "ML Resources", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Machine learning fundamentals",
        "Supervised learning algorithms",
        "Neural network basics",
        "Model training and evaluation",
        "Feature engineering techniques",
        "Build a complete ML model"
    );
    break;
        
    case "Data Visualization":
    $playlist = array(
        array("title" => "Visualization Principles", "videoId" => "MiiANxRHSv4"),
        array("title" => "Chart Types & Uses", "videoId" => "csXmVBw8cdo"),
        array("title" => "Dashboard Design", "videoId" => "proZkvEICXU"),
        array("title" => "Interactive Visualizations", "videoId" => "ZPmdUfOcjbk"),
        array("title" => "Viz Project", "videoId" => "D3QpqEcp8Ao")
    );
    $resources = array(
        array("name" => "Visualization Guide", "type" => "PDF", "size" => "2.3 MB", "icon" => "file-pdf"),
        array("name" => "Chart Templates", "type" => "ZIP", "size" => "4.7 MB", "icon" => "file-code"),
        array("name" => "Data Viz Gallery", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Data visualization principles",
        "Chart selection and design",
        "Dashboard creation techniques",
        "Interactive visualization tools",
        "Color theory for data viz",
        "Create comprehensive dashboards"
    );
    break;
        
    case "Big Data Fundamentals":
    $playlist = array(
        array("title" => "Big Data Concepts", "videoId" => "yHxi-oHAMaU"),
        array("title" => "Hadoop Ecosystem", "videoId" => "iANBytZ26MI"),
        array("title" => "Spark Framework", "videoId" => "v_uodKAywXA"),
        array("title" => "Data Processing", "videoId" => "urxsku2V9VI"),
        array("title" => "Big Data Project", "videoId" => "2i_lzXa2LAY")
    );
    $resources = array(
        array("name" => "Big Data Reference", "type" => "PDF", "size" => "2.6 MB", "icon" => "file-pdf"),
        array("name" => "Sample Datasets", "type" => "ZIP", "size" => "7.1 MB", "icon" => "file-code"),
        array("name" => "Big Data Tools", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Big data concepts and challenges",
        "Hadoop ecosystem components",
        "Spark framework fundamentals",
        "Distributed data processing",
        "Data storage solutions",
        "Complete big data processing project"
    );
    break;
        
    case "Ethical Hacking":
    $playlist = array(
        array("title" => "Hacking Ethics", "videoId" => "Uw9IPEL67cI"),
        array("title" => "Network Security", "videoId" => "NQ1cvwEvh44"),
        array("title" => "Penetration Testing", "videoId" => "-e_eDYoJbsk"),
        array("title" => "Security Tools", "videoId" => "cZk2S6mgU0o"),
        array("title" => "Security Assessment", "videoId" => "QXSyH4lx6Sk")
    );
    $resources = array(
        array("name" => "Ethical Hacking Guide", "type" => "PDF", "size" => "2.4 MB", "icon" => "file-pdf"),
        array("name" => "Security Tools", "type" => "ZIP", "size" => "5.8 MB", "icon" => "file-code"),
        array("name" => "Security Resources", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Ethical hacking principles",
        "Network security fundamentals",
        "Penetration testing methodologies",
        "Security assessment tools",
        "Vulnerability identification",
        "Conduct security assessment"
    );
    break;
        
    case "Network Security":
    $playlist = array(
        array("title" => "Network Fundamentals", "videoId" => "NIRXtMg-0z8"),
        array("title" => "Firewalls & VPNs", "videoId" => "3G2bDQaqwyk"),
        array("title" => "Network Hardening", "videoId" => "XPmA846tIzQ"),
        array("title" => "Intrusion Detection", "videoId" => "dfVAi87BSEs"),
        array("title" => "Security Protocols", "videoId" => "G9Px24hHlUA")
    );
    $resources = array(
        array("name" => "Network Security Handbook", "type" => "PDF", "size" => "2.7 MB", "icon" => "file-pdf"),
        array("name" => "Configuration Files", "type" => "ZIP", "size" => "4.9 MB", "icon" => "file-code"),
        array("name" => "Network Monitoring Tools", "type" => "PDF", "size" => "1.9 MB", "icon" => "file-pdf")
    );
    $learning_outcomes = array(
        "Network security principles",
        "Firewall configuration",
        "Network hardening techniques",
        "VPN implementation",
        "Intrusion detection systems",
        "Security protocol implementation"
    );
    break;
        
    case "Cyber Defense Strategies":
    $playlist = array(
        array("title" => "Threat Landscape", "videoId" => "6atu2uBpbFY"),
        array("title" => "Defense Mechanisms", "videoId" => "BdluJhRaAMA"),
        array("title" => "Incident Response", "videoId" => "YZSM3YPn998"),
        array("title" => "Security Operations", "videoId" => "Kk9fTI70lkc"),
        array("title" => "Defense Plan", "videoId" => "FxjGktOwTQM")
    );
    $resources = array(
        array("name" => "Cyber Defense Guide", "type" => "PDF", "size" => "2.9 MB", "icon" => "file-pdf"),
        array("name" => "Case Studies", "type" => "ZIP", "size" => "5.3 MB", "icon" => "file-code"),
        array("name" => "Defense Resources", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Cyber threat landscape",
        "Defense-in-depth strategies",
        "Incident response procedures",
        "Security operations center",
        "Threat intelligence",
        "Develop cyber defense plan"
    );
    break;
        
    case "Cryptography Basics":
    $playlist = array(
        array("title" => "Crypto Fundamentals", "videoId" => "jhXCTbFnK8o"),
        array("title" => "Encryption Algorithms", "videoId" => "o_g-M7UBqI8"),
        array("title" => "Digital Signatures", "videoId" => "_zyKvPvh808"),
        array("title" => "Crypto Applications", "videoId" => "NuyzuNBFWxQ"),
        array("title" => "Security Implementation", "videoId" => "2oXKjPwBSUk")
    );
    $resources = array(
        array("name" => "Cryptography Reference", "type" => "PDF", "size" => "2.5 MB", "icon" => "file-pdf"),
        array("name" => "Crypto Tools", "type" => "ZIP", "size" => "4.6 MB", "icon" => "file-code"),
        array("name" => "Crypto Standards", "type" => "Web Link", "size" => "", "icon" => "link")
    );
    $learning_outcomes = array(
        "Cryptography fundamentals",
        "Encryption algorithms",
        "Digital signature systems",
        "Cryptographic protocols",
        "Key management",
        "Implement security solutions"
    );
    break;
        
    default:
        $playlist = array(
            array("title" => "Introduction to " . $course_name, "videoId" => "rfscVS0vtbw"),
            array("title" => $course_name . " Part 1", "videoId" => "khKv-8q7YmY"),
            array("title" => $course_name . " Part 2", "videoId" => "daefaLgNkw0"),
            array("title" => $course_name . " Projects", "videoId" => "9Os0o3wzS_I")
        );
        $resources = array(
            array("name" => $course_name . " Resources", "type" => "PDF", "size" => "2.0 MB", "icon" => "file-pdf"),
            array("name" => "Course Materials", "type" => "ZIP", "size" => "4.0 MB", "icon" => "file-code"),
            array("name" => "Additional Resources", "type" => "Web Link", "size" => "", "icon" => "link")
        );
} 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course_data['title']); ?> - LearnIT</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #924ede;
            --secondary: #f8f9fc;
            --accent: #1cc88a;
            --text-dark: #060a25;
            --text-light: #d1d3e2;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Nunito', sans-serif;
        }
        
        body {
            background-color: var(--secondary);
            color: var(--text-dark);
        }
        
        header {
            background-color: #21042a;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }
        
        .logo {
            font-weight: 800;
            font-size: 1.5rem;
        }
        
        .course-container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .course-header {
            background: linear-gradient(135deg, var(--primary) 0%, #224abe 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .course-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .course-meta {
            display: flex;
            gap: 20px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            font-size: 14px;
        }
        
        .meta-item i {
            margin-right: 8px;
        }
        
        .video-container {
            width: 100%;
            background-color: #000;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 30px;
            position: relative;
            padding-top: 56.25%; 
        }
        
        .video-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
        }
        
        .playlist-container {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }
        
        .playlist-section {
            flex: 1;
            min-width: 300px;
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        }
        
        .playlist-section h2 {
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .playlist-videos {
            list-style: none;
        }
        
        .playlist-videos li {
            margin-bottom: 10px;
        }
        
        .playlist-videos a {
            display: block;
            padding: 10px 15px;
            background-color: #f5f5f5;
            border-radius: 5px;
            color: var(--text-dark);
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .playlist-videos a:hover, .playlist-videos a.active {
            background-color: var(--primary);
            color: white;
        }
        
        .course-description {
            flex: 2;
            min-width: 300px;
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        }
        
        .course-description h2 {
            margin-bottom: 15px;
            font-size: 22px;
        }
        
        .course-description p {
            line-height: 1.6;
            color: #555;
            margin-bottom: 15px;
        }
        
        .resources-section {
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            margin-top: 30px;
        }
        
        .resources-section h2 {
            margin-bottom: 20px;
            font-size: 22px;
        }
        
        .resource-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 1px solid #eee;
            border-radius: 5px;
            margin-bottom: 10px;
            transition: all 0.3s;
        }
        
        .resource-item:hover {
            border-color: var(--primary);
        }
        
        .resource-icon {
            width: 40px;
            height: 40px;
            background-color: #f5f5f5;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: var(--primary);
        }
        
        .resource-info h3 {
            font-size: 16px;
            margin-bottom: 5px;
        }
        
        .resource-info p {
            font-size: 14px;
            color: #777;
        }
        
        .rating-section {
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            margin-top: 30px;
        }

        .rating-section h2 {
            margin-bottom: 20px;
            font-size: 22px;
        }

        .star-rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            margin: 20px 0;
        }

        .star-rating input {
            display: none;
        }

        .star-rating label {
            cursor: pointer;
            width: 30px;
            height: 30px;
            margin: 0 2px;
            color: #d1d3e2;
            font-size: 24px;
            transition: color 0.2s;
        }

        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #f1c40f;
        }

        .submit-rating {
            padding: 10px 20px;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s;
        }

        .submit-rating:hover {
            background-color: #224abe;
        }

        .average-rating {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .avg-stars {
            color: #f1c40f;
            font-size: 24px;
            margin-bottom: 10px;
        }

        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }

        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        
        .return-btn {
            display: inline-block;
            margin-top: 30px;
            padding: 12px 25px;
            background-color: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .return-btn:hover {
            background-color: #224abe;
            transform: translateY(-2px);
        }
        
        .access-denied {
            text-align: center;
            padding: 40px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        }
        
        @media (max-width: 768px) {
            .playlist-container {
                flex-direction: column;
            }
            
            .course-header, .course-description, .resources-section, .rating-section {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="logo">LearnIT</div>
        <h1>Course Content</h1>
    </header>
    
    <div class="course-container">
        <div class="course-header">
            <h1><?php echo htmlspecialchars($course_data['title']); ?></h1>
            <p><?php echo htmlspecialchars($course_data['description']); ?></p>
            
            <div class="course-meta">
                <div class="meta-item">
                    <i class="fas fa-clock"></i>
                    <span><?php echo htmlspecialchars($course_data['duration_hours']); ?> Hours</span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-money-bill-wave"></i>
                    <span>₹<?php echo htmlspecialchars($course_data['price']); ?></span>
                </div>
            </div>
        </div>
        
        <div class="video-container">
            <iframe id="main-video" src="https://www.youtube.com/embed/<?php echo $playlist[0]['videoId']; ?>" frameborder="0" allowfullscreen></iframe>
        </div>
        
        <div class="playlist-container">
            <div class="playlist-section">
                <h2>Course Videos</h2>
                <ul class="playlist-videos" id="video-playlist">
                    <?php foreach ($playlist as $index => $video): ?>
                    <li>
                        <a href="#" data-video="<?php echo $video['videoId']; ?>" class="<?php echo $index === 0 ? 'active' : ''; ?>">
                            <i class="fas fa-play-circle"></i> <?php echo $video['title']; ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <div class="course-description">
                <h2>About This Course</h2>
                <p><?php echo htmlspecialchars($course_data['description']); ?></p>
                
                <h2 style="margin-top: 20px;">What You'll Learn</h2>
                <ul style="margin-left: 20px; color: #555; line-height: 1.6;">
                    <li>Master fundamental concepts and techniques</li>
                    <li>Build real-world projects</li>
                    <li>Develop professional skills</li>
                    <li>Prepare for advanced topics</li>
                </ul>
            </div>
        </div>
        
        <div class="resources-section">
            <h2>Course Resources</h2>
            <div id="course-resources">
                <?php foreach ($resources as $resource): ?>
                <div class="resource-item">
                    <div class="resource-icon">
                        <i class="fas fa-<?php echo $resource['icon']; ?>"></i>
                    </div>
                    <div class="resource-info">
                        <h3><?php echo $resource['name']; ?></h3>
                        <p><?php echo $resource['type']; ?> <?php echo $resource['size'] ? '• ' . $resource['size'] : ''; ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Rating Section -->
        <div class="rating-section">
            <h2>Rate This Course</h2>
            
            <?php if (isset($rating_success)): ?>
                <div class="success-message"><?php echo $rating_success; ?></div>
            <?php endif; ?>
            
            <?php if (isset($rating_error)): ?>
                <div class="error-message"><?php echo $rating_error; ?></div>
            <?php endif; ?>
            
            <div class="rating-container">
                <p>How would you rate this course?</p>
                <form method="POST" action="">
                    <div class="star-rating">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" id="star-<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" 
                                <?php 
                                // Check if this star should be selected
                                if (isset($_POST['rating']) && $_POST['rating'] == $i) {
                                    echo 'checked';
                                } elseif (!isset($_POST['rating']) && $user_rating == $i) {
                                    echo 'checked';
                                }
                                ?> />
                            <label for="star-<?php echo $i; ?>" title="<?php echo $i; ?> stars">
                                <i class="fas fa-star"></i>
                            </label>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="course_id" value="<?php echo $course_data['course_id']; ?>">
                    <button type="submit" class="submit-rating">Submit Rating</button>
                </form>
            </div>
        </div>
        
        <a href="courses.php" class="return-btn">Back to Courses</a>
        <a href="homepage.php" class="return-btn">Back to Home</a>
    </div>

    <script>
        // Add event listeners to playlist items
        document.querySelectorAll('#video-playlist a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const videoId = this.getAttribute('data-video');
                
                // Update active state
                document.querySelectorAll('#video-playlist a').forEach(item => {
                    item.classList.remove('active');
                });
                this.classList.add('active');
                
                // Update video
                document.getElementById('main-video').src = `https://www.youtube.com/embed/${videoId}`;
            });
        });
    </script>
</body>
</html>