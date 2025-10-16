<?php
/**
 * 船舶证书管理系统全面诊断工具
 * 用于彻底分析认证流程和系统状态
 */

// 定义应用目录
define('APP_PATH', __DIR__ . '/app/');
define('ROOT_PATH', __DIR__ . '/');

// 引入必要的文件
require_once __DIR__ . '/vendor/autoload.php';

echo "<h1>船舶证书管理系统全面诊断工具</h1>\n";

// 1. 系统环境检查
echo "<h2>1. 系统环境检查</h2>\n";

echo "<h3>PHP环境</h3>\n";
echo "PHP版本: " . PHP_VERSION . "\n";
echo "PHP运行模式: " . php_sapi_name() . "\n";
echo "内存限制: " . ini_get('memory_limit') . "\n";
echo "最大执行时间: " . ini_get('max_execution_time') . "秒\n";
echo "Session保存路径: " . session_save_path() . "\n";
echo "Session状态: " . (session_status() === PHP_SESSION_ACTIVE ? "已激活" : "未激活") . "\n";

// 检查必要的PHP扩展
$required_extensions = ['pdo', 'pdo_mysql', 'session', 'json', 'mbstring'];
echo "<h3>PHP扩展检查</h3>\n";
foreach ($required_extensions as $ext) {
    $status = extension_loaded($ext) ? "✓ 已安装" : "✗ 未安装";
    echo "$ext: $status\n";
}

// 2. 配置文件检查
echo "<h2>2. 配置文件检查</h2>\n";

$config_files = [
    '.env' => '环境配置文件',
    'config/app.php' => '应用配置文件',
    'config/database.php' => '数据库配置文件',
    'config/session.php' => 'Session配置文件',
    'config/middleware.php' => '中间件配置文件',
    'route/app.php' => '路由配置文件'
];

foreach ($config_files as $file => $desc) {
    $path = __DIR__ . '/' . $file;
    $status = file_exists($path) ? "✓ 存在" : "✗ 不存在";
    echo "$desc ($file): $status\n";
    if (file_exists($path)) {
        echo "  文件大小: " . filesize($path) . " 字节\n";
        echo "  最后修改: " . date('Y-m-d H:i:s', filemtime($path)) . "\n";
    }
}

// 3. 数据库连接测试
echo "<h2>3. 数据库连接测试</h2>\n";

try {
    // 读取数据库配置
    $env_content = file_get_contents(__DIR__ . '/.env');
    $db_config = [];
    
    // 解析.env文件
    $lines = explode("\n", $env_content);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && !empty(trim($line))) {
            if (strpos($line, 'DATABASE.') !== false) {
                $parts = explode('=', $line, 2);
                $key = str_replace('DATABASE.', '', trim($parts[0]));
                $value = trim($parts[1]);
                $db_config[strtolower($key)] = $value;
            }
        }
    }
    
    echo "数据库配置:\n";
    echo "  类型: " . ($db_config['type'] ?? '未知') . "\n";
    echo "  主机: " . ($db_config['hostname'] ?? '未知') . "\n";
    echo "  数据库: " . ($db_config['database'] ?? '未知') . "\n";
    echo "  用户名: " . ($db_config['username'] ?? '未知') . "\n";
    echo "  端口: " . ($db_config['hostport'] ?? '未知') . "\n";
    
    // 尝试连接数据库
    $dsn = "mysql:host={$db_config['hostname']};port={$db_config['hostport']};dbname={$db_config['database']};charset={$db_config['charset']}";
    $pdo = new PDO($dsn, $db_config['username'], $db_config['password']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✓ 数据库连接成功\n";
    
    // 检查必要的表
    $required_tables = ['users', 'certificates', 'ships'];
    echo "<h3>数据库表检查</h3>\n";
    foreach ($required_tables as $table) {
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            $exists = $stmt->rowCount() > 0;
            $status = $exists ? "✓ 存在" : "✗ 不存在";
            echo "$table: $status\n";
            if ($exists) {
                $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
                $count = $stmt->fetchColumn();
                echo "  记录数: $count\n";
            }
        } catch (Exception $e) {
            echo "$table: ✗ 检查失败 - " . $e->getMessage() . "\n";
        }
    }
    
    // 检查管理员账户
    echo "<h3>管理员账户检查</h3>\n";
    $stmt = $pdo->query("SELECT id, username, real_name, role, status FROM users WHERE role = 'admin' LIMIT 5");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($admins) > 0) {
        echo "找到 " . count($admins) . " 个管理员账户:\n";
        foreach ($admins as $admin) {
            $status_text = $admin['status'] == 1 ? "正常" : "禁用";
            echo "  ID: {$admin['id']}, 用户名: {$admin['username']}, 姓名: {$admin['real_name']}, 状态: $status_text\n";
        }
    } else {
        echo "✗ 未找到管理员账户\n";
    }
    
} catch (Exception $e) {
    echo "✗ 数据库连接失败: " . $e->getMessage() . "\n";
}

