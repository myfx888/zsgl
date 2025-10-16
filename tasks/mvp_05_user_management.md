# MVP-05: 用户管理基础功能实现

## 任务概述

实现用户管理的基础功能，包括用户的增删改查、状态管理、搜索筛选等功能，管理员可以管理所有用户，普通用户只能查看和编辑自己的信息。

## 前置条件

- 已完成MVP-01：项目基础环境搭建
- 已完成MVP-02：核心数据库表结构创建
- 已完成MVP-03：用户注册登录功能实现
- 已完成MVP-04：管理员账户创建与基础权限控制

## 具体步骤

### 1. 创建用户服务类

#### 1.1 创建用户服务类
创建`app/service/UserService.php`：
```php
<?php
namespace app\service;

use app\model\User;
use think\facade\Db;
use think\facade\Session;

class UserService
{
    /**
     * 获取用户列表
     */
    public static function getUserList($params = [])
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $keyword = $params['keyword'] ?? '';
        $role = $params['role'] ?? '';
        $status = $params['status'] ?? '';
        
        $where = [];
        
        // 关键词搜索
        if ($keyword) {
            $where[] = function ($query) use ($keyword) {
                $query->whereLike('username', "%{$keyword}%")
                      ->whereOr('real_name', 'like', "%{$keyword}%")
                      ->whereOr('email', 'like', "%{$keyword}%")
                      ->whereOr('phone', 'like', "%{$keyword}%");
            };
        }
        
        // 角色筛选
        if ($role) {
            $where[] = ['role', '=', $role];
        }
        
        // 状态筛选
        if ($status !== '') {
            $where[] = ['status', '=', $status];
        }
        
        // 非管理员只能查看自己的信息
        if (!AdminService::isAdmin()) {
            $where[] = ['id', '=', Session::get('user.id')];
        }
        
        return User::where($where)
                   ->order('create_time', 'desc')
                   ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
    
    /**
     * 获取用户详情
     */
    public static function getUserDetail($id)
    {
        $user = User::find($id);
        if (!$user) {
            return ['code' => 400, 'msg' => '用户不存在'];
        }
        
        // 权限检查
        if (!AdminService::isAdmin() && $user->id != Session::get('user.id')) {
            return ['code' => 403, 'msg' => '无权限访问'];
        }
        
        return ['code' => 200, 'msg' => '获取成功', 'data' => $user->toArray()];
    }
    
    /**
     * 创建用户
     */
    public static function createUser($data)
    {
        // 验证数据
        $validate = [
            'username' => 'require|length:3,50|unique:users',
            'password' => 'require|length:6,20',
            'confirm_password' => 'require|confirm:password',
            'real_name' => 'require|length:2,50',
            'email' => 'email|unique:users',
            'phone' => 'mobile|unique:users',
            'role' => 'require|in:admin,user',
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
            'role.require' => '角色不能为空',
            'role.in' => '角色值不正确',
        ];
        
        try {
            validate($data, $validate, $message);
        } catch (\think\exception\ValidateException $e) {
            return ['code' => 400, 'msg' => $e->getMessage()];
        }
        
        // 创建用户
        $user = new User;
        $user->username = $data['username'];
        $user->password = $data['password'];
        $user->real_name = $data['real_name'];
        $user->email = $data['email'] ?? '';
        $user->phone = $data['phone'] ?? '';
        $user->role = $data['role'];
        $user->status = $data['status'] ?? 1;
        $user->save();
        
        return ['code' => 200, 'msg' => '用户创建成功', 'data' => $user->toArray()];
    }
    
    /**
     * 更新用户
     */
    public static function updateUser($id, $data)
    {
        $user = User::find($id);
        if (!$user) {
            return ['code' => 400, 'msg' => '用户不存在'];
        }
        
        // 权限检查
        if (!AdminService::isAdmin() && $user->id != Session::get('user.id')) {
            return ['code' => 403, 'msg' => '无权限操作'];
        }
        
        // 验证数据
        $validate = [
            'username' => 'length:3,50|unique:users,username,' . $id,
            'real_name' => 'require|length:2,50',
            'email' => 'email|unique:users,email,' . $id,
            'phone' => 'mobile|unique:users,phone,' . $id,
        ];
        
        // 非管理员不能修改角色和状态
        if (!AdminService::isAdmin()) {
            unset($data['role'], $data['status']);
        } else {
            $validate['role'] = 'require|in:admin,user';
        }
        
        // 如果修改密码，需要验证
        if (isset($data['password']) && !empty($data['password'])) {
            $validate['password'] = 'length:6,20';
            $validate['confirm_password'] = 'require|confirm:password';
            $message['password.length'] = '密码长度必须在6-20个字符之间';
            $message['confirm_password.require'] = '确认密码不能为空';
            $message['confirm_password.confirm'] = '两次输入的密码不一致';
        }
        
        $message = [
            'username.length' => '用户名长度必须在3-50个字符之间',
            'username.unique' => '用户名已存在',
            'real_name.require' => '真实姓名不能为空',
            'real_name.length' => '真实姓名长度必须在2-50个字符之间',
            'email.email' => '邮箱格式不正确',
            'email.unique' => '邮箱已存在',
            'phone.mobile' => '手机号格式不正确',
            'phone.unique' => '手机号已存在',
            'role.require' => '角色不能为空',
            'role.in' => '角色值不正确',
        ];
        
        try {
            validate($data, $validate, $message);
        } catch (\think\exception\ValidateException $e) {
            return ['code' => 400, 'msg' => $e->getMessage()];
        }
        
        // 更新用户信息
        $user->save($data);
        
        return ['code' => 200, 'msg' => '用户更新成功', 'data' => $user->toArray()];
    }
    
    /**
     * 删除用户
     */
    public static function deleteUser($id)
    {
        $user = User::find($id);
        if (!$user) {
            return ['code' => 400, 'msg' => '用户不存在'];
        }
        
        // 不能删除自己
        if ($user->id == Session::get('user.id')) {
            return ['code' => 400, 'msg' => '不能删除自己'];
        }
        
        // 不能删除管理员（除非是超级管理员）
        if ($user->role === 'admin' && Session::get('user.username') !== 'admin') {
            return ['code' => 400, 'msg' => '不能删除管理员账户'];
        }
        
        $user->delete();
        
        return ['code' => 200, 'msg' => '用户删除成功'];
    }
    
    /**
     * 更新用户状态
     */
    public static function updateUserStatus($id, $status)
    {
        $user = User::find($id);
        if (!$user) {
            return ['code' => 400, 'msg' => '用户不存在'];
        }
        
        // 不能禁用自己
        if ($user->id == Session::get('user.id')) {
            return ['code' => 400, 'msg' => '不能禁用自己'];
        }
        
        $user->status = $status;
        $user->save();
        
        return ['code' => 200, 'msg' => '状态更新成功'];
    }
    
    /**
     * 重置用户密码
     */
    public static function resetPassword($id, $newPassword)
    {
        $user = User::find($id);
        if (!$user) {
            return ['code' => 400, 'msg' => '用户不存在'];
        }
        
        $user->password = $newPassword;
        $user->save();
        
        return ['code' => 200, 'msg' => '密码重置成功'];
    }
}
```

