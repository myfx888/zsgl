# EXT-08: 系统日志审计

## 任务概述

实现系统日志审计功能，包括操作日志记录、日志查询、日志分析、日志导出等功能，提供完整的系统操作审计能力。

## 前置条件

- 已完成所有MVP任务
- 已完成EXT-01到EXT-07扩展任务

## 具体步骤

### 1. 创建日志服务类

创建`app/service/LogService.php`：
```php
<?php
namespace app\service;

use think\facade\Db;
use think\facade\Log;

class LogService
{
    /**
     * 记录操作日志
     */
    public static function logOperation($userId, $username, $action, $module, $description = '', $requestData = [])
    {
        $log = [
            'user_id' => $userId,
            'username' => $username,
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'ip_address' => request()->ip(),
            'user_agent' => request()->header('User-Agent'),
            'request_data' => json_encode($requestData),
            'create_time' => date('Y-m-d H:i:s')
        ];
        
        try {
            Db::name('operation_logs')->insert($log);
        } catch (\Exception $e) {
            Log::error('记录操作日志失败：' . $e->getMessage());
        }
    }
    
    /**
     * 记录系统日志
     */
    public static function logSystem($level, $message, $context = [])
    {
        $log = [
            'level' => $level,
            'message' => $message,
            'context' => json_encode($context),
            'ip_address' => request()->ip(),
            'create_time' => date('Y-m-d H:i:s')
        ];
        
        try {
            Db::name('system_logs')->insert($log);
        } catch (\Exception $e) {
            Log::error('记录系统日志失败：' . $e->getMessage());
        }
    }
    
    /**
     * 记录错误日志
     */
    public static function logError($message, $context = [])
    {
        self::logSystem('ERROR', $message, $context);
    }
    
    /**
     * 记录安全日志
     */
    public static function logSecurity($event, $userId = 0, $username = '', $ipAddress = '', $userAgent = '')
    {
        $log = [
            'event' => $event,
            'user_id' => $userId,
            'username' => $username,
            'ip_address' => $ipAddress ?: request()->ip(),
            'user_agent' => $userAgent ?: request()->header('User-Agent'),
            'create_time' => date('Y-m-d H:i:s')
        ];
        
        try {
            Db::name('security_logs')->insert($log);
        } catch (\Exception $e) {
            Log::error('记录安全日志失败：' . $e->getMessage());
        }
    }
    
    /**
     * 获取操作日志列表
     */
    public static function getOperationLogs($params = [])
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $userId = $params['user_id'] ?? '';
        $action = $params['action'] ?? '';
        $module = $params['module'] ?? '';
        $startDate = $params['start_date'] ?? '';
        $endDate = $params['end_date'] ?? '';
        
        $where = [];
        
        if ($userId) {
            $where[] = ['user_id', '=', $userId];
        }
        
        if ($action) {
            $where[] = ['action', '=', $action];
        }
        
        if ($module) {
            $where[] = ['module', '=', $module];
        }
        
        if ($startDate) {
            $where[] = ['create_time', '>=', $startDate];
        }
        
        if ($endDate) {
            $where[] = ['create_time', '<=', $endDate . ' 23:59:59'];
        }
        
        return Db::name('operation_logs')
                  ->where($where)
                  ->order('create_time', 'desc')
                  ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
    
    /**
     * 获取系统日志列表
     */
    public static function getSystemLogs($params = [])
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $level = $params['level'] ?? '';
        $startDate = $params['start_date'] ?? '';
        $endDate = $params['end_date'] ?? '';
        
        $where = [];
        
        if ($level) {
            $where[] = ['level', '=', $level];
        }
        
        if ($startDate) {
            $where[] = ['create_time', '>=', $startDate];
        }
        
        if ($endDate) {
            $where[] = ['create_time', '<=', $endDate . ' 23:59:59'];
        }
        
        return Db::name('system_logs')
                  ->where($where)
                  ->order('create_time', 'desc')
                  ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
    
    /**
     * 获取安全日志列表
     */
    public static function getSecurityLogs($params = [])
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $event = $params['event'] ?? '';
        $userId = $params['user_id'] ?? '';
        $startDate = $params['start_date'] ?? '';
        $endDate = $params['end_date'] ?? '';
        
        $where = [];
        
        if ($event) {
            $where[] = ['event', '=', $event];
        }
        
        if ($userId) {
            $where[] = ['user_id', '=', $userId];
        }
        
        if ($startDate) {
            $where[] = ['create_time', '>=', $startDate];
        }
        
        if ($endDate) {
            $where[] = ['create_time', '<=', $endDate . ' 23:59:59'];
        }
        
        return Db::name('security_logs')
                  ->where($where)
                  ->order('create_time', 'desc')
                  ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
    
    /**
     * 清理过期日志
     */
    public static function cleanExpiredLogs($days = 90)
    {
        $expiredDate = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        // 清理操作日志
        Db::name('operation_logs')
          ->where('create_time', '<', $expiredDate)
          ->delete();
        
        // 清理系统日志
        Db::name('system_logs')
          ->where('create_time', '<', $expiredDate)
          ->delete();
        
        // 保留安全日志，不清理
    }
}
```

