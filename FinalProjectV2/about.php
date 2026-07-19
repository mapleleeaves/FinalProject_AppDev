<?php
session_start();
require_once "config.php";
require_once "functions.php";
init_db();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About | <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&family=Great+Vibes&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=<?php echo filemtime("css/style.css"); ?>">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><?php echo GROUP_NAME; ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <div class="navbar-nav ms-auto">

    <a class="nav-link" href="index.php">Home</a>
    <a class="nav-link" href="store.php">Store</a>
    <a class="nav-link" href="cart.php">Cart</a>
    <a class="nav-link" href="about.php">About</a>

    <?php if(isset($_SESSION["user_id"])): ?>

        <span class="nav-link text-white">
            Hi, <?php echo htmlspecialchars($_SESSION["name"]); ?>
        </span>

        <a class="nav-link" href="logout.php">Logout</a>

    <?php else: ?>

        <a class="nav-link" href="login.php">Login</a>
        <a class="nav-link" href="register.php">Register</a>

    <?php endif; ?>

</div>
        </div>
    </div>
</nav>

<div class="container mt-5">
    <div class="hero">
        <h1 class="text-center mb-4">About Our Company</h1>
        <p class="lead text-center">
            <?php echo APP_NAME; ?> is a simple online bag store created for our final project.
            We sell backpacks, handbags, travel bags, and luggage.
        </p>

        <hr>

        <h3 class="text-center mb-3">Group Members</h3>
        <div class="row justify-content-center">
            <div class="col-md-6">
                <ul class="list-group">
                    <li class="list-group-item">Patrick Calabia</li>
                    <li class="list-group-item">Shaina Calonge</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<footer class="text-center mt-5 p-3">
    <strong><?php echo GROUP_NAME; ?></strong><br>
    This website is for educational purposes only and is a requirement for our final project.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