### 2. 创建用户控制器

#### 2.1 创建用户控制器
创建`app/controller/User.php`：
```php
<?php
namespace app\controller;

use app\service\UserService;
use app\service\AdminService;
use think\facade\View;

class User extends BaseController
{
    /**
     * 用户列表
     */
    public function index()
    {
        if (request()->isAjax()) {
            $params = [
                'page' => input('get.page', 1),
                'limit' => input('get.limit', 10),
                'keyword' => input('get.keyword', ''),
                'role' => input('get.role', ''),
                'status' => input('get.status', ''),
            ];
            
            $list = UserService::getUserList($params);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $params['page'],
                'limit' => $params['limit']
            ]);
        }
        
        return View::fetch('user/index');
    }
    
    /**
     * 用户详情
     */
    public function detail($id)
    {
        $result = UserService::getUserDetail($id);
        if ($result['code'] !== 200) {
            return $this->error($result['msg']);
        }
        
        return View::fetch('user/detail', ['user' => $result['data']]);
    }
    
    /**
     * 添加用户
     */
    public function add()
    {
        if (request()->isPost()) {
            $data = input('post.');
            
            $result = UserService::createUser($data);
            if ($result['code'] === 200) {
                return $this->success($result['msg']);
            } else {
                return $this->error($result['msg']);
            }
        }
        
        return View::fetch('user/add');
    }
    
    /**
     * 编辑用户
     */
    public function edit($id)
    {
        if (request()->isPost()) {
            $data = input('post.');
            
            $result = UserService::updateUser($id, $data);
            if ($result['code'] === 200) {
                return $this->success($result['msg']);
            } else {
                return $this->error($result['msg']);
            }
        }
        
        $result = UserService::getUserDetail($id);
        if ($result['code'] !== 200) {
            return $this->error($result['msg']);
        }
        
        return View::fetch('user/edit', ['user' => $result['data']]);
    }
    
    /**
     * 删除用户
     */
    public function delete($id)
    {
        $result = UserService::deleteUser($id);
        if ($result['code'] === 200) {
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 更新用户状态
     */
    public function updateStatus($id)
    {
        $status = input('post.status');
        
        if (!in_array($status, [0, 1])) {
            return $this->error('状态值不正确');
        }
        
        $result = UserService::updateUserStatus($id, $status);
        if ($result['code'] === 200) {
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 重置密码
     */
    public function resetPassword($id)
    {
        if (request()->isPost()) {
            $newPassword = input('post.new_password');
            $confirmPassword = input('post.confirm_password');
            
            if (empty($newPassword) || empty($confirmPassword)) {
                return $this->error('密码不能为空');
            }
            
            if ($newPassword !== $confirmPassword) {
                return $this->error('两次输入的密码不一致');
            }
            
            if (strlen($newPassword) < 6) {
                return $this->error('密码长度不能少于6位');
            }
            
            $result = UserService::resetPassword($id, $newPassword);
            if ($result['code'] === 200) {
                return $this->success($result['msg']);
            } else {
                return $this->error($result['msg']);
            }
        }
        
        $result = UserService::getUserDetail($id);
        if ($result['code'] !== 200) {
            return $this->error($result['msg']);
        }
        
        return View::fetch('user/reset_password', ['user' => $result['data']]);
    }
    
    /**
     * 个人资料
     */
    public function profile()
    {
        $userId = session('user.id');
        
        if (request()->isPost()) {
            $data = input('post.');
            
            $result = UserService::updateUser($userId, $data);
            if ($result['code'] === 200) {
                // 更新session中的用户信息
                session('user', $result['data']);
                return $this->success($result['msg']);
            } else {
                return $this->error($result['msg']);
            }
        }
        
        $result = UserService::getUserDetail($userId);
        if ($result['code'] !== 200) {
            return $this->error($result['msg']);
        }
        
        return View::fetch('user/profile', ['user' => $result['data']]);
    }
}
```

