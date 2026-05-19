<?php
session_start();

// Redirect if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vitapaw - Contact Us</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.1.1/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Dancing_Script&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/authstyles.css">
    <style>
        /* Navigation Bar */
        .header-area {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
            background: transparent;
            opacity: 1;
            transition: all 0.3s ease;
        }

        .header-area.scrolled {
            background: transparent;
            box-shadow: 0 2px 10px rgba(17, 97, 245, 0);
        }

        .navbar {
            padding: 15px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: rgb(51, 78, 136);
        }

        .navbar-brand {
            font-family: 'Poppins', sans-serif;
            font-size: 24px;
            color: #fff;
            font-weight: 600;
            margin-left: 20px;
            display: flex;
            align-items: center;
            text-decoration: none;
        }

        .navbar-logo {
            width: 60px;
            height: auto;
            margin-right: 10px;
        }

        .navbar-brand .highlight {
            color: #f4c430;
        }

        .navbar-nav {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .nav-item {
            margin-left: 20px;
        }

        .nav-link {
            color: #fff !important;
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .nav-link:hover {
            color: #f4c430 !important;
        }

        /* Hero Section */
        .contact-hero-section {
            position: relative;
            height: 70vh;
            background: linear-gradient(135deg, #1e3a8a 0%, #2a4580 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: 0 20px;
            margin-top: 70px;
        }

        .contact-hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=600&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8Mnx8Y2F0fGVufDB8fDB8fHww') no-repeat center center/cover;
            opacity: 0.3;
            z-index: 0;
        }

        .contact-hero-container {
            position: relative;
            z-index: 1;
            text-align: center;
            max-width: 800px;
            color: #fff;
        }

        .contact-hero-content h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 48px;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 20px;
            text-transform: uppercase;
        }

        .contact-hero-content p {
            font-family: 'Poppins', sans-serif;
            font-size: 18px;
            margin-bottom: 30px;
        }

        /* Contact Form Section */
        .contact-form-section {
            padding: 60px 20px;
            background-color: #f9fafb;
        }

        .contact-form-container {
            max-width: 700px;
            margin: 0 auto;
            text-align: center;
        }

        .contact-form-container h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 32px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 20px;
        }

        .contact-form-container p {
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            color: #4b5563;
            margin-bottom: 30px;
        }

        .contact-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .contact-form input,
        .contact-form textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            color: #1f2937;
            background-color: #fff;
            transition: border-color 0.3s ease;
        }

        .contact-form input:focus,
        .contact-form textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .contact-form textarea {
            resize: vertical;
            min-height: 120px;
        }

        .contact-form button {
            background-color: #3b82f6;
            color: #fff;
            padding: 12px 24px;
            border: none;
            border-radius: 25px;
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .contact-form button:hover {
            background-color: #1e3a8a;
        }

        /* Contact Details Section */
        .contact-details-section {
            padding: 40px 20px;
            background-color: #fff;
        }

        .contact-details-container {
            max-width: 1000px;
            margin: 0 auto;
            text-align: center;
        }

        .contact-details-container h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 32px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 20px;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }

        .detail-item {
            padding: 20px;
        }

        .detail-item i {
            font-size: 30px;
            color: #3b82f6;
            margin-bottom: 15px;
        }

        .detail-item p {
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            color: #4b5563;
            margin: 5px 0;
        }

        .detail-item a {
            color: #3b82f6;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .detail-item a:hover {
            color: #1e3a8a;
        }

        /* Footer Styling */
        .footer {
            background-color: #1e3a8a;
            color: #fff;
            padding: 40px 20px;
            text-align: center;
            margin-top: 40px;
        }

        .footer-content p {
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .footer-content a {
            color: #f4c430;
            text-decoration: none;
            margin: 0 15px;
            transition: color 0.3s ease;
        }

        .footer-content a:hover {
            color: #fff;
        }

        .footer-links {
            margin-top: 15px;
        }

        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .navbar {
                padding: 10px 0;
            }

            .navbar-brand {
                font-size: 20px;
                margin-left: 15px;
            }

            .navbar-logo {
                width: 30px;
                margin-right: 8px;
            }

            .nav-item {
                margin-left: 10px;
            }

            .nav-link {
                font-size: 14px;
            }

            .contact-hero-section {
                height: 60vh;
                padding: 0 15px;
            }

            .contact-hero-content h1 {
                font-size: 36px;
            }

            .contact-hero-content p {
                font-size: 16px;
            }

            .contact-form-section,
            .contact-details-section {
                padding: 40px 15px;
            }

            .contact-form-container h2,
            .contact-details-container h2 {
                font-size: 28px;
            }

            .footer {
                padding: 20px 10px;
            }

            .footer-content a {
                margin: 0 10px;
                display: block;
                margin-bottom: 10px;
            }
        }
    </style>
