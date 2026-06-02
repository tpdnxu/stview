<?php
require_once './funcs.php';
header('Content-Type: application/json; charset=utf-8');

// 僅允許 POST 請求
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method Not Allowed"]);
    exit;
}

try {
    $pdo = new PDO("sqlite:autoshop.sqlite");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 取得前端傳來的 JSON 資料
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    // 驗證必要欄位
    if (empty($data['id']) || empty($data['name'])) {
        echo json_encode(["status" => "error", "message" => "缺少 ID 或名稱"]);
        exit;
    }

    // 執行更新
    $sql = "UPDATE autoshops 
            SET name = :name, address = :address, embed = :embed
            WHERE id = :id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id'      => $data['id'],
        ':name'    => $data['name'],
        ':address' => $data['address'] ?? '',
        ':embed'     => $data['embed'] ?? ''
    ]);

    if ($stmt->rowCount() > 0) {
        writeLog($pdo, $data['id'], $data['name'], 'UPDATE');
        echo json_encode(["status" => "success", "message" => "資料更新成功"]);
    } else {
        echo json_encode(["status" => "info", "message" => "資料無變動或找不到該 ID"]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}