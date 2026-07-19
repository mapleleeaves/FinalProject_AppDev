<?php
declare(strict_types=1);

function db(): mysqli {
    static $conn = null;

    if ($conn instanceof mysqli) {
        return $conn;
    }

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        die("Database connection failed: " . $conn->connect_error);
    }

    return $conn;
}

function init_db(): void {
    $conn = db();

    $conn->query("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            address TEXT NOT NULL,
            contact_number VARCHAR(50) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'buyer',
            email_verified TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL UNIQUE
        )
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category_id INT NOT NULL,
            name VARCHAR(150) NOT NULL,
            description TEXT NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            stock INT NOT NULL,
            image_url VARCHAR(255) DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id)
        )
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_number VARCHAR(50) NOT NULL UNIQUE,
            user_id INT NOT NULL,
            subtotal DECIMAL(10,2) NOT NULL,
            status VARCHAR(50) NOT NULL,
            shipping_name VARCHAR(100) NOT NULL,
            shipping_address TEXT NOT NULL,
            contact_number VARCHAR(50) NOT NULL,
            payment_method VARCHAR(100) DEFAULT '',
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            product_name VARCHAR(150) NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            quantity INT NOT NULL,
            total DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id),
            FOREIGN KEY (product_id) REFERENCES products(id)
        )
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS audit_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            user_name VARCHAR(100) NOT NULL,
            action VARCHAR(100) NOT NULL,
            details TEXT NOT NULL,
            ip_address VARCHAR(50) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $result = $conn->query("SELECT COUNT(*) AS total FROM categories");
    $row = $result->fetch_assoc();

    if ((int)$row['total'] === 0) {
        $conn->query("INSERT INTO categories (name) VALUES ('Backpacks'), ('Handbags'), ('Travel Bags'), ('Luggage')");
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM users");
    $row = $result->fetch_assoc();

    if ((int)$row['total'] === 0) {
        $adminPass = password_hash('Admin123!', PASSWORD_DEFAULT);
        $buyerPass = password_hash('Buyer123!', PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (name, email, password, address, contact_number, role, email_verified) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $verified = 1;
        $role = 'admin';
        $stmt->bind_param("ssssssi", $name, $email, $pass, $address, $contact, $role, $verified);
        $name = 'System Admin';
        $email = 'admin@bagstore.test';
        $pass = $adminPass;
        $address = 'Admin Office';
        $contact = '09170000000';
        $stmt->execute();

        $name = 'Sample Buyer';
        $email = 'buyer@bagstore.test';
        $pass = $buyerPass;
        $address = 'Sample Address';
        $contact = '09171111111';
        $role = 'buyer';
        $stmt->execute();
        $stmt->close();
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM products");
    $row = $result->fetch_assoc();

    if ((int)$row['total'] === 0) {
        $rows = $conn->query("SELECT id, name FROM categories");
        $cats = [];
        while ($c = $rows->fetch_assoc()) {
            $cats[$c['name']] = (int)$c['id'];
        }

        $stmt = $conn->prepare("INSERT INTO products (category_id, name, description, price, stock, image_url) VALUES (?, ?, ?, ?, ?, ?)");

        $products = [
            [$cats['Backpacks'], 'Classic School Backpack', 'Simple and durable backpack for everyday use.', 899.00, 20, ''],
            [$cats['Backpacks'], 'Laptop Backpack', 'Fits a laptop and school essentials.', 1499.00, 15, ''],
            [$cats['Handbags'], 'Casual Handbag', 'Light handbag for daily outings.', 1199.00, 18, ''],
            [$cats['Handbags'], 'Fashion Tote Bag', 'Spacious tote for work or school.', 1399.00, 12, ''],
            [$cats['Travel Bags'], 'Weekend Travel Bag', 'Good for short trips and travel.', 1799.00, 10, ''],
            [$cats['Luggage'], 'Medium Luggage', 'Reliable luggage for family travel.', 2999.00, 8, ''],
        ];

        foreach ($products as $p) {
            $stmt->bind_param("issdis", $category_id, $name, $description, $price, $stock, $image_url);
            $category_id = $p[0];
            $name = $p[1];
            $description = $p[2];
            $price = $p[3];
            $stock = $p[4];
            $image_url = $p[5];
            $stmt->execute();
        }

        $stmt->close();
    }
}

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function current_user(): ?array {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    $conn = db();
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc() ?: null;
}

function is_logged_in(): bool {
    return current_user() !== null;
}

function is_admin(): bool {
    $user = current_user();
    return $user && $user['role'] === 'admin';
}

function require_login(): void {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

function require_admin(): void {
    if (!is_admin()) {
        header("Location: login.php");
        exit;
    }
}

function audit(string $action, string $details): void {
    $user = current_user();
    $conn = db();
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, user_name, action, details, ip_address) VALUES (?, ?, ?, ?, ?)");
    $userId = $user['id'] ?? null;
    $userName = $user['name'] ?? 'Guest';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $stmt->bind_param("issss", $userId, $userName, $action, $details, $ip);
    $stmt->execute();
}

function cart_count(): int {
    $cart = $_SESSION['cart'] ?? [];
    $count = 0;
    foreach ($cart as $qty) {
        $count += (int)$qty;
    }
    return $count;
}

function cart_items(): array {
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) {
        return [];
    }

    $conn = db();
    $items = [];

    foreach ($cart as $productId => $qty) {
        $stmt = $conn->prepare("
            SELECT p.*, c.name AS category_name
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE p.id = ?
        ");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $row['quantity'] = (int)$qty;
            $row['line_total'] = (float)$row['price'] * (int)$qty;
            $items[] = $row;
        }
    }

    return $items;
}

function cart_subtotal(): float {
    $sum = 0.0;
    foreach (cart_items() as $item) {
        $sum += (float)$item['line_total'];
    }
    return $sum;
}

