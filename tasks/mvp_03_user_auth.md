# MVP-03: 用户注册登录功能实现

## 任务概述

实现用户注册、登录、退出等基础认证功能，包括JWT令牌认证、会话管理、密码加密等安全机制。

## 前置条件

- 已完成MVP-01：项目基础环境搭建
- 已完成MVP-02：核心数据库表结构创建
- 数据库连接正常
- JWT扩展已安装

## 具体步骤

### 1. 创建认证中间件

#### 1.1 创建认证中间件
创建`app/middleware/AuthMiddleware.php`：
```php
<?php
namespace app\middleware;

use app\model\User;
use Firebase\JWT\JWT;
use think\facade\Config;

class AuthMiddleware
{
    /**
     * 处理请求
     *
     * @param \think\Request $request
     * @param \Closure       $next
     * @return mixed
     */
    public function handle($request, \Closure $next)
    {
        // 获取token
        $token = $request->header('Authorization');
        if (!$token) {
            // 尝试从session获取
            $token = session('token');
        }
        
        if (!$token) {
            return $this->unauthorized('未提供认证令牌');
        }
        
        // 移除Bearer前缀
        if (strpos($token, 'Bearer ') === 0) {
            $token = substr($token, 7);
        }
        
        try {
            // 验证JWT令牌
            $payload = JWT::decode($token, Config::get('app.jwt_key'), ['HS256']);
            
            // 获取用户信息
            $user = User::find($payload->user_id);
            if (!$user || $user->status != 1) {
                return $this->unauthorized('用户不存在或已被禁用');
            }
            
            // 将用户信息添加到请求中
            $request->user = $user;
            
            return $next($request);
            
        } catch (\Exception $e) {
            return $this->unauthorized('认证令牌无效');
        }
    }
    
    /**
     * 返回未授权响应
     */
    private function unauthorized($message = '未授权访问')
    {
        return json([
            'code' => 401,
            'message' => $message,
            'data' => [],
            'timestamp' => date('Y-m-d H:i:s')
        ])->code(401);
    }
}
```

#### 1.2 创建管理员权限中间件
创建`app/middleware/AdminMiddleware.php`：
```php
<?php
namespace app\middleware;

class AdminMiddleware
{
    /**
     * 处理请求
     *
     * @param \think\Request $request
     * @param \Closure       $next
     * @return mixed
     */
    public function handle($request, \Closure $next)
    {
        $user = $request->user;
        
        if (!$user || $user->role !== 'admin') {
            return json([
                'code' => 403,
                'message' => '权限不足',
                'data' => [],
                'timestamp' => date('Y-m-d H:i:s')
            ])->code(403);
        }
        
        return $next($request);
    }
}
```

### 2. 创建认证控制器

