<?php
declare (strict_types = 1);

namespace app\controller;

use app\model\User;
use think\facade\Session;
use think\facade\View;
use think\facade\Request;

/**
 * 用户控制器
 */
class UserController extends BaseController
{
    /**
     * 个人资料页面
     */
    public function profile()
    {
        $user = Session::get('user');
        if (!$user || !isset($user['id'])) {
            return redirect((string) url('/auth/login'))->with('error', '请先登录');
        }
        
        $userModel = User::find($user['id']);
        if (!$userModel) {
            return redirect((string) url('/'))->with('error', '用户不存在');
        }
        
        return View::fetch('user/profile', [
            'user' => $userModel
        ]);
    }
    
    /**
     * 更新个人资料
     */
    public function doProfile()
    {
        $user = Session::get('user');
        if (!$user || !isset($user['id'])) {
            return $this->error('请先登录');
        }
        
        $userModel = User::find($user['id']);
        if (!$userModel) {
            return $this->error('用户不存在');
        }
        
        $data = input('post.');
        
        // 验证参数
        $this->validate($data, [
            'real_name' => 'length:2,20',
            'email' => 'email',
            'phone' => 'mobile',
        ]);
        
        // 更新资料
        $result = $userModel->updateProfile($data);
        
        if ($result['code'] === 200) {
            // 更新Session中的用户信息
            $updatedUser = User::find($user['id']);
            Session::set('user', $updatedUser->toArray());
            
            // 记录操作日志
            $this->logOperation('更新个人资料', 'user', "用户 {$userModel->username} 更新个人资料");
            
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 用户列表页面（管理员）
     */
    public function index()
    {
        // 检查是否为管理员
        if (!\app\service\AdminService::isAdmin()) {
            return redirect((string) url('/'))->with('error', '权限不足');
        }
        
        return View::fetch('user/index');
    }
    
    /**
     * 获取用户列表（管理员）
     */
    public function getUserList()
    {
        // 检查是否为管理员
        if (!\app\service\AdminService::isAdmin()) {
            return $this->error('权限不足');
        }
        
        $params = [
            'page' => input('get.page', 1),
            'limit' => input('get.limit', 10),
            'username' => input('get.username', ''),
            'real_name' => input('get.real_name', ''),
            'role' => input('get.role', ''),
            'status' => input('get.status', ''),
        ];
        
        $list = User::getUserList($params);
        
        return $this->success('获取成功', [
            'list' => $list->items(),
            'total' => $list->total(),
            'page' => $params['page'],
            'limit' => $params['limit']
        ]);
    }
    
    /**
     * 添加用户页面（管理员）
     */
    public function add()
    {
        // 检查是否为管理员
        if (!\app\service\AdminService::isAdmin()) {
            return redirect((string) url('/'))->with('error', '权限不足');
        }
        
        return View::fetch('user/add');
    }
    
    /**
     * 执行添加用户（管理员）
     */
    public function doAdd()
    {
        // 检查是否为管理员
        if (!\app\service\AdminService::isAdmin()) {
            return $this->error('权限不足');
        }
        
        $data = input('post.');
        
        // 验证参数
        $this->validate($data, [
            'username' => 'require|length:3,20',
            'password' => 'require|length:6,20',
            'confirm_password' => 'require|confirm:password',
            'real_name' => 'length:2,20',
            'email' => 'email',
            'phone' => 'mobile',
            'role' => 'require|in:user,admin',
        ]);
        
        // 创建用户
        $result = User::register($data);
        
        if ($result['code'] === 200) {
            // 记录操作日志
            $this->logOperation('添加用户', 'user', "添加用户 {$data['username']}");
            
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 编辑用户页面（管理员）
     */
    public function edit($id)
    {
        // 检查是否为管理员
        if (!\app\service\AdminService::isAdmin()) {
            return redirect((string) url('/'))->with('error', '权限不足');
        }
        
        $user = User::find($id);
        if (!$user) {
            return redirect((string) url('/user/index'))->with('error', '用户不存在');
        }
        
        return View::fetch('user/edit', [
            'user' => $user
        ]);
    }
    
    /**
     * 执行编辑用户（管理员）
     */
    public function doEdit($id)
    {
        // 检查是否为管理员
        if (!\app\service\AdminService::isAdmin()) {
            return $this->error('权限不足');
        }
        
        $user = User::find($id);
        if (!$user) {
            return $this->error('用户不存在');
        }
        
        $data = input('post.');
        
        // 验证参数
        $this->validate($data, [
            'real_name' => 'length:2,20',
            'email' => 'email',
            'phone' => 'mobile',
            'role' => 'require|in:user,admin',
            'status' => 'require|in:0,1',
        ]);
        
        // 检查邮箱是否已被其他用户使用
        if (!empty($data['email']) && $data['email'] != $user->email) {
            $existUser = User::getByEmail($data['email']);
            if ($existUser) {
                return $this->error('邮箱已被其他用户使用');
            }
        }
        
        // 更新用户信息
        $user->real_name = $data['real_name'] ?? '';
        $user->email = $data['email'] ?? '';
        $user->phone = $data['phone'] ?? '';
        $user->role = $data['role'];
        $user->status = $data['status'];
        
        // 如果提供了新密码，则更新密码
        if (!empty($data['password'])) {
            $this->validate($data, [
                'password' => 'length:6,20',
                'confirm_password' => 'confirm:password',
            ]);
            $user->password = $data['password'];
        }
        
        if ($user->save()) {
            // 记录操作日志
            $this->logOperation('编辑用户', 'user', "编辑用户 {$user->username}");
            
            return $this->success('更新成功');
        } else {
            return $this->error('更新失败');
        }
    }
    
    /**
     * 删除用户（管理员）
     */
    public function delete($id)
    {
        // 检查是否为管理员
        if (!\app\service\AdminService::isAdmin()) {
            return $this->error('权限不足');
        }
        
        $user = User::find($id);
        if (!$user) {
            return $this->error('用户不存在');
        }
        
        // 不能删除自己
        $currentUser = Session::get('user');
        if (!$currentUser || !isset($currentUser['id'])) {
            return $this->error('请先登录');
        }
        if ($user->id == $currentUser['id']) {
            return $this->error('不能删除自己');
        }
        
        // 删除用户
        $result = $user->deleteUser();
        
        if ($result['code'] === 200) {
            // 记录操作日志
            $this->logOperation('删除用户', 'user', "删除用户 {$user->username}");
            
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 重置用户密码页面（管理员）
     */
    public function resetPassword($id)
    {
        // 检查是否为管理员
        if (!\app\service\AdminService::isAdmin()) {
            return redirect((string) url('/'))->with('error', '权限不足');
        }
        
        $user = User::find($id);
        if (!$user) {
            return redirect((string) url('/user/index'))->with('error', '用户不存在');
        }
        
        return View::fetch('user/reset_password', [
            'user' => $user
        ]);
    }
    
    /**
     * 执行重置用户密码（管理员）
     */
    public function doResetPassword($id)
    {
        // 检查是否为管理员
        if (!\app\service\AdminService::isAdmin()) {
            return $this->error('权限不足');
        }
        
        $user = User::find($id);
        if (!$user) {
            return $this->error('用户不存在');
        }
        
        $newPassword = input('post.new_password');
        
        // 验证参数
        $this->validate(input('post.'), [
            'new_password' => 'require|length:6,20',
            'confirm_password' => 'require|confirm:new_password',
        ]);
        
        // 更新密码
        $user->password = $newPassword;
        
        if ($user->save()) {
            // 记录操作日志
            $this->logOperation('重置密码', 'user', "重置用户 {$user->username} 的密码");
            
            return $this->success('密码重置成功');
        } else {
            return $this->error('密码重置失败');
        }
    }
    
    /**
     * 记录操作日志
     */
    protected function logOperation($action, $module, $description)
    {
        try {
            $user = Session::get('user');
            if (!$user || !isset($user['id'])) {
                return; // 没有用户信息时不记录日志
            }
            
            $log = [
                'user_id' => $user['id'],
                'username' => $user['username'] ?? '',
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