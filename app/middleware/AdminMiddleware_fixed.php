<?php
declare (strict_types = 1);

namespace app\middleware;

use think\facade\Session;
use think\facade\Request;

/**
 * 管理员权限中间件 - 修复版
 */
class AdminMiddlewareFixed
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
        
        // 调试信息
        $debug_info = [
            'session_id' => session_id(),
            'session_status' => session_status(),
            'has_user' => Session::has('user'),
            'user_data' => Session::get('user'),
            'request_url' => $request->url(),
            'request_method' => $request->method(),
            'is_ajax' => $request->isAjax()
        ];
        
        // 记录调试信息到文件
        file_put_contents(
            __DIR__ . '/../../runtime/admin_middleware_debug.log', 
            date('Y-m-d H:i:s') . " - " . json_encode($debug_info) . "\n", 
            FILE_APPEND
        );
        
        // 检查是否已登录
        if (!Session::has('user')) {
            // AJAX请求返回JSON
            if ($request->isAjax()) {
                return json([
                    'code' => 401, 
                    'msg' => '请先登录',
                    'debug_info' => $debug_info
                ]);
            } else {
                // 普通请求跳转到登录页，确保不添加.html扩展名
                return redirect('/auth/login')->with('error', '请先登录');
            }
        }
        
        // 检查是否为管理员
        $user = Session::get('user');
        if ($user['role'] !== 'admin') {
            if ($request->isAjax()) {
                return json([
                    'code' => 403, 
                    'msg' => '权限不足',
                    'debug_info' => $debug_info
                ]);
            } else {
                return redirect('/')->with('error', '权限不足');
            }
        }
        
        return $next($request);
    }
}