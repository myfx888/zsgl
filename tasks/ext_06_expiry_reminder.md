# EXT-06: 到期提醒系统

## 任务概述

实现证书到期提醒系统，包括自动检测到期证书、发送提醒通知、提醒历史记录等功能，确保证书及时续期。

## 前置条件

- 已完成所有MVP任务
- 已完成EXT-01到EXT-05扩展任务

## 具体步骤

### 1. 创建提醒数据表

```sql
-- 提醒记录表
CREATE TABLE `expiry_reminders` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '提醒ID',
  `certificate_id` int(11) NOT NULL COMMENT '证书ID',
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `reminder_type` tinyint(1) NOT NULL COMMENT '提醒类型：1-邮件，2-短信，3-系统消息',
  `reminder_days` int(11) NOT NULL COMMENT '提前提醒天数',
  `expire_date` date NOT NULL COMMENT '到期日期',
  `send_time` datetime DEFAULT NULL COMMENT '发送时间',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-待发送，2-已发送，3-发送失败',
  `error_message` text COMMENT '错误信息',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_certificate_id` (`certificate_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_reminders_certificate_id` FOREIGN KEY (`certificate_id`) REFERENCES `certificates` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='提醒记录表';
```

### 2. 创建提醒服务类

创建`app/service/ReminderService.php`：
```php
<?php
namespace app\service;

use app\model\Certificate;
use think\facade\Db;
use think\facade\Log;

class ReminderService
{
    /**
     * 检查即将到期的证书
     */
    public static function checkExpiringCertificates($days = 30)
    {
        $where = [
            ['expire_date', '<=', date('Y-m-d', strtotime("+{$days} days"))],
            ['expire_date', '>=', date('Y-m-d')],
            ['status', '=', 1]
        ];
        
        $certificates = Certificate::where($where)
                                  ->with(['user'])
                                  ->select();
        
        foreach ($certificates as $certificate) {
            // 检查是否已发送提醒
            $exists = Db::name('expiry_reminders')
                        ->where('certificate_id', $certificate->id)
                        ->where('reminder_days', $days)
                        ->where('status', 2)
                        ->find();
            
            if (!$exists) {
                // 创建提醒记录
                $reminder = [
                    'certificate_id' => $certificate->id,
                    'user_id' => $certificate->user_id,
                    'reminder_type' => 3, // 系统消息
                    'reminder_days' => $days,
                    'expire_date' => $certificate->expire_date,
                    'status' => 1
                ];
                
                Db::name('expiry_reminders')->insert($reminder);
                
                // 发送提醒
                self::sendReminder($certificate->id, $days);
            }
        }
    }
    
    /**
     * 发送提醒
     */
    public static function sendReminder($certificateId, $days)
    {
        $certificate = Certificate::with(['user'])->find($certificateId);
        if (!$certificate) {
            return false;
        }
        
        try {
            // 发送系统消息
            $message = [
                'user_id' => $certificate->user_id,
                'title' => '证书到期提醒',
                'content' => "您的证书《{$certificate->certificate_name}》将在{$days}天后到期，到期日期：{$certificate->expire_date}，请及时办理续期手续。",
                'type' => 'reminder',
                'create_time' => date('Y-m-d H:i:s')
            ];
            
            Db::name('messages')->insert($message);
            
            // 更新提醒状态
            Db::name('expiry_reminders')
              ->where('certificate_id', $certificateId)
              ->where('reminder_days', $days)
              ->update([
                  'status' => 2,
                  'send_time' => date('Y-m-d H:i:s')
              ]);
            
            return true;
            
        } catch (\Exception $e) {
            Log::error('发送提醒失败：' . $e->getMessage());
            
            // 更新提醒状态为失败
            Db::name('expiry_reminders')
              ->where('certificate_id', $certificateId)
              ->where('reminder_days', $days)
              ->update([
                  'status' => 3,
                  'error_message' => $e->getMessage()
              ]);
            
            return false;
        }
    }
    
    /**
     * 获取提醒历史
     */
    public static function getReminderHistory($userId = null, $page = 1, $limit = 10)
    {
        $where = [];
        
        if ($userId) {
            $where[] = ['r.user_id', '=', $userId];
        }
        
        return Db::name('expiry_reminders')
                  ->alias('r')
                  ->join('certificates c', 'r.certificate_id = c.id')
                  ->join('users u', 'r.user_id = u.id')
                  ->field('r.*, c.certificate_name, c.expire_date, u.real_name')
                  ->where($where)
                  ->order('r.create_time', 'desc')
                  ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
}
```

### 3. 创建定时任务

创建`app/command/CheckExpiry.php`：
```php
<?php
namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use app\service\ReminderService;

class CheckExpiry extends Command
{
    protected function configure()
    {
        $this->setName('check:expiry')
             ->setDescription('检查即将到期的证书');
    }
    
    protected function execute(Input $input, Output $output)
    {
        $output->writeln('开始检查即将到期的证书...');
        
        // 检查30天内到期的证书
        ReminderService::checkExpiringCertificates(30);
        
        // 检查15天内到期的证书
        ReminderService::checkExpiringCertificates(15);
        
        // 检查7天内到期的证书
        ReminderService::checkExpiringCertificates(7);
        
        // 检查1天内到期的证书
        ReminderService::checkExpiringCertificates(1);
        
        $output->writeln('检查完成');
    }
}
```

### 4. 创建提醒控制器

创建`app/controller/Reminder.php`：
```php
<?php
namespace app\controller;

use app\service\ReminderService;
use think\facade\View;

class Reminder extends BaseController
{
    /**
     * 提醒历史
     */
    public function history()
    {
        if (request()->isAjax()) {
            $page = input('get.page', 1);
            $limit = input('get.limit', 10);
            $userId = session('user.role') == 'admin' ? null : session('user.id');
            
            $list = ReminderService::getReminderHistory($userId, $page, $limit);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $page,
                'limit' => $limit
            ]);
        }
        
        return View::fetch('reminder/history');
    }
    
    /**
     * 即将到期证书
     */
    public function expiring()
    {
        $days = input('get.days', 30);
        
        $where = [
            ['c.expire_date', '<=', date('Y-m-d', strtotime("+{$days} days"))],
            ['c.expire_date', '>=', date('Y-m-d')],
            ['c.status', '=', 1]
        ];
        
        if (session('user.role') != 'admin') {
            $where[] = ['c.user_id', '=', session('user.id')];
        }
        
        $certificates = \think\facade\Db::name('certificates')
                          ->alias('c')
                          ->join('users u', 'c.user_id = u.id')
                          ->field('c.*, u.real_name')
                          ->where($where)
                          ->order('c.expire_date', 'asc')
                          ->select();
        
        return View::fetch('reminder/expiring', [
            'certificates' => $certificates,
            'days' => $days
        ]);
    }
}
```

### 5. 配置路由和定时任务

在`route/app.php`中添加提醒路由：
```php
Route::group('reminder', function () {
    Route::get('history', 'Reminder/history');
    Route::get('expiring', 'Reminder/expiring');
})->middleware('auth');
```

在`console.php`中注册命令：
```php
return [
    'commands' => [
        'check:expiry' => 'app\command\CheckExpiry',
    ],
];
```

### 6. 配置系统定时任务

在`crontab`中添加：
```bash
# 每天凌晨1点检查即将到期的证书
0 1 * * * php /path/to/your/project/think check:expiry
```

## 交付物

1. 提醒数据表结构
2. 提醒服务类
3. 定时任务命令
4. 提醒控制器
5. 提醒视图页面
6. 路由和定时任务配置

## 验收标准

1. ✅ 自动检测到期证书功能正常
2. ✅ 提醒通知发送功能正常
3. ✅ 提醒历史记录功能正常
4. ✅ 定时任务执行正常
5. ✅ 权限控制正常

---

完成此任务后，到期提醒系统将完整实现，为系统提供自动化的证书到期提醒功能。