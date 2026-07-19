<?php
session_start();
require_once "config.php";
require_once "functions.php";
init_db();

if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

$conn = db();

if (isset($_GET["remove"])) {
    $product_id = (int)$_GET["remove"];
    unset($_SESSION["cart"][$product_id]);
    header("Location: cart.php");
    exit();
}

if (isset($_GET["clear"])) {
    $_SESSION["cart"] = [];
    header("Location: cart.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_cart"])) {
    foreach ($_POST["qty"] as $product_id => $qty) {
        $product_id = (int)$product_id;
        $qty = (int)$qty;

        if ($qty <= 0) {
            unset($_SESSION["cart"][$product_id]);
        } else {
            $_SESSION["cart"][$product_id] = $qty;
        }
    }
    header("Location: cart.php");
    exit();
}

$cart_items = [];
$total = 0;

foreach ($_SESSION["cart"] as $product_id => $qty) {
    $stmt = $conn->prepare("
        SELECT products.*, categories.name AS category_name
        FROM products
        INNER JOIN categories ON products.category_id = categories.id
        WHERE products.id = ?
    ");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $row["qty"] = $qty;
        $row["subtotal"] = $qty * $row["price"];
        $total += $row["subtotal"];
        $cart_items[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart | <?php echo APP_NAME; ?></title>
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
        <h1 class="mb-0">Your Cart</h1>
    </div>

    <?php if (empty($cart_items)): ?>
        <div class="alert alert-info">Your cart is empty.</div>
    <?php else: ?>
        <form method="post">
            <div class="table-responsive">
                <table class="table table-bordered bg-white">
                    <thead class="table-dark">
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th width="100">Qty</th>
                            <th>Subtotal</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item["name"]); ?></td>
                                <td><?php echo htmlspecialchars($item["category_name"]); ?></td>
                                <td>₱<?php echo number_format((float)$item["price"], 2); ?></td>
                                <td>
                                    <input
                                        type="number"
                                        name="qty[<?php echo (int)$item["id"]; ?>]"
                                        value="<?php echo (int)$item["qty"]; ?>"
                                        min="0"
                                        class="form-control"
                                    >
                                </td>
                                <td>₱<?php echo number_format((float)$item["subtotal"], 2); ?></td>
                                <td>
                                    <a href="cart.php?remove=<?php echo (int)$item["id"]; ?>" class="btn btn-danger btn-sm">
                                        Remove
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <h4 class="mb-3">Total: ₱<?php echo number_format((float)$total, 2); ?></h4>

            <div class="d-flex gap-2 flex-wrap">
                <button type="submit" name="update_cart" class="btn btn-primary">Update Cart</button>
                <a href="cart.php?clear=1" class="btn btn-secondary">Clear Cart</a>
                <a href="checkout.php" class="btn btn-success">Checkout</a>
            </div>
        </form>
    <?php endif; ?>
</div>

<footer class="text-center mt-5 p-3">
    <strong><?php echo GROUP_NAME; ?></strong><br>
    This website is for educational purposes only and is a requirement for our final project.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

