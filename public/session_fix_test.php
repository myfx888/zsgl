<?php
/**
 * Session修复测试工具
 * 直接设置Session路径并测试
 */

// 设置响应头
header('Content-Type: text/html; charset=utf-8');

// 手动设置Session路径
$sessionPath = dirname(__DIR__) . '/runtime/session';
if (!is_dir($sessionPath)) {
    mkdir($sessionPath, 0777, true);
}

// 设置Session保存路径
session_save_path($sessionPath);

// 开始输出缓冲
ob_start();

// 显示基本PHP信息
echo "<h1>Session修复测试工具</h1>";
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
    
    // 强制保存Session
    session_write_close();
    echo "<p style='color: blue;'>Session已保存</p>";
    
    // 重新启动Session以验证
    session_start();
    echo "<p style='color: blue;'>Session已重新启动</p>";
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

// 显示文件权限
echo "<h2>Session目录权限</h2>";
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
}

// 结束输出缓冲并发送
ob_end_flush();
?>