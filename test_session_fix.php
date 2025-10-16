<?php
// 测试Session修复
require_once 'vendor/autoload.php';

// 初始化应用
$app = new \think\App();
$app->initialize();

echo "===== 测试Session修复 =====\n\n";

// 1. 检查Session配置
echo "1. 检查Session配置:\n";
$sessionConfig = include 'config/session.php';
echo "   - Session配置文件存在\n";
echo "   - Session保存路径: " . $sessionConfig['path'] . "\n";
echo "   - Session类型: " . $sessionConfig['type'] . "\n";
echo "   - Session过期时间: " . $sessionConfig['expire'] . " 秒\n";

if (!is_dir($sessionConfig['path'])) {
    echo "   - 创建Session保存目录\n";
    mkdir($sessionConfig['path'], 0755, true);
} else {
    echo "   - Session保存目录已存在\n";
}

echo "\n";

// 2. 测试Session功能
echo "2. 测试Session功能:\n";
try {
    // 启动Session
    \think\facade\Session::start();
    echo "   - Session启动成功\n";
    
    // 设置测试数据
    \think\facade\Session::set('test', 'hello world');
    echo "   - Session数据设置成功\n";
    
    // 获取测试数据
    $testData = \think\facade\Session::get('test');
    echo "   - Session数据获取: {$testData}\n";
    
    // 检查Session文件
    $sessionId = session_id();
    echo "   - Session ID: {$sessionId}\n";
    
    $sessionFile = $sessionConfig['path'] . '/sess_' . $sessionId;
    if (file_exists($sessionFile)) {
        echo "   - Session文件存在: {$sessionFile}\n";
        echo "   - Session文件大小: " . filesize($sessionFile) . " 字节\n";
    } else {
        echo "   - 警告: Session文件不存在\n";
    }
    
} catch (Exception $e) {
    echo "   - 错误: " . $e->getMessage() . "\n";
}

echo "\n";

// 3. 模拟登录测试
echo "3. 模拟登录测试:\n";
try {
    // 模拟登录
    $loginResult = \app\model\User::login('admin', 'admin123');
    if ($loginResult['code'] === 200) {
        echo "   - 登录验证成功\n";
        
        // 设置用户Session
        $user = $loginResult['data'];
        \think\facade\Session::set('user', $user->toArray());
        echo "   - 用户Session设置成功\n";
        
        // 检查Session中的用户信息
        $sessionUser = \think\facade\Session::get('user');
        if ($sessionUser) {
            echo "   - Session用户信息:\n";
            echo "     - ID: {$sessionUser['id']}\n";
            echo "     - 用户名: {$sessionUser['username']}\n";
            echo "     - 角色: {$sessionUser['role']}\n";
            echo "     - 状态: {$sessionUser['status']}\n";
        } else {
            echo "   - 错误: Session中无用户信息\n";
        }
        
        // 测试管理员权限
        $isAdmin = \app\service\AdminService::isAdmin();
        echo "   - 管理员权限检查: " . ($isAdmin ? '通过' : '失败') . "\n";
        
    } else {
        echo "   - 登录验证失败: {$loginResult['msg']}\n";
    }
} catch (Exception $e) {
    echo "   - 错误: " . $e->getMessage() . "\n";
}

echo "\n";

// 4. 测试中间件逻辑
echo "4. 测试中间件逻辑:\n";
try {
    // 检查Session中是否有用户
    $hasUser = \think\facade\Session::has('user');
    echo "   - Session中是否有用户: " . ($hasUser ? '是' : '否') . "\n";
    
    if ($hasUser) {
        $user = \think\facade\Session::get('user');
        echo "   - 用户角色: {$user['role']}\n";
        echo "   - 是否为管理员: " . (($user['role'] === 'admin') ? '是' : '否') . "\n";
        
        if ($user['role'] === 'admin') {
            echo "   - 成功: 管理员权限验证通过\n";
        } else {
            echo "   - 失败: 用户角色不是admin\n";
        }
    } else {
        echo "   - 失败: 用户未登录\n";
    }
} catch (Exception $e) {
    echo "   - 错误: " . $e->getMessage() . "\n";
}

echo "\n";

// 5. 清理测试数据
echo "5. 清理测试数据:\n";
try {
    \think\facade\Session::clear();
    echo "   - Session数据已清理\n";
} catch (Exception $e) {
    echo "   - 清理失败: " . $e->getMessage() . "\n";
}

echo "\n===== 测试完成 =====\n";
echo "\n现在请重新测试管理员登录:\n";
echo "1. 访问 http://localhost:8080/auth/login\n";
echo "2. 使用用户名 'admin' 和密码 'admin123' 登录\n";
echo "3. 观察是否能成功访问管理员仪表板\n";