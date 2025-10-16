<?php
declare (strict_types = 1);

namespace app\controller;

use app\model\User;
use think\facade\View;
use think\facade\Request;

/**
 * Token-based认证控制器
 * 作为Session认证的备用方案
 */
class TokenAuth extends BaseController
{
    /**
     * 生成安全的Token
     */
    private function generateToken($userId)
    {
        $timestamp = time();
        $random = bin2hex(random_bytes(16));
        $tokenData = $userId . '|' . $timestamp . '|' . $random;
        $token = hash('sha256', $tokenData);
        
        // 保存Token到文件（简单实现）
        $tokenFile = dirname(__DIR__, 2) . '/runtime/tokens/' . $token . '.json';
        if (!is_dir(dirname($tokenFile))) {
            mkdir(dirname($tokenFile), 0755, true);
        }
        
        file_put_contents($tokenFile, json_encode([
            'user_id' => $userId,
            'created_at' => $timestamp,
            'expires_at' => $timestamp + 3600, // 1小时过期
            'random' => $random
        ]));
        
        return $token;
    }
    
    /**
     * 验证Token
     */
    public function validateToken($token)
    {
        if (empty($token)) {
            return null;
        }
        
        $tokenFile = dirname(__DIR__, 2) . '/runtime/tokens/' . $token . '.json';
        if (!file_exists($tokenFile)) {
            return null;
        }
        
        $tokenData = json_decode(file_get_contents($tokenFile), true);
        if (!$tokenData) {
            return null;
        }
        
        // 检查是否过期
        if (time() > $tokenData['expires_at']) {
            unlink($tokenFile);
            return null;
        }
        
        return $tokenData;
    }
    
    /**
     * 清除Token
     */
    private function clearToken($token)
    {
        if (empty($token)) {
            return;
        }
        
        $tokenFile = dirname(__DIR__, 2) . '/runtime/tokens/' . $token . '.json';
        if (file_exists($tokenFile)) {
            unlink($tokenFile);
        }
    }
    
    /**
     * 登录页面
     */
    public function login()
    {
        // 检查是否已有有效Token
        $token = cookie('admin_token');
        if ($token && $this->validateToken($token)) {
            return redirect('/token/dashboard');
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
            $user = $result['data'];
            
            // 生成Token
            $token = $this->generateToken($user->id);
            
            // 设置Cookie
            cookie('admin_token', $token, 3600);
            
            // 根据用户角色决定跳转路径
            $redirectUrl = '/';
            if ($user->role === 'admin') {
                $redirectUrl = '/token/dashboard';
            }
            
            return $this->success('登录成功', [
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'role' => $user->role,
                    'real_name' => $user->real_name
                ],
                'redirect' => $redirectUrl,
                'token' => $token
            ]);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 管理员仪表板
     */
    public function dashboard()
    {
        // 验证Token
        $token = cookie('admin_token');
        $tokenData = $this->validateToken($token);
        
        if (!$tokenData) {
            return redirect('/token/login')->with('error', '请先登录');
        }
        
        // 获取用户信息
        $user = User::find($tokenData['user_id']);
        if (!$user || $user->role !== 'admin') {
            return redirect('/')->with('error', '权限不足');
        }
        
        // 获取统计信息
        $stats = [
            'users_count' => User::count(),
            'certificates_count' => \app\model\Certificate::count(),
            'ships_count' => \app\model\Ship::count(),
            'pending_applications' => 0,
            'expired_certificates' => 0,
            'expiring_certificates' => 0
        ];
        
        return View::fetch('token/dashboard', [
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'role' => $user->role,
                'real_name' => $user->real_name
            ],
            'stats' => $stats,
            'token' => $token,
            'token_info' => $tokenData
        ]);
    }
    
    /**
     * 退出登录
     */
    public function logout()
    {
        $token = cookie('admin_token');
        $this->clearToken($token);
        
        // 清除Cookie
        cookie('admin_token', null);
        
        return redirect('/token/login')->with('success', '已安全退出');
    }
    
    /**
     * 验证Token状态
     */
    public function verifyToken()
    {
        $token = cookie('admin_token');
        $tokenData = $this->validateToken($token);
        
        if ($tokenData) {
            return $this->success('Token有效', [
                'token' => $token,
                'token_data' => $tokenData
            ]);
        } else {
            return $this->error('Token无效或已过期');
        }
    }
}