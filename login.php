<?php
session_start();
require_once __DIR__ . '/lib/Auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (Auth::login($_POST['username'] ?? '', $_POST['password'] ?? '')) {
        header('Location: index.php');
        exit;
    }
    $error = '帳號或密碼錯誤';
}

if (Auth::isLoggedIn()) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>知識庫登入</title>
    <link rel="stylesheet" href="assets/theme.css?v=2">
</head>
<body class="login-page">
    <div class="login-card">
        <div class="login-brand"><span class="brand-mark" aria-hidden="true">N</span><span>mynotebooklm</span></div><h2>歡迎回到知識庫</h2><p class="login-subtitle">登入你的私人研究空間</p>
        <?php if ($error) echo "<p class='error'>$error</p>"; ?>
        <form method="post">
            <label for="username">帳號</label>
            <input type="text" name="username" id="username" placeholder="請輸入帳號" required autofocus>

            <label for="password">密碼</label>
            <input type="password" name="password" id="password" placeholder="請輸入密碼" required>

            <button type="submit">登入</button>
        </form>
    </div>
</body>
</html>