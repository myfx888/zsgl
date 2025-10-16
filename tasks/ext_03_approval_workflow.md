# EXT-03: 证书申请审批流程

## 任务概述

实现证书申请审批流程，包括申请提交、审批流程配置、审批任务分配、审批历史记录等功能，形成完整的证书申请审批工作流。

## 前置条件

- 已完成所有MVP任务
- 已完成EXT-01：船舶信息管理模块
- 已完成EXT-02：证书类型管理模块

## 具体步骤

### 1. 创建申请审批相关数据表

```sql
-- 证书申请表
CREATE TABLE `certificate_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '申请ID',
  `application_no` varchar(50) NOT NULL COMMENT '申请编号',
  `certificate_type_id` int(11) NOT NULL COMMENT '证书类型ID',
  `ship_id` int(11) DEFAULT NULL COMMENT '船舶ID',
  `certificate_name` varchar(200) NOT NULL COMMENT '证书名称',
  `apply_reason` text COMMENT '申请原因',
  `apply_data` text COMMENT '申请数据（JSON格式）',
  `attachment_files` text COMMENT '附件文件（JSON格式）',
  `applicant_id` int(11) NOT NULL COMMENT '申请人ID',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-待提交，2-待审批，3-审批中，4-已通过，5-已拒绝，6-已撤回',
  `current_step` int(11) DEFAULT '1' COMMENT '当前步骤',
  `total_steps` int(11) DEFAULT '1' COMMENT '总步骤数',
  `submit_time` datetime DEFAULT NULL COMMENT '提交时间',
  `complete_time` datetime DEFAULT NULL COMMENT '完成时间',
  `remark` text COMMENT '备注',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_application_no` (`application_no`),
  KEY `idx_certificate_type_id` (`certificate_type_id`),
  KEY `idx_ship_id` (`ship_id`),
  KEY `idx_applicant_id` (`applicant_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_applications_type_id` FOREIGN KEY (`certificate_type_id`) REFERENCES `certificate_types` (`id`),
  CONSTRAINT `fk_applications_ship_id` FOREIGN KEY (`ship_id`) REFERENCES `ships` (`id`),
  CONSTRAINT `fk_applications_applicant_id` FOREIGN KEY (`applicant_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='证书申请表';

-- 审批流程表
CREATE TABLE `approval_workflows` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '流程ID',
  `workflow_name` varchar(100) NOT NULL COMMENT '流程名称',
  `workflow_code` varchar(50) NOT NULL COMMENT '流程编码',
  `certificate_type_id` int(11) DEFAULT NULL COMMENT '证书类型ID',
  `description` text COMMENT '流程描述',
  `steps` text NOT NULL COMMENT '流程步骤（JSON格式）',
  `is_default` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否默认流程',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-启用，0-禁用',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_workflow_code` (`workflow_code`),
  KEY `idx_certificate_type_id` (`certificate_type_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='审批流程表';

