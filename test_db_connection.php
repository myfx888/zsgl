<?php
// 测试数据库连接
try {
    // 数据库配置
    $hostname = '10.0.0.145';
    $database = 'ship_certificate_system';
    $username = 'root';
    $password = 'root';
    $port = 3306;
    
    // 创建连接
    $dsn = "mysql:host=$hostname;port=$port;dbname=$database;charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "数据库连接成功！\n";
    
    // 检查users表是否存在
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "users表存在\n";
        
        // 检查表结构
        $stmt = $pdo->query("DESCRIBE users");
        echo "users表结构：\n";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "- {$row['Field']} ({$row['Type']})\n";
        }
        
        // 检查是否有数据
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "users表中有 {$count} 条记录\n";
        
    } else {
        echo "users表不存在！\n";
    }
    
} catch (PDOException $e) {
    echo "数据库连接失败：" . $e->getMessage() . "\n";
}
?>