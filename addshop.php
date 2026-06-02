<?php
require_once './funcs.php';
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

    // 當 $stmt->execute() 成功後，取得剛剛產生的 ID
    $newId = $pdo->lastInsertId();
    writeLog($pdo, $newId, $data['name'], 'ADD');

    echo json_encode(["status" => "success", "message" => "新增成功"]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}