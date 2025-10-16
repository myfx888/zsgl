<?php
/**
 * 船舶证书管理系统 - 最终系统测试工具
 * 用于全面测试系统功能和完整性
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 开始会话
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

echo "<!DOCTYPE html>";
echo "<html lang='zh-CN'>";
echo "<head>";
echo "    <meta charset='UTF-8'>";
echo "    <meta name='viewport' content='width=device-width, initial-scale=1.0'>";
echo "    <title>船舶证书管理系统 - 最终系统测试</title>";
echo "    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "    <style>";
echo "        .test-result { margin: 10px 0; padding: 10px; border-radius: 5px; }";
echo "        .test-pass { background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; }";
echo "        .test-fail { background-color: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }";
echo "        .test-info { background-color: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; }";
echo "        .test-warn { background-color: #fff3cd; border: 1px solid #ffeaa7; color: #856404; }";
echo "    </style>";
echo "</head>";
echo "<body>";
echo "    <div class='container mt-4'>";
echo "        <h1 class='mb-4'>船舶证书管理系统 - 最终系统测试</h1>";
echo "        <p class='lead'>测试时间: " . date('Y-m-d H:i:s') . "</p>";
echo "        <p class='lead'>PHP版本: " . PHP_VERSION . "</p>";

// 测试1: 系统基础配置
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h2>测试1: 系统基础配置</h2></div>";
echo "<div class='card-body'>";

// 测试数据库连接
try {
    $pdo = new PDO('mysql:host=10.0.0.145;dbname=shipzs;charset=utf8', 'root', '123456');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<div class='test-result test-pass'>✓ 数据库连接成功</div>";
} catch (PDOException $e) {
    echo "<div class='test-result test-fail'>✗ 数据库连接失败: " . $e->getMessage() . "</div>";
}

// 测试Session配置
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "<div class='test-result test-pass'>✓ Session已启动</div>";
} else {
    echo "<div class='test-result test-fail'>✗ Session未启动</div>";
}

// 测试必要目录
$directories = [
    'runtime/session',
    'runtime/log',
    'runtime/cache',
    'public/uploads'
];

foreach ($directories as $dir) {
    $fullPath = dirname(__DIR__) . '/' . $dir;
    if (is_dir($fullPath)) {
        echo "<div class='test-result test-pass'>✓ 目录 $dir 存在</div>";
    } else {
        echo "<div class='test-result test-fail'>✗ 目录 $dir 不存在</div>";
    }
}

echo "</div></div>";

// 测试2: 核心类和方法
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h2>测试2: 核心类和方法</h2></div>";
echo "<div class='card-body'>";

// 测试模型类
$models = ['User', 'Certificate', 'Ship', 'CertificateType'];
foreach ($models as $model) {
    $className = "app\\model\\$model";
    if (class_exists($className)) {
        echo "<div class='test-result test-pass'>✓ 模型类 $model 存在</div>";
    } else {
        echo "<div class='test-result test-fail'>✗ 模型类 $model 不存在</div>";
    }
}

// 测试服务类
$services = ['AdminService', 'FileUploadService', 'CertificateImportService'];
foreach ($services as $service) {
    $className = "app\\service\\$service";
    if (class_exists($className)) {
        echo "<div class='test-result test-pass'>✓ 服务类 $service 存在</div>";
    } else {
        echo "<div class='test-result test-fail'>✗ 服务类 $service 不存在</div>";
    }
}

// 测试控制器类
$controllers = ['Auth', 'Admin', 'CertificateController', 'UserController'];
foreach ($controllers as $controller) {
    $className = "app\\controller\\$controller";
    if (class_exists($className)) {
        echo "<div class='test-result test-pass'>✓ 控制器类 $controller 存在</div>";
    } else {
        echo "<div class='test-result test-fail'>✗ 控制器类 $controller 不存在</div>";
    }
}

echo "</div></div>";

// 测试3: 模板文件
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h2>测试3: 模板文件</h2></div>";
echo "<div class='card-body'>";

$templateFiles = [
    'auth/login.html',
    'auth/register.html',
    'auth/change_password.html',
    'admin/dashboard.html',
    'admin/users.html',
    'admin/certificates.html',
    'admin/logs.html',
    'admin/settings.html',
    'user/profile.html',
    'user/index.html',
    'certificate/index.html',
    'certificate/add.html',
    'certificate/edit.html',
    'certificate/detail.html',
    'certificate/import.html'
];

foreach ($templateFiles as $template) {
    $fullPath = dirname(__DIR__) . '/app/view/' . $template;
    if (file_exists($fullPath)) {
        echo "<div class='test-result test-pass'>✓ 模板文件 $template 存在</div>";
    } else {
        echo "<div class='test-result test-fail'>✗ 模板文件 $template 不存在</div>";
    }
}

echo "</div></div>";

// 测试4: 数据库表结构
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h2>测试4: 数据库表结构</h2></div>";
echo "<div class='card-body'>";

try {
    $pdo = new PDO('mysql:host=10.0.0.145;dbname=shipzs;charset=utf8', 'root', '123456');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $tables = ['users', 'certificates', 'ships', 'certificate_types', 'system_logs'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<div class='test-result test-pass'>✓ 数据表 $table 存在</div>";
            
            // 检查表结构
            $stmt = $pdo->query("DESCRIBE $table");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            echo "<div class='test-result test-info'>  - 字段: " . implode(', ', $columns) . "</div>";
        } else {
            echo "<div class='test-result test-fail'>✗ 数据表 $table 不存在</div>";
        }
    }
} catch (PDOException $e) {
    echo "<div class='test-result test-fail'>✗ 数据库表结构检查失败: " . $e->getMessage() . "</div>";
}

echo "</div></div>";

// 测试5: 用户认证功能
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h2>测试5: 用户认证功能</h2></div>";
echo "<div class='card-body'>";

// 测试管理员用户
try {
    $pdo = new PDO('mysql:host=10.0.0.145;dbname=shipzs;charset=utf8', 'root', '123456');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->query("SELECT * FROM users WHERE username = 'admin' AND status = 1");
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "<div class='test-result test-pass'>✓ 管理员用户存在</div>";
        echo "<div class='test-result test-info'>  - 用户名: " . $admin['username'] . "</div>";
        echo "<div class='test-result test-info'>  - 角色: " . $admin['role'] . "</div>";
    } else {
        echo "<div class='test-result test-fail'>✗ 管理员用户不存在</div>";
    }
    
    // 测试普通用户
    $stmt = $pdo->query("SELECT * FROM users WHERE username = 'testuser' AND status = 1");
    $testUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($testUser) {
        echo "<div class='test-result test-pass'>✓ 测试用户存在</div>";
        echo "<div class='test-result test-info'>  - 用户名: " . $testUser['username'] . "</div>";
        echo "<div class='test-result test-info'>  - 角色: " . $testUser['role'] . "</div>";
    } else {
        echo "<div class='test-result test-warn'>⚠ 测试用户不存在</div>";
    }
} catch (PDOException $e) {
    echo "<div class='test-result test-fail'>✗ 用户认证功能检查失败: " . $e->getMessage() . "</div>";
}

echo "</div></div>";

// 测试6: 功能链接
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h2>测试6: 功能链接</h2></div>";
echo "<div class='card-body'>";

$links = [
    '首页' => '/',
    '登录页面' => '/auth/login',
    '注册页面' => '/auth/register',
    '管理员仪表板' => '/admin/dashboard',
    '用户管理' => '/admin/users',
    '证书管理' => '/admin/certificates',
    '证书列表' => '/certificate/index',
    '添加证书' => '/certificate/add',
    '导入证书' => '/certificate/import',
    '用户资料' => '/user/profile',
    '修改密码' => '/auth/changePassword'
];

foreach ($links as $name => $url) {
    echo "<div class='test-result test-info'>";
    echo "<a href='$url' target='_blank'>测试 $name</a> ($url)";
    echo "</div>";
}

echo "</div></div>";

// 测试7: 系统安全性
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h2>测试7: 系统安全性</h2></div>";
echo "<div class='card-body'>";

// 检查.htaccess文件
$htaccessPath = dirname(__DIR__) . '/public/.htaccess';
if (file_exists($htaccessPath)) {
    echo "<div class='test-result test-pass'>✓ .htaccess文件存在</div>";
} else {
    echo "<div class='test-result test-warn'>⚠ .htaccess文件不存在</div>";
}

// 检查环境变量
if (file_exists(dirname(__DIR__) . '/.env')) {
    echo "<div class='test-result test-pass'>✓ .env文件存在</div>";
} else {
    echo "<div class='test-result test-warn'>⚠ .env文件不存在</div>";
}

// 检查调试模式
if (ini_get('display_errors')) {
    echo "<div class='test-result test-warn'>⚠ 调试模式已开启，生产环境请关闭</div>";
} else {
    echo "<div class='test-result test-pass'>✓ 调试模式已关闭</div>";
}

echo "</div></div>";

// 测试总结
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h2>测试总结</h2></div>";
echo "<div class='card-body'>";

echo "<div class='alert alert-info'>";
echo "<h4>系统测试完成</h4>";
echo "<p>请检查上述测试结果，确保所有关键功能正常工作。</p>";
echo "<p>如果发现问题，请查看相关日志文件或联系开发人员。</p>";
echo "</div>";

echo "<div class='d-flex justify-content-between'>";
echo "<a href='/template_debug.php' class='btn btn-primary'>模板调试工具</a>";
echo "<a href='/admin/dashboard' class='btn btn-success'>进入系统</a>";
echo "</div>";

echo "</div></div>";

echo "</div>";
echo "</body>";
echo "</html>";
?>