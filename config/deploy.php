<?php
// +----------------------------------------------------------------------
// | 部署配置
// +----------------------------------------------------------------------

return [
    // 应用环境
    'app_env' => env('APP_ENV', 'production'),
    
    // 调试模式
    'app_debug' => env('APP_DEBUG', false),
    
    // 是否开启路由缓存
    'route_check_cache' => env('ROUTE_CHECK_CACHE', true),
    
    // 默认时区
    'default_timezone' => 'Asia/Shanghai',
    
    // 文件上传配置
    'upload' => [
        // 上传目录
        'path' => root_path() . 'public/uploads',
        // 允许的文件类型
        'allow_ext' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'],
        // 最大文件大小（单位：字节）
        'max_size' => 10 * 1024 * 1024, // 10MB
    ],
    
    // 缓存配置
    'cache' => [
        // 驱动方式
        'type' => 'File',
        // 缓存保存目录
        'path' => runtime_path() . 'cache',
        // 缓存前缀
        'prefix' => 'ship_',
        // 缓存有效期 0表示永久缓存
        'expire' => 0,
    ],
    
    // 会话配置
    'session' => [
        // session name
        'name' => 'PHPSESSID',
        // SESSION_ID的提交变量,解决flash上传跨域
        'var_session_id' => '',
        // 驱动方式 支持file redis memcache memcached
        'type' => 'file',
        // 存储连接标识 当type使用cache的时候有效
        'store' => null,
        // 过期时间
        'expire' => 1440,
        // 前缀
        'prefix' => 'ship_',
    ],
    
    // 日志配置
    'log' => [
        // 日志记录方式
        'type' => 'File',
        // 日志保存目录
        'path' => runtime_path() . 'log',
        // 日志记录级别
        'level' => ['info', 'warning', 'error'],
        // 是否记录trace信息到日志
        'record_trace' => env('APP_DEBUG', false),
        // 调试模式
        'debug' => env('APP_DEBUG', false),
    ],
    
    // 错误页配置
    'http_exception_template' => [
        404 => app()->getBasePath() . 'view/error/404.html',
        500 => app()->getBasePath() . 'view/error/500.html',
    ],
];