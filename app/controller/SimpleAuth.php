<?php
declare (strict_types = 1);

namespace app\controller;

use app\model\User;
use think\facade\Session;
use think\facade\View;
use think\facade\Request;

/**
 * 简化的认证控制器
 * 专门用于解决登录后无法跳转到管理员后台的问题
 */
class SimpleAuth extends BaseController
{
    /**
     * 登录页面
     */
    public function login()
    {
        // 如果已登录，直接跳转到对应页面
        if ($this->isLoggedIn()) {
            $user = $this->getCurrentUser();
            if ($user && $user['role'] === 'admin') {
                return redirect('/simple/dashboard');
            }
            return redirect('/');
        }
        
        return View::fetch('auth/login');
    }
    
    /**
     * 执行登录 - 简化版本
     */
    public function doLogin()
    {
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
            
            // 使用最简单的方式保存Session
            Session::clear(); // 清除旧的Session数据
            Session::set('user_id', $user->id);
            Session::set('username', $user->username);
            Session::set('role', $user->role);
            Session::set('real_name', $user->real_name);
            Session::set('is_logged_in', true);
            
            // 立即写入Session
            session_write_close();
            
            // 根据用户角色决定跳转路径
            $redirectUrl = '/';
            if ($user->role === 'admin') {
                $redirectUrl = '/simple/dashboard';
            }
            
            return $this->success('登录成功', [
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'role' => $user->role,
                    'real_name' => $user->real_name
                ],
                'redirect' => $redirectUrl
            ]);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 简化的管理员仪表板
     */
    public function dashboard()
    {
        // 检查是否已登录
        if (!$this->isLoggedIn()) {
            return redirect('/simple/login')->with('error', '请先登录');
        }
        
        // 检查是否为管理员
        $user = $this->getCurrentUser();
        if (!$user || $user['role'] !== 'admin') {
            return redirect('/')->with('error', '权限不足');
        }
        
        // 获取简单的统计信息
        $stats = [
            'users_count' => User::count(),
            'certificates_count' => \app\model\Certificate::count(),
            'ships_count' => \app\model\Ship::count(),
            'pending_applications' => 0,
            'expired_certificates' => 0,
            'expiring_certificates' => 0
        ];
        
        return View::fetch('simple/dashboard', [
            'user' => $user,
            'stats' => $stats
        ]);
    }
    
    /**
     * 退出登录
     */
    public function logout()
    {
        Session::clear();
        return redirect('/simple/login')->with('success', '已安全退出');
    }
    
    /**
     * 测试Session状态
     */
    public function testSession()
    {
        $sessionData = [
            'session_id' => session_id(),
            'session_status' => session_status(),
            'is_logged_in' => Session::get('is_logged_in'),
            'user_id' => Session::get('user_id'),
            'username' => Session::get('username'),
            'role' => Session::get('role'),
            'real_name' => Session::get('real_name'),
            'all_session_data' => $_SESSION
        ];
        
        return json(['code' => 200, 'msg' => 'Session测试成功', 'data' => $sessionData]);
    }
    
    /**
     * 检查是否已登录
     */
    private function isLoggedIn()
    {
        return Session::has('is_logged_in') && Session::get('is_logged_in') === true;
    }
    
    /**
     * 获取当前用户信息
     */
    private function getCurrentUser()
    {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => Session::get('user_id'),
            'username' => Session::get('username'),
            'role' => Session::get('role'),
            'real_name' => Session::get('real_name')
        ];
    }
}