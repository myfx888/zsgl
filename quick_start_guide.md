# 船舶证书管理系统快速启动指南

## 项目概述

本指南旨在帮助开发人员快速启动船舶证书管理系统的开发工作。系统基于ThinkPHP 6.x框架开发，采用模块化设计，按照优先级分阶段实施。

## 环境要求

### 基础环境
- **PHP**: 8.0+
- **MySQL**: 8.0+
- **Composer**: 最新版本
- **Web服务器**: Apache 2.4+ 或 Nginx 1.16+

### 推荐开发工具
- **IDE**: PhpStorm VS Code
- **数据库管理**: Navicat phpMyAdmin
- **API测试**: Postman Insomnia
- **版本控制**: Git

## 快速启动步骤

### 第一步：环境准备

#### 1.1 安装PHP环境
```bash
# Windows用户可以使用XAMPP或WAMP
# macOS用户可以使用MAMP或Homebrew
# Linux用户可以使用apt或yum

# 验证PHP版本
php -v
```

#### 1.2 安装MySQL
```bash
# 下载并安装MySQL 8.0
# 创建数据库
mysql -u root -p
CREATE DATABASE ship_certificate_system DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

#### 1.3 安装Composer
```bash
# 下载Composer
curl -sS https://getcomposer.org/installer | php

# 全局安装
mv composer.phar /usr/local/bin/composer

# 验证安装
composer --version
```

### 第二步：项目初始化

#### 2.1 创建ThinkPHP项目
```bash
# 创建项目目录
mkdir ship-certificate-system
cd ship-certificate-system

# 安装ThinkPHP框架
composer create-project topthink/think . 6.x

# 安装JWT扩展
composer require firebase/php-jwt

# 安装验证码扩展
composer require topthink/think-captcha

# 安装分页扩展
composer require topthink/think-paginator
```

#### 2.2 配置项目
```bash
# 复制环境配置文件
cp .example.env .env

# 编辑.env文件
vim .env
```

#### 2.3 环境配置示例
```env
[APP]
DEBUG = true
APP_TRACE = false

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

