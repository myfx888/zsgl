<?php
// 简单的数据库连接测试
echo "测试数据库连接...\n";

// 从.env文件读取配置
if (file_exists('.env')) {
    $env = parse_ini_file('.env', true);
    
    // 获取数据库配置
    $hostname = $env['DATABASE']['HOSTNAME'] ?? '127.0.0.1';
    $database = $env['DATABASE']['DATABASE'] ?? '';
    $username = $env['DATABASE']['USERNAME'] ?? 'root';
    $password = $env['DATABASE']['PASSWORD'] ?? '';
    $hostport = $env['DATABASE']['HOSTPORT'] ?? '3306';
    $charset = $env['DATABASE']['CHARSET'] ?? 'utf8mb4';
    
    echo "数据库配置:\n";
    echo "主机: $hostname\n";
    echo "端口: $hostport\n";
    echo "数据库: $database\n";
    echo "用户名: $username\n";
    
    // 尝试连接数据库
    try {
        $dsn = "mysql:host=$hostname;port=$hostport;dbname=$database;charset=$charset";
        $pdo = new PDO($dsn, $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        echo "数据库连接成功!\n";
        
        // 检查表是否存在
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "数据库表:\n";
        foreach ($tables as $table) {
            echo "- $table\n";
        }
        
        // 检查用户表
        if (in_array('users', $tables)) {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "用户表记录数: " . $result['count'] . "\n";
        }
        
    } catch (PDOException $e) {
        echo "数据库连接失败: " . $e->getMessage() . "\n";
    }
} else {
    echo ".env文件不存在\n";
}