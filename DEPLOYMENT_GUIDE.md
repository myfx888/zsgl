# 船舶证书管理系统 - 部署指南

## 📋 部署概述

本指南将帮助您在不同环境中部署船舶证书管理系统，包括开发环境、测试环境和生产环境的部署步骤和注意事项。

## 🔧 系统要求

### 最低配置要求
- **操作系统**: Linux/Windows/macOS
- **PHP版本**: PHP 7.4 或更高版本
- **Web服务器**: Apache 2.4+ 或 Nginx 1.18+
- **数据库**: MySQL 5.7+ 或 MariaDB 10.2+
- **内存**: 512MB RAM（推荐1GB+）
- **存储**: 500MB可用空间（推荐2GB+）

### 推荐配置要求
- **操作系统**: CentOS 7+ / Ubuntu 18.04+ / Windows Server 2016+
- **PHP版本**: PHP 8.0+
- **Web服务器**: Nginx 1.20+
- **数据库**: MySQL 8.0+
- **内存**: 2GB RAM
- **存储**: 5GB可用空间

### PHP扩展要求
- **必需扩展**: PDO, PDO_MySQL, GD, Fileinfo, Curl, OpenSSL, Mbstring, JSON, Session
- **推荐扩展**: Opcache, Redis, Imagick

## 🚀 开发环境部署

### 1. 环境准备

#### 安装PHP 7.4+
```bash
# Ubuntu/Debian
sudo apt update
sudo apt install php7.4 php7.4-fpm php7.4-mysql php7.4-gd php7.4-curl php7.4-mbstring php7.4-json

# CentOS/RHEL
sudo yum install php74 php74-php-fpm php74-php-mysqlnd php74-php-gd php74-php-curl php74-php-mbstring php74-php-json

# Windows
# 下载并安装PHP 7.4+ from https://www.php.net/downloads.php
```

#### 安装MySQL 8.0+
```bash
# Ubuntu/Debian
sudo apt update
sudo apt install mysql-server

# CentOS/RHEL
sudo yum install mysql-server

# Windows
# 下载并安装MySQL 8.0+ from https://dev.mysql.com/downloads/mysql/
```

### 2. 项目部署

#### 克隆项目
```bash
git clone https://github.com/your-repo/ship-certificate-management.git
cd ship-certificate-management
```

#### 安装依赖
```bash
# 如果使用Composer
composer install

# 如果不使用Composer，确保ThinkPHP框架已包含在项目中
```

#### 配置环境
```bash
# 复制环境配置文件
cp .env.example .env

# 编辑环境配置
nano .env
```

#### 环境配置示例
```ini
[APP]
DEBUG = true
TRACE = false

[DATABASE]
TYPE = mysql
HOSTNAME = 127.0.0.1
DATABASE = shipzs
USERNAME = root
PASSWORD = your_password
HOSTPORT = 3306
CHARSET = utf8
DEBUG = true

[LANG]
default_lang = zh-cn
```

#### 创建数据库
```sql
CREATE DATABASE shipzs CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

#### 导入数据库
```bash
# 导入数据库结构
mysql -u root -p shipzs < database/structure.sql

# 导入初始数据
mysql -u root -p shipzs < database/init_data.sql
```

#### 设置目录权限
```bash
# 设置存储目录权限
chmod -R 755 runtime
chmod -R 755 public/uploads

# 设置所有者（如果需要）
chown -R www-data:www-data runtime
chown -R www-data:www-data public/uploads
```

### 3. 启动服务

#### 使用PHP内置服务器（开发推荐）
```bash
cd public
php -S localhost:8080
```

#### 使用Apache
```bash
# 启用Apache
sudo systemctl start apache2
sudo systemctl enable apache2

# 配置虚拟主机
sudo nano /etc/apache2/sites-available/ship-certificate.conf
```

Apache虚拟主机配置示例：
```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /path/to/ship-certificate-management/public
    
    <Directory /path/to/ship-certificate-management/public>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/ship-certificate-error.log
    CustomLog ${APACHE_LOG_DIR}/ship-certificate-access.log combined
</VirtualHost>
```

#### 使用Nginx
```bash
# 启用Nginx
sudo systemctl start nginx
sudo systemctl enable nginx

# 配置虚拟主机
sudo nano /etc/nginx/sites-available/ship-certificate
```

Nginx虚拟主机配置示例：
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/ship-certificate-management/public;
    index index.php index.html;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    location ~ /\.ht {
        deny all;
    }
}
```

### 4. 访问系统

打开浏览器，访问：`http://localhost:8080`

默认管理员账户：
- 用户名：admin
- 密码：admin123

## 🏭 生产环境部署

### 1. 安全配置

#### PHP安全配置
```ini
# 编辑php.ini
disable_functions = exec,passthru,shell_exec,system,proc_open,popen
display_errors = Off
log_errors = On
error_log = /var/log/php_errors.log
expose_php = Off
allow_url_fopen = Off
file_uploads = On
upload_max_filesize = 10M
max_execution_time = 30
memory_limit = 256M
```

