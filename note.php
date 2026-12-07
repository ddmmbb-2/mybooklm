<?php
session_start();
require_once __DIR__ . '/lib/Auth.php';
Auth::requireLogin();

require_once __DIR__ . '/lib/FileManager.php';
$fm = new FileManager();

// 從網址取得筆記名稱
$note = $_GET['note'] ?? '';
$note = $fm->sanitizeName($note);
if (!$note || !$fm->noteExists($note)) {
    header('Location: index.php');
    exit;
}

$files = $fm->getFiles($note);
$urls = $fm->getUrls($note);
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($note) ?> - 筆記</title>
    <script src="lib/marked.min.js"></script>
    <link rel="stylesheet" href="assets/theme.css?v=2">
</head>
<body class="workspace-page">
    <header class="workspace-header">
        <div class="workspace-brand"><span class="brand-mark" aria-hidden="true">N</span><span class="wordmark">mynotebooklm</span><span class="header-divider"></span><h1><?= htmlspecialchars($note) ?></h1></div>
        <a href="index.php" class="back-link">← 筆記列表</a>
    </header>
    <div class="app-container">
        <!-- 左側：工具與檔案管理 -->
        <div class="sidebar" id="sidebar">
            <!-- 手機關閉按鈕 -->
            <button onclick="closeSidebar()" style="display:none; align-self:flex-end; background:none; border:none; font-size:1.5rem; cursor:pointer;" id="close-sidebar-btn" aria-label="關閉來源面板">✕</button>
            <div class="source-tools">
                <div class="panel-heading"><div class="eyebrow">SOURCES</div><h2>來源文件</h2><p>管理研究資料與筆記文件</p></div>

            <!-- 檔案管理區塊 -->
            <div class="section">
                <h2>現有文件</h2>
                <ul class="file-list" id="file-list"><li>載入中...</li></ul>
            </div>
            <div class="section add-sources">
                <h2>新增來源</h2>
                <details open><summary>上傳 TXT 文件</summary>
                <form id="upload-form">
                    <input type="file" name="file" accept=".txt">
                    <button type="submit" class="btn">上傳</button>
                </form></details>
                <details><summary>貼上文字</summary>
                <form id="paste-form">
                    <textarea name="text" placeholder="在此貼上文字內容..." rows="4"></textarea>
                    <button type="submit" class="btn">新增筆記文件</button>
                </form></details>

                <!-- 預覽區塊 -->
            </div>

            <!-- 從網址建立筆記 -->
            <div class="section">
                <h2>從網址建立筆記</h2>
                <p style="font-size:0.85rem; color:#6b7280;">貼上網址，AI 會自動抓取內容並整理成筆記文件。</p>
                <div style="display:flex; gap:0.5rem; margin-top:0.5rem;">
                    <input type="url" id="fetch-url" placeholder="https://..." style="flex:1;">
                    <button id="fetch-btn" class="btn">擷取</button>
                </div>
                <div id="fetch-status" style="margin-top:0.5rem; color:#555;"></div>
            </div>


</div>
<div class="inspector">
    <div class="panel-heading"><div class="eyebrow">READER</div><h2>文件預覽</h2><p>閱讀原始來源與整理後的筆記</p></div>
    <div class="preview-wrap">
                <div id="file-preview" style="display:none;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <strong id="preview-title"></strong>
                        <button onclick="document.getElementById('file-preview').style.display='none'" style="background:none; border:none; cursor:pointer; font-size:1.2rem;" aria-label="關閉文件預覽">✖</button>
                    </div>
                    <pre id="preview-content"></pre>
                </div><div class="preview-empty"><span aria-hidden="true">▤</span><strong>選擇來源文件</strong><p>點擊左側文件的預覽按鈕，即可在這裡閱讀內容。</p></div></div>
