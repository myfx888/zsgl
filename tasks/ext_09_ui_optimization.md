# EXT-09: 界面美化优化

## 任务概述

对系统界面进行美化优化，包括主题样式优化、交互动效改进、图标美化、布局调整等，提升用户体验。

## 前置条件

- 已完成所有MVP任务
- 已完成EXT-01到EXT-08扩展任务

## 具体步骤

### 1. 创建自定义样式文件

创建`public/css/custom.css`：
```css
/* 自定义样式 */
:root {
    --primary-color: #4e73df;
    --secondary-color: #858796;
    --success-color: #1cc88a;
    --info-color: #36b9cc;
    --warning-color: #f6c23e;
    --danger-color: #e74a3b;
    --light-color: #f8f9fc;
    --dark-color: #5a5c69;
}

/* 全局样式 */
body {
    font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    background-color: var(--light-color);
}

/* 导航栏样式 */
.navbar {
    box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
}

.navbar-brand {
    font-weight: 700;
    color: var(--primary-color) !important;
}

/* 侧边栏样式 */
.sidebar {
    background: linear-gradient(180deg, #4e73df 10%, #224abe 100%);
    min-height: 100vh;
    box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
}

.sidebar .nav-link {
    color: rgba(255, 255, 255, 0.8);
    padding: 1rem;
    border-radius: 0.35rem;
    margin: 0.25rem 0.5rem;
}

.sidebar .nav-link:hover,
.sidebar .nav-link.active {
    color: #fff;
    background-color: rgba(255, 255, 255, 0.1);
}

.sidebar .nav-link i {
    margin-right: 0.5rem;
}

/* 卡片样式 */
.card {
    border: none;
    border-radius: 0.35rem;
    box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
    margin-bottom: 1.5rem;
}

.card-header {
    background-color: #fff;
    border-bottom: 1px solid #e3e6f0;
    font-weight: 700;
    padding: 1rem 1.25rem;
}

/* 按钮样式 */
.btn {
    border-radius: 0.35rem;
    font-weight: 600;
    padding: 0.5rem 1rem;
}

.btn-primary {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
}

.btn-primary:hover {
    background-color: #2e59d9;
    border-color: #2653d4;
}

/* 表格样式 */
.table {
    background-color: #fff;
}

.table thead th {
    border-top: none;
    font-weight: 700;
    font-size: 0.85rem;
    color: var(--dark-color);
}

.table tbody tr:hover {
    background-color: rgba(0, 0, 0, 0.05);
}

/* 表单样式 */
.form-control {
    border-radius: 0.35rem;
    border: 1px solid #d1d3e2;
    padding: 0.75rem 1rem;
}

.form-control:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
}

/* 分页样式 */
.pagination .page-link {
    border-radius: 0.35rem;
    color: var(--primary-color);
    border: 1px solid #dddfeb;
    padding: 0.5rem 0.75rem;
}

.pagination .page-item.active .page-link {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
}

/* 状态徽章样式 */
.badge {
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.5rem 0.75rem;
}

/* 加载动画 */
.loading {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 3px solid rgba(255, 255, 255, 0.3);
    border-radius: 50%;
    border-top-color: #fff;
    animation: spin 1s ease-in-out infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* 响应式调整 */
@media (max-width: 768px) {
    .sidebar {
        position: fixed;
        top: 0;
        left: -250px;
        z-index: 1000;
        transition: all 0.3s;
    }
    
    .sidebar.active {
        left: 0;
    }
    
    .main-content {
        margin-left: 0;
    }
}

/* 自定义滚动条 */
::-webkit-scrollbar {
    width: 8px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
}

::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
    background: #555;
}
```

### 2. 优化布局模板

