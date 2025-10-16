<?php
declare (strict_types = 1);

namespace app\model;

use think\Model;
use think\facade\Db;

/**
 * 证书模型
 */
class Certificate extends Model
{
    protected $name = 'certificates';
    
    // 设置字段信息
    protected $schema = [
        'id'                  => 'int',
        'certificate_name'    => 'string',
        'certificate_no'      => 'string',
        'certificate_type'    => 'string',
        'certificate_type_id' => 'int',
        'ship_id'             => 'int',
        'issue_date'          => 'date',
        'expire_date'         => 'date',
        'issue_authority'     => 'string',
        'certificate_file'    => 'string',
        'user_id'             => 'int',
        'status'              => 'int',
        'remarks'             => 'string',
        'create_time'         => 'datetime',
        'update_time'         => 'datetime',
    ];
    
    // 自动写入时间戳
    protected $autoWriteTimestamp = true;
    
    // 追加属性
    protected $append = [
        'status_text',
        'days_until_expiry',
        'is_expired',
        'is_expiring_soon'
    ];
    
    // 关联用户
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
    
    // 关联船舶
    public function ship()
    {
        return $this->belongsTo(Ship::class, 'ship_id', 'id');
    }
    
    // 关联证书类型
    public function certificateType()
    {
        return $this->belongsTo(CertificateType::class, 'certificate_type_id', 'id');
    }
    
    // 状态获取器
    public function getStatusTextAttr($value, $data)
    {
        $status = [1 => '有效', 2 => '已过期', 3 => '已归档'];
        return $status[$data['status']] ?? '未知';
    }
    
    // 距离到期天数获取器
    public function getDaysUntilExpiryAttr($value, $data)
    {
        if (empty($data['expire_date'])) {
            return null;
        }
        
        $expireDate = new \DateTime($data['expire_date']);
        $today = new \DateTime();
        $interval = $today->diff($expireDate);
        
        return $interval->days;
    }
    
    // 是否已过期获取器
    public function getIsExpiredAttr($value, $data)
    {
        if (empty($data['expire_date'])) {
            return false;
        }
        
        return strtotime($data['expire_date']) < time();
    }
    
    // 是否即将到期获取器
    public function getIsExpiringSoonAttr($value, $data)
    {
        if (empty($data['expire_date'])) {
            return false;
        }
        
        $daysUntil = $this->getDaysUntilExpiryAttr($value, $data);
        return $daysUntil !== null && $daysUntil <= 30 && $daysUntil >= 0;
    }
    
    // 创建证书
    public static function createCertificate($data)
    {
        // 检查证书编号是否已存在
        if (self::where('certificate_no', $data['certificate_no'])->find()) {
            return ['code' => 400, 'msg' => '证书编号已存在'];
        }
        
        // 创建证书
        $certificate = new self;
        $certificate->certificate_name = $data['certificate_name'];
        $certificate->certificate_no = $data['certificate_no'];
        $certificate->certificate_type = $data['certificate_type'];
        $certificate->certificate_type_id = $data['certificate_type_id'] ?? null;
        $certificate->ship_id = $data['ship_id'] ?? null;
        $certificate->issue_date = $data['issue_date'] ?? null;
        $certificate->expire_date = $data['expire_date'] ?? null;
        $certificate->issue_authority = $data['issue_authority'] ?? '';
        $certificate->certificate_file = $data['certificate_file'] ?? '';
        $certificate->user_id = $data['user_id'];
        $certificate->status = $data['status'] ?? 1;
        $certificate->remarks = $data['remarks'] ?? '';
        
        if ($certificate->save()) {
            return ['code' => 200, 'msg' => '证书创建成功', 'data' => $certificate];
        } else {
            return ['code' => 400, 'msg' => '证书创建失败'];
        }
    }
    
    // 更新证书
    public function updateCertificate($data)
    {
        // 检查证书编号是否已被其他证书使用
        if (!empty($data['certificate_no']) && $data['certificate_no'] != $this->certificate_no) {
            $existCertificate = self::where('certificate_no', $data['certificate_no'])->find();
            if ($existCertificate) {
                return ['code' => 400, 'msg' => '证书编号已存在'];
            }
        }
        
        // 更新证书信息
        if (!empty($data['certificate_name'])) {
            $this->certificate_name = $data['certificate_name'];
        }
        if (!empty($data['certificate_no'])) {
            $this->certificate_no = $data['certificate_no'];
        }
        if (!empty($data['certificate_type'])) {
            $this->certificate_type = $data['certificate_type'];
        }
        if (isset($data['certificate_type_id'])) {
            $this->certificate_type_id = $data['certificate_type_id'];
        }
        if (isset($data['ship_id'])) {
            $this->ship_id = $data['ship_id'];
        }
        if (isset($data['issue_date'])) {
            $this->issue_date = $data['issue_date'];
        }
        if (isset($data['expire_date'])) {
            $this->expire_date = $data['expire_date'];
        }
        if (isset($data['issue_authority'])) {
            $this->issue_authority = $data['issue_authority'];
        }
        if (isset($data['certificate_file'])) {
            $this->certificate_file = $data['certificate_file'];
        }
        if (isset($data['status'])) {
            $this->status = $data['status'];
        }
        if (isset($data['remarks'])) {
            $this->remarks = $data['remarks'];
        }
        
        if ($this->save()) {
            return ['code' => 200, 'msg' => '证书更新成功'];
        } else {
            return ['code' => 400, 'msg' => '证书更新失败'];
        }
    }
    
