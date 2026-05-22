<?php
// ════════════════════════════════════════════════
//  FreshMart — PHP API Backend (api.php)
//  Place alongside index.html in:
//  C:/xampp/htdocs/freshmart/
// ════════════════════════════════════════════════

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

// ── DATABASE CONFIG ───────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');   // XAMPP default username
define('DB_PASS', '');       // XAMPP default password (empty)
define('DB_NAME', 'freshmart');

// ── CONNECT ──────────────────────────────────────────────────
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    out(['success' => false, 'msg' => 'DB Error: ' . $conn->connect_error]);
}
$conn->set_charset('utf8mb4');

// ── READ JSON BODY ────────────────────────────────────────────
$data   = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $data['action'] ?? '';

// ── HELPER ───────────────────────────────────────────────────
function out($arr) {
    echo json_encode($arr);
    exit;
}

// ════════════════════════════════════════════════════════════
//  ROUTER
// ════════════════════════════════════════════════════════════
switch ($action) {

    // ─────────────────────────────────────────────────────────
    //  AUTH
    // ─────────────────────────────────────────────────────────

    case 'register': {
        $name    = trim($data['name']     ?? '');
        $email   = trim($data['email']    ?? '');
        $phone   = trim($data['phone']    ?? '');
        $address = trim($data['address']  ?? '');
        $pass    = $data['password']       ?? '';

        if (!$name || !$email || !$pass)
            out(['success' => false, 'msg' => 'Name, email and password are required']);

        $stmt = $conn->prepare("SELECT id FROM customers WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0)
            out(['success' => false, 'msg' => 'Email already registered']);

        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $stmt = $conn->prepare(
            "INSERT INTO customers (name, email, phone, address, password) VALUES (?,?,?,?,?)"
        );
        $stmt->bind_param('sssss', $name, $email, $phone, $address, $hash);
        $stmt->execute();
        $id = $conn->insert_id;

        out(['success' => true, 'user' => [
            'id' => $id, 'name' => $name,
            'email' => $email, 'phone' => $phone, 'address' => $address
        ]]);
    }

    case 'login': {
        $email = trim($data['email']    ?? '');
        $pass  = $data['password']       ?? '';

        $stmt = $conn->prepare("SELECT * FROM customers WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($pass, $user['password'])) {
            unset($user['password']);
            out(['success' => true, 'user' => $user]);
        }
        out(['success' => false, 'msg' => 'Invalid email or password']);
    }

    case 'admin_login': {
        $username = $data['username'] ?? '';
        $pass     = $data['password'] ?? '';
        if ($username === 'admin' && $pass === 'admin123')
            out(['success' => true]);
        out(['success' => false, 'msg' => 'Invalid admin credentials']);
    }

    // ─────────────────────────────────────────────────────────
    //  CATEGORIES
    // ─────────────────────────────────────────────────────────

    case 'get_categories': {
        $result = $conn->query("SELECT * FROM categories ORDER BY name");
        $cats = [];
        while ($row = $result->fetch_assoc()) $cats[] = $row;
        out(['success' => true, 'categories' => $cats]);
    }

    case 'admin_add_category': {
        $name  = trim($data['name']  ?? '');
        $emoji = trim($data['emoji'] ?? '???');
        if (!$name) out(['success' => false, 'msg' => 'Category name is required']);

        $stmt = $conn->prepare("INSERT INTO categories (name, emoji) VALUES (?,?)");
        $stmt->bind_param('ss', $name, $emoji);
        $stmt->execute();
        out(['success' => true, 'id' => $conn->insert_id]);
    }

    // ─────────────────────────────────────────────────────────
    //  PRODUCTS
    // ─────────────────────────────────────────────────────────

    case 'get_products': {
        $result = $conn->query(
            "SELECT p.*, c.name AS category
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             ORDER BY p.name"
        );
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $row['price'] = floatval($row['price']);
            $row['stock'] = intval($row['stock']);
            $products[] = $row;
        }
        out(['success' => true, 'products' => $products]);
    }

    case 'admin_add_product': {
        $name        = trim($data['name']        ?? '');
        $category_id = intval($data['category_id'] ?? 0);
        $price       = floatval($data['price']   ?? 0);
        $stock       = intval($data['stock']      ?? 0);
        $emoji       = trim($data['emoji']        ?? '???');

        if (!$name || !$category_id || $price <= 0)
            out(['success' => false, 'msg' => 'Fill all required fields']);

        $stmt = $conn->prepare(
            "INSERT INTO products (name, category_id, price, stock, emoji) VALUES (?,?,?,?,?)"
        );
        $stmt->bind_param('sidis', $name, $category_id, $price, $stock, $emoji);
        $stmt->execute();
        out(['success' => true, 'id' => $conn->insert_id]);
    }

    case 'admin_edit_product': {
        $id          = intval($data['id']          ?? 0);
        $name        = trim($data['name']          ?? '');
        $category_id = intval($data['category_id'] ?? 0);
        $price       = floatval($data['price']     ?? 0);
        $stock       = intval($data['stock']       ?? 0);
        $emoji       = trim($data['emoji']         ?? '???');

        $stmt = $conn->prepare(
            "UPDATE products SET name=?, category_id=?, price=?, stock=?, emoji=? WHERE id=?"
        );
        $stmt->bind_param('sidisi', $name, $category_id, $price, $stock, $emoji, $id);
        $stmt->execute();
        out(['success' => true]);
    }

    case 'admin_delete_product': {
        $id = intval($data['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        out(['success' => true]);
    }

    // ─────────────────────────────────────────────────────────
    //  ORDERS
    // ─────────────────────────────────────────────────────────

    case 'place_order': {
        $customer_id = intval($data['customer_id'] ?? 0);
        $items       = $data['items']              ?? [];
        $subtotal    = floatval($data['subtotal']  ?? 0);
        $tax         = floatval($data['tax']       ?? 0);
        $total       = floatval($data['total']     ?? 0);

        if (!$customer_id || empty($items))
            out(['success' => false, 'msg' => 'Invalid order data']);

        $stmt = $conn->prepare(
            "INSERT INTO orders (customer_id, subtotal, tax, total) VALUES (?,?,?,?)"
        );
        $stmt->bind_param('iddd', $customer_id, $subtotal, $tax, $total);
        $stmt->execute();
        $order_id = $conn->insert_id;

        foreach ($items as $item) {
            $pid   = intval($item['product_id']   ?? 0);
            $qty   = intval($item['qty']          ?? 1);
            $price = floatval($item['unit_price'] ?? 0);

            $stmt = $conn->prepare(
                "INSERT INTO order_items (order_id, product_id, qty, unit_price) VALUES (?,?,?,?)"
            );
            $stmt->bind_param('iiid', $order_id, $pid, $qty, $price);
            $stmt->execute();

            $stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            $stmt->bind_param('ii', $qty, $pid);
            $stmt->execute();
        }

        out(['success' => true, 'order_id' => $order_id]);
    }

    case 'get_orders': {
        $customer_id = intval($data['customer_id'] ?? 0);

        if ($customer_id) {
            $stmt = $conn->prepare(
                "SELECT o.*, c.name AS customer_name
                 FROM orders o LEFT JOIN customers c ON o.customer_id = c.id
                 WHERE o.customer_id = ? ORDER BY o.id DESC"
            );
            $stmt->bind_param('i', $customer_id);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query(
                "SELECT o.*, c.name AS customer_name
                 FROM orders o LEFT JOIN customers c ON o.customer_id = c.id
                 ORDER BY o.id DESC"
            );
        }

        $orders = [];
        while ($order = $result->fetch_assoc()) {
            $stmt2 = $conn->prepare(
                "SELECT oi.*, p.name, p.emoji
                 FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id
                 WHERE oi.order_id = ?"
            );
            $stmt2->bind_param('i', $order['id']);
            $stmt2->execute();
            $order['items'] = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
            $order['date']  = $order['created_at'];
            $orders[] = $order;
        }
        out(['success' => true, 'orders' => $orders]);
    }

    // ─────────────────────────────────────────────────────────
    //  CUSTOMERS
    // ─────────────────────────────────────────────────────────

    case 'get_customers': {
        $result = $conn->query(
            "SELECT id, name, email, phone, address, created_at FROM customers ORDER BY id DESC"
        );
        $customers = [];
        while ($row = $result->fetch_assoc()) $customers[] = $row;
        out(['success' => true, 'customers' => $customers]);
    }

    // ─────────────────────────────────────────────────────────
    //  STATS — Admin Dashboard
    // ─────────────────────────────────────────────────────────

    case 'get_stats': {
        $stats = [
            'total_products'  => $conn->query("SELECT COUNT(*) AS n FROM products")->fetch_assoc()['n'],
            'total_customers' => $conn->query("SELECT COUNT(*) AS n FROM customers")->fetch_assoc()['n'],
            'total_orders'    => $conn->query("SELECT COUNT(*) AS n FROM orders")->fetch_assoc()['n'],
            'total_revenue'   => number_format(
                                   $conn->query("SELECT COALESCE(SUM(total),0) AS r FROM orders")
                                        ->fetch_assoc()['r'], 2),
            'low_stock'       => $conn->query("SELECT COUNT(*) AS n FROM products WHERE stock < 10")->fetch_assoc()['n'],
        ];
        out(['success' => true, 'stats' => $stats]);
    }

    // Cart is managed client-side
    case 'add_to_cart':
        out(['success' => true]);

    default:
        out(['success' => false, 'msg' => 'Unknown action: ' . $action]);
}