<?php
// config.php - データベース接続設定

// 本番（さくらサーバー）かローカル（XAMPP）かを自動判定
$isLocal = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'], true);

// 接続情報は config.local.php に記述する（このファイルにはパスワードを書かない）
$localConfig = __DIR__ . '/config.local.php';
if (!is_file($localConfig)) {
    http_response_code(500);
    exit('config.local.php がありません。config.sample.php をコピーして作成してください。');
}
$db = (require $localConfig)[$isLocal ? 'local' : 'production'];

define('DB_HOST', $db['host']);
define('DB_NAME', $db['name']);
define('DB_USER', $db['user']);
define('DB_PASS', $db['pass']);
define('IS_PRODUCTION', !$isLocal);

function getDb(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}