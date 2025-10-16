<?php
/**
 * 调试Session数据
 */

session_start();

echo "=== Session调试信息 ===\n\n";

// 检查session中是否有用户数据
if (isset($_SESSION)) {
    echo "Session数据:\n";
    print_r($_SESSION);
} else {
    echo "Session中没有数据\n";
}

echo "\n=== 检查ThinkPHP Session ===\n";

// 模拟ThinkPHP的Session检查
function thinkSessionCheck() {
    // 检查是否已登录
    if (!isset($_SESSION['user'])) {
        echo "用户未登录\n";
        return false;
    }
    
    $user = $_SESSION['user'];
    echo "用户数据:\n";
    print_r($user);
    
    // 检查是否为管理员
    if (!isset($user['role']) || $user['role'] !== 'admin') {
        echo "用户不是管理员\n";
        return false;
    }
    
    echo "用户是管理员\n";
    return true;
}

thinkSessionCheck();

echo "\n=== 模拟登录过程 ===\n";

// 模拟管理员登录数据
$adminUser = [
    'id' => 1,
    'username' => 'admin',
    'real_name' => '系统管理员',
    'email' => 'admin@example.com',
    'role' => 'admin',
    'status' => 1,
    'create_time' => date('Y-m-d H:i:s')
];

$_SESSION['user'] = $adminUser;

echo "已设置管理员Session数据\n";

thinkSessionCheck();

echo "\n调试完成！\n";