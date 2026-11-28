<?php
include 'condb.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_POST['action'] ?? '';

function saveEmployeeImage(): ?string
{
    if (empty($_FILES['image']['name'])) {
        return null;
    }

    $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $fileName = uniqid('employee_', true) . ($extension ? '.' . $extension : '');
    if (!move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/uploads/' . $fileName)) {
        throw new RuntimeException('ไม่สามารถอัปโหลดรูปภาพพนักงานได้');
    }

    return $fileName;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $conn->query('SELECT emp_id, first_name, last_name, address, phone, image, username FROM employees ORDER BY emp_id');
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    if ($action === 'add') {
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        if ($firstName === '' || $lastName === '' || $username === '' || $password === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'กรุณากรอกชื่อ นามสกุล ชื่อผู้ใช้ และรหัสผ่าน']);
            exit;
        }

        $image = saveEmployeeImage();
        $stmt = $conn->prepare('INSERT INTO employees (first_name, last_name, address, phone, image, username, password) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $firstName,
            $lastName,
            trim($_POST['address'] ?? ''),
            trim($_POST['phone'] ?? ''),
            $image,
            $username,
            $password,
        ]);
        echo json_encode(['success' => true, 'message' => 'เพิ่มข้อมูลพนักงานเรียบร้อย']);
        exit;
    }

    if ($action === 'update') {
        $id = $_POST['emp_id'] ?? '';
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        if (!ctype_digit((string) $id) || $firstName === '' || $lastName === '' || $username === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ข้อมูลพนักงานไม่ถูกต้อง']);
            exit;
        }

        $sql = 'UPDATE employees SET first_name = ?, last_name = ?, address = ?, phone = ?, username = ?';
        $params = [
            $firstName,
            $lastName,
            trim($_POST['address'] ?? ''),
            trim($_POST['phone'] ?? ''),
            $username,
        ];
        $image = saveEmployeeImage();
        if ($image !== null) {
            $sql .= ', image = ?';
            $params[] = $image;
        }
        $password = trim($_POST['password'] ?? '');
        if ($password !== '') {
            $sql .= ', password = ?';
            $params[] = $password;
        }
        $sql .= ' WHERE emp_id = ?';
        $params[] = $id;

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['success' => true, 'message' => 'แก้ไขข้อมูลพนักงานเรียบร้อย']);
        exit;
    }

    if ($action === 'delete') {
        $id = $_POST['emp_id'] ?? '';
        if (!ctype_digit((string) $id)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'รหัสพนักงานไม่ถูกต้อง']);
            exit;
        }
        $stmt = $conn->prepare('DELETE FROM employees WHERE emp_id = ?');
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'ลบข้อมูลพนักงานเรียบร้อย']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ไม่รู้จักคำสั่งที่ร้องขอ']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการจัดการข้อมูลพนักงาน']);
}
?>