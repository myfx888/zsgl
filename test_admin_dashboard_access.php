<?php
/**
 * 测试管理员仪表板访问
 */

// 设置请求头
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/admin/dashboard';
$_SERVER['HTTP_HOST'] = 'localhost:8080';

// 模拟会话
session_start();

// 模拟管理员登录
$_SESSION['user'] = [
    'id' => 1,
    'username' => 'admin',
    'role' => 'admin',
    'email' => 'admin@example.com'
];

echo "测试管理员仪表板访问...\n";
echo "会话ID: " . session_id() . "\n";
echo "用户信息: " . json_encode($_SESSION['user']) . "\n";

// 检查中间件路径
$middlewarePath = __DIR__ . '/app/middleware/AdminMiddleware.php';
if (file_exists($middlewarePath)) {
    echo "中间件文件存在: " . $middlewarePath . "\n";
    
    // 检查日志文件是否存在
    $logPath = __DIR__ . '/runtime/admin_debug.log';
    if (file_exists($logPath)) {
        echo "日志文件存在: " . $logPath . "\n";
        echo "日志文件大小: " . filesize($logPath) . " 字节\n";
    } else {
        echo "警告: 日志文件不存在\n";
    }
} else {
    echo "错误: 中间件文件不存在\n";
}

// 测试HTTP请求
echo "\n测试HTTP请求到管理员仪表板...\n";
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => "Cookie: " . session_name() . "=" . session_id() . "\r\n"
    ]
]);

$url = 'http://localhost:8080/admin/dashboard';
$response = @file_get_contents($url, false, $context);

if ($response !== false) {
    echo "成功: 管理员仪表板响应正常\n";
    echo "响应长度: " . strlen($response) . " 字节\n";
    
    // 检查响应中是否包含预期的内容
    if (strpos($response, 'admin') !== false || strpos($response, '仪表板') !== false) {
        echo "成功: 响应包含管理员相关内容\n";
    } else {
        echo "警告: 响应可能不包含预期的管理员内容\n";
    }
} else {
    echo "错误: 无法访问管理员仪表板\n";
    $error = error_get_last();
    if ($error) {
        echo "错误详情: " . $error['message'] . "\n";
    }
}

echo "\n测试完成!\n";