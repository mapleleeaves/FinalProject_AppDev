<?php
session_start();
require_once "../config.php";
require_once "../functions.php";
init_db();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../index.php");
    exit();
}

$conn = db();

$users = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc();
$products = $conn->query("SELECT COUNT(*) AS total FROM products")->fetch_assoc();
$orders = $conn->query("SELECT COUNT(*) AS total FROM orders")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&family=Great+Vibes&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=<?php echo filemtime("css/style.css"); ?>">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="../index.php"><?php echo GROUP_NAME; ?></a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="index.php">Dashboard</a>
            <a class="nav-link" href="users.php">Users</a>
            <a class="nav-link" href="products.php">Products</a>
            <a class="nav-link" href="reports.php">Reports</a>
            <a class="nav-link" href="../logout.php">Logout</a>
        </div>
    </div>
</nav>
<main>

<div class="container mt-5">
    <div class="hero text-center mb-4">
        <h1 class="mb-0">Admin Dashboard</h1>
    </div>

    <div class="row g-4 text-center">
        <div class="col-md-4">
            <div class="card p-4">
                <h2><?php echo (int)$users["total"]; ?></h2>
                <p class="mb-0">Total Users</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4">
                <h2><?php echo (int)$products["total"]; ?></h2>
                <p class="mb-0">Total Products</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4">
                <h2><?php echo (int)$orders["total"]; ?></h2>
                <p class="mb-0">Total Orders</p>
            </div>
        </div>
    </div>

    <div class="text-center mt-5">
        <a href="users.php" class="btn btn-primary m-2">Manage Users</a>
        <a href="products.php" class="btn btn-primary m-2">Manage Products</a>
        <a href="reports.php" class="btn btn-primary m-2">View Reports</a>
    </div>
</div>
</main>

<footer class="text-center mt-5 p-3">
    <strong><?php echo GROUP_NAME; ?></strong><br>
    This website is for educational purposes only and is a requirement for our final project.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

