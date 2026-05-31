<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit(json_encode(["status" => "error", "message" => "Method Not Allowed"]));
}

try {
    $pdo = new PDO("sqlite:autoshop.sqlite");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    if (empty($data['id'])) {
        exit(json_encode(["status" => "error", "message" => "缺少 ID 欄位"]));
    }

    $stmt = $pdo->prepare("DELETE FROM autoshops WHERE id = :id");
    $stmt->execute([':id' => $data['id']]);

    echo json_encode(["status" => "success", "message" => "刪除成功"]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
