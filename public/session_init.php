<?php
/**
 * Session初始化文件
 * 确保Session在框架启动前正确配置
 */

// 设置Session保存路径
$sessionPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'runtime' . DIRECTORY_SEPARATOR . 'session';

// 确保Session目录存在
if (!is_dir($sessionPath)) {
    mkdir($sessionPath, 0777, true);
}

// 设置Session配置
ini_set('session.save_path', $sessionPath);
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0);
ini_set('session.cookie_lifetime', 1440);
ini_set('session.gc_maxlifetime', 1440);

// 启动Session
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
?>