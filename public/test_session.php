<?php
/**
 * 测试Session是否正确工作
 */

session_start();

echo "=== Session测试页面 ===\n\n";

// 检查是否有POST请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $role = $_POST['role'] ?? '';
    
    if ($username && $role) {
        $_SESSION['user'] = [
            'id' => 1,
            'username' => $username,
            'real_name' => $username,
            'email' => $username . '@example.com',
            'role' => $role,
            'status' => 1,
            'create_time' => date('Y-m-d H:i:s')
        ];
        
        echo "已设置用户Session数据\n";
        echo "<a href='test_session.php'>刷新页面</a>\n";
        exit;
    }
}

// 检查session中是否有用户数据
if (isset($_SESSION['user'])) {
    $user = $_SESSION['user'];
    echo "当前登录用户:\n";
    echo "用户名: " . $user['username'] . "\n";
    echo "角色: " . $user['role'] . "\n";
    echo "真实姓名: " . $user['real_name'] . "\n";
    
    if ($user['role'] === 'admin') {
        echo "\n✓ 用户是管理员\n";
        echo "<a href='/admin/dashboard'>访问管理员仪表板</a>\n";
    } else {
        echo "\n✗ 用户不是管理员\n";
    }
    
    echo "\n<form method='post'>\n";
    echo "<input type='hidden' name='username' value=''>\n";
    echo "<input type='hidden' name='role' value=''>\n";
    echo "<input type='submit' value='清除Session'>\n";
    echo "</form>\n";
} else {
    echo "用户未登录\n\n";
    
    echo "<form method='post'>\n";
    echo "用户名: <input type='text' name='username' value='admin'><br>\n";
    echo "角色: \n";
    echo "<select name='role'>\n";
    echo "<option value='admin'>管理员</option>\n";
    echo "<option value='user'>普通用户</option>\n";
    echo "</select><br>\n";
    echo "<input type='submit' value='登录'>\n";
    echo "</form>\n";
}

echo "\n=== Session原始数据 ===\n";
echo "<pre>\n";
print_r($_SESSION);
echo "</pre>\n";
?>

<!DOCTYPE html>
<html>
<head>
    <title>Session测试</title>
</head>
<body>
    <hr>
    <a href="/">返回首页</a> | 
    <a href="/auth/login">登录页面</a>
</body>
</html>