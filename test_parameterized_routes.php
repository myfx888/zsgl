<?php
/**
 * 测试带参数的路由
 */

echo "<h1>测试带参数的路由</h1>";
echo "<p>测试时间: " . date('Y-m-d H:i:s') . "</p>";
echo "<hr>";

// 测试带参数的URL
$routes = [
    '/certificate/detail/1' => '证书详情页面 (ID=1)',
    '/certificate/edit/1' => '证书编辑页面 (ID=1)',
    '/certificate/detail/999' => '证书详情页面 (ID=999)',
    '/certificate/edit/999' => '证书编辑页面 (ID=999)',
];

foreach ($routes as $url => $desc) {
    echo "<h2>测试路由: {$url} ({$desc})</h2>";
    
    // 创建临时脚本来获取详细的错误信息
    $tempScript = tempnam(sys_get_temp_dir(), 'route_test_');
    file_put_contents($tempScript, '<?php
    $url = "' . $url . '";
    $context = stream_context_create([
        "http" => [
            "header" => "User-Agent: Route Test Script\r\n"
        ]
    ]);
    $response = file_get_contents("http://localhost:8080" . $url, false, $context);
    
    if ($response === false) {
        $error = error_get_last();
        echo "错误: " . $error["message"] . "\n";
    } else {
        echo $response;
    }
    ?>');
    
    $output = [];
    $returnCode = 0;
    exec("C:\\php74\\php.exe \"{$tempScript}\" 2>&1", $output, $returnCode);
    
    echo "<p>返回代码: {$returnCode}</p>";
    echo "<p>输出内容:</p>";
    echo "<pre style='background-color: #f5f5f5; padding: 10px; border: 1px solid #ccc;'>";
    echo htmlspecialchars(implode("\n", $output));
    echo "</pre>";
    
    // 删除临时文件
    unlink($tempScript);
    
    echo "<hr>";
}

// 检查路由配置
echo "<h2>检查路由配置</h2>";
$routeFile = 'route/app.php';
if (file_exists($routeFile)) {
    echo "<p style='color: green;'>✓ 路由文件存在</p>";
    
    // 读取路由配置
    $content = file_get_contents($routeFile);
    
    // 查找证书相关路由
    if (preg_match('/Route::group\(\'certificate\', function \(\) \{[\s\S]*?\}\);/', $content, $matches)) {
        echo "<h3>证书相关路由配置:</h3>";
        echo "<pre style='background-color: #f5f5f5; padding: 10px; border: 1px solid #ccc;'>";
        echo htmlspecialchars($matches[0]);
        echo "</pre>";
    }
} else {
    echo "<p style='color: red;'>✗ 路由文件不存在</p>";
}

?>