### 3. 创建用户视图

#### 3.1 创建用户列表页面
创建`app/view/user/index.html`：
```html
{extend name="layout"}

{block name="content"}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>用户管理</h4>
    {if session('user.role') == 'admin'}
    <a href="/user/add" class="btn btn-primary">添加用户</a>
    {/if}
</div>

<!-- 搜索筛选 -->
<div class="card mb-4">
    <div class="card-body">
        <form id="searchForm" class="row g-3">
            <div class="col-md-3">
                <input type="text" class="form-control" name="keyword" placeholder="搜索用户名、姓名、邮箱、手机号">
            </div>
            {if session('user.role') == 'admin'}
            <div class="col-md-2">
                <select class="form-select" name="role">
                    <option value="">所有角色</option>
                    <option value="admin">管理员</option>
                    <option value="user">普通用户</option>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">所有状态</option>
                    <option value="1">正常</option>
                    <option value="0">禁用</option>
                </select>
            </div>
            {/if}
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary">搜索</button>
                <button type="button" class="btn btn-secondary" onclick="resetSearch()">重置</button>
            </div>
        </form>
    </div>
</div>

<!-- 用户列表 -->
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
                        {if session('user.role') == 'admin'}
                        <th>角色</th>
                        <th>状态</th>
                        {/if}
                        <th>最后登录</th>
                        <th>创建时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody id="userList">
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

function loadUserList(page = 1) {
    currentPage = page;
    
    const formData = new FormData(document.getElementById('searchForm'));
    const params = new URLSearchParams(formData);
    params.set('page', page);
    params.set('limit', limit);
    
    fetch('/user/index?' + params.toString(), {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.code === 200) {
            renderUserList(data.data.list);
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

function renderUserList(list) {
    const tbody = document.getElementById('userList');
    tbody.innerHTML = '';
    
    list.forEach(item => {
        const tr = document.createElement('tr');
        let roleHtml = '';
        let statusHtml = '';
        let actionHtml = '';
        
        {if session('user.role') == 'admin'}
        roleHtml = `<td><span class="badge ${item.role == 'admin' ? 'bg-danger' : 'bg-primary'}">${item.role == 'admin' ? '管理员' : '普通用户'}</span></td>`;
        statusHtml = `
            <td>
                <span class="badge ${item.status == 1 ? 'bg-success' : 'bg-danger'}">
                    ${item.status == 1 ? '正常' : '禁用'}
                </span>
            </td>
        `;
        actionHtml = `
            <td>
                <div class="btn-group" role="group">
                    <a href="/user/detail/${item.id}" class="btn btn-sm btn-outline-info">详情</a>
                    <a href="/user/edit/${item.id}" class="btn btn-sm btn-outline-primary">编辑</a>
                    <button onclick="updateStatus(${item.id}, ${item.status == 1 ? 0 : 1})" class="btn btn-sm btn-outline-warning">
                        ${item.status == 1 ? '禁用' : '启用'}
                    </button>
                    <button onclick="resetPassword(${item.id})" class="btn btn-sm btn-outline-secondary">重置密码</button>
                    <button onclick="deleteUser(${item.id})" class="btn btn-sm btn-outline-danger">删除</button>
                </div>
            </td>
        `;
        {else}
        actionHtml = `
            <td>
                <div class="btn-group" role="group">
                    <a href="/user/detail/${item.id}" class="btn btn-sm btn-outline-info">详情</a>
                    <a href="/user/edit/${item.id}" class="btn btn-sm btn-outline-primary">编辑</a>
                </div>
            </td>
        `;
        {/if}
        
        tr.innerHTML = `
            <td>${item.id}</td>
            <td>${item.username}</td>
            <td>${item.real_name}</td>
            <td>${item.email || '-'}</td>
            <td>${item.phone || '-'}</td>
            ${roleHtml}
            ${statusHtml}
            <td>${item.last_login_time || '-'}</td>
            <td>${item.create_time}</td>
            ${actionHtml}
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
    prevLi.innerHTML = `<a class="page-link" href="#" onclick="loadUserList(${page - 1})">上一页</a>`;
    pagination.appendChild(prevLi);
    
    // 页码
    for (let i = 1; i <= totalPages; i++) {
        const li = document.createElement('li');
        li.className = `page-item ${i === page ? 'active' : ''}`;
        li.innerHTML = `<a class="page-link" href="#" onclick="loadUserList(${i})">${i}</a>`;
        pagination.appendChild(li);
    }
    
    // 下一页
    const nextLi = document.createElement('li');
    nextLi.className = `page-item ${page >= totalPages ? 'disabled' : ''}`;
    nextLi.innerHTML = `<a class="page-link" href="#" onclick="loadUserList(${page + 1})">下一页</a>`;
    pagination.appendChild(nextLi);
}

