# MVP-04: 管理员账户创建与基础权限控制

## 任务概述

创建管理员账户并实现基础权限控制功能，确保管理员可以管理用户和系统，普通用户只能访问自己的数据。

## 前置条件

- 已完成MVP-01：项目基础环境搭建
- 已完成MVP-02：核心数据库表结构创建
- 已完成MVP-03：用户注册登录功能实现
- 认证中间件已创建

## 具体步骤

### 1. 创建管理员服务类

#### 1.1 创建管理员服务类
创建`app/service/AdminService.php`：
```php
<?php
namespace app\service;

use app\model\User;
use think\facade\Session;

class AdminService
{
    /**
     * 检查当前用户是否为管理员
     */
    public static function isAdmin()
    {
        $user = Session::get('user');
        return $user && $user['role'] === 'admin';
    }
    
    /**
     * 获取管理员权限列表
     */
    public static function getAdminPermissions()
    {
        return [
            'user' => ['list', 'create', 'edit', 'delete', 'status'],
            'certificate' => ['list', 'create', 'edit', 'delete', 'approve'],
            'system' => ['config', 'log', 'backup']
        ];
    }
    
    /**
     * 检查管理员权限
     */
    public static function checkPermission($module, $action)
    {
        if (!self::isAdmin()) {
            return false;
        }
        
        $permissions = self::getAdminPermissions();
        return isset($permissions[$module]) && in_array($action, $permissions[$module]);
    }
    
    /**
     * 创建管理员账户
     */
    public static function createAdmin($data)
    {
        // 检查用户名是否存在
        if (User::where('username', $data['username'])->find()) {
            return ['code' => 400, 'msg' => '用户名已存在'];
        }
        
        // 创建管理员用户
        $user = new User;
        $user->username = $data['username'];
        $user->password = $data['password'];
        $user->real_name = $data['real_name'];
        $user->email = $data['email'] ?? '';
        $user->phone = $data['phone'] ?? '';
        $user->role = 'admin';
        $user->status = 1;
        $user->save();
        
        return ['code' => 200, 'msg' => '管理员创建成功', 'data' => $user->toArray()];
    }
    
    /**
     * 获取管理员列表
     */
    public static function getAdminList($page = 1, $limit = 10)
    {
        return User::where('role', 'admin')
                   ->order('create_time', 'desc')
                   ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
    
    /**
     * 删除管理员账户
     */
    public static function deleteAdmin($id)
    {
        $user = User::find($id);
        if (!$user || $user->role !== 'admin') {
            return ['code' => 400, 'msg' => '管理员不存在'];
        }
        
        // 不能删除最后一个管理员
        $adminCount = User::where('role', 'admin')->count();
        if ($adminCount <= 1) {
            return ['code' => 400, 'msg' => '不能删除最后一个管理员账户'];
        }
        
        $user->delete();
        return ['code' => 200, 'msg' => '管理员删除成功'];
    }
}
```

### 2. 创建管理员控制器