#### 2.1 创建认证控制器
创建`app/controller/Auth.php`：
```php
<?php
namespace app\controller;

use app\model\User;
use Firebase\JWT\JWT;
use think\facade\Config;
use think\facade\Session;
use think\facade\View;

class Auth extends BaseController
{
    /**
     * 登录页面
     */
    public function login()
    {
        if (request()->isPost()) {
            return $this->doLogin();
        }
        
        // 如果已登录，跳转到首页
        if (Session::has('user')) {
            return redirect('/certificate/index');
        }
        
        return View::fetch('auth/login');
    }
    
    /**
     * 执行登录
     */
    private function doLogin()
    {
        $username = input('post.username');
        $password = input('post.password');
        $remember = input('post.remember', 0);
        
        // 验证数据
        if (empty($username) || empty($password)) {
            return $this->error('用户名和密码不能为空');
        }
        
        // 查找用户
        $user = User::where('username', $username)->find();
        if (!$user) {
            return $this->error('用户名或密码错误');
        }
        
        // 验证密码
        if (!$user->checkPassword($password)) {
            return $this->error('用户名或密码错误');
        }
        
        // 检查用户状态
        if ($user->status != 1) {
            return $this->error('账号已被禁用');
        }
        
        // 更新最后登录信息
        $user->last_login_time = date('Y-m-d H:i:s');
        $user->last_login_ip = request()->ip();
        $user->save();
        
        // 生成JWT令牌
        $expireTime = $remember ? time() + 7 * 24 * 3600 : time() + 2 * 3600; // 记住我则7天，否则2小时
        $payload = [
            'user_id' => $user->id,
            'username' => $user->username,
            'role' => $user->role,
            'exp' => $expireTime
        ];
        
        $token = JWT::encode($payload, Config::get('app.jwt_key'), 'HS256');
        
        // 保存到session
        Session::set('user', $user->toArray());
        Session::set('token', $token);
        
        // 记录操作日志
        $this->recordLog($user->id, $user->username, 'login', 'auth', '用户登录');
        
        return $this->success('登录成功', [
            'user' => $user->toArray(),
            'token' => $token,
            'expire_time' => date('Y-m-d H:i:s', $expireTime)
        ]);
    }
    
    /**
     * 注册页面
     */
    public function register()
    {
        if (request()->isPost()) {
            return $this->doRegister();
        }
        
        return View::fetch('auth/register');
    }
    
    /**
     * 执行注册
     */
    private function doRegister()
    {
        $data = input('post.');
        
        // 验证数据
        $validate = [
            'username' => 'require|length:3,50|unique:users',
            'password' => 'require|length:6,20',
            'confirm_password' => 'require|confirm:password',
            'real_name' => 'require|length:2,50',
            'email' => 'email|unique:users',
            'phone' => 'mobile|unique:users',
        ];
        
        $message = [
            'username.require' => '用户名不能为空',
            'username.length' => '用户名长度必须在3-50个字符之间',
            'username.unique' => '用户名已存在',
            'password.require' => '密码不能为空',
            'password.length' => '密码长度必须在6-20个字符之间',
            'confirm_password.require' => '确认密码不能为空',
            'confirm_password.confirm' => '两次输入的密码不一致',
            'real_name.require' => '真实姓名不能为空',
            'real_name.length' => '真实姓名长度必须在2-50个字符之间',
            'email.email' => '邮箱格式不正确',
            'email.unique' => '邮箱已存在',
            'phone.mobile' => '手机号格式不正确',
            'phone.unique' => '手机号已存在',
        ];
        
        try {
            $this->validate($data, $validate, $message);
        } catch (\think\exception\ValidateException $e) {
            return $this->error($e->getMessage());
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
        
        // 记录操作日志
        $this->recordLog($user->id, $user->username, 'register', 'auth', '用户注册');
        
        return $this->success('注册成功，请登录');
    }
    
    /**
     * 退出登录
     */
    public function logout()
    {
        $user = Session::get('user');
        
        if ($user) {
            // 记录操作日志
            $this->recordLog($user['id'], $user['username'], 'logout', 'auth', '用户退出');
        }
        
        // 清除session
        Session::clear();
        
        return $this->success('退出成功');
    }
    
    /**
     * 刷新令牌
     */
    public function refresh()
    {
        $user = Session::get('user');
        if (!$user) {
            return $this->error('用户未登录');
        }
        
        // 生成新的JWT令牌
        $expireTime = time() + 2 * 3600;
        $payload = [
            'user_id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'exp' => $expireTime
        ];
        
        $token = JWT::encode($payload, Config::get('app.jwt_key'), 'HS256');
        
        // 更新session
        Session::set('token', $token);
        
        return $this->success('令牌刷新成功', [
            'token' => $token,
            'expire_time' => date('Y-m-d H:i:s', $expireTime)
        ]);
    }
    
    /**
     * 获取当前用户信息
     */
    public function profile()
    {
        $user = Session::get('user');
        if (!$user) {
            return $this->error('用户未登录');
        }
        
        // 获取完整的用户信息
        $userInfo = User::find($user['id']);
        
        return $this->success('获取成功', $userInfo->toArray());
    }
    
    /**
     * 修改密码
     */
    public function changePassword()
    {
        $user = Session::get('user');
        if (!$user) {
            return $this->error('用户未登录');
        }
        
        $oldPassword = input('post.old_password');
        $newPassword = input('post.new_password');
        $confirmPassword = input('post.confirm_password');
        
        // 验证数据
        if (empty($oldPassword) || empty($newPassword) || empty($confirmPassword)) {
            return $this->error('所有密码字段都不能为空');
        }
        
        if ($newPassword !== $confirmPassword) {
            return $this->error('两次输入的新密码不一致');
        }
        
        if (strlen($newPassword) < 6) {
            return $this->error('新密码长度不能少于6位');
        }
        
        // 验证旧密码
        $userInfo = User::find($user['id']);
        if (!$userInfo->checkPassword($oldPassword)) {
            return $this->error('旧密码不正确');
        }
        
        // 更新密码
        $userInfo->password = $newPassword;
        $userInfo->save();
        
        // 记录操作日志
        $this->recordLog($user['id'], $user['username'], 'change_password', 'auth', '修改密码');
        
        return $this->success('密码修改成功');
    }
    
    /**
     * 记录操作日志
     */
    private function recordLog($userId, $username, $action, $module, $description)
    {
        try {
            $log = [
                'user_id' => $userId,
                'username' => $username,
                'action' => $action,
                'module' => $module,
                'description' => $description,
                'ip_address' => request()->ip(),
                'user_agent' => request()->header('User-Agent'),
                'request_data' => json_encode(request()->post()),
                'create_time' => date('Y-m-d H:i:s')
            ];
            
            \think\facade\Db::name('operation_logs')->insert($log);
        } catch (\Exception $e) {
            // 日志记录失败不影响主要功能
        }
    }
}
```

