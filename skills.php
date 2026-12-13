<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$message = "";

// Delete skill
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {
    $id = (int) $_POST["delete_id"];

    $stmt = $conn->prepare(
        "DELETE FROM skills WHERE skill_id = ? AND user_id = ?"
    );
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();

    header("Location: skills.php?deleted=1");
    exit;
}

// Get skill for editing
$edit_skill = null;

if (isset($_GET["edit"])) {
    $id = (int) $_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM skills WHERE skill_id = ? AND user_id = ?"
    );
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $edit_skill = $stmt->get_result()->fetch_assoc();
}

// Add or update skill
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["save_skill"])) {

    $skill_name = trim($_POST["skill_name"] ?? "");
    $category = $_POST["skill_category"] ?? "";
    $level = $_POST["skill_level"] ?? "";
    $id = (int) ($_POST["skill_id"] ?? 0);

    $allowed_categories = ["Technical", "Soft Skill"];
    $allowed_levels = ["Beginner", "Intermediate", "Advanced"];

    if ($skill_name === "") {
        $message = "Please enter a skill name.";
    } elseif (!in_array($category, $allowed_categories, true) ||
              !in_array($level, $allowed_levels, true)) {
        $message = "Please select a valid category and skill level.";
    } else {

        if ($id > 0) {
            $stmt = $conn->prepare(
                "UPDATE skills SET skill_name = ?,
                skill_category = ?, skill_level = ?
                WHERE skill_id = ? AND user_id = ?"
            );

            $stmt->bind_param(
                "sssii",
                $skill_name, $category, $level, $id, $user_id
            );
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO skills
                (user_id, skill_name, skill_category, skill_level)
                VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "isss",
                $user_id, $skill_name, $category, $level
            );
        }

        if ($stmt->execute()) {
            header("Location: skills.php?saved=1");
            exit;
        } else {
            $message = "Unable to save skill. Please try again.";
        }
    }
}

// Fetch skills
$stmt = $conn->prepare(
    "SELECT * FROM skills WHERE user_id = ? ORDER BY skill_id DESC"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$skills = $stmt->get_result();

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Skills | StudentFolio</title>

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

.field {
    margin-bottom: 16px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
    color: #555a78;
}

input, select {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid #e0e2ed;
    border-radius: 9px;
    font-size: 14px;
    font-family: inherit;
    outline: none;
    background: #fcfcff;
}

input:focus, select:focus {
    border-color: #7669c2;
    box-shadow: 0 0 0 3px #7669c21a;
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

.section-heading {
    margin: 30px 0 18px;
}

.section-heading h2 {
    font-size: 21px;
}

.section-heading p {
    color: #9295a9;
    font-size: 13px;
}

.skill-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
}

.skill-card {
    background: white;
    border: 1px solid #ededf5;
    padding: 23px;
    border-radius: 15px;
    box-shadow: 0 5px 18px #20254408;
    transition: .2s;
}

.skill-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 25px #25294312;
}

.skill-icon {
    width: 43px;
    height: 43px;
    background: #eeecff;
    color: #6558b5;
    display: grid;
    place-items: center;
    border-radius: 12px;
    font-size: 21px;
    margin-bottom: 15px;
}

.skill-card h3 {
    font-size: 17px;
    margin-bottom: 8px;
}

.category {
    color: #6558b5;
    font-size: 12px;
    font-weight: 600;
    background: #f1efff;
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    margin-bottom: 13px;
}

.level {
    font-size: 13px;
    color: #85899e;
    margin-bottom: 17px;
}

.level strong {
    color: #474b72;
}

.actions {
    display: flex;
    gap: 15px;
    align-items: center;
}

.actions a {
    text-decoration: none;
    font-size: 13px;
    color: #6558b5;
    font-weight: 700;
}

.delete-btn {
    border: none;
    background: none;
    color: #d35a65;
    font-size: 13px;
    cursor: pointer;
    font-weight: 700;
}

