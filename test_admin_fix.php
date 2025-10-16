<?php
/**
 * 测试管理员后台修复
 */

echo "=== 测试管理员后台修复 ===\n\n";

// 测试1: 检查管理员中间件修复
echo "1. 检查管理员中间件修复...\n";
$adminMiddlewareContent = file_get_contents('app/middleware/AdminMiddleware.php');
if (strpos($adminMiddlewareContent, "return redirect('/auth/login')") !== false) {
    echo "   ✓ 管理员中间件重定向已修复\n";
} else {
    echo "   ✗ 管理员中间件重定向未修复\n";
}

// 测试2: 检查Auth中间件修复
echo "\n2. 检查Auth中间件修复...\n";
$authMiddlewareContent = file_get_contents('app/middleware/AuthMiddleware.php');
if (strpos($authMiddlewareContent, "return redirect('/auth/login')") !== false) {
    echo "   ✓ Auth中间件重定向已修复\n";
} else {
    echo "   ✗ Auth中间件重定向未修复\n";
}

// 测试3: 检查Auth控制器修复
echo "\n3. 检查Auth控制器修复...\n";
$authControllerContent = file_get_contents('app/controller/Auth.php');
if (strpos($authControllerContent, "return redirect('/auth/login')") !== false) {
    echo "   ✓ Auth控制器重定向已修复\n";
} else {
    echo "   ✗ Auth控制器重定向未修复\n";
}

// 测试4: 检查管理员仪表板修复
echo "\n4. 检查管理员仪表板修复...\n";
$dashboardContent = file_get_contents('app/view/admin/dashboard.html');
if (strpos($dashboardContent, "session('user.real_name', '管理员')") !== false) {
    echo "   ✓ 管理员仪表板session变量已修复\n";
} else {
    echo "   ✗ 管理员仪表板session变量未修复\n";
}

// 测试5: 检查管理员控制器修复
echo "\n5. 检查管理员控制器修复...\n";
$adminControllerContent = file_get_contents('app/controller/Admin.php');
if (strpos($adminControllerContent, "array_merge(\$defaultStats, \$stats)") !== false) {
    echo "   ✓ 管理员控制器统计数据默认值已修复\n";
} else {
    echo "   ✗ 管理员控制器统计数据默认值未修复\n";
}

echo "\n=== 修复总结 ===\n";
echo "1. 修复了管理员中间件中的重定向逻辑，避免使用url()函数生成可能带有.html扩展名的URL\n";
echo "2. 修复了Auth中间件中的重定向逻辑\n";
echo "3. 修复了Auth控制器中的重定向逻辑\n";
echo "4. 修复了管理员仪表板中的session变量，添加了默认值\n";
echo "5. 修复了管理员控制器中的统计数据，添加了默认值\n";

echo "\n=== 测试建议 ===\n";
echo "1. 使用管理员账户登录系统\n";
echo "2. 检查登录后是否能正常访问管理员仪表板\n";
echo "3. 检查是否不再出现404错误\n";
echo "4. 测试管理员后台的各项功能\n";

echo "\n测试完成！\n";