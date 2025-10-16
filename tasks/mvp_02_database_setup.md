# MVP-02: 核心数据库表结构创建

## 任务概述

创建船舶证书管理系统MVP版本所需的核心数据库表结构，包括用户表、证书表等基础表，并插入初始数据。

## 前置条件

- 已完成MVP-01：项目基础环境搭建
- MySQL服务已启动并可正常连接
- 数据库连接配置正确

## 具体步骤

### 1. 创建数据库

#### 1.1 连接MySQL
```bash
mysql -u root -p
```

#### 1.2 创建数据库
```sql
CREATE DATABASE ship_certificate_mvp DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci;
SHOW DATABASES;
USE ship_certificate_mvp;
```

### 2. 创建核心数据表

#### 2.1 创建用户表（users）
```sql
-- 用户表
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '用户ID',
  `username` varchar(50) NOT NULL COMMENT '用户名',
  `password` varchar(255) NOT NULL COMMENT '密码',
  `real_name` varchar(50) NOT NULL COMMENT '真实姓名',
  `email` varchar(100) DEFAULT NULL COMMENT '邮箱',
  `phone` varchar(20) DEFAULT NULL COMMENT '手机号',
  `role` varchar(20) NOT NULL DEFAULT 'user' COMMENT '角色：admin-管理员，user-普通用户',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-正常，0-禁用',
  `avatar` varchar(255) DEFAULT NULL COMMENT '头像路径',
  `last_login_time` datetime DEFAULT NULL COMMENT '最后登录时间',
  `last_login_ip` varchar(50) DEFAULT NULL COMMENT '最后登录IP',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_username` (`username`),
  KEY `idx_email` (`email`),
  KEY `idx_role` (`role`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户表';
```

#### 2.2 创建证书表（certificates）
```sql
-- 证书表
CREATE TABLE `certificates` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '证书ID',
  `certificate_name` varchar(200) NOT NULL COMMENT '证书名称',
  `certificate_no` varchar(100) NOT NULL COMMENT '证书编号',
  `certificate_type` varchar(100) NOT NULL COMMENT '证书类型',
  `issue_date` date DEFAULT NULL COMMENT '发证日期',
  `expire_date` date DEFAULT NULL COMMENT '到期日期',
  `issue_authority` varchar(100) DEFAULT NULL COMMENT '发证机关',
  `certificate_file` varchar(255) DEFAULT NULL COMMENT '证书文件路径',
  `file_size` int(11) DEFAULT NULL COMMENT '文件大小（字节）',
  `file_type` varchar(50) DEFAULT NULL COMMENT '文件类型',
  `user_id` int(11) NOT NULL COMMENT '所属用户ID',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-有效，2-已过期，3-已归档',
  `remark` text COMMENT '备注',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_certificate_no` (`certificate_no`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_certificate_type` (`certificate_type`),
  KEY `idx_status` (`status`),
  KEY `idx_expire_date` (`expire_date`),
  CONSTRAINT `fk_certificates_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='证书表';
```

#### 2.3 创建系统配置表（system_config）
```sql
-- 系统配置表
CREATE TABLE `system_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '配置ID',
  `config_key` varchar(100) NOT NULL COMMENT '配置键',
  `config_value` text COMMENT '配置值',
  `config_type` varchar(20) NOT NULL DEFAULT 'string' COMMENT '配置类型：string-字符串，int-整数，bool-布尔值，json-JSON',
  `config_desc` varchar(200) DEFAULT NULL COMMENT '配置描述',
  `is_system` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否系统配置：1-是，0-否',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_config_key` (`config_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统配置表';
```

#### 2.4 创建操作日志表（operation_logs）
```sql
-- 操作日志表
CREATE TABLE `operation_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '日志ID',
  `user_id` int(11) DEFAULT NULL COMMENT '用户ID',
  `username` varchar(50) DEFAULT NULL COMMENT '用户名',
  `action` varchar(100) NOT NULL COMMENT '操作类型',
  `module` varchar(50) NOT NULL COMMENT '操作模块',
  `description` varchar(500) DEFAULT NULL COMMENT '操作描述',
  `ip_address` varchar(50) DEFAULT NULL COMMENT 'IP地址',
  `user_agent` varchar(500) DEFAULT NULL COMMENT '用户代理',
  `request_data` text COMMENT '请求数据',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_module` (`module`),
  KEY `idx_create_time` (`create_time`),
  CONSTRAINT `fk_operation_logs_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='操作日志表';
```

### 3. 插入初始数据

#### 3.1 插入默认管理员用户
```sql
-- 插入默认管理员用户（密码：admin123）
INSERT INTO `users` (`username`, `password`, `real_name`, `email`, `role`, `status`) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '系统管理员', 'admin@example.com', 'admin', 1);
```

#### 3.2 插入系统配置数据
```sql
-- 插入系统配置
INSERT INTO `system_config` (`config_key`, `config_value`, `config_type`, `config_desc`, `is_system`) VALUES
('site_name', '船舶证书管理系统', 'string', '网站名称', 1),
('site_description', '专业的船舶证书管理平台', 'string', '网站描述', 1),
('max_upload_size', '10485760', 'int', '最大上传文件大小（字节）', 1),
('allowed_file_types', '["pdf","jpg","jpeg","png","doc","docx"]', 'json', '允许上传的文件类型', 1),
('certificate_reminder_days', '30', 'int', '证书到期提醒天数', 1),
('system_version', '1.0.0', 'string', '系统版本', 1);
```

#### 3.3 插入测试数据
```sql
-- 插入测试用户
INSERT INTO `users` (`username`, `password`, `real_name`, `email`, `role`, `status`) 
VALUES 
('testuser', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '测试用户', 'test@example.com', 'user', 1);

-- 插入测试证书
INSERT INTO `certificates` (`certificate_name`, `certificate_no`, `certificate_type`, `issue_date`, `expire_date`, `issue_authority`, `user_id`, `status`) 
VALUES 
('船舶安全证书', 'SAFE2023001', '船舶安全证书', '2023-01-01', '2024-01-01', '中国海事局', 2, 1),
('船员适任证书', 'CREW2023001', '船员适任证书', '2023-02-01', '2025-02-01', '中国海事局', 2, 1);
```

### 4. 创建数据库初始化脚本

#### 4.1 创建数据库初始化文件
创建`database/init.sql`文件，包含所有建表和初始数据语句：

```sql
-- 数据库初始化脚本
-- 创建数据库
CREATE DATABASE IF NOT EXISTS `ship_certificate_mvp` DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ship_certificate_mvp`;

-- 用户表
CREATE TABLE IF NOT EXISTS `users` (
  -- 表结构同上
);

-- 证书表
CREATE TABLE IF NOT EXISTS `certificates` (
  -- 表结构同上
);

-- 系统配置表
CREATE TABLE IF NOT EXISTS `system_config` (
  -- 表结构同上
);

-- 操作日志表
CREATE TABLE IF NOT EXISTS `operation_logs` (
  -- 表结构同上
);

-- 插入初始数据
INSERT IGNORE INTO `users` (`username`, `password`, `real_name`, `email`, `role`, `status`) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '系统管理员', 'admin@example.com', 'admin', 1);

