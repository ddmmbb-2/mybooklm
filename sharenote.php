<?php
$note = $_GET['note'] ?? '';

// 簡單安全過濾（與 FileManager::sanitizeName 保持一致）
$note = preg_replace('/[^a-zA-Z0-9_\-\x{4e00}-\x{9fff}]/u', '', $note);
if (empty($note)) {
    die('無效的筆記名稱');
}

// 從索引檔找出筆記的真實路徑
$indexFile = __DIR__ . '/data/shared_index.txt';
$noteDir = null;
if (file_exists($indexFile)) {
    $lines = file($indexFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        list($name, $path) = explode('=', $line, 2);
        if ($name === $note) {
            $noteDir = rtrim($path, '/') . '/';   // 保證末尾有 /
            break;
        }
    }
}

if (!$noteDir || !is_dir($noteDir)) {
    die('筆記不存在');
}

// 檢查分享檔
$shareFile = $noteDir . 'share.txt';
if (!file_exists($shareFile)) {
    die('此筆記尚未公開分享，或分享已關閉。');
}

// 取得檔案列表（僅 .txt，排除隱藏檔與 share.txt）
$allFiles = scandir($noteDir);
$files = [];
foreach ($allFiles as $f) {
    $fullPath = $noteDir . $f;
    if (is_file($fullPath) && pathinfo($f, PATHINFO_EXTENSION) === 'txt' && $f[0] !== '.' && $f !== 'share.txt') {
        $files[] = $f;
    }
}
sort($files);
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($note) ?> - 分享筆記</title>
    <script src="lib/marked.min.js"></script>
    <link rel="stylesheet" href="assets/theme.css?v=2">
</head>
<body class="workspace-page shared-page">
    <header class="workspace-header">
        <div class="workspace-brand"><span class="brand-mark" aria-hidden="true">N</span><span class="wordmark">mynotebooklm</span><span class="header-divider"></span><h1><?= htmlspecialchars($note) ?></h1></div>
        <span class="shared-tag">唯讀分享</span>
    </header>
    <div class="app-container">
        <div class="sidebar" id="sidebar">
            <button onclick="closeSidebar()" style="display:none; align-self:flex-end; background:none; border:none; font-size:1.5rem; cursor:pointer;" id="close-sidebar-btn" aria-label="關閉來源面板">✕</button>
            <div class="source-tools">
                <div class="panel-heading"><div class="eyebrow">SOURCES</div><h2>來源文件</h2><p>管理研究資料與筆記文件</p></div>

            <div class="section">
                <h2>現有文件</h2>
                <ul class="file-list" id="file-list">
                    <li>載入中...</li>
                </ul>
            </div>
        </div>
        <div class="inspector"><div class="panel-heading"><div class="eyebrow">READER</div><h2>文件預覽</h2><p>閱讀共享的原始資料</p></div><div class="preview-wrap">
                <div id="file-preview" style="display:none;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <strong id="preview-title"></strong>
                        <button onclick="document.getElementById('file-preview').style.display='none'" style="background:none; border:none; cursor:pointer; font-size:1.2rem;" aria-label="關閉文件預覽">✖</button>
                    </div>
                    <pre id="preview-content"></pre>
                </div><div class="preview-empty"><span aria-hidden="true">▤</span><strong>選擇來源文件</strong><p>點擊文件的預覽按鈕，即可閱讀內容。</p></div></div></div>
        </div>

        <div class="main-chat">
            <div class="chat-header">
    <div class="chat-title"><div class="eyebrow">AI WORKSPACE</div><h2>AI 問答</h2><p>根據分享筆記回答問題</p></div>
    <div class="chat-header-actions"><button class="mobile-tool-toggle" id="tool-toggle-btn" onclick="toggleSidebar()" aria-controls="sidebar" aria-expanded="false">☰ 來源</button><button id="clear-btn" class="btn" style="padding:0.3rem 0.8rem; font-size:0.8rem;">清除對話</button></div>
</div>
            <div class="chat-log" id="chat-log" role="log" aria-label="AI 對話紀錄"></div>
            <div class="chat-input-area">
                <textarea id="user-input" aria-label="輸入問題" rows="1" placeholder="輸入問題...（Shift+Enter 換行）"></textarea>
                <button id="send-btn" class="btn">發送 <span aria-hidden="true">↑</span></button>
            </div>
        </div>
    </div>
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