更新`app/view/layout.html`：
```html
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title|default='船舶证书管理系统'}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="/css/custom.css" rel="stylesheet">
    <style>
        /* 内联样式，避免闪烁 */
        .sidebar {
            background: linear-gradient(180deg, #4e73df 10%, #224abe 100%);
        }
    </style>
</head>
<body>
    <!-- 导航栏 -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="/">
                <i class="bi bi-shield-check me-2"></i>
                船舶证书管理系统
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    {if session('user')}
                    <li class="nav-item">
                        <a class="nav-link" href="/certificate/index">
                            <i class="bi bi-file-earmark-text me-1"></i> 证书管理
                        </a>
                    </li>
                    {if session('user.role') == 'admin'}
                    <li class="nav-item">
                        <a class="nav-link" href="/user/index">
                            <i class="bi bi-people me-1"></i> 用户管理
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/admin/index">
                            <i class="bi bi-gear me-1"></i> 系统管理
                        </a>
                    </li>
                    {/if}
                    {/if}
                </ul>
                <ul class="navbar-nav">
                    {if session('user')}
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i> {:session('user.real_name')}
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="/user/profile">
                                <i class="bi bi-person me-2"></i>个人资料
                            </a></li>
                            <li><a class="dropdown-item" href="/auth/changePassword">
                                <i class="bi bi-key me-2"></i>修改密码
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/auth/logout">
                                <i class="bi bi-box-arrow-right me-2"></i>退出登录
                            </a></li>
                        </ul>
                    </li>
                    {else}
                    <li class="nav-item">
                        <a class="nav-link" href="/auth/login">
                            <i class="bi bi-box-arrow-in-right me-1"></i>登录
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/auth/register">
                            <i class="bi bi-person-plus me-1"></i>注册
                        </a>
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
            <nav class="col-md-3 col-lg-2 d-md-block sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link {if request()->controller() == 'Certificate'}active{/if}" href="/certificate/index">
                                <i class="bi bi-file-earmark-text"></i>
                                <span>证书管理</span>
                            </a>
                        </li>
                        {if session('user.role') == 'admin'}
                        <li class="nav-item">
                            <a class="nav-link {if request()->controller() == 'User'}active{/if}" href="/user/index">
                                <i class="bi bi-people"></i>
                                <span>用户管理</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {if request()->controller() == 'Admin'}active{/if}" href="/admin/index">
                                <i class="bi bi-gear"></i>
                                <span>系统管理</span>
                            </a>
                        </li>
                        {/if}
                        <li class="nav-item">
                            <a class="nav-link" href="/user/profile">
                                <i class="bi bi-person"></i>
                                <span>个人资料</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- 主内容区 -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">{$page_title|default='首页'}</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-download"></i> 导出
                            </button>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle">
                            <i class="bi bi-calendar3"></i> 本周
                        </button>
                    </div>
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

    <!-- 浮动操作按钮 -->
    {if session('user')}
    <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 5;">
        <button type="button" class="btn btn-primary btn-lg rounded-circle shadow" id="floatingBtn">
            <i class="bi bi-plus"></i>
        </button>
    </div>
    {/if}

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="/js/custom.js"></script>
    
    {block name="script"}{/block}
</body>
</html>
```

### 3. 创建自定义JavaScript文件

创建`public/js/custom.js`：
```javascript
// 自定义JavaScript
$(document).ready(function() {
    // 初始化工具提示
    $('[data-bs-toggle="tooltip"]').tooltip();
    
    // 初始化弹出框
    $('[data-bs-toggle="popover"]').popover();
    
    // 表格行点击效果
    $('.table tbody tr').on('click', function() {
        $(this).addClass('table-active').siblings().removeClass('table-active');
    });
    
    // 表单验证
    $('form').on('submit', function(e) {
        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        $(this).addClass('was-validated');
    });
    
    // 确认对话框
    $('.confirm-delete').on('click', function(e) {
        e.preventDefault();
        const url = $(this).attr('href');
        const title = $(this).data('title') || '确认删除';
        const text = $(this).data('text') || '此操作不可恢复，确定删除吗？';
        
        if (confirm(text)) {
            window.location.href = url;
        }
    });
    
    // 返回顶部按钮
    $(window).scroll(function() {
        if ($(this).scrollTop() > 200) {
            $('#backToTop').fadeIn();
        } else {
            $('#backToTop').fadeOut();
        }
    });
    
    $('#backToTop').on('click', function() {
        $('html, body').animate({scrollTop: 0}, 500);
    });
    
    // 侧边栏切换（移动端）
    $('#sidebarToggle').on('click', function() {
        $('.sidebar').toggleClass('active');
    });
    
    // 搜索框自动完成
    $('.search-input').on('input', function() {
        const keyword = $(this).val();
        if (keyword.length > 0) {
            // 发送AJAX请求获取搜索建议
            $.get('/search/suggest', {keyword: keyword}, function(data) {
                // 处理搜索建议
            });
        }
    });
    
    // 图片预览
    $('.image-preview').on('click', function() {
        const imgSrc = $(this).attr('src');
        const modal = `
            <div class="modal fade" id="imageModal" tabindex="-1">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-body p-0">
                            <img src="${imgSrc}" class="img-fluid" alt="预览图片">
                        </div>
                    </div>
                </div>
            </div>
        `;
        $('body').append(modal);
        $('#imageModal').modal('show');
        $('#imageModal').on('hidden.bs.modal', function() {
            $(this).remove();
        });
    });
});

// 工具函数
function showMessage(message, type = 'success') {
    const alertClass = type === 'success' ? 'alert-success' : 
                       type === 'error' ? 'alert-danger' : 
                       type === 'warning' ? 'alert-warning' : 'alert-info';
    
    const alert = `
        <div class="alert ${alertClass} alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999;" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    $('body').append(alert);
    
    setTimeout(function() {
        $('.alert').alert('close');
    }, 3000);
}

