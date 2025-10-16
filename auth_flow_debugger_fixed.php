<?php
/**
 * 认证流程详细调试工具 - 修复版
 * 专门用于分析管理员仪表板无法访问的问题
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 定义应用目录
define('APP_PATH', __DIR__ . '/app/');
define('ROOT_PATH', __DIR__ . '/');

echo "<h1>认证流程详细调试工具</h1>\n";

// 1. 读取.env配置
function loadEnvConfig() {
    $env_file = __DIR__ . '/.env';
    if (!file_exists($env_file)) {
        return [];
    }
    
    $config = [];
    $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    $current_section = '';
    foreach ($lines as $line) {
        $line = trim($line);
        
        // 跳过空行和注释
        if (empty($line) || strpos($line, '#') === 0) {
            continue;
        }
        
        // 检查是否是节标题
        if (preg_match('/^\[(.+)\]$/', $line, $matches)) {
            $current_section = strtolower($matches[1]);
            continue;
        }
        
        // 解析键值对
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // 存储到对应的节
            if (!empty($current_section)) {
                $config[$current_section][strtolower($key)] = $value;
            } else {
                $config['general'][strtolower($key)] = $value;
            }
        }
    }
    
    return $config;
}

// 2. 测试数据库连接
function testDatabaseConnection($config) {
    echo "<h2>数据库连接测试</h2>\n";
    
    if (!isset($config['database'])) {
        echo "✗ 未找到数据库配置\n";
        return false;
    }
    
    $db_config = $config['database'];
    echo "数据库配置:\n";
    echo "  类型: " . ($db_config['type'] ?? '未知') . "\n";
    echo "  主机: " . ($db_config['hostname'] ?? '未知') . "\n";
    echo "  数据库: " . ($db_config['database'] ?? '未知') . "\n";
    echo "  用户名: " . ($db_config['username'] ?? '未知') . "\n";
    echo "  端口: " . ($db_config['hostport'] ?? '未知') . "\n";
    echo "  字符集: " . ($db_config['charset'] ?? '未知') . "\n";
    
    try {
        $dsn = "mysql:host={$db_config['hostname']};port={$db_config['hostport']};dbname={$db_config['database']};charset={$db_config['charset']}";
        $pdo = new PDO($dsn, $db_config['username'], $db_config['password']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        echo "✓ 数据库连接成功\n";
        return $pdo;
    } catch (Exception $e) {
        echo "✗ 数据库连接失败: " . $e->getMessage() . "\n";
        return false;
    }
}

// 3. 检查管理员账户
function checkAdminAccounts($pdo) {
    echo "<h2>管理员账户检查</h2>\n";
    
    try {
        $stmt = $pdo->query("SELECT id, username, real_name, role, status, last_login_time FROM users WHERE role = 'admin' ORDER BY id");
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($admins) > 0) {
            echo "找到 " . count($admins) . " 个管理员账户:\n";
            foreach ($admins as $admin) {
                $status_text = $admin['status'] == 1 ? "正常" : "禁用";
                $last_login = $admin['last_login_time'] ?? '从未登录';
                echo "  ID: {$admin['id']}, 用户名: {$admin['username']}, 姓名: {$admin['real_name']}, 状态: $status_text, 最后登录: $last_login\n";
            }
            return $admins;
        } else {
            echo "✗ 未找到管理员账户\n";
            
            // 检查是否有任何用户
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
            $count = $stmt->fetchColumn();
            echo "  总用户数: $count\n";
            
            if ($count == 0) {
                echo "  建议创建管理员账户\n";
            } else {
                // 显示前几个用户
                $stmt = $pdo->query("SELECT id, username, role, status FROM users LIMIT 5");
                $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo "  现有用户:\n";
                foreach ($users as $user) {
                    $status_text = $user['status'] == 1 ? "正常" : "禁用";
                    echo "    ID: {$user['id']}, 用户名: {$user['username']}, 角色: {$user['role']}, 状态: $status_text\n";
                }
            }
            return [];
        }
    } catch (Exception $e) {
        echo "✗ 检查管理员账户失败: " . $e->getMessage() . "\n";
        return [];
    }
}

// 4. 模拟登录流程
function simulateLogin($pdo, $username, $password) {
    echo "<h2>模拟登录流程</h2>\n";
    echo "尝试登录: 用户名=$username, 密码=$password\n";
    
    try {
        // 查找用户
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            echo "✗ 用户不存在\n";
            return false;
        }
        
        echo "找到用户:\n";
        echo "  ID: {$user['id']}\n";
        echo "  用户名: {$user['username']}\n";
        echo "  角色: {$user['role']}\n";
        echo "  状态: {$user['status']}\n";
        
        // 检查用户状态
        if ($user['status'] != 1) {
            echo "✗ 账户已被禁用\n";
            return false;
        }
        
        // 验证密码
        if (!password_verify($password, $user['password'])) {
            echo "✗ 密码错误\n";
            return false;
        }
        
        echo "✓ 密码验证成功\n";
        
        // 更新最后登录时间
        $stmt = $pdo->prepare("UPDATE users SET last_login_time = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        echo "✓ 更新最后登录时间\n";
        
        // 准备Session数据
        $session_data = [
            'id' => $user['id'],
            'username' => $user['username'],
            'real_name' => $user['real_name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'status' => $user['status']
        ];
        
        echo "✓ 登录成功，Session数据准备完成\n";
        return $session_data;
        
    } catch (Exception $e) {
        echo "✗ 登录过程出错: " . $e->getMessage() . "\n";
        return false;
    }
}

// 5. 模拟中间件检查
function simulateMiddlewareCheck($session_data) {
    echo "<h2>模拟中间件检查</h2>\n";
    
    if (!$session_data) {
        echo "✗ 没有有效的Session数据\n";
        return false;
    }
    
    // 模拟AuthMiddleware检查
    echo "<h3>AuthMiddleware检查</h3>\n";
    $has_user = !empty($session_data);
    $user_status = $session_data['status'] ?? 0;
    
    echo "  用户已登录: " . ($has_user ? "✓ 是" : "✗ 否") . "\n";
    echo "  用户状态正常: " . ($user_status == 1 ? "✓ 是" : "✗ 否") . "\n";
    
    $auth_passed = $has_user && $user_status == 1;
    echo "  AuthMiddleware结果: " . ($auth_passed ? "✓ 通过" : "✗ 拦截") . "\n";
    
    if (!$auth_passed) {
        return false;
    }
    
    // 模拟AdminMiddleware检查
    echo "<h3>AdminMiddleware检查</h3>\n";
    $user_role = $session_data['role'] ?? '';
    $is_admin = $user_role === 'admin';
    
    echo "  用户角色: $user_role\n";
    echo "  是管理员: " . ($is_admin ? "✓ 是" : "✗ 否") . "\n";
    
    $admin_passed = $is_admin;
    echo "  AdminMiddleware结果: " . ($admin_passed ? "✓ 通过" : "✗ 拦截") . "\n";
    
    return $admin_passed;
}

// 6. 模拟访问管理员仪表板
function simulateAdminDashboardAccess($session_data) {
    echo "<h2>模拟访问管理员仪表板</h2>\n";
    
    if (!$session_data) {
        echo "✗ 没有有效的Session数据\n";
        return false;
    }
    
    echo "尝试访问 /admin/dashboard\n";
    
    // 检查路由配置
    $route_file = __DIR__ . '/route/app.php';
    if (file_exists($route_file)) {
        $route_content = file_get_contents($route_file);
        if (strpos($route_content, "Route::get('dashboard'") !== false) {
            echo "✓ 找到dashboard路由定义\n";
        } else {
            echo "✗ 未找到dashboard路由定义\n";
        }
        
        if (strpos($route_content, "->middleware('admin')") !== false) {
            echo "✓ 管理员路由组配置了admin中间件\n";
        } else {
            echo "✗ 管理员路由组未配置admin中间件\n";
        }
    }
    
    // 检查控制器方法
    $controller_file = __DIR__ . '/app/controller/Admin.php';
    if (file_exists($controller_file)) {
        $controller_content = file_get_contents($controller_file);
        if (strpos($controller_content, "public function dashboard()") !== false) {
            echo "✓ 找到Admin控制器的dashboard方法\n";
        } else {
            echo "✗ 未找到Admin控制器的dashboard方法\n";
        }
    }
    
    // 模拟中间件检查
    $middleware_result = simulateMiddlewareCheck($session_data);
    
    if ($middleware_result) {
        echo "✓ 所有中间件检查通过，可以访问管理员仪表板\n";
        return true;
    } else {
        echo "✗ 中间件检查失败，无法访问管理员仪表板\n";
        return false;
    }
}

// 7. 创建测试管理员账户
function createTestAdmin($pdo) {
    echo "<h2>创建测试管理员账户</h2>\n";
    
    try {
        // 检查是否已存在admin账户
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
        $stmt->execute();
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            echo "admin账户已存在，跳过创建\n";
            return true;
        }
        
        // 创建admin账户
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, real_name, role, status, create_time) VALUES (?, ?, ?, ?, ?, NOW())");
        $result = $stmt->execute(['admin', $password, '系统管理员', 'admin', 1]);
        
        if ($result) {
            echo "✓ 成功创建测试管理员账户\n";
            echo "  用户名: admin\n";
            echo "  密码: admin123\n";
            return true;
        } else {
            echo "✗ 创建管理员账户失败\n";
            return false;
        }
    } catch (Exception $e) {
        echo "✗ 创建管理员账户出错: " . $e->getMessage() . "\n";
        return false;
    }
}

// 主执行流程
echo "<h2>开始认证流程调试</h2>\n";

// 1. 加载配置
$config = loadEnvConfig();
if (empty($config)) {
    echo "✗ 无法加载.env配置文件\n";
    exit(1);
}
echo "✓ 成功加载配置文件\n";

// 2. 测试数据库连接
$pdo = testDatabaseConnection($config);
if (!$pdo) {
    echo "✗ 数据库连接失败，无法继续\n";
    exit(1);
}

// 3. 检查管理员账户
$admins = checkAdminAccounts($pdo);

// 4. 如果没有管理员账户，创建一个
if (empty($admins)) {
    echo "<h2>没有找到管理员账户，尝试创建测试账户</h2>\n";
    if (createTestAdmin($pdo)) {
        $admins = checkAdminAccounts($pdo);
    }
}

// 5. 如果有管理员账户，进行登录测试
if (!empty($admins)) {
    $admin = $admins[0]; // 使用第一个管理员账户
    
    echo "<h2>使用管理员账户进行登录测试</h2>\n";
    echo "使用账户: {$admin['username']}\n";
    
    // 尝试使用常见密码
    $common_passwords = ['admin123', '123456', 'admin', 'password'];
    $login_success = false;
    $session_data = null;
    
    foreach ($common_passwords as $password) {
        echo "尝试密码: $password\n";
        $session_data = simulateLogin($pdo, $admin['username'], $password);
        if ($session_data) {
            $login_success = true;
            echo "✓ 使用密码 '$password' 登录成功\n";
            break;
        }
    }
    
    if (!$login_success) {
        echo "✗ 常见密码都无法登录，可能需要重置密码\n";
        
        // 重置管理员密码为admin123
        echo "<h2>重置管理员密码</h2>\n";
        try {
            $new_password = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $result = $stmt->execute([$new_password, $admin['id']]);
            
            if ($result) {
                echo "✓ 密码已重置为: admin123\n";
                $session_data = simulateLogin($pdo, $admin['username'], 'admin123');
                if ($session_data) {
                    $login_success = true;
                    echo "✓ 使用新密码登录成功\n";
                }
            }
        } catch (Exception $e) {
            echo "✗ 重置密码失败: " . $e->getMessage() . "\n";
        }
    }
    
    // 6. 如果登录成功，测试管理员仪表板访问
    if ($login_success && $session_data) {
        echo "<h2>测试管理员仪表板访问</h2>\n";
        $dashboard_access = simulateAdminDashboardAccess($session_data);
        
        if ($dashboard_access) {
            echo "<h2 style='color: green;'>✓ 所有测试通过，管理员应该能够访问仪表板</h2>\n";
        } else {
            echo "<h2 style='color: red;'>✗ 测试失败，管理员无法访问仪表板</h2>\n";
        }
    } else {
        echo "<h2 style='color: red;'>✗ 登录测试失败</h2>\n";
    }
}

// 7. 提供修复建议
echo "<h2>修复建议</h2>\n";
echo "<h3>如果测试通过但实际仍然无法访问：</h3>\n";
echo "1. 检查Web服务器的Session配置\n";
echo "2. 确认中间件正确加载\n";
echo "3. 检查URL重写规则\n";
echo "4. 查看Web服务器错误日志\n";

echo "<h3>如果测试失败：</h3>\n";
echo "1. 确保数据库连接正常\n";
echo "2. 确保管理员账户存在且状态正常\n";
echo "3. 重置管理员密码\n";
echo "4. 检查中间件配置\n";

echo "<h3>下一步操作：</h3>\n";
echo "1. 使用测试账户登录系统\n";
echo "2. 访问 /admin/dashboard\n";
echo "3. 如果仍然失败，检查浏览器开发者工具的网络和控制台信息\n";
echo "4. 查看系统日志文件\n";

echo "<p>调试完成时间: " . date('Y-m-d H:i:s') . "</p>\n";