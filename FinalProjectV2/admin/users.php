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
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = trim($_POST["password"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $contact_number = trim($_POST["contact_number"] ?? "");
    $role = $_POST["role"] ?? "buyer";
    $email_verified = isset($_POST["email_verified"]) ? 1 : 0;

    if ($name === "" || $email === "" || $address === "" || $contact_number === "") {
        $message = "Please complete all required fields.";
    } else {
        if ($id > 0) {
            if ($password !== "") {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET name=?, email=?, password=?, address=?, contact_number=?, role=?, email_verified=? WHERE id=?");
                $stmt->bind_param("ssssssii", $name, $email, $hash, $address, $contact_number, $role, $email_verified, $id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET name=?, email=?, address=?, contact_number=?, role=?, email_verified=? WHERE id=?");
                $stmt->bind_param("sssssii", $name, $email, $address, $contact_number, $role, $email_verified, $id);
            }
            $stmt->execute();
            audit("UPDATE_USER", "Updated user $email");
            header("Location: users.php");
            exit();
        } else {
            $hash = password_hash($password !== "" ? $password : "ChangeMe123!", PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, address, contact_number, role, email_verified) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssi", $name, $email, $hash, $address, $contact_number, $role, $email_verified);
            $stmt->execute();
            audit("CREATE_USER", "Created user $email");
            header("Location: users.php");
            exit();
        }
    }
}

if (isset($_GET["delete"])) {
    $id = (int)$_GET["delete"];

    if ($id !== (int)$_SESSION["user_id"]) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        audit("DELETE_USER", "Deleted user ID $id");
    }

    header("Location: users.php");
    exit();
}

$edit_user = null;
if (isset($_GET["edit"])) {
    $id = (int)$_GET["edit"];
    $stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_user = $stmt->get_result()->fetch_assoc();
}

$users = $conn->query("SELECT * FROM users ORDER BY role DESC, name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | <?php echo APP_NAME; ?></title>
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
            <a class="nav-link" href="products.php">Products</a>
            <a class="nav-link" href="reports.php">Reports</a>
            <a class="nav-link" href="../logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-5">
    <div class="hero text-center mb-4">
        <h1 class="mb-0">Manage Users</h1>
    </div>

    <?php if ($message !== ""): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-5">
            <div class="card p-4">
                <h4><?php echo $edit_user ? "Edit User" : "Add User"; ?></h4>

                <form method="post">
                    <input type="hidden" name="id" value="<?php echo $edit_user ? (int)$edit_user["id"] : 0; ?>">

                    <div class="mb-3">
                        <label class="form-label">Complete Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo $edit_user ? htmlspecialchars($edit_user["name"]) : ""; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">E-mail Address</label>
                        <input type="email" name="email" class="form-control" value="<?php echo $edit_user ? htmlspecialchars($edit_user["email"]) : ""; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password <?php echo $edit_user ? "(leave blank to keep current)" : ""; ?></label>
                        <input type="password" name="password" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Complete Address</label>
                        <textarea name="address" class="form-control" rows="2" required><?php echo $edit_user ? htmlspecialchars($edit_user["address"]) : ""; ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="contact_number" class="form-control" value="<?php echo $edit_user ? htmlspecialchars($edit_user["contact_number"]) : ""; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select">
                            <option value="buyer" <?php echo $edit_user && $edit_user["role"] === "buyer" ? "selected" : ""; ?>>Buyer</option>
                            <option value="admin" <?php echo $edit_user && $edit_user["role"] === "admin" ? "selected" : ""; ?>>Admin</option>
                        </select>
                    </div>

                    <div class="form-check mb-3">
                        <input type="checkbox" name="email_verified" class="form-check-input" id="verified" <?php echo !$edit_user || (int)$edit_user["email_verified"] === 1 ? "checked" : ""; ?>>
                        <label for="verified" class="form-check-label">Email verified</label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100"><?php echo $edit_user ? "Update User" : "Add User"; ?></button>
                </form>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card p-4">
                <h4>User List</h4>

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Verified</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $users->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row["name"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["email"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["role"]); ?></td>
                                    <td><?php echo (int)$row["email_verified"] === 1 ? "Yes" : "No"; ?></td>
                                    <td>
                                        <a href="users.php?edit=<?php echo (int)$row["id"]; ?>" class="btn btn-sm btn-warning">Edit</a>
                                        <?php if ((int)$row["id"] !== (int)$_SESSION["user_id"]): ?>
                                            <a href="users.php?delete=<?php echo (int)$row["id"]; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this user?')">Delete</a>
                                        <?php endif; ?>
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

