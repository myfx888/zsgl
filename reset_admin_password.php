<?php
// 重置管理员密码
try {
    $pdo = new PDO('mysql:host=10.0.0.145;port=3306;dbname=ship_certificate_system;charset=utf8mb4', 'root', 'root');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 新密码
    $new_password = 'admin123';
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    // 更新管理员密码
    $stmt = $pdo->prepare("UPDATE users SET password = ?, update_time = NOW() WHERE username = 'admin'");
    $stmt->execute([$hashed_password]);
    
    echo "管理员密码已重置！\n";
    echo "用户名: admin\n";
    echo "密码: admin123\n";
    echo "请使用此账户登录系统。\n";
    
} catch (PDOException $e) {
    echo "错误：" . $e->getMessage() . "\n";
}
?>