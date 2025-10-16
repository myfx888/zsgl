# EXT-10: 响应式设计

## 任务概述

实现系统的响应式设计，确保在不同设备上（桌面、平板、手机）都能提供良好的用户体验，包括自适应布局、移动端优化、触摸友好等。

## 前置条件

- 已完成所有MVP任务
- 已完成EXT-01到EXT-09扩展任务

## 具体步骤

### 1. 创建响应式CSS

创建`public/css/responsive.css`：
```css
/* 响应式设计样式 */

/* 超小屏幕 (手机, 576px 及以下) */
@media (max-width: 575.98px) {
    /* 导航栏调整 */
    .navbar-brand {
        font-size: 1.2rem;
    }
    
    .navbar-nav {
        text-align: center;
    }
    
    .navbar-nav .nav-link {
        padding: 0.5rem 1rem;
    }
    
    /* 侧边栏调整 */
    .sidebar {
        position: fixed;
        top: 0;
        left: -250px;
        width: 250px;
        height: 100vh;
        z-index: 1040;
        transition: all 0.3s ease;
    }
    
    .sidebar.active {
        left: 0;
    }
    
    .sidebar-toggle {
        display: block;
        position: fixed;
        top: 15px;
        left: 15px;
        z-index: 1050;
        background-color: var(--primary-color);
        color: white;
        border: none;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.2);
    }
    
    /* 主内容区调整 */
    .main-content {
        margin-left: 0;
        padding: 1rem;
    }
    
    /* 卡片调整 */
    .card {
        margin-bottom: 1rem;
    }
    
    .card-body {
        padding: 1rem;
    }
    
    /* 表格调整 */
    .table-responsive {
        border: none;
    }
    
    .table {
        font-size: 0.875rem;
    }
    
    .table th,
    .table td {
        padding: 0.5rem;
        vertical-align: middle;
    }
    
    /* 表单调整 */
    .form-control {
        font-size: 16px; /* 防止iOS缩放 */
    }
    
    .form-row > .col,
    .form-row > [class*="col-"] {
        margin-bottom: 1rem;
    }
    
    /* 按钮调整 */
    .btn {
        font-size: 0.875rem;
        padding: 0.5rem 1rem;
    }
    
    .btn-group {
        flex-direction: column;
    }
    
    .btn-group .btn {
        margin-bottom: 0.25rem;
    }
    
    /* 分页调整 */
    .pagination {
        flex-wrap: wrap;
    }
    
    .pagination .page-link {
        padding: 0.5rem 0.75rem;
        font-size: 0.875rem;
    }
    
    /* 模态框调整 */
    .modal-dialog {
        margin: 0.5rem;
    }
    
    .modal-content {
        border-radius: 0.5rem;
    }
    
    /* 统计卡片调整 */
    .card.border-left-primary,
    .card.border-left-success,
    .card.border-left-info,
    .card.border-left-warning {
        margin-bottom: 1rem;
    }
    
    /* 工具栏调整 */
    .btn-toolbar {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    /* 搜索表单调整 */
    .search-form {
        flex-direction: column;
    }
    
    .search-form .form-control {
        border-radius: 0.35rem;
        margin-bottom: 0.5rem;
    }
}

/* 小屏幕 (手机横屏, 576px 及以上) */
@media (min-width: 576px) and (max-width: 767.98px) {
    .sidebar {
        width: 200px;
    }
    
    .main-content {
        margin-left: 200px;
    }
    
    .card-body {
        padding: 1.25rem;
    }
    
    .table {
        font-size: 0.9rem;
    }
}

/* 中等屏幕 (平板, 768px 及以上) */
@media (min-width: 768px) and (max-width: 991.98px) {
    .sidebar {
        width: 220px;
    }
    
    .main-content {
        margin-left: 220px;
    }
    
    .sidebar-toggle {
        display: none;
    }
    
    .navbar-expand-lg .navbar-nav {
        flex-direction: row;
    }
    
    .table {
        font-size: 0.9rem;
    }
}

/* 大屏幕 (桌面, 992px 及以上) */
@media (min-width: 992px) and (max-width: 1199.98px) {
    .sidebar {
        width: 240px;
    }
    
    .main-content {
        margin-left: 240px;
    }
}

/* 超大屏幕 (大桌面, 1200px 及以上) */
@media (min-width: 1200px) {
    .sidebar {
        width: 250px;
    }
    
    .main-content {
        margin-left: 250px;
    }
    
    .container-fluid {
        max-width: 1400px;
    }
}

/* 横屏模式调整 */
@media screen and (orientation: landscape) and (max-height: 500px) {
    .navbar {
        padding: 0.25rem 1rem;
    }
    
    .navbar-brand {
        font-size: 1rem;
        padding: 0.25rem 0;
    }
    
    .main-content {
        padding-top: 0.5rem;
    }
}

/* 打印样式 */
@media print {
    .sidebar,
    .navbar,
    .btn,
    .pagination,
    .modal {
        display: none !important;
    }
    
    .main-content {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    
    .card {
        border: 1px solid #ddd;
        break-inside: avoid;
        margin-bottom: 1rem;
    }
    
    .table {
        font-size: 0.8rem;
    }
    
    .badge {
        border: 1px solid #ddd;
    }
}

/* 高对比度模式 */
@media (prefers-contrast: high) {
    .btn {
        border-width: 2px;
    }
    
    .card {
        border-width: 2px;
    }
    
    .form-control {
        border-width: 2px;
    }
}

/* 减少动画模式 */
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}

/* 暗色模式支持 */
@media (prefers-color-scheme: dark) {
    :root {
        --bg-color: #121212;
        --text-color: #ffffff;
        --card-bg: #1e1e1e;
        --border-color: #333333;
    }
    
    body {
        background-color: var(--bg-color);
        color: var(--text-color);
    }
    
    .card {
        background-color: var(--card-bg);
        border-color: var(--border-color);
    }
    
    .table {
        color: var(--text-color);
    }
    
    .form-control {
        background-color: var(--card-bg);
        border-color: var(--border-color);
        color: var(--text-color);
    }
}
```