<div class="section share-section">
    <h2>分享設定</h2>
    <p style="font-size:0.85rem; color:#6b7280;" id="share-status-text">載入中...</p>
    <div style="margin-top:0.5rem;">
        <button id="toggle-share-btn" class="btn">啟用分享</button>
    </div>
    <div id="share-link-box" style="margin-top:0.75rem; display:none;">
        <label style="font-size:0.85rem;">分享連結：</label>
        <div style="display:flex; gap:0.5rem;">
            <input type="text" id="share-url" readonly style="flex:1; cursor:pointer;"
                   value="<?= htmlspecialchars('https://you-ip/sharenote.php?note=' . urlencode($note)) ?>">
            <button id="copy-share-btn" class="btn" style="padding:0.4rem 0.8rem;">複製</button>
        </div>
        <small style="color:#6b7280;">任何人透過此連結即可唯讀瀏覽筆記並使用 AI 問答</small>
    </div>
</div>




        </div>
        </div>

        <!-- 中央：對話區塊 -->
        <div class="main-chat">
            <div class="chat-header">
                <div class="chat-title"><div class="eyebrow">AI WORKSPACE</div><h2>AI 問答</h2><p>根據筆記來源探索與整理知識</p></div>
                <div class="chat-header-actions"><button class="mobile-tool-toggle" id="tool-toggle-btn" onclick="toggleSidebar()" aria-controls="sidebar" aria-expanded="false">☰ 來源</button><button id="clear-btn" class="btn" style="padding:0.3rem 0.8rem; font-size:0.8rem;">清除對話</button></div>
            </div>
            <div class="chat-log" id="chat-log" role="log" aria-label="AI 對話紀錄"></div>
            <div class="chat-input-area">
                <textarea id="user-input" aria-label="輸入問題" rows="1" placeholder="輸入問題，基於筆記內容回答...（Shift+Enter 換行）"></textarea>
                <button id="send-btn" class="btn">發送 <span aria-hidden="true">↑</span></button>
            </div>
        </div>
    </div>

    <!-- 手機浮動工具按鈕 -->
    <button class="drawer-backdrop" type="button" aria-label="關閉來源面板" onclick="closeSidebar()"></button>

    <script>
        // ----- 響應式來源面板：僅 UI 操作 -----
        const sidebar = document.getElementById('sidebar');
        const closeBtn = document.getElementById('close-sidebar-btn');
        const toggleBtn = document.getElementById('tool-toggle-btn');
        const drawerMedia = window.matchMedia('(max-width: 900px)');
        function openSidebar() {
            if (!drawerMedia.matches) return;
            sidebar.classList.add('open');
            sidebar.inert = false;
            document.body.classList.add('drawer-open');
            toggleBtn.setAttribute('aria-expanded', 'true');
            closeBtn.focus();
        }
        function closeSidebar() {
            sidebar.classList.remove('open');
            document.body.classList.remove('drawer-open');
            sidebar.inert = drawerMedia.matches;
            toggleBtn.setAttribute('aria-expanded', 'false');
            if (drawerMedia.matches) toggleBtn.focus();
        }
        function toggleSidebar() { sidebar.classList.contains('open') ? closeSidebar() : openSidebar(); }
        sidebar.inert = drawerMedia.matches;
        drawerMedia.addEventListener('change', () => {
            sidebar.classList.remove('open');
            document.body.classList.remove('drawer-open');
            sidebar.inert = drawerMedia.matches;
            toggleBtn.setAttribute('aria-expanded', 'false');
        });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && sidebar.classList.contains('open')) closeSidebar();
        });

        // ---------- Markdown 轉換 ----------
        const noteName = <?= json_encode($note) ?>;
        const CHAT_STORAGE = 'nb_chat_' + noteName;
        const MAX_ROUNDS = 10;

        // --- localStorage 工具 ---
        function loadHistory() {
            const raw = localStorage.getItem(CHAT_STORAGE);
            if (raw) {
                try { return JSON.parse(raw); } catch (e) { return []; }
            }
            return [];
        }
        function saveHistory(history) {
            const maxMsgs = MAX_ROUNDS * 2;
            if (history.length > maxMsgs) {
                history = history.slice(-maxMsgs);
            }
            localStorage.setItem(CHAT_STORAGE, JSON.stringify(history));
        }
        function clearHistory() {
            localStorage.removeItem(CHAT_STORAGE);
        }

        // --- UI 顯示訊息 ---
        const chatLog = document.getElementById('chat-log');
        function addMessage(role, text) {
            const div = document.createElement('div');
            div.className = 'chat-msg ' + (role === 'user' ? 'user' : 'assistant');
            if (role === 'user') {
                div.textContent = text;
            } else {
                div.innerHTML = marked.parse(text, { breaks: true, gfm: true });
            }
            chatLog.appendChild(div);
            chatLog.scrollTop = chatLog.scrollHeight;
            return div; // 回傳元素，方便串流更新
        }

        // 初始化歷史
        (function() {
            const history = loadHistory();
            history.forEach(msg => addMessage(msg.role, msg.content));
        })();

        // --- 傳送訊息（串流版） ---
        const userInput = document.getElementById('user-input');
        const sendBtn = document.getElementById('send-btn');

        async function sendMessage() {
            const message = userInput.value.trim();
            if (!message) return;

            // 顯示使用者訊息
            addMessage('user', message);
            userInput.value = '';
            userInput.style.height = 'auto';

            // 停用按鈕，避免重複發送
            sendBtn.disabled = true;
            userInput.disabled = true;

            let history = loadHistory();
            history.push({ role: 'user', content: message });

            // 建立一個空的 assistant 訊息容器，稍後逐步填入
            const assistantDiv = addMessage('assistant', '⏳ 思考中...');
            let fullContent = '';

            try {
                const response = await fetch('api/chat.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        note: noteName,
                        message: message,
                        history: history
                    })
                });

                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                // 讀取串流
                const reader = response.body.getReader();
                const decoder = new TextDecoder();
                let buffer = '';

                while (true) {
                    const { done, value } = await reader.read();
                    if (done) break;

                    buffer += decoder.decode(value, { stream: true });
                    const lines = buffer.split('\n');
                    // 保留最後一個可能不完整的行
                    buffer = lines.pop() || '';

                    for (let line of lines) {
                        line = line.trim();
                        if (line === '' || !line.startsWith('data: ')) continue;

                        const jsonStr = line.slice(6);
                        if (jsonStr === '[DONE]') {
                            continue; // 有些 API 會送結束標記，我們稍後統一處理
                        }

                        try {
                            const data = JSON.parse(jsonStr);
                            if (data.token) {
                                fullContent += data.token;
                                assistantDiv.innerHTML = marked.parse(fullContent, { breaks: true, gfm: true });
                                chatLog.scrollTop = chatLog.scrollHeight;
                            } else if (data.error) {
                                fullContent += `\n\n❌ ${data.error}`;
                                assistantDiv.innerHTML = marked.parse(fullContent, { breaks: true, gfm: true });
                            } else if (data.done) {
                                // 串流正常結束
                                break;
                            }
                        } catch (e) {
                            // 略過解析錯誤的行
                            console.warn('SSE parse error:', e, 'line:', line);
                        }
                    }
                }

                // 串流結束後，若內容為空（或只有錯誤），處理顯示
                if (fullContent === '') {
                    assistantDiv.innerHTML = marked.parse('❌ 未收到回應', { breaks: true });
                    fullContent = '❌ 未收到回應';
                }

            } catch (e) {
                assistantDiv.innerHTML = marked.parse('❌ 請求失敗: ' + e.message, { breaks: true });
                fullContent = '❌ 請求失敗: ' + e.message;
            } finally {
                // 儲存歷史（包含 assistant 最終內容）
                history.push({ role: 'assistant', content: fullContent });
                saveHistory(history);

                // 恢復按鈕狀態
                sendBtn.disabled = false;
                userInput.disabled = false;
                userInput.focus();
            }
        }

        // 監聽鍵盤事件：Enter 傳送，Shift+Enter 換行
        userInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        // 自動調整 textarea 高度
        userInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });

        sendBtn.addEventListener('click', sendMessage);

        document.getElementById('clear-btn').addEventListener('click', function() {
            if (confirm('確定清除所有對話歷史？')) {
                clearHistory();
                chatLog.innerHTML = '';
            }
        });

        // ---------- 檔案列表渲染 ----------
        async function loadFiles() {
            try {
                const resp = await fetch('api/get_files.php?note=' + encodeURIComponent(noteName));
                const data = await resp.json();
                if (data.files) {
                    renderFileList(data.files);
                }
            } catch (e) {
                console.error('載入檔案列表失敗', e);
            }
        }

        function renderFileList(files) {
            const fileList = document.getElementById('file-list');
            fileList.innerHTML = '';
            if (files.length === 0) {
                fileList.innerHTML = '<li>尚無文件</li>';
                return;
            }
            files.forEach(file => {
                const li = document.createElement('li');
                const span = document.createElement('span');
                span.textContent = '📄 ' + file;
                li.appendChild(span);

                const actions = document.createElement('div');
                actions.className = 'file-actions';

                const previewBtn = document.createElement('button');
                previewBtn.textContent = '👁️';
                previewBtn.title = '預覽';
                previewBtn.setAttribute('aria-label', '預覽 ' + file);
                previewBtn.addEventListener('click', () => previewFile(file));
                actions.appendChild(previewBtn);

                const rewriteBtn = document.createElement('button');
                rewriteBtn.textContent = '🤖';
                rewriteBtn.title = 'AI 重寫';
                rewriteBtn.setAttribute('aria-label', 'AI 重寫 ' + file);
                rewriteBtn.addEventListener('click', () => {
                    if (!confirm(`確定請 AI 重新整理「${file}」？\n原始檔案不受影響，會另存新檔。`)) return;
                    rewriteFile(file);
                });
                actions.appendChild(rewriteBtn);

                const deleteBtn = document.createElement('button');
                deleteBtn.className = 'delete-btn';
                deleteBtn.textContent = '🗑️';
                deleteBtn.title = '刪除';
                deleteBtn.setAttribute('aria-label', '刪除 ' + file);
                deleteBtn.addEventListener('click', () => {
                    if (!confirm(`確定刪除「${file}」？`)) return;
                    deleteFile(file);
                });
                actions.appendChild(deleteBtn);

                li.appendChild(actions);
                fileList.appendChild(li);
            });
        }

        // ---------- 預覽 ----------
        async function previewFile(filename) {
            try {
                const resp = await fetch(`api/get_file_content.php?note=${encodeURIComponent(noteName)}&file=${encodeURIComponent(filename)}`);
                const data = await resp.json();
                if (data.error) {
                    alert(data.error);
                    return;
                }
                document.getElementById('preview-title').textContent = filename;
                document.getElementById('preview-content').textContent = data.content;
                document.getElementById('file-preview').style.display = 'block';
                if (window.matchMedia('(max-width: 1200px)').matches) document.getElementById('file-preview').scrollIntoView({block: 'nearest'});
            } catch (e) {
                alert('預覽失敗：' + e.message);
            }
        }


