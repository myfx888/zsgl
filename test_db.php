<?php
// 测试数据库连接
require 'vendor/autoload.php';

// 加载环境变量
if (file_exists('.env')) {
    $env = parse_ini_file('.env', true);
    foreach ($env as $key => $value) {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $_ENV[strtoupper($key) . '_' . strtoupper($k)] = $v;
            }
        } else {
            $_ENV[strtoupper($key)] = $value;
        }
    }
}

// 加载数据库配置
$config = include 'config/database.php';
echo "数据库配置加载成功\n";

// 获取MySQL配置
$mysqlConfig = $config['connections']['mysql'];
echo "MySQL配置:\n";
echo "主机: " . $mysqlConfig['hostname'] . "\n";
echo "端口: " . $mysqlConfig['hostport'] . "\n";
echo "数据库: " . $mysqlConfig['database'] . "\n";
echo "用户名: " . $mysqlConfig['username'] . "\n";

// 尝试连接数据库
try {
    $dsn = "mysql:host={$mysqlConfig['hostname']};port={$mysqlConfig['hostport']};dbname={$mysqlConfig['database']};charset={$mysqlConfig['charset']}";
    $pdo = new PDO($dsn, $mysqlConfig['username'], $mysqlConfig['password']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "数据库连接成功!\n";
    
    // 检查表是否存在
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "数据库表:\n";
    foreach ($tables as $table) {
        echo "- $table\n";
    }
    
} catch (PDOException $e) {
    echo "数据库连接失败: " . $e->getMessage() . "\n";
}