// ---------- 基本設定 ----------
const noteName = <?= json_encode($note) ?>;
const CHAT_STORAGE = 'nb_share_chat_' + noteName;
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
    if (history.length > MAX_ROUNDS * 2) {
        history = history.slice(-MAX_ROUNDS * 2);
    }
    localStorage.setItem(CHAT_STORAGE, JSON.stringify(history));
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
    return div;
}

// 初始化對話歷史
(function() {
    const history = loadHistory();
    history.forEach(msg => addMessage(msg.role, msg.content));
})();

// ---------- 對話功能 ----------
const userInput = document.getElementById('user-input');
const sendBtn = document.getElementById('send-btn');

async function sendMessage() {
    const message = userInput.value.trim();
    if (!message) return;

    addMessage('user', message);
    userInput.value = '';
    userInput.style.height = 'auto';
    sendBtn.disabled = true;
    userInput.disabled = true;

    let history = loadHistory();
    history.push({ role: 'user', content: message });
    const assistantDiv = addMessage('assistant', '⏳ 思考中...');
    let fullContent = '';

    try {
        const response = await fetch('api/chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                note: noteName,
                message: message,
                history: history,
                shared: true
            })
        });

        if (!response.ok) throw new Error('HTTP ' + response.status);

        const reader = response.body.getReader();
        const decoder = new TextDecoder();
        let buffer = '';

        while (true) {
            const { done, value } = await reader.read();
            if (done) break;

            buffer += decoder.decode(value, { stream: true });
            const lines = buffer.split('\n');
            buffer = lines.pop() || '';

            for (let line of lines) {
                line = line.trim();
                if (line === '' || !line.startsWith('data: ')) continue;
                const jsonStr = line.slice(6);
                if (jsonStr === '[DONE]') continue;

                try {
                    const data = JSON.parse(jsonStr);
                    if (data.token) {
                        fullContent += data.token;
                        assistantDiv.innerHTML = marked.parse(fullContent, { breaks: true, gfm: true });
                        chatLog.scrollTop = chatLog.scrollHeight;
                    } else if (data.error) {
                        fullContent += `\n\n❌ ${data.error}`;
                        assistantDiv.innerHTML = marked.parse(fullContent, { breaks: true, gfm: true });
                    }
                } catch (e) {
                    // 略過無法解析的行
                }
            }
        }

        if (fullContent === '') {
            assistantDiv.innerHTML = marked.parse('❌ 未收到回應', { breaks: true });
            fullContent = '❌ 未收到回應';
        }

    } catch (e) {
        assistantDiv.innerHTML = marked.parse('❌ 請求失敗: ' + e.message, { breaks: true });
        fullContent = '❌ 請求失敗: ' + e.message;
    } finally {
        history.push({ role: 'assistant', content: fullContent });
        saveHistory(history);
        sendBtn.disabled = false;
        userInput.disabled = false;
        userInput.focus();
    }
}

userInput.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
});
userInput.addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 120) + 'px';
});
sendBtn.addEventListener('click', sendMessage);

// ---------- 唯讀檔案列表 ----------
async function loadFiles() {
    const fileList = document.getElementById('file-list');
    try {
        const resp = await fetch('api/get_files.php?note=' + encodeURIComponent(noteName) + '&shared=1');
        if (!resp.ok) throw new Error('HTTP ' + resp.status);
        const data = await resp.json();
        if (data.error) {
            fileList.innerHTML = '<li style="color:red;">❌ ' + data.error + '</li>';
            return;
        }
        if (data.files) {
            renderFileList(data.files);
        } else {
            fileList.innerHTML = '<li>沒有檔案資料</li>';
        }
    } catch (e) {
        console.error('載入檔案列表失敗:', e);
        fileList.innerHTML = '<li style="color:red;">❌ 載入失敗: ' + e.message + '</li>';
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

        li.appendChild(actions);
        fileList.appendChild(li);
    });
}

async function previewFile(filename) {
    try {
        const resp = await fetch(`api/get_file_content.php?note=${encodeURIComponent(noteName)}&file=${encodeURIComponent(filename)}&shared=1`);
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



// 清除對話按鈕
document.getElementById('clear-btn').addEventListener('click', function() {
    if (confirm('確定清除所有對話歷史？（無法復原）')) {
        localStorage.removeItem(CHAT_STORAGE);
        chatLog.innerHTML = '';
    }
});
// 初次載入
loadFiles();



    </script>
</body>
</html>
</html>