<?php
declare (strict_types = 1);

namespace app\controller;

use app\service\AdminService;
use app\model\User;
use think\facade\Session;
use think\facade\View;
use think\facade\Request;

/**
 * 管理员控制器
 */
class Admin extends BaseController
{
    /**
     * 管理员首页
     */
    public function index()
    {
        return redirect('/admin/dashboard');
    }
    
    /**
     * 仪表板
     */
    public function dashboard()
    {
        // 获取系统统计信息
        $statsResult = AdminService::getSystemStats();
        $stats = $statsResult['code'] === 200 ? $statsResult['data'] : [];
        
        // 确保统计数据有默认值
        $defaultStats = [
            'users_count' => 0,
            'certificates_count' => 0,
            'ships_count' => 0,
            'pending_applications' => 0,
            'expired_certificates' => 0,
            'expiring_certificates' => 0
        ];
        
        $stats = array_merge($defaultStats, $stats);
        
        return View::fetch('admin/dashboard', [
            'stats' => $stats
        ]);
    }
    
    /**
     * 用户管理
     */
    public function users()
    {
        if (request()->isAjax()) {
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
        
        return View::fetch('admin/users');
    }
    
    /**
     * 添加用户
     */
    public function addUser()
    {
        if (request()->isPost()) {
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
                $this->logOperation('添加用户', 'admin', "添加用户 {$data['username']}");
                
                return $this->success($result['msg']);
            } else {
                return $this->error($result['msg']);
            }
        }
        
        return View::fetch('admin/add_user');
    }
    
    /**
     * 编辑用户
     */
    public function editUser($id)
    {
        $user = User::find($id);
        if (!$user) {
            return $this->error('用户不存在');
        }
        
        if (request()->isPost()) {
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
            
            if (isset($data['password']) && !empty($data['password'])) {
                $user->password = $data['password'];
            }
            
            if ($user->save()) {
                // 记录操作日志
                $this->logOperation('编辑用户', 'admin', "编辑用户 {$user->username}");
                
                return $this->success('更新成功');
            } else {
                return $this->error('更新失败');
            }
        }
        
        return View::fetch('admin/edit_user', [
            'user' => $user
        ]);
    }
    
    /**
     * 删除用户
     */
    public function deleteUser($id)
    {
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
            $this->logOperation('删除用户', 'admin', "删除用户 {$user->username}");
            
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 重置用户密码
     */
    public function resetPassword($id)
    {
        $user = User::find($id);
        if (!$user) {
            return $this->error('用户不存在');
        }
        
        if (request()->isPost()) {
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
                $this->logOperation('重置密码', 'admin', "重置用户 {$user->username} 的密码");
                
                return $this->success('密码重置成功');
            } else {
                return $this->error('密码重置失败');
            }
        }
        
        return View::fetch('admin/reset_password', [
            'user' => $user
        ]);
    }
    
    /**
     * 证书管理
     */
    public function certificates()
    {
        if (request()->isAjax()) {
            $params = [
                'page' => input('get.page', 1),
                'limit' => input('get.limit', 10),
                'keyword' => input('get.keyword', ''),
                'certificate_type' => input('get.certificate_type', ''),
                'status' => input('get.status', ''),
            ];
            
            $list = \app\model\Certificate::getCertificateList($params);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $params['page'],
                'limit' => $params['limit']
            ]);
        }
        
        return View::fetch('admin/certificates');
    }
    
    /**
     * 系统日志
     */
    public function logs()
    {
        if (request()->isAjax()) {
            $params = [
                'page' => input('get.page', 1),
                'limit' => input('get.limit', 20),
                'action' => input('get.action', ''),
                'module' => input('get.module', ''),
                'start_date' => input('get.start_date', ''),
                'end_date' => input('get.end_date', ''),
            ];
            
            $where = [];
            
            // 操作类型筛选
            if (!empty($params['action'])) {
                $where[] = ['action', 'like', "%{$params['action']}%"];
            }
            
            // 模块筛选
            if (!empty($params['module'])) {
                $where[] = ['module', 'like', "%{$params['module']}%"];
            }
            
            // 时间范围筛选
            if (!empty($params['start_date'])) {
                $where[] = ['create_time', '>=', $params['start_date'] . ' 00:00:00'];
            }
            
            if (!empty($params['end_date'])) {
                $where[] = ['create_time', '<=', $params['end_date'] . ' 23:59:59'];
            }
            
            $page = $params['page'];
            $limit = $params['limit'];
            
            $list = \think\facade\Db::name('operation_logs')
                      ->where($where)
                      ->order('create_time', 'desc')
                      ->paginate(['list_rows' => $limit, 'page' => $page]);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $page,
                'limit' => $limit
            ]);
        }
        
        return View::fetch('admin/logs');
    }
    
    /**
     * 系统设置
     */
    public function settings()
    {
        if (request()->isPost()) {
            $data = input('post.');
            
            // 这里可以保存系统设置到配置文件或数据库
            // 暂时返回成功
            return $this->success('设置保存成功');
        }
        
        return View::fetch('admin/settings');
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