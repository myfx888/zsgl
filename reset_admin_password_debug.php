<?php
// 重置管理员密码调试工具
require_once 'vendor/autoload.php';

// 初始化应用
$app = new \think\App();
$app->initialize();

echo "===== 重置管理员密码调试工具 =====\n\n";

// 1. 检查当前管理员用户
echo "1. 检查当前管理员用户:\n";
try {
    $adminUser = \app\model\User::getByUsername('admin');
    if ($adminUser) {
        echo "   - 管理员用户存在\n";
        echo "   - ID: {$adminUser->id}\n";
        echo "   - 用户名: {$adminUser->username}\n";
        echo "   - 角色: {$adminUser->role}\n";
        echo "   - 状态: {$adminUser->status}\n";
        echo "   - 当前密码哈希: {$adminUser->password}\n";
        
        // 检查密码哈希格式
        if (strpos($adminUser->password, '$2y$') === 0) {
            echo "   - 密码哈希格式正确 (bcrypt)\n";
        } else {
            echo "   - 警告: 密码哈希格式不正确\n";
        }
        
        // 测试密码验证
        $testPasswords = ['password', 'admin', '123456', 'admin123'];
        echo "   - 测试密码验证:\n";
        foreach ($testPasswords as $pwd) {
            $isValid = $adminUser->checkPassword($pwd);
            echo "     - 尝试密码 '{$pwd}': " . ($isValid ? '正确' : '错误') . "\n";
        }
    } else {
        echo "   - 错误: 管理员用户不存在!\n";
    }
} catch (Exception $e) {
    echo "   - 错误: " . $e->getMessage() . "\n";
}

echo "\n";

// 2. 重置管理员密码
echo "2. 重置管理员密码为 'admin123':\n";
try {
    $adminUser = \app\model\User::getByUsername('admin');
    if ($adminUser) {
        $adminUser->password = 'admin123';
        if ($adminUser->save()) {
            echo "   - 密码重置成功\n";
            echo "   - 新密码哈希: {$adminUser->password}\n";
            
            // 测试新密码
            $isValid = $adminUser->checkPassword('admin123');
            echo "   - 新密码验证: " . ($isValid ? '正确' : '错误') . "\n";
        } else {
            echo "   - 错误: 密码重置失败\n";
        }
    } else {
        echo "   - 错误: 管理员用户不存在!\n";
    }
} catch (Exception $e) {
    echo "   - 错误: " . $e->getMessage() . "\n";
}

echo "\n";

// 3. 测试登录
echo "3. 测试使用新密码登录:\n";
try {
    $loginResult = \app\model\User::login('admin', 'admin123');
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
        
        // 测试权限
        $isAdmin = \app\service\AdminService::isAdmin();
        echo "   - AdminService::isAdmin() 返回: " . ($isAdmin ? 'true' : 'false') . "\n";
    } else {
        echo "   - 登录失败: {$loginResult['msg']}\n";
    }
} catch (Exception $e) {
    echo "   - 错误: " . $e->getMessage() . "\n";
}

echo "\n";

// 4. 模拟中间件检查
echo "4. 模拟中间件检查:\n";
try {
    $hasUser = \think\facade\Session::has('user');
    echo "   - Session中是否有用户: " . ($hasUser ? '是' : '否') . "\n";
    
    if ($hasUser) {
        $user = \think\facade\Session::get('user');
        echo "   - 用户角色: {$user['role']}\n";
        echo "   - 是否为管理员: " . (($user['role'] === 'admin') ? '是' : '否') . "\n";
    }
} catch (Exception $e) {
    echo "   - 错误: " . $e->getMessage() . "\n";
}

echo "\n===== 调试完成 =====\n";
echo "\n提示: 请使用用户名 'admin' 和密码 'admin123' 登录系统\n";