#### Web服务器安全配置

**Apache安全配置**：
```apache
# 隐藏服务器信息
ServerTokens Prod
ServerSignature Off

# 禁用目录列表
Options -Indexes

# 限制请求大小
LimitRequestBody 10485760

# 启用HTTPS
<VirtualHost *:443>
    SSLEngine on
    SSLCertificateFile /path/to/certificate.crt
    SSLCertificateKeyFile /path/to/private.key
</VirtualHost>
```

**Nginx安全配置**：
```nginx
# 隐藏服务器信息
server_tokens off;

# 限制请求大小
client_max_body_size 10M;

# 启用HTTPS
server {
    listen 443 ssl;
    ssl_certificate /path/to/certificate.crt;
    ssl_certificate_key /path/to/private.key;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-RSA-AES256-GCM-SHA512:DHE-RSA-AES256-GCM-SHA512;
}
```

### 2. 性能优化

#### PHP性能优化
```ini
# 启用Opcache
opcache.enable=1
opcache.memory_consumption=128
opcache.max_accelerated_files=4000
opcache.revalidate_freq=60
```

#### 数据库优化
```sql
# MySQL配置优化
[mysqld]
innodb_buffer_pool_size = 1G
innodb_log_file_size = 256M
innodb_flush_log_at_trx_commit = 2
query_cache_type = 1
query_cache_size = 256M
```

### 3. 监控配置

#### 日志监控
```bash
# 配置日志轮转
sudo nano /etc/logrotate.d/ship-certificate
```

```
/path/to/ship-certificate-management/runtime/log/*.log {
    daily
    missingok
    rotate 30
    compress
    delaycompress
    notifempty
    create 644 www-data www-data
}
```

#### 系统监控
- 使用Nagios、Zabbix或Prometheus监控系统性能
- 配置邮件或短信告警
- 定期检查系统日志

## 🔍 故障排除

### 常见问题及解决方案

#### 1. 页面显示500错误
**可能原因**：
- 文件权限不正确
- PHP语法错误
- 数据库连接失败

**解决方案**：
```bash
# 检查文件权限
ls -la /path/to/ship-certificate-management

# 检查PHP错误日志
tail -f /var/log/php_errors.log

# 检查Nginx/Apache错误日志
tail -f /var/log/nginx/error.log
tail -f /var/log/apache2/error.log
```

#### 2. 数据库连接失败
**可能原因**：
- 数据库服务未启动
- 数据库配置错误
- 防火墙阻止连接

**解决方案**：
```bash
# 检查数据库状态
sudo systemctl status mysql

# 测试数据库连接
mysql -u username -p -h hostname

# 检查防火墙
sudo ufw status
```

#### 3. 文件上传失败
**可能原因**：
- 上传目录权限不足
- 文件大小超过限制
- 文件类型不被允许

**解决方案**：
```bash
# 检查上传目录权限
ls -la /path/to/ship-certificate-management/public/uploads

# 检查PHP配置
php -i | grep upload
```

#### 4. Session丢失
**可能原因**：
- Session保存路径无效
- Session配置错误
- 服务器时间不正确

**解决方案**：
```bash
# 检查Session配置
php -i | grep session

# 检查Session保存路径
ls -la /path/to/ship-certificate-management/runtime/session
```

## 🔄 备份与恢复

### 数据库备份
```bash
# 创建备份脚本
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
mysqldump -u username -p shipzs > backup_$DATE.sql
gzip backup_$DATE.sql
```

### 文件备份
```bash
# 创建文件备份脚本
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
tar -czf backup_files_$DATE.tar.gz /path/to/ship-certificate-management
```

### 自动备份配置
```bash
# 添加到crontab
crontab -e

# 每天凌晨2点备份数据库
0 2 * * * /path/to/backup_database.sh

# 每周日凌晨3点备份文件
0 3 * * 0 /path/to/backup_files.sh
```

### 数据恢复
```bash
# 恢复数据库
mysql -u username -p shipzs < backup_20231017_020000.sql

# 恢复文件
tar -xzf backup_files_20231017_030000.tar.gz
```

## 📈 性能调优

### 应用层优化
- 使用缓存减少数据库查询
- 优化SQL查询语句
- 使用CDN加速静态资源
- 启用Gzip压缩

### 服务器优化
- 配置负载均衡
- 使用Redis缓存
- 优化数据库配置
- 调整PHP-FPM进程数

### 数据库优化
- 创建适当的索引
- 定期优化表结构
- 使用读写分离
- 配置主从复制

## 📞 技术支持

如果在部署过程中遇到问题，可以通过以下方式获取技术支持：

1. **查看系统日志**：检查应用日志、Web服务器日志和数据库日志
2. **查阅文档**：参考用户手册和技术文档
3. **社区支持**：访问项目GitHub页面提交Issue
4. **邮件支持**：发送邮件至 support@your-domain.com

---

**部署指南版本**: v1.0.0  
**最后更新**: 2025年10月17日  
**维护团队**: Kilo Code