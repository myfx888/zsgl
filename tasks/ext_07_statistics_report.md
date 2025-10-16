# EXT-07: 统计报表功能

## 任务概述

实现统计报表功能，包括证书统计、用户统计、申请统计等，提供数据可视化图表和报表导出功能。

## 前置条件

- 已完成所有MVP任务
- 已完成EXT-01到EXT-06扩展任务

## 具体步骤

### 1. 创建统计服务类

创建`app/service/StatisticsService.php`：
```php
<?php
namespace app\service;

use app\model\Certificate;
use app\model\User;
use app\model\CertificateApplication;
use think\facade\Db;

class StatisticsService
{
    /**
     * 获取证书统计数据
     */
    public static function getCertificateStatistics()
    {
        // 总证书数
        $totalCertificates = Certificate::count();
        
        // 有效证书数
        $validCertificates = Certificate::where('status', 1)->count();
        
        // 已过期证书数
        $expiredCertificates = Certificate::where('status', 2)->count();
        
        // 已归档证书数
        $archivedCertificates = Certificate::where('status', 3)->count();
        
        // 本月新增证书数
        $thisMonthCertificates = Certificate::whereTime('create_time', 'month')->count();
        
        // 即将到期证书数（30天内）
        $expiringCertificates = Certificate::where('expire_date', '<=', date('Y-m-d', strtotime('+30 days')))
                                          ->where('expire_date', '>=', date('Y-m-d'))
                                          ->where('status', 1)
                                          ->count();
        
        // 按类型统计
        $typeStatistics = Certificate::field('certificate_type, count(*) as count')
                                   ->group('certificate_type')
                                   ->select()
                                   ->toArray();
        
        return [
            'totalCertificates' => $totalCertificates,
            'validCertificates' => $validCertificates,
            'expiredCertificates' => $expiredCertificates,
            'archivedCertificates' => $archivedCertificates,
            'thisMonthCertificates' => $thisMonthCertificates,
            'expiringCertificates' => $expiringCertificates,
            'typeStatistics' => $typeStatistics
        ];
    }
    
    /**
     * 获取用户统计数据
     */
    public static function getUserStatistics()
    {
        // 总用户数
        $totalUsers = User::count();
        
        // 管理员数
        $adminUsers = User::where('role', 'admin')->count();
        
        // 普通用户数
        $normalUsers = User::where('role', 'user')->count();
        
        // 本月新增用户数
        $thisMonthUsers = User::whereTime('create_time', 'month')->count();
        
        // 今日登录用户数
        $todayLoginUsers = Db::name('operation_logs')
                              ->where('action', 'login')
                              ->whereTime('create_time', 'today')
                              ->group('user_id')
                              ->count();
        
        return [
            'totalUsers' => $totalUsers,
            'adminUsers' => $adminUsers,
            'normalUsers' => $normalUsers,
            'thisMonthUsers' => $thisMonthUsers,
            'todayLoginUsers' => $todayLoginUsers
        ];
    }
    
    /**
     * 获取申请统计数据
     */
    public static function getApplicationStatistics()
    {
        // 总申请数
        $totalApplications = CertificateApplication::count();
        
        // 待审批申请数
        $pendingApplications = CertificateApplication::where('status', 2)->count();
        
        // 已通过申请数
        $approvedApplications = CertificateApplication::where('status', 4)->count();
        
        // 已拒绝申请数
        $rejectedApplications = CertificateApplication::where('status', 5)->count();
        
        // 本月申请数
        $thisMonthApplications = CertificateApplication::whereTime('create_time', 'month')->count();
        
        return [
            'totalApplications' => $totalApplications,
            'pendingApplications' => $pendingApplications,
            'approvedApplications' => $approvedApplications,
            'rejectedApplications' => $rejectedApplications,
            'thisMonthApplications' => $thisMonthApplications
        ];
    }
    
    /**
     * 获取月度统计数据
     */
    public static function getMonthlyStatistics($months = 12)
    {
        $statistics = [];
        
        for ($i = $months - 1; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-{$i} month"));
            
            // 证书统计
            $certificateCount = Certificate::whereTime('create_time', $month)->count();
            
            // 用户统计
            $userCount = User::whereTime('create_time', $month)->count();
            
            // 申请统计
            $applicationCount = CertificateApplication::whereTime('create_time', $month)->count();
            
            $statistics[] = [
                'month' => $month,
                'certificateCount' => $certificateCount,
                'userCount' => $userCount,
                'applicationCount' => $applicationCount
            ];
        }
        
        return $statistics;
    }
}
```

