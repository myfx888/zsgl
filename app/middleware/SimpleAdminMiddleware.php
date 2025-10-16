<?php
declare (strict_types = 1);

namespace app\middleware;

use think\facade\Session;
use think\facade\Request;

/**
 * 简化的管理员权限中间件
 * 专门用于解决登录后无法跳转到管理员后台的问题
 */
class SimpleAdminMiddleware
{
    /**
     * 处理请求
     *
     * @param \think\Request $request
     * @param \Closure       $next
     * @return Response
     */
    public function handle($request, \Closure $next)
    {
        // 确保Session启动
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        // 检查是否已登录 - 使用最简单的方式
        $isLoggedIn = Session::has('is_logged_in') && Session::get('is_logged_in') === true;
        
        if (!$isLoggedIn) {
            // AJAX请求返回JSON
            if ($request->isAjax()) {
                return json(['code' => 401, 'msg' => '请先登录']);
            } else {
                // 普通请求跳转到简化登录页
                return redirect('/simple/login')->with('error', '请先登录');
            }
        }
        
        // 检查是否为管理员
        $role = Session::get('role');
        if ($role !== 'admin') {
            if ($request->isAjax()) {
                return json(['code' => 403, 'msg' => '权限不足']);
            } else {
                return redirect('/')->with('error', '权限不足');
            }
        }
        
        return $next($request);
    }
}