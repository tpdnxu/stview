<?php

/**
 * 寫入操作日誌
 * @param PDO $pdo 資料庫連接實例
 * @param int|null $shopId 修車廠 ID
 * @param string $shopName 修車廠名稱
 * @param string $actionType 操作類型 (ADD, UPDATE, DELETE)
 */
function writeLog($pdo, $shopId, $shopName, $actionType) {
    try {
        $sql = "INSERT INTO shop_logs (shop_id, shop_name, action, created_at) 
                VALUES (:shop_id, :shop_name, :action, datetime('now', 'localtime'))";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':shop_id'     => $shopId,
            ':shop_name'   => $shopName,
            ':action' => $actionType
        ]);
    } catch (Exception $e) {
        // 日誌寫入失敗時的處理，通常寫入伺服器錯誤日誌，不影響主業務運行
        error_log("Log writing failed: " . $e->getMessage());
    }
}