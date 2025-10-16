<?php
/**
 * 船舶证书管理系统页面测试脚本
 * 用于测试所有修复过的页面是否能正常加载
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 定义要测试的页面列表
$pages = [
    '首页' => '/',
    '证书列表页面' => '/certificate',
    '添加证书页面' => '/certificate/add',
    '证书详情页面' => '/certificate/detail',
    '编辑证书页面' => '/certificate/edit',
    '批量导入证书页面' => '/certificate/import',
    '证书详情修复版本页面' => '/certificate/detail_fixed',
    '用户个人资料页面' => '/user/profile',
    '用户管理页面' => '/user',
    '登录页面' => '/auth/login',
    '注册页面' => '/auth/register',
    '修改密码页面' => '/auth/change_password',
    '管理员仪表板' => '/admin/dashboard',
    '管理员证书管理' => '/admin/certificates',
    '管理员用户管理' => '/admin/users',
    '管理员设置' => '/admin/settings',
    '管理员日志' => '/admin/logs',
];

// 测试结果
$results = [];
$totalTests = count($pages);
$passedTests = 0;
$failedTests = 0;

echo "<h1>船舶证书管理系统页面测试报告</h1>";
echo "<p>测试时间: " . date('Y-m-d H:i:s') . "</p>";
echo "<p>测试页面总数: {$totalTests}</p>";
echo "<hr>";

// 测试每个页面
foreach ($pages as $name => $url) {
    echo "<h2>测试: {$name} ({$url})</h2>";
    
    $startTime = microtime(true);
    
    // 使用file_get_contents测试页面
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 10,
            'follow_location' => true,
            'max_redirects' => 5
        ]
    ]);
    
    $hasError = false;
    $errorMessage = '';
    $httpCode = 200;
    $response = '';
    
    try {
        $response = file_get_contents('http://localhost:8080' . $url, false, $context);
        
        if ($response === false) {
            $hasError = true;
            $errorMessage = "无法获取页面内容";
        } else {
            // 检查是否有错误
            if (strpos($response, 'Parse error') !== false || strpos($response, 'Fatal error') !== false) {
                $hasError = true;
                $errorMessage = "PHP语法错误";
            } elseif (strpos($response, '500 Internal Server Error') !== false) {
                $hasError = true;
                $errorMessage = "内部服务器错误";
            } elseif (strpos($response, '404 Not Found') !== false) {
                $httpCode = 404;
                $hasError = true;
                $errorMessage = "页面未找到";
            }
        }
    } catch (Exception $e) {
        $hasError = true;
        $errorMessage = "异常错误: " . $e->getMessage();
    }
    
    $endTime = microtime(true);
    $loadTime = round(($endTime - $startTime) * 1000, 2);
    
    // 记录结果
    $results[$name] = [
        'url' => $url,
        'http_code' => $httpCode,
        'load_time' => $loadTime,
        'has_error' => $hasError,
        'error_message' => $errorMessage,
        'response_size' => strlen($response)
    ];
    
    // 显示结果
    if ($hasError) {
        echo "<p style='color: red;'><strong>✗ 测试失败</strong> - {$errorMessage}</p>";
        $failedTests++;
    } else {
        echo "<p style='color: green;'><strong>✓ 测试通过</strong> - HTTP {$httpCode}, 加载时间: {$loadTime}ms</p>";
        $passedTests++;
    }
    
    echo "<hr>";
}

// 显示总结
echo "<h1>测试总结</h1>";
echo "<p>总测试数: {$totalTests}</p>";
echo "<p style='color: green;'>通过测试: {$passedTests}</p>";
echo "<p style='color: red;'>失败测试: {$failedTests}</p>";

// 详细结果表格
echo "<h2>详细测试结果</h2>";
echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>页面名称</th><th>URL</th><th>HTTP状态码</th><th>加载时间(ms)</th><th>测试结果</th><th>错误信息</th></tr>";

foreach ($results as $name => $result) {
    $status = $result['has_error'] ? '<span style="color: red;">失败</span>' : '<span style="color: green;">通过</span>';
    $error = $result['error_message'] ? $result['error_message'] : '无';
    
    echo "<tr>";
    echo "<td>{$name}</td>";
    echo "<td>{$result['url']}</td>";
    echo "<td>{$result['http_code']}</td>";
    echo "<td>{$result['load_time']}</td>";
    echo "<td>{$status}</td>";
    echo "<td>{$error}</td>";
    echo "</tr>";
}

echo "</table>";

// 特别关注之前修复的页面
echo "<h2>重点检查的修复页面</h2>";
$fixed_pages = [
    'app/view/certificate/index.html',
    'app/view/certificate/add.html',
    'app/view/certificate/detail.html',
    'app/view/certificate/edit.html',
    'app/view/certificate/import.html',
    'app/view/certificate/detail_fixed.html',
    'app/view/user/profile.html',
    'app/view/index.html'
];

foreach ($fixed_pages as $page) {
    echo "<p>检查文件: {$page}</p>";
    if (file_exists($page)) {
        echo "<p style='color: green;'>✓ 文件存在</p>";
        
        // 检查文件内容是否有语法错误
        $content = file_get_contents($page);
        if (strpos($content, '<?php') !== false) {
            // 如果是PHP文件，检查语法
            $tempFile = tempnam(sys_get_temp_dir(), 'php_test_');
            file_put_contents($tempFile, $content);
            $output = [];
            $returnCode = 0;
            exec("C:\\php74\\php.exe -l \"{$tempFile}\" 2>&1", $output, $returnCode);
            unlink($tempFile);
            
            if ($returnCode === 0) {
                echo "<p style='color: green;'>✓ PHP语法检查通过</p>";
            } else {
                echo "<p style='color: red;'>✗ PHP语法错误: " . implode('<br>', $output) . "</p>";
            }
        } else {
            echo "<p style='color: green;'>✓ HTML模板文件</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ 文件不存在</p>";
    }
}

// 保存测试结果到文件
file_put_contents('page_test_results.json', json_encode($results, JSON_PRETTY_PRINT));
echo "<p><strong>测试结果已保存到 page_test_results.json</strong></p>";

?>