function showLoading(element) {
    const originalText = $(element).text();
    $(element).html('<span class="loading"></span> 加载中...');
    $(element).prop('disabled', true);
    $(element).data('original-text', originalText);
}

function hideLoading(element) {
    const originalText = $(element).data('original-text');
    $(element).text(originalText);
    $(element).prop('disabled', false);
}

// AJAX请求封装
function ajaxRequest(url, method, data, successCallback, errorCallback) {
    $.ajax({
        url: url,
        type: method,
        data: data,
        dataType: 'json',
        beforeSend: function() {
            showLoading('.btn-submit');
        },
        success: function(response) {
            hideLoading('.btn-submit');
            if (response.code === 200) {
                if (successCallback) successCallback(response);
                else showMessage(response.message, 'success');
            } else {
                if (errorCallback) errorCallback(response);
                else showMessage(response.message, 'error');
            }
        },
        error: function(xhr, status, error) {
            hideLoading('.btn-submit');
            if (errorCallback) errorCallback({message: '请求失败：' + error});
            else showMessage('请求失败，请重试', 'error');
        }
    });
}
```

### 4. 优化证书列表页面

更新`app/view/certificate/index.html`：
```html
{extend name="layout"}

{block name="content"}
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">证书管理</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="/certificate/add" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> 添加证书
            </a>
        </div>
        <div class="btn-group">
            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-filter me-1"></i> 筛选
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="#" onclick="filterByStatus(1)">有效证书</a></li>
                <li><a class="dropdown-item" href="#" onclick="filterByStatus(2)">已过期</a></li>
                <li><a class="dropdown-item" href="#" onclick="filterByStatus(3)">已归档</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="#" onclick="clearFilter()">清除筛选</a></li>
            </ul>
        </div>
    </div>
</div>

<!-- 统计卡片 -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">总证书</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="totalCount">-</div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-file-earmark-text fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">有效</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="validCount">-</div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-check-circle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">即将到期</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="expiringCount">-</div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-exclamation-triangle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">本月新增</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="thisMonthCount">-</div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-calendar-plus fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 证书列表 -->
<div class="card shadow">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">证书列表</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-items-center">
                <thead class="table-light">
                    <tr>
                        <th>证书名称</th>
                        <th>证书编号</th>
                        <th>证书类型</th>
                        <th>发证日期</th>
                        <th>到期日期</th>
                        <th>状态</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody id="certificateList">
                    <!-- 数据将通过JavaScript加载 -->
                </tbody>
            </table>
        </div>
        
        <!-- 分页 -->
        <nav aria-label="Page navigation" class="mt-3">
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
let currentFilter = '';