#### 2.1 创建管理员控制器
创建`app/controller/admin/Admin.php`：
```php
<?php
namespace app\controller\admin;

use app\controller\BaseController;
use app\service\AdminService;
use app\model\User;
use think\facade\View;

class Admin extends BaseController
{
    /**
     * 管理员首页
     */
    public function index()
    {
        // 统计数据
        $stats = [
            'user_count' => User::where('role', 'user')->count(),
            'admin_count' => User::where('role', 'admin')->count(),
            'certificate_count' => \app\model\Certificate::count(),
            'today_logins' => \think\facade\Db::name('operation_logs')
                                ->where('action', 'login')
                                ->whereTime('create_time', 'today')
                                ->count()
        ];
        
        return View::fetch('admin/index', ['stats' => $stats]);
    }
    
    /**
     * 管理员列表
     */
    public function adminList()
    {
        if (request()->isAjax()) {
            $page = input('get.page', 1);
            $limit = input('get.limit', 10);
            
            $list = AdminService::getAdminList($page, $limit);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $page,
                'limit' => $limit
            ]);
        }
        
        return View::fetch('admin/admin_list');
    }
    
    /**
     * 添加管理员
     */
    public function addAdmin()
    {
        if (request()->isPost()) {
            $data = input('post.');
            
            // 验证数据
            $validate = [
                'username' => 'require|length:3,50|unique:users',
                'password' => 'require|length:6,20',
                'confirm_password' => 'require|confirm:password',
                'real_name' => 'require|length:2,50',
                'email' => 'email|unique:users',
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
            ];
            
            try {
                $this->validate($data, $validate, $message);
            } catch (\think\exception\ValidateException $e) {
                return $this->error($e->getMessage());
            }
            
            $result = AdminService::createAdmin($data);
            if ($result['code'] === 200) {
                return $this->success($result['msg']);
            } else {
                return $this->error($result['msg']);
            }
        }
        
        return View::fetch('admin/add_admin');
    }
    
    /**
     * 删除管理员
     */
    public function deleteAdmin($id)
    {
        $result = AdminService::deleteAdmin($id);
        if ($result['code'] === 200) {
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 管理员设置
     */
    public function settings()
    {
        if (request()->isPost()) {
            $data = input('post.');
            
            // 更新系统配置
            foreach ($data as $key => $value) {
                \think\facade\Db::name('system_config')
                    ->where('config_key', $key)
                    ->update(['config_value' => $value]);
            }
            
            return $this->success('设置保存成功');
        }
        
        // 获取系统配置
        $configs = \think\facade\Db::name('system_config')
                    ->where('is_system', 1)
                    ->column('config_value', 'config_key');
        
        return View::fetch('admin/settings', ['configs' => $configs]);
    }
    
    /**
     * 操作日志
     */
    public function logs()
    {
        if (request()->isAjax()) {
            $page = input('get.page', 1);
            $limit = input('get.limit', 10);
            $action = input('get.action', '');
            $module = input('get.module', '');
            $start_date = input('get.start_date', '');
            $end_date = input('get.end_date', '');
            
            $where = [];
            if ($action) {
                $where[] = ['action', '=', $action];
            }
            if ($module) {
                $where[] = ['module', '=', $module];
            }
            if ($start_date) {
                $where[] = ['create_time', '>=', $start_date];
            }
            if ($end_date) {
                $where[] = ['create_time', '<=', $end_date . ' 23:59:59'];
            }
            
            $list = \think\facade\Db::name('operation_logs')
                    ->where($where)
                    ->order('create_time', 'desc')
                    ->paginate(['list_rows' => $limit, 'page' => $page]);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $page,
                'limit' => $limit
            ]);
        }
        
        return View::fetch('admin/logs');
    }
}
```

### 3. 创建权限检查中间件

#### 3.1 创建权限检查中间件
创建`app/middleware/PermissionMiddleware.php`：
```php
<?php
namespace app\middleware;

use app\service\AdminService;

class PermissionMiddleware
{
    /**
     * 处理请求
     *
     * @param \think\Request $request
     * @param \Closure       $next
     * @param string         $module 模块名
     * @param string         $action 操作名
     * @return mixed
     */
    public function handle($request, \Closure $next, $module = '', $action = '')
    {
        // 检查是否为管理员
        if (!AdminService::isAdmin()) {
            return json([
                'code' => 403,
                'message' => '权限不足',
                'data' => [],
                'timestamp' => date('Y-m-d H:i:s')
            ])->code(403);
        }
        
        // 检查具体权限
        if ($module && $action && !AdminService::checkPermission($module, $action)) {
            return json([
                'code' => 403,
                'message' => '操作权限不足',
                'data' => [],
                'timestamp' => date('Y-m-d H:i:s')
            ])->code(403);
        }
        
        return $next($request);
    }
}
```

### 4. 创建管理员视图

