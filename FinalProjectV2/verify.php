<?php
session_start();
require_once "config.php";
require_once "functions.php";
init_db();

$conn = db();

$conn->query("
    CREATE TABLE IF NOT EXISTS email_verifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        email VARCHAR(100) NOT NULL,
        token_hash VARCHAR(255) NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$email = trim($_GET["email"] ?? "");
$token = trim($_GET["token"] ?? "");
$message = "";

if ($email === "" || $token === "") {
    $message = "Invalid verification link.";
} else {
    $stmt = $conn->prepare("SELECT * FROM email_verifications WHERE email = ? ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        $message = "Verification record not found.";
    } elseif (strtotime($row["expires_at"]) < time()) {
        $message = "Verification link has expired.";
    } elseif (!password_verify($token, $row["token_hash"])) {
        $message = "Invalid token.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET email_verified = 1 WHERE id = ?");
        $stmt->bind_param("i", $row["user_id"]);
        $stmt->execute();

        $stmt = $conn->prepare("DELETE FROM email_verifications WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $message = "Email verified successfully. You can now log in.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email | <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&family=Great+Vibes&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=<?php echo filemtime("css/style.css"); ?>">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><?php echo GROUP_NAME; ?></a>
    </div>
</nav>

<div class="container mt-5">
    <div class="hero text-center">
        <h1 class="mb-3">Email Verification</h1>
        <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
        <a href="login.php" class="btn btn-primary">Go to Login</a>
    </div>
</div>

<footer class="text-center mt-5 p-3">
    <strong><?php echo GROUP_NAME; ?></strong><br>
    This website is for educational purposes only and is a requirement for our final project.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

