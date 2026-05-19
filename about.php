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
    <title>Vitapaw - About Us</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.1.1/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Dancing+Script&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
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
        .about-hero-section {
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

        .about-hero-section::before {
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

        .about-hero-container {
            position: relative;
            z-index: 1;
            text-align: center;
            max-width: 800px;
            color: #fff;
        }

        .about-hero-content h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 48px;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 20px;
            text-transform: uppercase;
        }

        .about-hero-content p {
            font-family: 'Poppins', sans-serif;
            font-size: 18px;
            margin-bottom: 30px;
        }

        /* About Content Section */
        .about-content-section {
            padding: 60px 20px;
            background-color: #f9fafb;
        }

        .about-content-container {
            max-width: 1000px;
            margin: 0 auto;
            text-align: center;
        }

        .about-content-container h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 32px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 20px;
        }

        .about-content-container p {
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            color: #4b5563;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }

        .value-item {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .value-item:hover {
            transform: translateY(-5px);
        }

        .value-item i {
            font-size: 30px;
            color: #3b82f6;
            margin-bottom: 15px;
        }

        .value-item h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 20px;
            font-weight: 600;
            color: #1e3a8a;
            margin-bottom: 10px;
        }

        .value-item p {
            font-size: 14px;
            color: #6b7280;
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

            .about-hero-section {
                height: 60vh;
                padding: 0 15px;
            }

            .about-hero-content h1 {
                font-size: 36px;
            }

            .about-hero-content p {
                font-size: 16px;
            }

            .about-content-section {
                padding: 40px 15px;
            }

            .about-content-container h2 {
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
                <a class="navbar-brand" href="cat_dashboard.php">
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
    <section class="about-hero-section" data-aos="fade-up" data-aos-duration="1000">
        <div class="about-hero-container">
            <div class="about-hero-content">
                <h1>About Vitapaw</h1>
                <p>We are dedicated to ensuring your cat’s well-being with innovative tools and expert advice, keeping them healthy and happy.</p>
            </div>
        </div>
    </section>

    <!-- About Content Section -->
    <section class="about-content-section" data-aos="fade-up" data-aos-duration="1000">
        <div class="about-content-container">
            <h2>Our Mission</h2>
            <p>At Vitapaw, we believe that every cat deserves a healthy, happy life. Our mission is to empower cat owners with the tools and knowledge they need to provide the best care for their feline friends. We combine cutting-edge technology with veterinary expertise to offer personalized health and diet tracking, ensuring your cat thrives every day.</p>
            <p>Founded in 2024, Vitapaw has grown into a trusted platform for over 150,000 cat owners, connecting them with a network of 870+ veterinarians. We’re passionate about feline wellness and are here to support you every step of the way.</p>
            <div class="values-grid">
                <div class="value-item">
                    <i class="fas fa-heart"></i>
                    <h3>Compassion</h3>
                    <p>We care deeply about cats and their owners, providing empathetic support and solutions.</p>
                </div>
                <div class="value-item">
                    <i class="fas fa-paw"></i>
                    <h3>Innovation</h3>
                    <p>We leverage technology to offer advanced tools for cat health and diet tracking.</p>
                </div>
                <div class="value-item">
                    <i class="fas fa-users"></i>
                    <h3>Community</h3>
                    <p>We foster a community of cat lovers, sharing knowledge and experiences.</p>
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