<?php
// +----------------------------------------------------------------------
// | 文件系统配置
// +----------------------------------------------------------------------

return [
    // 默认磁盘
    'default' => env('filesystem.driver', 'public'),
    
    // 磁盘列表
    'disks'   => [
        // 本地磁盘
        'local'  => [
            'type'       => 'local',
            'root'       => app()->getRuntimePath() . 'storage',
            'url'        => '',
            'visibility' => 'public',
        ],
        
        // 公共磁盘
        'public' => [
            'type'       => 'local',
            'root'       => app()->getRootPath() . 'public/uploads',
            'url'        => '/uploads',
            'visibility' => 'public',
        ],
        
        // 临时磁盘
        'runtime' => [
            'type'       => 'local',
            'root'       => app()->getRuntimePath() . 'uploads',
            'url'        => '',
            'visibility' => 'public',
        ],
    ],
];