    // 删除证书
    public function deleteCertificate()
    {
        // 软删除，将状态设为已归档
        $this->status = 3;
        
        if ($this->save()) {
            return ['code' => 200, 'msg' => '证书删除成功'];
        } else {
            return ['code' => 400, 'msg' => '证书删除失败'];
        }
    }
    
    // 获取证书列表
    public static function getCertificateList($params = [])
    {
        $where = [];
        
        // 权限控制：普通用户只能查看自己的证书
        if (!\app\service\AdminService::isAdmin()) {
            $where[] = ['user_id', '=', session('user.id')];
        }
        
        // 证书名称搜索
        if (!empty($params['keyword'])) {
            $where[] = ['certificate_name|certificate_no', 'like', "%{$params['keyword']}%"];
        }
        
        // 证书类型筛选
        if (!empty($params['certificate_type'])) {
            $where[] = ['certificate_type', '=', $params['certificate_type']];
        }
        
        // 状态筛选
        if (isset($params['status']) && $params['status'] !== '') {
            $where[] = ['status', '=', $params['status']];
        }
        
        // 即将到期
        if (!empty($params['expiring_soon'])) {
            $where[] = ['expire_date', '<=', date('Y-m-d', strtotime('+30 days'))];
            $where[] = ['expire_date', '>=', date('Y-m-d')];
            $where[] = ['status', '=', 1];
        }
        
        // 已过期
        if (!empty($params['expired'])) {
            $where[] = ['expire_date', '<', date('Y-m-d')];
            $where[] = ['status', '=', 1];
        }
        
        // 船舶筛选
        if (!empty($params['ship_id'])) {
            $where[] = ['ship_id', '=', $params['ship_id']];
        }
        
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        
        return self::where($where)
                   ->with(['user', 'ship'])
                   ->order('create_time', 'desc')
                   ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
    
    // 根据ID获取证书
    public static function getCertificateById($id)
    {
        $where = [['id', '=', $id]];
        
        // 权限控制：普通用户只能查看自己的证书
        if (!\app\service\AdminService::isAdmin()) {
            $where[] = ['user_id', '=', session('user.id')];
        }
        
        return self::where($where)
                   ->with(['user', 'ship'])
                   ->find();
    }
    
    // 更新过期证书状态
    public static function updateExpiredCertificates()
    {
        return self::where('expire_date', '<', date('Y-m-d'))
                   ->where('status', 1)
                   ->update(['status' => 2]);
    }
    
    // 获取即将到期的证书
    public static function getExpiringCertificates($days = 30)
    {
        $where = [
            ['expire_date', '<=', date('Y-m-d', strtotime('+' . $days . ' days'))],
            ['expire_date', '>=', date('Y-m-d')],
            ['status', '=', 1]
        ];
        
        // 权限控制：普通用户只能查看自己的证书
        if (!\app\service\AdminService::isAdmin()) {
            $where[] = ['user_id', '=', session('user.id')];
        }
        
        return self::where($where)
                   ->with(['user', 'ship'])
                   ->order('expire_date', 'asc')
                   ->select();
    }
    
    // 获取已过期的证书
    public static function getExpiredCertificates()
    {
        $where = [
            ['expire_date', '<', date('Y-m-d')],
            ['status', '=', 1]
        ];
        
        // 权限控制：普通用户只能查看自己的证书
        if (!\app\service\AdminService::isAdmin()) {
            $where[] = ['user_id', '=', session('user.id')];
        }
        
        return self::where($where)
                   ->with(['user', 'ship'])
                   ->order('expire_date', 'desc')
                   ->select();
    }
    
    // 获取证书统计信息
    public static function getCertificateStats()
    {
        $where = [];
        
        // 权限控制：普通用户只能查看自己的证书统计
        if (!\app\service\AdminService::isAdmin()) {
            $where[] = ['user_id', '=', session('user.id')];
        }
        
        $stats = [
            'total' => self::where($where)->count(),
            'valid' => self::where($where)->where('status', 1)->count(),
            'expired' => self::where($where)->where('status', 2)->count(),
            'archived' => self::where($where)->where('status', 3)->count(),
            'expiring_soon' => self::where($where)
                                ->where('expire_date', '<=', date('Y-m-d', strtotime('+30 days')))
                                ->where('expire_date', '>=', date('Y-m-d'))
                                ->where('status', 1)
                                ->count(),
        ];
        
        return $stats;
    }
}