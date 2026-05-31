<?php
try {
    $pdo = new PDO("sqlite:autoshop.sqlite");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->query("SELECT id,name,address,embed FROM autoshops ORDER BY name ASC");
    $shops = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("資料庫連線失敗: " . $e->getMessage());
}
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
                <button id="toggle-search-close" onclick="closeSearchBox()" title="隱藏搜尋欄" style="background:none; border:none; color:#d93025; font-size:14px; font-weight:bold; cursor:pointer; padding:0 0 0 10px; user-select:none; transition:0.2s; flex-shrink:0;line-height:1">✕</button>
                
                <button id="add-btn" onclick="openAddModal()" title="新增修車廠" style="background:none; border:none; color:#1a73e8; font-size:24px; cursor:pointer; padding:0 10px; line-height:1; flex-shrink:0;">+</button>
                
                <input type="text" id="shop-search" placeholder="選擇或輸入修車廠..." autocomplete="off">
                <div class="dropdown-arrow" id="arrow">▼</div>
                <button id="search-btn">顯示</button>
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

    <script>
        // 確保 PHP 輸出的資料是乾淨的陣列
        const shops = <?php echo json_encode(array_values($shops)); ?>;
        const wrapper = document.getElementById('search-wrapper');
        const box = document.getElementById('search-box');
        const btn = document.getElementById('search-btn');
        const menu = document.getElementById('custom-menu');
        const input = document.getElementById('shop-search');

        function renderMenuxxx(filter = '') {
            menu.innerHTML = '';
            const searchKey = filter.toLowerCase(); // 統一轉小寫以利搜尋
            
            // 修正後的過濾邏輯
            const filtered = shops.filter(item => {
                const nameStr = (typeof item === 'object' && item !== null) ? (item.name || "") : String(item);
                const addrStr = (typeof item === 'object' && item !== null) ? (item.address || "") : "";
                // 只要名稱「或」住址其中之一包含關鍵字，就回傳 true
                return nameStr.toLowerCase().includes(searchKey) || addrStr.toLowerCase().includes(searchKey);
            });
            
            if (filtered.length > 0) {
                // 修改後的 renderMenu 函數內部邏輯
                filtered.forEach(item => {
                    // 確保處理物件或字串格式 (防呆)
                    const name = (typeof item === 'object' && item !== null) ? item.name : item;
                    const address = (typeof item === 'object' && item !== null) ? item.address : item;
                    
                    const li = document.createElement('li');
                    // li.textContent = name;
                    li.innerHTML = `
                        <strong style="color: #333;">${name}</strong>
                        <small style="color: #999; font-size: 13px; float:right; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${address}</small>
                    `;
                    
                    li.onclick = (e) => {
                        e.stopPropagation(); // 防止事件冒泡
                        
                        // 1. 只將名稱填入輸入框
                        input.value = name;
                        
                        // 2. 關閉選單
                        closeMenu();
                        
                        // 3. (移除原本在這裡的 loadData 調用)
                        // 這樣使用者就必須點擊「搜尋」按鈕或按 Enter 才會看到街景
                    };
                    menu.appendChild(li);
                });
            } else {
                const li = document.createElement('li');
                li.textContent = '找不到匹配項目';
                li.className = 'no-result'; // 可以加個樣式
                li.style.color = '#ccc';
                menu.appendChild(li);
            }
        }

        function renderMenu(filter = '') {
            menu.innerHTML = '';
            const searchKey = filter.toLowerCase();

            const filtered = shops.filter(item => {
                const nameStr = String(item.name || "");
                const addrStr = String(item.address || "");
                return nameStr.toLowerCase().includes(searchKey) || addrStr.toLowerCase().includes(searchKey);
            });

            filtered.forEach(item => {
                const li = document.createElement('li');
                li.style.cssText = "display:flex; justify-content:space-between; align-items:center; padding:12px 20px; cursor:pointer; border-bottom:1px solid #f9f9f9;";

                // 點擊整行一樣是選取
                li.onclick = () => {
                    input.value = item.name;
                    closeMenu();
                };

                li.innerHTML = `
                    <div style="display:flex; align-items:center; flex-shrink:0;">
                        <span style="font-weight:bold; color:#333;">${item.name}</span>
                        <span class="edit-icon" style="margin-left:8px; color:#1a73e8; font-size:14px; opacity:0.6; transition:0.2s;" title="編輯">✎</span>
                    </div>
                    <span style="color:#999; font-size:12px; margin-left:auto; padding-left:15px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                        ${item.address || ''}
                    </span>
                `;

                // 鉛筆點擊事件 (停止冒泡，以免觸發 li.onclick)
                const pen = li.querySelector('.edit-icon');
                pen.onclick = (e) => {
                    e.stopPropagation();
                    openEditModal(item);
                };
                
                // 懸停效果
                pen.onmouseover = () => pen.style.opacity = "1";
                pen.onmouseout = () => pen.style.opacity = "0.6";

                menu.appendChild(li);
            });
        }        

        function toggleMenu() {
            const isOpen = menu.style.display === 'block';
            isOpen ? closeMenu() : openMenu();
        }

        function openMenu() {
            renderMenu(input.value);
            menu.style.display = 'block';
            box.classList.add('open');
        }

        function closeMenu() {
            menu.style.display = 'none';
            box.classList.remove('open');
        }

        // 點擊事件
        arrow.onclick = (e) => { e.stopPropagation(); toggleMenu(); };
        input.onclick = (e) => { e.stopPropagation(); openMenu(); };
        
        // 輸入時即時過濾
        input.oninput = () => {
            openMenu();
            renderMenu(input.value);
        };

        // 點擊外面關閉
        window.onclick = () => closeMenu();        

        function loadData(name) {
            fetch(`search.php?q=${encodeURIComponent(name)}`)
                .then(r => r.json())
                .then(data => {
                    if (data.embed) {
                        const ifr = document.getElementById('view-container');
                        ifr.src = data.embed;
                        ifr.style.display = 'block';
                        document.getElementById('placeholder').style.display = 'none';
                    }
                });
        }

        btn.onclick = () => loadData(input.value);
        input.onkeypress = (e) => { if(e.key === 'Enter') loadData(input.value); };

        // 控制彈窗的函數
        function openEditModal(item) {
            document.getElementById('edit-id').value = item.id;
            document.getElementById('edit-name').value = item.name;
            document.getElementById('edit-address').value = item.address;
            document.getElementById('edit-url').value = item.embed || "";
            document.querySelector('#edit-modal h3').textContent = "編輯修車廠資訊";
            document.getElementById('edit-modal').style.display = 'flex';            
        }

        // 開啟「新增」模式的彈窗
        function openAddModal() {
            document.getElementById('edit-id').value = ""; // 清空 ID 表示新增
            document.getElementById('edit-name').value = "";
            document.getElementById('edit-address').value = "";
            document.getElementById('edit-url').value = "";
            document.querySelector('#edit-modal h3').textContent = "新增修車廠資訊";
            document.getElementById('edit-modal').style.display = 'flex';
        }        

        function closeEditModal() {
            document.getElementById('edit-modal').style.display = 'none';
        }

        // 提交編輯到後端
        function submitEdit() {
            const data = {
                id: document.getElementById('edit-id').value,
                name: document.getElementById('edit-name').value,
                address: document.getElementById('edit-address').value,
                embed: document.getElementById('edit-url').value
            };

            fetch('update.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(r => r.json())
            .then(res => {
                if (res.status === 'success') {
                    alert('修改成功！');
                    location.reload(); // 簡單的做法是重整頁面同步資料
                } else {
                    alert('錯誤：' + res.message);
                }
            });
        }    
        
        // 修改 submitEdit 函數，使其支援新增與更新
        function submitData() {
            const id = document.getElementById('edit-id').value;
            const data = {
                name: document.getElementById('edit-name').value,
                address: document.getElementById('edit-address').value,
                embed: document.getElementById('edit-url').value
            };

            // 根據是否有 ID 決定呼叫哪個 API
            const apiUrl = id ? 'update.php' : 'addshop.php';
            if(id) data.id = id;

            fetch(apiUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(r => r.json())
            .then(res => {
                if (res.status === 'success') {
                    alert(id ? '修改成功！' : '新增成功！');
                    location.reload();
                } else {
                    alert('錯誤：' + res.message);
                }
            });
        }        

        // 執行「隱藏搜尋框」：搜尋框完全消失，右上角浮現放大鏡
        function closeSearchBox() {
            const searchBox = document.getElementById('search-box');
            const openBtn = document.getElementById('toggle-search-open');
            const menu = document.getElementById('custom-menu');

            // 1. 徹底隱藏整個搜尋框與下拉選單
            searchBox.style.display = 'none';
            if (menu) menu.style.display = 'none';

            // 2. 顯示右上角的單獨放大鏡按鈕
            openBtn.style.display = 'flex';
        }

        // 執行「打開搜尋框」：放大鏡消失，還原原本的搜尋框
        function openSearchBox() {
            const searchBox = document.getElementById('search-box');
            const openBtn = document.getElementById('toggle-search-open');

            // 1. 隱藏右上角的放大鏡按鈕
            openBtn.style.display = 'none';

            // 2. 還原搜尋框的顯示（根據原本 RWD 佈局，使用 flex）
            searchBox.style.display = 'flex';
        }
    </script>
</body>
</html>