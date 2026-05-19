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
    <title>Vitapaw - Terms of Service</title>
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
        .terms-hero-section {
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

        .terms-hero-section::before {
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

        .terms-hero-container {
            position: relative;
            z-index: 1;
            text-align: center;
            max-width: 800px;
            color: #fff;
        }

        .terms-hero-content h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 48px;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 20px;
            text-transform: uppercase;
        }

        .terms-hero-content p {
            font-family: 'Poppins', sans-serif;
            font-size: 18px;
            margin-bottom: 30px;
        }

        /* Terms of Service Section */
        .terms-section {
            padding: 60px 20px;
            background-color: #f9fafb;
        }

        .terms-container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .terms-container h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 32px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 20px;
            text-align: center;
        }

        .terms-item {
            margin-bottom: 40px;
        }

        .terms-item h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 24px;
            font-weight: 600;
            color: #1e3a8a;
            margin-bottom: 15px;
        }

        .terms-item p {
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            color: #4b5563;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .terms-item ul {
            list-style-type: disc;
            padding-left: 20px;
            margin-bottom: 15px;
        }

        .terms-item ul li {
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            color: #4b5563;
            line-height: 1.6;
            margin-bottom: 10px;
        }

        .terms-item a {
            color: #3b82f6;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .terms-item a:hover {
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

            .terms-hero-section {
                height: 60vh;
                padding: 0 15px;
            }

            .terms-hero-content h1 {
                font-size: 36px;
            }

            .terms-hero-content p {
                font-size: 16px;
            }

            .terms-section {
                padding: 40px 15px;
            }

            .terms-container h2 {
                font-size: 28px;
            }

            .terms-item h3 {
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
    <section class="terms-hero-section" data-aos="fade-up" data-aos-duration="1000">
        <div class="terms-hero-container">
            <div class="terms-hero-content">
                <h1>Terms of Service</h1>
                <p>By using Vitapaw, you agree to these terms. Please read them carefully.</p>
            </div>
        </div>
    </section>

    <!-- Terms of Service Section -->
    <section class="terms-section" data-aos="fade-up" data-aos-duration="1000">
        <div class="terms-container">
            <h2>Our Terms of Service</h2>
            <div class="terms-item">
                <h3>Introduction</h3>
                <p>Welcome to Vitapaw! These Terms of Service ("Terms") govern your use of our website, services, and tools (collectively, the "Service"). By accessing or using the Service, you agree to be bound by these Terms. If you do not agree, please do not use the Service.</p>
            </div>
            <div class="terms-item">
                <h3>Eligibility</h3>
                <p>You must be at least 18 years old to use the Service. By using Vitapaw, you represent that you meet this age requirement and have the legal capacity to enter into these Terms.</p>
            </div>
            <div class="terms-item">
                <h3>User Responsibilities</h3>
                <p>As a user, you agree to:</p>
                <ul>
                    <li>Provide accurate and complete information when creating an account or using our tools.</li>
                    <li>Use the Service in compliance with all applicable laws and regulations.</li>
                    <li>Not use the Service to harm others, including uploading harmful content or engaging in fraudulent activities.</li>
                    <li>Keep your account credentials secure and notify us immediately of any unauthorized access.</li>
                </ul>
            </div>
            <div class="terms-item">
                <h3>Service Usage</h3>
                <p>Vitapaw provides tools for cat health and diet tracking. We reserve the right to:</p>
                <ul>
                    <li>Modify or discontinue any part of the Service at any time without prior notice.</li>
                    <li>Suspend or terminate your access if you violate these Terms or engage in activities that harm the Service or other users.</li>
                </ul>
            </div>
            <div class="terms-item">
                <h3>Intellectual Property</h3>
                <p>All content on the Service, including text, graphics, logos, and software, is the property of Vitapaw or its licensors and is protected by copyright and other intellectual property laws. You may not copy, distribute, or create derivative works without our written permission.</p>
            </div>
            <div class="terms-item">
                <h3>Disclaimers</h3>
                <p>The Service is provided "as is" without warranties of any kind. We do not guarantee:</p>
                <ul>
                    <li>The accuracy or completeness of health or diet recommendations.</li>
                    <li>That the Service will be uninterrupted, error-free, or free from viruses.</li>
                </ul>
                <p>Vitapaw is not a substitute for professional veterinary advice. Always consult a veterinarian for your cat’s health needs.</p>
            </div>
            <div class="terms-item">
                <h3>Limitation of Liability</h3>
                <p>To the fullest extent permitted by law, Vitapaw and its affiliates will not be liable for any indirect, incidental, or consequential damages arising from your use of the Service, including but not limited to loss of data, profits, or pet health issues.</p>
            </div>
            <div class="terms-item">
                <h3>Termination</h3>
                <p>You may stop using the Service at any time. We may terminate your access if you violate these Terms. Upon termination, your account and data may be deleted, and you will no longer have access to the Service.</p>
            </div>
            <div class="terms-item">
                <h3>Changes to These Terms</h3>
                <p>We may update these Terms from time to time. The updated Terms will be posted on this page with an updated effective date. Your continued use of the Service after changes constitutes your acceptance of the new Terms.</p>
                <p><strong>Effective Date:</strong> June 01, 2025</p>
            </div>
            <div class="terms-item">
                <h3>Contact Us</h3>
                <p>If you have any questions about these Terms, please contact us at <a href="mailto:support@vitapaw.com">support@vitapaw.com</a>.</p>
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