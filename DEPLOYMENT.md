# 船舶证书管理系统部署文档

## 系统要求

### 服务器环境
- **操作系统**: Linux (推荐 Ubuntu 20.04 LTS 或 CentOS 8)
- **Web服务器**: Nginx 1.18+ 或 Apache 2.4+
- **数据库**: MySQL 8.0+ 或 MariaDB 10.5+
- **PHP**: 7.4+ (推荐 PHP 8.0+)
- **内存**: 最少 2GB，推荐 4GB+
- **存储**: 最少 20GB，推荐 50GB+

### PHP扩展要求
- PHP PDO MySQL
- PHP GD
- PHP Curl
- PHP OpenSSL
- PHP Mbstring
- PHP XML
- PHP Zip
- PHP Fileinfo

### 第三方工具
- **Composer**: 2.0+
- **Node.js**: 14+ (可选，用于前端构建)

## 部署步骤

### 1. 服务器准备

#### 1.1 更新系统
```bash
# Ubuntu/Debian
sudo apt update && sudo apt upgrade -y

# CentOS/RHEL
sudo yum update -y
```

#### 1.2 安装必要软件
```bash
# Ubuntu/Debian
sudo apt install -y nginx mysql-server php7.4-fpm php7.4-mysql php7.4-gd php7.4-curl php7.4-mbstring php7.4-xml php7.4-zip php7.4-fileinfo unzip

# CentOS/RHEL
sudo yum install -y nginx mariadb-server php-fpm php-mysqlnd php-gd php-curl php-mbstring php-xml php-zip php-fileinfo unzip
```

#### 1.3 安装Composer
```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
sudo chmod +x /usr/local/bin/composer
```

### 2. 数据库配置

#### 2.1 启动数据库服务
```bash
# Ubuntu/Debian
sudo systemctl start mysql
sudo systemctl enable mysql

# CentOS/RHEL
sudo systemctl start mariadb
sudo systemctl enable mariadb
```

#### 2.2 安全配置
```bash
sudo mysql_secure_installation
```

#### 2.3 创建数据库和用户
```sql
mysql -u root -p

CREATE DATABASE ship_certificate_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ship_user'@'localhost' IDENTIFIED BY 'your_password';
GRANT ALL PRIVILEGES ON ship_certificate_system.* TO 'ship_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 3. 应用部署

#### 3.1 下载应用代码
```bash
cd /var/www
sudo git clone <your-repository-url> ship-certificate-system
cd ship-certificate-system
```

#### 3.2 设置权限
```bash
sudo chown -R www-data:www-data /var/www/ship-certificate-system
sudo chmod -R 755 /var/www/ship-certificate-system
sudo chmod -R 777 /var/www/ship-certificate-system/runtime
sudo chmod -R 777 /var/www/ship-certificate-system/public/uploads
sudo chmod -R 777 /var/www/ship-certificate-system/public/temp
```

#### 3.3 安装依赖
```bash
composer install --no-dev --optimize-autoloader
```

#### 3.4 配置环境变量
```bash
cp .env.example .env
sudo nano .env
```

编辑 `.env` 文件，配置以下内容：
```ini
APP_DEBUG = false
APP_ENV = production

[DATABASE]
TYPE = mysql
HOSTNAME = 127.0.0.1
DATABASE = ship_certificate_system
USERNAME = ship_user
PASSWORD = your_password
HOSTPORT = 3306
CHARSET = utf8mb4
DEBUG = true

[CACHE]
DRIVER = file

[SESSION]
DRIVER = file
```

#### 3.5 初始化数据库
```bash
mysql -u ship_user -p ship_certificate_system < database/structure.sql
mysql -u ship_user -p ship_certificate_system < database/init_data.sql
```

### 4. Web服务器配置

#### 4.1 Nginx配置
```bash
sudo cp nginx.conf.example /etc/nginx/sites-available/ship-certificate-system
sudo ln -s /etc/nginx/sites-available/ship-certificate-system /etc/nginx/sites-enabled/
sudo nano /etc/nginx/sites-available/ship-certificate-system
```

修改配置文件中的以下内容：
- `server_name`: 设置为您的域名
- `root`: 设置为应用的实际路径
- `fastcgi_pass`: 根据您的PHP-FPM配置调整

#### 4.2 测试并重启Nginx
```bash
sudo nginx -t
sudo systemctl restart nginx
sudo systemctl enable nginx
```

#### 4.3 配置PHP-FPM
```bash
sudo nano /etc/php/7.4/fpm/php.ini
```

修改以下配置：
```ini
memory_limit = 256M
upload_max_filesize = 20M
post_max_size = 20M
max_execution_time = 300
```

重启PHP-FPM：
```bash
sudo systemctl restart php7.4-fpm
sudo systemctl enable php7.4-fpm
```

### 5. 系统优化

#### 5.1 运行部署脚本
```bash
chmod +x deploy.sh
sudo ./deploy.sh
```

#### 5.2 运行系统测试
```bash
php test_system.php
```

#### 5.3 检查健康状态
```bash
curl http://your-domain.com/health
```

## 常见问题

### 1. 数据库连接失败
- 检查数据库服务是否运行
- 验证数据库用户名和密码
- 确认数据库主机和端口配置

### 2. 文件上传失败
- 检查上传目录权限
- 验证PHP文件上传配置
- 检查磁盘空间

### 3. 页面404错误
- 检查Nginx配置
- 验证URL重写规则
- 确认应用入口文件

### 4. 会话问题
- 检查会话目录权限
- 验证会话配置
- 清理浏览器缓存

## 安全建议

### 1. 基础安全
- 定期更新系统和软件包
- 使用强密码
- 限制SSH访问

### 2. Web服务器安全
- 配置HTTPS
- 隐藏服务器版本信息
- 禁用不必要的方法

### 3. 应用安全
- 关闭调试模式
- 限制文件上传类型
- 定期备份数据

### 4. 数据库安全
- 限制数据库用户权限
- 定期备份数据库
- 启用慢查询日志

## 监控和维护

### 1. 日志监控
- 定期检查应用日志
- 监控错误日志
- 分析访问日志

### 2. 性能监控
- 监控服务器资源使用
- 检查数据库性能
- 优化查询缓存

### 3. 备份策略
- 定期备份数据库
- 备份应用文件
- 测试恢复流程

### 4. 更新维护
- 定期更新依赖包
- 应用安全补丁
- 测试更新功能

## 扩展部署

### 1. 负载均衡
- 配置多台Web服务器
- 使用负载均衡器
- 实现会话共享

### 2. 数据库集群
- 配置主从复制
- 实现读写分离
- 使用数据库集群

### 3. 缓存优化
- 配置Redis缓存
- 使用CDN加速
- 实现静态资源分离

## 联系支持

如果在部署过程中遇到问题，请联系技术支持：
- 邮箱: support@example.com
- 电话: +86-xxx-xxxx-xxxx
- 文档: https://docs.example.com