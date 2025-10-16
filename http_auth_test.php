<?php
/**
 * HTTP认证流程测试工具
 * 模拟真实的Web请求来测试认证流程
 */

echo "<h1>HTTP认证流程测试工具</h1>\n";

// 1. 模拟登录请求
function testHttpLogin($baseUrl, $username, $password) {
    echo "<h2>测试HTTP登录</h2>\n";
    echo "URL: $baseUrl/auth/doLogin\n";
    echo "用户名: $username\n";
    echo "密码: $password\n";
    
    // 准备POST数据
    $postData = http_build_query([
        'username' => $username,
        'password' => $password
    ]);
    
    // 创建HTTP上下文
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $postData,
            'ignore_errors' => true
        ]
    ]);
    
    // 发送请求
    $response = file_get_contents($baseUrl . '/auth/doLogin', false, $context);
    
    if ($response === false) {
        echo "✗ 登录请求失败\n";
        return false;
    }
    
    echo "✓ 登录请求发送成功\n";
    echo "响应内容:\n";
    echo "<pre>" . htmlspecialchars($response) . "</pre>\n";
    
    // 解析响应头获取Cookie
    if (isset($http_response_header)) {
        foreach ($http_response_header as $header) {
            if (strpos($header, 'Set-Cookie') !== false) {
                echo "Cookie: $header\n";
                // 提取Session ID
                if (preg_match('/PHPSESSID=([^;]+)/', $header, $matches)) {
                    $sessionId = $matches[1];
                    echo "Session ID: $sessionId\n";
                    return $sessionId;
                }
            }
        }
    }
    
    echo "✗ 未找到Session Cookie\n";
    return false;
}

// 2. 测试访问管理员仪表板
function testAdminDashboardAccess($baseUrl, $sessionId) {
    echo "<h2>测试访问管理员仪表板</h2>\n";
    echo "URL: $baseUrl/admin/dashboard\n";
    echo "Session ID: $sessionId\n";
    
    // 创建HTTP上下文，包含Session Cookie
    $context = stream_context_create([
        'http' => [
            'header' => "Cookie: PHPSESSID=$sessionId\r\n",
            'ignore_errors' => true
        ]
    ]);
    
    // 发送请求
    $response = file_get_contents($baseUrl . '/admin/dashboard', false, $context);
    
    if ($response === false) {
        echo "✗ 请求失败\n";
        return false;
    }
    
    echo "✓ 请求发送成功\n";
    
    // 检查响应状态
    if (isset($http_response_header)) {
        $statusLine = $http_response_header[0];
        echo "状态行: $statusLine\n";
        
        if (strpos($statusLine, '302') !== false) {
            echo "✗ 被重定向（可能是重定向到登录页）\n";
            
            // 查找Location头
            foreach ($http_response_header as $header) {
                if (strpos($header, 'Location') !== false) {
                    echo "重定向到: $header\n";
                }
            }
            
            return false;
        } elseif (strpos($statusLine, '200') !== false) {
            echo "✓ 请求成功（200 OK）\n";
            
            // 检查响应内容
            if (strpos($response, 'dashboard') !== false || strpos($response, '仪表板') !== false) {
                echo "✓ 响应包含仪表板内容\n";
                return true;
            } else {
                echo "✗ 响应不包含仪表板内容\n";
                echo "响应内容:\n";
                echo "<pre>" . htmlspecialchars(substr($response, 0, 1000)) . "...</pre>\n";
                return false;
            }
        }
    }
    
    echo "✗ 未知响应状态\n";
    echo "响应内容:\n";
    echo "<pre>" . htmlspecialchars(substr($response, 0, 1000)) . "...</pre>\n";
    return false;
}

// 3. 测试Session状态
function testSessionStatus($baseUrl, $sessionId) {
    echo "<h2>测试Session状态</h2>\n";
    
    // 创建一个简单的Session测试脚本
    $sessionTestScript = '<?php
session_id("' . $sessionId . '");
session_start();
echo "Session ID: " . session_id() . "\n";
echo "Session数据:\n";
var_dump($_SESSION);
?>';
    
    // 临时写入测试脚本
    $testFile = __DIR__ . '/public/session_test.php';
    file_put_contents($testFile, $sessionTestScript);
    
    // 访问测试脚本
    $context = stream_context_create([
        'http' => [
            'header' => "Cookie: PHPSESSID=$sessionId\r\n",
            'ignore_errors' => true
        ]
    ]);
    
    $response = file_get_contents($baseUrl . '/session_test.php', false, $context);
    
    if ($response !== false) {
        echo "Session测试结果:\n";
        echo "<pre>" . htmlspecialchars($response) . "</pre>\n";
    } else {
        echo "✗ Session测试失败\n";
    }
    
    // 删除临时文件
    if (file_exists($testFile)) {
        unlink($testFile);
    }
}

