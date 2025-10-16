<?php
/**
 * 最终认证测试工具
 * 测试修复后的认证系统
 */

// 设置响应头
header('Content-Type: text/html; charset=utf-8');

// 开始输出缓冲
ob_start();

echo "<h1>最终认证测试工具</h1>";

// 获取操作参数
$action = $_GET['action'] ?? '';

if ($action === 'test_login') {
    // 测试登录
    echo "<h2>测试登录功能</h2>";
    
    // 发送POST请求到登录接口
    $postData = http_build_query([
        'username' => 'admin',
        'password' => '123456'
    ]);
    
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => $postData
        ]
    ]);
    
    echo "<p>发送登录请求...</p>";
    $response = file_get_contents('http://localhost:8080/auth/doLogin', false, $context);
    
    if ($response) {
        echo "<h3>登录响应:</h3>";
        echo "<pre>{$response}</pre>";
        
        // 解析JSON响应
        $result = json_decode($response, true);
        if ($result && $result['code'] === 200) {
            echo "<p style='color: green;'>登录成功！</p>";
            echo "<p><a href='?action=test_admin'>测试管理员页面访问</a></p>";
        } else {
            echo "<p style='color: red;'>登录失败！</p>";
        }
    } else {
        echo "<p style='color: red;'>无法连接到登录接口</p>";
    }
    
} elseif ($action === 'test_admin') {
    // 测试管理员页面访问
    echo "<h2>测试管理员页面访问</h2>";
    
    // 获取管理员页面
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "Cookie: " . $_SERVER['HTTP_COOKIE'] ?? ""
        ]
    ]);
    
    echo "<p>尝试访问管理员仪表板...</p>";
    $response = file_get_contents('http://localhost:8080/admin/dashboard', false, $context);
    
    if ($response) {
        if (strpos($response, '302') !== false || strpos($response, 'login') !== false) {
            echo "<p style='color: red;'>访问失败：被重定向到登录页面</p>";
            echo "<p>这表明Session没有正确传递</p>";
        } else {
            echo "<p style='color: green;'>访问成功！可以访问管理员页面</p>";
        }
        
        echo "<h3>响应内容:</h3>";
        echo "<pre>" . substr($response, 0, 1000) . "...</pre>";
    } else {
        echo "<p style='color: red;'>无法访问管理员页面</p>";
    }
    
    echo "<p><a href='?action=test_login'>重新测试登录</a></p>";
    
} else {
    // 显示测试选项
    echo "<h2>测试选项</h2>";
    echo "<p><a href='?action=test_login'>测试登录功能</a></p>";
    
    // 显示当前环境信息
    echo "<h2>环境信息</h2>";
    echo "<p>PHP版本: " . PHP_VERSION . "</p>";
    echo "<p>Session保存路径: " . session_save_path() . "</p>";
    echo "<p>当前时间: " . date('Y-m-d H:i:s') . "</p>";
    
    // 显示调试日志
    echo "<h2>调试日志</h2>";
    
    $adminLog = dirname(__DIR__) . '/runtime/admin_debug.log';
    if (file_exists($adminLog)) {
        echo "<h3>管理员中间件日志 (最后10条)</h3>";
        $lines = file($adminLog);
        $lines = array_slice($lines, -10);
        echo "<pre>" . implode('', $lines) . "</pre>";
    }
    
    $authLog = dirname(__DIR__) . '/runtime/auth_debug.log';
    if (file_exists($authLog)) {
        echo "<h3>认证中间件日志 (最后10条)</h3>";
        $lines = file($authLog);
        $lines = array_slice($lines, -10);
        echo "<pre>" . implode('', $lines) . "</pre>";
    }
    
    // 显示Session文件
    echo "<h2>Session文件</h2>";
    $sessionPath = dirname(__DIR__) . '/runtime/session';
    if (is_dir($sessionPath)) {
        $files = glob($sessionPath . '/sess_*');
        if ($files) {
            echo "<ul>";
            foreach ($files as $file) {
                echo "<li>" . basename($file) . " (大小: " . filesize($file) . " 字节, 修改时间: " . date('Y-m-d H:i:s', filemtime($file)) . ")</li>";
            }
            echo "</ul>";
        } else {
            echo "<p>没有找到Session文件</p>";
        }
    } else {
        echo "<p>Session目录不存在</p>";
    }
}

// 结束输出缓冲并发送
ob_end_flush();
?>