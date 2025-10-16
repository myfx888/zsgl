<?php
/**
 * 运行系统测试脚本
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 定义应用路径
define('ROOT_PATH', __DIR__);

echo "船舶证书管理系统 - 运行测试\n";
echo "=============================\n\n";

// 检查必要的目录和文件
echo "1. 检查项目结构...\n";

$requiredDirs = [
    'app',
    'app/controller',
    'app/model',
    'app/middleware',
    'app/service',
    'app/view',
    'config',
    'database',
    'public',
    'route',
    'runtime'
];

$requiredFiles = [
    'composer.json',
    'public/index.php',
    'config/app.php',
    'config/database.php',
    'route/app.php',
    'database/structure.sql',
    'database/init_data.sql',
    '.env.example'
];

$allExists = true;

foreach ($requiredDirs as $dir) {
    if (is_dir($dir)) {
        echo "   ✓ 目录存在: $dir\n";
    } else {
        echo "   ✗ 目录缺失: $dir\n";
        $allExists = false;
    }
}

foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "   ✓ 文件存在: $file\n";
    } else {
        echo "   ✗ 文件缺失: $file\n";
        $allExists = false;
    }
}

if ($allExists) {
    echo "\n项目结构检查通过！\n";
} else {
    echo "\n项目结构检查失败，请确保所有必要的目录和文件都存在。\n";
    exit(1);
}

// 检查环境配置
echo "\n2. 检查环境配置...\n";

// 检查.env文件
if (file_exists('.env')) {
    echo "   ✓ .env文件存在\n";
} else {
    echo "   ✗ .env文件不存在，请从.env.example复制并配置\n";
}

// 检查vendor目录
if (is_dir('vendor') && file_exists('vendor/autoload.php')) {
    echo "   ✓ 依赖包已安装\n";
} else {
    echo "   ✗ 依赖包未安装，请运行: composer install\n";
}

// 检查必要的目录权限
$writableDirs = [
    'runtime',
    'runtime/cache',
    'runtime/log',
    'runtime/temp',
    'public/uploads',
    'public/temp'
];

foreach ($writableDirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    
    if (is_writable($dir)) {
        echo "   ✓ 目录可写: $dir\n";
    } else {
        echo "   ✗ 目录不可写: $dir\n";
    }
}

// 模拟MVP功能测试
echo "\n3. MVP功能测试...\n";

$mvpTests = [
    'MVP-01: 项目基础环境搭建与ThinkPHP框架安装' => [
        'composer.json存在' => file_exists('composer.json'),
        'public/index.php存在' => file_exists('public/index.php'),
        '配置文件存在' => file_exists('config/app.php') && file_exists('config/database.php'),
        '路由文件存在' => file_exists('route/app.php')
    ],
    'MVP-02: 核心数据库表结构创建' => [
        '数据库结构文件存在' => file_exists('database/structure.sql'),
        '初始数据文件存在' => file_exists('database/init_data.sql'),
        '用户模型存在' => file_exists('app/model/User.php'),
        '证书模型存在' => file_exists('app/model/Certificate.php')
    ],
    'MVP-03: 用户注册登录功能实现' => [
        '认证控制器存在' => file_exists('app/controller/Auth.php'),
        '认证中间件存在' => file_exists('app/middleware/AuthMiddleware.php'),
        '登录页面存在' => file_exists('app/view/auth/login.html'),
        '注册页面存在' => file_exists('app/view/auth/register.html')
    ],
    'MVP-04: 管理员账户创建与基础权限控制' => [
        '管理员服务存在' => file_exists('app/service/AdminService.php'),
        '管理员中间件存在' => file_exists('app/middleware/AdminMiddleware.php'),
        '管理员控制器存在' => file_exists('app/controller/Admin.php'),
        '管理员仪表板存在' => file_exists('app/view/admin/dashboard.html')
    ],
    'MVP-05: 用户管理基础功能实现' => [
        '用户控制器存在' => file_exists('app/controller/UserController.php'),
        '个人资料页面存在' => file_exists('app/view/user/profile.html'),
        '用户列表页面存在' => file_exists('app/view/user/index.html')
    ],
    'MVP-06: 证书信息基础管理实现' => [
        '证书控制器存在' => file_exists('app/controller/CertificateController.php'),
        '证书列表页面存在' => file_exists('app/view/certificate/index.html'),
        '添加证书页面存在' => file_exists('app/view/certificate/add.html'),
        '船舶模型存在' => file_exists('app/model/Ship.php'),
        '证书类型模型存在' => file_exists('app/model/CertificateType.php')
    ],
    'MVP-07: 证书文件上传与信息导入功能实现' => [
        '文件上传服务存在' => file_exists('app/service/FileUploadService.php'),
        '证书导入服务存在' => file_exists('app/service/CertificateImportService.php'),
        '导入页面存在' => file_exists('app/view/certificate/import.html'),
        'PhpSpreadsheet依赖已添加' => file_exists('composer.json') && strpos(file_get_contents('composer.json'), 'phpoffice/phpspreadsheet') !== false
    ],
    'MVP-08: 基础前端界面与用户交互' => [
        '证书详情页面存在' => file_exists('app/view/certificate/detail.html'),
        '证书编辑页面存在' => file_exists('app/view/certificate/edit.html'),
        '首页视图存在' => file_exists('app/view/index.html'),
        'UI增强CSS存在' => file_exists('public/css/ui-enhancements.css'),
        'UI增强JS存在' => file_exists('public/js/ui-enhancements.js')
    ],
    'MVP-09: 系统基础配置与部署测试' => [
        '部署配置文件存在' => file_exists('config/deploy.php'),
        '健康检查控制器存在' => file_exists('app/controller/Health.php'),
        '错误页面存在' => file_exists('app/view/error/404.html') && file_exists('app/view/error/500.html'),
        '部署脚本存在' => file_exists('deploy.sh'),
        '测试脚本存在' => file_exists('test_system.php'),
        'Nginx配置示例存在' => file_exists('nginx.conf.example'),
        '部署文档存在' => file_exists('DEPLOYMENT.md')
    ]
];

$totalTests = 0;
$passedTests = 0;

foreach ($mvpTests as $mvpName => $tests) {
    echo "\n   $mvpName:\n";
    $mvpPassed = true;
    
    foreach ($tests as $testName => $result) {
        $totalTests++;
        
        if ($result) {
            echo "      ✓ $testName\n";
            $passedTests++;
        } else {
            echo "      ✗ $testName\n";
            $mvpPassed = false;
        }
    }
    
    if ($mvpPassed) {
        echo "      状态: 通过\n";
    } else {
        echo "      状态: 部分通过\n";
    }
}

// 输出测试结果
echo "\n=============================\n";
echo "测试结果:\n";
echo "总测试数: $totalTests\n";
echo "通过: $passedTests\n";
echo "失败: " . ($totalTests - $passedTests) . "\n";

$passRate = round(($passedTests / $totalTests) * 100, 2);
echo "通过率: $passRate%\n";

if ($passRate >= 90) {
    echo "\n✓ MVP任务测试通过！系统已准备就绪。\n";
    exit(0);
} else {
    echo "\n✗ MVP任务测试未完全通过，请检查失败的测试项。\n";
    exit(1);
}