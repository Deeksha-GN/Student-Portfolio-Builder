<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare("SELECT * FROM profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc() ?: [];

$stmt = $conn->prepare("SELECT * FROM projects WHERE user_id = ? ORDER BY project_id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$projects = $stmt->get_result();

$stmt = $conn->prepare("SELECT * FROM skills WHERE user_id = ? ORDER BY skill_id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$skills = $stmt->get_result();

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

$name = $profile["full_name"] ?? $_SESSION["name"] ?? "Your Name";
$initial = strtoupper(substr($name, 0, 1));
$photo = $profile["profile_photo"] ?? "";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e($name); ?> | Portfolio</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f5f6fc;
    color: #252943;
    line-height: 1.7;
}

.navbar {
    background: #171b38;
    color: white;
    padding: 17px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.logo {
    font-size: 21px;
    font-weight: 700;
}

.nav-links {
    display: flex;
    gap: 22px;
    flex-wrap: wrap;
}

.nav-links a {
    color: #e3e5f5;
    text-decoration: none;
    font-size: 14px;
}

.nav-links a:hover {
    color: #b9aaff;
}

.hero {
    background: linear-gradient(125deg, #20264d, #51418b, #7864bd);
    color: white;
    padding: 75px 8%;
    display: flex;
    align-items: center;
    gap: 45px;
    flex-wrap: wrap;
}

.avatar {
    width: 155px;
    height: 155px;
    border-radius: 50%;
    object-fit: cover;
    border: 5px solid rgba(255,255,255,.8);
    box-shadow: 0 10px 30px #11152c55;
}

.avatar-placeholder {
    width: 155px;
    height: 155px;
    border-radius: 50%;
    background: #ffffff25;
    border: 5px solid #ffffffaa;
    display: grid;
    place-items: center;
    font-size: 65px;
    font-weight: bold;
}

.hero-content {
    flex: 1;
    min-width: 240px;
}

.tag {
    display: inline-block;
    background: #ffffff20;
    border: 1px solid #ffffff55;
    padding: 6px 14px;
    border-radius: 30px;
    font-size: 13px;
    margin-bottom: 15px;
}

.hero h1 {
    font-size: clamp(30px, 5vw, 46px);
    line-height: 1.2;
    margin-bottom: 12px;
}

.hero p {
    color: #e3e0fa;
    max-width: 650px;
}

.hero-buttons {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 25px;
}

.btn {
    display: inline-block;
    text-decoration: none;
    padding: 11px 20px;
    border-radius: 9px;
    font-weight: 600;
    font-size: 14px;
}

.btn-light {
    background: white;
    color: #3b3474;
}

.btn-outline {
    color: white;
    border: 1px solid #ffffff99;
}

.container {
    max-width: 1100px;
    margin: 45px auto;
    padding: 0 22px;
}

.section {
    margin-bottom: 38px;
}

.section-heading {
    margin-bottom: 20px;
}

.section-heading h2 {
    color: #292e59;
    font-size: 25px;
}

.section-heading p {
    color: #85899e;
    font-size: 14px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 16px;
}

.info-card, .project-card, .about-card {
    background: white;
    border: 1px solid #eaebf4;
    border-radius: 15px;
    padding: 23px;
    box-shadow: 0 5px 20px #25294309;
}

.info-card small {
    color: #888ba0;
    display: block;
    margin-bottom: 5px;
}

.info-card strong {
    color: #30345c;
    overflow-wrap: anywhere;
}

.about-card {
    color: #666b81;
}

.skills-list {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.skill {
    background: #eeecff;
    color: #554b9b;
    border: 1px solid #ded9ff;
    padding: 10px 17px;
    border-radius: 30px;
    font-size: 14px;
    font-weight: 600;
}

.skill small {
    color: #8178b6;
    font-weight: 400;
}

.project-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 20px;
}

.project-card {
    transition: transform .2s, box-shadow .2s;
}

.project-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 28px #25294318;
}

.project-number {
    color: #796bc4;
    font-size: 13px;
    font-weight: 700;
}

.project-card h3 {
    margin: 8px 0;
    color: #30345c;
}

.project-card p {
    color: #777b90;
    font-size: 14px;
    margin-bottom: 12px;
}

.tech {
    color: #6257a5;
    font-size: 13px;
    margin-bottom: 15px;
}

.project-link {
    color: #6758b5;
    font-weight: 700;
    text-decoration: none;
    font-size: 14px;
}

.contact-card {
    background: linear-gradient(120deg, #252a52, #57478f);
    color: white;
    border-radius: 18px;
    padding: 32px;
    text-align: center;
}

.contact-card h2 {
    margin-bottom: 10px;
}

.contact-card p {
    color: #e0ddf5;
    margin-bottom: 18px;
}

.contact-links {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 12px;
}

.contact-links a {
    color: white;
    border: 1px solid #ffffff88;
    padding: 9px 17px;
    border-radius: 8px;
    text-decoration: none;
}

.footer {
    text-align: center;
    padding: 25px;
    color: #888ba0;
    font-size: 13px;
}

.toolbar {
    text-align: center;
    margin: 25px 0;
}

.print-btn {
    border: none;
    background: #6558b5;
    color: white;
    padding: 12px 22px;
    border-radius: 9px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
}

.empty {
    color: #888ba0;
    font-style: italic;
}

@media(max-width: 600px) {
    .hero {
        padding: 45px 7%;
        text-align: center;
        justify-content: center;
    }
    .hero-content {
        flex-basis: 100%;
    }
    .hero-buttons {
        justify-content: center;
    }
    .navbar {
        justify-content: center;
    }
    .nav-links {
        justify-content: center;
    }
}

@media print {
    body {
        background: white;
    }
    .navbar, .toolbar {
        display: none;
    }
    .hero {
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    .container {
        margin-top: 20px;
    }
    .info-card, .project-card, .about-card {
        break-inside: avoid;
        box-shadow: none;
    }
    .contact-card {
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
}
</style>
</head>

<body>

<nav class="navbar">
    <div class="logo">✦ MyPortfolio</div>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="profile.php">Edit Profile</a>
        <a href="projects.php">Projects</a>
        <a href="skills.php">Skills</a>
    </div>
</nav>

<section class="hero">

    <?php if ($photo): ?>
        <img class="avatar" src="<?php echo e($photo); ?>" alt="Profile photo">
    <?php else: ?>
        <div class="avatar-placeholder"><?php echo e($initial); ?></div>
    <?php endif; ?>

    <div class="hero-content">
        <span class="tag">STUDENT PORTFOLIO</span>

        <h1>Hello, I'm <?php echo e($name); ?>.</h1>

        <p>
            <?php
            echo !empty($profile["about_me"])
                ? nl2br(e($profile["about_me"]))
                : "Welcome to my portfolio! I am a student passionate about learning, technology and building new skills.";
            ?>
        </p>

        <div class="hero-buttons">
            <?php if (!empty($profile["linkedin"])): ?>
                <a class="btn btn-light"
                   href="<?php echo e($profile["linkedin"]); ?>"
                   target="_blank" rel="noopener noreferrer">LinkedIn ↗</a>
            <?php endif; ?>

            <?php if (!empty($profile["github"])): ?>
                <a class="btn btn-outline"
                   href="<?php echo e($profile["github"]); ?>"
                   target="_blank" rel="noopener noreferrer">GitHub ↗</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="toolbar">
    <button class="print-btn" onclick="window.print()">
        ↓ Print / Save as PDF
    </button>
</div>

<main class="container">

    <section class="section">
        <div class="section-heading">
            <h2>About Me</h2>
            <p>A little introduction about myself</p>
        </div>
        <div class="about-card">
            <?php echo !empty($profile["about_me"])
                ? nl2br(e($profile["about_me"]))
                : "No introduction added yet. Use Edit Profile to add your introduction."; ?>
        </div>
    </section>

    <section class="section">
        <div class="section-heading">
            <h2>Education & Details</h2>
            <p>My academic and personal information</p>
        </div>

        <div class="info-grid">
            <div class="info-card">
                <small>Full Name</small>
                <strong><?php echo e($name); ?></strong>
            </div>
            <div class="info-card">
                <small>College</small>
                <strong><?php echo e($profile["college"] ?? "Not added"); ?></strong>
            </div>
            <div class="info-card">
                <small>Degree</small>
                <strong><?php echo e($profile["degree"] ?? "Not added"); ?></strong>
            </div>
            <div class="info-card">
                <small>Branch</small>
                <strong><?php echo e($profile["branch"] ?? "Not added"); ?></strong>
            </div>
            <div class="info-card">
                <small>Graduation Year</small>
                <strong><?php echo e($profile["graduation_year"] ?? "Not added"); ?></strong>
            </div>
            <div class="info-card">
                <small>Phone</small>
                <strong><?php echo e($profile["phone"] ?? "Not added"); ?></strong>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="section-heading">
            <h2>My Skills</h2>
            <p>Technologies and abilities I have learned</p>
        </div>

        <div class="skills-list">
            <?php if ($skills->num_rows > 0): ?>
                <?php while ($skill = $skills->fetch_assoc()): ?>
                    <span class="skill">
                        <?php echo e($skill["skill_name"]); ?>
                        <small>· <?php echo e($skill["skill_level"]); ?></small>
                    </span>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="empty">No skills added yet.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="section">
        <div class="section-heading">
            <h2>Featured Projects</h2>
            <p>Some of the work I have created</p>
        </div>

        <div class="project-grid">
            <?php if ($projects->num_rows > 0): ?>
                <?php $count = 1; ?>
                <?php while ($project = $projects->fetch_assoc()): ?>
                    <div class="project-card">
                        <span class="project-number">
                            PROJECT <?php echo str_pad($count++, 2, "0", STR_PAD_LEFT); ?>
                        </span>

                        <h3><?php echo e($project["project_title"]); ?></h3>

                        <p>
                            <?php echo nl2br(e($project["description"])); ?>
                        </p>

                        <div class="tech">
                            <?php echo e($project["technologies"]); ?>
                        </div>

                        <?php if (!empty($project["project_link"])): ?>
                            <a class="project-link"
                               href="<?php echo e($project["project_link"]); ?>"
                               target="_blank" rel="noopener noreferrer">
                                Explore Project ↗
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="empty">No projects added yet.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="section">
        <div class="contact-card">
            <h2>Let's Connect!</h2>
            <p>Thank you for visiting my student portfolio.</p>

            <div class="contact-links">
                <?php if (!empty($profile["linkedin"])): ?>
                    <a href="<?php echo e($profile["linkedin"]); ?>"
                       target="_blank" rel="noopener noreferrer">LinkedIn</a>
                <?php endif; ?>

                <?php if (!empty($profile["github"])): ?>
                    <a href="<?php echo e($profile["github"]); ?>"
                       target="_blank" rel="noopener noreferrer">GitHub</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

</main>

<footer class="footer">
    © <?php echo date("Y"); ?> <?php echo e($name); ?> · Created with Student Portfolio Builder
</footer>

</body>
</html>