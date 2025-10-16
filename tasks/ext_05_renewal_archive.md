# EXT-05: 证书续期归档功能

## 任务概述

实现证书续期和归档功能，包括续期申请、续期审批、证书归档、历史记录等功能，管理证书的整个生命周期。

## 前置条件

- 已完成所有MVP任务
- 已完成EXT-01到EXT-04扩展任务

## 具体步骤

### 1. 创建续期归档数据表

```sql
-- 证书续期表
CREATE TABLE `certificate_renewals` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '续期ID',
  `certificate_id` int(11) NOT NULL COMMENT '原证书ID',
  `new_certificate_id` int(11) DEFAULT NULL COMMENT '新证书ID',
  `renewal_reason` text COMMENT '续期原因',
  `attachment_files` text COMMENT '附件文件（JSON格式）',
  `applicant_id` int(11) NOT NULL COMMENT '申请人ID',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-待审批，2-已通过，3-已拒绝',
  `apply_time` datetime NOT NULL COMMENT '申请时间',
  `approve_time` datetime DEFAULT NULL COMMENT '审批时间',
  `approver_id` int(11) DEFAULT NULL COMMENT '审批人ID',
  `remark` text COMMENT '备注',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_certificate_id` (`certificate_id`),
  KEY `idx_new_certificate_id` (`new_certificate_id`),
  KEY `idx_applicant_id` (`applicant_id`),
  CONSTRAINT `fk_renewals_certificate_id` FOREIGN KEY (`certificate_id`) REFERENCES `certificates` (`id`),
  CONSTRAINT `fk_renewals_new_certificate_id` FOREIGN KEY (`new_certificate_id`) REFERENCES `certificates` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='证书续期表';

-- 证书归档表
CREATE TABLE `certificate_archives` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '归档ID',
  `certificate_id` int(11) NOT NULL COMMENT '证书ID',
  `archive_reason` varchar(200) DEFAULT NULL COMMENT '归档原因',
  `archive_date` datetime NOT NULL COMMENT '归档日期',
  `operator_id` int(11) NOT NULL COMMENT '操作人ID',
  `remark` text COMMENT '备注',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_certificate_id` (`certificate_id`),
  KEY `idx_operator_id` (`operator_id`),
  CONSTRAINT `fk_archives_certificate_id` FOREIGN KEY (`certificate_id`) REFERENCES `certificates` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='证书归档表';
```

### 2. 创建续期服务类

创建`app/service/RenewalService.php`：
```php
<?php
namespace app\service;

use app\model\Certificate;
use app\model\CertificateRenewal;
use think\facade\Db;

class RenewalService
{
    /**
     * 申请续期
     */
    public static function applyRenewal($data)
    {
        // 检查证书是否存在
        $certificate = Certificate::find($data['certificate_id']);
        if (!$certificate) {
            return ['code' => 400, 'msg' => '证书不存在'];
        }
        
        // 创建续期申请
        $renewal = new CertificateRenewal;
        $renewal->certificate_id = $data['certificate_id'];
        $renewal->renewal_reason = $data['renewal_reason'];
        $renewal->applicant_id = session('user.id');
        $renewal->apply_time = date('Y-m-d H:i:s');
        
        if (isset($data['attachment_files']) && is_array($data['attachment_files'])) {
            $renewal->attachment_files = json_encode($data['attachment_files']);
        }
        
        $renewal->save();
        
        return ['code' => 200, 'msg' => '续期申请提交成功', 'data' => $renewal->toArray()];
    }
    
    /**
     * 审批续期
     */
    public static function approveRenewal($id, $action, $remark = '')
    {
        $renewal = CertificateRenewal::find($id);
        if (!$renewal) {
            return ['code' => 400, 'msg' => '续期申请不存在'];
        }
        
        Db::startTrans();
        try {
            if ($action == 2) { // 通过
                // 创建新证书
                $certificate = Certificate::find($renewal->certificate_id);
                $newCertificate = new Certificate;
                $newCertificate->certificate_name = $certificate->certificate_name;
                $newCertificate->certificate_no = $this->generateCertificateNo();
                $newCertificate->certificate_type = $certificate->certificate_type;
                $newCertificate->certificate_type_id = $certificate->certificate_type_id;
                $newCertificate->ship_id = $certificate->ship_id;
                $newCertificate->user_id = $certificate->user_id;
                $newCertificate->issue_date = date('Y-m-d');
                $newCertificate->expire_date = date('Y-m-d', strtotime('+1 year'));
                $newCertificate->issue_authority = $certificate->issue_authority;
                $newCertificate->status = 1;
                $newCertificate->save();
                
                // 更新续期记录
                $renewal->new_certificate_id = $newCertificate->id;
                
                // 原证书设为已过期
                $certificate->status = 2;
                $certificate->save();
            }
            
            // 更新续期状态
            $renewal->status = $action;
            $renewal->approve_time = date('Y-m-d H:i:s');
            $renewal->approver_id = session('user.id');
            $renewal->remark = $remark;
            $renewal->save();
            
            Db::commit();
            return ['code' => 200, 'msg' => '续期审批成功'];
            
        } catch (\Exception $e) {
            Db::rollback();
            return ['code' => 400, 'msg' => '续期审批失败：' . $e->getMessage()];
        }
    }
    
    /**
     * 归档证书
     */
    public static function archiveCertificate($id, $reason = '')
    {
        $certificate = Certificate::find($id);
        if (!$certificate) {
            return ['code' => 400, 'msg' => '证书不存在'];
        }
        
        // 创建归档记录
        $archive = [
            'certificate_id' => $id,
            'archive_reason' => $reason,
            'archive_date' => date('Y-m-d H:i:s'),
            'operator_id' => session('user.id')
        ];
        
        Db::name('certificate_archives')->insert($archive);
        
        // 更新证书状态
        $certificate->status = 3; // 已归档
        $certificate->save();
        
        return ['code' => 200, 'msg' => '证书归档成功'];
    }
    
    /**
     * 生成证书编号
     */
    private static function generateCertificateNo()
    {
        return 'CERT' . date('YmdHis') . rand(1000, 9999);
    }
}
```