// 4. Session功能测试
echo "<h2>4. Session功能测试</h2>\n";

// 启动Session
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

echo "Session ID: " . session_id() . "\n";
echo "Session状态: " . (session_status() === PHP_SESSION_ACTIVE ? "已激活" : "未激活") . "\n";
echo "Session保存路径: " . session_save_path() . "\n";

// 测试Session写入
$_SESSION['test_key'] = 'test_value_' . time();
echo "Session写入测试: ✓ 成功\n";

// 测试Session读取
$test_value = $_SESSION['test_key'] ?? '';
echo "Session读取测试: " . ($test_value ? "✓ 成功 (值: $test_value)" : "✗ 失败") . "\n";

// 5. 认证流程模拟测试
echo "<h2>5. 认证流程模拟测试</h2>\n";

// 模拟登录流程
echo "<h3>模拟登录流程</h3>\n";

try {
    // 读取数据库配置
    $env_content = file_get_contents(__DIR__ . '/.env');
    $db_config = [];
    $lines = explode("\n", $env_content);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && !empty(trim($line))) {
            if (strpos($line, 'DATABASE.') !== false) {
                $parts = explode('=', $line, 2);
                $key = str_replace('DATABASE.', '', trim($parts[0]));
                $value = trim($parts[1]);
                $db_config[strtolower($key)] = $value;
            }
        }
    }
    
    $dsn = "mysql:host={$db_config['hostname']};port={$db_config['hostport']};dbname={$db_config['database']};charset={$db_config['charset']}";
    $pdo = new PDO($dsn, $db_config['username'], $db_config['password']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 获取第一个管理员账户进行测试
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'admin' AND status = 1 LIMIT 1");
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "使用管理员账户进行测试: {$admin['username']}\n";
        
        // 模拟登录成功后的Session设置
        $_SESSION['user'] = [
            'id' => $admin['id'],
            'username' => $admin['username'],
            'real_name' => $admin['real_name'],
            'email' => $admin['email'],
            'role' => $admin['role'],
            'status' => $admin['status']
        ];
        
        echo "✓ 模拟登录成功，Session已设置\n";
        
        // 检查Session是否正确设置
        $session_user = $_SESSION['user'] ?? null;
        if ($session_user) {
            echo "Session用户信息:\n";
            echo "  ID: {$session_user['id']}\n";
            echo "  用户名: {$session_user['username']}\n";
            echo "  角色: {$session_user['role']}\n";
            echo "  状态: {$session_user['status']}\n";
            
            // 模拟中间件检查
            echo "<h3>模拟中间件检查</h3>\n";
            
            // AuthMiddleware检查
            $has_user = isset($_SESSION['user']);
            $user_status = $session_user['status'] ?? 0;
            
            echo "AuthMiddleware检查:\n";
            echo "  用户已登录: " . ($has_user ? "✓ 是" : "✗ 否") . "\n";
            echo "  用户状态正常: " . ($user_status == 1 ? "✓ 是" : "✗ 否") . "\n";
            echo "  AuthMiddleware结果: " . ($has_user && $user_status == 1 ? "✓ 通过" : "✗ 拦绝") . "\n";
            
            // AdminMiddleware检查
            $user_role = $session_user['role'] ?? '';
            $is_admin = $user_role === 'admin';
            
            echo "AdminMiddleware检查:\n";
            echo "  用户是管理员: " . ($is_admin ? "✓ 是" : "✗ 否") . "\n";
            echo "  AdminMiddleware结果: " . ($is_admin ? "✓ 通过" : "✗ 拦绝") . "\n";
            
        } else {
            echo "✗ Session用户信息获取失败\n";
        }
        
    } else {
        echo "✗ 未找到可用的管理员账户进行测试\n";
    }
    
} catch (Exception $e) {
    echo "✗ 认证流程测试失败: " . $e->getMessage() . "\n";
}