// ---------- 分享功能 ----------
const toggleShareBtn = document.getElementById('toggle-share-btn');
const shareLinkBox = document.getElementById('share-link-box');
const shareStatusText = document.getElementById('share-status-text');
const copyShareBtn = document.getElementById('copy-share-btn');

// 初始化檢查目前分享狀態
async function checkShareStatus() {
    try {
        // 這裡直接讀取一個小 API 來確認 share.txt 是否存在
        const resp = await fetch('api/check_share.php?note=' + encodeURIComponent(noteName));
        const data = await resp.json();
        updateShareUI(data.shared);
    } catch (e) {
        shareStatusText.textContent = '無法讀取分享狀態';
    }
}

function updateShareUI(shared) {
    if (shared) {
        shareStatusText.textContent = '✅ 已公開分享';
        toggleShareBtn.textContent = '停用分享';
        shareLinkBox.style.display = 'block';
    } else {
        shareStatusText.textContent = '🔒 尚未分享';
        toggleShareBtn.textContent = '啟用分享';
        shareLinkBox.style.display = 'none';
    }
}

toggleShareBtn.addEventListener('click', async () => {
    const isCurrentlyShared = toggleShareBtn.textContent === '停用分享';
    const action = isCurrentlyShared ? 'disable' : 'enable';
    if (isCurrentlyShared && !confirm('停用後分享連結將失效，確定？')) return;

    try {
        const formData = new FormData();
        formData.append('note', noteName);
        formData.append('action', action);
        const resp = await fetch('api/toggle_share.php', {
            method: 'POST',
            body: formData
        });
        const data = await resp.json();
        if (data.success !== undefined) {
            updateShareUI(data.shared);
        } else {
            alert('操作失敗');
        }
    } catch (e) {
        alert('請求失敗：' + e.message);
    }
});

