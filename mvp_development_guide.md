# 船舶证书管理系统MVP开发指南

## MVP概述

本指南专注于开发船舶证书管理系统的最小可行产品（MVP），包含最核心的功能，让系统能够快速运行起来，然后再逐步完善其他功能。

## MVP核心功能

### 必须实现的核心功能
1. **用户注册登录** - 用户可以注册账户并登录系统
2. **管理员账户** - 创建管理员账户进行系统管理
3. **用户管理** - 基础的用户增删改查功能
4. **证书管理** - 证书信息的增删改查功能
5. **证书上传** - 证书文件的上传和管理功能
6. **基础界面** - 简单的用户界面和交互

### 暂时不实现的功能
- 船舶信息管理
- 证书申请审批流程
- 复杂的权限控制
- 统计报表
- 到期提醒
- 界面美化

## MVP开发步骤

### 第一步：项目基础环境搭建

#### 1.1 创建ThinkPHP项目
```bash
# 创建项目
composer create-project topthink/think ship-certificate-mvp
cd ship-certificate-mvp

# 安装必要扩展
composer require firebase/php-jwt
composer require topthink/think-captcha
composer require topthink/think-view
```

#### 1.2 基础配置
```env
# .env 文件配置
[APP]
DEBUG = true
APP_TRACE = false

[DATABASE]
TYPE = mysql
HOSTNAME = 127.0.0.1
DATABASE = ship_certificate_mvp
USERNAME = root
PASSWORD = your_password
HOSTPORT = 3306
CHARSET = utf8mb4

[LANG]
default_lang = zh-cn
```

### 第二步：核心数据库设计

#### 2.1 创建核心数据表
```sql
-- 用户表
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL COMMENT '用户名',
  `password` varchar(255) NOT NULL COMMENT '密码',
  `real_name` varchar(50) NOT NULL COMMENT '真实姓名',
  `email` varchar(100) DEFAULT NULL COMMENT '邮箱',
  `phone` varchar(20) DEFAULT NULL COMMENT '手机号',
  `role` varchar(20) NOT NULL DEFAULT 'user' COMMENT '角色：admin-管理员，user-普通用户',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-正常，0-禁用',
  `create_time` datetime NOT NULL COMMENT '创建时间',
  `update_time` datetime NOT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

-- 证书表
CREATE TABLE `certificates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `certificate_name` varchar(200) NOT NULL COMMENT '证书名称',
  `certificate_no` varchar(100) NOT NULL COMMENT '证书编号',
  `certificate_type` varchar(100) NOT NULL COMMENT '证书类型',
  `issue_date` date DEFAULT NULL COMMENT '发证日期',
  `expire_date` date DEFAULT NULL COMMENT '到期日期',
  `issue_authority` varchar(100) DEFAULT NULL COMMENT '发证机关',
  `file_path` varchar(255) DEFAULT NULL COMMENT '证书文件路径',
  `user_id` int(11) NOT NULL COMMENT '所属用户ID',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-有效，2-已过期',
  `create_time` datetime NOT NULL COMMENT '创建时间',
  `update_time` datetime NOT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_certificate_no` (`certificate_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='证书表';

-- 插入默认管理员
INSERT INTO `users` (`username`, `password`, `real_name`, `role`, `status`, `create_time`, `update_time`) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '系统管理员', 'admin', 1, NOW(), NOW());
```

### 第三步：用户认证系统

#### 3.1 创建用户模型
```php
<?php
// app/model/User.php
namespace app\model;

use think\Model;
use think\facade\Hash;

class User extends Model
{
    // 设置表名
    protected $name = 'users';
    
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
    
    // 获取用户列表
    public static function getUserList($page = 1, $limit = 10)
    {
        return self::where('status', 1)
                   ->order('create_time', 'desc')
                   ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
}
```

#### 3.2 创建认证控制器
```php
<?php
// app/controller/Auth.php
namespace app\controller;

use app\model\User;
use Firebase\JWT\JWT;
use think\facade\View;

class Auth extends BaseController
{
    // 登录页面
    public function login()
    {
        if (request()->isPost()) {
            $username = input('post.username');
            $password = input('post.password');
            
            if (empty($username) || empty($password)) {
                return json(['code' => 400, 'msg' => '用户名和密码不能为空']);
            }
            
            $user = User::where('username', $username)->find();
            if (!$user || !$user->checkPassword($password)) {
                return json(['code' => 400, 'msg' => '用户名或密码错误']);
            }
            
            if ($user->status != 1) {
                return json(['code' => 400, 'msg' => '账号已被禁用']);
            }
            
            // 生成JWT令牌
            $payload = [
                'user_id' => $user->id,
                'username' => $user->username,
                'role' => $user->role,
                'exp' => time() + 7200
            ];
            
            $token = JWT::encode($payload, config('app.jwt_key', 'default_key'), 'HS256');
            
            session('user', $user->toArray());
            session('token', $token);
            
            return json(['code' => 200, 'msg' => '登录成功', 'data' => ['token' => $token]]);
        }
        
        return View::fetch('login');
    }
    
