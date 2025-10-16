<?php
declare (strict_types = 1);

namespace app\model;

use think\Model;

/**
 * 证书类型模型
 */
class CertificateType extends Model
{
    protected $name = 'certificate_types';
    
    // 设置字段信息
    protected $schema = [
        'id'          => 'int',
        'type_name'   => 'string',
        'type_code'   => 'string',
        'description' => 'string',
        'sort_order'  => 'int',
        'status'      => 'int',
        'create_time' => 'datetime',
        'update_time' => 'datetime',
    ];
    
    // 自动写入时间戳
    protected $autoWriteTimestamp = true;
    
    // 追加属性
    protected $append = [
        'status_text'
    ];
    
    // 状态获取器
    public function getStatusTextAttr($value, $data)
    {
        $status = [0 => '禁用', 1 => '正常'];
        return $status[$data['status']] ?? '未知';
    }
    
    // 关联证书
    public function certificates()
    {
        return $this->hasMany(Certificate::class, 'certificate_type_id', 'id');
    }
    
    // 创建证书类型
    public static function createCertificateType($data)
    {
        // 检查类型名称是否已存在
        if (self::where('type_name', $data['type_name'])->find()) {
            return ['code' => 400, 'msg' => '类型名称已存在'];
        }
        
        // 检查类型代码是否已存在
        if (!empty($data['type_code']) && self::where('type_code', $data['type_code'])->find()) {
            return ['code' => 400, 'msg' => '类型代码已存在'];
        }
        
        // 创建证书类型
        $certificateType = new self;
        $certificateType->type_name = $data['type_name'];
        $certificateType->type_code = $data['type_code'] ?? '';
        $certificateType->description = $data['description'] ?? '';
        $certificateType->sort_order = $data['sort_order'] ?? 0;
        $certificateType->status = $data['status'] ?? 1;
        
        if ($certificateType->save()) {
            return ['code' => 200, 'msg' => '证书类型创建成功', 'data' => $certificateType];
        } else {
            return ['code' => 400, 'msg' => '证书类型创建失败'];
        }
    }
    
    // 更新证书类型
    public function updateCertificateType($data)
    {
        // 检查类型名称是否已被其他类型使用
        if (!empty($data['type_name']) && $data['type_name'] != $this->type_name) {
            $existType = self::where('type_name', $data['type_name'])->find();
            if ($existType) {
                return ['code' => 400, 'msg' => '类型名称已存在'];
            }
        }
        
        // 检查类型代码是否已被其他类型使用
        if (!empty($data['type_code']) && $data['type_code'] != $this->type_code) {
            $existType = self::where('type_code', $data['type_code'])->find();
            if ($existType) {
                return ['code' => 400, 'msg' => '类型代码已存在'];
            }
        }
        
        // 更新证书类型信息
        if (!empty($data['type_name'])) {
            $this->type_name = $data['type_name'];
        }
        if (isset($data['type_code'])) {
            $this->type_code = $data['type_code'];
        }
        if (isset($data['description'])) {
            $this->description = $data['description'];
        }
        if (isset($data['sort_order'])) {
            $this->sort_order = $data['sort_order'];
        }
        if (isset($data['status'])) {
            $this->status = $data['status'];
        }
        
        if ($this->save()) {
            return ['code' => 200, 'msg' => '证书类型更新成功'];
        } else {
            return ['code' => 400, 'msg' => '证书类型更新失败'];
        }
    }
    
    // 删除证书类型
    public function deleteCertificateType()
    {
        // 检查是否有关联的证书
        if ($this->certificates()->count() > 0) {
            return ['code' => 400, 'msg' => '该类型下还有证书，不能删除'];
        }
        
        // 软删除，将状态设为禁用
        $this->status = 0;
        
        if ($this->save()) {
            return ['code' => 200, 'msg' => '证书类型删除成功'];
        } else {
            return ['code' => 400, 'msg' => '证书类型删除失败'];
        }
    }
    
    // 获取证书类型列表
    public static function getCertificateTypeList($params = [])
    {
        $where = [];
        
        // 类型名称搜索
        if (!empty($params['type_name'])) {
            $where[] = ['type_name', 'like', "%{$params['type_name']}%"];
        }
        
        // 类型代码搜索
        if (!empty($params['type_code'])) {
            $where[] = ['type_code', 'like', "%{$params['type_code']}%"];
        }
        
        // 状态筛选
        if (isset($params['status']) && $params['status'] !== '') {
            $where[] = ['status', '=', $params['status']];
        }
        
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        
        return self::where($where)
                   ->order('sort_order', 'asc')
                   ->order('create_time', 'desc')
                   ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
    
    // 根据ID获取证书类型
    public static function getCertificateTypeById($id)
    {
        return self::where('id', $id)->find();
    }
    
    // 获取所有证书类型（用于下拉选择）
    public static function getAllCertificateTypes()
    {
        return self::where('status', 1)
                   ->order('sort_order', 'asc')
                   ->order('type_name', 'asc')
                   ->select();
    }
    
    // 根据名称获取证书类型
    public static function getCertificateTypeByName($name)
    {
        return self::where('type_name', $name)->find();
    }
    
    // 根据代码获取证书类型
    public static function getCertificateTypeByCode($code)
    {
        return self::where('type_code', $code)->find();
    }
    
    // 获取证书类型名称列表
    public static function getCertificateTypeNames()
    {
        return self::where('status', 1)
                   ->order('sort_order', 'asc')
                   ->order('type_name', 'asc')
                   ->column('type_name');
    }
}