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
    <title><?php echo APP_NAME; ?></title>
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
    <div class="hero text-center">
        <h1 class="mb-3">Welcome to <?php echo APP_NAME; ?></h1>
        <p class="lead mb-4">
            Your cute and coquette online bag store for stylish backpacks, handbags, travel bags, and luggage.
        </p>
        <a href="store.php" class="btn btn-primary btn-lg">Shop Now</a>
    </div>
</div>

<div class="container mt-5 mb-5">
    <div class="categories-section">
        <div class="row g-4 text-center">
            <div class="col-md-4">
                <div class="category-card h-100">
                    <h4>Backpacks</h4>
                    <p class="mb-0">Perfect for school, work, and everyday use.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="category-card h-100">
                    <h4>Handbags</h4>
                    <p class="mb-0">Cute and stylish bags for daily outings.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="category-card h-100">
                    <h4>Travel Bags</h4>
                    <p class="mb-0">Spacious bags made for trips and luggage.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="footer-white text-center mt-auto py-3">
    <strong><?php echo GROUP_NAME; ?></strong><br>
    This website is for educational purposes only and is a requirement for our final project.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

