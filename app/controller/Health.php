<?php
declare (strict_types = 1);

namespace app\controller;

use think\facade\Db;
use think\facade\Cache;

/**
 * 系统健康检查控制器
 */
class Health
{
    /**
     * 系统健康检查
     */
    public function index()
    {
        $health = [
            'status' => 'ok',
            'timestamp' => date('Y-m-d H:i:s'),
            'version' => '1.0.0',
            'services' => []
        ];
        
        // 检查数据库连接
        try {
            Db::query("SELECT 1");
            $health['services']['database'] = [
                'status' => 'ok',
                'message' => '数据库连接正常'
            ];
        } catch (\Exception $e) {
            $health['status'] = 'error';
            $health['services']['database'] = [
                'status' => 'error',
                'message' => '数据库连接失败: ' . $e->getMessage()
            ];
        }
        
        // 检查缓存服务
        try {
            Cache::set('health_check', 'ok', 60);
            $cacheResult = Cache::get('health_check');
            
            if ($cacheResult === 'ok') {
                $health['services']['cache'] = [
                    'status' => 'ok',
                    'message' => '缓存服务正常'
                ];
            } else {
                $health['status'] = 'error';
                $health['services']['cache'] = [
                    'status' => 'error',
                    'message' => '缓存读写失败'
                ];
            }
        } catch (\Exception $e) {
            $health['status'] = 'error';
            $health['services']['cache'] = [
                'status' => 'error',
                'message' => '缓存服务异常: ' . $e->getMessage()
            ];
        }
        
        // 检查文件上传目录
        $uploadDir = root_path() . 'public/uploads';
        if (is_dir($uploadDir) && is_writable($uploadDir)) {
            $health['services']['upload_dir'] = [
                'status' => 'ok',
                'message' => '文件上传目录可写'
            ];
        } else {
            $health['status'] = 'error';
            $health['services']['upload_dir'] = [
                'status' => 'error',
                'message' => '文件上传目录不可写'
            ];
        }
        
        // 检查临时目录
        $tempDir = root_path() . 'public/temp';
        if (!is_dir($tempDir)) {
            if (@mkdir($tempDir, 0755, true)) {
                $health['services']['temp_dir'] = [
                    'status' => 'ok',
                    'message' => '临时目录创建成功'
                ];
            } else {
                $health['status'] = 'error';
                $health['services']['temp_dir'] = [
                    'status' => 'error',
                    'message' => '临时目录创建失败'
                ];
            }
        } elseif (is_writable($tempDir)) {
            $health['services']['temp_dir'] = [
                'status' => 'ok',
                'message' => '临时目录可写'
            ];
        } else {
            $health['status'] = 'error';
            $health['services']['temp_dir'] = [
                'status' => 'error',
                'message' => '临时目录不可写'
            ];
        }
        
        // 设置HTTP状态码
        $httpCode = $health['status'] === 'ok' ? 200 : 503;
        
        return json($health, $httpCode);
    }
    
    /**
     * 系统信息
     */
    public function info()
    {
        $info = [
            'system' => [
                'os' => PHP_OS,
                'php_version' => PHP_VERSION,
                'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
                'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? '',
                'server_time' => date('Y-m-d H:i:s'),
                'timezone' => date_default_timezone_get(),
                'max_execution_time' => ini_get('max_execution_time') . 's',
                'memory_limit' => ini_get('memory_limit'),
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size')
            ],
            'application' => [
                'name' => '船舶证书管理系统',
                'version' => '1.0.0',
                'environment' => config('app.app_env'),
                'debug_mode' => config('app.app_debug') ? 'On' : 'Off',
                'thinkphp_version' => \think\App::VERSION,
                'database_driver' => config('database.default'),
                'cache_driver' => config('cache.default')
            ],
            'database' => [
                'type' => config('database.connections.mysql.type'),
                'host' => config('database.connections.mysql.hostname'),
                'port' => config('database.connections.mysql.hostport'),
                'database' => config('database.connections.mysql.database'),
                'charset' => config('database.connections.mysql.charset'),
                'collation' => config('database.connections.mysql.collation')
            ]
        ];
        
        return json($info);
    }
}