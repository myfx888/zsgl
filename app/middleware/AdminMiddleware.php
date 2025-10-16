<?php
declare (strict_types = 1);

namespace app\middleware;

use think\facade\Session;
use think\facade\Request;

/**
 * 管理员权限中间件
 */
class AdminMiddleware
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
        // 确保Session已启动
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        // 调试信息（仅在需要时记录）
        $debug = [
            'session_id' => session_id(),
            'session_status' => session_status(),
            'session_path' => session_save_path(),
            'has_user_native' => isset($_SESSION['user']),
            'user_data_native' => $_SESSION['user'] ?? null,
            'has_user_facade' => Session::has('user'),
            'user_data_facade' => Session::get('user'),
            'request_url' => $request->url(),
            'cookies' => $_COOKIE ?? []
        ];
        
        // 记录调试信息
        file_put_contents(dirname(__DIR__, 2) . '/runtime/admin_debug.log', date('Y-m-d H:i:s') . ' - ' . json_encode($debug) . "\n", FILE_APPEND);
        
        // 检查是否已登录（使用原生Session）
        if (!isset($_SESSION['user'])) {
            // AJAX请求返回JSON
            if ($request->isAjax()) {
                return json(['code' => 401, 'msg' => '请先登录']);
            } else {
                // 普通请求跳转到登录页，确保不添加.html扩展名
                return redirect('/auth/login')->with('error', '请先登录');
            }
        }
        
        // 检查是否为管理员（使用原生Session）
        $user = $_SESSION['user'];
        if (!$user || $user['role'] !== 'admin') {
            // AJAX请求返回JSON
            if ($request->isAjax()) {
                return json(['code' => 403, 'msg' => '权限不足']);
            } else {
                return redirect('/')->with('error', '权限不足');
            }
        }
        
        return $next($request);
    }
}