### 3. 创建认证服务类

#### 3.1 创建认证服务类
创建`app/service/AuthService.php`：
```php
<?php
namespace app\service;

use app\model\User;
use Firebase\JWT\JWT;
use think\facade\Config;
use think\facade\Session;

class AuthService
{
    /**
     * 用户登录
     */
    public static function login($username, $password, $remember = false)
    {
        // 查找用户
        $user = User::where('username', $username)->find();
        if (!$user) {
            return ['code' => 400, 'msg' => '用户名或密码错误'];
        }
        
        // 验证密码
        if (!$user->checkPassword($password)) {
            return ['code' => 400, 'msg' => '用户名或密码错误'];
        }
        
        // 检查用户状态
        if ($user->status != 1) {
            return ['code' => 400, 'msg' => '账号已被禁用'];
        }
        
        // 更新最后登录信息
        $user->last_login_time = date('Y-m-d H:i:s');
        $user->last_login_ip = request()->ip();
        $user->save();
        
        // 生成JWT令牌
        $expireTime = $remember ? time() + 7 * 24 * 3600 : time() + 2 * 3600;
        $payload = [
            'user_id' => $user->id,
            'username' => $user->username,
            'role' => $user->role,
            'exp' => $expireTime
        ];
        
        $token = JWT::encode($payload, Config::get('app.jwt_key'), 'HS256');
        
        // 保存到session
        Session::set('user', $user->toArray());
        Session::set('token', $token);
        
        return [
            'code' => 200,
            'msg' => '登录成功',
            'data' => [
                'user' => $user->toArray(),
                'token' => $token,
                'expire_time' => date('Y-m-d H:i:s', $expireTime)
            ]
        ];
    }
    
    /**
     * 用户注册
     */
    public static function register($data)
    {
        // 检查用户名是否存在
        if (User::where('username', $data['username'])->find()) {
            return ['code' => 400, 'msg' => '用户名已存在'];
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
        
        return ['code' => 200, 'msg' => '注册成功'];
    }
    
    /**
     * 验证JWT令牌
     */
    public static function validateToken($token)
    {
        try {
            $payload = JWT::decode($token, Config::get('app.jwt_key'), ['HS256']);
            return $payload;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * 获取当前登录用户
     */
    public static function getCurrentUser()
    {
        return Session::get('user');
    }
    
    /**
     * 检查用户是否已登录
     */
    public static function isLoggedIn()
    {
        return Session::has('user');
    }
    
    /**
     * 检查用户是否为管理员
     */
    public static function isAdmin()
    {
        $user = Session::get('user');
        return $user && $user['role'] === 'admin';
    }
    
    /**
     * 用户退出
     */
    public static function logout()
    {
        Session::clear();
        return ['code' => 200, 'msg' => '退出成功'];
    }
}
```

### 4. 创建前端视图

#### 4.1 创建登录页面
创建`app/view/auth/login.html`：
```html
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>登录 - 船舶证书管理系统</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            width: 100%;
            max-width: 400px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            padding: 2rem;
        }
        .login-body {
            padding: 2rem;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <h3>船舶证书管理系统</h3>
            <p class="mb-0">用户登录</p>
        </div>
        <div class="login-body">
            <form id="loginForm">
                <div class="mb-3">
                    <label for="username" class="form-label">用户名</label>
                    <input type="text" class="form-control" id="username" name="username" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">密码</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                    <label class="form-check-label" for="remember">记住我</label>
                </div>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">登录</button>
                </div>
                <div class="text-center mt-3">
                    <a href="/auth/register">没有账号？立即注册</a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            // 显示加载状态
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> 登录中...';
            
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
            })
            .finally(() => {
                // 恢复按钮状态
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
        });
    </script>
</body>
</html>
```