function updateStatus(id, status) {
    const action = status == 1 ? '启用' : '禁用';
    if (confirm(`确定要${action}这个用户吗？`)) {
        fetch(`/user/updateStatus/${id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `status=${status}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.code === 200) {
                alert(data.message);
                loadUserList(currentPage);
            } else {
                alert(data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('操作失败，请重试');
        });
    }
}

function resetPassword(id) {
    if (confirm('确定要重置这个用户的密码吗？')) {
        window.location.href = `/user/resetPassword/${id}`;
    }
}

function deleteUser(id) {
    if (confirm('确定要删除这个用户吗？')) {
        fetch(`/user/delete/${id}`, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.code === 200) {
                alert(data.message);
                loadUserList(currentPage);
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

function resetSearch() {
    document.getElementById('searchForm').reset();
    loadUserList(1);
}

// 搜索表单提交
document.getElementById('searchForm').addEventListener('submit', function(e) {
    e.preventDefault();
    loadUserList(1);
});

// 页面加载时获取数据
document.addEventListener('DOMContentLoaded', function() {
    loadUserList();
});
</script>
{/block}
```

#### 3.2 创建添加用户页面
创建`app/view/user/add.html`：
```html
{extend name="layout"}

{block name="content"}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>添加用户</h4>
    <a href="/user/index" class="btn btn-secondary">返回列表</a>
</div>

<div class="card">
    <div class="card-body">
        <form id="addUserForm">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="username" class="form-label">用户名 <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="username" name="username" required>
                        <div class="form-text">3-50个字符，只能包含字母、数字和下划线</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="real_name" class="form-label">真实姓名 <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="real_name" name="real_name" required>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="email" class="form-label">邮箱</label>
                        <input type="email" class="form-control" id="email" name="email">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="phone" class="form-label">手机号</label>
                        <input type="tel" class="form-control" id="phone" name="phone">
                    </div>
                </div>
            </div>
            
            {if session('user.role') == 'admin'}
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="role" class="form-label">角色 <span class="text-danger">*</span></label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="">请选择角色</option>
                            <option value="user">普通用户</option>
                            <option value="admin">管理员</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="status" class="form-label">状态</label>
                        <select class="form-select" id="status" name="status">
                            <option value="1">正常</option>
                            <option value="0">禁用</option>
                        </select>
                    </div>
                </div>
            </div>
            {/if}
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="password" class="form-label">密码 <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="form-text">至少6个字符</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">确认密码 <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                </div>
            </div>
            
            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                <a href="/user/index" class="btn btn-secondary me-md-2">取消</a>
                <button type="submit" class="btn btn-primary">保存</button>
            </div>
        </form>
    </div>
</div>
{/block}

{block name="script"}
<script>
document.getElementById('addUserForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    
    // 显示加载状态
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> 保存中...';
    
    fetch('/user/add', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.code === 200) {
            alert(data.message);
            window.location.href = '/user/index';
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('保存失败，请重试');
    })
    .finally(() => {
        // 恢复按钮状态
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
    });
});
</script>
{/block}
```

### 4. 配置用户路由

#### 4.1 配置用户路由
在`route/app.php`中添加用户路由：
```php
<?php
use think\facade\Route;

// 用户路由
Route::group('user', function () {
    Route::get('index', 'User/index');
    Route::get('detail/:id', 'User/detail');
    Route::get('profile', 'User/profile');
    Route::post('profile', 'User/profile');
})->middleware('auth');

// 管理员用户路由
Route::group('user', function () {
    Route::get('add', 'User/add');
    Route::post('add', 'User/add');
    Route::get('edit/:id', 'User/edit');
    Route::post('edit/:id', 'User/edit');
    Route::delete('delete/:id', 'User/delete');
    Route::post('updateStatus/:id', 'User/updateStatus');
    Route::get('resetPassword/:id', 'User/resetPassword');
    Route::post('resetPassword/:id', 'User/resetPassword');
})->middleware('auth')->middleware('admin');
```

## 代码示例

### 用户验证器
创建`app/validate/User.php`：
```php
<?php
namespace app\validate;

use think\Validate;

class User extends Validate
{
    protected $rule = [
        'username' => 'require|length:3,50|unique:users',
        'password' => 'require|length:6,20',
        'confirm_password' => 'require|confirm:password',
        'real_name' => 'require|length:2,50',
        'email' => 'email|unique:users',
        'phone' => 'mobile|unique:users',
        'role' => 'require|in:admin,user',
    ];
    
    protected $message = [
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
        'role.require' => '角色不能为空',
        'role.in' => '角色值不正确',
    ];
}
```

## 测试要点

1. **用户列表**：测试用户列表显示和分页
2. **用户搜索**：测试关键词搜索和筛选功能
3. **添加用户**：测试用户添加功能
4. **编辑用户**：测试用户编辑功能
5. **删除用户**：测试用户删除功能
6. **状态管理**：测试用户状态切换
7. **权限控制**：测试用户权限控制

## 交付物

1. 用户服务类
2. 用户控制器
3. 用户视图页面
4. 用户验证器
5. 用户路由配置

## 验收标准

1. ✅ 用户列表可以正常显示
2. ✅ 用户搜索和筛选功能正常
3. ✅ 用户可以正常添加
4. ✅ 用户可以正常编辑
5. ✅ 用户可以正常删除
6. ✅ 用户状态管理正常
7. ✅ 权限控制正常工作

## 注意事项

1. **权限控制**：严格控制用户操作权限
2. **数据验证**：严格验证用户输入数据
3. **密码安全**：使用加密方式存储密码
4. **状态管理**：合理管理用户状态
5. **搜索优化**：优化搜索查询性能

## 相关文档

- [ThinkPHP 6.0 验证器](https://www.kancloud.cn/manual/thinkphp6_0/103743)
- [MVP-04: 管理员账户创建与基础权限控制](mvp_04_admin_auth.md)
- [MVP-06: 证书信息基础管理实现](mvp_06_certificate_management.md)

## 常见问题

### Q: 如何实现用户头像上传？
A: 可以添加头像字段，使用文件上传功能上传头像图片。

### Q: 如何实现用户权限的细粒度控制？
A: 可以创建权限表和用户权限关联表，实现更精细的权限控制。

### Q: 如何批量导入用户？
A: 可以创建Excel导入功能，批量导入用户信息。

---

完成此任务后，用户管理功能将完整实现，为系统提供完善的用户管理能力。