    // 注册页面
    public function register()
    {
        if (request()->isPost()) {
            $data = input('post.');
            
            // 验证数据
            if (empty($data['username']) || empty($data['password']) || empty($data['real_name'])) {
                return json(['code' => 400, 'msg' => '用户名、密码和真实姓名不能为空']);
            }
            
            // 检查用户名是否存在
            if (User::where('username', $data['username'])->find()) {
                return json(['code' => 400, 'msg' => '用户名已存在']);
            }
            
            // 创建用户
            $user = new User;
            $user->username = $data['username'];
            $user->password = $data['password'];
            $user->real_name = $data['real_name'];
            $user->email = $data['email'] ?? '';
            $user->phone = $data['phone'] ?? '';
            $user->role = 'user';
            $user->save();
            
            return json(['code' => 200, 'msg' => '注册成功']);
        }
        
        return View::fetch('register');
    }
    
    // 退出登录
    public function logout()
    {
        session('user', null);
        session('token', null);
        return redirect('/auth/login');
    }
}
```

### 第四步：证书管理功能

#### 4.1 创建证书模型
```php
<?php
// app/model/Certificate.php
namespace app\model;

use think\Model;

class Certificate extends Model
{
    // 设置表名
    protected $name = 'certificates';
    
    // 关联用户
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    
    // 获取证书列表
    public static function getCertificateList($page = 1, $limit = 10, $userId = null)
    {
        $query = self::where('status', 1);
        
        if ($userId) {
            $query->where('user_id', $userId);
        }
        
        return $query->with(['user'])
                    ->order('create_time', 'desc')
                    ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
    
    // 添加证书
    public static function addCertificate($data)
    {
        $certificate = new self;
        $certificate->certificate_name = $data['certificate_name'];
        $certificate->certificate_no = $data['certificate_no'];
        $certificate->certificate_type = $data['certificate_type'];
        $certificate->issue_date = $data['issue_date'];
        $certificate->expire_date = $data['expire_date'] ?? null;
        $certificate->issue_authority = $data['issue_authority'] ?? '';
        $certificate->user_id = $data['user_id'];
        $certificate->save();
        
        return $certificate;
    }
}
```

#### 4.2 创建证书控制器
```php
<?php
// app/controller/Certificate.php
namespace app\controller;

use app\model\Certificate;
use think\facade\View;
use think\facade\Filesystem;

class Certificate extends BaseController
{
    // 证书列表
    public function index()
    {
        $page = input('get.page', 1);
        $limit = input('get.limit', 10);
        $userId = session('user.role') === 'admin' ? null : session('user.id');
        
        $certificates = Certificate::getCertificateList($page, $limit, $userId);
        
        return View::fetch('index', [
            'certificates' => $certificates,
            'user' => session('user')
        ]);
    }
    
    // 添加证书页面
    public function add()
    {
        if (request()->isPost()) {
            $data = input('post.');
            
            // 验证数据
            if (empty($data['certificate_name']) || empty($data['certificate_no']) || empty($data['certificate_type'])) {
                return json(['code' => 400, 'msg' => '证书名称、编号和类型不能为空']);
            }
            
            // 检查证书编号是否存在
            if (Certificate::where('certificate_no', $data['certificate_no'])->find()) {
                return json(['code' => 400, 'msg' => '证书编号已存在']);
            }
            
            $data['user_id'] = session('user.id');
            
            // 处理文件上传
            if (request()->file('certificate_file')) {
                $file = request()->file('certificate_file');
                $savename = \think\facade\Filesystem::putFile('certificates', $file);
                $data['file_path'] = $savename;
            }
            
            Certificate::addCertificate($data);
            
            return json(['code' => 200, 'msg' => '证书添加成功']);
        }
        
        return View::fetch('add');
    }
    