-- 审批任务表
CREATE TABLE `approval_tasks` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '任务ID',
  `application_id` int(11) NOT NULL COMMENT '申请ID',
  `workflow_id` int(11) NOT NULL COMMENT '流程ID',
  `step` int(11) NOT NULL COMMENT '步骤',
  `step_name` varchar(100) NOT NULL COMMENT '步骤名称',
  `approver_id` int(11) NOT NULL COMMENT '审批人ID',
  `action` tinyint(1) DEFAULT NULL COMMENT '操作：1-通过，2-拒绝，3-撤回',
  `comment` text COMMENT '审批意见',
  `action_time` datetime DEFAULT NULL COMMENT '操作时间',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-待审批，2-已通过，3-已拒绝，4-已撤回',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_application_id` (`application_id`),
  KEY `idx_workflow_id` (`workflow_id`),
  KEY `idx_approver_id` (`approver_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_tasks_application_id` FOREIGN KEY (`application_id`) REFERENCES `certificate_applications` (`id`),
  CONSTRAINT `fk_tasks_workflow_id` FOREIGN KEY (`workflow_id`) REFERENCES `approval_workflows` (`id`),
  CONSTRAINT `fk_tasks_approver_id` FOREIGN KEY (`approver_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='审批任务表';
```

### 2. 创建申请模型

创建`app/model/CertificateApplication.php`：
```php
<?php
namespace app\model;

use think\Model;

class CertificateApplication extends Model
{
    protected $name = 'certificate_applications';
    
    // 关联证书类型
    public function certificateType()
    {
        return $this->belongsTo(CertificateType::class, 'certificate_type_id');
    }
    
    // 关联船舶
    public function ship()
    {
        return $this->belongsTo(Ship::class, 'ship_id');
    }
    
    // 关联申请人
    public function applicant()
    {
        return $this->belongsTo(User::class, 'applicant_id');
    }
    
    // 关联审批任务
    public function approvalTasks()
    {
        return $this->hasMany(ApprovalTask::class, 'application_id');
    }
    
    // 获取申请列表
    public static function getApplicationList($params = [])
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $keyword = $params['keyword'] ?? '';
        $status = $params['status'] ?? '';
        $applicant_id = $params['applicant_id'] ?? '';
        
        $where = [];
        
        if ($keyword) {
            $where[] = function ($query) use ($keyword) {
                $query->whereLike('application_no', "%{$keyword}%")
                      ->whereOr('certificate_name', 'like', "%{$keyword}%");
            };
        }
        
        if ($status !== '') {
            $where[] = ['status', '=', $status];
        }
        
        if ($applicant_id) {
            $where[] = ['applicant_id', '=', $applicant_id];
        }
        
        // 非管理员只能查看自己的申请
        if (!AdminService::isAdmin()) {
            $where[] = ['applicant_id', '=', session('user.id')];
        }
        
        return self::where($where)
                   ->with(['certificateType', 'ship', 'applicant'])
                   ->order('create_time', 'desc')
                   ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
}
```

### 3. 创建审批流程模型

创建`app/model/ApprovalWorkflow.php`：
```php
<?php
namespace app\model;

use think\Model;

class ApprovalWorkflow extends Model
{
    protected $name = 'approval_workflows';
    
    // 关联证书类型
    public function certificateType()
    {
        return $this->belongsTo(CertificateType::class, 'certificate_type_id');
    }
    
    // 获取默认流程
    public static function getDefaultWorkflow($certificateTypeId = 0)
    {
        $where = [
            ['status', '=', 1],
            ['is_default', '=', 1]
        ];
        
        if ($certificateTypeId) {
            $where[] = ['certificate_type_id', '=', $certificateTypeId];
        } else {
            $where[] = ['certificate_type_id', '=', 0];
        }
        
        return self::where($where)->find();
    }
    
    // 获取流程步骤
    public function getSteps()
    {
        return $this->steps ? json_decode($this->steps, true) : [];
    }
    
    // 设置流程步骤
    public function setSteps($steps)
    {
        $this->steps = is_array($steps) ? json_encode($steps) : $steps;
    }
}
```

### 4. 创建申请服务类

创建`app/service/ApplicationService.php`：
```php
<?php
namespace app\service;

use app\model\CertificateApplication;
use app\model\ApprovalWorkflow;
use app\model\ApprovalTask;
use think\facade\Db;

class ApplicationService
{
    /**
     * 创建申请
     */
    public static function createApplication($data)
    {
        Db::startTrans();
        try {
            // 生成申请编号
            $data['application_no'] = self::generateApplicationNo();
            
            // 获取审批流程
            $workflow = ApprovalWorkflow::getDefaultWorkflow($data['certificate_type_id']);
            if (!$workflow) {
                Db::rollback();
                return ['code' => 400, 'msg' => '未找到对应的审批流程'];
            }
            
            $steps = $workflow->getSteps();
            $data['total_steps'] = count($steps);
            $data['current_step'] = 1;
            
            // 处理申请数据
            if (isset($data['apply_data']) && is_array($data['apply_data'])) {
                $data['apply_data'] = json_encode($data['apply_data']);
            }
            
            if (isset($data['attachment_files']) && is_array($data['attachment_files'])) {
                $data['attachment_files'] = json_encode($data['attachment_files']);
            }
            
            // 创建申请
            $application = new CertificateApplication;
            $application->save($data);
            
            // 创建审批任务
            foreach ($steps as $index => $step) {
                $task = new ApprovalTask;
                $task->application_id = $application->id;
                $task->workflow_id = $workflow->id;
                $task->step = $index + 1;
                $task->step_name = $step['name'];
                $task->approver_id = $step['approver_id'];
                $task->save();
            }
            
            Db::commit();
            return ['code' => 200, 'msg' => '申请创建成功', 'data' => $application->toArray()];
            
        } catch (\Exception $e) {
            Db::rollback();
            return ['code' => 400, 'msg' => '申请创建失败：' . $e->getMessage()];
        }
    }
    
    /**
     * 提交申请
     */
    public static function submitApplication($id)
    {
        $application = CertificateApplication::find($id);
        if (!$application) {
            return ['code' => 400, 'msg' => '申请不存在'];
        }
        
        // 权限检查
        if (!AdminService::isAdmin() && $application->applicant_id != session('user.id')) {
            return ['code' => 403, 'msg' => '无权限操作'];
        }
        
        if ($application->status != 1) {
            return ['code' => 400, 'msg' => '申请状态不正确'];
        }
        
        // 更新申请状态
        $application->status = 2; // 待审批
        $application->submit_time = date('Y-m-d H:i:s');
        $application->save();
        
        return ['code' => 200, 'msg' => '申请提交成功'];
    }
    
    /**
     * 审批申请
     */
    public static function approveApplication($taskId, $action, $comment = '')
    {
        $task = ApprovalTask::find($taskId);
        if (!$task) {
            return ['code' => 400, 'msg' => '审批任务不存在'];
        }
        
        // 权限检查
        if ($task->approver_id != session('user.id')) {
            return ['code' => 403, 'msg' => '无权限操作'];
        }
        
        if ($task->status != 1) {
            return ['code' => 400, 'msg' => '任务状态不正确'];
        }
        
        Db::startTrans();
        try {
            // 更新任务状态
            $task->action = $action;
            $task->comment = $comment;
            $task->action_time = date('Y-m-d H:i:s');
            $task->status = $action; // 1-通过，2-拒绝，3-撤回
            $task->save();
            
            // 获取申请信息
            $application = CertificateApplication::find($task->application_id);
            
            // 检查是否还有后续任务
            $remainingTasks = ApprovalTask::where('application_id', $task->application_id)
                                         ->where('step', '>', $task->step)
                                         ->where('status', 1)
                                         ->count();
            
            if ($action == 2) { // 拒绝
                $application->status = 5; // 已拒绝
                $application->complete_time = date('Y-m-d H:i:s');
            } elseif ($action == 3) { // 撤回
                $application->status = 6; // 已撤回
                $application->complete_time = date('Y-m-d H:i:s');
            } elseif ($remainingTasks == 0) { // 最后一步审批通过
                $application->status = 4; // 已通过
                $application->complete_time = date('Y-m-d H:i:s');
                
                // 创建证书
                self::createCertificateFromApplication($application);
            } else {
                $application->status = 3; // 审批中
                $application->current_step = $task->step + 1;
            }
            
            $application->save();
            
            Db::commit();
            return ['code' => 200, 'msg' => '审批操作成功'];
            
        } catch (\Exception $e) {
            Db::rollback();
            return ['code' => 400, 'msg' => '审批操作失败：' . $e->getMessage()];
        }
    }
    
    /**
     * 从申请创建证书
     */
    private static function createCertificateFromApplication($application)
    {
        $applyData = json_decode($application->apply_data, true);
        
        $certificate = new \app\model\Certificate;
        $certificate->certificate_name = $application->certificate_name;
        $certificate->certificate_no = self::generateCertificateNo();
        $certificate->certificate_type = $application->certificateType->type_code;
        $certificate->certificate_type_id = $application->certificate_type_id;
        $certificate->ship_id = $application->ship_id;
        $certificate->user_id = $application->applicant_id;
        $certificate->issue_date = $applyData['issue_date'] ?? null;
        $certificate->expire_date = $applyData['expire_date'] ?? null;
        $certificate->issue_authority = $applyData['issue_authority'] ?? '';
        $certificate->status = 1; // 有效
        $certificate->save();
    }
    
    /**
     * 生成申请编号
     */
    private static function generateApplicationNo()
    {
        return 'APP' . date('YmdHis') . rand(1000, 9999);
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

### 5. 创建申请控制器

创建`app/controller/Application.php`：
```php
<?php
namespace app\controller;

use app\service\ApplicationService;
use think\facade\View;

class Application extends BaseController
{
    /**
     * 申请列表
     */
    public function index()
    {
        if (request()->isAjax()) {
            $params = [
                'page' => input('get.page', 1),
                'limit' => input('get.limit', 10),
                'keyword' => input('get.keyword', ''),
                'status' => input('get.status', ''),
            ];
            
            $list = CertificateApplication::getApplicationList($params);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $params['page'],
                'limit' => $params['limit']
            ]);
        }
        
        return View::fetch('application/index');
    }
    
    /**
     * 创建申请
     */
    public function create()
    {
        if (request()->isPost()) {
            $data = input('post.');
            $data['applicant_id'] = session('user.id');
            
            $result = ApplicationService::createApplication($data);
            if ($result['code'] === 200) {
                return $this->success($result['msg']);
            } else {
                return $this->error($result['msg']);
            }
        }
        
        // 获取证书类型列表
        $certificateTypes = \app\model\CertificateType::getEnabledTypes();
        
        return View::fetch('application/create', [
            'certificateTypes' => $certificateTypes
        ]);
    }
    
    /**
     * 提交申请
     */
    public function submit($id)
    {
        $result = ApplicationService::submitApplication($id);
        if ($result['code'] === 200) {
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 申请详情
     */
    public function detail($id)
    {
        $application = CertificateApplication::with(['certificateType', 'ship', 'applicant', 'approvalTasks'])
                                         ->find($id);
        if (!$application) {
            return $this->error('申请不存在');
        }
        
        // 权限检查
        if (!AdminService::isAdmin() && $application->applicant_id != session('user.id')) {
            return $this->error('无权限访问');
        }
        
        // 解析JSON数据
        if ($application->apply_data) {
            $application->apply_data = json_decode($application->apply_data, true);
        }
        
        if ($application->attachment_files) {
            $application->attachment_files = json_decode($application->attachment_files, true);
        }
        
        return View::fetch('application/detail', ['application' => $application]);
    }
    
    /**
     * 我的申请
     */
    public function myApplications()
    {
        if (request()->isAjax()) {
            $params = [
                'page' => input('get.page', 1),
                'limit' => input('get.limit', 10),
                'keyword' => input('get.keyword', ''),
                'status' => input('get.status', ''),
                'applicant_id' => session('user.id'),
            ];
            
            $list = CertificateApplication::getApplicationList($params);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $params['page'],
                'limit' => $params['limit']
            ]);
        }
        
        return View::fetch('application/my_applications');
    }
}
```

### 6. 创建审批控制器

创建`app/controller/Approval.php`：
```php
<?php
namespace app\controller;