// 6. 文件权限检查
echo "<h2>6. 文件权限检查</h2>\n";

$directories = [
    'runtime' => '运行时目录',
    'runtime/session' => 'Session存储目录',
    'runtime/log' => '日志目录',
    'runtime/cache' => '缓存目录',
    'public/uploads' => '上传文件目录'
];

foreach ($directories as $dir => $desc) {
    $path = __DIR__ . '/' . $dir;
    if (is_dir($path)) {
        $writable = is_writable($path);
        $status = $writable ? "✓ 可写" : "✗ 不可写";
        echo "$desc ($dir): $status\n";
    } else {
        echo "$desc ($dir): ✗ 目录不存在\n";
    }
}

// 7. 错误日志检查
echo "<h2>7. 错误日志检查</h2>\n";

$log_files = [
    'runtime/log/error.log' => '错误日志',
    'runtime/log/sql.log' => 'SQL日志'
];

foreach ($log_files as $file => $desc) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        $size = filesize($path);
        $modified = date('Y-m-d H:i:s', filemtime($path));
        echo "$desc ($file): ✓ 存在 (大小: $size 字节, 修改时间: $modified)\n";
        
        // 读取最后几行
        if ($size > 0) {
            $content = file_get_contents($path);
            $lines = explode("\n", $content);
            $last_lines = array_slice($lines, -5);
            echo "  最后5行日志:\n";
            foreach ($last_lines as $line) {
                if (!empty(trim($line))) {
                    echo "    $line\n";
                }
            }
        }
    } else {
        echo "$desc ($file): ✗ 不存在\n";
    }
}

// 8. 总结和建议
echo "<h2>8. 诊断总结和建议</h2>\n";

echo "<h3>可能的问题点</h3>\n";
echo "1. Session配置问题 - 检查Session保存路径和权限\n";
echo "2. 中间件执行顺序问题 - 检查中间件配置\n";
echo "3. 数据库连接问题 - 检查数据库配置和连接\n";
echo "4. 用户状态问题 - 检查用户账户状态\n";
echo "5. 文件权限问题 - 检查runtime目录权限\n";

echo "<h3>建议的修复步骤</h3>\n";
echo "1. 确保Session正常工作\n";
echo "2. 检查中间件配置和执行顺序\n";
echo "3. 验证数据库连接和用户数据\n";
echo "4. 检查文件权限\n";
echo "5. 创建详细的认证流程调试工具\n";

echo "<h3>下一步操作</h3>\n";
echo "1. 运行认证流程详细调试工具\n";
echo "2. 检查实际登录流程\n";
echo "3. 分析中间件执行过程\n";
echo "4. 根据具体问题实施修复方案\n";

echo "<p>诊断完成时间: " . date('Y-m-d H:i:s') . "</p>\n";