    // 编辑证书
    public function edit($id)
    {
        $certificate = Certificate::find($id);
        if (!$certificate) {
            return redirect('/certificate/index')->with('error', '证书不存在');
        }
        
        // 权限检查
        if (session('user.role') !== 'admin' && $certificate->user_id != session('user.id')) {
            return redirect('/certificate/index')->with('error', '无权限操作');
        }
        
        if (request()->isPost()) {
            $data = input('post.');
            
            // 验证数据
            if (empty($data['certificate_name']) || empty($data['certificate_no']) || empty($data['certificate_type'])) {
                return json(['code' => 400, 'msg' => '证书名称、编号和类型不能为空']);
            }
            
            // 检查证书编号是否存在（排除当前证书）
            if (Certificate::where('certificate_no', $data['certificate_no'])->where('id', '<>', $id)->find()) {
                return json(['code' => 400, 'msg' => '证书编号已存在']);
            }
            
            // 处理文件上传
            if (request()->file('certificate_file')) {
                $file = request()->file('certificate_file');
                $savename = \think\facade\Filesystem::putFile('certificates', $file);
                $data['file_path'] = $savename;
            }
            
            $certificate->save($data);
            
            return json(['code' => 200, 'msg' => '证书更新成功']);
        }
        
        return View::fetch('edit', ['certificate' => $certificate]);
    }
    
    // 删除证书
    public function delete($id)
    {
        $certificate = Certificate::find($id);
        if (!$certificate) {
            return json(['code' => 400, 'msg' => '证书不存在']);
        }
        
        // 权限检查
        if (session('user.role') !== 'admin' && $certificate->user_id != session('user.id')) {
            return json(['code' => 400, 'msg' => '无权限操作']);
        }
        
        $certificate->delete();
        
        return json(['code' => 200, 'msg' => '证书删除成功']);
    }
}
```

### 第五步：基础前端界面

#### 5.1 创建基础布局模板
```html
<!-- app/view/layout.html -->
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>船舶证书管理系统</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="/">船舶证书管理系统</a>
            <div class="navbar-nav ms-auto">
                {if session('user')}
                    <span class="navbar-text me-3">欢迎，{:session('user.real_name')}</span>
                    <a class="nav-link" href="/auth/logout">退出</a>
                {else}
                    <a class="nav-link" href="/auth/login">登录</a>
                    <a class="nav-link" href="/auth/register">注册</a>
                {/if}
            </div>
        </div>
    </nav>
    
    <div class="container mt-4">
        {if session('user')}
            <div class="row">
                <div class="col-md-3">
                    <div class="list-group">
                        <a href="/certificate/index" class="list-group-item list-group-item-action">证书管理</a>
                        {if session('user.role') == 'admin'}
                            <a href="/user/index" class="list-group-item list-group-item-action">用户管理</a>
                        {/if}
                    </div>
                </div>
                <div class="col-md-9">
                    {__CONTENT__}
                </div>
            </div>
        {else}
            {__CONTENT__}
        {/if}
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
```

#### 5.2 创建登录页面
```html
<!-- app/view/auth/login.html -->
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>登录 - 船舶证书管理系统</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="text-center">用户登录</h4>
                    </div>
                    <div class="card-body">
                        <form id="loginForm">
                            <div class="mb-3">
                                <label for="username" class="form-label">用户名</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">密码</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">登录</button>
                            </div>
                        </form>
                        <div class="text-center mt-3">
                            <a href="/auth/register">没有账号？立即注册</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('/auth/login', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.code === 200) {
                    alert('登录成功');
                    window.location.href = '/certificate/index';
                } else {
                    alert(data.msg);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('登录失败，请重试');
            });
        });
    </script>
</body>
</html>
```

#### 5.3 创建证书列表页面
```html
<!-- app/view/certificate/index.html -->
{extend name="layout"}

{block name="content"}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>证书管理</h4>
    <a href="/certificate/add" class="btn btn-primary">添加证书</a>
</div>

