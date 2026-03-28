<?php
// ================================================================
//  School Management System — Database Configuration
//  BUGpairoj / AI Pairoj
// ================================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'school_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:40px;color:#dc2626;background:#fef2f2;border-radius:12px;margin:20px;">
                <h2>❌ ไม่สามารถเชื่อมต่อฐานข้อมูล</h2>
                <p>' . htmlspecialchars($e->getMessage()) . '</p>
                <p style="color:#64748b;margin-top:8px;">กรุณาตรวจสอบการตั้งค่าใน config/database.php</p>
            </div>');
        }
    }
    return $pdo;
}
