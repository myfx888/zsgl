<?php
declare (strict_types = 1);

namespace app\model;

use think\Model;
use think\facade\Request;

/**
 * 用户模型
 */
class User extends Model
{
    protected $name = 'users';
    
    // 设置字段信息
    protected $schema = [
        'id'               => 'int',
        'username'         => 'string',
        'password'         => 'string',
        'real_name'        => 'string',
        'email'            => 'string',
        'phone'            => 'string',
        'role'             => 'string',
        'status'           => 'int',
        'last_login_time'  => 'datetime',
        'create_time'      => 'datetime',
        'update_time'      => 'datetime',
    ];
    
    // 自动写入时间戳
    protected $autoWriteTimestamp = true;
    
    // 追加属性
    protected $append = [
        'status_text',
        'role_text'
    ];
    
    // 状态获取器
    public function getStatusTextAttr($value, $data)
    {
        $status = [-1 => '已删除', 0 => '禁用', 1 => '正常', 2 => '待审核'];
        return $status[$data['status']] ?? '未知';
    }
    
    // 角色获取器
    public function getRoleTextAttr($value, $data)
    {
        $role = ['user' => '普通用户', 'admin' => '管理员'];
        return $role[$data['role']] ?? '未知';
    }
    
    // 密码修改器
    public function setPasswordAttr($value)
    {
        return password_hash($value, PASSWORD_DEFAULT);
    }
    
    // 检查密码
    public function checkPassword($password)
    {
        return password_verify($password, $this->password);
    }
    
    // 根据用户名获取用户
    public static function getByUsername($username)
    {
        return self::where('username', $username)->find();
    }
    
    // 根据邮箱获取用户
    public static function getByEmail($email)
    {
        return self::where('email', $email)->find();
    }
    
    // 注册用户
    public static function register($data)
    {
        // 检查用户名是否已存在
        if (self::getByUsername($data['username'])) {
            return ['code' => 400, 'msg' => '用户名已存在'];
        }
        
        // 检查邮箱是否已存在
        if (!empty($data['email']) && self::getByEmail($data['email'])) {
            return ['code' => 400, 'msg' => '邮箱已存在'];
        }
        
        // 创建用户
        $user = new self;
        $user->username = $data['username'];
        $user->password = $data['password'];
        $user->real_name = $data['real_name'] ?? '';
        $user->email = $data['email'] ?? '';
        $user->phone = $data['phone'] ?? '';
        $user->role = $data['role'] ?? 'user';
        $user->status = 1;
        
        if ($user->save()) {
            return ['code' => 200, 'msg' => '注册成功', 'data' => $user];
        } else {
            return ['code' => 400, 'msg' => '注册失败'];
        }
    }
    
    // 登录验证
    public static function login($username, $password)
    {
        // 查找用户
        $user = self::getByUsername($username);
        if (!$user) {
            return ['code' => 400, 'msg' => '用户名或密码错误'];
        }
        
        // 检查用户状态
        if ($user->status != 1) {
            return ['code' => 400, 'msg' => '账户已被禁用'];
        }
        
        // 验证密码
        if (!$user->checkPassword($password)) {
            return ['code' => 400, 'msg' => '用户名或密码错误'];
        }
        
        // 更新最后登录时间
        $user->last_login_time = date('Y-m-d H:i:s');
        $user->save();
        
        return ['code' => 200, 'msg' => '登录成功', 'data' => $user];
    }
    
    // 更新用户信息
    public function updateProfile($data)
    {
        // 检查邮箱是否已被其他用户使用
        if (!empty($data['email']) && $data['email'] != $this->email) {
            $existUser = self::getByEmail($data['email']);
            if ($existUser) {
                return ['code' => 400, 'msg' => '邮箱已被其他用户使用'];
            }
        }
        
        // 更新信息
        if (!empty($data['real_name'])) {
            $this->real_name = $data['real_name'];
        }
        if (!empty($data['email'])) {
            $this->email = $data['email'];
        }
        if (!empty($data['phone'])) {
            $this->phone = $data['phone'];
        }
        
        if ($this->save()) {
            return ['code' => 200, 'msg' => '更新成功'];
        } else {
            return ['code' => 400, 'msg' => '更新失败'];
        }
    }
    
    // 修改密码
    public function changePassword($oldPassword, $newPassword)
    {
        // 验证旧密码
        if (!$this->checkPassword($oldPassword)) {
            return ['code' => 400, 'msg' => '原密码错误'];
        }
        
        // 更新密码
        $this->password = $newPassword;
        
        if ($this->save()) {
            return ['code' => 200, 'msg' => '密码修改成功'];
        } else {
            return ['code' => 400, 'msg' => '密码修改失败'];
        }
    }
    
    // 获取用户列表
    public static function getUserList($params = [])
    {
        $where = [];
        
        // 用户名搜索
        if (!empty($params['username'])) {
            $where[] = ['username', 'like', "%{$params['username']}%"];
        }
        
        // 真实姓名搜索
        if (!empty($params['real_name'])) {
            $where[] = ['real_name', 'like', "%{$params['real_name']}%"];
        }
        
        // 角色筛选
        if (!empty($params['role'])) {
            $where[] = ['role', '=', $params['role']];
        }
        
        // 状态筛选
        if (isset($params['status']) && $params['status'] !== '') {
            $where[] = ['status', '=', $params['status']];
        }
        
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        
        return self::where($where)
                   ->order('create_time', 'desc')
                   ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
    
    // 删除用户
    public function deleteUser()
    {
        // 管理员不能删除
        if ($this->role === 'admin') {
            return ['code' => 400, 'msg' => '管理员账户不能删除'];
        }
        
        // 软删除
        $this->status = -1;
        
        if ($this->save()) {
            return ['code' => 200, 'msg' => '删除成功'];
        } else {
            return ['code' => 400, 'msg' => '删除失败'];
        }
    }
}