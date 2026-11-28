<?php
include 'condb.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_POST['action'] ?? '';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $conn->prepare("SELECT product_id, product_name, description, price, image, stock, created_at FROM products ORDER BY product_id DESC");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(["success" => true, "data" => $products]);
        exit;
    }

    if ($action === 'add') {
        $name = trim($_POST['product_name'] ?? '');
        $desc = $_POST['description'] ?? '';
        $price = $_POST['price'] ?? '';
        $stock = $_POST['stock'] ?? '';
        if ($name === '' || !is_numeric($price) || !is_numeric($stock)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "กรุณากรอกชื่อ ราคา และจำนวนสินค้าให้ถูกต้อง"]);
            exit;
        }

        $imageName = null;
        if (!empty($_FILES['image']['name'])) {
            $imageName = time() . '_' . basename($_FILES['image']['name']);
            if (!move_uploaded_file($_FILES['image']['tmp_name'], "uploads/$imageName")) {
                throw new RuntimeException('ไม่สามารถอัปโหลดรูปภาพได้');
            }
        }

        $stmt = $conn->prepare("INSERT INTO products (product_name, description, price, stock, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $desc, $price, $stock, $imageName]);
        echo json_encode(["success" => true, "message" => "เพิ่มสินค้าเรียบร้อย"]);
        exit;
    }

    if ($action === 'update') {
        $id = $_POST['product_id'] ?? '';
        $name = trim($_POST['product_name'] ?? '');
        $desc = $_POST['description'] ?? '';
        $price = $_POST['price'] ?? '';
        $stock = $_POST['stock'] ?? '';
        if (!ctype_digit((string) $id) || $name === '' || !is_numeric($price) || !is_numeric($stock)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "ข้อมูลสินค้าไม่ถูกต้อง"]);
            exit;
        }

        $sql = "UPDATE products SET product_name=?, description=?, price=?, stock=?";
        $params = [$name, $desc, $price, $stock];

        if (!empty($_FILES['image']['name'])) {
            $imageName = time() . '_' . basename($_FILES['image']['name']);
            if (!move_uploaded_file($_FILES['image']['tmp_name'], "uploads/$imageName")) {
                throw new RuntimeException('ไม่สามารถอัปโหลดรูปภาพได้');
            }
            $sql .= ", image=?";
            $params[] = $imageName;
        }

        $sql .= " WHERE product_id=?";
        $params[] = $id;

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        echo json_encode(["success" => true, "message" => "แก้ไขสินค้าสำเร็จ"]);
        exit;
    }

    if ($action === 'delete') {
        $id = $_POST['product_id'] ?? '';
        if (!ctype_digit((string) $id)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "รหัสสินค้าไม่ถูกต้อง"]);
            exit;
        }
        $stmt = $conn->prepare("DELETE FROM products WHERE product_id=?");
        $stmt->execute([$id]);
        echo json_encode(["success" => true, "message" => "ลบสินค้าเรียบร้อย"]);
        exit;
    }

    http_response_code(400);
    echo json_encode(["success" => false, "message" => "ไม่รู้จักคำสั่งที่ร้องขอ"]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการจัดการสินค้า"]);
}
?>
