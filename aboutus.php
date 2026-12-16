<?php
require 'config.php'; // include session + DB connection
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>About Us | LearnIT</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary: #6a5acd;
      --primary-dark: #4b0082;
      --secondary: #4b0082;
      --light: #f9f9ff;
      --dark: #333;
      --shadow: 0px 4px 8px rgba(0,0,0,0.1);
    }
    
    body {
      font-family: 'Arial', sans-serif;
      margin: 0;
      padding: 0;
      background: var(--light);
      color: var(--dark);
      overflow-x: hidden;
    }
    
    header {
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
      color: #fff;
      text-align: center;
      padding: 4rem 2rem;
      position: relative;
      overflow: hidden;
    }
    
    header::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,128L48,117.3C96,107,192,85,288,112C384,139,480,213,576,218.7C672,224,768,160,864,138.7C960,117,1056,139,1152,149.3C1248,160,1344,160,1392,160L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
      background-size: cover;
      background-position: center;
      opacity: 0.2;
    }
    
    header h1 {
      margin: 0;
      font-size: 3rem;
      animation: fadeInDown 1s ease;
    }
    
    header p {
      font-size: 1.2rem;
      max-width: 600px;
      margin: 1rem auto;
      animation: fadeInUp 1s ease 0.3s both;
    }
    
    .container {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: center;
      padding: 3rem 2rem;
      gap: 3rem;
    }
    
    .text-section {
      flex: 1;
      min-width: 300px;
      opacity: 0;
      transform: translateY(30px);
      transition: opacity 0.8s ease, transform 0.8s ease;
    }
    
    .text-section.visible {
      opacity: 1;
      transform: translateY(0);
    }
    
    .text-section h2 {
      color: var(--secondary);
      margin-bottom: 1.5rem;
      position: relative;
      display: inline-block;
    }
    
    .text-section h2::after {
      content: '';
      position: absolute;
      bottom: -10px;
      left: 0;
      width: 50px;
      height: 3px;
      background: var(--primary);
      transition: width 0.3s ease;
    }
    
    .text-section:hover h2::after {
      width: 100%;
    }
    
    .text-section p {
      margin-bottom: 1.2rem;
      line-height: 1.7;
    }
    
    .btn {
      display: inline-block;
      padding: 0.8rem 1.8rem;
      background: var(--primary);
      color: #fff;
      border-radius: 30px;
      text-decoration: none;
      transition: all 0.3s ease;
      box-shadow: var(--shadow);
      position: relative;
      overflow: hidden;
    }
    
    .btn::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
      transition: 0.5s;
    }
    
    .btn:hover::before {
      left: 100%;
    }
    
    .btn:hover {
      background: var(--primary-dark);
      transform: translateY(-3px);
      box-shadow: 0 10px 20px rgba(0,0,0,0.15);
    }
    
    .features {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }
    
    .feature-item {
      display: flex;
      align-items: center;
      gap: 1rem;
      padding: 0.8rem;
      border-radius: 8px;
      transition: all 0.3s ease;
      cursor: pointer;
    }
    
    .feature-item:hover {
      background: rgba(107, 90, 205, 0.1);
      transform: translateX(5px);
    }
    
    .feature-icon {
      width: 40px;
      height: 40px;
      background: var(--primary);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      flex-shrink: 0;
    }
    
    .stats {
      display: flex;
      justify-content: center;
      gap: 2rem;
      padding: 3rem 2rem;
      flex-wrap: wrap;
      background: rgba(107, 90, 205, 0.05);
      border-radius: 15px;
      margin: 2rem;
    }
    
    .stat-box {
      background: #fff;
      border-radius: 15px;
      padding: 2rem;
      box-shadow: var(--shadow);
      text-align: center;
      width: 200px;
      transition: all 0.3s ease;
      opacity: 0;
      transform: translateY(30px);
    }
    
    .stat-box.visible {
      opacity: 1;
      transform: translateY(0);
    }
    
    .stat-box:hover {
      transform: translateY(-10px);
      box-shadow: 0 15px 30px rgba(0,0,0,0.15);
    }
    
    .stat-icon {
      font-size: 2.5rem;
      color: var(--primary);
      margin-bottom: 1rem;
    }
    
    .stat-box h3 {
      font-size: 2.5rem;
      color: var(--primary);
      margin: 0.5rem 0;
      font-weight: 700;
    }
    
    .stat-box p {
      margin: 0;
      font-weight: 500;
    }
    
    .testimonials {
      padding: 4rem 2rem;
      background: rgba(107, 90, 205, 0.05);
      text-align: center;
    }
    
    .testimonials h2 {
      color: var(--secondary);
      margin-bottom: 3rem;
    }
    
    .testimonial-container {
      max-width: 800px;
      margin: 0 auto;
      position: relative;
    }
    
    .testimonial {
      background: white;
      padding: 2rem;
      border-radius: 15px;
      box-shadow: var(--shadow);
      display: none;
    }
    
    .testimonial.active {
      display: block;
      animation: fadeIn 0.5s ease;
    }
    
    .testimonial-text {
      font-style: italic;
      margin-bottom: 1.5rem;
      position: relative;
      padding: 0 2rem;
    }
    
    .testimonial-text::before,
    .testimonial-text::after {
      content: '"';
      font-size: 3rem;
      color: var(--primary);
      opacity: 0.3;
      position: absolute;
    }
    
    .testimonial-text::before {
      top: -1rem;
      left: 0;
    }
    
    .testimonial-text::after {
      bottom: -2rem;
      right: 0;
    }
    
    .testimonial-author {
      font-weight: bold;
      color: var(--secondary);
    }
    
    .testimonial-nav {
      margin-top: 2rem;
      display: flex;
      justify-content: center;
      gap: 1rem;
    }
    
    .testimonial-dot {
      width: 12px;
      height: 12px;
      border-radius: 50%;
      background: #ccc;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    
    .testimonial-dot.active {
      background: var(--primary);
      transform: scale(1.3);
    }
    
    .interactive-demo {
      padding: 4rem 2rem;
      text-align: center;
      background: white;
    }
    
    .interactive-demo h2 {
      color: var(--secondary);
      margin-bottom: 2rem;
    }
    
    .demo-container {
      max-width: 800px;
      margin: 0 auto;
      background: var(--light);
      padding: 2rem;
      border-radius: 15px;
      box-shadow: var(--shadow);
    }
    
    .path-selector {
      display: flex;
      justify-content: center;
      gap: 1rem;
      margin-bottom: 2rem;
    }
    
    .path-btn {
      padding: 0.8rem 1.5rem;
      background: white;
      border: 2px solid var(--primary);
      border-radius: 30px;
      cursor: pointer;
      transition: all 0.3s ease;
      font-weight: bold;
    }
    
    .path-btn.active {
      background: var(--primary);
      color: white;
    }
    
    .path-content {
      display: none;
      text-align: left;
      padding: 1.5rem;
      background: white;
      border-radius: 10px;
    }
    
    .path-content.active {
      display: block;
      animation: fadeIn 0.5s ease;
    }
    
    .path-content h3 {
      color: var(--primary);
      margin-top: 0;
    }
    
    footer {
      text-align: center;
      background: var(--dark);
      color: white;
      padding: 2rem;
      margin-top: 2rem;
    }
    
    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }
    
    @keyframes fadeInUp {
      from { 
        opacity: 0;
        transform: translateY(20px);
      }
      to { 
        opacity: 1;
        transform: translateY(0);
      }
    }
    
    @keyframes fadeInDown {
      from { 
        opacity: 0;
        transform: translateY(-20px);
      }
      to { 
        opacity: 1;
        transform: translateY(0);
      }
    }
    
    @media (max-width: 768px) {
      header h1 {
        font-size: 2.2rem;
      }
      
      .container {
        flex-direction: column;
      }
      
      .stats {
        gap: 1.5rem;
      }
      
      .stat-box {
        width: 140px;
        padding: 1.5rem 1rem;
      }
      
      .path-selector {
        flex-direction: column;
        align-items: center;
      }
    }
  </style>
