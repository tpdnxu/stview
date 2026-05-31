function renderMenuxxx(filter = '') {
    menu.innerHTML = '';
    const searchKey = filter.toLowerCase(); // 統一轉小寫以利搜尋
    
    // 修正後的過濾邏輯
    const filtered = shops.filter(item => {
        const nameStr = (typeof item === 'object' && item !== null) ? (item.name || "") : String(item);
        const addrStr = (typeof item === 'object' && item !== null) ? (item.address || "") : "";
        // 只要名稱或住址其中之一包含關鍵字，就回傳 true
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
                <span class="delete-icon" style="display:inline-flex; align-items:center; justify-content:center; width:16px; height:16px; color:#f00; opacity:0.6; cursor:pointer; transition:0.2s;padding:0 0 0 4px;" title="刪除">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        <line x1="10" y1="11" x2="10" y2="17"></line>
                        <line x1="14" y1="11" x2="14" y2="17"></line>
                    </svg>
                </span>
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

        // 綁定垃圾桶點擊事件 (同樣要停止冒泡)
        const trash = li.querySelector('.delete-icon');
        trash.onclick = (e) => {
            e.stopPropagation();
            deleteShopData(item.id, item.name);
        };        
        
        // 懸停效果
        // pen.onmouseover = () => pen.style.opacity = "1";
        // pen.onmouseout = () => pen.style.opacity = "0.6";

        // 幫兩個圖示都加上滑鼠懸停變亮的效果
        [pen, trash].forEach(icon => {
            icon.onmouseover = () => icon.style.opacity = "1";
            icon.onmouseout = () => icon.style.opacity = "0.6";
        });        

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

function deleteShopData(shopId, shopName) {
    // 跳出確認視窗，使用者按「確定」才繼續
    if (!confirm(`確定要刪除「${shopName}」嗎？此動作將無法復原。`)) {
        return;
    }

    // 發送 POST 請求給刪除 API
    fetch('delete_shop.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ id: shopId })
    })
    .then(response => response.json())
    .then(res => {
        if (res.status === 'success') {
            alert('資料已成功刪除！');
            location.reload(); // 重新整理頁面以同步最新資料
        } else {
            alert('刪除失敗：' + res.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('連線失敗，請檢查網路或 API 檔案。');
    });
}