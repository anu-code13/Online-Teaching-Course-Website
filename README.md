# Online Teaching Course Website

A web-based online learning and course management platform built with **PHP** and **MySQL**. Students can browse courses, preview content, bookmark courses, enroll/make payments, and track their learning, while administrators can manage courses, categories, videos, students, enrollments, and reports.

## Features

### Student / User Features
- **Browse & Preview Courses:** Explore available courses (`courses.php`), view course previews (`course_preview.php`), and access course content (`content.php`).
- **User Accounts:** Register (`register.php`), log in (`login.php`), manage profile (`profile.php`), and view enrolled courses on the dashboard (`user-dashboard.php`).
- **Bookmarks & Enrollments:** Save courses to bookmarks (`bookmarks.php`) and complete course payments (`payment.php`, `payment_success.php`).
- **General Pages:** Home (`homepage.php`), About Us (`aboutus.php`), and Contact Us (`contactus.php`).

### Admin Features
- **Admin Dashboard:** Overview and management portal (`admin_login.php`, `admin_dashboard.php`).
- **Course & Content Management:** Add, edit, and manage courses (`add_course.php`, `edit_course.php`, `manage_courses.php`), categories (`manage_categories.php`), and videos (`manage_videos.php`).
- **Student & Enrollment Management:** View students (`students.php`, `student_details.php`), manage enrollments (`enrollments.php`), view reports (`reports.php`), and update site settings (`settings.php`).

## Tech Stack
- **Backend:** PHP (MySQLi)
- **Database:** MySQL (`learn_it.sql`)
- **Local Server:** XAMPP (Apache + MySQL)

## Setup Instructions

1. **Place the project in XAMPP:**
   Clone or copy this folder into your XAMPP `htdocs` directory (e.g., `C:\xampp\htdocs\project`).
2. **Start Apache & MySQL:**
   Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. **Import the Database:**
   - Open `http://localhost/phpmyadmin` in your browser.
   - Create a new database named `learn_it`.
   - Select `learn_it`, go to the **Import** tab, and import `learn_it.sql`.
4. **Database Configuration:**
   `db_connect.php` is configured for default XAMPP settings (`localhost`, user `root`, empty password, database `learn_it`). Update it if your MySQL credentials differ.
5. **Run the Website:**
   Open `http://localhost/project/homepage.php` in your browser.
