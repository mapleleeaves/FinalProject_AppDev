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
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = (int)($_POST["id"] ?? 0);
    $category_id = (int)($_POST["category_id"] ?? 0);
    $name = trim($_POST["name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $price = (float)($_POST["price"] ?? 0);
    $stock = (int)($_POST["stock"] ?? 0);
    $image_url = trim($_POST["image_url"] ?? "");

    if ($category_id <= 0 || $name === "" || $description === "" || $price <= 0 || $stock < 0) {
        $message = "Please complete all required fields.";
    } else {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE products SET category_id=?, name=?, description=?, price=?, stock=?, image_url=? WHERE id=?");
            $stmt->bind_param("issdisi", $category_id, $name, $description, $price, $stock, $image_url, $id);
            $stmt->execute();
            audit("UPDATE_PRODUCT", "Updated product $name");
        } else {
            $stmt = $conn->prepare("INSERT INTO products (category_id, name, description, price, stock, image_url) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issdis", $category_id, $name, $description, $price, $stock, $image_url);
            $stmt->execute();
            audit("CREATE_PRODUCT", "Created product $name");
        }

        header("Location: products.php");
        exit();
    }
}

if (isset($_GET["delete"])) {
    $id = (int)$_GET["delete"];
    $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    audit("DELETE_PRODUCT", "Deleted product ID $id");
    header("Location: products.php");
    exit();
}

$edit_product = null;
if (isset($_GET["edit"])) {
    $id = (int)$_GET["edit"];
    $stmt = $conn->prepare("SELECT * FROM products WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_product = $stmt->get_result()->fetch_assoc();
}

$categories = $conn->query("SELECT * FROM categories ORDER BY name");
$products = $conn->query("
    SELECT products.*, categories.name AS category_name
    FROM products
    INNER JOIN categories ON products.category_id = categories.id
    ORDER BY categories.name, products.name
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products | <?php echo APP_NAME; ?></title>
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
            <a class="nav-link" href="reports.php">Reports</a>
            <a class="nav-link" href="../logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-5">
    <div class="hero text-center mb-4">
        <h1 class="mb-0">Manage Products</h1>
    </div>

    <?php if ($message !== ""): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-5">
            <div class="card p-4">
                <h4><?php echo $edit_product ? "Edit Product" : "Add Product"; ?></h4>

                <form method="post">
                    <input type="hidden" name="id" value="<?php echo $edit_product ? (int)$edit_product["id"] : 0; ?>">

                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select" required>
                            <option value="">Select category</option>
                            <?php
                            $categories->data_seek(0);
                            while ($cat = $categories->fetch_assoc()):
                            ?>
                                <option value="<?php echo (int)$cat["id"]; ?>" <?php echo $edit_product && (int)$edit_product["category_id"] === (int)$cat["id"] ? "selected" : ""; ?>>
                                    <?php echo htmlspecialchars($cat["name"]); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Product Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo $edit_product ? htmlspecialchars($edit_product["name"]) : ""; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" required><?php echo $edit_product ? htmlspecialchars($edit_product["description"]) : ""; ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Price</label>
                        <input type="number" name="price" step="0.01" class="form-control" value="<?php echo $edit_product ? htmlspecialchars($edit_product["price"]) : ""; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Stock</label>
                        <input type="number" name="stock" class="form-control" value="<?php echo $edit_product ? (int)$edit_product["stock"] : 0; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Image URL</label>
                        <input type="text" name="image_url" class="form-control" value="<?php echo $edit_product ? htmlspecialchars($edit_product["image_url"]) : ""; ?>">
                    </div>

                    <button type="submit" class="btn btn-primary w-100"><?php echo $edit_product ? "Update Product" : "Add Product"; ?></button>
                </form>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card p-4">
                <h4>Product List</h4>

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $products->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row["name"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["category_name"]); ?></td>
                                    <td>₱<?php echo number_format((float)$row["price"], 2); ?></td>
                                    <td><?php echo (int)$row["stock"]; ?></td>
                                    <td>
                                        <a href="products.php?edit=<?php echo (int)$row["id"]; ?>" class="btn btn-sm btn-warning">Edit</a>
                                        <a href="products.php?delete=<?php echo (int)$row["id"]; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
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

