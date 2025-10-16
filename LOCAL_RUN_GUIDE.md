# 船舶证书管理系统本地运行指南

## 系统要求

### 软件环境
- **PHP**: 7.4+ (推荐 PHP 8.0+)
- **数据库**: MySQL 8.0+ 或 MariaDB 10.5+
- **Web服务器**: Apache 2.4+ 或 Nginx 1.18+ (可选，PHP内置服务器也可)
- **Composer**: 2.0+

### PHP扩展要求
- PHP PDO MySQL
- PHP GD
- PHP Curl
- PHP OpenSSL
- PHP Mbstring
- PHP XML
- PHP Zip
- PHP Fileinfo

## 本地运行步骤

### 1. 环境准备

#### 1.1 安装PHP
确保您的系统已安装PHP 7.4或更高版本。可以通过以下命令检查PHP版本：
```bash
php -v
```

#### 1.2 安装Composer
如果尚未安装Composer，请访问 [Composer官网](https://getcomposer.org/) 下载并安装。

#### 1.3 安装数据库
安装MySQL或MariaDB，并确保服务正在运行。

### 2. 项目部署

#### 2.1 下载项目代码
将项目代码下载到本地目录，例如：
```bash
cd /var/www/html
git clone <your-repository-url> ship-certificate-system
cd ship-certificate-system
```

#### 2.2 安装依赖
运行以下命令安装PHP依赖：
```bash
composer install
```

#### 2.3 配置环境变量
复制环境变量示例文件并根据实际情况修改：
```bash
cp .env.example .env
```

编辑 `.env` 文件，配置数据库连接信息：
```ini
[APP]
APP_DEBUG = true
APP_ENV = local

[DATABASE]
TYPE = mysql
HOSTNAME = 127.0.0.1
DATABASE = ship_certificate_system
USERNAME = root
PASSWORD = your_password
HOSTPORT = 3306
CHARSET = utf8mb4
DEBUG = true

[CACHE]
DRIVER = file

[SESSION]
DRIVER = file
```

#### 2.4 创建数据库
在MySQL中创建数据库：
```sql
CREATE DATABASE ship_certificate_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

#### 2.5 初始化数据库
导入数据库结构和初始数据：
```bash
mysql -u root -p ship_certificate_system < database/structure.sql
mysql -u root -p ship_certificate_system < database/init_data.sql
```

#### 2.6 设置目录权限
确保以下目录可写：
```bash
chmod -R 777 runtime
chmod -R 777 public/uploads
chmod -R 777 public/temp
```

### 3. 运行项目

#### 3.1 使用PHP内置服务器（推荐用于开发）
在项目根目录运行以下命令：
```bash
php think run
```

服务器将在 http://localhost:8000 启动。

#### 3.2 使用Apache服务器
1. 配置Apache虚拟主机，指向项目的 `public` 目录
2. 启用 `mod_rewrite` 模块
3. 重启Apache服务

#### 3.3 使用Nginx服务器
1. 复制 `nginx.conf.example` 为您的站点配置
2. 修改配置文件中的 `root` 和 `server_name`
3. 重启Nginx服务

### 4. 访问系统

#### 4.1 首页访问
打开浏览器，访问：
- PHP内置服务器: http://localhost:8000
- Apache/Nginx: http://localhost/ 或您配置的域名

#### 4.2 用户登录
访问登录页面：
- http://localhost:8000/auth/login

使用以下默认账户登录：
- **管理员账户**: admin / admin123
- **普通用户**: user / user123

#### 4.3 管理后台
登录后，管理员可以访问后台：
- http://localhost:8000/admin/dashboard

## 功能测试

### 1. 用户注册和登录
1. 访问注册页面: http://localhost:8000/auth/register
2. 填写注册信息并提交
3. 使用新注册的账户登录

### 2. 证书管理
1. 登录后访问证书列表: http://localhost:8000/certificate/index
2. 点击"添加证书"创建新证书
3. 尝试编辑和删除证书

### 3. 文件上传
1. 在添加或编辑证书时上传证书文件
2. 测试不同格式的文件上传（PDF、图片等）

### 4. 批量导入
1. 访问批量导入页面: http://localhost:8000/certificate/import
2. 下载导入模板
3. 填写数据并导入

## 常见问题解决

### 1. 数据库连接失败
- 检查数据库服务是否运行
- 验证 `.env` 文件中的数据库配置
- 确认数据库用户权限

### 2. 权限错误
- 确保相关目录具有写权限
- 检查文件所有者设置

### 3. 页面404错误
- 检查URL重写规则
- 确认Web服务器配置

### 4. 文件上传失败
- 检查上传目录权限
- 验证PHP文件上传配置
- 检查文件大小限制

## 开发调试

### 1. 开启调试模式
在 `.env` 文件中设置：
```ini
APP_DEBUG = true
```

### 2. 查看日志
日志文件位于 `runtime/log` 目录下。

### 3. 数据库调试
可以使用MySQL客户端或phpMyAdmin查看和操作数据库。

## 性能优化

### 1. 开启OPcache
在 `php.ini` 中启用OPcache：
```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.max_accelerated_files=4000
opcache.revalidate_freq=60
```

### 2. 使用缓存
系统支持文件缓存，可以在生产环境中考虑使用Redis缓存。

### 3. 优化数据库
- 添加适当的索引
- 优化查询语句
- 使用连接池

## 安全建议

### 1. 修改默认密码
首次登录后，立即修改默认账户密码。

### 2. 关闭调试模式
在生产环境中，关闭调试模式：
```ini
APP_DEBUG = false
```

### 3. 限制文件上传
根据需要限制文件类型和大小。

### 4. 定期备份
定期备份数据库和重要文件。

## 联系支持

如果在本地运行过程中遇到问题，请：
1. 检查本指南中的常见问题解决部分
2. 查看系统日志文件
3. 提交Issue到项目仓库

---

**注意**: 本指南适用于本地开发环境，生产环境部署请参考 `DEPLOYMENT.md` 文档。