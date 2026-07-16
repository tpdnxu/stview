<?php
    require_once './config.php';
?>

<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>修車廠實景搜尋</title>
    <link rel="stylesheet" href="./style.css">
</head>
<body>
    <div id="search-wrapper">
        <div class="top-control-wrapper">
            <button id="toggle-search-open" onclick="openSearchBox()" title="開啟搜尋欄" style="display: none; position: fixed; top: 15px; right: 15px; z-index: 1000; background: none; border: none; width: 45px; height: 45px; border-radius: 50%; font-size: 30px; color: #1a73e8; cursor: pointer; justify-content: center; align-items: center;">🔍</button>

            <div id="search-box">
                <button id="toggle-search-close" onclick="closeSearchBox()" title="隱藏搜尋欄" style="background:none; border:none; color:#d93025; font-size:13px; font-weight:bold; cursor:pointer; padding:0 0 0 10px; user-select:none; transition:0.2s; flex-shrink:0;line-height:1">✕</button>
                
                <button id="add-btn" onclick="openAddModal()" title="新增修車廠" style="background:none; border:none; color:#1a73e8; font-size:24px; cursor:pointer; padding:0 10px; line-height:1; flex-shrink:0;">+</button>
                
                <input type="text" id="shop-search" placeholder="選擇或輸入修車廠..." autocomplete="off">
                <div class="dropdown-arrow" id="arrow">▼</div>
                <button id="search-btn"></button>
            </div>
        </div>

        <ul id="custom-menu"></ul>
    </div>

    <div id="placeholder">請選擇上方修車廠以顯示街景</div>
    <iframe id="view-container" allowfullscreen></iframe>    

    <div id="edit-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:3000; align-items:center; justify-content:center;">
        <div style="background:white; padding:25px; border-radius:15px; width:90%; max-width:400px; box-shadow:0 10px 25px rgba(0,0,0,0.3);">
            <h3 style="margin-top:0;">編輯修車廠資訊</h3>
            <input type="hidden" id="edit-id">
            <div style="margin-bottom:15px;">
                <label style="display:block; font-size:12px; color:#666;">名稱</label>
                <input type="text" id="edit-name" style="width:100%; padding:8px; box-sizing:border-box; border:1px solid #ddd; border-radius:5px;">
            </div>
            <div style="margin-bottom:15px;">
                <label style="display:block; font-size:12px; color:#666;">地址</label>
                <input type="text" id="edit-address" style="width:100%; padding:8px; box-sizing:border-box; border:1px solid #ddd; border-radius:5px;">
            </div>
            <div style="margin-bottom:15px;">
                <label style="display:block; font-size:12px; color:#666;">街景</label>
                <input type="text" id="edit-url" style="width:100%; padding:8px; box-sizing:border-box; border:1px solid #ddd; border-radius:5px;">
            </div>
            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button onclick="closeEditModal()" style="padding:8px 15px; border:none; background:#eee; border-radius:5px; cursor:pointer;">取消</button>
                <button onclick="submitData()" style="padding:8px 15px; border:none; background:#1a73e8; color:white; border-radius:5px; cursor:pointer;">儲存變更</button>
            </div>
        </div>
    </div>
    <div class="footer-copyright">
        © 2026 Designed by Samch. All rights reserved.
    </div>    
    <script>
        // 確保 PHP 輸出的資料是乾淨的陣列
        const shops = <?php echo json_encode(array_values($shops)); ?>;
        const wrapper = document.getElementById('search-wrapper');
        const box = document.getElementById('search-box');
        const btn = document.getElementById('search-btn');
        const menu = document.getElementById('custom-menu');
        const input = document.getElementById('shop-search');

        // 紀錄目前鍵盤選中的項目索引 (-1 代表沒有選中任何項目)
        let currentFocusIndex = -1;

        // 修改你原本的搜尋框輸入事件（以監聽鍵盤按鍵）
        const shopSearchInput = document.getElementById('shop-search');

        shopSearchInput.addEventListener('keydown', function(e) {
            const menu = document.getElementById('custom-menu');
            // 確保下拉選單目前是顯示的，才執行鍵盤選擇
            if (!menu || menu.style.display === 'none') return;

            const listItems = menu.getElementsByTagName('li');
            if (listItems.length === 0) return;

            if (e.key === 'ArrowDown') {
                // --- 按下【下鍵】 ---
                e.preventDefault(); // 防止游標跑到文字最後面
                currentFocusIndex++;
                if (currentFocusIndex >= listItems.length) currentFocusIndex = 0; // 繞回第一個
                setActiveItem(listItems);
                
            } else if (e.key === 'ArrowUp') {
                // --- 按下【上鍵】 ---
                e.preventDefault(); // 防止游標跑到文字最前面
                currentFocusIndex--;
                if (currentFocusIndex < 0) currentFocusIndex = listItems.length - 1; // 繞回最後一個
                setActiveItem(listItems);
                
            } else if (e.key === 'Enter') {
                // --- 按下【Enter 鍵】 ---
                if (currentFocusIndex > -1 && listItems[currentFocusIndex]) {
                    e.preventDefault(); // 防止觸發表單預設送出行為
                    // 模擬點擊該項目
                    listItems[currentFocusIndex].click();
                }
            }
        });

        /**
         * 核心輔助函數：更新所有項目的 class，並讓滾動條跟隨
         */
        function setActiveItem(items) {
            if (!items) return;
            
            // 1. 先清除所有項目舊的 selected 狀態
            for (let i = 0; i < items.length; i++) {
                items[i].classList.remove('selected');
            }
            
            // 2. 幫目前選中的項目加上高亮 class
            if (currentFocusIndex > -1 && items[currentFocusIndex]) {
                const activeItem = items[currentFocusIndex];
                activeItem.classList.add('selected');
                
                // 💡 自動調整選單滾動條位置，確保選中的項目永遠在可視範圍內
                const menu = document.getElementById('custom-menu');
                if (activeItem.offsetTop + activeItem.clientHeight > menu.scrollTop + menu.clientHeight) {
                    menu.scrollTop = activeItem.offsetTop + activeItem.clientHeight - menu.clientHeight;
                } else if (activeItem.offsetTop < menu.scrollTop) {
                    menu.scrollTop = activeItem.offsetTop;
                }
            }
        }        
    </script>
    <script src="./script.js"></script>
</body>
</html>