### 3. 创建续期控制器

创建`app/controller/Renewal.php`：
```php
<?php
namespace app\controller;

use app\service\RenewalService;
use think\facade\View;

class Renewal extends BaseController
{
    /**
     * 续期申请列表
     */
    public function index()
    {
        if (request()->isAjax()) {
            $page = input('get.page', 1);
            $limit = input('get.limit', 10);
            $status = input('get.status', '');
            
            $where = [];
            if ($status !== '') {
                $where[] = ['status', '=', $status];
            }
            
            $list = \app\model\CertificateRenewal::where($where)
                                                   ->with(['certificate', 'applicant'])
                                                   ->order('apply_time', 'desc')
                                                   ->paginate(['list_rows' => $limit, 'page' => $page]);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $page,
                'limit' => $limit
            ]);
        }
        
        return View::fetch('renewal/index');
    }
    
    /**
     * 申请续期
     */
    public function apply()
    {
        if (request()->isPost()) {
            $data = input('post.');
            
            $result = RenewalService::applyRenewal($data);
            if ($result['code'] === 200) {
                return $this->success($result['msg']);
            } else {
                return $this->error($result['msg']);
            }
        }
        
        $certificateId = input('get.id');
        $certificate = \app\model\Certificate::find($certificateId);
        
        return View::fetch('renewal/apply', ['certificate' => $certificate]);
    }
    
    /**
     * 审批续期
     */
    public function approve()
    {
        $id = input('post.id');
        $action = input('post.action');
        $remark = input('post.remark', '');
        
        $result = RenewalService::approveRenewal($id, $action, $remark);
        if ($result['code'] === 200) {
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 归档证书
     */
    public function archive()
    {
        $id = input('post.id');
        $reason = input('post.reason', '');
        
        $result = RenewalService::archiveCertificate($id, $reason);
        if ($result['code'] === 200) {
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
}
```

### 4. 配置路由

在`route/app.php`中添加续期归档路由：
```php
Route::group('renewal', function () {
    Route::get('index', 'Renewal/index');
    Route::get('apply', 'Renewal/apply');
    Route::post('apply', 'Renewal/apply');
    Route::post('approve', 'Renewal/approve');
    Route::post('archive', 'Renewal/archive');
})->middleware('auth');
```

## 交付物

1. 续期归档数据表结构
2. 续期服务类
3. 续期控制器
4. 续期归档视图页面
5. 续期归档路由配置

## 验收标准

1. ✅ 证书续期申请功能正常
2. ✅ 续期审批功能正常
3. ✅ 证书归档功能正常
4. ✅ 续期历史记录正常
5. ✅ 权限控制正常

---

完成此任务后，证书续期归档功能将完整实现，为系统提供证书全生命周期管理能力。