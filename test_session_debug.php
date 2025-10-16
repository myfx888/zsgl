<?php
// 测试Session调试
echo "===== 测试Session调试 =====\n\n";

// 1. 清理之前的日志
$logFiles = [
    'runtime/admin_middleware.log',
    'runtime/auth_login.log'
];

foreach ($logFiles as $logFile) {
    if (file_exists($logFile)) {
        unlink($logFile);
        echo "   - 已清理日志文件: {$logFile}\n";
    }
}

echo "\n";

// 2. 测试登录并检查日志
echo "2. 测试登录并检查日志:\n";
echo "   - 请在浏览器中访问 http://localhost:8080/auth/login\n";
echo "   - 使用用户名 'admin' 和密码 'admin123' 登录\n";
echo "   - 观察是否被重定向到管理员仪表板或登录页面\n";
echo "   - 然后按回车继续检查日志...\n";
fgets(STDIN);

echo "\n";

// 3. 检查登录日志
echo "3. 检查登录日志:\n";
$loginLog = 'runtime/auth_login.log';
if (file_exists($loginLog)) {
    $loginContent = file_get_contents($loginLog);
    if (!empty($loginContent)) {
        echo "   - 登录日志内容:\n";
        $lines = explode("\n", trim($loginContent));
        foreach ($lines as $line) {
            if (!empty($line)) {
                $data = json_decode($line, true);
                if ($data) {
                    echo "     - 时间: {$data['timestamp']}\n";
                    echo "     - 用户名: {$data['username']}\n";
                    echo "     - Session ID: {$data['session_id']}\n";
                    echo "     - 用户数据: " . json_encode($data['user_data'], JSON_UNESCAPED_UNICODE) . "\n";
                    echo "     - Session设置后: " . json_encode($data['session_after_set'], JSON_UNESCAPED_UNICODE) . "\n";
                    echo "\n";
                }
            }
        }
    } else {
        echo "   - 登录日志为空\n";
    }
} else {
    echo "   - 登录日志文件不存在\n";
}

echo "\n";

// 4. 检查中间件日志
echo "4. 检查中间件日志:\n";
$middlewareLog = 'runtime/admin_middleware.log';
if (file_exists($middlewareLog)) {
    $middlewareContent = file_get_contents($middlewareLog);
    if (!empty($middlewareContent)) {
        echo "   - 中间件日志内容:\n";
        $lines = explode("\n", trim($middlewareContent));
        foreach ($lines as $line) {
            if (!empty($line)) {
                $data = json_decode($line, true);
                if ($data) {
                    echo "     - 时间: {$data['timestamp']}\n";
                    echo "     - URL: {$data['url']}\n";
                    echo "     - 方法: {$data['method']}\n";
                    echo "     - Session ID: {$data['session_id']}\n";
                    echo "     - Session数据: " . json_encode($data['session_data'], JSON_UNESCAPED_UNICODE) . "\n";
                    echo "     - Cookie数据: " . json_encode($data['cookie_data'], JSON_UNESCAPED_UNICODE) . "\n";
                    echo "\n";
                } else {
                    echo "     - {$line}\n";
                }
            }
        }
    } else {
        echo "   - 中间件日志为空\n";
    }
} else {
    echo "   - 中间件日志文件不存在\n";
}

echo "\n";

// 5. 分析问题
echo "5. 分析问题:\n";
echo "   - 如果登录日志显示Session设置成功，但中间件日志显示Session为空\n";
echo "   - 说明Session在请求之间没有正确保持\n";
echo "   - 这可能是由于PHP内置服务器的Session处理机制问题\n";
echo "   - 或者是Session配置问题\n";

echo "\n";

// 6. 检查Session配置
echo "6. 检查Session配置:\n";
echo "   - Session保存路径: " . session_save_path() . "\n";
echo "   - Session名称: " . session_name() . "\n";
echo "   - Session状态: " . (session_status() === PHP_SESSION_ACTIVE ? '活动' : '未活动') . "\n";
echo "   - Session ID: " . session_id() . "\n";

echo "\n";

// 7. 建议解决方案
echo "7. 建议解决方案:\n";
echo "   - 如果问题是Session在请求之间不保持，可能需要:\n";
echo "     1. 检查PHP配置中的session.save_path\n";
echo "     2. 检查session.cookie_path和session.cookie_domain\n";
echo "     3. 确保session.save_handler正确配置\n";
echo "     4. 考虑使用数据库存储Session\n";

echo "\n===== 调试完成 =====\n";