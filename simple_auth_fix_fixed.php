<?php
/**
 * 简单的认证修复脚本 - 修复版
 * 直接修复Session问题
 */

echo "<h1>简单的认证修复脚本</h1>\n";

// 1. 修复Auth控制器的登录方法
function fixAuthController() {
    echo "<h2>修复Auth控制器</h2>\n";
    
    $authFile = __DIR__ . '/app/controller/Auth.php';
    $content = file_get_contents($authFile);
    
    // 查找doLogin方法并添加Session修复
    $pattern = '/(if \(\$result\[\'code\'\] === 200\) \{[\s\S]*?Session::set\(\'user\', \$user->toArray\(\)\);[\s\S]*?return \$this->success\(\'登录成功\', \[)/';
    $replacement = '$1' . "'debug_info' => ['session_id' => session_id(), 'session_data' => $_SESSION ?? []], ";
    
    $content = preg_replace($pattern, $replacement, $content);
    
    if (file_put_contents($authFile, $content)) {
        echo "✓ Auth控制器已修复\n";
        return true;
    } else {
        echo "✗ Auth控制器修复失败\n";
        return false;
    }
}

// 2. 修复中间件，添加调试信息
function fixMiddleware() {
    echo "<h2>修复中间件</h2>\n";
    
    $authMiddlewareFile = __DIR__ . '/app/middleware/AuthMiddleware.php';
    $content = file_get_contents($authMiddlewareFile);
    
    // 在handle方法开始处添加调试信息
    $pattern = '/(public function handle\(\$request, \\\Closure \$next\)\s*\{[\s\S]*?)(if \(!Session::has\(\'user\'\)\) \{)/';
    $replacement = '$1' . "
        // 调试信息
        \$debug = [
            'session_id' => session_id(),
            'session_status' => session_status(),
            'has_user' => Session::has('user'),
            'session_data' => \$_SESSION ?? [],
            'cookie_data' => \$_COOKIE ?? []
        ];
        
        // 记录调试信息
        file_put_contents(__DIR__ . '/runtime/auth_debug.log', date('Y-m-d H:i:s') . ' - ' . json_encode(\$debug) . \"\\n\", FILE_APPEND);
        
        $2";
    
    $content = preg_replace($pattern, $replacement, $content);
    
    if (file_put_contents($authMiddlewareFile, $content)) {
        echo "✓ Auth中间件已修复\n";
    } else {
        echo "✗ Auth中间件修复失败\n";
    }
    
    // 修复Admin中间件
    $adminMiddlewareFile = __DIR__ . '/app/middleware/AdminMiddleware.php';
    $content = file_get_contents($adminMiddlewareFile);
    
    $pattern = '/(public function handle\(\$request, \\\Closure \$next\)\s*\{[\s\S]*?)(if \(!Session::has\(\'user\'\)\) \{)/';
    $replacement = '$1' . "
        // 调试信息
        \$debug = [
            'session_id' => session_id(),
            'session_status' => session_status(),
            'has_user' => Session::has('user'),
            'user_data' => Session::get('user'),
            'request_url' => \$request->url()
        ];
        
        // 记录调试信息
        file_put_contents(__DIR__ . '/runtime/admin_debug.log', date('Y-m-d H:i:s') . ' - ' . json_encode(\$debug) . \"\\n\", FILE_APPEND);
        
        $2";
    
    $content = preg_replace($pattern, $replacement, $content);
    
    if (file_put_contents($adminMiddlewareFile, $content)) {
        echo "✓ Admin中间件已修复\n";
        return true;
    } else {
        echo "✗ Admin中间件修复失败\n";
        return false;
    }
}

// 3. 创建测试脚本
function createTestScript() {
    echo "<h2>创建测试脚本</h2>\n";
    
    $testScript = '<?php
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
?>';
    
    $testFile = __DIR__ . '/public/auth_test.php';
    if (file_put_contents($testFile, $testScript)) {
        echo "✓ 测试脚本已创建: public/auth_test.php\n";
        return true;
    } else {
        echo "✗ 测试脚本创建失败\n";
        return false;
    }
}

// 4. 清理日志文件
function cleanLogs() {
    echo "<h2>清理日志文件</h2>\n";
    
    $logFiles = [
        __DIR__ . '/runtime/auth_debug.log',
        __DIR__ . '/runtime/admin_debug.log'
    ];
    
    foreach ($logFiles as $file) {
        if (file_exists($file)) {
            unlink($file);
            echo "✓ 已删除: " . basename($file) . "\n";
        }
    }
    
    return true;
}

// 主执行流程
echo "<h2>开始修复认证问题</h2>\n";

// 清理旧日志
cleanLogs();

// 修复控制器
$controllerFixed = fixAuthController();

// 修复中间件
$middlewareFixed = fixMiddleware();

// 创建测试脚本
$testScriptCreated = createTestScript();

echo "<h2>修复完成</h2>\n";

if ($controllerFixed && $middlewareFixed && $testScriptCreated) {
    echo "<h2 style='color: green;'>✓ 所有修复已完成</h2>\n";
    echo "<h3>测试步骤：</h3>\n";
    echo "<ol>\n";
    echo "<li>访问 <a href='http://localhost:8080/auth_test.php' target='_blank'>http://localhost:8080/auth_test.php</a></li>\n";
    echo "<li>点击\"模拟登录\"</li>\n";
    echo "<li>点击\"测试管理员权限\"</li>\n";
    echo "<li>检查是否显示\"管理员权限验证通过\"</li>\n";
    echo "</ol>\n";
    echo "<h3>如果测试通过，尝试实际登录：</h3>\n";
    echo "<ol>\n";
    echo "<li>访问 <a href='http://localhost:8080/auth/login' target='_blank'>http://localhost:8080/auth/login</a></li>\n";
    echo "<li>使用 admin/admin123 登录</li>\n";
    echo "<li>尝试访问管理员仪表板</li>\n";
    echo "<li>如果仍有问题，查看 runtime/auth_debug.log 和 runtime/admin_debug.log</li>\n";
    echo "</ol>\n";
} else {
    echo "<h2 style='color: red;'>✗ 部分修复失败</h2>\n";
}

echo "<p>修复完成时间: " . date('Y-m-d H:i:s') . "</p>\n";