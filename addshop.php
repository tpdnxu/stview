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

    if (empty($data['name'])) {
        exit(json_encode(["status" => "error", "message" => "名稱為必填項目"]));
    }

    $sql = "INSERT INTO autoshops (name, address, embed) VALUES (:name, :address, :embed)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':name'    => $data['name'],
        ':address' => $data['address'] ?? '',
        ':embed'     => $data['embed'] ?? ''
    ]);

    echo json_encode(["status" => "success", "message" => "新增成功"]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}