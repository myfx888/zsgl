<?php
/**
 * 修复控制器命名问题的脚本 v2
 * 创建继承控制器文件，而不是使用别名
 */

echo "<h1>修复控制器命名问题 v2</h1>";
echo "<p>开始时间: " . date('Y-m-d H:i:s') . "</p>";
echo "<hr>";

// 创建 Certificate 控制器继承
$certificateContent = "<?php\n";
$certificateContent .= "declare (strict_types = 1);\n\n";
$certificateContent .= "namespace app\\controller;\n\n";
$certificateContent .= "// 证书控制器继承文件\n";
$certificateContent .= "class Certificate extends CertificateController\n";
$certificateContent .= "{\n";
$certificateContent .= "    // 继承所有父类方法，无需重写\n";
$certificateContent .= "}\n";

$certificateFile = 'app/controller/Certificate.php';
$result = file_put_contents($certificateFile, $certificateContent);

if ($result !== false) {
    echo "<p style='color: green;'>✓ 成功创建 Certificate 控制器继承文件</p>";
} else {
    echo "<p style='color: red;'>✗ 创建 Certificate 控制器继承文件失败</p>";
}

// 创建 User 控制器继承
$userContent = "<?php\n";
$userContent .= "declare (strict_types = 1);\n\n";
$userContent .= "namespace app\\controller;\n\n";
$userContent .= "// 用户控制器继承文件\n";
$userContent .= "class User extends UserController\n";
$userContent .= "{\n";
$userContent .= "    // 继承所有父类方法，无需重写\n";
$userContent .= "}\n";

$userFile = 'app/controller/User.php';
$result = file_put_contents($userFile, $userContent);

if ($result !== false) {
    echo "<p style='color: green;'>✓ 成功创建 User 控制器继承文件</p>";
} else {
    echo "<p style='color: red;'>✗ 创建 User 控制器继承文件失败</p>";
}

echo "<hr>";
echo "<p>修复完成时间: " . date('Y-m-d H:i:s') . "</p>";
echo "<p>现在可以重新测试页面了</p>";

?>