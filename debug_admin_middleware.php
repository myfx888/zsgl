<?php
/**
 * 调试管理员中间件
 */

echo "=== 调试管理员中间件 ===\n\n";

// 模拟ThinkPHP的Session类
class MockSession {
    public static function has($key) {
        return isset($_SESSION[$key]);
    }
    
    public static function get($key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }
    
    public static function set($key, $value) {
        $_SESSION[$key] = $value;
    }
}

// 模拟ThinkPHP的Request类
class MockRequest {
    public static function isAjax() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}

// 模拟管理员中间件逻辑
function adminMiddlewareCheck() {
    echo "1. 检查是否已登录...\n";
    
    // 检查是否已登录
    if (!MockSession::has('user')) {
        echo "   ✗ 用户未登录\n";
        if (MockRequest::isAjax()) {
            echo "   → 返回JSON: 401\n";
            return ['code' => 401, 'msg' => '请先登录'];
        } else {
            echo "   → 重定向到: /auth/login\n";
            return ['redirect' => '/auth/login'];
        }
    }
    
    echo "   ✓ 用户已登录\n";
    
    // 检查是否为管理员
    $user = MockSession::get('user');
    echo "2. 检查用户角色...\n";
    echo "   用户数据: " . json_encode($user) . "\n";
    
    if (!isset($user['role']) || $user['role'] !== 'admin') {
        echo "   ✗ 用户不是管理员\n";
        if (MockRequest::isAjax()) {
            echo "   → 返回JSON: 403\n";
            return ['code' => 403, 'msg' => '权限不足'];
        } else {
            echo "   → 重定向到: /\n";
            return ['redirect' => '/'];
        }
    }
    
    echo "   ✓ 用户是管理员\n";
    echo "   → 通过中间件检查\n";
    return ['success' => true];
}

// 开始测试
session_start();

echo "初始状态:\n";
$result = adminMiddlewareCheck();
echo "结果: " . json_encode($result) . "\n\n";

echo "设置管理员用户数据:\n";
$adminUser = [
    'id' => 1,
    'username' => 'admin',
    'real_name' => '系统管理员',
    'email' => 'admin@example.com',
    'role' => 'admin',
    'status' => 1,
    'create_time' => date('Y-m-d H:i:s')
];

MockSession::set('user', $adminUser);

$result = adminMiddlewareCheck();
echo "结果: " . json_encode($result) . "\n\n";

echo "设置普通用户数据:\n";
$normalUser = [
    'id' => 2,
    'username' => 'user',
    'real_name' => '普通用户',
    'email' => 'user@example.com',
    'role' => 'user',
    'status' => 1,
    'create_time' => date('Y-m-d H:i:s')
];

MockSession::set('user', $normalUser);

$result = adminMiddlewareCheck();
echo "结果: " . json_encode($result) . "\n\n";

echo "调试完成！\n";