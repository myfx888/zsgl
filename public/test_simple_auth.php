<?php
/**
 * 简化认证系统测试工具
 * 用于测试登录后能否正常跳转到管理员后台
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
    <title>简化认证系统测试工具</title>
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
        .step {
            padding: 1rem;
            margin: 1rem 0;
            border-left: 4px solid #4e73df;
            background-color: #fff;
        }
        .code-block {
            background-color: #f8f9fc;
            border: 1px solid #e3e6f0;
            border-radius: 0.35rem;
            padding: 1rem;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h1 class="mb-4"><i class="bi bi-bug me-2"></i>简化认证系统测试工具</h1>
                <p class="lead">这个工具用于测试简化版认证系统是否能解决登录后无法跳转到管理员后台的问题。</p>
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
                                <td>Session保存路径:</td>
                                <td><?php echo session_save_path(); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 测试步骤 -->
        <div class="test-card card">
            <div class="card-header">
                <h5><i class="bi bi-list-ol me-2"></i>测试步骤</h5>
            </div>
            <div class="card-body">
                <div class="step">
                    <h6>步骤 1: 测试简化登录页面</h6>
                    <p>访问简化版登录页面，确保页面能正常加载。</p>
                    <a href="/simple/login" target="_blank" class="btn btn-primary">
                        <i class="bi bi-box-arrow-in-right me-1"></i>打开简化登录页面
                    </a>
                </div>

                <div class="step">
                    <h6>步骤 2: 执行登录测试</h6>
                    <p>使用管理员账户登录，检查登录流程是否正常。</p>
                    <div class="code-block">
                        推荐使用管理员账户: admin / admin123
                    </div>
                    <button type="button" class="btn btn-success" onclick="testLogin()">
                        <i class="bi bi-play-circle me-1"></i>测试登录流程
                    </button>
                    <div id="loginResult" class="test-result" style="display: none;"></div>
                </div>

                <div class="step">
                    <h6>步骤 3: 测试管理员仪表板访问</h6>
                    <p>登录后测试是否能正常访问管理员仪表板。</p>
                    <button type="button" class="btn btn-info" onclick="testDashboard()">
                        <i class="bi bi-speedometer2 me-1"></i>测试仪表板访问
                    </button>
                    <div id="dashboardResult" class="test-result" style="display: none;"></div>
                </div>

                <div class="step">
                    <h6>步骤 4: 测试Session状态</h6>
                    <p>检查Session数据是否正确保存和读取。</p>
                    <button type="button" class="btn btn-warning" onclick="testSession()">
                        <i class="bi bi-database me-1"></i>测试Session状态
                    </button>
                    <div id="sessionResult" class="test-result" style="display: none;"></div>
                </div>

                <div class="step">
                    <h6>步骤 5: 对比测试</h6>
                    <p>对比原始管理员页面和简化版页面的访问情况。</p>
                    <button type="button" class="btn btn-secondary" onclick="testComparison()">
                        <i class="bi bi-arrow-left-right me-1"></i>对比测试
                    </button>
                    <div id="comparisonResult" class="test-result" style="display: none;"></div>
                </div>
            </div>
        </div>

        <!-- 测试结果汇总 -->
        <div class="test-card card">
            <div class="card-header">
                <h5><i class="bi bi-clipboard-check me-2"></i>测试结果汇总</h5>
            </div>
            <div class="card-body">
                <div id="summaryResult">
                    <p class="text-muted">请完成上述所有测试步骤后查看汇总结果。</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let testResults = {
            login: false,
            dashboard: false,
            session: false,
            comparison: false
        };

        function testLogin() {
            $('#loginResult').html('<div class="info"><i class="bi bi-hourglass-split me-2"></i>正在测试登录...</div>').show();
            
            // 打开登录页面
            window.open('/simple/login', '_blank');
            
            // 模拟登录测试
            $.ajax({
                url: '/simple/doLogin',
                type: 'POST',
                data: {
                    username: 'admin',
                    password: 'admin123'
                },
                success: function(response) {
                    if (response.code === 200) {
                        $('#loginResult').html('<div class="success"><i class="bi bi-check-circle me-2"></i>登录测试成功！<br>响应: ' + JSON.stringify(response) + '</div>');
                        testResults.login = true;
                        updateSummary();
                    } else {
                        $('#loginResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>登录测试失败：<br>' + response.msg + '</div>');
                    }
                },
                error: function(xhr) {
                    $('#loginResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>登录测试失败：网络错误<br>' + xhr.responseText + '</div>');
                }
            });
        }

        function testDashboard() {
            $('#dashboardResult').html('<div class="info"><i class="bi bi-hourglass-split me-2"></i>正在测试仪表板访问...</div>').show();
            
            $.ajax({
                url: '/simple/dashboard',
                type: 'GET',
                success: function(response) {
                    if (typeof response === 'string' && response.includes('简化版管理员仪表板')) {
                        $('#dashboardResult').html('<div class="success"><i class="bi bi-check-circle me-2"></i>仪表板访问成功！可以正常访问简化版管理员仪表板。</div>');
                        testResults.dashboard = true;
                        updateSummary();
                    } else {
                        $('#dashboardResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>仪表板访问失败：页面内容不正确</div>');
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 302 || xhr.status === 0) {
                        $('#dashboardResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>仪表板访问失败：被重定向到登录页面（这是原始问题）</div>');
                    } else {
                        $('#dashboardResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>仪表板访问失败：HTTP ' + xhr.status + '<br>' + xhr.responseText + '</div>');
                    }
                }
            });
        }

        function testSession() {
            $('#sessionResult').html('<div class="info"><i class="bi bi-hourglass-split me-2"></i>正在测试Session状态...</div>').show();
            
            $.ajax({
                url: '/simple/testSession',
                type: 'GET',
                success: function(response) {
                    if (response.code === 200) {
                        let sessionData = response.data;
                        let html = '<div class="success"><i class="bi bi-check-circle me-2"></i>Session测试成功！<br>';
                        html += '<pre>' + JSON.stringify(sessionData, null, 2) + '</pre></div>';
                        $('#sessionResult').html(html);
                        testResults.session = true;
                        updateSummary();
                    } else {
                        $('#sessionResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>Session测试失败：' + response.msg + '</div>');
                    }
                },
                error: function(xhr) {
                    $('#sessionResult').html('<div class="error"><i class="bi bi-x-circle me-2"></i>Session测试失败：网络错误<br>' + xhr.responseText + '</div>');
                }
            });
        }

        function testComparison() {
            $('#comparisonResult').html('<div class="info"><i class="bi bi-hourglass-split me-2"></i>正在进行对比测试...</div>').show();
            
            let results = '<div class="info"><h6>对比测试结果：</h6>';
            
            // 测试原始管理员页面
            $.ajax({
                url: '/admin/dashboard',
                type: 'GET',
                success: function(response) {
                    results += '<p><strong>原始管理员页面 (/admin/dashboard):</strong> <span class="text-success">可以访问</span></p>';
                },
                error: function(xhr) {
                    results += '<p><strong>原始管理员页面 (/admin/dashboard):</strong> <span class="text-danger">无法访问 (被重定向)</span></p>';
                },
                complete: function() {
                    // 测试简化版管理员页面
                    $.ajax({
                        url: '/simple/dashboard',
                        type: 'GET',
                        success: function(response) {
                            results += '<p><strong>简化版管理员页面 (/simple/dashboard):</strong> <span class="text-success">可以访问</span></p>';
                            results += '<p><strong>结论：</strong> 简化版认证系统成功解决了登录后无法跳转到管理员后台的问题！</p>';
                            $('#comparisonResult').html(results + '</div>');
                            testResults.comparison = true;
                            updateSummary();
                        },
                        error: function(xhr) {
                            results += '<p><strong>简化版管理员页面 (/simple/dashboard):</strong> <span class="text-danger">无法访问</span></p>';
                            results += '<p><strong>结论：</strong> 需要进一步调试简化版认证系统。</p>';
                            $('#comparisonResult').html(results + '</div>');
                        }
                    });
                }
            });
        }

        function updateSummary() {
            let allPassed = Object.values(testResults).every(result => result === true);
            let passedCount = Object.values(testResults).filter(result => result === true).length;
            
            let html = '<h6>测试汇总：</h6>';
            html += '<div class="progress mb-3">';
            html += '<div class="progress-bar bg-success" style="width: ' + (passedCount / 4 * 100) + '%">' + passedCount + '/4 通过</div>';
            html += '</div>';
            
            html += '<ul class="list-group">';
            html += '<li class="list-group-item d-flex justify-content-between align-items-center">';
            html += '登录测试 <span class="badge ' + (testResults.login ? 'bg-success' : 'bg-danger') + '">' + (testResults.login ? '通过' : '失败') + '</span>';
            html += '</li>';
            html += '<li class="list-group-item d-flex justify-content-between align-items-center">';
            html += '仪表板访问测试 <span class="badge ' + (testResults.dashboard ? 'bg-success' : 'bg-danger') + '">' + (testResults.dashboard ? '通过' : '失败') + '</span>';
            html += '</li>';
            html += '<li class="list-group-item d-flex justify-content-between align-items-center">';
            html += 'Session状态测试 <span class="badge ' + (testResults.session ? 'bg-success' : 'bg-danger') + '">' + (testResults.session ? '通过' : '失败') + '</span>';
            html += '</li>';
            html += '<li class="list-group-item d-flex justify-content-between align-items-center">';
            html += '对比测试 <span class="badge ' + (testResults.comparison ? 'bg-success' : 'bg-danger') + '">' + (testResults.comparison ? '通过' : '失败') + '</span>';
            html += '</li>';
            html += '</ul>';
            
            if (allPassed) {
                html += '<div class="alert alert-success"><i class="bi bi-trophy me-2"></i><strong>恭喜！</strong>所有测试都通过了，简化版认证系统成功解决了登录后无法跳转到管理员后台的问题！</div>';
            } else {
                html += '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>还有测试未通过，请继续调试。</div>';
            }
            
            $('#summaryResult').html(html);
        }

        // 页面加载时自动检查Session状态
        $(document).ready(function() {
            console.log('简化认证系统测试工具已加载');
        });
    </script>
</body>
</html>