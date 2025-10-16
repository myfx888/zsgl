<?php
declare (strict_types = 1);

namespace app\controller;

use app\model\User;
use think\facade\Session;
use think\facade\View;
use think\facade\Request;

/**
 * 认证控制器
 */
class Auth extends BaseController
{
    /**
     * 登录页面
     */
    public function login()
    {
        // 如果已登录，跳转到首页（使用原生Session）
        if (isset($_SESSION['user'])) {
            return redirect('/');
        }
        
        return View::fetch('auth/login');
    }
    
    /**
     * 执行登录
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
            // 登录成功，保存用户信息到Session（使用原生Session）
            $user = $result['data'];
            $_SESSION['user'] = $user->toArray();
            
            // 记录登录日志
            $this->logOperation('用户登录', 'auth', "用户 {$username} 登录系统");
            
            // 根据用户角色决定跳转路径
            $redirectUrl = '/';
            if ($user->role === 'admin') {
                $redirectUrl = '/admin/dashboard';
            }
            
            return $this->success('登录成功', [
                'debug_info' => [
                    'session_id' => session_id(),
                    'user_data_native' => $_SESSION['user'] ?? null,
                    'user_data_facade' => Session::get('user')
                ],
                'user' => $user->toArray(),
                'redirect' => $redirectUrl
            ]);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 注册页面
     */
    public function register()
    {
        // 如果已登录，跳转到首页（使用原生Session）
        if (isset($_SESSION['user'])) {
            return redirect('/');
        }
        
        return View::fetch('auth/register');
    }
    
    /**
     * 执行注册
     */
    public function doRegister()
    {
        $data = input('post.');
        
        // 验证参数
        $this->validate($data, [
            'username' => 'require|length:3,20',
            'password' => 'require|length:6,20',
            'confirm_password' => 'require|confirm:password',
            'real_name' => 'length:2,20',
            'email' => 'email',
            'phone' => 'mobile',
        ]);
        
        // 注册用户
        $result = User::register($data);
        
        if ($result['code'] === 200) {
            // 记录注册日志
            $this->logOperation('用户注册', 'auth', "用户 {$data['username']} 注册账户");
            
            return $this->success('注册成功，请登录');
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 退出登录
     */
    public function logout()
    {
        $user = $_SESSION['user'] ?? null;
        
        // 记录退出日志
        if ($user) {
            $this->logOperation('用户退出', 'auth', "用户 {$user['username']} 退出系统");
        }
        
        // 清除Session（使用原生Session）
        unset($_SESSION['user']);
        session_destroy();
        
        return redirect('/auth/login')->with('success', '已安全退出');
    }
    
    /**
     * 修改密码页面
     */
    public function changePassword()
    {
        return View::fetch('auth/change_password');
    }
    
    /**
     * 执行修改密码
     */
    public function doChangePassword()
    {
        $oldPassword = input('post.old_password');
        $newPassword = input('post.new_password');
        $confirmPassword = input('post.confirm_password');
        
        // 验证参数
        if (empty($oldPassword) || empty($newPassword) || empty($confirmPassword)) {
            return $this->error('所有密码字段都不能为空');
        }
        
        if ($newPassword !== $confirmPassword) {
            return $this->error('两次输入的新密码不一致');
        }
        
        if (strlen($newPassword) < 6) {
            return $this->error('新密码长度不能少于6位');
        }
        
        // 获取当前用户（使用原生Session）
        $user = $_SESSION['user'] ?? null;
        if (!$user) {
            return $this->error('请先登录');
        }
        
        $userModel = User::find($user['id']);
        if (!$userModel) {
            return $this->error('用户不存在');
        }
        
        // 修改密码
        $result = $userModel->changePassword($oldPassword, $newPassword);
        
        if ($result['code'] === 200) {
            // 记录修改密码日志
            $this->logOperation('修改密码', 'auth', "用户 {$user['username']} 修改密码");
            
            return $this->success('密码修改成功，请重新登录');
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 记录操作日志
     */
    protected function logOperation($action, $module, $description)
    {
        try {
            $user = $_SESSION['user'] ?? [];
            $log = [
                'user_id' => $user['id'] ?? null,
                'username' => $user['username'] ?? null,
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