<?php
// 测试管理员HTTP访问（简单版本）
echo "===== 测试管理员HTTP访问流程 =====\n\n";

// 1. 测试登录接口
echo "1. 测试登录接口:\n";
$loginUrl = 'http://localhost:8080/auth/doLogin';
$loginData = http_build_query([
    'username' => 'admin',
    'password' => 'admin123'
]);

$options = [
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => $loginData,
        'ignore_errors' => true
    ]
];

$context = stream_context_create($options);
$response = file_get_contents($loginUrl, false, $context);

if ($response === false) {
    echo "   - 错误: 无法连接到服务器\n";
    echo "   - 请确保服务器正在运行在 http://localhost:8080\n";
} else {
    echo "   - 登录请求已发送\n";
    echo "   - 响应内容: " . substr($response, 0, 200) . "...\n";
    
    $responseData = json_decode($response, true);
    if ($responseData && isset($responseData['code']) && $responseData['code'] === 200) {
        echo "   - 登录成功\n";
        if (isset($responseData['data']['redirect'])) {
            echo "   - 重定向URL: {$responseData['data']['redirect']}\n";
        }
    } else {
        echo "   - 登录失败\n";
        if (isset($responseData['msg'])) {
            echo "   - 错误信息: {$responseData['msg']}\n";
        }
    }
}

echo "\n";

// 2. 检查服务器状态
echo "2. 检查服务器状态:\n";
$testUrl = 'http://localhost:8080/';
$testResponse = @file_get_contents($testUrl);

if ($testResponse === false) {
    echo "   - 错误: 服务器无法访问\n";
    echo "   - 请确保PHP内置服务器正在运行\n";
    echo "   - 命令: cd /d e:\\编程\\shipzs && C:\\php74\\php.exe -S localhost:8080 -t public\n";
} else {
    echo "   - 服务器运行正常\n";
    if (strpos($testResponse, 'html') !== false) {
        echo "   - 服务器返回HTML内容\n";
    }
}

echo "\n";

// 3. 检查路由配置
echo "3. 检查路由配置:\n";
$routeFile = 'route/app.php';
if (file_exists($routeFile)) {
    $routeContent = file_get_contents($routeFile);
    echo "   - 路由文件存在\n";
    
    if (strpos($routeContent, "Route::get('dashboard', 'Admin/dashboard')") !== false) {
        echo "   - 仪表板路由配置正确\n";
    } else {
        echo "   - 错误: 仪表板路由配置不正确\n";
    }
    
    if (strpos($routeContent, "->middleware('admin')") !== false) {
        echo "   - 管理员中间件配置正确\n";
    } else {
        echo "   - 错误: 管理员中间件配置不正确\n";
    }
} else {
    echo "   - 错误: 路由文件不存在\n";
}

echo "\n";

// 4. 检查中间件配置
echo "4. 检查中间件配置:\n";
$middlewareFile = 'config/middleware.php';
if (file_exists($middlewareFile)) {
    $middlewareConfig = include $middlewareFile;
    echo "   - 中间件配置文件存在\n";
    
    if (isset($middlewareConfig['alias']['admin'])) {
        echo "   - 管理员中间件别名已配置: {$middlewareConfig['alias']['admin']}\n";
    } else {
        echo "   - 错误: 管理员中间件别名未配置\n";
    }
    
    if (in_array('app\middleware\AdminMiddleware', $middlewareConfig['priority'])) {
        echo "   - 管理员中间件在优先级列表中\n";
    } else {
        echo "   - 错误: 管理员中间件不在优先级列表中\n";
    }
} else {
    echo "   - 错误: 中间件配置文件不存在\n";
}

echo "\n";

// 5. 检查视图文件
echo "5. 检查视图文件:\n";
$viewFiles = [
    'app/view/admin/dashboard.html',
    'app/view/admin/index.html',
    'app/view/admin/users.html'
];

foreach ($viewFiles as $viewFile) {
    if (file_exists($viewFile)) {
        echo "   - 视图文件存在: {$viewFile}\n";
    } else {
        echo "   - 错误: 视图文件不存在: {$viewFile}\n";
    }
}

echo "\n";

// 6. 手动测试说明
echo "6. 手动测试说明:\n";
echo "   - 请在浏览器中访问 http://localhost:8080/auth/login\n";
echo "   - 使用用户名 'admin' 和密码 'admin123' 登录\n";
echo "   - 观察登录后是否自动跳转到管理员仪表板\n";
echo "   - 如果被重定向回登录页面，说明Session或中间件有问题\n";
echo "   - 如果成功访问仪表板，说明管理员权限验证正常\n";

echo "\n===== 测试完成 =====\n";