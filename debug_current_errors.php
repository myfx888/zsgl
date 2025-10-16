<?php
/**
 * 调试当前错误的详细脚本
 */

echo "<h1>当前错误调试报告</h1>";
echo "<p>调试时间: " . date('Y-m-d H:i:s') . "</p>";
echo "<hr>";

// 测试证书相关页面
$pages = [
    '/certificate' => '证书列表页面',
    '/certificate/detail' => '证书详情页面',
    '/certificate/edit' => '证书编辑页面',
    '/user' => '用户页面'
];

foreach ($pages as $url => $desc) {
    echo "<h2>调试页面: {$url} ({$desc})</h2>";
    
    // 创建临时脚本来获取详细的错误信息
    $tempScript = tempnam(sys_get_temp_dir(), 'debug_');
    file_put_contents($tempScript, '<?php
    $url = "' . $url . '";
    $context = stream_context_create([
        "http" => [
            "header" => "User-Agent: Debug Script\r\n"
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

// 检查我们创建的控制器文件
echo "<h2>检查控制器文件</h2>";

$controllers = [
    'Certificate.php' => 'app/controller/Certificate.php',
    'User.php' => 'app/controller/User.php'
];

foreach ($controllers as $name => $path) {
    echo "<h3>检查控制器: {$name}</h3>";
    if (file_exists($path)) {
        echo "<p style='color: green;'>✓ 文件存在</p>";
        
        // 显示文件内容
        $content = file_get_contents($path);
        echo "<pre style='background-color: #f5f5f5; padding: 10px; border: 1px solid #ccc;'>";
        echo htmlspecialchars($content);
        echo "</pre>";
    } else {
        echo "<p style='color: red;'>✗ 文件不存在</p>";
    }
}

?>