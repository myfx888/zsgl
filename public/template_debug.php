<?php
/**
 * 模板调试工具
 * 用于诊断模板语法错误和Session处理问题
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 显示基本信息
echo "<h1>船舶证书管理系统 - 模板调试工具</h1>";
echo "<p>PHP版本: " . PHP_VERSION . "</p>";
echo "<p>ThinkPHP版本: 6.1.4</p>";
echo "<p>当前时间: " . date('Y-m-d H:i:s') . "</p>";

// 检查Session状态
echo "<h2>Session状态检查</h2>";
echo "<p>Session状态: " . session_status() . "</p>";
echo "<p>Session ID: " . session_id() . "</p>";

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

echo "<p>Session数据: " . json_encode($_SESSION) . "</p>";

// 检查模板文件
echo "<h2>模板文件检查</h2>";
$templateFile = dirname(__DIR__) . '/app/view/certificate/index.html';
echo "<p>模板文件路径: " . $templateFile . "</p>";
echo "<p>模板文件存在: " . (file_exists($templateFile) ? '是' : '否') . "</p>";

if (file_exists($templateFile)) {
    echo "<p>模板文件大小: " . filesize($templateFile) . " 字节</p>";
    echo "<p>模板文件可读: " . (is_readable($templateFile) ? '是' : '否') . "</p>";
    
    // 读取模板文件内容
    $content = file_get_contents($templateFile);
    
    // 检查ThinkPHP模板语法
    echo "<h3>ThinkPHP模板语法检查</h3>";
    
    // 检查 {if} 语法
    if (preg_match('/\{if\s+([^}]+)\}/', $content, $matches)) {
        echo "<p style='color: orange;'>发现 {if} 语法: " . htmlspecialchars($matches[0]) . "</p>";
    }
    
    // 检查 {foreach} 语法
    if (preg_match('/\{foreach\s+\$([^}]+)\}/', $content, $matches)) {
        echo "<p style='color: orange;'>发现 {foreach} 语法: " . htmlspecialchars($matches[0]) . "</p>";
    }
    
    // 检查 {:} 语法
    if (preg_match('/\{:([^}]+)\}/', $content, $matches)) {
        echo "<p style='color: orange;'>发现 {:} 语法: " . htmlspecialchars($matches[0]) . "</p>";
    }
}

// 检查AdminService
echo "<h2>AdminService检查</h2>";
if (class_exists('\app\service\AdminService')) {
    echo "<p>AdminService类存在: 是</p>";
    
    // 检查isAdmin方法
    if (method_exists('\app\service\AdminService', 'isAdmin')) {
        echo "<p>isAdmin方法存在: 是</p>";
        
        // 尝试调用isAdmin方法
        try {
            $isAdmin = \app\service\AdminService::isAdmin();
            echo "<p>isAdmin方法调用结果: " . ($isAdmin ? '是' : '否') . "</p>";
        } catch (Exception $e) {
            echo "<p style='color: red;'>isAdmin方法调用错误: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: red;'>isAdmin方法存在: 否</p>";
    }
} else {
    echo "<p style='color: red;'>AdminService类存在: 否</p>";
}

// 检查ThinkPHP配置
echo "<h2>ThinkPHP配置检查</h2>";
$configFile = dirname(__DIR__) . '/config/view.php';
echo "<p>视图配置文件路径: " . $configFile . "</p>";
echo "<p>视图配置文件存在: " . (file_exists($configFile) ? '是' : '否') . "</p>";

if (file_exists($configFile)) {
    $viewConfig = include $configFile;
    echo "<p>视图类型: " . ($viewConfig['type'] ?? '未配置') . "</p>";
    echo "<p>模板路径: " . ($viewConfig['view_path'] ?? '未配置') . "</p>";
}

// 检查用户登录状态
echo "<h2>用户登录状态检查</h2>";
if (isset($_SESSION['user'])) {
    echo "<p>用户已登录: 是</p>";
    echo "<p>用户信息: " . json_encode($_SESSION['user']) . "</p>";
    
    // 检查是否为管理员
    if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin') {
        echo "<p>用户角色: 管理员</p>";
    } else {
        echo "<p>用户角色: 普通用户</p>";
    }
} else {
    echo "<p>用户已登录: 否</p>";
}

// 提供修复建议
echo "<h2>修复建议</h2>";
echo "<ol>";
echo "<li>将模板中的ThinkPHP语法 {if} 改为标准PHP语法 <?php if(): ?></li>";
echo "<li>将模板中的ThinkPHP语法 {foreach} 改为标准PHP语法 <?php foreach(): ?></li>";
echo "<li>将模板中的ThinkPHP语法 {:} 改为标准PHP语法 <?php echo ?></li>";
echo "<li>确保Session处理机制一致，全部使用原生PHP Session或全部使用ThinkPHP Session</li>";
echo "<li>检查ThinkPHP版本与PHP版本的兼容性</li>";
echo "</ol>";

echo "<p><a href='/certificate/index'>测试证书管理页面</a></p>";
echo "<p><a href='/admin/dashboard'>测试管理员仪表板</a></p>";
echo "<p><a href='/auth/login'>测试登录页面</a></p>";
?>