[LANG]
default_lang = zh-cn
```

### 第三步：数据库初始化

#### 3.1 创建核心表结构
```sql
-- 用户表
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL COMMENT '用户名',
  `password` varchar(255) NOT NULL COMMENT '密码',
  `real_name` varchar(50) NOT NULL COMMENT '真实姓名',
  `email` varchar(100) DEFAULT NULL COMMENT '邮箱',
  `phone` varchar(20) DEFAULT NULL COMMENT '手机号',
  `role_type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '角色类型：1-船舶公司，2-船员，3-监管部门',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-正常，0-禁用',
  `create_time` datetime NOT NULL COMMENT '创建时间',
  `update_time` datetime NOT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

-- 船舶信息表
CREATE TABLE `ships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ship_name` varchar(100) NOT NULL COMMENT '船舶名称',
  `ship_code` varchar(50) NOT NULL COMMENT '船舶编码',
  `imo_number` varchar(20) DEFAULT NULL COMMENT 'IMO编号',
  `ship_type` varchar(50) DEFAULT NULL COMMENT '船舶类型',
  `build_year` int(4) DEFAULT NULL COMMENT '建造年份',
  `deadweight` decimal(10,2) DEFAULT NULL COMMENT '载重吨',
  `company_id` int(11) NOT NULL COMMENT '所属公司ID',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-正常，0-停运，2-维修',
  `create_time` datetime NOT NULL COMMENT '创建时间',
  `update_time` datetime NOT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_ship_code` (`ship_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='船舶信息表';

-- 证书类型表
CREATE TABLE `certificate_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type_name` varchar(100) NOT NULL COMMENT '证书类型名称',
  `type_code` varchar(50) NOT NULL COMMENT '证书类型编码',
  `category` tinyint(1) NOT NULL DEFAULT '1' COMMENT '分类：1-船舶证书，2-船员证书',
  `valid_period` int(11) NOT NULL DEFAULT '0' COMMENT '有效期（月），0表示永久',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-启用，0-禁用',
  `create_time` datetime NOT NULL COMMENT '创建时间',
  `update_time` datetime NOT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_type_code` (`type_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='证书类型表';

-- 证书信息表
CREATE TABLE `certificates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `certificate_no` varchar(100) NOT NULL COMMENT '证书编号',
  `certificate_type_id` int(11) NOT NULL COMMENT '证书类型ID',
  `ship_id` int(11) DEFAULT NULL COMMENT '船舶ID',
  `issue_date` date NOT NULL COMMENT '发证日期',
  `expire_date` date DEFAULT NULL COMMENT '到期日期',
  `issue_authority` varchar(100) DEFAULT NULL COMMENT '发证机关',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-有效，2-即将到期，3-已过期，4-已归档',
  `create_time` datetime NOT NULL COMMENT '创建时间',
  `update_time` datetime NOT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_certificate_no` (`certificate_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='证书信息表';
```

#### 3.2 插入初始数据
```sql
-- 插入默认管理员
INSERT INTO `users` (`username`, `password`, `real_name`, `role_type`, `status`, `create_time`, `update_time`) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '系统管理员', 3, 1, NOW(), NOW());

-- 插入基础证书类型
INSERT INTO `certificate_types` (`type_name`, `type_code`, `category`, `valid_period`, `status`, `create_time`, `update_time`) VALUES
('船舶安全证书', 'SHIP_SAFETY', 1, 12, 1, NOW(), NOW()),
('船舶检验证书', 'SHIP_INSPECTION', 1, 24, 1, NOW(), NOW()),
('船员适任证书', 'CREW_COMPETENCY', 2, 60, 1, NOW(), NOW()),
('船员健康证书', 'CREW_HEALTH', 2, 24, 1, NOW(), NOW());
```

### 第四步：核心代码实现

#### 4.1 创建基础控制器
```php
<?php
// app/controller/BaseController.php
namespace app\controller;

use app\BaseController as ThinkBaseController;
use think\facade\Config;

class BaseController extends ThinkBaseController
{
    protected function initialize()
    {
        parent::initialize();
        // 初始化代码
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

#### 4.2 创建用户模型
```php
<?php
// app/model/User.php
namespace app\model;

use think\Model;
use think\facade\Hash;

class User extends Model
{
    protected $table = 'users';
    
    // 密码加密
    public function setPasswordAttr($value)
    {
        return Hash::make($value);
    }
    
    // 密码验证
    public function checkPassword($password)
    {
        return Hash::check($password, $this->password);
    }
    
    // 获取用户信息
    public function getUserInfo($userId)
    {
        return $this->where('id', $userId)->find();
    }
}
```

#### 4.3 创建认证控制器
```php
<?php
// app/controller/api/Auth.php
namespace app\controller\api;

use app\controller\BaseController;
use app\model\User;
use Firebase\JWT\JWT;

class Auth extends BaseController
{
    // 用户登录
    public function login()
    {
        $username = $this->request->post('username');
        $password = $this->request->post('password');
        
        if (empty($username) || empty($password)) {
            return $this->error('用户名和密码不能为空');
        }
        
        $user = User::where('username', $username)->find();
        if (!$user || !$user->checkPassword($password)) {
            return $this->error('用户名或密码错误');
        }
        
        if ($user->status != 1) {
            return $this->error('账号已被禁用');
        }
        
        // 生成JWT令牌
        $payload = [
            'user_id' => $user->id,
            'username' => $user->username,
            'role_type' => $user->role_type,
            'exp' => time() + 7200 // 2小时过期
        ];
        
        $token = JWT::encode($payload, config('app.jwt_key'), 'HS256');
        
        return $this->success('登录成功', [
            'user_id' => $user->id,
            'username' => $user->username,
            'real_name' => $user->real_name,
            'role_type' => $user->role_type,
            'token' => $token
        ]);
    }
    
    // 用户退出
    public function logout()
    {
        return $this->success('退出成功');
    }
}
```

#### 4.4 配置路由
```php
<?php
// route/app.php
use think\facade\Route;

// 认证路由
Route::group('api/auth', function () {
    Route::post('login', 'api.Auth/login');
    Route::post('logout', 'api.Auth/logout');
});

// 测试路由
Route::get('test', function () {
    return '船舶证书管理系统运行正常！';
});
```

### 第五步：项目测试

#### 5.1 启动项目
```bash
# 开发模式启动
php think run

# 或者使用Web服务器配置虚拟主机
# 访问地址：http://localhost:8000
```

#### 5.2 测试API接口
```bash
# 测试基础连接
curl http://localhost:8000/test

# 测试登录接口
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"password"}'
```

#### 5.3 使用Postman测试
1. 创建新的请求
2. 设置请求方法为POST
3. 设置URL为：`http://localhost:8000/api/auth/login`
4. 设置Headers：`Content-Type: application/json`
5. 设置Body：`{"username":"admin","password":"password"}`
6. 发送请求查看响应

## 开发规范

### 代码规范
- 遵循PSR-4自动加载规范
- 使用驼峰命名法
- 类名首字母大写
- 方法和变量名首字母小写
- 常量使用大写字母和下划线

### 文件组织
```
app/
├── controller/          # 控制器目录
│   ├── admin/          # 后台控制器
│   ├── api/            # API控制器
│   └── index/          # 前台控制器
├── model/              # 模型目录
├── service/            # 服务层目录
├── validate/           # 验证器目录
├── middleware/         # 中间件目录
└── common/             # 公共函数目录
```

### 注释规范
```php
/**
 * 用户认证控制器
 * 
 * @package app\controller\api
 * @author  开发者姓名
 * @version 1.0.0
 */
class Auth extends BaseController
{
    /**
     * 用户登录
     * 
     * @return \think\Response
     */
    public function login()
    {
        // 方法实现
    }
}
```

## 常见问题解决

### 1. 数据库连接失败
- 检查.env文件中的数据库配置
- 确认MySQL服务已启动
- 检查数据库用户权限

### 2. JWT令牌错误
- 确认已安装firebase/php-jwt扩展
- 检查JWT密钥配置
- 确认令牌格式正确

### 3. 路由访问失败
- 检查路由配置文件
- 确认URL重写规则
- 检查Web服务器配置

### 4. 权限问题
- 检查目录权限
- 确认文件所有者
- 检查PHP用户权限

## 下一步开发计划

1. **完成最高优先级任务**（1-4）
   - 项目基础框架搭建
   - 数据库核心表结构创建
   - 用户认证核心功能实现
   - 基础权限控制框架实现

2. **继续高优先级任务**（5-9）
   - 船舶信息管理基础模块
   - 证书类型管理基础模块
   - 证书信息管理核心模块
   - 证书申请基础流程
   - 审批流程核心引擎

3. **参考详细文档**
   - [`task_framework.md`](task_framework.md) - 详细任务框架
   - [`database_design.md`](database_design.md) - 数据库设计
   - [`api_design.md`](api_design.md) - API接口设计
   - [`system_architecture.md`](system_architecture.md) - 系统架构

## 技术支持

### 官方文档
- [ThinkPHP 6.0 完全开发手册](https://www.kancloud.cn/manual/thinkphp6_0/content)
- [MySQL 8.0 参考手册](https://dev.mysql.com/doc/refman/8.0/en/)
- [PHP 8.0 官方文档](https://www.php.net/docs.php)

### 社区资源
- ThinkPHP 官方社区
- PHP 中文社区
- Stack Overflow

## 项目提交规范

### Git提交信息格式
```
type(scope): description

[optional body]

[optional footer]
```

### 类型说明
- feat: 新功能
- fix: 修复bug
- docs: 文档更新
- style: 代码格式调整
- refactor: 代码重构
- test: 测试相关
- chore: 构建过程或辅助工具的变动

### 示例
```
feat(auth): 添加用户登录功能

- 实现用户认证逻辑
- 添加JWT令牌生成
- 完善错误处理机制

Closes #1
```

---

祝您开发顺利！如有问题，请参考相关文档或联系项目团队。