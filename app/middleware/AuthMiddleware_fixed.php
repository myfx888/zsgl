<?php
declare (strict_types = 1);

namespace app\middleware;

use think\facade\Session;
use think\facade\Request;
use app\model\User;

/**
 * 认证中间件 - 修复版
 */
class AuthMiddlewareFixed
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
            'session_save_path' => session_save_path(),
            'has_user' => Session::has('user'),
            'session_data' => $_SESSION ?? [],
            'cookie_data' => $_COOKIE ?? []
        ];
        
        // 记录调试信息到文件
        file_put_contents(
            __DIR__ . '/../../runtime/auth_middleware_debug.log', 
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
        
        // 检查用户状态
        $user = Session::get('user');
        if ($user['status'] != 1) {
            Session::delete('user');
            
            if ($request->isAjax()) {
                return json([
                    'code' => 403, 
                    'msg' => '账户已被禁用',
                    'debug_info' => $debug_info
                ]);
            } else {
                return redirect((string) url('/auth/login'))->with('error', '账户已被禁用');
            }
        }
        
        return $next($request);
    }
}