# MVP-08: 基础前端界面与用户交互

## 任务概述

实现基础的前端界面和用户交互功能，包括布局模板、导航菜单、用户界面组件、响应式设计等，提供良好的用户体验。

## 前置条件

- 已完成MVP-01：项目基础环境搭建
- 已完成MVP-02：核心数据库表结构创建
- 已完成MVP-03：用户注册登录功能实现
- 已完成MVP-04：管理员账户创建与基础权限控制
- 已完成MVP-05：用户管理基础功能实现
- 已完成MVP-06：证书信息基础管理实现
- 已完成MVP-07：证书文件上传功能实现

## 具体步骤

### 1. 创建基础布局模板

创建`app/view/layout.html`：
```html
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title|default='船舶证书管理系统'}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #f8f9fa;
        }
        .main-content {
            min-height: 100vh;
        }
        .navbar-brand {
            font-weight: bold;
        }
        .card {
            margin-bottom: 1rem;
        }
        .table-responsive {
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <!-- 导航栏 -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="/">
                <i class="bi bi-shield-check"></i> 船舶证书管理系统
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    {if session('user')}
                    <li class="nav-item">
                        <a class="nav-link" href="/certificate/index">证书管理</a>
                    </li>
                    {if session('user.role') == 'admin'}
                    <li class="nav-item">
                        <a class="nav-link" href="/user/index">用户管理</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/admin/index">系统管理</a>
                    </li>
                    {/if}
                    {/if}
                </ul>
                <ul class="navbar-nav">
                    {if session('user')}
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> {:session('user.real_name')}
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="/user/profile">个人资料</a></li>
                            <li><a class="dropdown-item" href="/auth/changePassword">修改密码</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/auth/logout">退出登录</a></li>
                        </ul>
                    </li>
                    {else}
                    <li class="nav-item">
                        <a class="nav-link" href="/auth/login">登录</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/auth/register">注册</a>
                    </li>
                    {/if}
                </ul>
            </div>
        </div>
    </nav>

    <!-- 主要内容 -->
    <div class="container-fluid">
        {if session('user')}
        <div class="row">
            <!-- 侧边栏 -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link {if request()->controller() == 'Certificate'}active{/if}" href="/certificate/index">
                                <i class="bi bi-file-earmark-text"></i> 证书管理
                            </a>
                        </li>
                        {if session('user.role') == 'admin'}
                        <li class="nav-item">
                            <a class="nav-link {if request()->controller() == 'User'}active{/if}" href="/user/index">
                                <i class="bi bi-people"></i> 用户管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {if request()->controller() == 'Admin'}active{/if}" href="/admin/index">
                                <i class="bi bi-gear"></i> 系统管理
                            </a>
                        </li>
                        {/if}
                        <li class="nav-item">
                            <a class="nav-link" href="/user/profile">
                                <i class="bi bi-person"></i> 个人资料
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- 主内容区 -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">{$page_title|default='首页'}</h1>
                </div>
                {__CONTENT__}
            </main>
        </div>
        {else}
        <div class="row justify-content-center">
            <div class="col-md-6">
                {__CONTENT__}
            </div>
        </div>
        {/if}
    </div>

    <!-- 页脚 -->
    <footer class="bg-light text-center py-3">
        <div class="container">
            <span class="text-muted">© 2023 船舶证书管理系统 v1.0.0</span>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    
    <!-- 通用JavaScript -->
    <script>
        // AJAX请求通用函数
        function ajaxRequest(url, method, data, successCallback, errorCallback) {
            $.ajax({
                url: url,
                type: method,
                data: data,
                dataType: 'json',
                success: function(response) {
                    if (response.code === 200) {
                        if (successCallback) successCallback(response);
                    } else {
                        if (errorCallback) errorCallback(response);
                        else alert(response.message);
                    }
                },
                error: function(xhr, status, error) {
                    if (errorCallback) errorCallback({message: '请求失败：' + error});
                    else alert('请求失败：' + error);
                }
            });
        }

        // 确认对话框
        function confirmAction(message, callback) {
            if (confirm(message)) {
                callback();
            }
        }

        // 表单提交
        function submitForm(formId, url, successCallback, errorCallback) {
            const formData = new FormData(document.getElementById(formId));
            ajaxRequest(url, 'POST', formData, successCallback, errorCallback);
        }
    </script>
    
    {block name="script"}{/block}
</body>
</html>
```

### 2. 创建首页视图

创建`app/view/index/index.html`：
```html
{extend name="layout"}

{block name="content"}
<div class="row">
    <div class="col-md-12">
        <div class="jumbotron">
            <h1 class="display-4">欢迎使用船舶证书管理系统</h1>
            <p class="lead">这是一个专业的船舶证书管理平台，帮助您高效管理各类证书信息。</p>
            <hr class="my-4">
            <p>系统提供用户管理、证书管理、文件上传等功能，支持证书到期提醒和统计分析。</p>
            <a class="btn btn-primary btn-lg" href="/certificate/index" role="button">开始使用</a>
        </div>
    </div>
</div>

{if session('user')}
<div class="row">
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">我的证书</h5>
                <p class="card-text display-4">{$my_certificates_count}</p>
                <a href="/certificate/index" class="btn btn-primary">查看详情</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">即将到期</h5>
                <p class="card-text display-4">{$expiring_count}</p>
                <a href="/certificate/expiring" class="btn btn-warning">查看详情</a>
            </div>
        </div>
    </div>
    {if session('user.role') == 'admin'}
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">用户总数</h5>
                <p class="card-text display-4">{$user_count}</p>
                <a href="/user/index" class="btn btn-success">查看详情</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">今日登录</h5>
                <p class="card-text display-4">{$today_login_count}</p>
                <a href="/admin/logs" class="btn btn-info">查看详情</a>
            </div>
        </div>
    </div>
    {/if}
</div>
{/if}
{/block}
```

### 3. 更新控制器

创建`app/controller/Index.php`：
```php
<?php
namespace app\controller;

use app\model\Certificate;
use app\model\User;
use think\facade\View;
use think\facade\Db;

class Index extends BaseController
{
    /**
     * 首页
     */
    public function index()
    {
        if (!session('user')) {
            return View::fetch('index/index');
        }
        
        $userId = session('user.id');
        $userRole = session('user.role');
        
        // 获取统计数据
        $data = [
            'my_certificates_count' => Certificate::where('user_id', $userId)->count(),
            'expiring_count' => Certificate::where('user_id', $userId)
                                       ->where('expire_date', '<=', date('Y-m-d', strtotime('+30 days')))
                                       ->where('expire_date', '>=', date('Y-m-d'))
                                       ->where('status', 1)
                                       ->count(),
        ];
        
        if ($userRole === 'admin') {
            $data['user_count'] = User::where('role', 'user')->count();
            $data['today_login_count'] = Db::name('operation_logs')
                                          ->where('action', 'login')
                                          ->whereTime('create_time', 'today')
                                          ->count();
        }
        
        return View::fetch('index/index', $data);
    }
}
```

### 4. 配置路由

在`route/app.php`中添加首页路由：
```php
Route::get('/', 'Index/index');
```

## 交付物

1. 基础布局模板
2. 首页视图
3. 首页控制器
4. 通用JavaScript函数
5. 响应式CSS样式

## 验收标准

1. ✅ 布局模板正确显示
2. ✅ 导航菜单正常工作
3. ✅ 用户界面友好
4. ✅ 响应式设计正常
5. ✅ 交互功能正常

---

完成此任务后，基础前端界面将完整实现，为系统提供良好的用户体验。