-- 其他初始数据...
```

### 5. 创建数据库备份脚本

#### 5.1 创建备份脚本
创建`scripts/backup_database.sh`：

```bash
#!/bin/bash
# 数据库备份脚本

DB_NAME="ship_certificate_mvp"
DB_USER="root"
DB_PASS="your_password"
BACKUP_DIR="database/backups"
DATE=$(date +%Y%m%d_%H%M%S)

# 创建备份目录
mkdir -p $BACKUP_DIR

# 备份数据库
mysqldump -u $DB_USER -p$DB_PASS $DB_NAME > $BACKUP_DIR/backup_$DATE.sql

# 压缩备份文件
gzip $BACKUP_DIR/backup_$DATE.sql

# 删除7天前的备份
find $BACKUP_DIR -name "backup_*.sql.gz" -mtime +7 -delete

echo "数据库备份完成: $BACKUP_DIR/backup_$DATE.sql.gz"
```

### 6. 创建数据库恢复脚本

#### 6.1 创建恢复脚本
创建`scripts/restore_database.sh`：

```bash
#!/bin/bash
# 数据库恢复脚本

DB_NAME="ship_certificate_mvp"
DB_USER="root"
DB_PASS="your_password"
BACKUP_FILE=$1

if [ -z "$BACKUP_FILE" ]; then
    echo "使用方法: $0 <备份文件路径>"
    exit 1
fi

# 检查备份文件是否存在
if [ ! -f "$BACKUP_FILE" ]; then
    echo "备份文件不存在: $BACKUP_FILE"
    exit 1
fi

# 恢复数据库
if [[ $BACKUP_FILE == *.gz ]]; then
    gunzip -c $BACKUP_FILE | mysql -u $DB_USER -p$DB_PASS $DB_NAME
else
    mysql -u $DB_USER -p$DB_PASS $DB_NAME < $BACKUP_FILE
fi

