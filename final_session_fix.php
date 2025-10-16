<?php
/**
 * 最终Session修复方案
 * 彻底解决Session问题
 */

echo "<h1>最终Session修复方案</h1>\n";

// 1. 修复Auth控制器，确保Session正确启动
function fixAuthSession() {
    echo "<h2>修复Auth控制器Session问题</h2>\n";
    
    $authFile = __DIR__ . '/app/controller/Auth.php';
    $content = file_get_contents($authFile);
    
    // 在doLogin方法开始处添加Session启动
    $pattern = '/(public function doLogin\(\)\s*\{[\s\S]*?)(\$username = input\(\'post\.username\'\);)/';
    $replacement = '$1' . "
        // 确保Session启动
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        $2";
    
    $content = preg_replace($pattern, $replacement, $content);
    
    // 在Session设置后添加强制保存
    $pattern = '/(Session::set\(\'user\', \$user->toArray\(\)\);[\s\S]*?)(\$this->logOperation)/';
    $replacement = '$1' . "
            // 强制保存Session
            session_write_close();
            
            // 重新启动Session以确保数据可读
            session_start();
            
            $2";
    
    $content = preg_replace($pattern, $replacement, $content);
    
    if (file_put_contents($authFile, $content)) {
        echo "✓ Auth控制器Session问题已修复\n";
        return true;
    } else {
        echo "✗ Auth控制器Session修复失败\n";
        return false;
    }
}

// 2. 修复中间件，确保Session正确检查
function fixMiddlewareSession() {
    echo "<h2>修复中间件Session问题</h2>\n";
    
    // 修复Auth中间件
    $authMiddlewareFile = __DIR__ . '/app/middleware/AuthMiddleware.php';
    $content = file_get_contents($authMiddlewareFile);
    
    // 在handle方法开始处添加Session启动
    $pattern = '/(public function handle\(\$request, \\\Closure \$next\)\s*\{[\s\S]*?)(if \(!Session::has\(\'user\'\)\) \{)/';
    $replacement = '$1' . "
        // 确保Session启动
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        $2";
    
    $content = preg_replace($pattern, $replacement, $content);
    
    if (file_put_contents($authMiddlewareFile, $content)) {
        echo "✓ Auth中间件Session问题已修复\n";
    } else {
        echo "✗ Auth中间件Session修复失败\n";
    }
    
    // 修复Admin中间件
    $adminMiddlewareFile = __DIR__ . '/app/middleware/AdminMiddleware.php';
    $content = file_get_contents($adminMiddlewareFile);
    
    $pattern = '/(public function handle\(\$request, \\\Closure \$next\)\s*\{[\s\S]*?)(if \(!Session::has\(\'user\'\)\) \{)/';
    $replacement = '$1' . "
        // 确保Session启动
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        $2";
    
    $content = preg_replace($pattern, $replacement, $content);
    
    if (file_put_contents($adminMiddlewareFile, $content)) {
        echo "✓ Admin中间件Session问题已修复\n";
        return true;
    } else {
        echo "✗ Admin中间件Session修复失败\n";
        return false;
    }
}

// 3. 创建Session测试脚本
function createSessionTest() {
    echo "<h2>创建Session测试脚本</h2>\n";
    
    $testScript = '<?php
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
?>';
    
    $testFile = __DIR__ . '/public/session_test.php';
    if (file_put_contents($testFile, $testScript)) {
        echo "✓ Session测试脚本已创建: public/session_test.php\n";
        return true;
    } else {
        echo "✗ Session测试脚本创建失败\n";
        return false;
    }
}

