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
    <title>Vitapaw - Privacy Policy</title>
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
        .privacy-hero-section {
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

        .privacy-hero-section::before {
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

        .privacy-hero-container {
            position: relative;
            z-index: 1;
            text-align: center;
            max-width: 800px;
            color: #fff;
        }

        .privacy-hero-content h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 48px;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 20px;
            text-transform: uppercase;
        }

        .privacy-hero-content p {
            font-family: 'Poppins', sans-serif;
            font-size: 18px;
            margin-bottom: 30px;
        }

        /* Privacy Policy Section */
        .privacy-policy-section {
            padding: 60px 20px;
            background-color: #f9fafb;
        }

        .privacy-policy-container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .privacy-policy-container h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 32px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 20px;
            text-align: center;
        }

        .policy-item {
            margin-bottom: 40px;
        }

        .policy-item h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 24px;
            font-weight: 600;
            color: #1e3a8a;
            margin-bottom: 15px;
        }

        .policy-item p {
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            color: #4b5563;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .policy-item ul {
            list-style-type: disc;
            padding-left: 20px;
            margin-bottom: 15px;
        }

        .policy-item ul li {
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            color: #4b5563;
            line-height: 1.6;
            margin-bottom: 10px;
        }

        .policy-item a {
            color: #3b82f6;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .policy-item a:hover {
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

            .privacy-hero-section {
                height: 60vh;
                padding: 0 15px;
            }

            .privacy-hero-content h1 {
                font-size: 36px;
            }

            .privacy-hero-content p {
                font-size: 16px;
            }

            .privacy-policy-section {
                padding: 40px 15px;
            }

            .privacy-policy-container h2 {
                font-size: 28px;
            }

            .policy-item h3 {
                font-size: 20px;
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
    <section class="privacy-hero-section" data-aos="fade-up" data-aos-duration="1000">
        <div class="privacy-hero-container">
            <div class="privacy-hero-content">
                <h1>Privacy Policy</h1>
                <p>Your privacy matters to us. Learn how we protect your data at Vitapaw.</p>
            </div>
        </div>
    </section>

    <!-- Privacy Policy Section -->
    <section class="privacy-policy-section" data-aos="fade-up" data-aos-duration="1000">
        <div class="privacy-policy-container">
            <h2>Our Commitment to Your Privacy</h2>
            <div class="policy-item">
                <h3>Introduction</h3>
                <p>At Vitapaw, we are committed to protecting the privacy and security of our users. This Privacy Policy outlines how we collect, use, share, and safeguard your personal information when you use our website and services. By using Vitapaw, you agree to the terms outlined in this policy.</p>
            </div>
            <div class="policy-item">
                <h3>Information We Collect</h3>
                <p>We collect the following types of information to provide and improve our services:</p>
                <ul>
                    <li><strong>Personal Information:</strong> When you register, we collect details such as your name, email address, and contact information.</li>
                    <li><strong>Cat Information:</strong> Information about your cat, such as name, age, health records, and diet preferences, to provide personalized tracking features.</li>
                    <li><strong>Usage Data:</strong> We collect data on how you interact with our website, including IP address, browser type, and pages visited, to enhance user experience.</li>
                    <li><strong>Cookies:</strong> We use cookies to improve functionality and track usage. You can manage cookie preferences in your browser settings.</li>
                </ul>
            </div>
            <div class="policy-item">
                <h3>How We Use Your Information</h3>
                <p>We use the information we collect for the following purposes:</p>
                <ul>
                    <li>To provide and personalize our services, such as health and diet tracking for your cat.</li>
                    <li>To communicate with you, including sending reminders, updates, and support responses.</li>
                    <li>To improve our website and services through analytics and user feedback.</li>
                    <li>To ensure the security of our platform and comply with legal obligations.</li>
                </ul>
            </div>
            <div class="policy-item">
                <h3>Sharing Your Information</h3>
                <p>We do not sell your personal information. We may share your data in the following cases:</p>
                <ul>
                    <li>With veterinarians or service providers to facilitate consultations or services you request.</li>
                    <li>With third-party analytics providers to understand usage patterns (data is anonymized where possible).</li>
                    <li>When required by law or to protect the safety and rights of Vitapaw and its users.</li>
                </ul>
            </div>
            <div class="policy-item">
                <h3>Data Security</h3>
                <p>We implement industry-standard security measures to protect your data, including encryption and secure servers. However, no system is completely secure, and we cannot guarantee absolute security. Please protect your account credentials and contact us if you suspect unauthorized access.</p>
            </div>
            <div class="policy-item">
                <h3>Your Rights</h3>
                <p>You have the right to:</p>
                <ul>
                    <li>Access, update, or delete your personal information by contacting us.</li>
                    <li>Opt out of marketing communications at any time.</li>
                    <li>Request a copy of the data we hold about you.</li>
                </ul>
                <p>To exercise these rights, please contact us at <a href="mailto:support@vitapaw.com">support@vitapaw.com</a>.</p>
            </div>
            <div class="policy-item">
                <h3>Changes to This Policy</h3>
                <p>We may update this Privacy Policy from time to time. The updated policy will be posted on this page with an updated effective date. We encourage you to review this policy periodically.</p>
                <p><strong>Effective Date:</strong> June 01, 2025</p>
            </div>
            <div class="policy-item">
                <h3>Contact Us</h3>
                <p>If you have any questions or concerns about this Privacy Policy, please reach out to us at <a href="mailto:support@vitapaw.com">support@vitapaw.com</a>.</p>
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