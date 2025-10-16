<?php
/**
 * 综合认证系统测试工具
 * 用于测试所有认证方案是否能解决登录后无法跳转到管理员后台的问题
 */

// 显示所有错误
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 设置内容类型
header('Content-Type: text/html; charset=utf-8');

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>综合认证系统测试工具</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fc;
            padding: 2rem;
        }
        .test-card {
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            border: none;
            margin-bottom: 2rem;
        }
        .test-result {
            padding: 1rem;
            border-radius: 0.35rem;
            margin-top: 1rem;
        }
        .success {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .error {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        .info {
            background-color: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
        }
        .warning {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
        }
        .auth-method {
            padding: 1.5rem;
            margin: 1rem 0;
            border-radius: 0.35rem;
            border-left: 4px solid #4e73df;
            background-color: #fff;
        }
        .auth-method.original {
            border-left-color: #e74a3b;
        }
        .auth-method.simple {
            border-left-color: #4e73df;
        }
        .auth-method.token {
            border-left-color: #28a745;
        }
        .status-badge {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
        }
        .progress-ring {
            width: 120px;
            height: 120px;
            margin: 0 auto;
        }
        .progress-ring circle {
            transition: stroke-dashoffset 0.35s;
            transform: rotate(-90deg);
            transform-origin: 50% 50%;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h1 class="mb-4"><i class="bi bi-shield-check me-2"></i>综合认证系统测试工具</h1>
                <p class="lead">这个工具用于测试三种不同的认证方案，找出解决登录后无法跳转到管理员后台问题的最佳方案。</p>
            </div>
        </div>

        <!-- 系统信息 -->
        <div class="test-card card">
            <div class="card-header">
                <h5><i class="bi bi-info-circle me-2"></i>系统信息</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-sm">
                            <tr>
                                <td>PHP版本:</td>
                                <td><?php echo PHP_VERSION; ?></td>
                            </tr>
                            <tr>
                                <td>服务器软件:</td>
                                <td><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></td>
                            </tr>
                            <tr>
                                <td>当前时间:</td>
                                <td><?php echo date('Y-m-d H:i:s'); ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-sm">
                            <tr>
                                <td>Session状态:</td>
                                <td><?php echo session_status(); ?> (<?php echo session_status() === PHP_SESSION_ACTIVE ? '已启动' : '未启动'; ?>)</td>
                            </tr>
                            <tr>
                                <td>Session ID:</td>
                                <td><?php echo session_id(); ?></td>
                            </tr>
                            <tr>
                                <td>Cookie支持:</td>
                                <td><?php echo isset($_COOKIE) ? '支持' : '不支持'; ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 认证方案对比 -->
        <div class="test-card card">
            <div class="card-header">
                <h5><i class="bi bi-three-dots me-2"></i>认证方案对比</h5>
            </div>
            <div class="card-body">
                <!-- 原始认证方案 -->
                <div class="auth-method original">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h6><i class="bi bi-shield-exclamation me-2"></i>原始认证方案 (Session-based)</h6>
                            <p class="mb-1">使用ThinkPHP框架的Session机制，包含复杂的中间件和权限验证。</p>
                            <small class="text-muted">路由: /auth/login → /admin/dashboard</small>
                        </div>
                        <div class="col-md-4 text-end">
                            <span id="originalStatus" class="badge bg-secondary status-badge">未测试</span>
                            <div class="mt-2">
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="testOriginalAuth()">
                                    <i class="bi bi-play-circle me-1"></i>测试
                                </button>
                                <a href="/auth/login" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-box-arrow-in-right me-1"></i>登录
                                </a>
                            </div>
                        </div>
                    </div>
                    <div id="originalResult" class="test-result mt-3" style="display: none;"></div>
                </div>

                <!-- 简化认证方案 -->
                <div class="auth-method simple">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h6><i class="bi bi-shield me-2"></i>简化认证方案 (Simplified Session)</h6>
                            <p class="mb-1">简化Session处理逻辑，使用最直接的方式保存和验证Session数据。</p>
                            <small class="text-muted">路由: /simple/login → /simple/dashboard</small>
                        </div>
                        <div class="col-md-4 text-end">
                            <span id="simpleStatus" class="badge bg-secondary status-badge">未测试</span>
                            <div class="mt-2">
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="testSimpleAuth()">
                                    <i class="bi bi-play-circle me-1"></i>测试
                                </button>
                                <a href="/simple/login" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-box-arrow-in-right me-1"></i>登录
                                </a>
                            </div>
                        </div>
                    </div>
                    <div id="simpleResult" class="test-result mt-3" style="display: none;"></div>
                </div>

                <!-- Token认证方案 -->
                <div class="auth-method token">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h6><i class="bi bi-key me-2"></i>Token认证方案 (Token-based)</h6>
                            <p class="mb-1">完全绕过Session机制，使用安全的Token进行身份验证。</p>
                            <small class="text-muted">路由: /token/login → /token/dashboard</small>
                        </div>
                        <div class="col-md-4 text-end">
                            <span id="tokenStatus" class="badge bg-secondary status-badge">未测试</span>
                            <div class="mt-2">
                                <button type="button" class="btn btn-sm btn-outline-success" onclick="testTokenAuth()">
                                    <i class="bi bi-play-circle me-1"></i>测试
                                </button>
                                <a href="/token/login" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-box-arrow-in-right me-1"></i>登录
                                </a>
                            </div>
                        </div>
                    </div>
                    <div id="tokenResult" class="test-result mt-3" style="display: none;"></div>
                </div>
            </div>
        </div>

        <!-- 自动化测试 -->
        <div class="test-card card">
            <div class="card-header">
                <h5><i class="bi bi-robot me-2"></i>自动化测试</h5>
            </div>
            <div class="card-body text-center">
                <p class="mb-3">运行完整的自动化测试，自动测试所有认证方案并生成对比报告。</p>
                <button type="button" class="btn btn-lg btn-primary" onclick="runAutomatedTest()">
                    <i class="bi bi-play-circle me-2"></i>运行自动化测试
                </button>
                <div id="automatedTestProgress" class="mt-3" style="display: none;">
                    <div class="progress">
                        <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%"></div>
                    </div>
                    <small id="progressText" class="text-muted mt-2 d-block">准备开始测试...</small>
                </div>
                <div id="automatedTestResult" class="mt-3"></div>
            </div>
        </div>

        <!-- 测试结果汇总 -->
        <div class="test-card card">
            <div class="card-header">
                <h5><i class="bi bi-clipboard-check me-2"></i>测试结果汇总</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-4">
                        <div class="progress-ring">
                            <svg width="120" height="120">
                                <circle cx="60" cy="60" r="50" stroke="#e9ecef" stroke-width="10" fill="none"></circle>
                                <circle id="originalProgress" cx="60" cy="60" r="50" stroke="#e74a3b" stroke-width="10" fill="none"
                                    stroke-dasharray="314" stroke-dashoffset="314"></circle>
                            </svg>
                            <div class="progress-ring-text">
                                <h6>原始认证</h6>
                                <span id="originalScore" class="badge bg-secondary">0%</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="progress-ring">
                            <svg width="120" height="120">
                                <circle cx="60" cy="60" r="50" stroke="#e9ecef" stroke-width="10" fill="none"></circle>
                                <circle id="simpleProgress" cx="60" cy="60" r="50" stroke="#4e73df" stroke-width="10" fill="none"
                                    stroke-dasharray="314" stroke-dashoffset="314"></circle>
                            </svg>
                            <div class="progress-ring-text">
                                <h6>简化认证</h6>
                                <span id="simpleScore" class="badge bg-secondary">0%</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="progress-ring">
                            <svg width="120" height="120">
                                <circle cx="60" cy="60" r="50" stroke="#e9ecef" stroke-width="10" fill="none"></circle>
                                <circle id="tokenProgress" cx="60" cy="60" r="50" stroke="#28a745" stroke-width="10" fill="none"
                                    stroke-dasharray="314" stroke-dashoffset="314"></circle>
                            </svg>
                            <div class="progress-ring-text">
                                <h6>Token认证</h6>
                                <span id="tokenScore" class="badge bg-secondary">0%</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div id="summaryResult" class="mt-4">
                    <p class="text-muted text-center">请运行测试后查看汇总结果。</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let testResults = {
            original: { login: false, dashboard: false, score: 0 },
            simple: { login: false, dashboard: false, score: 0 },
            token: { login: false, dashboard: false, score: 0 }
        };

        function updateProgressRing(type, percentage) {
            const circle = document.getElementById(type + 'Progress');
            const score = document.getElementById(type + 'Score');
            const offset = 314 - (314 * percentage / 100);
            circle.style.strokeDashoffset = offset;
            score.textContent = percentage + '%';
            
            // 更新徽章颜色
            score.className = 'badge bg-' + (percentage === 100 ? 'success' : percentage >= 50 ? 'warning' : 'danger');
        }

        function testOriginalAuth() {
            $('#originalResult').html('<div class="info"><i class="bi bi-hourglass-split me-2"></i>正在测试原始认证方案...</div>').show();
            
            // 测试登录
            $.ajax({
                url: '/auth/doLogin',
                type: 'POST',
                data: { username: 'admin', password: 'admin123' },
                success: function(response) {
                    if (response.code === 200) {
                        testResults.original.login = true;
                        testOriginalDashboard();
                    } else {
                        $('#originalResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>登录失败: ' + response.msg + '</div>');
                        $('#originalStatus').text('失败').removeClass('bg-secondary bg-success bg-warning').addClass('bg-danger');
                        updateProgressRing('original', 0);
                        updateSummary();
                    }
                },
                error: function() {
                    $('#originalResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>登录请求失败</div>');
                    $('#originalStatus').text('错误').removeClass('bg-secondary bg-success bg-warning').addClass('bg-danger');
                    updateProgressRing('original', 0);
                    updateSummary();
                }
            });
        }

        function testOriginalDashboard() {
            $.ajax({
                url: '/admin/dashboard',
                type: 'GET',
                success: function(response) {
                    if (typeof response === 'string' && response.includes('仪表板')) {
                        $('#originalResult').html('<div class="success"><i class="bi bi-check-circle me-2"></i>原始认证方案测试成功！可以正常访问管理员仪表板。</div>');
                        $('#originalStatus').text('成功').removeClass('bg-secondary bg-danger bg-warning').addClass('bg-success');
                        testResults.original.dashboard = true;
                        testResults.original.score = 100;
                        updateProgressRing('original', 100);
                    } else {
                        $('#originalResult').html('<div class="warning"><i class="bi bi-exclamation-triangle me-2"></i>可以访问仪表板，但页面内容可能不正确</div>');
                        $('#originalStatus').text('部分成功').removeClass('bg-secondary bg-danger bg-success').addClass('bg-warning');
                        testResults.original.dashboard = true;
                        testResults.original.score = 50;
                        updateProgressRing('original', 50);
                    }
                    updateSummary();
                },
                error: function(xhr) {
                    if (xhr.status === 302 || xhr.status === 0) {
                        $('#originalResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>仪表板访问失败：被重定向到登录页面（这是原始问题）</div>');
                        $('#originalStatus').text('失败').removeClass('bg-secondary bg-success bg-warning').addClass('bg-danger');
                        testResults.original.score = testResults.original.login ? 25 : 0;
                        updateProgressRing('original', testResults.original.score);
                    } else {
                        $('#originalResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>仪表板访问失败：HTTP ' + xhr.status + '</div>');
                        $('#originalStatus').text('失败').removeClass('bg-secondary bg-success bg-warning').addClass('bg-danger');
                        updateProgressRing('original', 0);
                    }
                    updateSummary();
                }
            });
        }

        function testSimpleAuth() {
            $('#simpleResult').html('<div class="info"><i class="bi bi-hourglass-split me-2"></i>正在测试简化认证方案...</div>').show();
            
            // 测试登录
            $.ajax({
                url: '/simple/doLogin',
                type: 'POST',
                data: { username: 'admin', password: 'admin123' },
                success: function(response) {
                    if (response.code === 200) {
                        testResults.simple.login = true;
                        testSimpleDashboard();
                    } else {
                        $('#simpleResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>登录失败: ' + response.msg + '</div>');
                        $('#simpleStatus').text('失败').removeClass('bg-secondary bg-success bg-warning').addClass('bg-danger');
                        updateProgressRing('simple', 0);
                        updateSummary();
                    }
                },
                error: function() {
                    $('#simpleResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>登录请求失败</div>');
                    $('#simpleStatus').text('错误').removeClass('bg-secondary bg-success bg-warning').addClass('bg-danger');
                    updateProgressRing('simple', 0);
                    updateSummary();
                }
            });
        }

        function testSimpleDashboard() {
            $.ajax({
                url: '/simple/dashboard',
                type: 'GET',
                success: function(response) {
                    if (typeof response === 'string' && response.includes('简化版管理员仪表板')) {
                        $('#simpleResult').html('<div class="success"><i class="bi bi-check-circle me-2"></i>简化认证方案测试成功！可以正常访问管理员仪表板。</div>');
                        $('#simpleStatus').text('成功').removeClass('bg-secondary bg-danger bg-warning').addClass('bg-success');
                        testResults.simple.dashboard = true;
                        testResults.simple.score = 100;
                        updateProgressRing('simple', 100);
                    } else {
                        $('#simpleResult').html('<div class="warning"><i class="bi bi-exclamation-triangle me-2"></i>可以访问仪表板，但页面内容可能不正确</div>');
                        $('#simpleStatus').text('部分成功').removeClass('bg-secondary bg-danger bg-success').addClass('bg-warning');
                        testResults.simple.dashboard = true;
                        testResults.simple.score = 50;
                        updateProgressRing('simple', 50);
                    }
                    updateSummary();
                },
                error: function(xhr) {
                    if (xhr.status === 302 || xhr.status === 0) {
                        $('#simpleResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>仪表板访问失败：被重定向到登录页面</div>');
                        $('#simpleStatus').text('失败').removeClass('bg-secondary bg-success bg-warning').addClass('bg-danger');
                        testResults.simple.score = testResults.simple.login ? 25 : 0;
                        updateProgressRing('simple', testResults.simple.score);
                    } else {
                        $('#simpleResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>仪表板访问失败：HTTP ' + xhr.status + '</div>');
                        $('#simpleStatus').text('失败').removeClass('bg-secondary bg-success bg-warning').addClass('bg-danger');
                        updateProgressRing('simple', 0);
                    }
                    updateSummary();
                }
            });
        }

        function testTokenAuth() {
            $('#tokenResult').html('<div class="info"><i class="bi bi-hourglass-split me-2"></i>正在测试Token认证方案...</div>').show();
            
            // 测试登录
            $.ajax({
                url: '/token/doLogin',
                type: 'POST',
                data: { username: 'admin', password: 'admin123' },
                success: function(response) {
                    if (response.code === 200) {
                        testResults.token.login = true;
                        testTokenDashboard();
                    } else {
                        $('#tokenResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>登录失败: ' + response.msg + '</div>');
                        $('#tokenStatus').text('失败').removeClass('bg-secondary bg-success bg-warning').addClass('bg-danger');
                        updateProgressRing('token', 0);
                        updateSummary();
                    }
                },
                error: function() {
                    $('#tokenResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>登录请求失败</div>');
                    $('#tokenStatus').text('错误').removeClass('bg-secondary bg-success bg-warning').addClass('bg-danger');
                    updateProgressRing('token', 0);
                    updateSummary();
                }
            });
        }

        function testTokenDashboard() {
            $.ajax({
                url: '/token/dashboard',
                type: 'GET',
                success: function(response) {
                    if (typeof response === 'string' && response.includes('Token认证版管理员仪表板')) {
                        $('#tokenResult').html('<div class="success"><i class="bi bi-check-circle me-2"></i>Token认证方案测试成功！可以正常访问管理员仪表板。</div>');
                        $('#tokenStatus').text('成功').removeClass('bg-secondary bg-danger bg-warning').addClass('bg-success');
                        testResults.token.dashboard = true;
                        testResults.token.score = 100;
                        updateProgressRing('token', 100);
                    } else {
                        $('#tokenResult').html('<div class="warning"><i class="bi bi-exclamation-triangle me-2"></i>可以访问仪表板，但页面内容可能不正确</div>');
                        $('#tokenStatus').text('部分成功').removeClass('bg-secondary bg-danger bg-success').addClass('bg-warning');
                        testResults.token.dashboard = true;
                        testResults.token.score = 50;
                        updateProgressRing('token', 50);
                    }
                    updateSummary();
                },
                error: function(xhr) {
                    if (xhr.status === 302 || xhr.status === 0) {
                        $('#tokenResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>仪表板访问失败：被重定向到登录页面</div>');
                        $('#tokenStatus').text('失败').removeClass('bg-secondary bg-success bg-warning').addClass('bg-danger');
                        testResults.token.score = testResults.token.login ? 25 : 0;
                        updateProgressRing('token', testResults.token.score);
                    } else {
                        $('#tokenResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>仪表板访问失败：HTTP ' + xhr.status + '</div>');
                        $('#tokenStatus').text('失败').removeClass('bg-secondary bg-success bg-warning').addClass('bg-danger');
                        updateProgressRing('token', 0);
                    }
                    updateSummary();
                }
            });
        }

        function runAutomatedTest() {
            $('#automatedTestProgress').show();
            $('#automatedTestResult').html('');
            
            let currentStep = 0;
            const totalSteps = 6;
            const steps = [
                { text: '测试原始认证登录...', action: testOriginalAuthLogin },
                { text: '测试原始认证仪表板...', action: testOriginalAuthDashboard },
                { text: '测试简化认证登录...', action: testSimpleAuthLogin },
                { text: '测试简化认证仪表板...', action: testSimpleAuthDashboard },
                { text: '测试Token认证登录...', action: testTokenAuthLogin },
                { text: '测试Token认证仪表板...', action: testTokenAuthDashboard }
            ];
            
            function nextStep() {
                if (currentStep < totalSteps) {
                    const step = steps[currentStep];
                    $('#progressText').text(step.text);
                    $('#progressBar').css('width', ((currentStep + 1) / totalSteps * 100) + '%');
                    
                    setTimeout(() => {
                        step.action();
                        currentStep++;
                        nextStep();
                    }, 2000);
                } else {
                    $('#automatedTestProgress').hide();
                    generateAutomatedTestReport();
                }
            }
            
            nextStep();
        }

        function testOriginalAuthLogin() {
            $.ajax({
                url: '/auth/doLogin',
                type: 'POST',
                data: { username: 'admin', password: 'admin123' },
                success: function(response) {
                    testResults.original.login = response.code === 200;
                },
                error: function() {
                    testResults.original.login = false;
                }
            });
        }

        function testOriginalAuthDashboard() {
            $.ajax({
                url: '/admin/dashboard',
                type: 'GET',
                success: function(response) {
                    testResults.original.dashboard = typeof response === 'string' && response.includes('仪表板');
                    testResults.original.score = testResults.original.login && testResults.original.dashboard ? 100 : (testResults.original.login ? 25 : 0);
                    updateProgressRing('original', testResults.original.score);
                },
                error: function() {
                    testResults.original.dashboard = false;
                    testResults.original.score = testResults.original.login ? 25 : 0;
                    updateProgressRing('original', testResults.original.score);
                }
            });
        }

        function testSimpleAuthLogin() {
            $.ajax({
                url: '/simple/doLogin',
                type: 'POST',
                data: { username: 'admin', password: 'admin123' },
                success: function(response) {
                    testResults.simple.login = response.code === 200;
                },
                error: function() {
                    testResults.simple.login = false;
                }
            });
        }

        function testSimpleAuthDashboard() {
            $.ajax({
                url: '/simple/dashboard',
                type: 'GET',
                success: function(response) {
                    testResults.simple.dashboard = typeof response === 'string' && response.includes('简化版管理员仪表板');
                    testResults.simple.score = testResults.simple.login && testResults.simple.dashboard ? 100 : (testResults.simple.login ? 25 : 0);
                    updateProgressRing('simple', testResults.simple.score);
                },
                error: function() {
                    testResults.simple.dashboard = false;
                    testResults.simple.score = testResults.simple.login ? 25 : 0;
                    updateProgressRing('simple', testResults.simple.score);
                }
            });
        }

        function testTokenAuthLogin() {
            $.ajax({
                url: '/token/doLogin',
                type: 'POST',
                data: { username: 'admin', password: 'admin123' },
                success: function(response) {
                    testResults.token.login = response.code === 200;
                },
                error: function() {
                    testResults.token.login = false;
                }
            });
        }

        function testTokenAuthDashboard() {
            $.ajax({
                url: '/token/dashboard',
                type: 'GET',
                success: function(response) {
                    testResults.token.dashboard = typeof response === 'string' && response.includes('Token认证版管理员仪表板');
                    testResults.token.score = testResults.token.login && testResults.token.dashboard ? 100 : (testResults.token.login ? 25 : 0);
                    updateProgressRing('token', testResults.token.score);
                },
                error: function() {
                    testResults.token.dashboard = false;
                    testResults.token.score = testResults.token.login ? 25 : 0;
                    updateProgressRing('token', testResults.token.score);
                }
            });
        }

        function generateAutomatedTestReport() {
            let html = '<div class="alert alert-info"><h6><i class="bi bi-clipboard-check me-2"></i>自动化测试报告</h6>';
            html += '<table class="table table-sm mt-2">';
            html += '<thead><tr><th>认证方案</th><th>登录测试</th><th>仪表板访问</th><th>总分</th><th>推荐度</th></tr></thead>';
            html += '<tbody>';
            
            const methods = [
                { name: '原始认证', data: testResults.original, class: 'original' },
                { name: '简化认证', data: testResults.simple, class: 'simple' },
                { name: 'Token认证', data: testResults.token, class: 'token' }
            ];
            
            methods.forEach(method => {
                html += '<tr>';
                html += '<td>' + method.name + '</td>';
                html += '<td><span class="badge bg-' + (method.data.login ? 'success' : 'danger') + '">' + (method.data.login ? '成功' : '失败') + '</span></td>';
                html += '<td><span class="badge bg-' + (method.data.dashboard ? 'success' : 'danger') + '">' + (method.data.dashboard ? '成功' : '失败') + '</span></td>';
                html += '<td><span class="badge bg-' + (method.data.score === 100 ? 'success' : method.data.score >= 50 ? 'warning' : 'danger') + '">' + method.data.score + '%</span></td>';
                html += '<td>' + getRecommendation(method.data.score) + '</td>';
                html += '</tr>';
            });
            
            html += '</tbody></table>';
            html += '</div>';
            
            $('#automatedTestResult').html(html);
            updateSummary();
        }

        function getRecommendation(score) {
            if (score === 100) {
                return '<span class="badge bg-success">强烈推荐</span>';
            } else if (score >= 50) {
                return '<span class="badge bg-warning">可以考虑</span>';
            } else {
                return '<span class="badge bg-danger">不推荐</span>';
            }
        }

        function updateSummary() {
            const methods = [
                { name: '原始认证', data: testResults.original },
                { name: '简化认证', data: testResults.simple },
                { name: 'Token认证', data: testResults.token }
            ];
            
            const sortedMethods = methods.sort((a, b) => b.data.score - a.data.score);
            const bestMethod = sortedMethods[0];
            
            let html = '<h6>测试结论：</h6>';
            html += '<div class="alert alert-' + (bestMethod.data.score === 100 ? 'success' : bestMethod.data.score >= 50 ? 'warning' : 'danger') + '">';
            html += '<strong>最佳认证方案：</strong> ' + bestMethod.name + ' (得分: ' + bestMethod.data.score + '%)<br>';
            
            if (bestMethod.data.score === 100) {
                html += '<i class="bi bi-check-circle me-2"></i>该方案完全解决了登录后无法跳转到管理员后台的问题，建议采用此方案。';
            } else if (bestMethod.data.score >= 50) {
                html += '<i class="bi bi-exclamation-triangle me-2"></i>该方案部分解决了问题，但仍有改进空间。';
            } else {
                html += '<i class="bi bi-x-circle me-2"></i>所有方案都有问题，需要进一步调试和优化。';
            }
            
            html += '</div>';
            
            html += '<div class="row mt-3">';
            methods.forEach(method => {
                html += '<div class="col-md-4">';
                html += '<div class="card">';
                html += '<div class="card-body text-center">';
                html += '<h6>' + method.name + '</h6>';
                html += '<div class="mb-2">';
                html += '<span class="badge bg-' + (method.data.login ? 'success' : 'danger') + '">登录: ' + (method.data.login ? '成功' : '失败') + '</span> ';
                html += '<span class="badge bg-' + (method.data.dashboard ? 'success' : 'danger') + '">仪表板: ' + (method.data.dashboard ? '成功' : '失败') + '</span>';
                html += '</div>';
                html += '<h5><span class="badge bg-' + (method.data.score === 100 ? 'success' : method.data.score >= 50 ? 'warning' : 'danger') + '">' + method.data.score + '%</span></h5>';
                html += '</div>';
                html += '</div>';
                html += '</div>';
            });
            html += '</div>';
            
            $('#summaryResult').html(html);
        }

        // 页面加载时初始化
        $(document).ready(function() {
            console.log('综合认证系统测试工具已加载');
        });
    </script>
</body>
</html>