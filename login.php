<?php
session_start();
require "db.php";

$message = "";

if (isset($_GET["registered"])) {
    $message = "Registration successful! Please log in.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare(
        "SELECT user_id, name, password_hash FROM users WHERE email = ?"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user["password_hash"])) {
            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["name"] = $user["name"];

            header("Location: dashboard.php");
            exit;
        }
    }

    $message = "Invalid email or password.";
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - Student Portfolio Builder</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f4fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            background: white;
            padding: 30px;
            width: 350px;
            border-radius: 12px;
            box-shadow: 0 4px 15px #ccc;
        }
        h2 { text-align: center; color: #253b80; }
        input { width: 100%; padding: 11px; margin: 10px 0; box-sizing: border-box; }
        button {
            width: 100%;
            padding: 12px;
            background: #253b80;
            color: white;
            border: none;
            cursor: pointer;
        }
        .message { text-align: center; color: #253b80; }
        a { color: #253b80; }
    </style>
</head>
<body>
<div class="container">
    <h2>Welcome Back!</h2>

    <?php if ($message !== ""): ?>
        <p class="message"><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="email" name="email"
               placeholder="Email Address" required>

        <input type="password" name="password"
               placeholder="Password" required>

        <button type="submit">Login</button>
    </form>

    <p>New user? <a href="register.php">Register</a></p>
    <p><a href="index.php">Back to Home</a></p>
</div>
</body>
</html>