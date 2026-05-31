<?php
header('Content-Type: application/json; charset=utf-8');

try {
    $db_path = __DIR__ . '/autoshop.sqlite';
    $pdo = new PDO("sqlite:" . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 取得過濾參數，例如 list_shops.php?area=東區
    $area = $_GET['area'] ?? '';

    if ($area !== '') {
        // 如果有指定地區，使用 LIKE 搜尋地址欄位
        $stmt = $pdo->prepare("SELECT id, name, address, embed FROM autoshops WHERE address LIKE :area ORDER BY id ASC");
        $stmt->execute(['area' => "%$area%"]);
    } else {
        // 如果沒指定，就列出全部
        $stmt = $pdo->query("SELECT id, name, address, embed FROM autoshops ORDER BY id ASC");
    }

    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "filter" => $area ?: "all",
        "count" => count($data),
        "data" => $data
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}