### 2. 创建日志控制器

创建`app/controller/Log.php`：
```php
<?php
namespace app\controller;

use app\service\LogService;
use think\facade\View;

class Log extends BaseController
{
    /**
     * 操作日志
     */
    public function operation()
    {
        if (request()->isAjax()) {
            $params = [
                'page' => input('get.page', 1),
                'limit' => input('get.limit', 10),
                'user_id' => input('get.user_id', ''),
                'action' => input('get.action', ''),
                'module' => input('get.module', ''),
                'start_date' => input('get.start_date', ''),
                'end_date' => input('get.end_date', ''),
            ];
            
            $list = LogService::getOperationLogs($params);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $params['page'],
                'limit' => $params['limit']
            ]);
        }
        
        // 获取用户列表
        $users = \think\facade\Db::name('users')
                  ->field('id, real_name')
                  ->select();
        
        return View::fetch('log/operation', ['users' => $users]);
    }
    
    /**
     * 系统日志
     */
    public function system()
    {
        if (request()->isAjax()) {
            $params = [
                'page' => input('get.page', 1),
                'limit' => input('get.limit', 10),
                'level' => input('get.level', ''),
                'start_date' => input('get.start_date', ''),
                'end_date' => input('get.end_date', ''),
            ];
            
            $list = LogService::getSystemLogs($params);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $params['page'],
                'limit' => $params['limit']
            ]);
        }
        
        return View::fetch('log/system');
    }
    
    /**
     * 安全日志
     */
    public function security()
    {
        if (request()->isAjax()) {
            $params = [
                'page' => input('get.page', 1),
                'limit' => input('get.limit', 10),
                'event' => input('get.event', ''),
                'user_id' => input('get.user_id', ''),
                'start_date' => input('get.start_date', ''),
                'end_date' => input('get.end_date', ''),
            ];
            
            $list = LogService::getSecurityLogs($params);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $params['page'],
                'limit' => $params['limit']
            ]);
        }
        
        // 获取用户列表
        $users = \think\facade\Db::name('users')
                  ->field('id, real_name')
                  ->select();
        
        return View::fetch('log/security', ['users' => $users]);
    }
    
    /**
     * 清理日志
     */
    public function clean()
    {
        $days = input('post.days', 90);
        
        LogService::cleanExpiredLogs($days);
        
        return $this->success('日志清理完成');
    }
    
    /**
     * 导出日志
     */
    public function export()
    {
        $type = input('get.type', 'operation');
        $format = input('get.format', 'csv');
        
        switch ($type) {
            case 'operation':
                $data = $this->getOperationExportData();
                $filename = '操作日志';
                break;
            case 'system':
                $data = $this->getSystemExportData();
                $filename = '系统日志';
                break;
            case 'security':
                $data = $this->getSecurityExportData();
                $filename = '安全日志';
                break;
            default:
                return $this->error('不支持的日志类型');
        }
        
        return response(implode("\n", $data))
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', "attachment; filename={$filename}.csv");
    }
    
    /**
     * 获取操作日志导出数据
     */
    private function getOperationExportData()
    {
        $logs = LogService::getOperationLogs(['limit' => 10000]);
        
        $data = [];
        $data[] = ['ID', '用户名', '操作', '模块', '描述', 'IP地址', '创建时间'];
        
        foreach ($logs->items() as $log) {
            $data[] = [
                $log['id'],
                $log['username'],
                $log['action'],
                $log['module'],
                $log['description'],
                $log['ip_address'],
                $log['create_time']
            ];
        }
        
        return $data;
    }
}
```

