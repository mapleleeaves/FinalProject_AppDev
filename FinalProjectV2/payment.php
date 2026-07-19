<?php
session_start();
require_once "config.php";
require_once "functions.php";
init_db();

require_login();

if (!isset($_SESSION["pending_order_id"])) {
    header("Location: cart.php");
    exit();
}

$conn = db();
$order_id = (int)$_SESSION["pending_order_id"];

$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header("Location: cart.php");
    exit();
}

$stmt_items = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$items = $stmt_items->get_result();

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $payment_method = trim($_POST["payment_method"] ?? "");
    $reference_number = trim($_POST["reference_number"] ?? "");

    if ($payment_method === "") {
        $message = "Please choose a payment method.";
    } else {
        $full_payment = $payment_method;
        if ($reference_number !== "") {
            $full_payment .= " - Ref: " . $reference_number;
        }

        $stmt = $conn->prepare("UPDATE orders SET payment_method = ?, status = 'Paid' WHERE id = ?");
        $stmt->bind_param("si", $full_payment, $order_id);
        $stmt->execute();

        audit("PAYMENT", "Paid order " . $order["order_number"]);

        $_SESSION["cart"] = [];
        unset($_SESSION["pending_order_id"]);

        header("Location: store.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment | <?php echo APP_NAME; ?></title>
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
    <div class="hero text-center mb-4">
        <h1 class="mb-0">Payment</h1>
    </div>

    <?php if ($message !== ""): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-7">
            <div class="card p-4">
                <h4 class="mb-3">Choose Payment Method</h4>

                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Payment Method</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="">Select payment method</option>
                            <option value="Cash on Delivery">Cash on Delivery</option>
                            <option value="GCash">GCash</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Reference Number (optional)</label>
                        <input type="text" name="reference_number" class="form-control">
                    </div>

                    <button type="submit" class="btn btn-primary">Confirm Payment</button>
                </form>

                <div class="alert alert-warning mt-3 mb-0">
                    This is a mock payment page for educational purposes only.
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card p-4">
                <h4>Order Summary</h4>

                <?php while ($item = $items->fetch_assoc()): ?>
                    <div class="d-flex justify-content-between border-bottom py-2">
                        <div>
                            <?php echo htmlspecialchars($item["product_name"]); ?>
                            <small class="text-muted">x<?php echo (int)$item["quantity"]; ?></small>
                        </div>
                        <div>₱<?php echo number_format((float)$item["total"], 2); ?></div>
                    </div>
                <?php endwhile; ?>

                <hr>
                <h5>Total: ₱<?php echo number_format((float)$order["subtotal"], 2); ?></h5>
                <p class="mb-0"><strong>Status:</strong> <?php echo htmlspecialchars($order["status"]); ?></p>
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