<div class="table-responsive">
    <table class="table table-striped">
        <thead>
            <tr>
                <th>证书名称</th>
                <th>证书编号</th>
                <th>证书类型</th>
                <th>发证日期</th>
                <th>到期日期</th>
                <th>发证机关</th>
                {if session('user.role') == 'admin'}
                <th>所属用户</th>
                {/if}
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            {foreach $certificates as $certificate}
            <tr>
                <td>{$certificate.certificate_name}</td>
                <td>{$certificate.certificate_no}</td>
                <td>{$certificate.certificate_type}</td>
                <td>{$certificate.issue_date}</td>
                <td>{$certificate.expire_date ?? '-'}</td>
                <td>{$certificate.issue_authority ?? '-'}</td>
                {if session('user.role') == 'admin'}
                <td>{$certificate.user.real_name}</td>
                {/if}
                <td>
                    <a href="/certificate/edit/{$certificate.id}" class="btn btn-sm btn-outline-primary">编辑</a>
                    <button onclick="deleteCertificate({$certificate.id})" class="btn btn-sm btn-outline-danger">删除</button>
                    {if $certificate.file_path}
                    <a href="/certificate/download/{$certificate.id}" class="btn btn-sm btn-outline-success">下载</a>
                    {/if}
                </td>
            </tr>
            {/foreach}
        </tbody>
    </table>
</div>

{$certificates|raw}
{/block}

{block name="script"}
<script>
function deleteCertificate(id) {
    if (confirm('确定要删除这个证书吗？')) {
        fetch('/certificate/delete/' + id, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.code === 200) {
                alert('删除成功');
                location.reload();
            } else {
                alert(data.msg);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('删除失败，请重试');
        });
    }
}
</script>
{/block}
```

### 第六步：路由配置

```php
<?php
// route/app.php
use think\facade\Route;

// 认证路由
Route::group('auth', function () {
    Route::get('login', 'Auth/login');
    Route::post('login', 'Auth/login');
    Route::get('register', 'Auth/register');
    Route::post('register', 'Auth/register');
    Route::get('logout', 'Auth/logout');
});

// 证书路由
Route::group('certificate', function () {
    Route::get('index', 'Certificate/index');
    Route::get('add', 'Certificate/add');
    Route::post('add', 'Certificate/add');
    Route::get('edit/:id', 'Certificate/edit');
    Route::post('edit/:id', 'Certificate/edit');
    Route::delete('delete/:id', 'Certificate/delete');
    Route::get('download/:id', 'Certificate/download');
})->middleware('auth');

// 用户管理路由（仅管理员）
Route::group('user', function () {
    Route::get('index', 'User/index');
    Route::get('add', 'User/add');
    Route::post('add', 'User/add');
    Route::get('edit/:id', 'User/edit');
    Route::post('edit/:id', 'User/edit');
    Route::delete('delete/:id', 'User/delete');
})->middleware('auth')->middleware('admin');

// 首页路由
Route::get('/', function () {
    if (session('user')) {
        return redirect('/certificate/index');
    } else {
        return redirect('/auth/login');
    }
});
```

## MVP测试清单

### 功能测试
- [ ] 用户可以正常注册
- [ ] 用户可以正常登录
- [ ] 管理员可以登录
- [ ] 用户可以添加证书
- [ ] 用户可以编辑证书
- [ ] 用户可以删除证书
- [ ] 用户可以上传证书文件
- [ ] 管理员可以管理用户
- [ ] 权限控制正常

### 界面测试
- [ ] 登录页面显示正常
- [ ] 注册页面显示正常
- [ ] 证书列表页面显示正常
- [ ] 证书添加页面显示正常
- [ ] 证书编辑页面显示正常

### 文件上传测试
- [ ] 证书文件可以正常上传
- [ ] 证书文件可以正常下载
- [ ] 文件类型验证正常
- [ ] 文件大小限制正常

## 部署说明

### 本地开发环境
```bash
# 启动开发服务器
php think run

# 访问地址
http://localhost:8000
```

### 生产环境部署
1. 配置Web服务器（Apache/Nginx）
2. 设置域名和SSL证书
3. 配置生产环境变量
4. 设置文件上传目录权限
5. 配置定时任务（如需要）

## 后续扩展计划

在MVP完成后，可以按照以下顺序逐步添加功能：

1. **船舶信息管理** - 添加船舶信息管理功能
2. **证书类型管理** - 添加证书类型分类管理
3. **申请审批流程** - 添加证书申请和审批流程
4. **查询筛选功能** - 添加高级查询和筛选功能
5. **到期提醒系统** - 添加证书到期提醒功能
6. **统计报表** - 添加各类统计报表
7. **界面美化** - 优化用户界面和用户体验
8. **移动端适配** - 添加响应式设计支持

---

通过这个MVP开发指南，可以快速搭建一个可运行的船舶证书管理系统核心功能，为后续功能扩展奠定基础。