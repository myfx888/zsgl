<?php
/**
 * 修复控制器命名问题的脚本
 * 创建两个别名控制器文件，指向实际的控制器类
 */

echo "<h1>修复控制器命名问题</h1>";
echo "<p>开始时间: " . date('Y-m-d H:i:s') . "</p>";
echo "<hr>";

// 创建 Certificate 控制器别名
$certificateContent = "<?php\n";
$certificateContent .= "// 证书控制器别名文件\n";
$certificateContent .= "require_once __DIR__ . '/CertificateController.php';\n";
$certificateContent .= "\n";
$certificateContent .= "// 创建别名类\n";
$certificateContent .= "class_alias('app\\controller\\CertificateController', 'app\\controller\\Certificate');\n";

$certificateFile = 'app/controller/Certificate.php';
$result = file_put_contents($certificateFile, $certificateContent);

if ($result !== false) {
    echo "<p style='color: green;'>✓ 成功创建 Certificate 控制器别名文件</p>";
} else {
    echo "<p style='color: red;'>✗ 创建 Certificate 控制器别名文件失败</p>";
}

// 创建 User 控制器别名
$userContent = "<?php\n";
$userContent .= "// 用户控制器别名文件\n";
$userContent .= "require_once __DIR__ . '/UserController.php';\n";
$userContent .= "\n";
$userContent .= "// 创建别名类\n";
$userContent .= "class_alias('app\\controller\\UserController', 'app\\controller\\User');\n";

$userFile = 'app/controller/User.php';
$result = file_put_contents($userFile, $userContent);

if ($result !== false) {
    echo "<p style='color: green;'>✓ 成功创建 User 控制器别名文件</p>";
} else {
    echo "<p style='color: red;'>✗ 创建 User 控制器别名文件失败</p>";
}

echo "<hr>";
echo "<p>修复完成时间: " . date('Y-m-d H:i:s') . "</p>";
echo "<p>现在可以重新测试页面了</p>";

?>