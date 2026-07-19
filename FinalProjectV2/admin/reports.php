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

$inventory = $conn->query("
    SELECT products.name, categories.name AS category_name, products.price, products.stock
    FROM products
    INNER JOIN categories ON products.category_id = categories.id
    ORDER BY categories.name, products.name
");

$stmt = $conn->prepare("
    SELECT * FROM audit_logs
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$stmt->bind_param("i", $_SESSION["user_id"]);
$stmt->execute();
$audit_logs = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | <?php echo APP_NAME; ?></title>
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
            <a class="nav-link" href="../logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-5">
    <div class="hero text-center mb-4">
        <h1 class="mb-0">Reports</h1>
    </div>

    <div class="card p-4 mb-4">
        <h4>Inventory Report</h4>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Remaining Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $inventory->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row["name"]); ?></td>
                            <td><?php echo htmlspecialchars($row["category_name"]); ?></td>
                            <td>₱<?php echo number_format((float)$row["price"], 2); ?></td>
                            <td><?php echo (int)$row["stock"]; ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card p-4">
        <h4>Audit Log Report</h4>
        <p class="text-muted mb-3">Shows activities made by the currently logged-in admin.</p>

        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>Date & Time</th>
                        <th>Action</th>
                        <th>Details</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($audit_logs->num_rows > 0): ?>
                        <?php while ($row = $audit_logs->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row["created_at"]); ?></td>
                                <td><?php echo htmlspecialchars($row["action"]); ?></td>
                                <td><?php echo htmlspecialchars($row["details"]); ?></td>
                                <td><?php echo htmlspecialchars($row["ip_address"]); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center">No audit log found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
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

