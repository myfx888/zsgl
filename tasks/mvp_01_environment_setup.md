# MVP-01: 项目基础环境搭建与ThinkPHP框架安装

## 任务概述

搭建船舶证书管理系统的基础开发环境，安装ThinkPHP框架及相关依赖，为后续开发做好准备。

## 前置条件

- 已安装PHP 8.0+
- 已安装MySQL 8.0+
- 已安装Composer
- 已安装Git
- 有合适的开发环境（VS Code、PhpStorm等）

## 具体步骤

### 1. 环境检查

#### 1.1 检查PHP版本
```bash
php -v
```
确保PHP版本为8.0或以上，并检查必要的扩展是否已安装：
- php-mysql
- php-json
- php-mbstring
- php-curl
- php-gd
- php-xml

#### 1.2 检查MySQL版本
```bash
mysql --version
```
确保MySQL版本为8.0或以上。

#### 1.3 检查Composer版本
```bash
composer --version
```
确保Composer已正确安装。

### 2. 创建项目目录

#### 2.1 创建项目根目录
```bash
mkdir ship-certificate-system
cd ship-certificate-system
```

#### 2.2 初始化Git仓库
```bash
git init
echo "vendor/" > .gitignore
echo ".env" >> .gitignore
echo "runtime/" >> .gitignore
echo "public/uploads/" >> .gitignore
```

### 3. 安装ThinkPHP框架

#### 3.1 使用Composer创建ThinkPHP项目
```bash
composer create-project topthink/think . 6.x
```

#### 3.2 安装必要的扩展包
```bash
# JWT认证扩展
composer require firebase/php-jwt

# 验证码扩展
composer require topthink/think-captcha

# 图像处理扩展
composer require topthink/think-image

# 分页扩展
composer require topthink/think-paginator

# 文件系统扩展
composer require topthink/think-filesystem
```

### 4. 项目基础配置

#### 4.1 配置.env文件
```env
[APP]
DEBUG = true
APP_TRACE = false
APP_HOST = 0.0.0.0
APP_PORT = 8000

[DATABASE]
TYPE = mysql
HOSTNAME = 127.0.0.1
DATABASE = ship_certificate_mvp
USERNAME = root
PASSWORD = your_password
HOSTPORT = 3306
CHARSET = utf8mb4
DEBUG = true

[CACHE]
DRIVER = file

[SESSION]
DRIVER = file

[LANG]
default_lang = zh-cn

[JWT]
KEY = your_jwt_secret_key_here
```

#### 4.2 配置应用基础设置
编辑`config/app.php`文件：
```php
<?php
return [
    // 应用地址
    'app_host'         => env('app.host', ''),
    // 应用的命名空间
    'app_namespace'    => '',
    // 是否启用路由
    'with_route'       => true,
    // 默认应用
    'default_app'      => 'index',
    // 默认时区
    'default_timezone' => 'Asia/Shanghai',
    // 应用映射（自动多应用模式有效）
    'app_map'          => [],
    // 域名绑定（自动多应用模式有效）
    'domain_bind'      => [],
    // 禁止URL访问的应用列表（自动多应用模式有效）
    'deny_app_list'    => [],
    // 异常页面的模板文件
    'exception_tmpl'   => app()->getThinkPath() . 'tpl/think_exception.tpl',
    // 错误显示信息,非调试模式有效
    'error_message'    => '页面错误！请稍后再试～',
    // 显示错误信息
    'show_error_msg'   => false,
    // JWT密钥
    'jwt_key'          => env('JWT.KEY', 'default_secret_key'),
];
```

#### 4.3 配置数据库连接
编辑`config/database.php`文件：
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
            'type'              => env('database.type', 'mysql'),
            // 服务器地址
            'hostname'          => env('database.hostname', '127.0.0.1'),
            // 数据库名
            'database'          => env('database.database', ''),
            // 用户名
            'username'          => env('database.username', 'root'),
            // 密码
            'password'          => env('database.password', ''),
            // 端口
            'hostport'          => env('database.hostport', '3306'),
            // 数据库连接参数
            'params'            => [],
            // 数据库编码默认采用utf8
            'charset'           => env('database.charset', 'utf8mb4'),
            // 数据库表前缀
            'prefix'            => env('database.prefix', ''),
            // 数据库部署方式:0 集中式(单一服务器),1 分布式(主从服务器)
            'deploy'            => 0,
            // 数据库读写是否分离 主从式有效
            'rw_separate'       => false,
            // 读写分离后 主服务器数量
            'master_num'        => 1,
            // 指定从服务器序号
            'slave_no'          => '',
            // 是否严格检查字段是否存在
            'fields_strict'     => true,
            // 是否需要断线重连
            'break_reconnect'   => false,
            // 监听SQL
            'trigger_sql'       => env('app_debug', true),
            // 开启字段缓存
            'fields_cache'      => false,
        ],
    ],
];
```

### 5. 创建基础目录结构

#### 5.1 创建必要的目录
```bash
# 创建上传目录
mkdir -p public/uploads/certificates
mkdir -p public/uploads/avatars

