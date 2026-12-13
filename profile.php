<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$message = "";
$messageType = "";

function clean($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

// Get existing profile
$stmt = $conn->prepare("SELECT * FROM profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$profile = $result->fetch_assoc() ?: [];
$stmt->close();

$full_name = $profile['full_name'] ?? ($_SESSION['name'] ?? "");
$phone = $profile['phone'] ?? "";
$about_me = $profile['about_me'] ?? "";
$college = $profile['college'] ?? "";
$degree = $profile['degree'] ?? "";
$branch = $profile['branch'] ?? "";
$graduation_year = $profile['graduation_year'] ?? "";
$linkedin = $profile['linkedin'] ?? "";
$github = $profile['github'] ?? "";
$profile_photo = $profile['profile_photo'] ?? "";

// Save profile
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST['full_name'] ?? "");
    $phone = trim($_POST['phone'] ?? "");
    $about_me = trim($_POST['about_me'] ?? "");
    $college = trim($_POST['college'] ?? "");
    $degree = trim($_POST['degree'] ?? "");
    $branch = trim($_POST['branch'] ?? "");
    $graduation_year = trim($_POST['graduation_year'] ?? "");
    $linkedin = trim($_POST['linkedin'] ?? "");
    $github = trim($_POST['github'] ?? "");

    // Keep the old photo unless a new one is uploaded
    $newPhotoPath = $profile_photo;

    if (isset($_FILES['profile_photo']) &&
        $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK) {
            $message = "Photo upload failed. Please try again.";
            $messageType = "error";
        } elseif ($_FILES['profile_photo']['size'] > 2 * 1024 * 1024) {
            $message = "Photo must be smaller than 2 MB.";
            $messageType = "error";
        } else {
            $tmpFile = $_FILES['profile_photo']['tmp_name'];

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpFile);

            $allowedTypes = [
                "image/jpeg" => "jpg",
                "image/png"  => "png",
                "image/webp" => "webp"
            ];

            if (!isset($allowedTypes[$mime])) {
                $message = "Only JPG, JPEG, PNG and WEBP images are allowed.";
                $messageType = "error";
            } else {
                $uploadDir = __DIR__ . "/uploads/profiles/";

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $fileName = bin2hex(random_bytes(16)) . "." . $allowedTypes[$mime];
                $destination = $uploadDir . $fileName;

                if (move_uploaded_file($tmpFile, $destination)) {
                    $newPhotoPath = "uploads/profiles/" . $fileName;
                } else {
                    $message = "Could not save the photo. Check the uploads folder.";
                    $messageType = "error";
                }
            }
        }
    }

    // Save details only if there is no upload error
    if ($messageType !== "error") {

        $sql = "INSERT INTO profiles
        (user_id, full_name, phone, about_me, college, degree,
         branch, graduation_year, profile_photo, linkedin, github)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
        full_name = VALUES(full_name),
        phone = VALUES(phone),
        about_me = VALUES(about_me),
        college = VALUES(college),
        degree = VALUES(degree),
        branch = VALUES(branch),
        graduation_year = VALUES(graduation_year),
        profile_photo = VALUES(profile_photo),
        linkedin = VALUES(linkedin),
        github = VALUES(github)";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "issssssssss",
            $user_id,
            $full_name,
            $phone,
            $about_me,
            $college,
            $degree,
            $branch,
            $graduation_year,
            $newPhotoPath,
            $linkedin,
            $github
        );

        if ($stmt->execute()) {
            $profile_photo = $newPhotoPath;
            $message = "Your profile has been saved successfully!";
            $messageType = "success";
        } else {
            $message = "Database error: " . $stmt->error;
            $messageType = "error";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile | StudentFolio</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f5fb;
    color: #252743;
}

.sidebar {
    width: 240px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    background: #171936;
    padding: 30px 18px;
    color: white;
}

.logo {
    font-size: 23px;
    font-weight: bold;
    margin-bottom: 38px;
}

.logo span {
    color: #a99aff;
}

.sidebar a {
    display: block;
    color: #d9d9ed;
    text-decoration: none;
    padding: 14px;
    margin: 8px 0;
    border-radius: 10px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #45417c;
    color: white;
}

.main {
    margin-left: 240px;
    padding: 35px;
}

.heading h1 {
    font-size: 29px;
    margin-bottom: 8px;
}

.heading p {
    color: #777b94;
    margin-bottom: 25px;
}

.profile-card {
    max-width: 950px;
    background: white;
    border-radius: 18px;
    padding: 30px;
    box-shadow: 0 5px 25px rgba(35, 35, 75, .06);
}

.photo-section {
    display: flex;
    align-items: center;
    gap: 25px;
    margin-bottom: 30px;
    flex-wrap: wrap;
}

.avatar {
    width: 115px;
    height: 115px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #e6e0ff;
    background: #eeeaff;
}