### 2. 更新移动端导航

创建`app/view/layout_mobile.html`：
```html
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>{$title|default='船舶证书管理系统'}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/css/custom.css" rel="stylesheet">
    <link href="/css/responsive.css" rel="stylesheet">
</head>
<body>
    <!-- 移动端侧边栏遮罩 -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <!-- 侧边栏切换按钮 -->
    <button class="sidebar-toggle" id="sidebarToggle">
        <i class="bi bi-list"></i>
    </button>
    
    <!-- 导航栏 -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="/">
                <i class="bi bi-shield-check me-2"></i>
                <span class="d-none d-sm-inline">船舶证书管理系统</span>
                <span class="d-sm-none">证书管理</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    {if session('user')}
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i> {:session('user.real_name')}
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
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
            <nav class="col-md-3 col-lg-2 d-md-block sidebar" id="sidebar">
                <div class="position-sticky pt-3">
                    <div class="sidebar-header p-3 text-white">
                        <h5 class="mb-0">功能菜单</h5>
                    </div>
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
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">{$page_title|default='首页'}</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="refreshBtn">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                    </div>
                </div>
                {__CONTENT__}
            </main>
        </div>
        {else}
        <div class="row justify-content-center">
            <div class="col-md-8">
                {__CONTENT__}
            </div>
        </div>
        {/if}
    </div>

    <!-- 底部导航栏（移动端） -->
    {if session('user')}
    <nav class="navbar navbar-dark bg-primary fixed-bottom d-md-none" id="bottomNav">
        <div class="container-fluid">
            <ul class="nav nav-justified">
                <li class="nav-item">
                    <a class="nav-link {if request()->controller() == 'Certificate'}active{/if}" href="/certificate/index">
                        <i class="bi bi-file-earmark-text d-block"></i>
                        <span class="small">证书</span>
                    </a>
                </li>
                {if session('user.role') == 'admin'}
                <li class="nav-item">
                    <a class="nav-link {if request()->controller() == 'User'}active{/if}" href="/user/index">
                        <i class="bi bi-people d-block"></i>
                        <span class="small">用户</span>
                    </a>
                </li>
                {/if}
                <li class="nav-item">
                    <a class="nav-link" href="/certificate/expiring">
                        <i class="bi bi-exclamation-triangle d-block"></i>
                        <span class="small">提醒</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/user/profile">
                        <i class="bi bi-person d-block"></i>
                        <span class="small">我的</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>
    {/if}

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="/js/custom.js"></script>
    <script src="/js/responsive.js"></script>
    
    {block name="script"}{/block}
</body>
</html>
```