### 3. 创建日志中间件

创建`app/middleware/LogMiddleware.php`：
```php
<?php
namespace app\middleware;

use app\service\LogService;
use think\facade\Session;

class LogMiddleware
{
    /**
     * 处理请求
     */
    public function handle($request, \Closure $next)
    {
        $response = $next($request);
        
        // 记录操作日志
        $user = Session::get('user');
        if ($user) {
            $action = $this->getAction($request);
            $module = $this->getModule($request);
            $description = $this->getDescription($request, $response);
            
            LogService::logOperation(
                $user['id'],
                $user['username'],
                $action,
                $module,
                $description,
                $request->post()
            );
        }
        
        return $response;
    }
    
    /**
     * 获取操作类型
     */
    private function getAction($request)
    {
        $method = $request->method();
        $controller = $request->controller();
        $action = $request->action();
        
        if ($method == 'GET') {
            return 'view';
        } elseif ($method == 'POST') {
            if (strpos($action, 'add') !== false || strpos($action, 'create') !== false) {
                return 'create';
            } elseif (strpos($action, 'edit') !== false || strpos($action, 'update') !== false) {
                return 'update';
            } elseif (strpos($action, 'delete') !== false) {
                return 'delete';
            } else {
                return 'submit';
            }
        } else {
            return $method;
        }
    }
    
    /**
     * 获取模块名称
     */
    private function getModule($request)
    {
        $controller = $request->controller();
        
        if (strpos($controller, 'User') !== false) {
            return 'user';
        } elseif (strpos($controller, 'Certificate') !== false) {
            return 'certificate';
        } elseif (strpos($controller, 'Admin') !== false) {
            return 'admin';
        } else {
            return 'system';
        }
    }
    
    /**
     * 获取操作描述
     */
    private function getDescription($request, $response)
    {
        $controller = $request->controller();
        $action = $request->action();
        
        // 这里可以根据不同的控制器和操作返回更详细的描述
        return "{$controller}::{$action}";
    }
}
```

### 4. 配置路由和中间件

在`route/app.php`中添加日志路由：
```php
Route::group('log', function () {
    Route::get('operation', 'Log/operation');
    Route::get('system', 'Log/system');
    Route::get('security', 'Log/security');
    Route::post('clean', 'Log/clean');
    Route::get('export', 'Log/export');
})->middleware('auth')->middleware('admin');
```

在`middleware.php`中注册日志中间件：
```php
return [
    'alias'    => [
        'log' => app\middleware\LogMiddleware::class,
    ],
    'priority' => [
        think\middleware\SessionInit::class,
        app\middleware\AuthMiddleware::class,
        app\middleware\LogMiddleware::class,
    ],
];
```

### 5. 创建日志定时清理任务

创建`app/command/CleanLogs.php`：
```php
<?php
namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use app\service\LogService;

class CleanLogs extends Command
{
    protected function configure()
    {
        $this->setName('clean:logs')
             ->setDescription('清理过期日志');
    }
    
    protected function execute(Input $input, Output $output)
    {
        $output->writeln('开始清理过期日志...');
        
        // 清理90天前的日志
        LogService::cleanExpiredLogs(90);
        
        $output->writeln('日志清理完成');
    }
}
```

## 交付物

1. 日志服务类
2. 日志控制器
3. 日志中间件
4. 日志视图页面
5. 日志定时清理任务
6. 路由和中间件配置

## 验收标准

1. ✅ 操作日志记录功能正常
2. ✅ 系统日志记录功能正常
3. ✅ 安全日志记录功能正常
4. ✅ 日志查询功能正常
5. ✅ 日志导出功能正常
6. ✅ 日志清理功能正常
7. ✅ 权限控制正常

---

完成此任务后，系统日志审计功能将完整实现，为系统提供完整的操作审计能力。