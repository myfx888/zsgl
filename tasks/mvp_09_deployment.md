# MVP-09: 系统基础配置与部署测试

## 任务概述

完成系统的基础配置和部署测试，包括生产环境配置、安全设置、性能优化、部署脚本等，确保系统可以正常运行。

## 前置条件

- 已完成MVP-01：项目基础环境搭建
- 已完成MVP-02：核心数据库表结构创建
- 已完成MVP-03：用户注册登录功能实现
- 已完成MVP-04：管理员账户创建与基础权限控制
- 已完成MVP-05：用户管理基础功能实现
- 已完成MVP-06：证书信息基础管理实现
- 已完成MVP-07：证书文件上传功能实现
- 已完成MVP-08：基础前端界面与用户交互

## 具体步骤

### 1. 生产环境配置

#### 1.1 创建生产环境配置
创建`.env.production`文件：
```env
[APP]
DEBUG = false
APP_TRACE = false
APP_HOST = 0.0.0.0
APP_PORT = 8000

[DATABASE]
TYPE = mysql
HOSTNAME = localhost
DATABASE = ship_certificate_system
USERNAME = your_db_user
PASSWORD = your_db_password
HOSTPORT = 3306
CHARSET = utf8mb4
DEBUG = false

[CACHE]
DRIVER = redis

[SESSION]
DRIVER = redis

[LANG]
default_lang = zh-cn

[JWT]
KEY = your_production_jwt_key_here_make_it_long_and_secure

[FILESYSTEM]
MAX_UPLOAD_SIZE = 20971520
ALLOWED_FILE_TYPES = ["pdf","jpg","jpeg","png","doc","docx"]
```

#### 1.2 创建Web服务器配置

**Apache配置 (.htaccess)**：
```apache
<IfModule mod_rewrite.c>
  Options +FollowSymlinks -Multiviews
  RewriteEngine On

  RewriteCond %{REQUEST_FILENAME} !-d
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteRule ^(.*)$ index.php?/$1 [QSA,PT,L]
</IfModule>

# 安全配置
<Files .env>
    Order allow,deny
    Deny from all
</Files>

<Files *.log>
    Order allow,deny
    Deny from all
</Files>

# 禁止访问敏感目录
<IfModule mod_authz_core>
    <Directory ~ "^/(runtime|app|config|vendor)/">
        Require all denied
    </Directory>
</IfModule>
```

**Nginx配置**：
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/your/project/public;
    index index.php index.html;

    # 安全配置
    location ~ /\. {
        deny all;
    }

    location ~ ^/(runtime|app|config|vendor)/ {
        deny all;
    }

    # PHP处理
    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # URL重写
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # 静态文件缓存
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

### 2. 创建部署脚本

#### 2.1 创建部署脚本
创建`scripts/deploy.sh`：
```bash
#!/bin/bash

# 部署脚本
set -e

echo "开始部署船舶证书管理系统..."

# 设置变量
PROJECT_DIR="/path/to/your/project"
BACKUP_DIR="/path/to/backups"
DATE=$(date +%Y%m%d_%H%M%S)

# 创建备份目录
mkdir -p $BACKUP_DIR

# 备份数据库
echo "备份数据库..."
mysqldump -u root -p ship_certificate_system > $BACKUP_DIR/db_backup_$DATE.sql

# 备份代码
echo "备份代码..."
tar -czf $BACKUP_DIR/code_backup_$DATE.tar.gz -C $PROJECT_DIR .

# 更新代码
echo "更新代码..."
cd $PROJECT_DIR
git pull origin main

# 安装依赖
echo "安装依赖..."
composer install --no-dev --optimize-autoloader

# 清理缓存
echo "清理缓存..."
php think clear

# 设置权限
echo "设置权限..."
chmod -R 755 public/uploads
chmod -R 755 runtime

# 运行数据库迁移（如果有）
echo "运行数据库迁移..."
# php think migrate:run

# 测试系统
echo "测试系统..."
php think test

echo "部署完成！"
```