### 3. 创建响应式JavaScript

创建`public/js/responsive.js`：
```javascript
// 响应式设计JavaScript
$(document).ready(function() {
    // 侧边栏切换
    $('#sidebarToggle').on('click', function() {
        $('#sidebar').toggleClass('active');
        $('#sidebarOverlay').toggleClass('active');
        $('body').toggleClass('sidebar-open');
    });
    
    // 遮罩层点击关闭侧边栏
    $('#sidebarOverlay').on('click', function() {
        $('#sidebar').removeClass('active');
        $('#sidebarOverlay').removeClass('active');
        $('body').removeClass('sidebar-open');
    });
    
    // 响应式表格处理
    $('.table-responsive').each(function() {
        const table = $(this).find('table');
        const headers = [];
        
        // 获取表头
        table.find('thead th').each(function() {
            headers.push($(this).text());
        });
        
        // 为移动端表格添加数据属性
        if (window.innerWidth < 768) {
            table.find('tbody tr').each(function() {
                $(this).find('td').each(function(index) {
                    $(this).attr('data-label', headers[index]);
                });
            });
        }
    });
    
    // 移动端卡片式表格
    function makeCardTable(table) {
        const cardTable = $('<div class="card-table"></div>');
        
        table.find('tbody tr').each(function() {
            const card = $('<div class="card mb-3"></div>');
            const cardBody = $('<div class="card-body"></div>');
            
            $(this).find('td').each(function(index) {
                const label = $(this).attr('data-label') || '';
                const value = $(this).html();
                
                if (label) {
                    const row = $('<div class="row mb-2"></div>');
                    const labelCol = $('<div class="col-5"><strong>' + label + ':</strong></div>');
                    const valueCol = $('<div class="col-7">' + value + '</div>');
                    
                    row.append(labelCol).append(valueCol);
                    cardBody.append(row);
                }
            });
            
            card.append(cardBody);
            cardTable.append(card);
        });
        
        return cardTable;
    }
    
    // 窗口大小改变时处理表格
    $(window).on('resize', function() {
        if (window.innerWidth < 768) {
            $('.table-responsive').each(function() {
                const table = $(this).find('table');
                if (!table.hasClass('processed')) {
                    const cardTable = makeCardTable(table);
                    $(this).after(cardTable);
                    $(this).hide();
                    table.addClass('processed');
                }
            });
        } else {
            $('.table-responsive').show();
            $('.card-table').remove();
            $('.table').removeClass('processed');
        }
    });
    
    // 初始检查
    $(window).trigger('resize');
    
    // 移动端下拉菜单优化
    $('.dropdown-toggle').on('click', function(e) {
        if (window.innerWidth < 768) {
            e.preventDefault();
            const dropdown = $(this).next('.dropdown-menu');
            
            // 关闭其他下拉菜单
            $('.dropdown-menu').not(dropdown).removeClass('show');
            
            dropdown.toggleClass('show');
        }
    });
    
    // 点击其他地方关闭下拉菜单
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.dropdown').length) {
            $('.dropdown-menu').removeClass('show');
        }
    });
    
    // 移动端搜索框优化
    $('.search-input').on('focus', function() {
        if (window.innerWidth < 768) {
            $(this).parent().addClass('search-focus');
        }
    }).on('blur', function() {
        if (window.innerWidth < 768) {
            $(this).parent().removeClass('search-focus');
        }
    });
    
    // 移动端表单验证优化
    $('form').on('submit', function(e) {
        if (window.innerWidth < 768) {
            const firstInvalid = $(this).find(':invalid').first();
            if (firstInvalid.length) {
                e.preventDefault();
                firstInvalid.focus();
                
                // 滚动到第一个无效字段
                $('html, body').animate({
                    scrollTop: firstInvalid.offset().top - 100
                }, 500);
            }
        }
    });
    
    // 移动端文件上传优化
    $('.custom-file-input').on('change', function() {
        const fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').text(fileName);
    });
    
    // 移动端长按事件
    let pressTimer;
    
    $('.long-press').on('touchstart', function(e) {
        const $this = $(this);
        pressTimer = setTimeout(function() {
            $this.trigger('longPress');
        }, 800);
        
        return false;
    }).on('touchend', function() {
        clearTimeout(pressTimer);
        return false;
    });
    
    // 移动端滑动删除
    let startX, startY, distX, distY;
    
    $('.swipe-delete').on('touchstart', function(e) {
        const touch = e.originalEvent.touches[0];
        startX = touch.clientX;
        startY = touch.clientY;
    }).on('touchmove', function(e) {
        const touch = e.originalEvent.touches[0];
        distX = touch.clientX - startX;
        distY = touch.clientY - startY;
        
        // 如果水平滑动距离大于垂直滑动距离
        if (Math.abs(distX) > Math.abs(distY)) {
            e.preventDefault();
        }
    }).on('touchend', function(e) {
        // 如果水平滑动距离大于50px
        if (Math.abs(distX) > 50 && Math.abs(distY) < 50) {
            if (distX > 0) {
                // 向右滑动
                $(this).trigger('swipeRight');
            } else {
                // 向左滑动
                $(this).trigger('swipeLeft');
            }
        }
        
        startX = startY = distX = distY = 0;
    });
    
    // 移动端刷新按钮
    $('#refreshBtn').on('click', function() {
        const $this = $(this);
        $this.find('i').addClass('fa-spin');
        
        // 模拟刷新
        setTimeout(function() {
            $this.find('i').removeClass('fa-spin');
            location.reload();
        }, 1000);
    });
    
    // 移动端返回顶部按钮
    $(window).scroll(function() {
        if ($(this).scrollTop() > 300) {
            $('#backToTop').addClass('show');
        } else {
            $('#backToTop').removeClass('show');
        }
    });
    
    // 检测设备类型
    function detectDevice() {
        const userAgent = navigator.userAgent.toLowerCase();
        const isMobile = /android|webos|iphone|ipad|ipod|blackberry|iemobile|opera mini/i.test(userAgent);
        const isTablet = /ipad|android(?!.*mobile)/i.test(userAgent);
        
        if (isMobile) {
            return 'mobile';
        } else if (isTablet) {
            return 'tablet';
        } else {
            return 'desktop';
        }
    }
    
    // 根据设备类型应用不同样式
    const deviceType = detectDevice();
    $('body').addClass('device-' + deviceType);
    
    // 检测是否为触摸设备
    function isTouchDevice() {
        return 'ontouchstart' in window || navigator.maxTouchPoints > 0;
    }
    
    if (isTouchDevice()) {
        $('body').addClass('touch-device');
    } else {
        $('body').addClass('no-touch-device');
    }
    
    // 检测屏幕方向
    function handleOrientationChange() {
        if (window.orientation === 90 || window.orientation === -90) {
            $('body').addClass('landscape').removeClass('portrait');
        } else {
            $('body').addClass('portrait').removeClass('landscape');
        }
    }
    
    window.addEventListener('orientationchange', handleOrientationChange);
    handleOrientationChange();
});
```

