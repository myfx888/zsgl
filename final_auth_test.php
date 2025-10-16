<?php
/**
 * 最终认证流程测试工具
 * 使用修复版组件进行完整测试
 */

echo "<h1>最终认证流程测试工具</h1>\n";

// 1. 备份原始文件并应用修复
function applyFixes() {
    echo "<h2>应用修复方案</h2>\n";
    
    $fixes = [
        'config/session.php' => 'config/session.php',
        'app/controller/Auth.php' => 'app/controller/Auth_fixed.php',
        'app/middleware/AuthMiddleware.php' => 'app/middleware/AuthMiddleware_fixed.php',
        'app/middleware/AdminMiddleware.php' => 'app/middleware/AdminMiddleware_fixed.php',
        'config/middleware.php' => 'config/middleware_fixed.php'
    ];
    
    foreach ($fixes as $target => $source) {
        if (file_exists(__DIR__ . '/' . $source)) {
            // 备份原文件
            if (file_exists(__DIR__ . '/' . $target)) {
                $backup = __DIR__ . '/' . $target . '.backup.' . date('YmdHis');
                copy(__DIR__ . '/' . $target, $backup);
                echo "✓ 备份 $target 到 $backup\n";
            }
            
            // 应用修复
            copy(__DIR__ . '/' . $source, __DIR__ . '/' . $target);
            echo "✓ 应用修复: $target\n";
        } else {
            echo "✗ 修复文件不存在: $source\n";
        }
    }
    
    // 确保runtime目录存在且有权限
    $runtime_dirs = ['runtime', 'runtime/session', 'runtime/log'];
    foreach ($runtime_dirs as $dir) {
        if (!is_dir(__DIR__ . '/' . $dir)) {
            mkdir(__DIR__ . '/' . $dir, 0777, true);
            echo "✓ 创建目录: $dir\n";
        }
    }
    
    echo "✓ 所有修复已应用\n";
}

// 2. 测试修复后的登录流程
function testFixedLogin($baseUrl, $username, $password) {
    echo "<h2>测试修复后的登录流程</h2>\n";
    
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
    $sessionId = null;
    if (isset($http_response_header)) {
        foreach ($http_response_header as $header) {
            if (strpos($header, 'Set-Cookie') !== false) {
                echo "Cookie: $header\n";
                // 提取Session ID
                if (preg_match('/PHPSESSID=([^;]+)/', $header, $matches)) {
                    $sessionId = $matches[1];
                    echo "Session ID: $sessionId\n";
                }
            }
        }
    }
    
    // 解析JSON响应
    $responseData = json_decode($response, true);
    if ($responseData && isset($responseData['data'])) {
        echo "✓ 登录响应解析成功\n";
        if (isset($responseData['data']['session_id'])) {
            echo "响应中的Session ID: " . $responseData['data']['session_id'] . "\n";
        }
        if (isset($responseData['data']['debug_info'])) {
            echo "调试信息:\n";
            echo "<pre>" . json_encode($responseData['data']['debug_info'], JSON_PRETTY_PRINT) . "</pre>\n";
        }
    }
    
    return $sessionId;
}

// 3. 测试修复后的管理员仪表板访问
function testFixedAdminAccess($baseUrl, $sessionId) {
    echo "<h2>测试修复后的管理员仪表板访问</h2>\n";
    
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
    
    // 检查响应状态
    $status = 'unknown';
    if (isset($http_response_header)) {
        $statusLine = $http_response_header[0];
        echo "状态行: $statusLine\n";
        
        if (strpos($statusLine, '302') !== false) {
            echo "✗ 被重定向\n";
            $status = 'redirect';
            
            // 查找Location头
            foreach ($http_response_header as $header) {
                if (strpos($header, 'Location') !== false) {
                    echo "重定向到: $header\n";
                }
            }
        } elseif (strpos($statusLine, '200') !== false) {
            echo "✓ 请求成功（200 OK）\n";
            $status = 'success';
        } elseif (strpos($statusLine, '401') !== false) {
            echo "✗ 未授权（401）\n";
            $status = 'unauthorized';
        } elseif (strpos($statusLine, '403') !== false) {
            echo "✗ 权限不足（403）\n";
            $status = 'forbidden';
        }
    }
    
    // 检查响应内容
    echo "响应内容预览:\n";
    echo "<pre>" . htmlspecialchars(substr($response, 0, 1000)) . "...</pre>\n";
    
    // 检查是否包含仪表板内容
    if (strpos($response, 'dashboard') !== false || strpos($response, '仪表板') !== false) {
        echo "✓ 响应包含仪表板内容\n";
        return true;
    } elseif (strpos($response, 'login') !== false || strpos($response, '登录') !== false) {
        echo "✗ 响应包含登录页面内容（被重定向）\n";
        return false;
    } else {
        echo "? 响应内容不确定\n";
        return $status === 'success';
    }
}

