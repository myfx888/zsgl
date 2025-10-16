<?php
declare (strict_types = 1);

namespace app\service;

use app\model\User;
use think\facade\Session;
use think\facade\Request;

/**
 * 管理员服务类
 */
class AdminService
{
    /**
     * 检查当前用户是否为管理员
     */
    public static function isAdmin()
    {
        $user = Session::get('user');
        return $user && $user['role'] === 'admin';
    }
    
    /**
     * 检查当前用户是否有权限执行操作
     */
    public static function can($action, $module = null)
    {
        // 管理员拥有所有权限
        if (self::isAdmin()) {
            return true;
        }
        
        // 普通用户权限检查
        $user = Session::get('user');
        if (!$user) {
            return false;
        }
        
        // 用户只能操作自己的资源
        switch ($action) {
            case 'view':
            case 'edit':
            case 'delete':
                if ($module === 'user') {
                    // 用户只能查看和编辑自己的信息
                    $id = Request::param('id');
                    return $id && $id == $user['id'];
                }
                break;
                
            case 'create':
                // 用户可以创建证书
                if ($module === 'certificate') {
                    return true;
                }
                break;
        }
        
        return false;
    }
    
    /**
     * 获取管理员列表
     */
    public static function getAdminList($params = [])
    {
        return User::where('role', 'admin')
                   ->where('status', '<>', -1)
                   ->order('create_time', 'desc')
                   ->select();
    }
    
    /**
     * 创建管理员账户
     */
    public static function createAdmin($data)
    {
        // 检查当前用户是否为管理员
        if (!self::isAdmin()) {
            return ['code' => 403, 'msg' => '权限不足'];
        }
        
        // 检查用户名是否已存在
        if (User::getByUsername($data['username'])) {
            return ['code' => 400, 'msg' => '用户名已存在'];
        }
        
        // 创建管理员
        $admin = new User;
        $admin->username = $data['username'];
        $admin->password = $data['password'];
        $admin->real_name = $data['real_name'] ?? '';
        $admin->email = $data['email'] ?? '';
        $admin->phone = $data['phone'] ?? '';
        $admin->role = 'admin';
        $admin->status = 1;
        
        if ($admin->save()) {
            return ['code' => 200, 'msg' => '管理员创建成功', 'data' => $admin];
        } else {
            return ['code' => 400, 'msg' => '管理员创建失败'];
        }
    }
    
    /**
     * 更新管理员状态
     */
    public static function updateAdminStatus($adminId, $status)
    {
        // 检查当前用户是否为管理员
        if (!self::isAdmin()) {
            return ['code' => 403, 'msg' => '权限不足'];
        }
        
        // 获取管理员
        $admin = User::find($adminId);
        if (!$admin || $admin->role !== 'admin') {
            return ['code' => 400, 'msg' => '管理员不存在'];
        }
        
        // 不能禁用自己
        $currentUser = Session::get('user');
        if ($admin->id == $currentUser['id'] && $status != 1) {
            return ['code' => 400, 'msg' => '不能禁用自己'];
        }
        
        // 更新状态
        $admin->status = $status;
        
        if ($admin->save()) {
            return ['code' => 200, 'msg' => '状态更新成功'];
        } else {
            return ['code' => 400, 'msg' => '状态更新失败'];
        }
    }
    
    /**
     * 删除管理员
     */
    public static function deleteAdmin($adminId)
    {
        // 检查当前用户是否为管理员
        if (!self::isAdmin()) {
            return ['code' => 403, 'msg' => '权限不足'];
        }
        
        // 获取管理员
        $admin = User::find($adminId);
        if (!$admin || $admin->role !== 'admin') {
            return ['code' => 400, 'msg' => '管理员不存在'];
        }
        
        // 不能删除自己
        $currentUser = Session::get('user');
        if ($admin->id == $currentUser['id']) {
            return ['code' => 400, 'msg' => '不能删除自己'];
        }
        
        // 软删除
        $admin->status = -1;
        
        if ($admin->save()) {
            return ['code' => 200, 'msg' => '管理员删除成功'];
        } else {
            return ['code' => 400, 'msg' => '管理员删除失败'];
        }
    }
    
    /**
     * 重置管理员密码
     */
    public static function resetAdminPassword($adminId, $newPassword)
    {
        // 检查当前用户是否为管理员
        if (!self::isAdmin()) {
            return ['code' => 403, 'msg' => '权限不足'];
        }
        
        // 获取管理员
        $admin = User::find($adminId);
        if (!$admin || $admin->role !== 'admin') {
            return ['code' => 400, 'msg' => '管理员不存在'];
        }
        
        // 更新密码
        $admin->password = $newPassword;
        
        if ($admin->save()) {
            return ['code' => 200, 'msg' => '密码重置成功'];
        } else {
            return ['code' => 400, 'msg' => '密码重置失败'];
        }
    }
    
    /**
     * 获取系统统计信息
     */
    public static function getSystemStats()
    {
        // 检查当前用户是否为管理员
        if (!self::isAdmin()) {
            return ['code' => 403, 'msg' => '权限不足'];
        }
        
        try {
            $stats = [
                'users_count' => User::where('role', 'user')->where('status', 1)->count(),
                'admins_count' => User::where('role', 'admin')->where('status', 1)->count(),
                'certificates_count' => \think\facade\Db::name('certificates')->count(),
                'ships_count' => \think\facade\Db::name('ships')->count(),
                'pending_applications' => \think\facade\Db::name('certificate_applications')->where('status', 2)->count(),
                'expiring_certificates' => \think\facade\Db::name('certificates')
                                                ->where('expire_date', '<=', date('Y-m-d', strtotime('+30 days')))
                                                ->where('expire_date', '>=', date('Y-m-d'))
                                                ->where('status', 1)
                                                ->count(),
                'expired_certificates' => \think\facade\Db::name('certificates')
                                              ->where('expire_date', '<', date('Y-m-d'))
                                              ->where('status', 1)
                                              ->count(),
            ];
            
            return ['code' => 200, 'msg' => '获取成功', 'data' => $stats];
        } catch (\Exception $e) {
            return ['code' => 400, 'msg' => '获取失败：' . $e->getMessage()];
        }
    }
}