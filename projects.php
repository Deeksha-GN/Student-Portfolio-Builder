<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$message = "";

// Delete project
if (isset($_POST["delete_id"])) {
    $id = (int) $_POST["delete_id"];

    $stmt = $conn->prepare(
        "DELETE FROM projects WHERE project_id = ? AND user_id = ?"
    );
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();

    header("Location: projects.php?deleted=1");
    exit;
}

// Edit project
$edit_project = null;

if (isset($_GET["edit"])) {
    $id = (int) $_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM projects WHERE project_id = ? AND user_id = ?"
    );
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $edit_project = $stmt->get_result()->fetch_assoc();
}

// Add or update project
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["save_project"])) {

    $title = trim($_POST["project_title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $technologies = trim($_POST["technologies"] ?? "");
    $link = trim($_POST["project_link"] ?? "");
    $id = (int) ($_POST["project_id"] ?? 0);

    if ($title === "") {
        $message = "Project title is required.";
    } elseif ($link !== "" && !filter_var($link, FILTER_VALIDATE_URL)) {
        $message = "Please enter a valid project URL.";
    } else {

        if ($id > 0) {
            $stmt = $conn->prepare(
                "UPDATE projects SET project_title = ?,
                description = ?, technologies = ?, project_link = ?
                WHERE project_id = ? AND user_id = ?"
            );

            $stmt->bind_param(
                "ssssii",
                $title, $description, $technologies,
                $link, $id, $user_id
            );
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO projects
                (user_id, project_title, description, technologies, project_link)
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "issss",
                $user_id, $title, $description, $technologies, $link
            );
        }

        if ($stmt->execute()) {
            header("Location: projects.php?saved=1");
            exit;
        } else {
            $message = "Unable to save project.";
        }
    }
}

// Fetch all projects
$stmt = $conn->prepare(
    "SELECT * FROM projects WHERE user_id = ? ORDER BY project_id DESC"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$projects = $stmt->get_result();

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Projects | StudentFolio</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f5f6fc;
    color: #292d4e;
}

.layout {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 240px;
    background: #191d3a;
    color: white;
    padding: 28px 17px;
    flex-shrink: 0;
}

.brand {
    font-size: 22px;
    font-weight: 700;
    padding: 0 12px 35px;
}

.brand span {
    color: #b5a6ff;
}

.menu-title {
    font-size: 11px;
    color: #858aa9;
    padding: 12px;
}

.menu a {
    display: block;
    padding: 13px 14px;
    margin: 5px 0;
    color: #d8daeb;
    text-decoration: none;
    border-radius: 9px;
    font-size: 14px;
}

.menu a:hover,
.menu a.active {
    background: #514a91;
    color: white;
}

.main {
    flex: 1;
    min-width: 0;
}

.topbar {
    background: white;
    padding: 20px 35px;
    border-bottom: 1px solid #eee;
}

.topbar p {
    color: #9295a9;
    font-size: 13px;
    margin-top: 4px;
}

.content {
    max-width: 1150px;
    margin: auto;
    padding: 32px;
}

.heading {
    margin-bottom: 25px;
}

.heading h1 {
    font-size: 27px;
    color: #292d54;
}

.heading p {
    color: #898da2;
    font-size: 14px;
    margin-top: 5px;
}

.form-card {
    background: white;
    border: 1px solid #ededf5;
    border-radius: 17px;
    padding: 27px;
    margin-bottom: 30px;
    box-shadow: 0 5px 20px #20254408;
}

.form-title {
    font-size: 18px;
    margin-bottom: 22px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.field.full {
    grid-column: 1 / -1;
}

.field {
    margin-bottom: 15px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
    color: #555a78;
}

input, textarea {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid #e0e2ed;
    border-radius: 9px;
    font-size: 14px;
    font-family: inherit;
    outline: none;
    background: #fcfcff;
}

input:focus, textarea:focus {
    border-color: #7669c2;
    box-shadow: 0 0 0 3px #7669c21a;
}

textarea {
    min-height: 100px;
    resize: vertical;
}

.save-btn {
    background: linear-gradient(120deg, #55488f, #7869c2);
    color: white;
    padding: 13px 25px;
    border: 0;
    border-radius: 9px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 700;
}

.cancel {
    margin-left: 12px;
    color: #6758b5;
    text-decoration: none;
    font-size: 14px;
}

.message {
    padding: 13px;
    background: #e8f8ee;
    color: #287747;
    border-radius: 9px;
    margin-bottom: 18px;
}

.error {
    padding: 13px;
    background: #fff0f0;
    color: #a43b3b;
    border-radius: 9px;
    margin-bottom: 18px;
}

.project-heading {
    margin: 30px 0 18px;
}

.project-heading h2 {
    font-size: 21px;
}

.project-heading p {
    font-size: 13px;
    color: #9295a9;
}

.project-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.project-card {
    background: white;
    border: 1px solid #ededf5;
    border-radius: 16px;
    padding: 24px;
    transition: .2s;
    box-shadow: 0 5px 18px #20254408;
}

.project-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 25px #25294312;
}

.project-icon {
    width: 45px;
    height: 45px;
    background: #eeecff;
    color: #6558b5;
    display: grid;
    place-items: center;
    border-radius: 12px;
    font-size: 22px;
    margin-bottom: 15px;
}

.project-card h3 {
    font-size: 17px;
    margin-bottom: 10px;
    color: #30345d;
}

.project-card p {
    color: #777b90;
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 14px;
    overflow-wrap: anywhere;
}

.tech {
    color: #6558b5;
    font-size: 12px;
    background: #f1efff;
    padding: 7px 11px;
    border-radius: 7px;
    display: inline-block;
    margin-bottom: 17px;
}

.card-actions {
    display: flex;
    gap: 15px;
    align-items: center;
    flex-wrap: wrap;
}

.card-actions a {
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    color: #6558b5;
}

.delete-btn {
    border: none;
    background: transparent;
    color: #d35a65;
    font-size: 13px;
    cursor: pointer;
    font-weight: 700;
}

.empty {
    color: #9295a9;
    padding: 25px;
    background: white;
    border-radius: 12px;
}

@media(max-width:750px) {
    .layout {
        display: block;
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
    }

    .menu-title {
        display: none;
    }

    .menu a {
        font-size: 12px;
        padding: 9px;
    }

    .content {
        padding: 18px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .field.full {
        grid-column: auto;
    }
}
</style>
</head>

<body>

<div class="layout">

<aside class="sidebar">
    <div class="brand">✦ Student<span>Folio</span></div>
    <div class="menu-title">MAIN MENU</div>

    <nav class="menu">
        <a href="dashboard.php">⌂ Dashboard</a>
        <a href="profile.php">◉ My Profile</a>
        <a href="projects.php" class="active">▣ My Projects</a>
        <a href="skills.php">✧ My Skills</a>
        <a href="preview.php">◫ Portfolio Preview</a>
        <a href="logout.php">↪ Logout</a>
    </nav>
</aside>

<main class="main">

<header class="topbar">
    <h2>My Projects</h2>
    <p>Showcase your creativity and achievements</p>
</header>

<div class="content">

    <div class="heading">
        <h1>Project Showcase 💼</h1>
        <p>Add and manage the projects you have worked on.</p>
    </div>

    <?php if (isset($_GET["saved"])): ?>
        <div class="message">✓ Project saved successfully!</div>
    <?php endif; ?>

    <?php if (isset($_GET["deleted"])): ?>
        <div class="message">✓ Project deleted successfully!</div>
    <?php endif; ?>

    <?php if ($message): ?>
        <div class="error"><?php echo e($message); ?></div>
    <?php endif; ?>

    <section class="form-card">
        <h3 class="form-title">
            <?php echo $edit_project ? "✏️ Edit Project" : "＋ Add New Project"; ?>
        </h3>

        <form method="POST">
            <input type="hidden" name="project_id"
                   value="<?php echo e($edit_project["project_id"] ?? ""); ?>">

            <div class="form-grid">

                <div class="field full">
                    <label>Project Title *</label>
                    <input type="text" name="project_title" required
                           placeholder="Enter your project name"
                           value="<?php echo e($edit_project["project_title"] ?? ""); ?>">
                </div>

                <div class="field full">
                    <label>Project Description</label>
                    <textarea name="description"
                              placeholder="Describe your project and its purpose..."><?php echo e($edit_project["description"] ?? ""); ?></textarea>
                </div>

                <div class="field">
                    <label>Technologies Used</label>
                    <input type="text" name="technologies"
                           placeholder="PHP, MySQL, HTML, CSS"
                           value="<?php echo e($edit_project["technologies"] ?? ""); ?>">
                </div>

                <div class="field">
                    <label>Project URL</label>
                    <input type="url" name="project_link"
                           placeholder="https://..."
                           value="<?php echo e($edit_project["project_link"] ?? ""); ?>">
                </div>

            </div>

            <button type="submit" name="save_project" class="save-btn">
                <?php echo $edit_project ? "Update Project →" : "Save Project →"; ?>
            </button>

            <?php if ($edit_project): ?>
                <a href="projects.php" class="cancel">Cancel</a>
            <?php endif; ?>
        </form>
    </section>

    <div class="project-heading">
        <h2>My Project Collection</h2>
        <p>Your saved projects appear here.</p>
    </div>

    <div class="project-grid">

        <?php if ($projects->num_rows > 0): ?>

            <?php while ($project = $projects->fetch_assoc()): ?>

                <article class="project-card">

                    <div class="project-icon">▣</div>

                    <h3><?php echo e($project["project_title"]); ?></h3>

                    <p><?php echo nl2br(e($project["description"])); ?></p>

                    <?php if (!empty($project["technologies"])): ?>
                        <span class="tech">
                            ✧ <?php echo e($project["technologies"]); ?>
                        </span>
                    <?php endif; ?>

                    <div class="card-actions">

                        <a href="projects.php?edit=<?php echo (int)$project["project_id"]; ?>">
                            ✏ Edit
                        </a>

                        <?php if (!empty($project["project_link"])): ?>
                            <a href="<?php echo e($project["project_link"]); ?>"
                               target="_blank" rel="noopener noreferrer">
                                ↗ View
                            </a>
                        <?php endif; ?>

                        <form method="POST"
                              onsubmit="return confirm('Delete this project?');">
                            <input type="hidden" name="delete_id"
                                   value="<?php echo (int)$project["project_id"]; ?>">
                            <button type="submit" class="delete-btn">
                                Delete
                            </button>
                        </form>

                    </div>
                </article>

            <?php endwhile; ?>

        <?php else: ?>

            <p class="empty">No projects added yet. Add your first project above!</p>

        <?php endif; ?>

    </div>

</div>
</main>
</div>

</body>
</html>