<?php
declare (strict_types = 1);

namespace app\middleware;

use think\facade\Request;
use app\controller\TokenAuth;

/**
 * Token认证中间件
 * 用于Token-based认证的权限验证
 */
class TokenAuthMiddleware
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
        // 获取Token
        $token = cookie('admin_token');
        
        // 验证Token
        $tokenAuth = new TokenAuth(app());
        $tokenData = $tokenAuth->validateToken($token);
        
        if (!$tokenData) {
            // AJAX请求返回JSON
            if ($request->isAjax()) {
                return json(['code' => 401, 'msg' => '请先登录']);
            } else {
                // 普通请求跳转到登录页
                return redirect('/token/login')->with('error', '请先登录');
            }
        }
        
        // 获取用户信息
        $user = \app\model\User::find($tokenData['user_id']);
        if (!$user || $user->role !== 'admin') {
            if ($request->isAjax()) {
                return json(['code' => 403, 'msg' => '权限不足']);
            } else {
                return redirect('/')->with('error', '权限不足');
            }
        }
        
        // 将用户信息添加到请求中
        $request->user = $user;
        $request->tokenData = $tokenData;
        
        return $next($request);
    }
}