#### 4.2 创建注册页面
创建`app/view/auth/register.html`：
```html
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>注册 - 船舶证书管理系统</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            min-height: 100vh;
            padding: 2rem 0;
        }
        .register-card {
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .register-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            padding: 2rem;
        }
        .register-body {
            padding: 2rem;
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="register-header">
            <h3>船舶证书管理系统</h3>
            <p class="mb-0">用户注册</p>
        </div>
        <div class="register-body">
            <form id="registerForm">
                <div class="mb-3">
                    <label for="username" class="form-label">用户名 <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="username" name="username" required>
                    <div class="form-text">3-50个字符，只能包含字母、数字和下划线</div>
                </div>
                <div class="mb-3">
                    <label for="real_name" class="form-label">真实姓名 <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="real_name" name="real_name" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">邮箱</label>
                    <input type="email" class="form-control" id="email" name="email">
                </div>
                <div class="mb-3">
                    <label for="phone" class="form-label">手机号</label>
                    <input type="tel" class="form-control" id="phone" name="phone">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">密码 <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="password" name="password" required>
                    <div class="form-text">至少6个字符</div>
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">确认密码 <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                </div>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">注册</button>
                </div>
                <div class="text-center mt-3">
                    <a href="/auth/login">已有账号？立即登录</a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            // 验证密码
            const password = formData.get('password');
            const confirmPassword = formData.get('confirm_password');
            if (password !== confirmPassword) {
                alert('两次输入的密码不一致');
                return;
            }
            
            // 显示加载状态
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> 注册中...';
            
            fetch('/auth/register', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.code === 200) {
                    alert('注册成功，请登录');
                    window.location.href = '/auth/login';
                } else {
                    alert(data.msg);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('注册失败，请重试');
            })
            .finally(() => {
                // 恢复按钮状态
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
        });
    </script>
</body>
</html>
```

### 5. 配置路由

#### 5.1 配置认证路由
在`route/app.php`中添加认证路由：
```php
<?php
use think\facade\Route;

// 认证路由（不需要登录）
Route::group('auth', function () {
    Route::get('login', 'Auth/login');
    Route::post('login', 'Auth/login');
    Route::get('register', 'Auth/register');
    Route::post('register', 'Auth/register');
    Route::get('logout', 'Auth/logout');
});

// 需要登录的认证路由
Route::group('auth', function () {
    Route::post('refresh', 'Auth/refresh');
    Route::get('profile', 'Auth/profile');
    Route::post('change-password', 'Auth/changePassword');
})->middleware('auth');
```

## 代码示例

### JWT工具类
创建`app/common/JwtAuth.php`：
```php
<?php
namespace app\common;

use Firebase\JWT\JWT;
use think\facade\Config;

class JwtAuth
{
    /**
     * 生成JWT令牌
     */
    public static function createToken($payload)
    {
        return JWT::encode($payload, Config::get('app.jwt_key'), 'HS256');
    }
    
    /**
     * 验证JWT令牌
     */
    public static function verifyToken($token)
    {
        try {
            return JWT::decode($token, Config::get('app.jwt_key'), ['HS256']);
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * 从请求头获取令牌
     */
    public static function getTokenFromRequest($request)
    {
        $token = $request->header('Authorization');
        if ($token && strpos($token, 'Bearer ') === 0) {
            return substr($token, 7);
        }
        return null;
    }
}
```

## 测试要点

1. **用户注册**：测试用户注册功能
2. **用户登录**：测试用户登录功能
3. **密码验证**：测试密码加密和验证
4. **JWT令牌**：测试JWT令牌生成和验证
5. **会话管理**：测试会话保存和清除
6. **权限控制**：测试中间件权限控制
7. **退出登录**：测试退出登录功能

## 交付物

1. 认证中间件
2. 认证控制器
3. 认证服务类
4. 登录注册页面
5. JWT工具类
6. 路由配置

## 验收标准

1. ✅ 用户可以正常注册
2. ✅ 用户可以正常登录
3. ✅ JWT令牌生成和验证正常
4. ✅ 会话管理正常
5. ✅ 权限中间件正常工作
6. ✅ 用户可以正常退出
7. ✅ 密码修改功能正常

## 注意事项

1. **密码安全**：使用bcrypt加密密码
2. **JWT安全**：设置合理的过期时间
3. **会话安全**：定期清理过期会话
4. **输入验证**：严格验证用户输入
5. **错误处理**：友好的错误提示

## 相关文档

- [JWT 官方文档](https://jwt.io/)
- [ThinkPHP 6.0 中间件](https://www.kancloud.cn/manual/thinkphp6_0/103749)
- [MVP-02: 核心数据库表结构创建](mvp_02_database_setup.md)
- [MVP-04: 管理员账户创建与基础权限控制](mvp_04_admin_auth.md)

## 常见问题

### Q: 如何修改JWT密钥？
A: 在.env文件中修改JWT.KEY参数，或在config/app.php中修改jwt_key配置。

### Q: 如何实现自动登录？
A: 在登录时选择"记住我"，延长JWT令牌过期时间。

### Q: 如何处理令牌过期？
A: 使用refresh接口刷新令牌，或重新登录。

---

完成此任务后，用户认证系统将搭建完成，为后续功能开发提供用户身份验证支持。