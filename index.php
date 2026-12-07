<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/lib/Auth.php';
Auth::requireLogin();

require_once __DIR__ . '/lib/FileManager.php';
$fm = new FileManager();
$notes = $fm->listNotes();

// 處理建立表單提交
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['new_note'])) {
    $newName = $_POST['new_note'];
    $result = $fm->createNote($newName);
    if ($result) {
        header('Location: index.php');
        exit;
    } else {
        $message = '<div class="alert alert-danger">建立失敗，名稱不合法或已存在。</div>';
    }
}

function getNoteCardInfo($noteName) {
    $dataDir = __DIR__ . '/data/' . $noteName;
    $info = ['name' => $noteName, 'file_count' => 0, 'last_modified' => '無'];
    if (is_dir($dataDir)) {
        $noteDir = $dataDir . '/note';
        if (is_dir($noteDir)) {
            $files = glob($noteDir . '/*.txt');
            $info['file_count'] = count($files);
            $latest = 0;
            foreach ($files as $file) {
                $mtime = filemtime($file);
                if ($mtime > $latest) $latest = $mtime;
            }
            if ($latest > 0) {
                $info['last_modified'] = date('Y-m-d H:i', $latest);
            }
        }
    }
    return $info;
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>知識庫 · 筆記列表</title>
    <link rel="stylesheet" href="assets/theme.css?v=2">
</head>
<body class="library-page">
    <!-- 頂部導航 -->
    <header class="top-bar">
        <a href="index.php" class="brand"><span class="brand-mark" aria-hidden="true">N</span><span>mynotebooklm<small>我的知識庫</small></span></a>
        <div class="nav-links">
            <?php if (Auth::isAdmin()): ?>
                <a href="admin.php"><span>👥</span> 管理使用者</a>
                <a href="settings.php" class="settings-icon" title="API 設定" aria-label="API 設定">⚙️</a>
            <?php endif; ?>
            <a href="logout.php"><span>🚪</span> 登出</a>
        </div>
    </header>

    <main class="container">
        <div class="page-intro"><div class="eyebrow">YOUR LIBRARY</div><h1>我的研究筆記</h1><p>整理來源、探索知識，讓每一本筆記成為你的研究空間。</p></div>
        <?= $message ?>

        <!-- 建立新筆記 -->
        <section class="new-note-card">
            <h2>建立新筆記</h2>
            <form method="post" class="new-note-form">
                <input type="text" name="new_note" placeholder="輸入筆記名稱（支援中英文）" required>
                <button type="submit" class="btn-primary">建立筆記</button>
            </form>
        </section>

        <!-- 現有筆記 -->
        <section>
            <h2 class="section-title">所有筆記</h2>
            <?php if (empty($notes)): ?>
                <div class="empty-state">
                    <span class="empty-icon">📭</span>
                    尚無筆記，點擊上方建立第一本筆記吧！
                </div>
            <?php else: ?>
                <div class="notes-grid">
                    <?php foreach ($notes as $note):
                        $info = getNoteCardInfo($note);
                    ?>
                        <div class="note-card">
                            <a href="note.php?note=<?= urlencode($note) ?>" class="card-link">
                                <div class="card-icon" aria-hidden="true">▤</div>
                                <div class="card-name"><?= htmlspecialchars($note) ?></div>
                                <div class="card-meta">
                                    <span>📄 <?= $info['file_count'] ?> 個檔案</span>
                                    <span>🕒 <?= $info['last_modified'] ?></span>
                                </div>
                            </a>
                            <button class="delete-note-btn" title="刪除筆記" aria-label="刪除筆記" data-note="<?= htmlspecialchars($note) ?>">🗑️</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <script>
        // 刪除筆記功能
        document.querySelectorAll('.delete-note-btn').forEach(btn => {
            btn.addEventListener('click', async function(e) {
                e.stopPropagation();
                e.preventDefault();
                const noteName = this.dataset.note;
                if (!confirm(`確定要刪除筆記「${noteName}」嗎？\n此操作無法復原，所有文件將永久刪除。`)) return;
                const formData = new FormData();
                formData.append('note', noteName);
                try {
                    const resp = await fetch('api/delete_note.php', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await resp.json();
                    if (data.error) {
                        alert(data.error);
                    } else {
                        location.reload();
                    }
                } catch (err) {
                    alert('請求失敗：' + err.message);
                }
            });
        });
    </script>
</body>
</html>