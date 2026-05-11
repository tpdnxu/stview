<?php
// 設定資料庫檔案名稱
$db_file = 'autoshop.sqlite';
$txt_file = 'shops.txt';

try {
    $pdo = new PDO("sqlite:$db_file");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. 建立資料表 (如果不存在)
    // $pdo->exec("CREATE TABLE IF NOT EXISTS car_repair_shops (
    //     id INTEGER PRIMARY KEY AUTOINCREMENT,
    //     name TEXT,
    //     address TEXT,
    //     street_view_url TEXT
    // )");

    // 清空舊資料 (選用，如果你想重新匯入的話)
    // $pdo->exec("DELETE FROM car_repair_shops");

    // 2. 讀取檔案
    $lines = file($txt_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    $sql = "INSERT INTO autoshops (name, address, map) VALUES (:name, :address, :map)";
    $stmt = $pdo->prepare($sql);

    $pdo->beginTransaction();
    $count = 0;

    foreach ($lines as $line) {
        // 使用 $$$ 分割字串
        $parts = explode('$$$', $line);
        
        $name = trim($parts[0] ?? '');
        $address = trim($parts[1] ?? '');
        $map = trim($parts[2] ?? '');

        if ($name) {
            $stmt->execute([
                ':name'    => $name,
                ':address' => $address,
                ':map'     => $map
            ]);
            $count++;
        }
    }

    $pdo->commit();
    echo "🎉 匯入成功！共匯入 $count 筆修車廠資料。";

} catch (Exception $e) {
    if (isset($pdo)) $pdo->rollBack();
    echo "❌ 發生錯誤：" . $e->getMessage();
}