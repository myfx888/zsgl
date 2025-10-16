<?php
// 调试管理员访问问题
require_once 'vendor/autoload.php';

// 初始化应用
$app = new \think\App();
$app->initialize();

// 模拟管理员登录
echo "===== 调试管理员访问问题 =====\n\n";

// 1. 检查数据库中的管理员用户
echo "1. 检查数据库中的管理员用户:\n";
try {
    $adminUser = \app\model\User::getByUsername('admin');
    if ($adminUser) {
        echo "   - 管理员用户存在\n";
        echo "   - ID: {$adminUser->id}\n";
        echo "   - 用户名: {$adminUser->username}\n";
        echo "   - 角色: {$adminUser->role}\n";
        echo "   - 状态: {$adminUser->status}\n";
        echo "   - 真实姓名: {$adminUser->real_name}\n";
    } else {
        echo "   - 错误: 管理员用户不存在!\n";
    }
} catch (Exception $e) {
    echo "   - 错误: " . $e->getMessage() . "\n";
}

echo "\n";

// 2. 模拟登录过程
echo "2. 模拟登录过程:\n";
try {
    $loginResult = \app\model\User::login('admin', 'password');
    if ($loginResult['code'] === 200) {
        echo "   - 登录成功\n";
        $user = $loginResult['data'];
        echo "   - 用户ID: {$user->id}\n";
        echo "   - 用户名: {$user->username}\n";
        echo "   - 角色: {$user->role}\n";
        echo "   - 状态: {$user->status}\n";
        
        // 设置Session
        \think\facade\Session::set('user', $user->toArray());
        echo "   - Session已设置\n";
    } else {
        echo "   - 登录失败: {$loginResult['msg']}\n";
    }
} catch (Exception $e) {
    echo "   - 错误: " . $e->getMessage() . "\n";
}

echo "\n";

// 3. 检查Session状态
echo "3. 检查Session状态:\n";
try {
    $sessionUser = \think\facade\Session::get('user');
    if ($sessionUser) {
        echo "   - Session中存在用户信息\n";
        echo "   - 用户ID: {$sessionUser['id']}\n";
        echo "   - 用户名: {$sessionUser['username']}\n";
        echo "   - 角色: {$sessionUser['role']}\n";
        echo "   - 状态: {$sessionUser['status']}\n";
    } else {
        echo "   - 错误: Session中不存在用户信息!\n";
    }
} catch (Exception $e) {
    echo "   - 错误: " . $e->getMessage() . "\n";
}

echo "\n";

// 4. 测试AdminService::isAdmin()
echo "4. 测试AdminService::isAdmin():\n";
try {
    $isAdmin = \app\service\AdminService::isAdmin();
    echo "   - AdminService::isAdmin() 返回: " . ($isAdmin ? 'true' : 'false') . "\n";
} catch (Exception $e) {
    echo "   - 错误: " . $e->getMessage() . "\n";
}

echo "\n";

// 5. 模拟管理员中间件检查
echo "5. 模拟管理员中间件检查:\n";
try {
    // 检查是否已登录
    $hasUser = \think\facade\Session::has('user');
    echo "   - Session中是否有用户: " . ($hasUser ? '是' : '否') . "\n";
    
    if ($hasUser) {
        // 检查是否为管理员
        $user = \think\facade\Session::get('user');
        echo "   - 用户角色: {$user['role']}\n";
        echo "   - 是否为管理员: " . (($user['role'] === 'admin') ? '是' : '否') . "\n";
        
        if ($user['role'] !== 'admin') {
            echo "   - 错误: 用户角色不是admin!\n";
        } else {
            echo "   - 成功: 用户角色是admin\n";
        }
    }
} catch (Exception $e) {
    echo "   - 错误: " . $e->getMessage() . "\n";
}

echo "\n";

// 6. 检查中间件配置
echo "6. 检查中间件配置:\n";
$middlewareConfig = include 'config/middleware.php';
echo "   - 中间件别名配置:\n";
foreach ($middlewareConfig['alias'] as $alias => $class) {
    echo "     - {$alias}: {$class}\n";
}
echo "   - 中间件优先级:\n";
foreach ($middlewareConfig['priority'] as $class) {
    echo "     - {$class}\n";
}

echo "\n";

// 7. 检查路由配置
echo "7. 检查路由配置:\n";
$routeFile = 'route/app.php';
if (file_exists($routeFile)) {
    $routeContent = file_get_contents($routeFile);
    if (strpos($routeContent, 'admin') !== false) {
        echo "   - 路由文件中包含admin路由配置\n";
        if (strpos($routeContent, "->middleware('admin')") !== false) {
            echo "   - admin路由使用了admin中间件\n";
        } else {
            echo "   - 错误: admin路由未使用admin中间件!\n";
        }
    } else {
        echo "   - 错误: 路由文件中不包含admin路由配置!\n";
    }
} else {
    echo "   - 错误: 路由文件不存在!\n";
}

echo "\n===== 调试完成 =====\n";