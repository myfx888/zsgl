<?php
declare (strict_types = 1);

namespace app\model;

use think\Model;

/**
 * 船舶模型
 */
class Ship extends Model
{
    protected $name = 'ships';
    
    // 设置字段信息
    protected $schema = [
        'id'               => 'int',
        'ship_name'        => 'string',
        'ship_no'          => 'string',
        'ship_type'        => 'string',
        'owner_name'       => 'string',
        'owner_phone'      => 'string',
        'registration_date'=> 'date',
        'status'           => 'int',
        'create_time'      => 'datetime',
        'update_time'      => 'datetime',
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
        return $this->hasMany(Certificate::class, 'ship_id', 'id');
    }
    
    // 创建船舶
    public static function createShip($data)
    {
        // 检查船舶名称是否已存在
        if (self::where('ship_name', $data['ship_name'])->find()) {
            return ['code' => 400, 'msg' => '船舶名称已存在'];
        }
        
        // 检查船舶编号是否已存在
        if (!empty($data['ship_no']) && self::where('ship_no', $data['ship_no'])->find()) {
            return ['code' => 400, 'msg' => '船舶编号已存在'];
        }
        
        // 创建船舶
        $ship = new self;
        $ship->ship_name = $data['ship_name'];
        $ship->ship_no = $data['ship_no'] ?? '';
        $ship->ship_type = $data['ship_type'] ?? '';
        $ship->owner_name = $data['owner_name'] ?? '';
        $ship->owner_phone = $data['owner_phone'] ?? '';
        $ship->registration_date = $data['registration_date'] ?? null;
        $ship->status = $data['status'] ?? 1;
        
        if ($ship->save()) {
            return ['code' => 200, 'msg' => '船舶创建成功', 'data' => $ship];
        } else {
            return ['code' => 400, 'msg' => '船舶创建失败'];
        }
    }
    
    // 更新船舶
    public function updateShip($data)
    {
        // 检查船舶名称是否已被其他船舶使用
        if (!empty($data['ship_name']) && $data['ship_name'] != $this->ship_name) {
            $existShip = self::where('ship_name', $data['ship_name'])->find();
            if ($existShip) {
                return ['code' => 400, 'msg' => '船舶名称已存在'];
            }
        }
        
        // 检查船舶编号是否已被其他船舶使用
        if (!empty($data['ship_no']) && $data['ship_no'] != $this->ship_no) {
            $existShip = self::where('ship_no', $data['ship_no'])->find();
            if ($existShip) {
                return ['code' => 400, 'msg' => '船舶编号已存在'];
            }
        }
        
        // 更新船舶信息
        if (!empty($data['ship_name'])) {
            $this->ship_name = $data['ship_name'];
        }
        if (isset($data['ship_no'])) {
            $this->ship_no = $data['ship_no'];
        }
        if (isset($data['ship_type'])) {
            $this->ship_type = $data['ship_type'];
        }
        if (isset($data['owner_name'])) {
            $this->owner_name = $data['owner_name'];
        }
        if (isset($data['owner_phone'])) {
            $this->owner_phone = $data['owner_phone'];
        }
        if (isset($data['registration_date'])) {
            $this->registration_date = $data['registration_date'];
        }
        if (isset($data['status'])) {
            $this->status = $data['status'];
        }
        
        if ($this->save()) {
            return ['code' => 200, 'msg' => '船舶更新成功'];
        } else {
            return ['code' => 400, 'msg' => '船舶更新失败'];
        }
    }
    
    // 删除船舶
    public function deleteShip()
    {
        // 检查是否有关联的证书
        if ($this->certificates()->count() > 0) {
            return ['code' => 400, 'msg' => '该船舶下还有证书，不能删除'];
        }
        
        // 软删除，将状态设为禁用
        $this->status = 0;
        
        if ($this->save()) {
            return ['code' => 200, 'msg' => '船舶删除成功'];
        } else {
            return ['code' => 400, 'msg' => '船舶删除失败'];
        }
    }
    
    // 获取船舶列表
    public static function getShipList($params = [])
    {
        $where = [];
        
        // 船舶名称搜索
        if (!empty($params['ship_name'])) {
            $where[] = ['ship_name', 'like', "%{$params['ship_name']}%"];
        }
        
        // 船舶编号搜索
        if (!empty($params['ship_no'])) {
            $where[] = ['ship_no', 'like', "%{$params['ship_no']}%"];
        }
        
        // 船舶类型筛选
        if (!empty($params['ship_type'])) {
            $where[] = ['ship_type', '=', $params['ship_type']];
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
    
    // 根据ID获取船舶
    public static function getShipById($id)
    {
        return self::where('id', $id)->find();
    }
    
    // 获取所有船舶（用于下拉选择）
    public static function getAllShips()
    {
        return self::where('status', 1)
                   ->order('ship_name', 'asc')
                   ->select();
    }
    
    // 根据名称获取船舶
    public static function getShipByName($name)
    {
        return self::where('ship_name', $name)->find();
    }
    
    // 根据编号获取船舶
    public static function getShipByNo($no)
    {
        return self::where('ship_no', $no)->find();
    }
    
    // 获取船舶类型列表
    public static function getShipTypes()
    {
        return self::distinct()
                   ->where('status', 1)
                   ->where('ship_type', '<>', '')
                   ->column('ship_type');
    }
}