</head>
<body>

  <header>
    <h1>About Us</h1>
    <p>Welcome to LearnIT – Learn Anytime, Anywhere!</p>
  </header>

  <div class="container">
    <div class="text-section">
      <h2>Who We Are</h2>
      <p>At <b>LearnIT</b>, we are passionate about making education simple, flexible, and accessible to everyone. 
      We provide high-quality courses across different subjects, carefully managed by our Admin team.</p>
      <p><b>Admin:</b> Handles everything from course management to user support, ensuring smooth learning for everyone.</p>
      <p><b>Users (Students):</b> Learn, explore, and grow with our easy-to-use platform designed to empower you with knowledge.</p>
      <a href="courses.php" class="btn">Explore Courses</a>
    </div>
    <div class="text-section">
      <h2>Why Choose LearnIT?</h2>
      <div class="features">
        <div class="feature-item">
          <div class="feature-icon">
            <i class="fas fa-book"></i>
          </div>
          <p>Wide variety of courses for all levels</p>
        </div>
        <div class="feature-item">
          <div class="feature-icon">
            <i class="fas fa-cogs"></i>
          </div>
          <p>Expertly managed content</p>
        </div>
        <div class="feature-item">
          <div class="feature-icon">
            <i class="fas fa-chart-line"></i>
          </div>
          <p>Career growth opportunities</p>
        </div>
        <div class="feature-item">
          <div class="feature-icon">
            <i class="fas fa-clock"></i>
          </div>
          <p>24/7 access to learning</p>
        </div>
      </div>
    </div>
  </div>

  <div class="stats">
    <div class="stat-box">
      <div class="stat-icon">
        <i class="fas fa-book-open"></i>
      </div>
      <h3 id="stat1">0</h3>
      <p>Online Courses</p>
    </div>
    <div class="stat-box">
      <div class="stat-icon">
        <i class="fas fa-user-graduate"></i>
      </div>
      <h3 id="stat2">0</h3>
      <p>Brilliant Students</p>
    </div>
    <div class="stat-box">
      <div class="stat-icon">
        <i class="fas fa-award"></i>
      </div>
      <h3 id="stat3">98%</h3>
      <p>Completion Rate</p>
    </div>
    <div class="stat-box">
      <div class="stat-icon">
        <i class="fas fa-briefcase"></i>
      </div>
      <h3 id="stat4">100%</h3>
      <p>Job Placement</p>
    </div>
  </div>

  <section class="interactive-demo">
    <h2>Find Your Learning Path</h2>
    <div class="demo-container">
      <div class="path-selector">
        <div class="path-btn active" data-path="beginner">Beginner</div>
        <div class="path-btn" data-path="intermediate">Intermediate</div>
        <div class="path-btn" data-path="advanced">Advanced</div>
      </div>
      
      <div class="path-content active" id="beginner-path">
        <h3>Start Your Journey</h3>
        <p>Our beginner courses are designed for those new to the subject. You'll learn foundational concepts through interactive lessons and hands-on projects.</p>
        <p>Recommended first courses:</p>
        <ul>
          <li>Introduction to Programming</li>
          <li>Web Development Basics</li>
          <li>Digital Literacy Fundamentals</li>
        </ul>
      </div>
      
      <div class="path-content" id="intermediate-path">
        <h3>Build Your Skills</h3>
        <p>Take your knowledge to the next level with our intermediate courses. These build on foundational concepts and introduce more complex topics.</p>
        <p>Popular intermediate courses:</p>
        <ul>
          <li>Data Structures & Algorithms</li>
          <li>UI/UX Design Principles</li>
          <li>Database Management</li>
        </ul>
      </div>
      
      <div class="path-content" id="advanced-path">
        <h3>Master Your Craft</h3>
        <p>Our advanced courses are designed for those looking to achieve expertise in their field. These courses cover specialized topics and real-world applications.</p>
        <p>Advanced course offerings:</p>
        <ul>
          <li>Machine Learning Applications</li>
          <li>Cloud Architecture & Deployment</li>
          <li>Advanced Software Engineering</li>
        </ul>
      </div>
    </div>
  </section>

  <section class="testimonials">
    <h2>What Our Students Say</h2>
    <div class="testimonial-container">
      <div class="testimonial active">
        <p class="testimonial-text">LearnIT transformed my career. The courses are well-structured and the support is amazing. I landed my dream job within months of completing my course!</p>
        <p class="testimonial-author">- James Wilson, Software Developer</p>
      </div>
      <div class="testimonial">
        <p class="testimonial-text">As a busy professional, the flexibility to learn at my own pace was crucial. LearnIT's platform is intuitive and the content is top-notch.</p>
        <p class="testimonial-author">- Emily Rodriguez, Marketing Manager</p>
      </div>
      <div class="testimonial">
        <p class="testimonial-text">The self-paced learning approach helped me balance my studies with my full-time job. I could revisit difficult concepts until I mastered them.</p>
        <p class="testimonial-author">- David Kim, Data Analyst</p>
      </div>
      <div class="testimonial-nav">
        <div class="testimonial-dot active" data-index="0"></div>
        <div class="testimonial-dot" data-index="1"></div>
        <div class="testimonial-dot" data-index="2"></div>
      </div>
    </div>
  </section>

  <footer>
    <p>© <?php echo date("Y"); ?> LearnIT | All rights reserved.</p>
  </footer>

  <script>
    // Scroll animation
    function checkVisibility() {
      const elements = document.querySelectorAll('.text-section, .stat-box');
      
      elements.forEach(element => {
        const position = element.getBoundingClientRect();
        
        // If element is in viewport
        if(position.top < window.innerHeight - 100) {
          element.classList.add('visible');
        }
      });
    }
    
    // Initialize on load
    window.addEventListener('load', checkVisibility);
    window.addEventListener('scroll', checkVisibility);
    
    // Animated counters
    function animateCounter(el, target, duration, isPercentage = false) {
      let startTime = null;
      const startValue = 0;
      
      function step(timestamp) {
        if (!startTime) startTime = timestamp;
        const progress = Math.min((timestamp - startTime) / duration, 1);
        const value = Math.floor(progress * (target - startValue) + startValue);
        
        if (isPercentage && progress >= 1) {
          el.textContent = target + '%';
        } else {
          el.textContent = value.toLocaleString();
        }
        
        if (progress < 1) {
          window.requestAnimationFrame(step);
        }
      }
      
      window.requestAnimationFrame(step);
    }
    
    function initCounters() {
      const stat1 = document.getElementById('stat1');
      const stat2 = document.getElementById('stat2');
      const stat3 = document.getElementById('stat3');
      const stat4 = document.getElementById('stat4');
      
      // Check if counters are in view
      const position = stat1.getBoundingClientRect();
      
      if (position.top < window.innerHeight - 100 && stat1.textContent === '0') {
        animateCounter(stat1, 10000, 2000);
        animateCounter(stat2, 40000, 2000);
        animateCounter(stat3, 98, 2000, true);
        animateCounter(stat4, 100, 2000, true);
      }
    }
    
    window.addEventListener('scroll', initCounters);
    
    // Testimonial slider
    const testimonials = document.querySelectorAll('.testimonial');
    const dots = document.querySelectorAll('.testimonial-dot');
    let currentTestimonial = 0;
    
    function showTestimonial(index) {
      testimonials.forEach(testimonial => testimonial.classList.remove('active'));
      dots.forEach(dot => dot.classList.remove('active'));
      
      testimonials[index].classList.add('active');
      dots[index].classList.add('active');
      currentTestimonial = index;
    }
    
    dots.forEach(dot => {
      dot.addEventListener('click', function() {
        const index = parseInt(this.getAttribute('data-index'));
        showTestimonial(index);
      });
    });
    
    // Auto-rotate testimonials
    setInterval(() => {
      currentTestimonial = (currentTestimonial + 1) % testimonials.length;
      showTestimonial(currentTestimonial);
    }, 5000);
    
    // Learning path selector
    const pathButtons = document.querySelectorAll('.path-btn');
    const pathContents = document.querySelectorAll('.path-content');
    
    pathButtons.forEach(button => {
      button.addEventListener('click', function() {
        const path = this.getAttribute('data-path');
        
        // Update buttons
        pathButtons.forEach(btn => btn.classList.remove('active'));
        this.classList.add('active');
        
        // Update content
        pathContents.forEach(content => content.classList.remove('active'));
        document.getElementById(`${path}-path`).classList.add('active');
      });
    });
    
    // Initialize counters on page load if they're already in view
    window.addEventListener('load', function() {
      checkVisibility();
      initCounters();
    });
  </script>

</body>
</html>