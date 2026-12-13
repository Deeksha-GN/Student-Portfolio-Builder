<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$name = $_SESSION["name"] ?? "Student";

// Count projects
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM projects WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$project_count = $stmt->get_result()->fetch_assoc()["total"];

// Count skills
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM skills WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$skill_count = $stmt->get_result()->fetch_assoc()["total"];

// Check profile
$stmt = $conn->prepare("SELECT * FROM profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();

$profile_status = $profile ? "Created" : "Not created";
$first_name = explode(" ", trim($name))[0];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Portfolio | Dashboard</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f5f6fc;
    color: #282b49;
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 250px;
    background: #191d3a;
    color: white;
    padding: 28px 18px;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
}

.brand {
    font-size: 21px;
    font-weight: 700;
    padding: 0 12px 35px;
}

.brand span {
    color: #b5a6ff;
}

.menu-title {
    color: #858aa9;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.5px;
    padding: 12px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 13px 14px;
    margin: 5px 0;
    color: #d8daeb;
    text-decoration: none;
    border-radius: 10px;
    font-size: 14px;
    transition: .2s;
}

.menu a:hover,
.menu a.active {
    background: #514a91;
    color: white;
}

.menu-icon {
    font-size: 18px;
}

.sidebar-bottom {
    margin-top: auto;
    border-top: 1px solid #343957;
    padding-top: 20px;
}

/* MAIN */
.main {
    flex: 1;
    min-width: 0;
}

.topbar {
    background: white;
    padding: 20px 35px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #ececf4;
    gap: 15px;
}

.topbar h2 {
    font-size: 19px;
}

.topbar p {
    color: #9295a9;
    font-size: 13px;
}

.user {
    background: #eeecff;
    color: #51458d;
    padding: 10px 16px;
    border-radius: 25px;
    font-weight: 600;
    font-size: 13px;
}

.content {
    padding: 35px;
    max-width: 1400px;
    margin: auto;
}

/* WELCOME */
.welcome {
    background: linear-gradient(120deg, #252b57, #55458f, #7868c1);
    padding: 38px;
    color: white;
    border-radius: 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 25px;
    flex-wrap: wrap;
    box-shadow: 0 12px 30px #37305b20;
}

.welcome h1 {
    font-size: 29px;
    margin-bottom: 10px;
}

.welcome p {
    color: #e4e0fa;
    font-size: 14px;
}

.welcome-btn {
    display: inline-block;
    margin-top: 20px;
    background: white;
    color: #51458d;
    padding: 12px 20px;
    border-radius: 9px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 700;
}

.welcome-art {
    font-size: 85px;
    opacity: .9;
}

/* STATISTICS */
.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 20px;
    margin: 30px 0;
}

.stat-card {
    background: white;
    padding: 23px;
    border-radius: 15px;
    border: 1px solid #ededf5;
    box-shadow: 0 5px 18px #20254408;
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.stat-icon {
    width: 43px;
    height: 43px;
    display: grid;
    place-items: center;
    background: #eeecff;
    border-radius: 12px;
    font-size: 21px;
}

.stat-card h2 {
    font-size: 29px;
    margin-top: 16px;
    color: #30345d;
}

.stat-card p {
    color: #898ca0;
    font-size: 13px;
}

/* SECTION */
.section-heading {
    margin: 35px 0 18px;
}

.section-heading h2 {
    font-size: 21px;
}

.section-heading p {
    color: #9295a9;
    font-size: 13px;
    margin-top: 4px;
}

/* ACTION CARDS */
.actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
}

.action-card {
    background: white;
    border: 1px solid #ededf5;
    padding: 24px;
    border-radius: 15px;
    text-decoration: none;
    color: #30345d;
    transition: .2s;
}

.action-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 25px #25294312;
}

.action-icon {
    font-size: 27px;
    margin-bottom: 15px;
}

.action-card h3 {
    font-size: 16px;
    margin-bottom: 7px;
}

.action-card p {
    color: #8b8ea1;
    font-size: 13px;
    line-height: 1.6;
}

.action-card .arrow {
    display: block;
    color: #6758b5;
    font-size: 13px;
    font-weight: 700;
    margin-top: 17px;
}

/* PREVIEW FEATURE */
.preview-banner {
    margin-top: 28px;
    background: #eeecff;
    border: 1px solid #ded9ff;
    padding: 28px;
    border-radius: 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}

.preview-banner h2 {
    color: #3e367b;
    font-size: 20px;
}

.preview-banner p {
    color: #77729c;
    font-size: 13px;
    margin-top: 7px;
}