</head>

<body>
    <!-- Navigation Bar -->
    <header class="header-area">
        <nav class="navbar navbar-expand-lg">
            <div class="container">
                <a class="navbar-brand" href="owner.php">
                    <img src="images/vitapaws.png" alt="Vitapaw Logo" class="navbar-logo">
                    <span class="highlight">Vitapaw</span>
                </a>
                <div class="navbar-nav">
                    <a class="nav-link" href="cat_dashboard.php#healthTrackingSection">Health Tracking</a>
                    <a class="nav-link" href="cat_dashboard.php#dietTrackingSection">Diet Tracking</a>
                    <a class="nav-link" href="cat_dashboard.php#dietTrackingSection">Article</a>
                    <a class="nav-link" href="cat_dashboard.php#remindersSection">Reminders</a>
                    <a class="nav-link" href="cat_dashboard.php#wellnessTipsSection">Wellness Tips</a>
                    <a class="nav-link" href="cat_dashboard.php#faqSection">FAQ</a>
                </div>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="contact-hero-section" data-aos="fade-up" data-aos-duration="1000">
        <div class="contact-hero-container">
            <div class="contact-hero-content">
                <h1>Contact Us</h1>
                <p>We’re here to help with all your cat care needs. Reach out to us anytime!</p>
            </div>
        </div>
    </section>

    <!-- Contact Form Section -->
    <section class="contact-form-section" data-aos="fade-up" data-aos-duration="1000">
        <div class="contact-form-container">
            <h2>Get in Touch</h2>
            <p>Have a question or need assistance? Fill out the form below, and we’ll get back to you as soon as possible.</p>
            <form class="contact-form" action="submit_contact.php" method="POST">
                <input type="text" name="name" placeholder="Your Name" required>
                <input type="email" name="email" placeholder="Your Email" required>
                <input type="text" name="subject" placeholder="Subject" required>
                <textarea name="message" placeholder="Your Message" required></textarea>
                <button type="submit">Send Message</button>
            </form>
        </div>
    </section>

    <!-- Contact Details Section -->
    <section class="contact-details-section" data-aos="fade-up" data-aos-duration="1000">
        <div class="contact-details-container">
            <h2>Other Ways to Reach Us</h2>
            <div class="details-grid">
                <div class="detail-item">
                    <i class="fas fa-envelope"></i>
                    <p>Email</p>
                    <p><a href="mailto:support@vitapaw.com">support@vitapaw.com</a></p>
                </div>
                <div class="detail-item">
                    <i class="fas fa-phone"></i>
                    <p>Phone</p>
                    <p><a href="tel:+1234567890">+1 (234) 567-890</a></p>
                </div>
                <div class="detail-item">
                    <i class="fas fa-clock"></i>
                    <p>Support Hours</p>
                    <p>Mon-Fri: 9 AM - 6 PM</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer Section -->
    <footer class="footer" data-aos="fade-up" data-aos-duration="1000">
        <div class="footer-content">
            <p>© 2025 Vitapaw. All rights reserved.</p>
            <p>Providing expert advice on cat care and wellness. Contact us at <a href="mailto:support@vitapaw.com">support@vitapaw.com</a></p>
            <div class="footer-links">
                <a href="about.php">About Us</a>
                <a href="contact.php">Contact</a>
                <a href="privacy.php">Privacy Policy</a>
                <a href="terms.php">Terms of Service</a>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.1.1/js/bootstrap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script>
        $(document).ready(function() {
            AOS.init({
                duration: 800,
                once: true
            });

            // Navbar scroll effect
            $(window).on('scroll', function() {
                if ($(window).scrollTop() > 50) {
                    $('.header-area').addClass('scrolled');
                } else {
                    $('.header-area').removeClass('scrolled');
                }
            });

            // Smooth scroll for nav links
            $('.nav-link').on('click', function(e) {
                e.preventDefault();
                const target = $(this).attr('href');
                $('html, body').animate({
                    scrollTop: $(target).offset().top - 70
                }, 500);
            });
        });
    </script>
</body>

</html>