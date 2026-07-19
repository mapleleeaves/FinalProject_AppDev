<?php
session_start();
require_once "config.php";
require_once "functions.php";
init_db();

require_login();

if (!isset($_SESSION["cart"]) || empty($_SESSION["cart"])) {
    header("Location: cart.php");
    exit();
}

$user = current_user();
$cart_items = cart_items();
$total = cart_subtotal();
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $shipping_name = trim($_POST["shipping_name"] ?? "");
    $shipping_address = trim($_POST["shipping_address"] ?? "");
    $contact_number = trim($_POST["contact_number"] ?? "");
    $notes = trim($_POST["notes"] ?? "");

    if ($shipping_name === "" || $shipping_address === "" || $contact_number === "") {
        $message = "Please complete all required fields.";
    } else {
        $conn = db();

        $order_number = "ORD" . date("YmdHis") . rand(100, 999);
        $status = "Pending Payment";

        $stmt = $conn->prepare("
            INSERT INTO orders
            (order_number, user_id, subtotal, status, shipping_name, shipping_address, contact_number, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "sidsssss",
            $order_number,
            $_SESSION["user_id"],
            $total,
            $status,
            $shipping_name,
            $shipping_address,
            $contact_number,
            $notes
        );
        $stmt->execute();

        $order_id = $conn->insert_id;

        $stmt_item = $conn->prepare("
            INSERT INTO order_items
            (order_id, product_id, product_name, price, quantity, total)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        foreach ($cart_items as $item) {
            $line_total = $item["price"] * $item["quantity"];

            $stmt_item->bind_param(
                "iisdid",
                $order_id,
                $item["id"],
                $item["name"],
                $item["price"],
                $item["quantity"],
                $line_total
            );
            $stmt_item->execute();
        }

        $_SESSION["pending_order_id"] = $order_id;
        header("Location: payment.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | <?php echo APP_NAME; ?></title>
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
        <h1 class="mb-0">Checkout</h1>
    </div>

    <?php if ($message !== ""): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-7">
            <div class="card p-4">
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Complete Name</label>
                        <input type="text" name="shipping_name" class="form-control" value="<?php echo htmlspecialchars($user["name"]); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Complete Address</label>
                        <textarea name="shipping_address" class="form-control" rows="3" required><?php echo htmlspecialchars($user["address"]); ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="contact_number" class="form-control" value="<?php echo htmlspecialchars($user["contact_number"]); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="3"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Proceed to Payment</button>
                </form>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card p-4">
                <h4>Order Summary</h4>

                <?php foreach ($cart_items as $item): ?>
                    <div class="d-flex justify-content-between border-bottom py-2">
                        <div>
                            <?php echo htmlspecialchars($item["name"]); ?>
                            <small class="text-muted">x<?php echo (int)$item["quantity"]; ?></small>
                        </div>
                        <div>₱<?php echo number_format((float)$item["price"] * (int)$item["quantity"], 2); ?></div>
                    </div>
                <?php endforeach; ?>

                <hr>
                <h5>Total: ₱<?php echo number_format((float)$total, 2); ?></h5>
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

