<?php
// 強制顯示錯誤，方便你除錯（正式上線後要關掉）
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

try {
    // 確保路徑正確，如果 db 在同一個資料夾，直接寫檔名
    $db_path = __DIR__ . '/autoshop.sqlite';
    $pdo = new PDO("sqlite:" . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $name = $_GET['q'] ?? '';

    $stmt = $pdo->prepare("SELECT embed FROM autoshops WHERE name = :name LIMIT 1");
    $stmt->execute(['name' => $name]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($data) {
        echo json_encode($data);
    } else {
        echo json_encode(["error" => "找不到該名稱"]);
    }

} catch (Exception $e) {
    // 如果發生錯誤，回傳 JSON 格式的錯誤訊息，而不是 HTML
    echo json_encode([
        "error" => "系統錯誤",
        "message" => $e->getMessage()
    ]);
}
exit;