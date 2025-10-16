<?php
// 初始化数据库
echo "初始化数据库...\n";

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
    
    echo "连接到MySQL服务器...\n";
    
    try {
        // 先连接到MySQL服务器（不指定数据库）
        $dsn = "mysql:host=$hostname;port=$hostport;charset=$charset";
        $pdo = new PDO($dsn, $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        echo "MySQL服务器连接成功!\n";
        
        // 创建数据库
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo "数据库 '$database' 创建成功!\n";
        
        // 选择数据库
        $pdo->exec("USE `$database`");
        
        // 读取并执行数据库结构文件
        if (file_exists('database/structure.sql')) {
            echo "导入数据库结构...\n";
            $sql = file_get_contents('database/structure.sql');
            $pdo->exec($sql);
            echo "数据库结构导入成功!\n";
        } else {
            echo "警告: database/structure.sql 文件不存在\n";
        }
        
        // 读取并执行初始数据文件
        if (file_exists('database/init_data.sql')) {
            echo "导入初始数据...\n";
            $sql = file_get_contents('database/init_data.sql');
            $pdo->exec($sql);
            echo "初始数据导入成功!\n";
        } else {
            echo "警告: database/init_data.sql 文件不存在\n";
        }
        
        // 检查表是否创建成功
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
            
            // 显示管理员账户
            $stmt = $pdo->query("SELECT username, real_name, role FROM users WHERE role = 'admin'");
            $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo "管理员账户:\n";
            foreach ($admins as $admin) {
                echo "- 用户名: {$admin['username']}, 姓名: {$admin['real_name']}, 角色: {$admin['role']}\n";
            }
        }
        
        echo "数据库初始化完成!\n";
        
    } catch (PDOException $e) {
        echo "数据库操作失败: " . $e->getMessage() . "\n";
    }
} else {
    echo ".env文件不存在\n";
}