### 4. 优化移动端证书列表页面

创建`app/view/certificate/mobile_list.html`：
```html
{extend name="layout_mobile"}

{block name="content"}
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-2 mb-3 border-bottom">
    <h1 class="h3">证书管理</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="/certificate/add" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i> 添加
        </a>
    </div>
</div>

<!-- 移动端统计卡片 -->
<div class="row mb-3">
    <div class="col-6">
        <div class="card bg-primary text-white">
            <div class="card-body p-2 text-center">
                <div class="h5 mb-0" id="totalCount">-</div>
                <small>总证书</small>
            </div>
        </div>
    </div>
    <div class="col-6">
        <div class="card bg-success text-white">
            <div class="card-body p-2 text-center">
                <div class="h5 mb-0" id="validCount">-</div>
                <small>有效</small>
            </div>
        </div>
    </div>
</div>

<!-- 移动端搜索 -->
<div class="card mb-3">
    <div class="card-body p-2">
        <form class="search-form">
            <div class="input-group">
                <input type="text" class="form-control search-input" placeholder="搜索证书名称或编号">
                <button class="btn btn-outline-secondary" type="button">
                    <i class="bi bi-search"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 移动端筛选 -->
<div class="card mb-3">
    <div class="card-body p-2">
        <div class="row">
            <div class="col-6">
                <select class="form-select form-select-sm">
                    <option value="">所有类型</option>
                    <option value="船舶安全证书">船舶安全证书</option>
                    <option value="船员适任证书">船员适任证书</option>
                </select>
            </div>
            <div class="col-6">
                <select class="form-select form-select-sm">
                    <option value="">所有状态</option>
                    <option value="1">有效</option>
                    <option value="2">已过期</option>
                    <option value="3">已归档</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- 移动端证书列表 -->
<div class="card-list" id="certificateList">
    <!-- 证书卡片将通过JavaScript加载 -->
</div>

<!-- 加载更多按钮 -->
<div class="text-center mt-3">
    <button class="btn btn-outline-primary" id="loadMoreBtn">加载更多</button>
</div>
{/block}

{block name="script"}
<script>
let currentPage = 1;
let isLoading = false;
let hasMore = true;

function loadCertificateList(append = false) {
    if (isLoading || !hasMore) return;
    
    isLoading = true;
    showLoading('#loadMoreBtn');
    
    const params = new URLSearchParams({
        page: currentPage,
        limit: 5 // 移动端每页显示较少
    });
    
    fetch('/certificate/index?' + params.toString(), {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.code === 200) {
            if (append) {
                appendCertificateCards(data.data.list);
            } else {
                renderCertificateCards(data.data.list);
                updateStatistics(data.data.statistics);
            }
            
            // 检查是否还有更多数据
            hasMore = data.data.list.length >= 5;
            
            if (!hasMore) {
                $('#loadMoreBtn').text('没有更多了').prop('disabled', true);
            }
            
            currentPage++;
        } else {
            showMessage(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('加载失败，请重试', 'error');
    })
    .finally(() => {
        isLoading = false;
        hideLoading('#loadMoreBtn');
    });
}

function renderCertificateCards(list) {
    const container = document.getElementById('certificateList');
    container.innerHTML = '';
    
    if (list.length === 0) {
        container.innerHTML = '<div class="text-center p-4">暂无数据</div>';
        return;
    }
    
    list.forEach(item => {
        const card = createCertificateCard(item);
        container.appendChild(card);
    });
}

function appendCertificateCards(list) {
    const container = document.getElementById('certificateList');
    
    list.forEach(item => {
        const card = createCertificateCard(item);
        container.appendChild(card);
    });
}

function createCertificateCard(item) {
    const card = document.createElement('div');
    card.className = 'card mb-3 swipe-delete';
    
    // 状态颜色
    let statusColor = 'secondary';
    if (item.status == 1) statusColor = 'success';
    else if (item.status == 2) statusColor = 'danger';
    
    // 是否即将到期
    let isExpiring = false;
    if (item.expire_date) {
        const expireDate = new Date(item.expire_date);
        const today = new Date();
        const diffTime = expireDate - today;
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        
        if (diffDays > 0 && diffDays <= 30) {
            isExpiring = true;
        }
    }
    
    card.innerHTML = `
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <h6 class="card-title mb-1">${item.certificate_name}</h6>
                    <p class="card-text text-muted small mb-1">编号: ${item.certificate_no}</p>
                    <p class="card-text small mb-1">
                        <span class="badge bg-info">${item.certificate_type}</span>
                        <span class="badge bg-${statusColor} ms-1">${getStatusLabel(item.status)}</span>
                        ${isExpiring ? '<span class="badge bg-warning ms-1">即将到期</span>' : ''}
                    </p>
                    ${item.expire_date ? 
                        `<p class="card-text small mb-0">
                            到期: <span class="${new Date(item.expire_date) < new Date() ? 'text-danger' : ''}">${item.expire_date}</span>
                        </p>` : ''}
                </div>
                <div class="btn-group-vertical">
                    <a href="/certificate/detail/${item.id}" class="btn btn-sm btn-outline-info">
                        <i class="bi bi-eye"></i>
                    </a>
                    <a href="/certificate/edit/${item.id}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-pencil"></i>
                    </a>
                    ${item.certificate_file ? 
                        `<a href="/certificate/download/${item.id}" class="btn btn-sm btn-outline-success">
                            <i class="bi bi-download"></i>
                        </a>` : ''}
                </div>
            </div>
        </div>
    `;
    
    // 添加滑动删除事件
    $(card).on('swipeLeft', function() {
        if (confirm('确定要删除这个证书吗？')) {
            deleteCertificate(item.id);
        }
    });
    
    return card;
}

function getStatusLabel(status) {
    const statusMap = {
        1: '有效',
        2: '已过期',
        3: '已归档'
    };
    return statusMap[status] || '未知';
}

function updateStatistics(statistics) {
    if (statistics) {
        document.getElementById('totalCount').textContent = statistics.totalCertificates || 0;
        document.getElementById('validCount').textContent = statistics.validCertificates || 0;
    }
}

function deleteCertificate(id) {
    fetch(`/certificate/delete/${id}`, {
        method: 'DELETE'
    })
    .then(response => response.json())
    .then(data => {
        if (data.code === 200) {
            showMessage(data.message, 'success');
            loadCertificateList();
        } else {
            showMessage(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('删除失败，请重试', 'error');
    });
}

// 加载更多按钮事件
$('#loadMoreBtn').on('click', function() {
    loadCertificateList(true);
});

// 搜索事件
$('.search-input').on('input', function() {
    // 防抖处理
    clearTimeout(window.searchTimer);
    window.searchTimer = setTimeout(function() {
        currentPage = 1;
        hasMore = true;
        loadCertificateList();
    }, 500);
});

// 筛选事件
$('select').on('change', function() {
    currentPage = 1;
    hasMore = true;
    loadCertificateList();
});

// 页面加载时获取数据
$(document).ready(function() {
    loadCertificateList();
});
</script>
{/block}
```

