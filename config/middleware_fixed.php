<?php
// +----------------------------------------------------------------------
// | 中间件配置 - 修复版
// +----------------------------------------------------------------------

return [
    // 别名或分组
    'alias'    => [
        'auth' => app\middleware\AuthMiddlewareFixed::class,
        'admin' => app\middleware\AdminMiddlewareFixed::class,
    ],
    // 优先级设置，此数组中的中间件会按照数组中的顺序优先执行
    'priority' => [
        think\middleware\SessionInit::class,
        app\middleware\AuthMiddlewareFixed::class,
        app\middleware\AdminMiddlewareFixed::class,
    ],
];