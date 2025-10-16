# MVP-06: 证书信息基础管理实现

## 任务概述

实现证书信息的基础管理功能，包括证书的增删改查、状态管理、搜索筛选等功能，用户可以管理自己的证书，管理员可以管理所有证书。

## 前置条件

- 已完成MVP-01：项目基础环境搭建
- 已完成MVP-02：核心数据库表结构创建
- 已完成MVP-03：用户注册登录功能实现
- 已完成MVP-04：管理员账户创建与基础权限控制
- 已完成MVP-05：用户管理基础功能实现

## 具体步骤

### 1. 创建证书服务类

创建`app/service/CertificateService.php`：
```php
<?php
namespace app\service;

use app\model\Certificate;
use think\facade\Db;
use think\facade\Session;

class CertificateService
{
    /**
     * 获取证书列表
     */
    public static function getCertificateList($params = [])
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $keyword = $params['keyword'] ?? '';
        $certificate_type = $params['certificate_type'] ?? '';
        $status = $params['status'] ?? '';
        $user_id = $params['user_id'] ?? '';
        
        $where = [];
        
        // 关键词搜索
        if ($keyword) {
            $where[] = function ($query) use ($keyword) {
                $query->whereLike('certificate_name', "%{$keyword}%")
                      ->whereOr('certificate_no', 'like', "%{$keyword}%")
                      ->whereOr('issue_authority', 'like', "%{$keyword}%");
            };
        }
        
        // 证书类型筛选
        if ($certificate_type) {
            $where[] = ['certificate_type', '=', $certificate_type];
        }
        
        // 状态筛选
        if ($status !== '') {
            $where[] = ['status', '=', $status];
        }
        
        // 用户筛选
        if ($user_id) {
            $where[] = ['user_id', '=', $user_id];
        } elseif (!AdminService::isAdmin()) {
            // 非管理员只能查看自己的证书
            $where[] = ['user_id', '=', Session::get('user.id')];
        }
        
        return Certificate::where($where)
                         ->with(['user'])
                         ->order('create_time', 'desc')
                         ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
    
    /**
     * 获取证书详情
     */
    public static function getCertificateDetail($id)
    {
        $certificate = Certificate::with(['user'])->find($id);
        if (!$certificate) {
            return ['code' => 400, 'msg' => '证书不存在'];
        }
        
        // 权限检查
        if (!AdminService::isAdmin() && $certificate->user_id != Session::get('user.id')) {
            return ['code' => 403, 'msg' => '无权限访问'];
        }
        
        return ['code' => 200, 'msg' => '获取成功', 'data' => $certificate->toArray()];
    }
    
    /**
     * 创建证书
     */
    public static function createCertificate($data)
    {
        // 验证数据
        $validate = [
            'certificate_name' => 'require|max:200',
            'certificate_no' => 'require|max:100|unique:certificates',
            'certificate_type' => 'require|max:100',
            'issue_date' => 'date',
            'expire_date' => 'date',
            'issue_authority' => 'max:100',
            'user_id' => 'require|integer',
        ];
        
        $message = [
            'certificate_name.require' => '证书名称不能为空',
            'certificate_name.max' => '证书名称不能超过200个字符',
            'certificate_no.require' => '证书编号不能为空',
            'certificate_no.max' => '证书编号不能超过100个字符',
            'certificate_no.unique' => '证书编号已存在',
            'certificate_type.require' => '证书类型不能为空',
            'certificate_type.max' => '证书类型不能超过100个字符',
            'issue_date.date' => '发证日期格式不正确',
            'expire_date.date' => '到期日期格式不正确',
            'issue_authority.max' => '发证机关不能超过100个字符',
            'user_id.require' => '所属用户不能为空',
            'user_id.integer' => '所属用户ID必须为整数',
        ];
        
        try {
            validate($data, $validate, $message);
        } catch (\think\exception\ValidateException $e) {
            return ['code' => 400, 'msg' => $e->getMessage()];
        }
        
        // 检查到期日期
        if (isset($data['expire_date']) && $data['expire_date']) {
            $expireDate = strtotime($data['expire_date']);
            if ($expireDate < time()) {
                $data['status'] = 2; // 已过期
            } else {
                $data['status'] = 1; // 有效
            }
        }
        
        // 创建证书
        $certificate = new Certificate;
        $certificate->save($data);
        
        return ['code' => 200, 'msg' => '证书创建成功', 'data' => $certificate->toArray()];
    }
    
    /**
     * 更新证书
     */
    public static function updateCertificate($id, $data)
    {
        $certificate = Certificate::find($id);
        if (!$certificate) {
            return ['code' => 400, 'msg' => '证书不存在'];
        }
        
        // 权限检查
        if (!AdminService::isAdmin() && $certificate->user_id != Session::get('user.id')) {
            return ['code' => 403, 'msg' => '无权限操作'];
        }
        
        // 验证数据
        $validate = [
            'certificate_name' => 'max:200',
            'certificate_no' => 'max:100|unique:certificates,certificate_no,' . $id,
            'certificate_type' => 'max:100',
            'issue_date' => 'date',
            'expire_date' => 'date',
            'issue_authority' => 'max:100',
        ];
        
        $message = [
            'certificate_name.max' => '证书名称不能超过200个字符',
            'certificate_no.max' => '证书编号不能超过100个字符',
            'certificate_no.unique' => '证书编号已存在',
            'certificate_type.max' => '证书类型不能超过100个字符',
            'issue_date.date' => '发证日期格式不正确',
            'expire_date.date' => '到期日期格式不正确',
            'issue_authority.max' => '发证机关不能超过100个字符',
        ];
        
        try {
            validate($data, $validate, $message);
        } catch (\think\exception\ValidateException $e) {
            return ['code' => 400, 'msg' => $e->getMessage()];
        }
        
        // 检查到期日期
        if (isset($data['expire_date']) && $data['expire_date']) {
            $expireDate = strtotime($data['expire_date']);
            if ($expireDate < time()) {
                $data['status'] = 2; // 已过期
            } else {
                $data['status'] = 1; // 有效
            }
        }
        
        // 更新证书
        $certificate->save($data);
        
        return ['code' => 200, 'msg' => '证书更新成功', 'data' => $certificate->toArray()];
    }
    
    /**
     * 删除证书
     */
    public static function deleteCertificate($id)
    {
        $certificate = Certificate::find($id);
        if (!$certificate) {
            return ['code' => 400, 'msg' => '证书不存在'];
        }
        
        // 权限检查
        if (!AdminService::isAdmin() && $certificate->user_id != Session::get('user.id')) {
            return ['code' => 403, 'msg' => '无权限操作'];
        }
        
        $certificate->delete();
        
        return ['code' => 200, 'msg' => '证书删除成功'];
    }
    
    /**
     * 获取证书类型列表
     */
    public static function getCertificateTypes()
    {
        $types = Db::name('certificates')
                  ->where('status', '>=', 0)
                  ->group('certificate_type')
                  ->column('certificate_type');
        
        return array_values($types);
    }
    
    /**
     * 检查即将到期的证书
     */
    public static function getExpiringCertificates($days = 30)
    {
        $where = [
            ['expire_date', '<=', date('Y-m-d', strtotime("+{$days} days"))],
            ['expire_date', '>=', date('Y-m-d')],
            ['status', '=', 1]
        ];
        
        // 非管理员只能查看自己的证书
        if (!AdminService::isAdmin()) {
            $where[] = ['user_id', '=', Session::get('user.id')];
        }
        
        return Certificate::where($where)
                         ->with(['user'])
                         ->order('expire_date', 'asc')
                         ->select();
    }
}
```

