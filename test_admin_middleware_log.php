<?php
/**
 * 测试管理员中间件日志功能
 */

// 模拟管理员中间件中的调试日志写入
$debug = [
    'session_id' => session_id(),
    'session_status' => session_status(),
    'has_user' => true,
    'user_data' => ['id' => 1, 'username' => 'admin', 'role' => 'admin'],
    'request_url' => '/admin/dashboard'
];

// 测试修复后的路径
$logPath = __DIR__ . '/runtime/admin_debug.log';
echo "测试日志路径: " . $logPath . "\n";
echo "当前目录: " . __DIR__ . "\n";

// 检查目录是否存在
$logDir = dirname($logPath);
if (!is_dir($logDir)) {
    echo "错误: 日志目录不存在: " . $logDir . "\n";
    exit(1);
}

// 尝试写入日志
$result = file_put_contents($logPath, date('Y-m-d H:i:s') . ' - ' . json_encode($debug) . "\n", FILE_APPEND);

if ($result !== false) {
    echo "成功: 日志写入成功，写入字节数: " . $result . "\n";
    
    // 读取并显示日志内容
    if (file_exists($logPath)) {
        echo "日志文件内容:\n";
        echo file_get_contents($logPath);
    }
} else {
    echo "错误: 日志写入失败\n";
    exit(1);
}

echo "\n测试完成!\n";