# 创建运行时目录
mkdir -p runtime/cache
mkdir -p runtime/log
mkdir -p runtime/session
mkdir -p runtime/temp

# 设置目录权限
chmod -R 755 public/uploads
chmod -R 755 runtime
```

#### 5.2 创建基础控制器目录
```bash
mkdir -p app/controller/admin
mkdir -p app/controller/api
mkdir -p app/service
mkdir -p app/validate
mkdir -p app/middleware
mkdir -p app/common
```

### 6. 创建基础配置文件

#### 6.1 创建文件系统配置
创建`config/filesystem.php`：
```php
<?php
return [
    // 默认磁盘
    'default' => env('filesystem.driver', 'local'),
    // 磁盘列表
    'disks'   => [
        'local'  => [
            'type' => 'local',
            'root' => app()->getRuntimePath() . 'storage',
        ],
        'public' => [
            'type'       => 'local',
            'root'       => app()->getRootPath() . 'public/uploads',
            'url'        => '/uploads',
            'visibility' => 'public',
        ],
        'uploads' => [
            'type'       => 'local',
            'root'       => app()->getRootPath() . 'public/uploads',
            'url'        => '/uploads',
            'visibility' => 'public',
        ],
    ],
];
```

#### 6.2 创建中间件配置
创建`config/middleware.php`：
```php
<?php
return [
    // 别名或分组
    'alias'    => [
        'auth' => app\middleware\AuthMiddleware::class,
        'admin' => app\middleware\AdminMiddleware::class,
    ],
    // 优先级设置，此数组中的中间件会按照数组中的顺序优先执行
    'priority' => [
        think\middleware\SessionInit::class,
        think\middleware\LoadLangPack::class,
    ],
];
```

### 7. 验证环境搭建

#### 7.1 启动开发服务器
```bash
php think run
```

#### 7.2 访问测试页面
打开浏览器访问：`http://localhost:8000`

如果看到ThinkPHP的欢迎页面，说明环境搭建成功。

#### 7.3 测试数据库连接
```bash
php think
```
在命令行中输入以下命令测试数据库连接：
```bash
php think migrate:status
```

## 代码示例

### 基础控制器示例
创建`app/controller/BaseController.php`：
```php
<?php
namespace app\controller;

use app\BaseController as ThinkBaseController;
use think\facade\View;

class BaseController extends ThinkBaseController
{
    protected function initialize()
    {
        parent::initialize();
        
        // 检查用户登录状态
        if (!session('user') && !in_array(request()->action(), ['login', 'register'])) {
            $this->redirect('/auth/login');
        }
    }
    
    protected function success($msg = 'success', $data = [], $code = 200)
    {
        return json([
            'code' => $code,
            'message' => $msg,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
    
    protected function error($msg = 'error', $data = [], $code = 400)
    {
        return json([
            'code' => $code,
            'message' => $msg,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
}
```

## 测试要点

1. **环境检查**：确保所有依赖软件版本正确
2. **框架安装**：ThinkPHP框架正确安装并可访问
3. **扩展包**：所有必要的扩展包正确安装
4. **配置文件**：所有配置文件正确设置
5. **目录权限**：确保可写目录权限正确
6. **数据库连接**：数据库连接配置正确

## 交付物

1. 完整的ThinkPHP项目结构
2. 配置好的环境文件
3. 基础控制器和配置文件
4. 项目目录结构
5. Git初始化和.gitignore文件

## 验收标准

1. ✅ ThinkPHP框架可以正常启动
2. ✅ 开发服务器可以正常访问
3. ✅ 数据库连接配置正确
4. ✅ 所有必要的扩展包已安装
5. ✅ 目录结构和权限设置正确
6. ✅ 基础配置文件配置完成

## 注意事项

1. **PHP版本**：确保PHP版本为8.0或以上
2. **扩展依赖**：检查PHP扩展是否完整安装
3. **权限设置**：确保可写目录有正确的权限
4. **配置安全**：生产环境中需要修改默认配置
5. **版本控制**：确保敏感文件不被提交到版本控制

## 相关文档

- [ThinkPHP 6.0 完全开发手册](https://www.kancloud.cn/manual/thinkphp6_0/content)
- [Composer 中文文档](https://www.kancloud.cn/thinkphp/composer)
- [MVP-02: 核心数据库表结构创建](mvp_02_database_setup.md)

## 常见问题

### Q: Composer安装速度慢怎么办？
A: 可以使用国内镜像源：
```bash
composer config -g repo.packagist composer https://mirrors.aliyun.com/composer/
```

### Q: 如何修改ThinkPHP的调试模式？
A: 修改.env文件中的DEBUG参数：
```env
DEBUG = false  # 生产环境设为false
```

### Q: 如何设置自定义错误页面？
A: 在config/app.php中配置exception_tmpl参数，指向自定义错误模板。

---

完成此任务后，项目基础环境将搭建完成，为后续开发做好准备。