<?php
session_start();
require_once "config.php";
require_once "functions.php";
init_db();

if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

$conn = db();

if (isset($_GET["cat"])) {
    $category_id = (int)$_GET["cat"];
} else {
    $category_id = 0;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_to_cart"])) {
    $product_id = (int)$_POST["product_id"];

    if (isset($_SESSION["cart"][$product_id])) {
        $_SESSION["cart"][$product_id]++;
    } else {
        $_SESSION["cart"][$product_id] = 1;
    }

    $_SESSION["added_to_cart"] = true;

    header("Location: store.php");
    exit();
}

$categories = $conn->query("SELECT * FROM categories ORDER BY name");

if ($category_id > 0) {
    $stmt = $conn->prepare("
        SELECT products.*, categories.name AS category_name
        FROM products
        INNER JOIN categories ON products.category_id = categories.id
        WHERE categories.id = ?
        ORDER BY products.name
    ");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $products = $stmt->get_result();
} else {
    $products = $conn->query("
        SELECT products.*, categories.name AS category_name
        FROM products
        INNER JOIN categories ON products.category_id = categories.id
        ORDER BY categories.name, products.name
    ");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store | <?php echo APP_NAME; ?></title>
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
        <h1 class="mb-2">C&C Bags</h1>
        <p class="mb-0">Browse our cute and coquette-inspired collection of backpacks, handbags, travel bags, and luggage.</p>
    </div>

    <div class="mb-4 text-center">
        <a href="store.php" class="btn btn-primary m-1">All</a>
        <?php while ($cat = $categories->fetch_assoc()): ?>
            <a href="store.php?cat=<?php echo (int)$cat["id"]; ?>" class="btn btn-primary m-1">
                <?php echo htmlspecialchars($cat["name"]); ?>
            </a>
        <?php endwhile; ?>
    </div>

    <div class="row g-4">
        <?php while ($row = $products->fetch_assoc()): ?>
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <span class="badge bg-danger rounded-pill mb-2 align-self-start">
                            <?php echo htmlspecialchars($row["category_name"]); ?>
                        </span>

                        <?php if (!empty($row["image_url"])): ?>
                            <img src="<?php echo htmlspecialchars($row["image_url"]); ?>"
                                class="card-img-top rounded mb-3"
                                alt="<?php echo htmlspecialchars($row["name"]); ?>"
                                style="height:260px; object-fit:cover;">
                        <?php endif; ?>

                        <h5 class="card-title"><?php echo htmlspecialchars($row["name"]); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars($row["description"]); ?></p>

                        <p class="price mb-2">
                            ₱<?php echo number_format((float)$row["price"], 2); ?></p>
                        <p class="mb-3"><strong>Stock:</strong> <?php echo (int)$row["stock"]; ?></p>

                        <form method="post" class="mt-auto">
                            <input type="hidden" name="product_id" value="<?php echo (int)$row["id"]; ?>">
                            <button type="submit" name="add_to_cart" class="btn btn-primary w-100">
                                Add to Cart
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<footer class="text-center mt-5 p-3">
    <strong><?php echo GROUP_NAME; ?></strong><br>
    This website is for educational purposes only and is a requirement for our final project.
</footer>
<?php if (isset($_SESSION["added_to_cart"])): ?>

<div class="toast-container position-fixed top-0 end-0 p-3">
    <div id="cartToast" class="toast border-0 shadow" role="alert">
        <div class="toast-header bg-danger text-white">
            <strong class="me-auto">Coquette Bags</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
        </div>

        <div class="toast-body">
            Item added to your cart successfully!
        </div>
    </div>
</div>

<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php if (isset($_SESSION["added_to_cart"])): ?>
<script>
document.addEventListener("DOMContentLoaded", function () {
    var toastEl = document.getElementById("cartToast");
    var toast = new bootstrap.Toast(toastEl);
    toast.show();
});
</script>

<?php unset($_SESSION["added_to_cart"]); ?>
<?php endif; ?>

</body>
</html>

