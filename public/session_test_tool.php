<?php
/**
 * Session测试工具
 * 用于验证Session机制是否正常工作
 */

// 设置响应头
header('Content-Type: text/html; charset=utf-8');

// 开始输出缓冲
ob_start();

// 显示基本PHP信息
echo "<h1>Session测试工具</h1>";
echo "<h2>基本PHP信息</h2>";
echo "<p>PHP版本: " . PHP_VERSION . "</p>";
echo "<p>Session保存路径: " . session_save_path() . "</p>";
echo "<p>Session模块是否已安装: " . (extension_loaded('session') ? '是' : '否') . "</p>";

// 显示Cookie信息
echo "<h2>Cookie信息</h2>";
echo "<pre>";
var_dump($_COOKIE);
echo "</pre>";

// 显示当前Session状态
echo "<h2>当前Session状态</h2>";
echo "<p>Session状态: " . session_status() . " (1=禁用, 2=无会话, 3=活动)</p>";
echo "<p>Session ID: " . session_id() . "</p>";

// 尝试启动Session
echo "<h2>尝试启动Session</h2>";
if (session_status() !== PHP_SESSION_ACTIVE) {
    echo "<p>尝试启动Session...</p>";
    if (session_start()) {
        echo "<p style='color: green;'>Session启动成功</p>";
    } else {
        echo "<p style='color: red;'>Session启动失败</p>";
    }
} else {
    echo "<p style='color: orange;'>Session已经是活动状态</p>";
}

// 显示Session启动后的状态
echo "<h2>Session启动后状态</h2>";
echo "<p>Session状态: " . session_status() . " (1=禁用, 2=无会话, 3=活动)</p>";
echo "<p>Session ID: " . session_id() . "</p>";

// 显示Session数据
echo "<h2>Session数据</h2>";
echo "<pre>";
var_dump($_SESSION);
echo "</pre>";

// 处理测试操作
$action = $_GET['action'] ?? '';
if ($action === 'set') {
    // 设置测试数据
    $_SESSION['test_data'] = [
        'timestamp' => time(),
        'message' => '这是一个测试消息',
        'random' => rand(1000, 9999)
    ];
    $_SESSION['user'] = [
        'id' => 1,
        'username' => 'test_user',
        'role' => 'admin'
    ];
    echo "<p style='color: green;'>测试数据已设置到Session中</p>";
} elseif ($action === 'get') {
    // 获取测试数据
    if (isset($_SESSION['test_data'])) {
        echo "<p style='color: green;'>找到测试数据:</p>";
        echo "<pre>";
        var_dump($_SESSION['test_data']);
        echo "</pre>";
    } else {
        echo "<p style='color: red;'>未找到测试数据</p>";
    }
    
    if (isset($_SESSION['user'])) {
        echo "<p style='color: green;'>找到用户数据:</p>";
        echo "<pre>";
        var_dump($_SESSION['user']);
        echo "</pre>";
    } else {
        echo "<p style='color: red;'>未找到用户数据</p>";
    }
} elseif ($action === 'clear') {
    // 清除Session数据
    session_destroy();
    echo "<p style='color: orange;'>Session已销毁</p>";
}

// 显示测试链接
echo "<h2>测试操作</h2>";
echo "<p><a href='?action=set'>设置测试数据</a></p>";
echo "<p><a href='?action=get'>获取测试数据</a></p>";
echo "<p><a href='?action=clear'>清除Session</a></p>";
echo "<p><a href='?'>刷新页面</a></p>";

// 显示服务器配置
echo "<h2>Session相关配置</h2>";
echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>配置项</th><th>值</th></tr>";
$sessionConfigs = [
    'session.save_handler' => ini_get('session.save_handler'),
    'session.save_path' => ini_get('session.save_path'),
    'session.name' => ini_get('session.name'),
    'session.auto_start' => ini_get('session.auto_start'),
    'session.cookie_lifetime' => ini_get('session.cookie_lifetime'),
    'session.cookie_path' => ini_get('session.cookie_path'),
    'session.cookie_domain' => ini_get('session.cookie_domain'),
    'session.cookie_secure' => ini_get('session.cookie_secure'),
    'session.cookie_httponly' => ini_get('session.cookie_httponly'),
    'session.use_cookies' => ini_get('session.use_cookies'),
    'session.use_only_cookies' => ini_get('session.use_only_cookies'),
    'session.gc_maxlifetime' => ini_get('session.gc_maxlifetime'),
];

foreach ($sessionConfigs as $key => $value) {
    echo "<tr><td>{$key}</td><td>{$value}</td></tr>";
}
echo "</table>";

// 显示文件权限
echo "<h2>Session目录权限</h2>";
$sessionPath = session_save_path();
$customSessionPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'runtime' . DIRECTORY_SEPARATOR . 'session';

echo "<p>PHP默认Session路径: {$sessionPath}</p>";
echo "<p>项目配置Session路径: {$customSessionPath}</p>";

// 尝试设置Session路径
if ($sessionPath !== $customSessionPath) {
    echo "<p>尝试设置Session路径为项目配置路径...</p>";
    if (session_save_path($customSessionPath)) {
        echo "<p style='color: green;'>Session路径设置成功</p>";
        $sessionPath = $customSessionPath;
    } else {
        echo "<p style='color: orange;'>Session路径设置失败，使用默认路径</p>";
    }
}

if (is_dir($sessionPath)) {
    echo "<p>Session目录存在: {$sessionPath}</p>";
    echo "<p>目录可读: " . (is_readable($sessionPath) ? '是' : '否') . "</p>";
    echo "<p>目录可写: " . (is_writable($sessionPath) ? '是' : '否') . "</p>";
    
    // 列出Session文件
    echo "<h3>Session文件列表</h3>";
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
    echo "<p style='color: red;'>Session目录不存在: {$sessionPath}</p>";
    echo "<p>尝试创建Session目录...</p>";
    if (mkdir($sessionPath, 0777, true)) {
        echo "<p style='color: green;'>Session目录创建成功</p>";
    } else {
        echo "<p style='color: red;'>Session目录创建失败</p>";
        echo "<p>尝试使用项目配置路径创建: {$customSessionPath}</p>";
        if (mkdir($customSessionPath, 0777, true)) {
            echo "<p style='color: green;'>项目配置Session目录创建成功</p>";
            if (session_save_path($customSessionPath)) {
                echo "<p style='color: green;'>Session路径设置成功</p>";
            }
        } else {
            echo "<p style='color: red;'>项目配置Session目录创建失败</p>";
        }
    }
}

// 结束输出缓冲并发送
ob_end_flush();
?>