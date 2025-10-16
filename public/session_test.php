<?php
// Session测试脚本
session_start();

echo "<h1>Session测试脚本</h1>";

echo "<h2>Session基本信息</h2>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Session状态: " . session_status() . "</p>";
echo "<p>Session保存路径: " . session_save_path() . "</p>";

echo "<h2>当前Session数据</h2>";
echo "<pre>" . print_r($_SESSION, true) . "</pre>";

// 测试Session写入
if (isset($_GET["test_write"]) && $_GET["test_write"] == "1") {
    $_SESSION["test"] = "Session测试数据_" . time();
    echo "<h2>✓ Session写入测试成功</h2>";
    echo "<p><a href=\"?test_read=1\">测试Session读取</a></p>";
}

// 测试Session读取
if (isset($_GET["test_read"]) && $_GET["test_read"] == "1") {
    if (isset($_SESSION["test"])) {
        echo "<h2>✓ Session读取测试成功</h2>";
        echo "<p>测试数据: " . $_SESSION["test"] . "</p>";
    } else {
        echo "<h2>✗ Session读取测试失败</h2>";
    }
}

// 模拟登录测试
if (isset($_GET["login_test"]) && $_GET["login_test"] == "1") {
    $_SESSION["user"] = [
        "id" => 1,
        "username" => "admin",
        "role" => "admin",
        "status" => 1
    ];
    echo "<h2>✓ 模拟登录测试成功</h2>";
    echo "<p><a href=\"?check_login=1\">检查登录状态</a></p>";
}

// 检查登录状态
if (isset($_GET["check_login"]) && $_GET["check_login"] == "1") {
    if (isset($_SESSION["user"]) && $_SESSION["user"]["role"] === "admin") {
        echo "<h2 style=\"color: green;\">✓ 登录状态检查成功，管理员权限验证通过</h2>";
    } else {
        echo "<h2 style=\"color: red;\">✗ 登录状态检查失败</h2>";
    }
}

// 清理Session
if (isset($_GET["clear"]) && $_GET["clear"] == "1") {
    session_destroy();
    echo "<h2>✓ Session已清理</h2>";
}

echo "<h2>操作</h2>";
echo "<p><a href=\"?test_write=1\">测试Session写入</a></p>";
echo "<p><a href=\"?login_test=1\">模拟登录测试</a></p>";
echo "<p><a href=\"?clear=1\">清理Session</a></p>";
?>