.preview-btn {
    background: #6558b5;
    color: white;
    padding: 13px 22px;
    border-radius: 9px;
    text-decoration: none;
    font-weight: 700;
    font-size: 14px;
}

/* FOOTER */
.footer {
    text-align: center;
    padding: 30px 10px;
    color: #999bad;
    font-size: 12px;
}

@media(max-width: 750px) {
    .layout {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        padding: 15px;
    }

    .brand {
        padding: 5px 10px 15px;
    }

    .menu {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }

    .menu-title,
    .sidebar-bottom {
        display: none;
    }

    .menu a {
        padding: 9px 11px;
        font-size: 12px;
    }

    .topbar {
        padding: 17px;
    }

    .content {
        padding: 18px;
    }

    .welcome {
        padding: 25px;
    }

    .welcome-art {
        display: none;
    }
}
</style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">✦ Student<span>Folio</span></div>

        <div class="menu-title">MAIN MENU</div>

        <nav class="menu">
            <a href="dashboard.php" class="active">
                <span class="menu-icon">⌂</span> Dashboard
            </a>

            <a href="profile.php">
                <span class="menu-icon">◉</span> My Profile
            </a>

            <a href="projects.php">
                <span class="menu-icon">▣</span> My Projects
            </a>

            <a href="skills.php">
                <span class="menu-icon">✧</span> My Skills
            </a>

            <a href="preview.php">
                <span class="menu-icon">◫</span> Portfolio Preview
            </a>
        </nav>

        <div class="sidebar-bottom">
            <nav class="menu">
                <a href="logout.php">
                    <span class="menu-icon">↪</span> Logout
                </a>
            </nav>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main">

        <header class="topbar">
            <div>
                <h2>Dashboard</h2>
                <p>Manage your student portfolio</p>
            </div>

            <div class="user">
                ◉ <?php echo htmlspecialchars($first_name, ENT_QUOTES, "UTF-8"); ?>
            </div>
        </header>

        <div class="content">

            <!-- WELCOME -->
            <section class="welcome">
                <div>
                    <h1>Welcome back, <?php echo htmlspecialchars($first_name, ENT_QUOTES, "UTF-8"); ?>! ✨</h1>

                    <p>
                        Your journey, your achievements, your portfolio.
                        Keep building something amazing.
                    </p>

                    <a href="preview.php" class="welcome-btn">
                        View My Portfolio →
                    </a>
                </div>

                <div class="welcome-art">🎓</div>
            </section>

            <!-- STATISTICS -->
            <section class="stats">

                <div class="stat-card">
                    <div class="stat-top">
                        <p>Profile Status</p>
                        <span class="stat-icon">👤</span>
                    </div>
                    <h2 style="font-size:23px">
                        <?php echo $profile_status; ?>
                    </h2>
                    <p>Your personal information</p>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <p>Total Projects</p>
                        <span class="stat-icon">📁</span>
                    </div>
                    <h2><?php echo $project_count; ?></h2>
                    <p>Projects added to portfolio</p>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <p>Total Skills</p>
                        <span class="stat-icon">✧</span>
                    </div>
                    <h2><?php echo $skill_count; ?></h2>
                    <p>Skills added to portfolio</p>
                </div>

            </section>

            <!-- QUICK ACTIONS -->
            <div class="section-heading">
                <h2>Quick Actions</h2>
                <p>Choose what you want to update today.</p>
            </div>

            <section class="actions">

                <a href="profile.php" class="action-card">
                    <div class="action-icon">👤</div>
                    <h3>Build Your Profile</h3>
                    <p>Add your personal details, education and profile photo.</p>
                    <span class="arrow">Edit Profile →</span>
                </a>

                <a href="projects.php" class="action-card">
                    <div class="action-icon">💼</div>
                    <h3>Manage Projects</h3>
                    <p>Add your academic and personal projects.</p>
                    <span class="arrow">Manage Projects →</span>
                </a>

                <a href="skills.php" class="action-card">
                    <div class="action-icon">🌟</div>
                    <h3>Update Skills</h3>
                    <p>Showcase your technical and soft skills.</p>
                    <span class="arrow">Add Skills →</span>
                </a>

            </section>

            <!-- PORTFOLIO PREVIEW -->
            <section class="preview-banner">
                <div>
                    <h2>✦ Your Portfolio is Waiting!</h2>
                    <p>
                        See how your profile, projects and skills
                        look together in your professional portfolio.
                    </p>
                </div>

                <a href="preview.php" class="preview-btn">
                    Preview Portfolio ↗
                </a>
            </section>

            <footer class="footer">
                © <?php echo date("Y"); ?> StudentFolio |
                Student Portfolio Builder
            </footer>

        </div>
    </main>

</div>

</body>
</html>