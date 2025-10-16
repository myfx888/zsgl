<?php
// 简单的认证测试脚本
session_start();

echo "<h1>认证测试脚本</h1>";

// 模拟登录
if (isset($_GET["login"]) && $_GET["login"] == "1") {
    // 模拟数据库验证
    $_SESSION["user"] = [
        "id" => 1,
        "username" => "admin",
        "role" => "admin",
        "status" => 1,
        "real_name" => "系统管理员"
    ];
    
    echo "<h2>✓ 模拟登录成功</h2>";
    echo "<p>Session ID: " . session_id() . "</p>";
    echo "<p>Session数据: <pre>" . print_r($_SESSION, true) . "</pre></p>";
    echo "<p><a href=\"?test=1\">测试管理员权限</a></p>";
}

// 测试管理员权限
if (isset($_GET["test"]) && $_GET["test"] == "1") {
    echo "<h2>测试管理员权限</h2>";
    
    $has_user = isset($_SESSION["user"]);
    $user_role = $_SESSION["user"]["role"] ?? "";
    $is_admin = $user_role === "admin";
    
    echo "<p>用户已登录: " . ($has_user ? "是" : "否") . "</p>";
    echo "<p>用户角色: $user_role</p>";
    echo "<p>是管理员: " . ($is_admin ? "是" : "否") . "</p>";
    
    if ($has_user && $is_admin) {
        echo "<h2 style=\"color: green;\">✓ 管理员权限验证通过</h2>";
        echo "<p>应该可以访问管理员仪表板</p>";
    } else {
        echo "<h2 style=\"color: red;\">✗ 管理员权限验证失败</h2>";
    }
    
    echo "<p><a href=\"?logout=1\">退出登录</a></p>";
}

// 退出登录
if (isset($_GET["logout"]) && $_GET["logout"] == "1") {
    session_destroy();
    echo "<h2>✓ 已退出登录</h2>";
}

// 显示当前Session状态
echo "<h2>当前Session状态</h2>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Session状态: " . session_status() . "</p>";
echo "<p>Session数据: <pre>" . print_r($_SESSION, true) . "</pre></p>";

echo "<p><a href=\"?login=1\">模拟登录</a></p>";
?>