function loadCertificateList(page = 1, filter = '') {
    currentPage = page;
    currentFilter = filter;
    
    showLoading('.card-body');
    
    const params = new URLSearchParams({
        page: page,
        limit: 10
    });
    
    if (filter) {
        params.append('status', filter);
    }
    
    fetch('/certificate/index?' + params.toString(), {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.code === 200) {
            renderCertificateList(data.data.list);
            renderPagination(data.data.total, data.data.page, data.data.limit);
            updateStatistics(data.data.statistics);
        } else {
            showMessage(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('加载失败，请重试', 'error');
    })
    .finally(() => {
        hideLoading('.card-body');
    });
}

function renderCertificateList(list) {
    const tbody = document.getElementById('certificateList');
    tbody.innerHTML = '';
    
    if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center">暂无数据</td></tr>';
        return;
    }
    
    list.forEach(item => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <div class="d-flex align-items-center">
                    <div class="ms-3">
                        <div class="fw-bold">${item.certificate_name}</div>
                    </div>
                </div>
            </td>
            <td>${item.certificate_no}</td>
            <td>
                <span class="badge bg-info">${item.certificate_type}</span>
            </td>
            <td>${item.issue_date || '-'}</td>
            <td>
                ${item.expire_date ? 
                    (new Date(item.expire_date) < new Date() ? 
                        '<span class="text-danger">' + item.expire_date + '</span>' : 
                        '<span>' + item.expire_date + '</span>') : '-'}
            </td>
            <td>
                ${getStatusLabel(item.status)}
            </td>
            <td>
                <div class="btn-group" role="group">
                    <a href="/certificate/detail/${item.id}" class="btn btn-sm btn-outline-info" title="查看">
                        <i class="bi bi-eye"></i>
                    </a>
                    <a href="/certificate/edit/${item.id}" class="btn btn-sm btn-outline-primary" title="编辑">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <button onclick="deleteCertificate(${item.id})" class="btn btn-sm btn-outline-danger" title="删除">
                        <i class="bi bi-trash"></i>
                    </button>
                    ${item.certificate_file ? 
                        `<a href="/certificate/download/${item.id}" class="btn btn-sm btn-outline-success" title="下载">
                            <i class="bi bi-download"></i>
                        </a>` : ''}
                </div>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function getStatusLabel(status) {
    const statusMap = {
        1: '<span class="badge bg-success">有效</span>',
        2: '<span class="badge bg-danger">已过期</span>',
        3: '<span class="badge bg-secondary">已归档</span>'
    };
    return statusMap[status] || '<span class="badge bg-secondary">未知</span>';
}

function renderPagination(total, page, limit) {
    const pagination = document.getElementById('pagination');
    pagination.innerHTML = '';
    
    const totalPages = Math.ceil(total / limit);
    
    // 上一页
    const prevLi = document.createElement('li');
    prevLi.className = `page-item ${page <= 1 ? 'disabled' : ''}`;
    prevLi.innerHTML = `<a class="page-link" href="#" onclick="loadCertificateList(${page - 1}, '${currentFilter}')">上一页</a>`;
    pagination.appendChild(prevLi);
    
    // 页码
    for (let i = 1; i <= totalPages; i++) {
        const li = document.createElement('li');
        li.className = `page-item ${i === page ? 'active' : ''}`;
        li.innerHTML = `<a class="page-link" href="#" onclick="loadCertificateList(${i}, '${currentFilter}')">${i}</a>`;
        pagination.appendChild(li);
    }
    
    // 下一页
    const nextLi = document.createElement('li');
    nextLi.className = `page-item ${page >= totalPages ? 'disabled' : ''}`;
    nextLi.innerHTML = `<a class="page-link" href="#" onclick="loadCertificateList(${page + 1}, '${currentFilter}')">下一页</a>`;
    pagination.appendChild(nextLi);
}

function updateStatistics(statistics) {
    if (statistics) {
        document.getElementById('totalCount').textContent = statistics.totalCertificates || 0;
        document.getElementById('validCount').textContent = statistics.validCertificates || 0;
        document.getElementById('expiringCount').textContent = statistics.expiringCertificates || 0;
        document.getElementById('thisMonthCount').textContent = statistics.thisMonthCertificates || 0;
    }
}

function filterByStatus(status) {
    loadCertificateList(1, status);
}

function clearFilter() {
    loadCertificateList(1, '');
}

function deleteCertificate(id) {
    if (confirm('确定要删除这个证书吗？')) {
        fetch(`/certificate/delete/${id}`, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.code === 200) {
                showMessage(data.message, 'success');
                loadCertificateList(currentPage, currentFilter);
            } else {
                showMessage(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('删除失败，请重试', 'error');
        });
    }
}

// 页面加载时获取数据
document.addEventListener('DOMContentLoaded', function() {
    loadCertificateList();
});
</script>
{/block}
```

## 交付物

1. 自定义CSS样式文件
2. 优化后的布局模板
3. 自定义JavaScript文件
4. 优化后的页面示例
5. 图标和字体资源

## 验收标准

1. ✅ 界面样式美观一致
2. ✅ 交互效果流畅自然
3. ✅ 响应式设计正常
4. ✅ 用户体验良好
5. ✅ 加载速度合理

---

完成此任务后，系统界面将得到全面美化优化，提供更好的用户体验。