// 4. 检查服务器配置
function checkServerConfig($baseUrl) {
    echo "<h2>检查服务器配置</h2>\n";
    
    // 创建一个配置检查脚本
    $configTestScript = '<?php
echo "PHP版本: " . PHP_VERSION . "\n";
echo "Session配置:\n";
echo "  session.save_path: " . ini_get("session.save_path") . "\n";
echo "  session.cookie_lifetime: " . ini_get("session.cookie_lifetime") . "\n";
echo "  session.gc_maxlifetime: " . ini_get("session.gc_maxlifetime") . "\n";
echo "  session.use_cookies: " . (ini_get("session.use_cookies") ? "On" : "Off") . "\n";
echo "  session.use_only_cookies: " . (ini_get("session.use_only_cookies") ? "On" : "Off") . "\n";
echo "服务器变量:\n";
echo "  SERVER_NAME: " . ($_SERVER["SERVER_NAME"] ?? "未设置") . "\n";
echo "  HTTP_HOST: " . ($_SERVER["HTTP_HOST"] ?? "未设置") . "\n";
echo "  REQUEST_URI: " . ($_SERVER["REQUEST_URI"] ?? "未设置") . "\n";
echo "  SCRIPT_NAME: " . ($_SERVER["SCRIPT_NAME"] ?? "未设置") . "\n";
echo "当前工作目录: " . getcwd() . "\n";
echo "Document Root: " . ($_SERVER["DOCUMENT_ROOT"] ?? "未设置") . "\n";
?>';
    
    // 临时写入测试脚本
    $testFile = __DIR__ . '/public/config_test.php';
    file_put_contents($testFile, $configTestScript);
    
    // 访问测试脚本
    $context = stream_context_create([
        'http' => [
            'ignore_errors' => true
        ]
    ]);
    
    $response = file_get_contents($baseUrl . '/config_test.php', false, $context);
    
    if ($response !== false) {
        echo "服务器配置信息:\n";
        echo "<pre>" . htmlspecialchars($response) . "</pre>\n";
    } else {
        echo "✗ 获取服务器配置失败\n";
    }
    
    // 删除临时文件
    if (file_exists($testFile)) {
        unlink($testFile);
    }
}

// 主执行流程
$baseUrl = 'http://localhost:8080';
$username = 'admin';
$password = 'admin123';

echo "<h2>开始HTTP认证流程测试</h2>\n";
echo "基础URL: $baseUrl\n";
echo "测试账户: $username\n";

// 1. 检查服务器配置
checkServerConfig($baseUrl);

// 2. 测试登录
$sessionId = testHttpLogin($baseUrl, $username, $password);

if ($sessionId) {
    // 3. 测试Session状态
    testSessionStatus($baseUrl, $sessionId);
    
    // 4. 测试访问管理员仪表板
    $dashboardAccess = testAdminDashboardAccess($baseUrl, $sessionId);
    
    if ($dashboardAccess) {
        echo "<h2 style='color: green;'>✓ HTTP测试通过，管理员可以访问仪表板</h2>\n";
    } else {
        echo "<h2 style='color: red;'>✗ HTTP测试失败，管理员无法访问仪表板</h2>\n";
        
        // 提供进一步的调试建议
        echo "<h2>深入调试建议</h2>\n";
        echo "1. 检查Session保存路径权限\n";
        echo "2. 检查Web服务器的URL重写规则\n";
        echo "3. 检查中间件是否正确加载\n";
        echo "4. 检查浏览器Cookie设置\n";
        echo "5. 检查PHP错误日志\n";
        
        // 创建一个简化的测试
        echo "<h2>创建简化测试</h2>\n";
        createSimplifiedTest($baseUrl, $sessionId);
    }
} else {
    echo "<h2 style='color: red;'>✗ 登录失败，无法获取Session</h2>\n";
}

function createSimplifiedTest($baseUrl, $sessionId) {
    echo "创建简化的认证测试...\n";
    
    // 创建一个简化的测试页面
    $testPage = '<?php
session_start();
echo "<h1>简化认证测试</h1>";
echo "<h2>Session信息</h2>";
echo "Session ID: " . session_id() . "<br>";
echo "Session数据: <pre>" . print_r($_SESSION, true) . "</pre>";

// 模拟登录
if (isset($_GET["login"]) && $_GET["login"] == "1") {
    $_SESSION["user"] = [
        "id" => 1,
        "username" => "admin",
        "role" => "admin",
        "status" => 1
    ];
    echo "✓ 模拟登录成功<br>";
}

// 模拟中间件检查
$has_user = isset($_SESSION["user"]);
$user_role = $_SESSION["user"]["role"] ?? "";
$is_admin = $user_role === "admin";

echo "<h2>权限检查</h2>";
echo "用户已登录: " . ($has_user ? "是" : "否") . "<br>";
echo "是管理员: " . ($is_admin ? "是" : "否") . "<br>";

if ($has_user && $is_admin) {
    echo "<h2 style=\'color: green;\'>✓ 权限检查通过，可以访问管理员页面</h2>";
} else {
    echo "<h2 style=\'color: red;\'>✗ 权限检查失败</h2>";
}

echo "<h2>操作</h2>";
echo "<a href=\'?login=1\'>模拟登录</a><br>";
echo "<a href=\'?logout=1\'>退出登录</a><br>";

if (isset($_GET["logout"]) && $_GET["logout"] == "1") {
    session_destroy();
    echo "✓ 已退出登录<br>";
}
?>';
    
    // 写入测试页面
    $testFile = __DIR__ . '/public/simple_auth_test.php';
    file_put_contents($testFile, $testPage);
    
    echo "<p>已创建简化测试页面: <a href='$baseUrl/simple_auth_test.php' target='_blank'>$baseUrl/simple_auth_test.php</a></p>\n";
    echo "<p>请在新窗口中打开此链接进行测试</p>\n";
}

echo "<p>测试完成时间: " . date('Y-m-d H:i:s') . "</p>\n";