use app\service\ApplicationService;
use think\facade\View;

class Approval extends BaseController
{
    /**
     * 待审批任务
     */
    public function pendingTasks()
    {
        if (request()->isAjax()) {
            $page = input('get.page', 1);
            $limit = input('get.limit', 10);
            
            $list = \app\model\ApprovalTask::where('approver_id', session('user.id'))
                                           ->where('status', 1)
                                           ->with(['application', 'application.applicant'])
                                           ->order('create_time', 'asc')
                                           ->paginate(['list_rows' => $limit, 'page' => $page]);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $page,
                'limit' => $limit
            ]);
        }
        
        return View::fetch('approval/pending_tasks');
    }
    
    /**
     * 审批任务
     */
    public function approve()
    {
        $taskId = input('post.task_id');
        $action = input('post.action');
        $comment = input('post.comment', '');
        
        $result = ApplicationService::approveApplication($taskId, $action, $comment);
        if ($result['code'] === 200) {
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 审批历史
     */
    public function history()
    {
        if (request()->isAjax()) {
            $page = input('get.page', 1);
            $limit = input('get.limit', 10);
            
            $list = \app\model\ApprovalTask::where('approver_id', session('user.id'))
                                           ->where('status', '<>', 1)
                                           ->with(['application', 'application.applicant'])
                                           ->order('action_time', 'desc')
                                           ->paginate(['list_rows' => $limit, 'page' => $page]);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $page,
                'limit' => $limit
            ]);
        }
        
        return View::fetch('approval/history');
    }
}
```

### 7. 配置路由

在`route/app.php`中添加申请审批路由：
```php
// 申请路由
Route::group('application', function () {
    Route::get('index', 'Application/index');
    Route::get('create', 'Application/create');
    Route::post('create', 'Application/create');
    Route::get('detail/:id', 'Application/detail');
    Route::post('submit/:id', 'Application/submit');
    Route::get('myApplications', 'Application/myApplications');
})->middleware('auth');

// 审批路由
Route::group('approval', function () {
    Route::get('pendingTasks', 'Approval/pendingTasks');
    Route::post('approve', 'Approval/approve');
    Route::get('history', 'Approval/history');
})->middleware('auth');
```

## 交付物

1. 申请审批相关数据表结构
2. 申请模型
3. 审批流程模型
4. 申请服务类
5. 申请控制器
6. 审批控制器
7. 申请审批视图页面
8. 申请审批路由配置

## 验收标准

1. ✅ 申请可以正常创建和提交
2. ✅ 审批流程可以正常配置
3. ✅ 审批任务可以正常分配
4. ✅ 审批操作可以正常执行
5. ✅ 申请状态可以正常更新
6. ✅ 审批历史可以正常记录
7. ✅ 权限控制正常

---

完成此任务后，证书申请审批流程将完整实现，为系统提供完整的申请审批工作流。