.empty {
    background: white;
    padding: 25px;
    border-radius: 12px;
    color: #9295a9;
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
        <a href="projects.php">▣ My Projects</a>
        <a href="skills.php" class="active">✧ My Skills</a>
        <a href="preview.php">◫ Portfolio Preview</a>
        <a href="logout.php">↪ Logout</a>
    </nav>
</aside>

<main class="main">

<header class="topbar">
    <h2>My Skills</h2>
    <p>Showcase your abilities and strengths</p>
</header>

<div class="content">

    <div class="heading">
        <h1>Skills & Expertise ✨</h1>
        <p>Highlight what you know and what you are learning.</p>
    </div>

    <?php if (isset($_GET["saved"])): ?>
        <div class="message">✓ Skill saved successfully!</div>
    <?php endif; ?>

    <?php if (isset($_GET["deleted"])): ?>
        <div class="message">✓ Skill deleted successfully!</div>
    <?php endif; ?>

    <?php if ($message): ?>
        <div class="error"><?php echo e($message); ?></div>
    <?php endif; ?>

    <section class="form-card">

        <h3 class="form-title">
            <?php echo $edit_skill ? "✏️ Edit Skill" : "＋ Add a New Skill"; ?>
        </h3>

        <form method="POST">

            <input type="hidden" name="skill_id"
                   value="<?php echo e($edit_skill["skill_id"] ?? ""); ?>">

            <div class="form-grid">

                <div class="field">
                    <label>Skill Name *</label>
                    <input type="text" name="skill_name" required
                           placeholder="e.g. Python, Communication"
                           value="<?php echo e($edit_skill["skill_name"] ?? ""); ?>">
                </div>

                <div class="field">
                    <label>Skill Category</label>
                    <select name="skill_category" required>
                        <option value="">Select Category</option>
                        <option value="Technical"
                            <?php if (($edit_skill["skill_category"] ?? "") === "Technical") echo "selected"; ?>>
                            Technical Skill
                        </option>
                        <option value="Soft Skill"
                            <?php if (($edit_skill["skill_category"] ?? "") === "Soft Skill") echo "selected"; ?>>
                            Soft Skill
                        </option>
                    </select>
                </div>

                <div class="field">
                    <label>Proficiency Level</label>
                    <select name="skill_level" required>
                        <option value="">Select Level</option>
                        <option value="Beginner"
                            <?php if (($edit_skill["skill_level"] ?? "") === "Beginner") echo "selected"; ?>>
                            Beginner
                        </option>
                        <option value="Intermediate"
                            <?php if (($edit_skill["skill_level"] ?? "") === "Intermediate") echo "selected"; ?>>
                            Intermediate
                        </option>
                        <option value="Advanced"
                            <?php if (($edit_skill["skill_level"] ?? "") === "Advanced") echo "selected"; ?>>
                            Advanced
                        </option>
                    </select>
                </div>

            </div>

            <button type="submit" name="save_skill" class="save-btn">
                <?php echo $edit_skill ? "Update Skill →" : "Save Skill →"; ?>
            </button>

            <?php if ($edit_skill): ?>
                <a href="skills.php" class="cancel">Cancel</a>
            <?php endif; ?>

        </form>

    </section>

    <div class="section-heading">
        <h2>My Skill Collection</h2>
        <p>Your added skills will appear here.</p>
    </div>

    <div class="skill-grid">

        <?php if ($skills->num_rows > 0): ?>

            <?php while ($skill = $skills->fetch_assoc()): ?>

                <article class="skill-card">

                    <div class="skill-icon">✧</div>

                    <h3><?php echo e($skill["skill_name"]); ?></h3>

                    <span class="category">
                        <?php echo e($skill["skill_category"]); ?>
                    </span>

                    <div class="level">
                        Proficiency:
                        <strong><?php echo e($skill["skill_level"]); ?></strong>
                    </div>

                    <div class="actions">

                        <a href="skills.php?edit=<?php echo (int)$skill["skill_id"]; ?>">
                            ✏ Edit
                        </a>

                        <form method="POST"
                              onsubmit="return confirm('Delete this skill?');">
                            <input type="hidden" name="delete_id"
                                   value="<?php echo (int)$skill["skill_id"]; ?>">
                            <button type="submit" class="delete-btn">
                                Delete
                            </button>
                        </form>

                    </div>

                </article>

            <?php endwhile; ?>

        <?php else: ?>

            <p class="empty">No skills added yet. Add your first skill above!</p>

        <?php endif; ?>

    </div>

</div>
</main>
</div>

</body>
</html>