#### 4.1 创建管理员首页
创建`app/view/admin/index.html`：
```html
{extend name="layout"}

{block name="content"}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>管理员控制台</h4>
    <div>
        <span class="badge bg-primary">管理员：{:session('user.real_name')}</span>
    </div>
</div>

<!-- 统计卡片 -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5 class="card-title">用户总数</h5>
                <h2>{$stats.user_count}</h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h5 class="card-title">管理员数量</h5>
                <h2>{$stats.admin_count}</h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title">证书总数</h5>
                <h2>{$stats.certificate_count}</h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h5 class="card-title">今日登录</h5>
                <h2>{$stats.today_logins}</h2>
            </div>
        </div>
    </div>
</div>

<!-- 快捷操作 -->
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5>快捷操作</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="/user/index" class="btn btn-outline-primary">用户管理</a>
                    <a href="/certificate/index" class="btn btn-outline-success">证书管理</a>
                    <a href="/admin/adminList" class="btn btn-outline-info">管理员管理</a>
                    <a href="/admin/logs" class="btn btn-outline-warning">操作日志</a>
                    <a href="/admin/settings" class="btn btn-outline-secondary">系统设置</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5>系统信息</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr>
                        <td>系统版本</td>
                        <td>1.0.0</td>
                    </tr>
                    <tr>
                        <td>PHP版本</td>
                        <td>{:PHP_VERSION}</td>
                    </tr>
                    <tr>
                        <td>ThinkPHP版本</td>
                        <td>6.x</td>
                    </tr>
                    <tr>
                        <td>服务器时间</td>
                        <td>{:date('Y-m-d H:i:s')}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
{/block}
```

#### 4.2 创建管理员列表页面
创建`app/view/admin/admin_list.html`：
```html
{extend name="layout"}

{block name="content"}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>管理员管理</h4>
    <a href="/admin/addAdmin" class="btn btn-primary">添加管理员</a>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>用户名</th>
                        <th>真实姓名</th>
                        <th>邮箱</th>
                        <th>手机号</th>
                        <th>状态</th>
                        <th>最后登录</th>
                        <th>创建时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody id="adminList">
                    <!-- 数据将通过JavaScript加载 -->
                </tbody>
            </table>
        </div>
        
        <!-- 分页 -->
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center" id="pagination">
                <!-- 分页将通过JavaScript生成 -->
            </ul>
        </nav>
    </div>
</div>
{/block}

{block name="script"}
<script>
let currentPage = 1;
const limit = 10;

function loadAdminList(page = 1) {
    currentPage = page;
    
    fetch(`/admin/adminList?page=${page}&limit=${limit}`, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.code === 200) {
            renderAdminList(data.data.list);
            renderPagination(data.data.total, data.data.page, data.data.limit);
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('加载失败，请重试');
    });
}

function renderAdminList(list) {
    const tbody = document.getElementById('adminList');
    tbody.innerHTML = '';
    
    list.forEach(item => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${item.id}</td>
            <td>${item.username}</td>
            <td>${item.real_name}</td>
            <td>${item.email || '-'}</td>
            <td>${item.phone || '-'}</td>
            <td>
                <span class="badge ${item.status == 1 ? 'bg-success' : 'bg-danger'}">
                    ${item.status == 1 ? '正常' : '禁用'}
                </span>
            </td>
            <td>${item.last_login_time || '-'}</td>
            <td>${item.create_time}</td>
            <td>
                <button onclick="deleteAdmin(${item.id})" class="btn btn-sm btn-outline-danger">删除</button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function renderPagination(total, page, limit) {
    const pagination = document.getElementById('pagination');
    pagination.innerHTML = '';
    
    const totalPages = Math.ceil(total / limit);
    
    // 上一页
    const prevLi = document.createElement('li');
    prevLi.className = `page-item ${page <= 1 ? 'disabled' : ''}`;
    prevLi.innerHTML = `<a class="page-link" href="#" onclick="loadAdminList(${page - 1})">上一页</a>`;
    pagination.appendChild(prevLi);
    
    // 页码
    for (let i = 1; i <= totalPages; i++) {
        const li = document.createElement('li');
        li.className = `page-item ${i === page ? 'active' : ''}`;
        li.innerHTML = `<a class="page-link" href="#" onclick="loadAdminList(${i})">${i}</a>`;
        pagination.appendChild(li);
    }
    
    // 下一页
    const nextLi = document.createElement('li');
    nextLi.className = `page-item ${page >= totalPages ? 'disabled' : ''}`;
    nextLi.innerHTML = `<a class="page-link" href="#" onclick="loadAdminList(${page + 1})">下一页</a>`;
    pagination.appendChild(nextLi);
}

function deleteAdmin(id) {
    if (confirm('确定要删除这个管理员吗？')) {
        fetch(`/admin/deleteAdmin/${id}`, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.code === 200) {
                alert('删除成功');
                loadAdminList(currentPage);
            } else {
                alert(data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('删除失败，请重试');
        });
    }
}

// 页面加载时获取数据
document.addEventListener('DOMContentLoaded', function() {
    loadAdminList();
});
</script>
{/block}
```