#### 2.2 创建回滚脚本
创建`scripts/rollback.sh`：
```bash
#!/bin/bash

# 回滚脚本
set -e

echo "开始回滚船舶证书管理系统..."

# 设置变量
PROJECT_DIR="/path/to/your/project"
BACKUP_DIR="/path/to/backups"
BACKUP_DATE=$1

if [ -z "$BACKUP_DATE" ]; then
    echo "请指定备份日期，格式：YYYYMMDD_HHMMSS"
    exit 1
fi

# 恢复数据库
echo "恢复数据库..."
mysql -u root -p ship_certificate_system < $BACKUP_DIR/db_backup_$BACKUP_DATE.sql

# 恢复代码
echo "恢复代码..."
cd $PROJECT_DIR
tar -xzf $BACKUP_DIR/code_backup_$BACKUP_DATE.tar.gz

# 清理缓存
echo "清理缓存..."
php think clear

echo "回滚完成！"
```

### 3. 创建系统监控脚本

#### 3.1 创建健康检查脚本
创建`scripts/health_check.sh`：
```bash
#!/bin/bash

# 健康检查脚本
set -e

# 设置变量
SITE_URL="http://your-domain.com"
LOG_FILE="/var/log/health_check.log"

# 检查网站响应
HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" $SITE_URL)

if [ $HTTP_CODE -eq 200 ]; then
    echo "$(date '+%Y-%m-%d %H:%M:%S') - 网站正常，HTTP状态码：$HTTP_CODE" >> $LOG_FILE
    exit 0
else
    echo "$(date '+%Y-%m-%d %H:%M:%S') - 网站异常，HTTP状态码：$HTTP_CODE" >> $LOG_FILE
    # 发送告警通知
    # curl -X POST "https://api.telegram.org/bot<TOKEN>/sendMessage" -d "chat_id=<CHAT_ID>&text=网站异常，HTTP状态码：$HTTP_CODE"
    exit 1
fi
```

### 4. 创建定时任务

#### 4.1 创建定时任务脚本
创建`scripts/cron_jobs.sh`：
```bash
#!/bin/bash

# 定时任务脚本

# 每天凌晨2点备份数据库
0 2 * * * /path/to/scripts/backup_database.sh

# 每5分钟检查网站健康状态
*/5 * * * * /path/to/scripts/health_check.sh

# 每天凌晨3点清理过期日志
0 3 * * * find /path/to/project/runtime/log -name "*.log" -mtime +30 -delete

# 每天凌晨4点检查即将到期的证书
0 4 * * * /usr/bin/curl -X GET "http://your-domain.com/certificate/checkExpiring"
```

### 5. 创建系统测试脚本

#### 5.1 创建系统测试脚本
创建`scripts/system_test.sh`：
```bash
#!/bin/bash

# 系统测试脚本
set -e

SITE_URL="http://your-domain.com"
TEST_USER="testuser"
TEST_PASS="testpass123"

echo "开始系统测试..."

# 测试首页访问
echo "测试首页访问..."
HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" $SITE_URL)
if [ $HTTP_CODE -ne 200 ]; then
    echo "首页访问失败，HTTP状态码：$HTTP_CODE"
    exit 1
fi

# 测试用户登录
echo "测试用户登录..."
LOGIN_RESULT=$(curl -s -X POST "$SITE_URL/auth/login" \
    -d "username=$TEST_USER&password=$TEST_PASS" \
    -H "Content-Type: application/x-www-form-urlencoded")

if [[ $LOGIN_RESULT != *"登录成功"* ]]; then
    echo "用户登录失败"
    exit 1
fi

# 测试API接口
echo "测试API接口..."
API_RESULT=$(curl -s -X GET "$SITE_URL/api/certificate/list" \
    -H "Authorization: Bearer $TOKEN")

if [[ $API_RESULT != *"获取成功"* ]]; then
    echo "API接口测试失败"
    exit 1
fi

echo "系统测试通过！"
```

## 交付物

1. 生产环境配置文件
2. Web服务器配置文件
3. 部署脚本
4. 回滚脚本
5. 健康检查脚本
6. 定时任务脚本
7. 系统测试脚本

## 验收标准

1. ✅ 生产环境配置正确
2. ✅ Web服务器配置正确
3. ✅ 部署脚本可以正常执行
4. ✅ 健康检查脚本正常工作
5. ✅ 系统测试通过
6. ✅ 定时任务正常执行

## 注意事项

1. **安全配置**：确保生产环境安全配置正确
2. **备份策略**：定期备份数据库和代码
3. **监控告警**：设置系统监控和告警机制
4. **日志管理**：定期清理过期日志
5. **性能优化**：根据实际情况进行性能优化

---

完成此任务后，系统将可以正常部署和运行，为用户提供稳定的服务。