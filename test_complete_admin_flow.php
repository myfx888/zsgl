<?php
/**
 * 完整测试管理员登录和访问流程
 */

echo "=== 完整管理员流程测试 ===\n";

// 1. 测试登录功能
echo "\n1. 测试管理员登录...\n";

// 模拟登录POST请求
$loginData = [
    'username' => 'admin',
    'password' => 'admin123'
];

$loginUrl = 'http://localhost:8080/auth/doLogin';
$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded\r\n',
        'content' => http_build_query($loginData),
        'ignore_errors' => true
    ]
]);

$loginResponse = @file_get_contents($loginUrl, false, $context);
if ($loginResponse !== false) {
    echo "登录请求已发送\n";
    
    // 解析响应头获取Cookie
    if (isset($http_response_header)) {
        foreach ($http_response_header as $header) {
            if (strpos($header, 'Set-Cookie') !== false) {
                echo "发现Cookie: " . $header . "\n";
                // 提取PHPSESSID
                if (preg_match('/PHPSESSID=([^;]+)/', $header, $matches)) {
                    $sessionId = $matches[1];
                    echo "会话ID: " . $sessionId . "\n";
                }
            }
        }
    }
} else {
    echo "登录请求失败\n";
}

// 2. 测试管理员仪表板访问
echo "\n2. 测试管理员仪表板访问...\n";

if (isset($sessionId)) {
    $dashboardUrl = 'http://localhost:8080/admin/dashboard';
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "Cookie: PHPSESSID=" . $sessionId . "\r\n",
            'ignore_errors' => true
        ]
    ]);

    $dashboardResponse = @file_get_contents($dashboardUrl, false, $context);
    
    if ($dashboardResponse !== false) {
        echo "仪表板请求已发送\n";
        
        // 检查响应状态
        if (isset($http_response_header)) {
            $statusLine = $http_response_header[0];
            echo "响应状态: " . $statusLine . "\n";
            
            if (strpos($statusLine, '200') !== false) {
                echo "成功: 管理员仪表板访问成功\n";
                
                // 检查响应内容
                if (strpos($dashboardResponse, 'admin') !== false || strpos($dashboardResponse, '仪表板') !== false) {
                    echo "成功: 响应包含管理员相关内容\n";
                }
                
                if (strpos($dashboardResponse, 'certificate') !== false || strpos($dashboardResponse, '证书') !== false) {
                    echo "成功: 响应包含证书管理内容\n";
                }
            } elseif (strpos($statusLine, '302') !== false) {
                echo "重定向: 可能需要重新登录\n";
            } else {
                echo "其他状态: " . $statusLine . "\n";
            }
        }
    } else {
        echo "仪表板请求失败\n";
    }
} else {
    echo "未获取到会话ID，无法测试仪表板访问\n";
}

// 3. 检查调试日志
echo "\n3. 检查调试日志...\n";

$logPath = __DIR__ . '/runtime/admin_debug.log';
if (file_exists($logPath)) {
    $logContent = file_get_contents($logPath);
    $logLines = explode("\n", trim($logContent));
    echo "日志文件存在，共 " . count($logLines) . " 行记录\n";
    
    // 显示最新的日志条目
    $lastLog = end($logLines);
    if (!empty($lastLog)) {
        echo "最新日志记录: " . $lastLog . "\n";
        
        $logData = json_decode(substr($lastLog, strpos($lastLog, '{')), true);
        if ($logData && isset($logData['has_user'])) {
            echo "用户登录状态: " . ($logData['has_user'] ? '已登录' : '未登录') . "\n";
            if ($logData['has_user'] && isset($logData['user_data']['role'])) {
                echo "用户角色: " . $logData['user_data']['role'] . "\n";
            }
        }
    }
} else {
    echo "日志文件不存在\n";
}

echo "\n=== 测试完成 ===\n";
echo "如果测试通过，说明管理员中间件已修复成功！\n";