<?php
// 检查管理员账户
try {
    $pdo = new PDO('mysql:host=10.0.0.145;port=3306;dbname=ship_certificate_system;charset=utf8mb4', 'root', 'root');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== 管理员账户信息 ===\n";
    $stmt = $pdo->query("SELECT id, username, real_name, email, role, status, create_time FROM users WHERE role = 'admin'");
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "ID: {$row['id']}\n";
        echo "用户名: {$row['username']}\n";
        echo "真实姓名: {$row['real_name']}\n";
        echo "邮箱: {$row['email']}\n";
        echo "角色: {$row['role']}\n";
        echo "状态: " . ($row['status'] == 1 ? '正常' : '禁用') . "\n";
        echo "创建时间: {$row['create_time']}\n";
        echo "------------------------\n";
    }
    
    echo "\n=== 所有用户账户 ===\n";
    $stmt = $pdo->query("SELECT username, role, status FROM users ORDER BY id");
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "用户名: {$row['username']}, 角色: {$row['role']}, 状态: " . ($row['status'] == 1 ? '正常' : '禁用') . "\n";
    }
    
} catch (PDOException $e) {
    echo "错误：" . $e->getMessage() . "\n";
}
?>