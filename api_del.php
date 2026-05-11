<?php
// 設定回傳格式為 JSON
header('Content-Type: application/json; charset=utf-8');

// 僅允許 POST 請求
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method Not Allowed"]);
    exit;
}

try {
    // 1. 連接 SQLite 資料庫
    $db_path = __DIR__ . '/autoshop.sqlite';
    $pdo = new PDO("sqlite:" . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 2. 取得前端傳來的 JSON 資料內容
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    // 3. 檢查 ID 是否存在
    if (empty($data['id'])) {
        echo json_encode(["status" => "error", "message" => "缺少必要的 ID 欄位"]);
        exit;
    }

    // 4. 執行刪除動作
    $stmt = $pdo->prepare("DELETE FROM autoshops WHERE id = :id");
    $stmt->execute([':id' => $data['id']]);

    // 5. 判斷是否真的有刪除到資料 (ID 是否存在)
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            "status" => "success",
            "message" => "資料已成功刪除"
        ]);
    } else {
        echo json_encode([
            "status" => "info",
            "message" => "找不到該 ID，未進行任何變動"
        ]);
    }

} catch (Exception $e) {
    // 錯誤處理
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "資料庫操作失敗：" . $e->getMessage()
    ]);
}