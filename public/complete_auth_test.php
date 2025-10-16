<?php
/**
 * 完整认证测试工具
 * 测试整个登录流程，包括Session持久化
 */

// 设置响应头
header('Content-Type: text/html; charset=utf-8');

// 手动设置Session路径
$sessionPath = dirname(__DIR__) . '/runtime/session';
if (!is_dir($sessionPath)) {
    mkdir($sessionPath, 0777, true);
}
session_save_path($sessionPath);

// 启动Session
session_start();

// 开始输出缓冲
ob_start();

echo "<h1>完整认证测试工具</h1>";

// 获取操作参数
$action = $_GET['action'] ?? '';
$step = $_GET['step'] ?? '';

if ($action === 'test_login') {
    // 测试登录流程
    echo "<h2>测试登录流程</h2>";
    
    if ($step === '1') {
        // 步骤1：显示登录表单
        echo "<h3>步骤1：显示登录表单</h3>";
        echo "<form method='post' action='?action=test_login&step=2'>";
        echo "<p>用户名: <input type='text' name='username' value='admin' required></p>";
        echo "<p>密码: <input type='password' name='password' value='123456' required></p>";
        echo "<p><input type='submit' value='登录'></p>";
        echo "</form>";
        
        // 显示当前Session状态
        echo "<h3>当前Session状态</h3>";
        echo "<p>Session ID: " . session_id() . "</p>";
        echo "<p>Session状态: " . session_status() . "</p>";
        echo "<p>Session数据: <pre>" . print_r($_SESSION, true) . "</pre></p>";
        
    } elseif ($step === '2') {
        // 步骤2：处理登录
        echo "<h3>步骤2：处理登录</h3>";
        
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        
        echo "<p>提交的用户名: {$username}</p>";
        echo "<p>提交的密码: {$password}</p>";
        
        // 模拟登录验证
        if ($username === 'admin' && $password === '123456') {
            // 设置Session数据
            $_SESSION['user'] = [
                'id' => 1,
                'username' => 'admin',
                'role' => 'admin',
                'real_name' => '系统管理员',
                'email' => 'admin@example.com',
                'status' => 1
            ];
            
            echo "<p style='color: green;'>登录成功！用户信息已保存到Session</p>";
            
            // 强制保存Session
            session_write_close();
            
            echo "<p>Session已保存</p>";
            echo "<p><a href='?action=test_login&step=3'>继续测试管理员页面访问</a></p>";
        } else {
            echo "<p style='color: red;'>登录失败！用户名或密码错误</p>";
            echo "<p><a href='?action=test_login&step=1'>重新登录</a></p>";
        }
        
        // 显示Session状态
        echo "<h3>Session状态</h3>";
        echo "<p>Session ID: " . session_id() . "</p>";
        echo "<p>Session数据: <pre>" . print_r($_SESSION, true) . "</pre></p>";
        
    } elseif ($step === '3') {
        // 步骤3：测试管理员页面访问
        echo "<h3>步骤3：测试管理员页面访问</h3>";
        
        // 重新启动Session
        session_start();
        
        echo "<p>当前Session ID: " . session_id() . "</p>";
        
        // 检查用户是否已登录
        if (isset($_SESSION['user'])) {
            $user = $_SESSION['user'];
            echo "<p style='color: green;'>用户已登录</p>";
            echo "<p>用户信息: <pre>" . print_r($user, true) . "</pre></p>";
            
            // 检查是否为管理员
            if ($user['role'] === 'admin') {
                echo "<p style='color: green;'>用户是管理员，可以访问管理员页面</p>";
                echo "<p><a href='?action=test_admin_access'>测试管理员页面访问</a></p>";
            } else {
                echo "<p style='color: red;'>用户不是管理员，无法访问管理员页面</p>";
            }
        } else {
            echo "<p style='color: red;'>用户未登录，无法访问管理员页面</p>";
            echo "<p><a href='?action=test_login&step=1'>重新登录</a></p>";
        }
        
        // 显示Session状态
        echo "<h3>Session状态</h3>";
        echo "<p>Session数据: <pre>" . print_r($_SESSION, true) . "</pre></p>";
    }
    
} elseif ($action === 'test_admin_access') {
    // 测试管理员页面访问
    echo "<h2>测试管理员页面访问</h2>";
    
    // 重新启动Session
    session_start();
    
    echo "<p>当前Session ID: " . session_id() . "</p>";
    
    // 模拟AdminMiddleware检查
    if (!isset($_SESSION['user'])) {
        echo "<p style='color: red;'>认证失败：用户未登录</p>";
        echo "<p><a href='?action=test_login&step=1'>请先登录</a></p>";
    } else {
        $user = $_SESSION['user'];
        echo "<p style='color: green;'>认证成功：用户已登录</p>";
        
        if ($user['role'] !== 'admin') {
            echo "<p style='color: red;'>权限不足：用户不是管理员</p>";
        } else {
            echo "<p style='color: green;'>权限验证通过：用户是管理员</p>";
            echo "<p>恭喜！管理员可以访问管理员页面</p>";
        }
        
        echo "<p>用户信息: <pre>" . print_r($user, true) . "</pre></p>";
    }
    
    // 显示Session状态
    echo "<h3>Session状态</h3>";
    echo "<p>Session数据: <pre>" . print_r($_SESSION, true) . "</pre></p>";
    
} elseif ($action === 'clear_session') {
    // 清除Session
    session_destroy();
    echo "<p style='color: orange;'>Session已清除</p>";
    echo "<p><a href='?'>重新开始测试</a></p>";
    
} else {
    // 显示测试选项
    echo "<h2>测试选项</h2>";
    echo "<p><a href='?action=test_login&step=1'>测试完整登录流程</a></p>";
    echo "<p><a href='?action=clear_session'>清除Session</a></p>";
    
    // 显示当前Session状态
    echo "<h2>当前Session状态</h2>";
    echo "<p>Session ID: " . session_id() . "</p>";
    echo "<p>Session状态: " . session_status() . "</p>";
    echo "<p>Session保存路径: " . session_save_path() . "</p>";
    echo "<p>Session数据: <pre>" . print_r($_SESSION, true) . "</pre></p>";
    
    // 显示Cookie信息
    echo "<h2>Cookie信息</h2>";
    echo "<pre>" . print_r($_COOKIE, true) . "</pre>";
    
    // 显示Session文件
    echo "<h2>Session文件</h2>";
    $files = glob($sessionPath . '/sess_*');
    if ($files) {
        echo "<ul>";
        foreach ($files as $file) {
            echo "<li>" . basename($file) . " (大小: " . filesize($file) . " 字节)</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>没有找到Session文件</p>";
    }
}

// 结束输出缓冲并发送
ob_end_flush();
?>