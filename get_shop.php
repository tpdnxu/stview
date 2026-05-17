<?php
header('Content-Type: application/json; charset=utf-8');

// 允許 GET 或 POST 請求
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method Not Allowed"]);
    exit;
}

try {
    $pdo = new PDO("sqlite:autoshop.sqlite");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 取得前端傳來的 ID (相容 GET 參數、標準 POST 或 JSON POST)
    $id = null;
    if ($method === 'GET') {
        $id = $_GET['id'] ?? null;
    } else {
        // 嘗試解析 JSON POST
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        $id = $data['id'] ?? $_POST['id'] ?? null;
    }

    // 驗證 ID 是否為空
    if (empty($id)) {
        echo json_encode(["status" => "error", "message" => "缺少必要的 ID 參數"]);
        exit;
    }

    // 查詢特定資料
    $sql = "SELECT id, name, address, embed FROM autoshops WHERE id = :id LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $shop = $stmt->fetch(PDO::FETCH_ASSOC);

    // 判斷是否有找到資料
    if ($shop) {
        echo json_encode([
            "status" => "success",
            "data" => $shop
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "找不到該 ID 的修車廠資料"
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}