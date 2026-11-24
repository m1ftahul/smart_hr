<?php
// page_5_company.php
// Pastikan anda menamakan semula fail ini kepada page_5_company.php

session_start();

// --- LOGIK LOGOUT DI SINI ---
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_unset(); // Buang semua pemboleh ubah sesi
    session_destroy(); // Musnahkan sesi
    header("Location: login.html");
    exit();
}
// --- TAMAT LOGIK LOGOUT ---

// PENTING: Semak jika pengguna telah log masuk (sama seperti page_5.php)
if (!isset($_SESSION['employee_id_session'])) {
    header("Location: login.html");
    exit();
}
// Tidak memerlukan db_connect.php atau fetch data jika laman ini statik
// tetapi kita biarkan untuk konsistensi.
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Company</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f4f8;
            margin: 0;
            padding: 0;
            color: #333;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            padding-top: 60px;
            align-items: center;
        }

        /* --- CSS Header Styling --- */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #fff;
            padding: 15px 30px;
            border-bottom: 1px solid #e0e0e0;
            box-shadow: none;
            width: 100%;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            box-sizing: border-box;
        }

        /* === CSS BARU: Kawalan Saiz Logo === */
        .logo img {
            height: 40px;
            /* Saiz yang lebih besar */
            width: auto;
            vertical-align: middle;
        }

        .logo-text {
            font-weight: 600;
            font-size: 20px;
        }

        .nav-links {
            display: flex;
            gap: 30px;
        }

        .nav-link {
            text-decoration: none;
            color: #666;
            padding: 5px 0;
            position: relative;
        }

        .nav-link.active {
            color: #000;
            font-weight: 500;
        }

        .nav-link.active::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: -15px;
            width: 100%;
            height: 6px;
            background-color: #f7b731;
        }

        .header-icons {
            display: flex;
            gap: 15px;
            color: #666;
        }

        .header-icons .fa-solid,
        .header-icons .material-icons {
            cursor: pointer;
            font-size: 18px;
            opacity: 0.8;
        }

        /* === CSS LOGOUT BARU: Padu Biru, Teks Putih/Bingkai Putih === */
        .logout-btn {
            text-decoration: none;
            /* LATAR BELAKANG BIRU PADU */
            background-color: #1a237e;
            /* FONT PUTIH */
            color: #fff;
            /* BINGKAI PUTIH */
            border: 2px solid #fff;
            padding: 10px 15px;
            border-radius: 8px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background-color: #0d1a61;
            color: #fff;
        }

        .logout-btn .material-icons {
            font-size: 20px;
            color: inherit;
        }

        /* ======================================================= */

        /* --- Main Content Layout --- */
        .main-content {
            display: flex;
            width: 80%;
            max-width: 1100px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            background-color: #fff;
            min-height: 600px;
            border-radius: 8px;
            overflow: hidden;
            margin-top: 20px;
            margin-bottom: 50px;
        }

        /* --- Left Section: Company Info (UNCHANGED) --- */
        .company-info {
            flex: 1;
            padding: 40px;
            color: #fff;
            background-image:
                linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.4)),
                url('perbincangan_kumpulan.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
            z-index: 1;
        }

        .company-info .section-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 25px;
            color: #fff;
            padding-bottom: 10px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.3);
        }

        .company-info p {
            font-size: 14px;
            line-height: 1.8;
            margin-bottom: 20px;
            font-weight: 400;
        }

        .company-info p strong {
            font-weight: 600;
        }

        /* --- Right Section: Philosophy (UNCHANGED) --- */
        .philosophy {
            flex: 1.5;
            padding: 40px 50px;
            background-color: #fff;
        }

        .philosophy-title {
            font-size: 22px;
            font-weight: 600;
            color: #4a4a4a;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
        }

        .philosophy-title i {
            color: #c94b4b;
            margin-right: 10px;
            font-size: 20px;
        }

        .philosophy-item {
            margin-bottom: 25px;
            padding-bottom: 15px;
        }

        .philosophy-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .item-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-top: 0;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }

        .item-title i {
            color: #3f68a8;
            margin-right: 10px;
            font-size: 18px;
        }

        .philosophy-item:nth-child(2) .item-title i {
            color: #2b9d62;
        }

        .philosophy-item:nth-child(3) .item-title i {
            color: #9253c5;
        }

        .philosophy-item:nth-child(4) .item-title i {
            color: #f7b731;
        }

        .philosophy-item:nth-child(5) .item-title i {
            color: #e85d04;
        }

        .philosophy-item p {
            font-size: 14px;
            line-height: 1.6;
            color: #666;
            padding-left: 28px;
            margin-top: 0;
        }

        /* --- Board of Directors Section Styling --- */

        .bod-section {
            width: 80%;
            max-width: 1100px;
            margin: 50px auto;
            text-align: center;
            padding: 40px 0;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .bod-heading {
            font-size: 18px;
            font-weight: 500;
            color: #666;
            margin-bottom: 40px;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .bod-heading::before,
        .bod-heading::after {
            content: '';
            flex-grow: 1;
            height: 1px;
            background-color: #ccc;
            margin: 0 20px;
            max-width: 100px;
        }

        .bod-members {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 40px 20px;
            margin-bottom: 20px;
        }

        .bod-member-card {
            width: 200px;
            text-align: center;
            margin: 0 15px;
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.9s ease-out, transform 0.9s ease-out;
        }

        /* Class added by JavaScript when the element is in view */
        .bod-member-card.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        .bod-member-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            overflow: hidden;
            margin: 0 auto 20px;
            border: 4px solid #fff;
            box-shadow: 0 0 0 1px #eee;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .bod-member-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            background-color: #ddd;
        }

        .bod-member-card h3 {
            font-size: 15px;
            font-weight: 600;
            margin: 0 0 5px 0;
            color: #333;
            text-transform: uppercase;
            line-height: 1.3;
        }

        .bod-member-card p.title {
            font-size: 13px;
            font-weight: 500;
            color: #f7b731;
            margin: 0 0 5px 0;
            line-height: 1.2;
        }

        .bod-member-card p.company {
            font-size: 12px;
            color: #666;
            margin: 0;
            line-height: 1.2;
        }
    </style>
</head>

<body>

    <header class="header">
        <div class="logo">
            <img src="logo.jpg" alt="Company Logo">
        </div>
        <nav class="nav-links">
            <a href="page_5.php" class="nav-link">Dashboard</a>
            <a href="login_portal_gaji.php" class="nav-link">Payroll</a>
            <a href="#" class="nav-link active">Company</a>
        </nav>

        <div class="header-icons">
            <a href="page_5_company.php?action=logout" class="logout-btn">
                LOGOUT <span class="material-icons">logout</span>
            </a>
        </div>
    </header>

    <div class="main-content">

        <div class="company-info">
            <h2 class="section-title">THE COMPANY</h2>
            <p>
                Established in March 2019, Microlab Technology Sdn. Bhd. (Microlab) was initially a Division of
                Information Technology for Group of Perak State Development Corporation (PKNPk). As a wholly owned
                subsidiary of PKNPk, we align our initiatives with the PKNPk' business priorities by positioning
                ourselves as its internal ICT arm.
            </p>
            <p>
                Realizing an untap market and huge potential externally, our market segment has been expanding to serve
                ICT needs in Malaysia generally and State of Perak in particular.
            </p>
        </div>

        <div class="philosophy">
            <h2 class="philosophy-title">
                <i class="fa-solid fa-gem"></i> Our Philosophy
            </h2>

            <div class="philosophy-item">
                <h3 class="item-title">
                    <i class="fa-solid fa-users"></i> Our Dedication
                </h3>
                <p>
                    We are dedicated to grow together with our Clients by providing best suited solutions for their ICT
                    needs and plans.
                </p>
            </div>

            <div class="philosophy-item">
                <h3 class="item-title">
                    <i class="fa-solid fa-chart-line"></i> Our Quality Services
                </h3>
                <p>
                    Our Services are quality-oriented and cost effective that is designed to cater our Client's
                    requirements, that give maximum satisfaction.
                </p>
            </div>

            <div class="philosophy-item">
                <h3 class="item-title">
                    <i class="fa-solid fa-tablet-screen-button"></i> Our Product Variety
                </h3>
                <p>
                    We delivered wide range of options, with optimum standard on the over all technology advantage,
                    within the competitive edge perimeter.
                </p>
            </div>

            <div class="philosophy-item">
                <h3 class="item-title">
                    <i class="fa-solid fa-lightbulb"></i> Our Best Approach
                </h3>
                <p>
                    We committed to bridge the gap with our close-knit engagement with our Clients through information
                    sharing on technology updates, provide one-to-one consultation approach that utilise current ICT
                    infrastructure to make the most of their return on investment.
                </p>
            </div>

            <div class="philosophy-item">
                <h3 class="item-title">
                    <i class="fa-solid fa-shuffle"></i> Our Dynamic Solution
                </h3>
                <p>
                    We dynamic and flexible in offering our products and services with affordable comprehensive packages
                </p>
            </div>
        </div>
    </div>

    <section class="bod-section">
        <h2 class="bod-heading">Meet The BOD</h2>
        <div class="bod-members">

            <div class="bod-member-card">
                <div class="bod-member-photo">
                    <img src="placeholder_datuk_redza.png" alt="Datuk Redza Rafiq Abdul Razak">
                </div>
                <h3>DATUK REDZA RAFIQ ABDUL RAZAK</h3>
                <p class="title">CHIEF EXECUTIVE OFFICER</p>
                <p class="company">PERBADANAN KEMAJUAN NEGERI PERAK</p>
            </div>

            <div class="bod-member-card">
                <div class="bod-member-photo">
                    <img src="placeholder_mohamad_suhaimi.png" alt="Mohamad Suhaimi Mohamad Tahir">
                </div>
                <h3>MOHAMAD SUHAIMI MOHAMAD TAHIR</h3>
                <p class="title">DIRECTOR OF DIGITAL ECONOMY DEVELOPMENT</p>
                <p class="company">PERBADANAN KEMAJUAN NEGERI PERAK</p>
            </div>

            <div class="bod-member-card">
                <div class="bod-member-photo">
                    <img src="placeholder_abdul_rahim.png" alt="Abdul Rahim Bohari@Bahari">
                </div>
                <h3>ABDUL RAHIM BOHARI@BAHARI</h3>
                <p class="title">CHIEF EXECUTIVE OFFICER</p>
                <p class="company">PERAK INDUSTRIAL RESOURCES SDN BHD</p>
            </div>
        </div>

        <div class="bod-members">
            <div class="bod-member-card">
                <div class="bod-member-photo">
                    <img src="placeholder_noor_azad.png" alt="Noor Azad Ahmad Othman">
                </div>
                <h3>NOOR AZAD AHMAD OTHMAN</h3>
                <p class="title">HEAD OF HUMAN RESOURCES & ADMINISTRATION</p>
                <p class="company">PERBADANAN KEMAJUAN NEGERI PERAK</p>
            </div>

            <div class="bod-member-card">
                <div class="bod-member-photo">
                    <img src="placeholder_aziatun_azni.png" alt="Aziatun Azni Abd Samat">
                </div>
                <h3>AZIATUN AZNI ABD SAMAT</h3>
                <p class="title">DIRECTOR OF FINANCE</p>
                <p class="company">PERBADANAN KEMAJUAN NEGERI PERAK</p>
            </div>
        </div>
    </section>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const memberCards = document.querySelectorAll('.bod-member-card');

            const observerOptions = {
                root: null, // Use the viewport as the container
                rootMargin: '0px',
                threshold: 0.1 // Trigger when 10% of the item is visible
            };

            const observer = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target); // Stop observing once it's visible
                    }
                });
            }, observerOptions);

            memberCards.forEach(card => {
                observer.observe(card);
            });
        });
    </script>
</body>

</html>