.photo-info h3 {
    margin-bottom: 8px;
}

.photo-info p {
    color: #888;
    font-size: 13px;
    margin-bottom: 12px;
}

input[type="file"] {
    max-width: 100%;
    padding: 9px;
    background: #f5f3ff;
    border-radius: 8px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.field {
    margin-bottom: 18px;
}

.field.full {
    grid-column: 1 / -1;
}

label {
    display: block;
    font-size: 14px;
    font-weight: bold;
    margin-bottom: 8px;
}

input, textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #dedfee;
    border-radius: 9px;
    outline: none;
    font-size: 14px;
    background: #fcfcff;
}

input:focus, textarea:focus {
    border-color: #8370e8;
    box-shadow: 0 0 0 3px #eeeaff;
}

textarea {
    min-height: 105px;
    resize: vertical;
}

.save-btn {
    border: none;
    padding: 14px 28px;
    background: linear-gradient(135deg, #7664dc, #a18bed);
    color: white;
    border-radius: 10px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

.save-btn:hover {
    opacity: .9;
}

.message {
    padding: 13px;
    margin-bottom: 22px;
    border-radius: 9px;
}

.success {
    background: #e5f8ed;
    color: #187444;
}

.error {
    background: #ffe9e9;
    color: #a32626;
}

@media(max-width: 750px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .sidebar a {
        display: inline-block;
        padding: 9px;
        font-size: 13px;
    }

    .main {
        margin-left: 0;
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

<aside class="sidebar">
    <div class="logo">Student<span>Folio</span></div>
    <a href="dashboard.php">⌂ Dashboard</a>
    <a href="profile.php" class="active">◉ My Profile</a>
    <a href="projects.php">▣ My Projects</a>
    <a href="skills.php">✦ My Skills</a>
    <a href="preview.php">▤ Portfolio Preview</a>
    <a href="logout.php">↪ Logout</a>
</aside>

<main class="main">

    <div class="heading">
        <h1>My Profile</h1>
        <p>Build your professional student identity.</p>
    </div>

    <div class="profile-card">

        <?php if ($message !== ""): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo clean($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="profile.php" enctype="multipart/form-data">

            <div class="photo-section">

                <?php if (!empty($profile_photo) && file_exists(__DIR__ . "/" . $profile_photo)): ?>
                    <img
                        src="<?php echo clean($profile_photo); ?>"
                        class="avatar"
                        alt="Profile photo">
                <?php else: ?>
                    <div class="avatar" style="display:flex;align-items:center;justify-content:center;font-size:38px;color:#7664dc;">
                        <?php echo strtoupper(substr($full_name ?: "S", 0, 1)); ?>
                    </div>
                <?php endif; ?>

                <div class="photo-info">
                    <h3>Profile Picture</h3>
                    <p>Upload a clear photo. JPG, PNG or WEBP. Maximum size: 2 MB.</p>
                    <input
                        type="file"
                        name="profile_photo"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                </div>

            </div>

            <div class="form-grid">

                <div class="field">
                    <label>Full Name</label>
                    <input type="text" name="full_name"
                           value="<?php echo clean($full_name); ?>"
                           placeholder="Enter your full name">
                </div>

                <div class="field">
                    <label>Phone Number</label>
                    <input type="tel" name="phone"
                           value="<?php echo clean($phone); ?>"
                           placeholder="Enter phone number">
                </div>

                <div class="field full">
                    <label>About Me</label>
                    <textarea name="about_me"
                              placeholder="Write a short introduction about yourself"><?php echo clean($about_me); ?></textarea>
                </div>

                <div class="field">
                    <label>College Name</label>
                    <input type="text" name="college"
                           value="<?php echo clean($college); ?>"
                           placeholder="Enter college name">
                </div>

                <div class="field">
                    <label>Degree</label>
                    <input type="text" name="degree"
                           value="<?php echo clean($degree); ?>"
                           placeholder="Example: B.E.">
                </div>

                <div class="field">
                    <label>Branch</label>
                    <input type="text" name="branch"
                           value="<?php echo clean($branch); ?>"
                           placeholder="Example: Computer Science">
                </div>

                <div class="field">
                    <label>Graduation Year</label>
                    <input type="text" name="graduation_year"
                           value="<?php echo clean($graduation_year); ?>"
                           placeholder="Example: 2027">
                </div>

                <div class="field">
                    <label>LinkedIn Profile URL</label>
                    <input type="url" name="linkedin"
                           value="<?php echo clean($linkedin); ?>"
                           placeholder="https://linkedin.com/in/yourname">
                </div>

                <div class="field">
                    <label>GitHub Profile URL</label>
                    <input type="url" name="github"
                           value="<?php echo clean($github); ?>"
                           placeholder="https://github.com/yourname">
                </div>

            </div>

            <button type="submit" class="save-btn">Save My Profile</button>

        </form>
    </div>

</main>

</body>
</html>