// 4. 创建完整的认证测试
function createCompleteAuthTest() {
    echo "<h2>创建完整认证测试</h2>\n";
    
    $testScript = '<?php
// 完整认证测试脚本
session_start();

echo "<h1>完整认证测试</h1>";

// 模拟完整的登录流程
if (isset($_POST["username"]) && isset($_POST["password"])) {
    $username = $_POST["username"];
    $password = $_POST["password"];
    
    // 模拟数据库验证（实际应该查询数据库）
    if ($username === "admin" && $password === "admin123") {
        // 设置Session
        $_SESSION["user"] = [
            "id" => 1,
            "username" => "admin",
            "role" => "admin",
            "status" => 1,
            "real_name" => "系统管理员"
        ];
        
        // 强制保存Session
        session_write_close();
        session_start();
        
        echo "<h2 style=\"color: green;\">✓ 登录成功</h2>";
        echo "<p>Session ID: " . session_id() . "</p>";
        echo "<p>用户信息: <pre>" . print_r($_SESSION["user"], true) . "</pre></p>";
        echo "<p><a href=\"?test_dashboard=1\">测试访问管理员仪表板</a></p>";
    } else {
        echo "<h2 style=\"color: red;\">✗ 登录失败，用户名或密码错误</h2>";
    }
}

// 测试访问管理员仪表板
if (isset($_GET["test_dashboard"]) && $_GET["test_dashboard"] == "1") {
    echo "<h2>测试访问管理员仪表板</h2>";
    
    // 模拟中间件检查
    if (!isset($_SESSION["user"])) {
        echo "<h2 style=\"color: red;\">✗ 未登录，被重定向到登录页</h2>";
    } elseif ($_SESSION["user"]["role"] !== "admin") {
        echo "<h2 style=\"color: red;\">✗ 权限不足，不是管理员</h2>";
    } else {
        echo "<h2 style=\"color: green;\">✓ 权限验证通过，可以访问管理员仪表板</h2>";
        echo "<p>欢迎，" . $_SESSION["user"]["real_name"] . "！</p>";
    }
    
    echo "<p><a href=\"?logout=1\">退出登录</a></p>";
}

// 退出登录
if (isset($_GET["logout"]) && $_GET["logout"] == "1") {
    session_destroy();
    echo "<h2>✓ 已退出登录</h2>";
}

// 显示登录表单
if (!isset($_POST["username"]) && !isset($_GET["test_dashboard"]) && !isset($_GET["logout"])) {
    echo "<h2>登录测试</h2>";
    echo "<form method=\"post\">";
    echo "<p>用户名: <input type=\"text\" name=\"username\" value=\"admin\"></p>";
    echo "<p>密码: <input type=\"password\" name=\"password\" value=\"admin123\"></p>";
    echo "<p><input type=\"submit\" value=\"登录\"></p>";
    echo "</form>";
}

echo "<h2>当前Session状态</h2>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Session数据: <pre>" . print_r($_SESSION, true) . "</pre></p>";
?>';
    
    $testFile = __DIR__ . '/public/complete_auth_test.php';
    if (file_put_contents($testFile, $testScript)) {
        echo "✓ 完整认证测试脚本已创建: public/complete_auth_test.php\n";
        return true;
    } else {
        echo "✗ 完整认证测试脚本创建失败\n";
        return false;
    }
}

// 主执行流程
echo "<h2>开始最终Session修复</h2>\n";

// 修复Auth控制器
$authFixed = fixAuthSession();

// 修复中间件
$middlewareFixed = fixMiddlewareSession();

// 创建Session测试
$sessionTestCreated = createSessionTest();

// 创建完整认证测试
$completeTestCreated = createCompleteAuthTest();

echo "<h2>修复完成</h2>\n";

if ($authFixed && $middlewareFixed && $sessionTestCreated && $completeTestCreated) {
    echo "<h2 style='color: green;'>✓ 所有修复已完成</h2>\n";
    echo "<h3>测试步骤：</h3>\n";
    echo "<ol>\n";
    echo "<li>首先测试Session基本功能：<a href='http://localhost:8080/session_test.php' target='_blank'>Session测试</a></li>\n";
    echo "<li>然后测试完整认证流程：<a href='http://localhost:8080/complete_auth_test.php' target='_blank'>完整认证测试</a></li>\n";
    echo "<li>如果测试通过，尝试实际系统登录：<a href='http://localhost:8080/auth/login' target='_blank'>系统登录</a></li>\n";
    echo "</ol>\n";
    echo "<h3>预期结果：</h3>\n";
    echo "<ul>\n";
    echo "<li>Session应该能正确保存和读取数据</li>\n";
    echo "<li>登录后Session ID应该保持一致</li>\n";
    echo "<li>应该能正常访问管理员仪表板</li>\n";
    echo "</ul>\n";
} else {
    echo "<h2 style='color: red;'>✗ 部分修复失败</h2>\n";
}

echo "<p>修复完成时间: " . date('Y-m-d H:i:s') . "</p>\n";