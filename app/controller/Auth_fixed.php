<?php
declare (strict_types = 1);

namespace app\controller;

use app\model\User;
use think\facade\Session;
use think\facade\View;
use think\facade\Request;

/**
 * 认证控制器 - 修复版
 */
class AuthFixed extends BaseController
{
    /**
     * 登录页面
     */
    public function login()
    {
        // 确保Session启动
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        // 如果已登录，跳转到首页
        if (Session::has('user')) {
            return redirect('/');
        }
        
        return View::fetch('auth/login');
    }
    
    /**
     * 执行登录
     */
    public function doLogin()
    {
        // 确保Session启动
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        $username = input('post.username');
        $password = input('post.password');
        
        // 验证参数
        if (empty($username) || empty($password)) {
            return $this->error('用户名和密码不能为空');
        }
        
        // 验证用户名和密码
        $result = User::login($username, $password);
        
        if ($result['code'] === 200) {
            // 登录成功，保存用户信息到Session
            $user = $result['data'];
            $userData = $user->toArray();
            
            // 确保Session数据正确设置
            Session::set('user', $userData);
            
            // 强制保存Session
            session_write_close();
            
            // 记录登录日志
            $this->logOperation('用户登录', 'auth', "用户 {$username} 登录系统");
            
            // 根据用户角色决定跳转路径
            $redirectUrl = '/';
            if ($user->role === 'admin') {
                $redirectUrl = '/admin/dashboard';
            }
            
            // 返回成功响应，包含Session ID用于调试
            $response = [
                'user' => $userData,
                'redirect' => $redirectUrl,
                'session_id' => session_id(),
                'debug_info' => [
                    'session_status' => session_status(),
                    'session_save_path' => session_save_path(),
                    'cookie_params' => session_get_cookie_params()
                ]
            ];
            
            return $this->success('登录成功', $response);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 退出登录
     */
    public function logout()
    {
        // 确保Session启动
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        $user = Session::get('user');
        
        // 记录退出日志
        if ($user) {
            $this->logOperation('用户退出', 'auth', "用户 {$user['username']} 退出系统");
        }
        
        // 清除Session
        Session::delete('user');
        
        // 销毁整个Session
        session_destroy();
        
        return redirect('/auth/login')->with('success', '已安全退出');
    }
    
    /**
     * 记录操作日志
     */
    protected function logOperation($action, $module, $description)
    {
        try {
            $log = [
                'user_id' => Session::get('user.id'),
                'username' => Session::get('user.username'),
                'action' => $action,
                'module' => $module,
                'description' => $description,
                'ip_address' => Request::ip(),
                'user_agent' => Request::header('User-Agent'),
                'request_data' => json_encode(Request::param()),
                'create_time' => date('Y-m-d H:i:s')
            ];
            
            \think\facade\Db::name('operation_logs')->insert($log);
        } catch (\Exception $e) {
            // 日志记录失败不影响主流程
        }
    }
}