<?php
/**
 * 调试500错误的脚本
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 定义要调试的页面
$pages = [
    '/certificate',
    '/certificate/detail',
    '/certificate/edit',
    '/certificate/detail_fixed',
    '/user'
];

echo "<h1>500错误调试报告</h1>";
echo "<p>调试时间: " . date('Y-m-d H:i:s') . "</p>";
echo "<hr>";

foreach ($pages as $url) {
    echo "<h2>调试页面: {$url}</h2>";
    
    // 创建临时脚本来获取错误信息
    $tempScript = tempnam(sys_get_temp_dir(), 'debug_');
    $content = "<?php\n";
    $content .= "error_reporting(E_ALL);\n";
    $content .= "ini_set('display_errors', 1);\n";
    $content .= "try {\n";
    $content .= "    // 模拟访问页面\n";
    $content .= "    \$_SERVER['REQUEST_METHOD'] = 'GET';\n";
    $content .= "    \$_SERVER['REQUEST_URI'] = '{$url}';\n";
    $content .= "    \$_SERVER['HTTP_HOST'] = 'localhost:8080';\n";
    $content .= "    \$_SERVER['SCRIPT_NAME'] = '/index.php';\n";
    $content .= "    \n";
    $content .= "    // 包含入口文件\n";
    $content .= "    require_once 'public/index.php';\n";
    $content .= "} catch (Exception \$e) {\n";
    $content .= "    echo 'Exception: ' . \$e->getMessage() . '<br>';\n";
    $content .= "    echo 'File: ' . \$e->getFile() . '<br>';\n";
    $content .= "    echo 'Line: ' . \$e->getLine() . '<br>';\n";
    $content .= "} catch (Error \$e) {\n";
    $content .= "    echo 'Error: ' . \$e->getMessage() . '<br>';\n";
    $content .= "    echo 'File: ' . \$e->getFile() . '<br>';\n";
    $content .= "    echo 'Line: ' . \$e->getLine() . '<br>';\n";
    $content .= "}\n";
    
    file_put_contents($tempScript, $content);
    
    // 执行临时脚本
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
if (file_exists('route/app.php')) {
    echo "<p style='color: green;'>✓ 路由文件存在</p>";
    $routeContent = file_get_contents('route/app.php');
    echo "<pre style='background-color: #f5f5f5; padding: 10px; border: 1px solid #ccc;'>";
    echo htmlspecialchars($routeContent);
    echo "</pre>";
} else {
    echo "<p style='color: red;'>✗ 路由文件不存在</p>";
}

// 检查控制器文件
echo "<h2>检查控制器文件</h2>";
$controllers = [
    'CertificateController.php' => 'app/controller/CertificateController.php',
    'UserController.php' => 'app/controller/UserController.php',
    'Index.php' => 'app/controller/Index.php'
];

foreach ($controllers as $name => $path) {
    echo "<h3>检查控制器: {$name}</h3>";
    if (file_exists($path)) {
        echo "<p style='color: green;'>✓ 文件存在</p>";
        
        // 检查语法
        $output = [];
        $returnCode = 0;
        exec("C:\\php74\\php.exe -l \"{$path}\" 2>&1", $output, $returnCode);
        
        if ($returnCode === 0) {
            echo "<p style='color: green;'>✓ 语法检查通过</p>";
        } else {
            echo "<p style='color: red;'>✗ 语法错误:</p>";
            echo "<pre style='background-color: #f5f5f5; padding: 10px; border: 1px solid #ccc;'>";
            echo htmlspecialchars(implode("\n", $output));
            echo "</pre>";
        }
    } else {
        echo "<p style='color: red;'>✗ 文件不存在</p>";
    }
}

?>