### 5. 配置移动端路由

在`route/app.php`中添加移动端路由：
```php
// 移动端证书列表
Route::get('/certificate/mobileList', 'Certificate/mobileList')->middleware('auth');
```

### 6. 更新控制器添加移动端方法

在`app/controller/Certificate.php`中添加移动端方法：
```php
/**
 * 移动端证书列表
 */
public function mobileList()
{
    if (request()->isAjax()) {
        $params = [
            'page' => input('get.page', 1),
            'limit' => input('get.limit', 5),
            'keyword' => input('get.keyword', ''),
            'certificate_type' => input('get.certificate_type', ''),
            'status' => input('get.status', ''),
        ];
        
        $list = CertificateService::getCertificateList($params);
        
        return $this->success('获取成功', [
            'list' => $list->items(),
            'total' => $list->total(),
            'page' => $params['page'],
            'limit' => $params['limit']
        ]);
    }
    
    return View::fetch('certificate/mobile_list');
}
```

## 交付物

1. 响应式CSS样式文件
2. 移动端布局模板
3. 响应式JavaScript文件
4. 移动端页面示例
5. 移动端路由配置
6. 更新的控制器方法

## 验收标准

1. ✅ 在不同设备上显示正常
2. ✅ 移动端触摸操作流畅
3. ✅ 响应式布局自适应
4. ✅ 移动端性能良好
5. ✅ 横竖屏切换正常

---

完成此任务后，系统将具有完整的响应式设计，能够在各种设备上提供良好的用户体验。