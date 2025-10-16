<?php
// +----------------------------------------------------------------------
// | 日志设置
// +----------------------------------------------------------------------

return [
    // 默认日志记录通道
    'default'      => env('log.channel', 'file'),
    // 日志记录级别
    'level'        => ['info', 'warning', 'error'],
    // 是否记录trace信息到日志
    'record_trace' => env('APP_DEBUG', false),
    // 调试模式
    'debug'        => env('APP_DEBUG', false),
    // 日志通道列表
    'channels'     => [
        'file' => [
            // 日志记录方式
            'type'           => 'File',
            // 日志保存目录
            'path'           => runtime_path() . 'log',
            // 单文件日志写入
            'single'         => false,
            // 独立日志级别
            'apart_level'    => [],
            // 每个文件大小限制 - 10M
            'file_size'      => 10485760,
            // 日志格式化
            'format'         => '[%s] [%s] %s',
            // 是否JSON格式化
            'json'           => false,
        ],
        // 其它日志通道配置
    ],
];