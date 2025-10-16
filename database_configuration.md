# 船舶证书管理系统 - 数据库配置

## MySQL配置信息

根据项目需求，系统使用MySQL 8.0作为数据库，具体配置信息如下：

### 数据库连接配置

- **主机地址**: 10.0.0.145
- **端口**: 3306
- **用户名**: root
- **密码**: root
- **数据库名**: ship_certificate_system

### ThinkPHP数据库配置

在项目根目录的 `config/database.php` 文件中，配置如下：

```php
<?php

return [
    // 默认使用的数据库连接配置
    'default'         => env('database.driver', 'mysql'),

    // 自定义时间查询规则
    'time_query_rule' => [],

    // 自动写入时间戳字段
    'auto_timestamp'  => true,

    // 时间字段取出后的默认时间格式
    'datetime_format' => 'Y-m-d H:i:s',

    // 数据库连接配置信息
    'connections'     => [
        'mysql' => [
            // 数据库类型
            'type'            => env('database.type', 'mysql'),
            // 服务器地址
            'hostname'        => env('database.hostname', '10.0.0.145'),
            // 数据库名
            'database'        => env('database.database', 'ship_certificate_system'),
            // 用户名
            'username'        => env('database.username', 'root'),
            // 密码
            'password'        => env('database.password', 'root'),
            // 端口
            'hostport'        => env('database.hostport', '3306'),
            // 数据库连接参数
            'params'          => [],
            // 数据库编码默认采用utf8
            'charset'         => env('database.charset', 'utf8mb4'),
            // 数据库表前缀
            'prefix'          => env('database.prefix', ''),
            
            // 数据库部署方式:0 集中式(单一服务器),1 分布式(主从服务器)
            'deploy'          => 0,
            // 数据库读写是否分离 主从式有效
            'rw_separate'     => false,
            // 读写分离后 主服务器数量
            'master_num'      => 1,
            // 指定从服务器序号
            'slave_no'        => '',
            // 是否严格检查字段是否存在
            'fields_strict'   => true,
            // 是否需要断线重连
            'break_reconnect' => false,
            // 监听SQL
            'trigger_sql'     => env('app_debug', true),
            // 开启字段缓存
            'fields_cache'    => false,
        ],
    ],
];
```

### 环境变量配置

在项目根目录的 `.env` 文件中，配置如下：

```ini
[APP]
DEBUG = true

[DATABASE]
TYPE = mysql
HOSTNAME = 10.0.0.145
DATABASE = ship_certificate_system
USERNAME = root
PASSWORD = root
HOSTPORT = 3306
CHARSET = utf8mb4
DEBUG = true
PREFIX = 
```

## 数据库初始化

### 1. 创建数据库

连接到MySQL服务器后，执行以下SQL命令创建数据库：

```sql
CREATE DATABASE `ship_certificate_system` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. 创建用户（可选）

如果需要创建专用的数据库用户，可以执行以下SQL命令：

```sql
CREATE USER 'ship_cert_user'@'%' IDENTIFIED BY 'your_password';
GRANT ALL PRIVILEGES ON ship_certificate_system.* TO 'ship_cert_user'@'%';
FLUSH PRIVILEGES;
```

### 3. 导入表结构

系统提供了完整的数据库表结构，位于以下文件：
- `database/structure.sql` - 表结构
- `database/init_data.sql` - 初始数据

导入表结构的命令：

```bash
mysql -h 10.0.0.145 -P 3306 -u root -p ship_certificate_system < database/structure.sql
mysql -h 10.0.0.145 -P 3306 -u root -p ship_certificate_system < database/init_data.sql
```

## 连接测试

### 1. 命令行测试

使用以下命令测试数据库连接：

```bash
mysql -h 10.0.0.145 -P 3306 -u root -p
```

输入密码 `root` 后，如果成功连接，会显示MySQL欢迎信息。

### 2. PHP测试

创建一个测试文件 `test_db.php` 来测试数据库连接：

```php
<?php
try {
    $dsn = "mysql:host=10.0.0.145;port=3306;dbname=ship_certificate_system;charset=utf8mb4";
    $username = "root";
    $password = "root";
    
    $pdo = new PDO($dsn, $username, $password);
    echo "数据库连接成功！";
} catch (PDOException $e) {
    echo "数据库连接失败：" . $e->getMessage();
}
?>
```

## 注意事项

1. **安全性**：在生产环境中，请使用更复杂的密码，并限制数据库用户的权限
2. **网络连接**：确保应用服务器能够访问数据库服务器（10.0.0.145:3306）
3. **防火墙**：检查防火墙设置，确保3306端口对外开放
4. **字符集**：使用utf8mb4字符集，支持完整的Unicode字符，包括表情符号
5. **备份策略**：制定定期数据库备份策略，确保数据安全

## 常见问题

### 1. 连接超时

如果出现连接超时问题，请检查：
- 网络连接是否正常
- 数据库服务器是否运行
- 防火墙设置是否正确

### 2. 权限问题

如果出现权限问题，请检查：
- 数据库用户是否有足够的权限
- 数据库用户是否允许从应用服务器IP连接

### 3. 字符集问题

如果出现中文乱码问题，请确保：
- 数据库使用utf8mb4字符集
- 连接字符串中指定了正确的字符集
- 表和字段也使用了正确的字符集

## 性能优化建议

1. **索引优化**：为经常查询的字段添加索引
2. **查询优化**：避免使用SELECT *，只查询需要的字段
3. **连接池**：在高并发环境中使用数据库连接池
4. **读写分离**：在大型应用中考虑使用主从复制
5. **缓存策略**：使用Redis等缓存系统减少数据库压力

---

**更新时间**：2023年10月15日  
**版本**：v1.0.0  
**维护者**：开发团队