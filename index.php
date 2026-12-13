<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portfolio Builder</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f7fc;
            color: #243247;
        }

        header {
            background: #ffffff;
            padding: 20px 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px #00000010;
        }

        .logo {
            font-size: 23px;
            font-weight: bold;
            color: #315bdb;
        }

        nav a {
            text-decoration: none;
            color: #333;
            margin-left: 22px;
            font-weight: bold;
        }

        .hero {
            text-align: center;
            padding: 100px 20px;
            background: linear-gradient(135deg, #e6edff, #f5eaff);
        }

        .hero h1 {
            font-size: 42px;
            margin-bottom: 20px;
            color: #263c75;
        }

        .hero p {
            font-size: 18px;
            line-height: 1.7;
            margin-bottom: 30px;
        }

        .btn {
            display: inline-block;
            background: #315bdb;
            color: white;
            padding: 14px 28px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
        }

        .features {
            padding: 60px 8%;
            text-align: center;
        }

        .features h2 {
            font-size: 30px;
            margin-bottom: 35px;
        }

        .feature-container {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 25px;
        }

        .feature-card {
            background: white;
            padding: 30px;
            width: 250px;
            border-radius: 12px;
            box-shadow: 0 4px 15px #00000010;
        }

        .feature-card h3 {
            color: #315bdb;
            margin-bottom: 12px;
        }

        .feature-card p {
            line-height: 1.6;
        }

        footer {
            background: #263c75;
            color: white;
            text-align: center;
            padding: 22px;
            margin-top: 30px;
        }

        @media(max-width: 600px) {
            header {
                flex-direction: column;
                gap: 15px;
            }

            nav a {
                margin: 0 7px;
            }

            .hero h1 {
                font-size: 30px;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="logo">StudentPortfolio</div>

    <nav>
        <a href="index.php">Home</a>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
    </nav>
</header>

<section class="hero">
    <h1>Build Your Professional Portfolio</h1>

    <p>
        Showcase your skills, education, projects and achievements
        in one beautiful place.
        Create your own student portfolio easily!
    </p>

    <a href="register.php" class="btn">
        Get Started
    </a>
</section>

<section class="features">

    <h2>What You Can Create</h2>

    <div class="feature-container">

        <div class="feature-card">
            <h3>👤 Personal Profile</h3>
            <p>Add your name, contact details and career objective.</p>
        </div>

        <div class="feature-card">
            <h3>🎓 Education</h3>
            <p>Showcase your academic qualifications and achievements.</p>
        </div>

        <div class="feature-card">
            <h3>💻 Skills & Projects</h3>
            <p>Display your technical skills and completed projects.</p>
        </div>

        <div class="feature-card">
            <h3>📄 Download Portfolio</h3>
            <p>Preview and download your professional portfolio.</p>
        </div>

    </div>

</section>

<footer>
    <p>© 2026 Student Portfolio Builder | CSE Project</p>
    <p>Developed by Deeksha G N and Lavanya</p>
</footer>

</body>
</html>