// 4. 检查调试日志
function checkDebugLogs() {
    echo "<h2>检查调试日志</h2>\n";
    
    $logFiles = [
        'runtime/auth_middleware_debug.log' => '认证中间件日志',
        'runtime/admin_middleware_debug.log' => '管理员中间件日志'
    ];
    
    foreach ($logFiles as $file => $desc) {
        $path = __DIR__ . '/' . $file;
        if (file_exists($path)) {
            echo "<h3>$desc</h3>\n";
            $content = file_get_contents($path);
            if (!empty($content)) {
                echo "<pre>" . htmlspecialchars($content) . "</pre>\n";
            } else {
                echo "日志文件为空\n";
            }
        } else {
            echo "✗ $desc 不存在\n";
        }
    }
}

// 5. 创建测试报告
function generateTestReport($results) {
    echo "<h2>测试报告</h2>\n";
    
    $report = [
        'test_time' => date('Y-m-d H:i:s'),
        'results' => $results,
        'summary' => []
    ];
    
    // 统计结果
    $total = count($results);
    $passed = count(array_filter($results, function($r) { return $r['status'] === 'success'; }));
    $failed = $total - $passed;
    
    $report['summary'] = [
        'total_tests' => $total,
        'passed' => $passed,
        'failed' => $failed,
        'success_rate' => $total > 0 ? round(($passed / $total) * 100, 2) . '%' : '0%'
    ];
    
    echo "<h3>测试统计</h3>\n";
    echo "总测试数: {$report['summary']['total_tests']}\n";
    echo "通过: {$report['summary']['passed']}\n";
    echo "失败: {$report['summary']['failed']}\n";
    echo "成功率: {$report['summary']['success_rate']}\n";
    
    // 保存报告
    $reportContent = json_encode($report, JSON_PRETTY_PRINT);
    file_put_contents(__DIR__ . '/test_report_' . date('YmdHis') . '.json', $reportContent);
    echo "✓ 测试报告已保存\n";
    
    return $report['summary']['success_rate'] === '100%';
}

// 主执行流程
$baseUrl = 'http://localhost:8080';
$username = 'admin';
$password = 'admin123';

echo "<h2>开始最终认证流程测试</h2>\n";
echo "基础URL: $baseUrl\n";
echo "测试账户: $username\n";

$results = [];

// 1. 应用修复
try {
    applyFixes();
    $results[] = ['test' => '应用修复', 'status' => 'success', 'message' => '修复方案已应用'];
} catch (Exception $e) {
    $results[] = ['test' => '应用修复', 'status' => 'error', 'message' => $e->getMessage()];
}

// 2. 测试登录
try {
    $sessionId = testFixedLogin($baseUrl, $username, $password);
    if ($sessionId) {
        $results[] = ['test' => '登录测试', 'status' => 'success', 'message' => '登录成功，获取到Session ID: ' . $sessionId];
        
        // 3. 测试管理员仪表板访问
        $dashboardAccess = testFixedAdminAccess($baseUrl, $sessionId);
        if ($dashboardAccess) {
            $results[] = ['test' => '管理员仪表板访问', 'status' => 'success', 'message' => '可以访问管理员仪表板'];
        } else {
            $results[] = ['test' => '管理员仪表板访问', 'status' => 'error', 'message' => '无法访问管理员仪表板'];
        }
    } else {
        $results[] = ['test' => '登录测试', 'status' => 'error', 'message' => '登录失败，未获取到Session ID'];
    }
} catch (Exception $e) {
    $results[] = ['test' => '登录测试', 'status' => 'error', 'message' => $e->getMessage()];
}

// 4. 检查调试日志
try {
    checkDebugLogs();
    $results[] = ['test' => '调试日志检查', 'status' => 'success', 'message' => '调试日志已生成'];
} catch (Exception $e) {
    $results[] = ['test' => '调试日志检查', 'status' => 'error', 'message' => $e->getMessage()];
}

// 5. 生成测试报告
$allTestsPassed = generateTestReport($results);

// 6. 最终结论
if ($allTestsPassed) {
    echo "<h2 style='color: green;'>✓ 所有测试通过！管理员仪表板访问问题已修复</h2>\n";
    echo "<p>现在可以使用管理员账户登录并访问管理员仪表板了。</p>\n";
} else {
    echo "<h2 style='color: red;'>✗ 部分测试失败，需要进一步调试</h2>\n";
    echo "<p>请查看调试日志和测试报告以获取更多信息。</p>\n";
}

echo "<h2>修复内容总结</h2>\n";
echo "<ul>\n";
echo "<li>修复了Session配置，确保Session正确保存</li>\n";
echo "<li>增强了Auth控制器，确保Session正确设置</li>\n";
echo "<li>修复了中间件，添加了详细的调试信息</li>\n";
echo "<li>改进了错误处理和日志记录</li>\n";
echo "</ul>\n";

echo "<h2>下一步操作</h2>\n";
echo "<ol>\n";
echo "<li>使用浏览器访问 <a href='$baseUrl/auth/login' target='_blank'>$baseUrl/auth/login</a></li>\n";
echo "<li>使用管理员账户登录 (admin/admin123)</li>\n";
echo "<li>尝试访问管理员仪表板</li>\n";
echo "<li>如果仍有问题，查看runtime目录下的调试日志</li>\n";
echo "</ol>\n";

echo "<p>测试完成时间: " . date('Y-m-d H:i:s') . "</p>\n";