### 2. 创建证书控制器

创建`app/controller/Certificate.php`：
```php
<?php
namespace app\controller;

use app\service\CertificateService;
use think\facade\View;
use think\facade\Filesystem;

class Certificate extends BaseController
{
    /**
     * 证书列表
     */
    public function index()
    {
        if (request()->isAjax()) {
            $params = [
                'page' => input('get.page', 1),
                'limit' => input('get.limit', 10),
                'keyword' => input('get.keyword', ''),
                'certificate_type' => input('get.certificate_type', ''),
                'status' => input('get.status', ''),
                'user_id' => input('get.user_id', ''),
            ];
            
            $list = CertificateService::getCertificateList($params);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $params['page'],
                'limit' => $params['limit']
            ]);
        }
        
        // 获取证书类型列表
        $certificateTypes = CertificateService::getCertificateTypes();
        
        return View::fetch('certificate/index', [
            'certificateTypes' => $certificateTypes
        ]);
    }
    
    /**
     * 证书详情
     */
    public function detail($id)
    {
        $result = CertificateService::getCertificateDetail($id);
        if ($result['code'] !== 200) {
            return $this->error($result['msg']);
        }
        
        return View::fetch('certificate/detail', ['certificate' => $result['data']]);
    }
    
    /**
     * 添加证书
     */
    public function add()
    {
        if (request()->isPost()) {
            $data = input('post.');
            
            // 设置用户ID
            $data['user_id'] = session('user.id');
            
            $result = CertificateService::createCertificate($data);
            if ($result['code'] === 200) {
                return $this->success($result['msg']);
            } else {
                return $this->error($result['msg']);
            }
        }
        
        // 获取证书类型列表
        $certificateTypes = CertificateService::getCertificateTypes();
        
        return View::fetch('certificate/add', [
            'certificateTypes' => $certificateTypes
        ]);
    }
    
    /**
     * 编辑证书
     */
    public function edit($id)
    {
        if (request()->isPost()) {
            $data = input('post.');
            
            $result = CertificateService::updateCertificate($id, $data);
            if ($result['code'] === 200) {
                return $this->success($result['msg']);
            } else {
                return $this->error($result['msg']);
            }
        }
        
        $result = CertificateService::getCertificateDetail($id);
        if ($result['code'] !== 200) {
            return $this->error($result['msg']);
        }
        
        // 获取证书类型列表
        $certificateTypes = CertificateService::getCertificateTypes();
        
        return View::fetch('certificate/edit', [
            'certificate' => $result['data'],
            'certificateTypes' => $certificateTypes
        ]);
    }
    
    /**
     * 删除证书
     */
    public function delete($id)
    {
        $result = CertificateService::deleteCertificate($id);
        if ($result['code'] === 200) {
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 下载证书文件
     */
    public function download($id)
    {
        $result = CertificateService::getCertificateDetail($id);
        if ($result['code'] !== 200) {
            return $this->error($result['msg']);
        }
        
        $certificate = $result['data'];
        
        if (!$certificate['certificate_file']) {
            return $this->error('证书文件不存在');
        }
        
        $filePath = root_path() . 'public/' . $certificate['certificate_file'];
        if (!file_exists($filePath)) {
            return $this->error('文件不存在');
        }
        
        return download($filePath, $certificate['certificate_name'] . '.' . pathinfo($filePath, PATHINFO_EXTENSION));
    }
    
    /**
     * 即将到期证书
     */
    public function expiring()
    {
        $days = input('get.days', 30);
        $certificates = CertificateService::getExpiringCertificates($days);
        
        return View::fetch('certificate/expiring', [
            'certificates' => $certificates,
            'days' => $days
        ]);
    }
}
```

### 3. 配置证书路由

在`route/app.php`中添加证书路由：
```php
<?php
use think\facade\Route;

// 证书路由
Route::group('certificate', function () {
    Route::get('index', 'Certificate/index');
    Route::get('detail/:id', 'Certificate/detail');
    Route::get('add', 'Certificate/add');
    Route::post('add', 'Certificate/add');
    Route::get('edit/:id', 'Certificate/edit');
    Route::post('edit/:id', 'Certificate/edit');
    Route::delete('delete/:id', 'Certificate/delete');
    Route::get('download/:id', 'Certificate/download');
    Route::get('expiring', 'Certificate/expiring');
})->middleware('auth');
```

## 交付物

1. 证书服务类
2. 证书控制器
3. 证书视图页面
4. 证书路由配置

## 验收标准

1. ✅ 证书列表可以正常显示
2. ✅ 证书搜索和筛选功能正常
3. ✅ 证书可以正常添加
4. ✅ 证书可以正常编辑
5. ✅ 证书可以正常删除
6. ✅ 证书文件可以正常下载
7. ✅ 权限控制正常工作

---

完成此任务后，证书管理功能将完整实现，为系统提供完善的证书管理能力。