### 5. 配置管理员路由

#### 5.1 配置管理员路由
在`route/app.php`中添加管理员路由：
```php
<?php
use think\facade\Route;

// 管理员路由（需要管理员权限）
Route::group('admin', function () {
    Route::get('/', 'admin.Admin/index');
    Route::get('index', 'admin.Admin/index');
    Route::get('adminList', 'admin.Admin/adminList');
    Route::post('addAdmin', 'admin.Admin/addAdmin');
    Route::get('addAdmin', 'admin.Admin/addAdmin');
    Route::delete('deleteAdmin/:id', 'admin.Admin/deleteAdmin');
    Route::get('settings', 'admin.Admin/settings');
    Route::post('settings', 'admin.Admin/settings');
    Route::get('logs', 'admin.Admin/logs');
})->middleware('auth')->middleware('admin');
```

## 代码示例

### 权限检查助手函数
创建`app/common/PermissionHelper.php`：
```php
<?php
namespace app\common;

use app\service\AdminService;
use think\facade\Session;

class PermissionHelper
{
    /**
     * 检查用户权限
     */
    public static function check($module, $action)
    {
        return AdminService::checkPermission($module, $action);
    }
    
    /**
     * 检查是否为管理员
     */
    public static function isAdmin()
    {
        return AdminService::isAdmin();
    }
    
    /**
     * 获取当前用户信息
     */
    public static function getCurrentUser()
    {
        return Session::get('user');
    }
    
    /**
     * 检查用户是否可以访问指定资源
     */
    public static function canAccess($resource, $resourceUserId = null)
    {
        $user = Session::get('user');
        
        // 管理员可以访问所有资源
        if ($user && $user['role'] === 'admin') {
            return true;
        }
        
        // 普通用户只能访问自己的资源
        if ($resourceUserId && $user['id'] == $resourceUserId) {
            return true;
        }
        
        return false;
    }
}
```

## 测试要点

1. **管理员登录**：测试管理员账户登录
2. **权限控制**：测试管理员权限控制
3. **管理员管理**：测试管理员增删功能
4. **权限中间件**：测试权限中间件
5. **资源访问**：测试资源访问权限
6. **系统设置**：测试系统设置功能
7. **操作日志**：测试操作日志记录

## 交付物

1. 管理员服务类
2. 管理员控制器
3. 权限检查中间件
4. 管理员视图页面
5. 权限助手函数
6. 管理员路由配置

## 验收标准

1. ✅ 管理员可以正常登录
2. ✅ 管理员权限控制正常
3. ✅ 管理员可以管理用户
4. ✅ 管理员可以管理系统设置
5. ✅ 权限中间件正常工作
6. ✅ 普通用户权限限制正常
7. ✅ 操作日志记录正常

## 注意事项

1. **安全控制**：严格控制管理员权限
2. **权限验证**：每次操作都要验证权限
3. **日志记录**：记录所有管理员操作
4. **密码安全**：管理员密码要足够复杂
5. **会话安全**：定期更新管理员会话

## 相关文档

- [ThinkPHP 6.0 中间件](https://www.kancloud.cn/manual/thinkphp6_0/103749)
- [MVP-03: 用户注册登录功能实现](mvp_03_user_auth.md)
- [MVP-05: 用户管理基础功能实现](mvp_05_user_management.md)

## 常见问题

### Q: 如何防止管理员删除自己？
A: 在删除管理员时检查当前登录用户ID，不允许删除自己。

### Q: 如何实现更细粒度的权限控制？
A: 可以创建权限表和角色权限关联表，实现RBAC权限模型。

### Q: 如何记录管理员操作日志？
A: 在管理员操作时，记录详细的操作信息到日志表。

---

完成此任务后，管理员权限控制系统将搭建完成，为系统提供安全的管理功能。