### 2. 创建统计控制器

创建`app/controller/Statistics.php`：
```php
<?php
namespace app\controller;

use app\service\StatisticsService;
use think\facade\View;

class Statistics extends BaseController
{
    /**
     * 统计首页
     */
    public function index()
    {
        // 获取统计数据
        $certificateStats = StatisticsService::getCertificateStatistics();
        $userStats = StatisticsService::getUserStatistics();
        $applicationStats = StatisticsService::getApplicationStatistics();
        
        return View::fetch('statistics/index', [
            'certificateStats' => $certificateStats,
            'userStats' => $userStats,
            'applicationStats' => $applicationStats
        ]);
    }
    
    /**
     * 获取统计数据（API）
     */
    public function getStats()
    {
        $type = input('get.type', 'certificate');
        
        switch ($type) {
            case 'certificate':
                $stats = StatisticsService::getCertificateStatistics();
                break;
            case 'user':
                $stats = StatisticsService::getUserStatistics();
                break;
            case 'application':
                $stats = StatisticsService::getApplicationStatistics();
                break;
            case 'monthly':
                $months = input('get.months', 12);
                $stats = StatisticsService::getMonthlyStatistics($months);
                break;
            default:
                $stats = [];
        }
        
        return $this->success('获取成功', $stats);
    }
    
    /**
     * 导出报表
     */
    public function export()
    {
        $type = input('get.type', 'certificate');
        $format = input('get.format', 'excel');
        
        switch ($type) {
            case 'certificate':
                $data = $this->getCertificateExportData();
                $filename = '证书统计报表';
                break;
            case 'user':
                $data = $this->getUserExportData();
                $filename = '用户统计报表';
                break;
            case 'application':
                $data = $this->getApplicationExportData();
                $filename = '申请统计报表';
                break;
            default:
                return $this->error('不支持的报表类型');
        }
        
        if ($format == 'excel') {
            return $this->exportExcel($data, $filename);
        } else {
            return $this->exportCsv($data, $filename);
        }
    }
    
    /**
     * 获取证书导出数据
     */
    private function getCertificateExportData()
    {
        $certificates = Certificate::with(['user'])->select();
        
        $data = [];
        $data[] = ['证书名称', '证书编号', '证书类型', '发证日期', '到期日期', '状态', '所属用户'];
        
        foreach ($certificates as $certificate) {
            $statusText = $certificate->status == 1 ? '有效' : ($certificate->status == 2 ? '已过期' : '已归档');
            $data[] = [
                $certificate->certificate_name,
                $certificate->certificate_no,
                $certificate->certificate_type,
                $certificate->issue_date,
                $certificate->expire_date,
                $statusText,
                $certificate->user->real_name
            ];
        }
        
        return $data;
    }
    
    /**
     * 导出Excel
     */
    private function exportExcel($data, $filename)
    {
        // 这里可以使用PHPExcel或其他Excel库来导出Excel文件
        // 简化示例，直接返回CSV格式
        return $this->exportCsv($data, $filename);
    }
    
    /**
     * 导出CSV
     */
    private function exportCsv($data, $filename)
    {
        $csv = '';
        foreach ($data as $row) {
            $csv .= implode(',', $row) . "\n";
        }
        
        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', "attachment; filename={$filename}.csv");
    }
}
```

### 3. 创建统计视图

