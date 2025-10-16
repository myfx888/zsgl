<?php
/**
 * 简单测试管理员中间件
 */

// 模拟中间件处理
echo "测试管理员中间件...\n";

// 启动会话
session_start();

// 设置管理员会话
$_SESSION['user'] = [
    'id' => 1,
    'username' => 'admin',
    'role' => 'admin',
    'email' => 'admin@example.com'
];

echo "会话ID: " . session_id() . "\n";
echo "用户信息: " . json_encode($_SESSION['user']) . "\n";

// 测试日志写入
$logPath = __DIR__ . '/runtime/admin_debug.log';
$debug = [
    'session_id' => session_id(),
    'session_status' => session_status(),
    'has_user' => isset($_SESSION['user']),
    'user_data' => $_SESSION['user'],
    'request_url' => '/admin/dashboard'
];

$result = file_put_contents($logPath, date('Y-m-d H:i:s') . ' - ' . json_encode($debug) . "\n", FILE_APPEND);

if ($result !== false) {
    echo "成功: 日志写入正常\n";
} else {
    echo "错误: 日志写入失败\n";
}

// 检查中间件逻辑
if (!isset($_SESSION['user'])) {
    echo "错误: 用户未登录\n";
} else {
    $user = $_SESSION['user'];
    if ($user['role'] !== 'admin') {
        echo "错误: 用户不是管理员\n";
    } else {
        echo "成功: 管理员权限验证通过\n";
    }
}

echo "\n测试完成!\n";
echo "请在浏览器中访问: http://localhost:8080/admin/dashboard\n";
echo "如果需要登录，请先访问: http://localhost:8080/auth/login\n";