echo "数据库恢复完成"
```

## 代码示例

### 数据库模型示例

#### 用户模型
创建`app/model/User.php`：
```php
<?php
namespace app\model;

use think\Model;
use think\facade\Hash;

class User extends Model
{
    // 设置表名
    protected $name = 'users';
    
    // 设置字段信息
    protected $schema = [
        'id'              => 'int',
        'username'        => 'string',
        'password'        => 'string',
        'real_name'       => 'string',
        'email'           => 'string',
        'phone'           => 'string',
        'role'            => 'string',
        'status'          => 'int',
        'avatar'          => 'string',
        'last_login_time' => 'datetime',
        'last_login_ip'   => 'string',
        'create_time'     => 'datetime',
        'update_time'     => 'datetime',
    ];
    
    // 密码修改器
    public function setPasswordAttr($value)
    {
        return Hash::make($value);
    }
    
    // 密码验证
    public function checkPassword($password)
    {
        return Hash::check($password, $this->password);
    }
    
    // 获取用户列表
    public static function getUserList($where = [], $page = 1, $limit = 10)
    {
        return self::where($where)
                   ->order('create_time', 'desc')
                   ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
    
    // 关联证书
    public function certificates()
    {
        return $this->hasMany(Certificate::class, 'user_id');
    }
}
```

#### 证书模型
创建`app/model/Certificate.php`：
```php
<?php
namespace app\model;

use think\Model;

class Certificate extends Model
{
    // 设置表名
    protected $name = 'certificates';
    
    // 设置字段信息
    protected $schema = [
        'id'               => 'int',
        'certificate_name' => 'string',
        'certificate_no'   => 'string',
        'certificate_type' => 'string',
        'issue_date'       => 'date',
        'expire_date'      => 'date',
        'issue_authority'  => 'string',
        'certificate_file' => 'string',
        'file_size'        => 'int',
        'file_type'        => 'string',
        'user_id'          => 'int',
        'status'           => 'int',
        'remark'           => 'string',
        'create_time'      => 'datetime',
        'update_time'      => 'datetime',
    ];
    
    // 关联用户
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    
    // 获取证书列表
    public static function getCertificateList($where = [], $page = 1, $limit = 10)
    {
        return self::where($where)
                   ->with(['user'])
                   ->order('create_time', 'desc')
                   ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
    
    // 检查证书是否过期
    public function isExpired()
    {
        if (!$this->expire_date) {
            return false;
        }
        return strtotime($this->expire_date) < time();
    }
    
    // 获取证书状态文本
    public function getStatusTextAttr($value, $data)
    {
        $status = [
            1 => '有效',
            2 => '已过期',
            3 => '已归档'
        ];
        return $status[$data['status']] ?? '未知';
    }
}
```

## 测试要点

1. **表结构创建**：确保所有表正确创建
2. **外键约束**：确保外键约束正确设置
3. **索引创建**：确保索引正确创建
4. **初始数据**：确保初始数据正确插入
5. **数据完整性**：确保数据完整性约束生效
6. **备份恢复**：测试备份和恢复功能

## 交付物

1. 数据库创建脚本
2. 初始数据脚本
3. 数据库模型文件
4. 备份和恢复脚本
5. 数据库设计文档

## 验收标准

1. ✅ 所有数据表创建成功
2. ✅ 外键约束正确设置
3. ✅ 索引创建正确
4. ✅ 初始数据插入成功
5. ✅ 数据模型可以正常使用
6. ✅ 备份恢复功能正常

## 注意事项

1. **字符集**：确保使用utf8mb4字符集
2. **外键约束**：注意外键约束的级联操作
3. **索引优化**：根据查询需求优化索引
4. **数据备份**：定期备份数据库
5. **权限控制**：数据库用户权限控制

## 相关文档

- [MySQL 8.0 参考手册](https://dev.mysql.com/doc/refman/8.0/en/)
- [ThinkPHP 6.0 数据库操作](https://www.kancloud.cn/manual/thinkphp6_0/103753)
- [MVP-01: 项目基础环境搭建](mvp_01_environment_setup.md)
- [MVP-03: 用户注册登录功能实现](mvp_03_user_auth.md)

## 常见问题

### Q: 如何重置管理员密码？
A: 执行以下SQL语句：
```sql
UPDATE users SET password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' WHERE username = 'admin';
```

### Q: 如何修改数据库字符集？
A: 在建表语句中指定字符集：
```sql
DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
```

### Q: 如何查看表结构？
A: 使用DESCRIBE命令：
```sql
DESCRIBE users;
```

---

完成此任务后，数据库结构将搭建完成，为后续功能开发提供数据支持。