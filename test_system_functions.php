<?php
// 测试系统核心功能
echo "=== 船舶证书管理系统功能测试 ===\n\n";

// 测试数据库连接
echo "1. 测试数据库连接...\n";
if (file_exists('.env')) {
    $env = parse_ini_file('.env', true);
    $hostname = $env['DATABASE']['HOSTNAME'] ?? '127.0.0.1';
    $database = $env['DATABASE']['DATABASE'] ?? '';
    $username = $env['DATABASE']['USERNAME'] ?? 'root';
    $password = $env['DATABASE']['PASSWORD'] ?? '';
    $hostport = $env['DATABASE']['HOSTPORT'] ?? '3306';
    $charset = $env['DATABASE']['CHARSET'] ?? 'utf8mb4';
    
    try {
        $dsn = "mysql:host=$hostname;port=$hostport;dbname=$database;charset=$charset";
        $pdo = new PDO($dsn, $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        echo "✓ 数据库连接成功\n";
        
        // 测试用户表
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "✓ 用户表记录数: " . $result['count'] . "\n";
        
        // 测试证书表
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM certificates");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "✓ 证书表记录数: " . $result['count'] . "\n";
        
        // 测试船舶表
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM ships");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "✓ 船舶表记录数: " . $result['count'] . "\n";
        
        // 测试证书类型表
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM certificate_types");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "✓ 证书类型表记录数: " . $result['count'] . "\n";
        
    } catch (PDOException $e) {
        echo "✗ 数据库连接失败: " . $e->getMessage() . "\n";
    }
} else {
    echo "✗ .env文件不存在\n";
}

echo "\n2. 测试文件结构...\n";
$requiredFiles = [
    'app/controller/Index.php',
    'app/controller/Auth.php',
    'app/controller/Admin.php',
    'app/controller/Certificate.php',
    'app/model/User.php',
    'app/model/Certificate.php',
    'app/view/index.html',
    'app/view/auth/login.html',
    'app/view/admin/dashboard.html',
    'public/index.php',
    'config/app.php',
    'config/database.php',
    'route/app.php'
];

foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "✓ $file\n";
    } else {
        echo "✗ $file (缺失)\n";
    }
}

echo "\n3. 测试目录权限...\n";
$requiredDirs = [
    'public',
    'app/view',
    'app/controller',
    'app/model',
    'runtime',
    'public/uploads'
];

foreach ($requiredDirs as $dir) {
    if (is_dir($dir)) {
        echo "✓ $dir 目录存在\n";
        if (is_writable($dir)) {
            echo "  - 可写\n";
        } else {
            echo "  - 不可写\n";
        }
    } else {
        echo "✗ $dir 目录不存在\n";
        // 尝试创建目录
        if (mkdir($dir, 0755, true)) {
            echo "  - 已创建\n";
        }
    }
}

echo "\n4. 测试管理员账户...\n";
if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT username, real_name, role FROM users WHERE role = 'admin'");
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (count($admins) > 0) {
            echo "✓ 管理员账户存在:\n";
            foreach ($admins as $admin) {
                echo "  - 用户名: {$admin['username']}, 姓名: {$admin['real_name']}, 角色: {$admin['role']}\n";
            }
        } else {
            echo "✗ 没有管理员账户\n";
        }
    } catch (PDOException $e) {
        echo "✗ 查询管理员账户失败: " . $e->getMessage() . "\n";
    }
}

echo "\n5. 测试PHP扩展...\n";
$requiredExtensions = ['pdo', 'pdo_mysql', 'json', 'mbstring'];
foreach ($requiredExtensions as $ext) {
    if (extension_loaded($ext)) {
        echo "✓ $ext 扩展已加载\n";
    } else {
        echo "✗ $ext 扩展未加载\n";
    }
}

echo "\n6. 测试配置文件...\n";
if (file_exists('.env')) {
    echo "✓ .env 文件存在\n";
    $env = parse_ini_file('.env', true);
    if (isset($env['DATABASE'])) {
        echo "✓ 数据库配置存在\n";
    } else {
        echo "✗ 数据库配置缺失\n";
    }
} else {
    echo "✗ .env 文件不存在\n";
}

echo "\n=== 测试完成 ===\n";
echo "注意: 由于PHP版本兼容性问题，框架无法正常启动。\n";
echo "建议: 使用PHP 7.4或8.0版本，或者更新ThinkPHP框架到兼容PHP 8.1+的版本。\n";