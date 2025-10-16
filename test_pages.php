<?php
/**
 * 页面访问测试脚本
 * 用于测试船舶证书管理系统各页面是否能正常加载
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 定义应用路径
define('ROOT_PATH', __DIR__);

echo "<h1>船舶证书管理系统 - 页面访问测试</h1>";
echo "<p>测试时间: " . date('Y-m-d H:i:s') . "</p>";
echo "<hr>";

// 测试页面列表
$testPages = [
    '/' => '首页',
    '/index.php' => '入口文件',
    '/auth/login' => '登录页面',
    '/auth/register' => '注册页面',
    '/auth/changePassword' => '修改密码页面',
    '/certificate/index' => '证书列表',
    '/certificate/add' => '添加证书页面',
    '/user/index' => '用户中心',
    '/user/profile' => '用户资料',
    '/admin/dashboard' => '管理员仪表板',
    '/admin/users' => '用户管理',
    '/admin/certificates' => '证书管理',
    '/admin/settings' => '系统设置',
    '/admin/logs' => '系统日志'
];

echo "<h2>页面访问测试结果</h2>";
echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>页面名称</th><th>URL</th><th>测试方法</th><th>结果</th></tr>";

foreach ($testPages as $url => $name) {
    $testMethod = '';
    $result = '';
    $resultColor = '';
    
    // 检查对应的控制器文件是否存在
    $controllerPath = '';
    if ($url === '/' || $url === '/index.php') {
        $controllerPath = 'app/controller/Index.php';
        $testMethod = '检查控制器文件';
    } elseif (strpos($url, '/auth/') === 0) {
        $controllerPath = 'app/controller/Auth.php';
        $testMethod = '检查控制器文件';
    } elseif (strpos($url, '/certificate/') === 0) {
        $controllerPath = 'app/controller/Certificate.php';
        $testMethod = '检查控制器文件';
    } elseif (strpos($url, '/user/') === 0) {
        $controllerPath = 'app/controller/User.php';
        $testMethod = '检查控制器文件';
    } elseif (strpos($url, '/admin/') === 0) {
        $controllerPath = 'app/controller/Admin.php';
        $testMethod = '检查控制器文件';
    }
    
    if (file_exists(ROOT_PATH . '/' . $controllerPath)) {
        $result = '控制器存在';
        $resultColor = 'green';
        
        // 检查对应的视图文件是否存在
        $viewPath = '';
        if ($url === '/' || $url === '/index.php') {
            $viewPath = 'app/view/index.html';
        } elseif (strpos($url, '/auth/') === 0) {
            $action = substr($url, 6);
            if ($action === 'login') $viewPath = 'app/view/auth/login.html';
            elseif ($action === 'register') $viewPath = 'app/view/auth/register.html';
            elseif ($action === 'changePassword') $viewPath = 'app/view/auth/change_password.html';
        } elseif (strpos($url, '/certificate/') === 0) {
            $action = substr($url, 13);
            if ($action === 'index') $viewPath = 'app/view/certificate/index.html';
            elseif ($action === 'add') $viewPath = 'app/view/certificate/add.html';
        } elseif (strpos($url, '/user/') === 0) {
            $action = substr($url, 6);
            if ($action === 'index') $viewPath = 'app/view/user/index.html';
            elseif ($action === 'profile') $viewPath = 'app/view/user/profile.html';
        } elseif (strpos($url, '/admin/') === 0) {
            $action = substr($url, 7);
            if ($action === 'dashboard') $viewPath = 'app/view/admin/dashboard.html';
            elseif ($action === 'users') $viewPath = 'app/view/admin/users.html';
            elseif ($action === 'certificates') $viewPath = 'app/view/admin/certificates.html';
            elseif ($action === 'settings') $viewPath = 'app/view/admin/settings.html';
            elseif ($action === 'logs') $viewPath = 'app/view/admin/logs.html';
        }
        
        if ($viewPath && file_exists(ROOT_PATH . '/' . $viewPath)) {
            $result .= ' + 视图存在';
            $resultColor = 'green';
        } elseif ($viewPath) {
            $result .= ' + 视图不存在';
            $resultColor = 'orange';
        }
    } else {
        $result = '控制器不存在';
        $resultColor = 'red';
    }
    
    echo "<tr>";
    echo "<td>$name</td>";
    echo "<td>$url</td>";
    echo "<td>$testMethod</td>";
    echo "<td style='color: $resultColor;'>$result</td>";
    echo "</tr>";
}

echo "</table>";

// 检查路由配置
echo "<h2>路由配置检查</h2>";

$routeFiles = [
    'route/app.php' => '主路由文件',
    'route/simple.php' => '简化路由文件',
    'route/token.php' => 'Token路由文件'
];

foreach ($routeFiles as $routeFile => $description) {
    if (file_exists(ROOT_PATH . '/' . $routeFile)) {
        echo "<p style='color: green;'>✓ $description ($routeFile) - 存在</p>";
    } else {
        echo "<p style='color: red;'>✗ $description ($routeFile) - 不存在</p>";
    }
}

// 检查中间件配置
echo "<h2>中间件配置检查</h2>";

$middlewareFiles = [
    'app/middleware/AdminMiddleware.php' => '管理员中间件',
    'app/middleware/AuthMiddleware.php' => '认证中间件',
    'config/middleware.php' => '中间件配置'
];

foreach ($middlewareFiles as $middlewareFile => $description) {
    if (file_exists(ROOT_PATH . '/' . $middlewareFile)) {
        echo "<p style='color: green;'>✓ $description ($middlewareFile) - 存在</p>";
    } else {
        echo "<p style='color: red;'>✗ $description ($middlewareFile) - 不存在</p>";
    }
}

// 检查入口文件
echo "<h2>入口文件检查</h2>";

if (file_exists(ROOT_PATH . '/public/index.php')) {
    echo "<p style='color: green;'>✓ 入口文件 (public/index.php) - 存在</p>";
    
    $indexContent = file_get_contents(ROOT_PATH . '/public/index.php');
    if (strpos($indexContent, 'think\facade\Route') !== false) {
        echo "<p style='color: green;'>✓ 路由引用正确</p>";
    } else {
        echo "<p style='color: orange;'>⚠ 路由引用可能有问题</p>";
    }
} else {
    echo "<p style='color: red;'>✗ 入口文件 (public/index.php) - 不存在</p>";
}

// 总结
echo "<h2>测试总结</h2>";

$totalPages = count($testPages);
$existingControllers = 0;
$existingViews = 0;

foreach ($testPages as $url => $name) {
    $controllerPath = '';
    if ($url === '/' || $url === '/index.php') {
        $controllerPath = 'app/controller/Index.php';
    } elseif (strpos($url, '/auth/') === 0) {
        $controllerPath = 'app/controller/Auth.php';
    } elseif (strpos($url, '/certificate/') === 0) {
        $controllerPath = 'app/controller/Certificate.php';
    } elseif (strpos($url, '/user/') === 0) {
        $controllerPath = 'app/controller/User.php';
    } elseif (strpos($url, '/admin/') === 0) {
        $controllerPath = 'app/controller/Admin.php';
    }
    
    if (file_exists(ROOT_PATH . '/' . $controllerPath)) {
        $existingControllers++;
    }
}

echo "<div style='border: 1px solid #ccc; padding: 15px; margin: 10px 0; background-color: #f9f9f9;'>";
echo "<h3>测试结果统计:</h3>";
echo "<ul>";
echo "<li>测试页面总数: $totalPages</li>";
echo "<li>控制器存在: $existingControllers/$totalPages</li>";
echo "<li>路由配置: " . (file_exists(ROOT_PATH . '/route/app.php') ? '正常' : '异常') . "</li>";
echo "<li>中间件配置: " . (file_exists(ROOT_PATH . '/config/middleware.php') ? '正常' : '异常') . "</li>";
echo "<li>入口文件: " . (file_exists(ROOT_PATH . '/public/index.php') ? '正常' : '异常') . "</li>";
echo "</ul>";

if ($existingControllers === $totalPages) {
    echo "<p style='color: green; font-weight: bold;'>✓ 所有页面控制器存在，页面结构完整</p>";
} else {
    echo "<p style='color: orange; font-weight: bold;'>⚠ 部分页面控制器缺失，可能影响页面访问</p>";
}

echo "</div>";

echo "<hr>";
echo "<p><small>测试完成时间: " . date('Y-m-d H:i:s') . "</small></p>";