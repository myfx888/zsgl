<?php
// +----------------------------------------------------------------------
// | Session设置
// +----------------------------------------------------------------------

return [
    // session name
    'name'           => 'PHPSESSID',
    // SESSION_ID的提交变量,解决flash上传跨域
    'var_session_id' => '',
    // 驱动方式 支持file redis memcache memcached
    'type'           => 'file',
    // 存储连接标识 当type使用redis/memcache/memcached驱动时有效
    'store'          => null,
    // 过期时间
    'expire'         => 1440,
    // 前缀
    'prefix'         => '',
    // 是否自动开启 SESSION
    'auto_start'     => true,
    // Session保存路径
    'path'           => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'runtime' . DIRECTORY_SEPARATOR . 'session',
    // 是否使用COOKIE
    'use_cookies'    => true,
    // COOKIE 前缀
    'cookie_prefix'  => '',
    // COOKIE 保存时间
    'cookie_expire'  => 1440,
    // COOKIE 保存路径
    'cookie_path'    => '/',
    // COOKIE 有效域名
    'cookie_domain'  => '',
    // 是否使用 HTTPS
    'cookie_secure'  => false,
    // 是否仅限HTTP访问
    'cookie_httponly' => true,
    // SESSION 数据序列化方式
    'serialize'      => ['php_serialize'],
];