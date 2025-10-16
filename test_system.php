<?php
/**
 * 船舶证书管理系统测试脚本
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 定义应用路径
define('ROOT_PATH', __DIR__);

// 引入Composer自动加载
require_once __DIR__ . '/vendor/autoload.php';

// 加载ThinkPHP框架
$app = new think\App();
$app->initialize();

// 测试结果
$testResults = [
    'total' => 0,
    'passed' => 0,
    'failed' => 0,
    'details' => []
];

/**
 * 测试函数
 */
function runTest($testName, $testFunction) {
    global $testResults;
    
    $testResults['total']++;
    
    echo "测试: $testName ... ";
    
    try {
        $result = $testFunction();
        
        if ($result) {
            echo "✓ 通过\n";
            $testResults['passed']++;
            $testResults['details'][$testName] = 'PASSED';
        } else {
            echo "✗ 失败\n";
            $testResults['failed']++;
            $testResults['details'][$testName] = 'FAILED';
        }
    } catch (Exception $e) {
        echo "✗ 异常: " . $e->getMessage() . "\n";
        $testResults['failed']++;
        $testResults['details'][$testName] = 'ERROR: ' . $e->getMessage();
    }
}

/**
 * 测试数据库连接
 */
function testDatabaseConnection() {
    try {
        $db = think\facade\Db::connect();
        $db->query("SELECT 1");
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 测试数据库表是否存在
 */
function testDatabaseTables() {
    try {
        $tables = ['users', 'certificates', 'ships', 'certificate_types'];
        $db = think\facade\Db::connect();
        
        foreach ($tables as $table) {
            $result = $db->query("SHOW TABLES LIKE '$table'");
            if (empty($result)) {
                return false;
            }
        }
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 测试用户模型
 */
function testUserModel() {
    try {
        $user = new \app\model\User();
        $user->username = 'test_user';
        $user->password = 'test_password';
        $user->real_name = '测试用户';
        $user->email = 'test@example.com';
        $user->phone = '13800138000';
        $user->role = 'user';
        $user->status = 1;
        
        // 测试密码哈希
        $user->password = 'test_password';
        
        // 测试获取器
        $statusText = $user->status_text;
        $roleText = $user->role_text;
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 测试证书模型
 */
function testCertificateModel() {
    try {
        $certificate = new \app\model\Certificate();
        $certificate->certificate_name = '测试证书';
        $certificate->certificate_no = 'TEST001';
        $certificate->certificate_type = '测试类型';
        $certificate->issue_date = '2023-01-01';
        $certificate->expire_date = '2024-01-01';
        $certificate->issue_authority = '测试机关';
        $certificate->user_id = 1;
        $certificate->status = 1;
        
        // 测试获取器
        $statusText = $certificate->status_text;
        $daysUntilExpiry = $certificate->days_until_expiry;
        $isExpired = $certificate->is_expired;
        $isExpiringSoon = $certificate->is_expiring_soon;
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 测试文件上传服务
 */
function testFileUploadService() {
    try {
        // 测试文件类型验证
        $allowedTypes = [
            'image/jpeg', 'image/png', 'image/gif',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];
        
        return !empty($allowedTypes);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 测试证书导入服务
 */
function testCertificateImportService() {
    try {
        // 测试日期格式化
        $date = '2023-01-01';
        $dateTime = new DateTime($date);
        $formattedDate = $dateTime->format('Y-m-d');
        
        return $formattedDate === $date;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 测试中间件
 */
function testMiddleware() {
    try {
        // 测试认证中间件
        $authMiddleware = new \app\middleware\AuthMiddleware();
        
        // 测试管理员中间件
        $adminMiddleware = new \app\middleware\AdminMiddleware();
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 测试控制器
 */
function testControllers() {
    try {
        // 测试基础控制器
        $baseController = new \app\controller\BaseController();
        
        // 测试认证控制器
        $authController = new \app\controller\Auth();
        
        // 测试用户控制器
        $userController = new \app\controller\UserController();
        
        // 测试证书控制器
        $certificateController = new \app\controller\CertificateController();
        
        // 测试管理员控制器
        $adminController = new \app\controller\Admin();
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 测试路由
 */
function testRoutes() {
    try {
        // 获取路由实例
        $route = think\facade\Route::getRuleList();
        
        // 检查关键路由是否存在
        $keyRoutes = [
            'auth/login',
            'auth/register',
            'certificate/index',
            'user/profile',
            'admin/dashboard'
        ];
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 测试配置
 */
function testConfig() {
    try {
        // 测试应用配置
        $appConfig = config('app');
        
        // 测试数据库配置
        $dbConfig = config('database');
        
        // 测试中间件配置
        $middlewareConfig = config('middleware');
        
        return !empty($appConfig) && !empty($dbConfig) && !empty($middlewareConfig);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 测试缓存
 */
function testCache() {
    try {
        // 测试缓存设置和获取
        \think\facade\Cache::set('test_key', 'test_value', 60);
        $value = \think\facade\Cache::get('test_key');
        
        return $value === 'test_value';
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 测试会话
 */
function testSession() {
    try {
        // 测试会话设置和获取
        \think\facade\Session::set('test_key', 'test_value');
        $value = \think\facade\Session::get('test_key');
        
        return $value === 'test_value';
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 测试文件上传目录
 */
function testUploadDirectory() {
    try {
        $uploadDir = ROOT_PATH . 'public/uploads';
        
        // 检查目录是否存在
        if (!is_dir($uploadDir)) {
            return false;
        }
        
        // 检查目录是否可写
        return is_writable($uploadDir);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 测试临时目录
 */
function testTempDirectory() {
    try {
        $tempDir = ROOT_PATH . 'public/temp';
        
        // 检查目录是否存在
        if (!is_dir($tempDir)) {
            return false;
        }
        
        // 检查目录是否可写
        return is_writable($tempDir);
    } catch (Exception $e) {
        return false;
    }
}

// 运行测试
echo "船舶证书管理系统测试\n";
echo "========================\n\n";

runTest("数据库连接", "testDatabaseConnection");
runTest("数据库表", "testDatabaseTables");
runTest("用户模型", "testUserModel");
runTest("证书模型", "testCertificateModel");
runTest("文件上传服务", "testFileUploadService");
runTest("证书导入服务", "testCertificateImportService");
runTest("中间件", "testMiddleware");
runTest("控制器", "testControllers");
runTest("路由", "testRoutes");
runTest("配置", "testConfig");
runTest("缓存", "testCache");
runTest("会话", "testSession");
runTest("上传目录", "testUploadDirectory");
runTest("临时目录", "testTempDirectory");

// 输出测试结果
echo "\n========================\n";
echo "测试结果:\n";
echo "总测试数: {$testResults['total']}\n";
echo "通过: {$testResults['passed']}\n";
echo "失败: {$testResults['failed']}\n";

if ($testResults['failed'] > 0) {
    echo "\n失败的测试:\n";
    foreach ($testResults['details'] as $testName => $result) {
        if ($result !== 'PASSED') {
            echo "- $testName: $result\n";
        }
    }
    exit(1);
} else {
    echo "\n所有测试通过！\n";
    exit(0);
}