创建`app/view/statistics/index.html`：
```html
{extend name="layout"}

{block name="content"}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>统计报表</h4>
    <div>
        <button type="button" class="btn btn-outline-primary" onclick="refreshStats()">刷新</button>
        <div class="btn-group">
            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                导出报表
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="/statistics/export?type=certificate">证书统计</a></li>
                <li><a class="dropdown-item" href="/statistics/export?type=user">用户统计</a></li>
                <li><a class="dropdown-item" href="/statistics/export?type=application">申请统计</a></li>
            </ul>
        </div>
    </div>
</div>

<!-- 统计卡片 -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5 class="card-title">总证书数</h5>
                <h2 id="totalCertificates">-</h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h5 class="card-title">有效证书</h5>
                <h2 id="validCertificates">-</h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h5 class="card-title">即将到期</h5>
                <h2 id="expiringCertificates">-</h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title">本月新增</h5>
                <h2 id="thisMonthCertificates">-</h2>
            </div>
        </div>
    </div>
</div>

<!-- 图表区域 -->
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5>证书类型分布</h5>
            </div>
            <div class="card-body">
                <canvas id="typeChart" width="400" height="300"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5>月度趋势</h5>
            </div>
            <div class="card-body">
                <canvas id="trendChart" width="400" height="300"></canvas>
            </div>
        </div>
    </div>
</div>
{/block}

{block name="script"}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let typeChart, trendChart;

function refreshStats() {
    // 获取证书统计
    fetch('/statistics/getStats?type=certificate')
    .then(response => response.json())
    .then(data => {
        if (data.code === 200) {
            updateCertificateStats(data.data);
            updateTypeChart(data.data.typeStatistics);
        }
    });
    
    // 获取月度统计
    fetch('/statistics/getStats?type=monthly')
    .then(response => response.json())
    .then(data => {
        if (data.code === 200) {
            updateTrendChart(data.data);
        }
    });
}

function updateCertificateStats(stats) {
    document.getElementById('totalCertificates').textContent = stats.totalCertificates;
    document.getElementById('validCertificates').textContent = stats.validCertificates;
    document.getElementById('expiringCertificates').textContent = stats.expiringCertificates;
    document.getElementById('thisMonthCertificates').textContent = stats.thisMonthCertificates;
}

function updateTypeChart(data) {
    const ctx = document.getElementById('typeChart').getContext('2d');
    
    if (typeChart) {
        typeChart.destroy();
    }
    
    typeChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: data.map(item => item.certificate_type),
            datasets: [{
                data: data.map(item => item.count),
                backgroundColor: [
                    '#FF6384',
                    '#36A2EB',
                    '#FFCE56',
                    '#4BC0C0',
                    '#9966FF'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

function updateTrendChart(data) {
    const ctx = document.getElementById('trendChart').getContext('2d');
    
    if (trendChart) {
        trendChart.destroy();
    }
    
    trendChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.map(item => item.month),
            datasets: [{
                label: '证书',
                data: data.map(item => item.certificateCount),
                borderColor: '#36A2EB',
                fill: false
            }, {
                label: '用户',
                data: data.map(item => item.userCount),
                borderColor: '#FF6384',
                fill: false
            }, {
                label: '申请',
                data: data.map(item => item.applicationCount),
                borderColor: '#FFCE56',
                fill: false
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

// 页面加载时获取数据
document.addEventListener('DOMContentLoaded', function() {
    refreshStats();
});
</script>
{/block}
```

### 4. 配置路由

在`route/app.php`中添加统计路由：
```php
Route::group('statistics', function () {
    Route::get('index', 'Statistics/index');
    Route::get('getStats', 'Statistics/getStats');
    Route::get('export', 'Statistics/export');
})->middleware('auth');
```

## 交付物

1. 统计服务类
2. 统计控制器
3. 统计视图页面
4. 统计路由配置

## 验收标准

1. ✅ 证书统计功能正常
2. ✅ 用户统计功能正常
3. ✅ 申请统计功能正常
4. ✅ 图表展示功能正常
5. ✅ 报表导出功能正常
6. ✅ 权限控制正常

---

完成此任务后，统计报表功能将完整实现，为系统提供数据分析和报表功能。