// 複製連結
copyShareBtn.addEventListener('click', () => {
    const shareUrl = document.getElementById('share-url');
    shareUrl.select();
    navigator.clipboard.writeText(shareUrl.value).then(() => {
        alert('連結已複製到剪貼簿');
    }).catch(() => {
        alert('手動複製：' + shareUrl.value);
    });
});

// 頁面載入時檢查
checkShareStatus();



        // ---------- AI 重寫 ----------
        async function rewriteFile(filename) {
            const formData = new FormData();
            formData.append('note', noteName);
            formData.append('filename', filename);
            try {
                const resp = await fetch('api/rewrite_file.php', { method: 'POST', body: formData });
                const data = await resp.json();
                if (data.error) {
                    alert(data.error);
                } else {
                    alert('整理完成！新檔案：' + data.new_filename);
                    loadFiles();
                }
            } catch (e) {
                alert('請求失敗：' + e.message);
            }
        }

        // ---------- 刪除 ----------
        async function deleteFile(filename) {
            const formData = new FormData();
            formData.append('note', noteName);
            formData.append('filename', filename);
            const resp = await fetch('api/delete_file.php', { method: 'POST', body: formData });
            const data = await resp.json();
            if (data.error) {
                alert(data.error);
            } else {
                loadFiles();
            }
        }

        // ---------- 檔案上傳與貼上 ----------
        document.getElementById('upload-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('note', noteName);
            formData.append('action', 'upload');
            const fileInput = this.querySelector('input[type="file"]');
            if (!fileInput.files.length) return alert('請選擇檔案');
            formData.append('file', fileInput.files[0]);
            const resp = await fetch('api/upload_text.php', { method: 'POST', body: formData });
            const data = await resp.json();
            if (data.error) {
                alert(data.error);
            } else {
                loadFiles();
            }
        });

        document.getElementById('paste-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('note', noteName);
            formData.append('action', 'paste');
            formData.append('text', this.querySelector('textarea').value);
            const resp = await fetch('api/upload_text.php', { method: 'POST', body: formData });
            const data = await resp.json();
            if (data.error) {
                alert(data.error);
            } else {
                this.querySelector('textarea').value = '';
                loadFiles();
            }
        });

        // ---------- 從網址抓取摘要 ----------
        const fetchBtn = document.getElementById('fetch-btn');
        const fetchUrlInput = document.getElementById('fetch-url');
        const fetchStatus = document.getElementById('fetch-status');

        fetchBtn.addEventListener('click', async function() {
            const url = fetchUrlInput.value.trim();
            if (!url) return;
            if (!url.startsWith('http://') && !url.startsWith('https://')) {
                alert('請輸入完整網址（包含 http:// 或 https://）');
                return;
            }
            fetchBtn.disabled = true;
            fetchStatus.textContent = '正在抓取網頁並請 AI 整理⋯';
            try {
                const formData = new FormData();
                formData.append('note', noteName);
                formData.append('url', url);
                const resp = await fetch('api/fetch_and_summarize.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await resp.json();
                if (data.error) {
                    fetchStatus.textContent = '❌ ' + data.error;
                } else {
                    fetchStatus.textContent = '✅ 已存為 ' + data.filename;
                    fetchUrlInput.value = '';
                    loadFiles();
                }
            } catch (e) {
                fetchStatus.textContent = '❌ 請求失敗：' + e.message;
            } finally {
                fetchBtn.disabled = false;
            }
        });

        // 初次載入檔案列表
        loadFiles();
    </script>
</body>
</html>
