# EXT-02: 证书类型管理模块

## 任务概述

实现证书类型管理模块，包括证书类型的增删改查、模板管理、有效期设置等功能，为证书管理提供类型基础数据支持。

## 前置条件

- 已完成所有MVP任务
- 已完成EXT-01：船舶信息管理模块

## 具体步骤

### 1. 创建证书类型数据表

```sql
-- 证书类型表
CREATE TABLE `certificate_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '证书类型ID',
  `type_name` varchar(100) NOT NULL COMMENT '证书类型名称',
  `type_code` varchar(50) NOT NULL COMMENT '证书类型编码',
  `category` tinyint(1) NOT NULL DEFAULT '1' COMMENT '分类：1-船舶证书，2-船员证书',
  `description` text COMMENT '类型描述',
  `valid_period` int(11) NOT NULL DEFAULT '0' COMMENT '有效期（月），0表示永久',
  `reminder_days` int(11) NOT NULL DEFAULT '30' COMMENT '到期提醒天数',
  `required_fields` text COMMENT '必填字段（JSON格式）',
  `template_file` varchar(255) DEFAULT NULL COMMENT '模板文件路径',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-启用，0-禁用',
  `sort_order` int(11) NOT NULL DEFAULT '0' COMMENT '排序',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_type_code` (`type_code`),
  KEY `idx_category` (`category`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='证书类型表';
```

### 2. 创建证书类型模型

创建`app/model/CertificateType.php`：
```php
<?php
namespace app\model;

use think\Model;

class CertificateType extends Model
{
    protected $name = 'certificate_types';
    
    // 关联证书
    public function certificates()
    {
        return $this->hasMany(Certificate::class, 'certificate_type_id');
    }
    
    // 获取证书类型列表
    public static function getTypeList($params = [])
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $category = $params['category'] ?? '';
        $status = $params['status'] ?? '';
        
        $where = [];
        
        if ($category) {
            $where[] = ['category', '=', $category];
        }
        
        if ($status !== '') {
            $where[] = ['status', '=', $status];
        }
        
        return self::where($where)
                   ->order('sort_order', 'asc')
                   ->order('create_time', 'desc')
                   ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
    
    // 获取启用的证书类型列表
    public static function getEnabledTypes($category = '')
    {
        $where = [['status', '=', 1]];
        
        if ($category) {
            $where[] = ['category', '=', $category];
        }
        
        return self::where($where)
                   ->order('sort_order', 'asc')
                   ->select();
    }
}
```

### 3. 创建证书类型服务类

创建`app/service/CertificateTypeService.php`：
```php
<?php
namespace app\service;

use app\model\CertificateType;
use think\facade\Db;

class CertificateTypeService
{
    /**
     * 获取证书类型列表
     */
    public static function getTypeList($params = [])
    {
        return CertificateType::getTypeList($params);
    }
    
    /**
     * 获取证书类型详情
     */
    public static function getTypeDetail($id)
    {
        $type = CertificateType::find($id);
        if (!$type) {
            return ['code' => 400, 'msg' => '证书类型不存在'];
        }
        
        return ['code' => 200, 'msg' => '获取成功', 'data' => $type->toArray()];
    }
    
    /**
     * 创建证书类型
     */
    public static function createType($data)
    {
        // 验证数据
        $validate = [
            'type_name' => 'require|max:100',
            'type_code' => 'require|max:50|unique:certificate_types',
            'category' => 'require|in:1,2',
            'valid_period' => 'integer|min:0',
            'reminder_days' => 'integer|min:0',
        ];
        
        $message = [
            'type_name.require' => '证书类型名称不能为空',
            'type_name.max' => '证书类型名称不能超过100个字符',
            'type_code.require' => '证书类型编码不能为空',
            'type_code.max' => '证书类型编码不能超过50个字符',
            'type_code.unique' => '证书类型编码已存在',
            'category.require' => '分类不能为空',
            'category.in' => '分类值不正确',
            'valid_period.integer' => '有效期必须为整数',
            'valid_period.min' => '有效期不能小于0',
            'reminder_days.integer' => '提醒天数必须为整数',
            'reminder_days.min' => '提醒天数不能小于0',
        ];
        
        try {
            validate($data, $validate, $message);
        } catch (\think\exception\ValidateException $e) {
            return ['code' => 400, 'msg' => $e->getMessage()];
        }
        
        // 处理必填字段
        if (isset($data['required_fields']) && is_array($data['required_fields'])) {
            $data['required_fields'] = json_encode($data['required_fields']);
        }
        
        // 创建证书类型
        $type = new CertificateType;
        $type->save($data);
        
        return ['code' => 200, 'msg' => '证书类型创建成功', 'data' => $type->toArray()];
    }
    
    /**
     * 更新证书类型
     */
    public static function updateType($id, $data)
    {
        $type = CertificateType::find($id);
        if (!$type) {
            return ['code' => 400, 'msg' => '证书类型不存在'];
        }
        
        // 验证数据
        $validate = [
            'type_name' => 'max:100',
            'type_code' => 'max:50|unique:certificate_types,type_code,' . $id,
            'category' => 'in:1,2',
            'valid_period' => 'integer|min:0',
            'reminder_days' => 'integer|min:0',
        ];
        
        // 处理必填字段
        if (isset($data['required_fields']) && is_array($data['required_fields'])) {
            $data['required_fields'] = json_encode($data['required_fields']);
        }
        
        // 更新证书类型
        $type->save($data);
        
        return ['code' => 200, 'msg' => '证书类型更新成功', 'data' => $type->toArray()];
    }
    
    /**
     * 删除证书类型
     */
    public static function deleteType($id)
    {
        $type = CertificateType::find($id);
        if (!$type) {
            return ['code' => 400, 'msg' => '证书类型不存在'];
        }
        
        // 检查是否有关联的证书
        $certificateCount = Db::name('certificates')
                              ->where('certificate_type', $type->type_code)
                              ->count();
        
        if ($certificateCount > 0) {
            return ['code' => 400, 'msg' => '该类型下还有证书，无法删除'];
        }
        
        $type->delete();
        
        return ['code' => 200, 'msg' => '证书类型删除成功'];
    }
    
    /**
     * 获取证书类型选项
     */
    public static function getTypeOptions($category = '')
    {
        $types = CertificateType::getEnabledTypes($category);
        
        $options = [];
        foreach ($types as $type) {
            $options[] = [
                'value' => $type->type_code,
                'label' => $type->type_name,
                'valid_period' => $type->valid_period,
                'required_fields' => $type->required_fields ? json_decode($type->required_fields, true) : []
            ];
        }
        
        return $options;
    }
}
```

### 4. 创建证书类型控制器

创建`app/controller/CertificateType.php`：
```php
<?php
namespace app\controller;

use app\service\CertificateTypeService;
use think\facade\View;

class CertificateType extends BaseController
{
    /**
     * 证书类型列表
     */
    public function index()
    {
        if (request()->isAjax()) {
            $params = [
                'page' => input('get.page', 1),
                'limit' => input('get.limit', 10),
                'category' => input('get.category', ''),
                'status' => input('get.status', ''),
            ];
            
            $list = CertificateTypeService::getTypeList($params);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $params['page'],
                'limit' => $params['limit']
            ]);
        }
        
        return View::fetch('certificate_type/index');
    }
    
    /**
     * 添加证书类型
     */
    public function add()
    {
        if (request()->isPost()) {
            $data = input('post.');
            
            $result = CertificateTypeService::createType($data);
            if ($result['code'] === 200) {
                return $this->success($result['msg']);
            } else {
                return $this->error($result['msg']);
            }
        }
        
        return View::fetch('certificate_type/add');
    }
    
    /**
     * 编辑证书类型
     */
    public function edit($id)
    {
        if (request()->isPost()) {
            $data = input('post.');
            
            $result = CertificateTypeService::updateType($id, $data);
            if ($result['code'] === 200) {
                return $this->success($result['msg']);
            } else {
                return $this->error($result['msg']);
            }
        }
        
        $result = CertificateTypeService::getTypeDetail($id);
        if ($result['code'] !== 200) {
            return $this->error($result['msg']);
        }
        
        // 解析必填字段
        if ($result['data']['required_fields']) {
            $result['data']['required_fields'] = json_decode($result['data']['required_fields'], true);
        }
        
        return View::fetch('certificate_type/edit', ['type' => $result['data']]);
    }
    
    /**
     * 删除证书类型
     */
    public function delete($id)
    {
        $result = CertificateTypeService::deleteType($id);
        if ($result['code'] === 200) {
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 获取证书类型选项（API）
     */
    public function getOptions()
    {
        $category = input('get.category', '');
        $options = CertificateTypeService::getTypeOptions($category);
        
        return $this->success('获取成功', $options);
    }
}
```

### 5. 创建证书类型视图

创建`app/view/certificate_type/index.html`：
```html
{extend name="layout"}

{block name="content"}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>证书类型管理</h4>
    <a href="/certificateType/add" class="btn btn-primary">添加证书类型</a>
</div>

<!-- 搜索筛选 -->
<div class="card mb-4">
    <div class="card-body">
        <form id="searchForm" class="row g-3">
            <div class="col-md-3">
                <input type="text" class="form-control" name="keyword" placeholder="搜索类型名称、编码">
            </div>
            <div class="col-md-2">
                <select class="form-select" name="category">
                    <option value="">所有分类</option>
                    <option value="1">船舶证书</option>
                    <option value="2">船员证书</option>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">所有状态</option>
                    <option value="1">启用</option>
                    <option value="0">禁用</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary">搜索</button>
            </div>
        </form>
    </div>
</div>

<!-- 证书类型列表 -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>类型名称</th>
                        <th>类型编码</th>
                        <th>分类</th>
                        <th>有效期</th>
                        <th>提醒天数</th>
                        <th>状态</th>
                        <th>排序</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody id="typeList">
                    <!-- 数据将通过JavaScript加载 -->
                </tbody>
            </table>
        </div>
    </div>
</div>
{/block}

{block name="script"}
<script>
function loadTypeList(page = 1) {
    const formData = new FormData(document.getElementById('searchForm'));
    const params = new URLSearchParams(formData);
    params.set('page', page);
    params.set('limit', 10);
    
    fetch('/certificateType/index?' + params.toString(), {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.code === 200) {
            renderTypeList(data.data.list);
        }
    });
}

function renderTypeList(list) {
    const tbody = document.getElementById('typeList');
    tbody.innerHTML = '';
    
    list.forEach(item => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${item.type_name}</td>
            <td>${item.type_code}</td>
            <td>
                <span class="badge ${item.category == 1 ? 'bg-primary' : 'bg-success'}">
                    ${item.category == 1 ? '船舶证书' : '船员证书'}
                </span>
            </td>
            <td>${item.valid_period == 0 ? '永久' : item.valid_period + '个月'}</td>
            <td>${item.reminder_days}天</td>
            <td>
                <span class="badge ${item.status == 1 ? 'bg-success' : 'bg-danger'}">
                    ${item.status == 1 ? '启用' : '禁用'}
                </span>
            </td>
            <td>${item.sort_order}</td>
            <td>
                <a href="/certificateType/edit/${item.id}" class="btn btn-sm btn-outline-primary">编辑</a>
                <button onclick="deleteType(${item.id})" class="btn btn-sm btn-outline-danger">删除</button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function deleteType(id) {
    if (confirm('确定要删除这个证书类型吗？')) {
        fetch(`/certificateType/delete/${id}`, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.code === 200) {
                alert(data.message);
                loadTypeList();
            } else {
                alert(data.message);
            }
        });
    }
}

// 页面加载时获取数据
document.addEventListener('DOMContentLoaded', function() {
    loadTypeList();
});
</script>
{/block}
```

### 6. 配置路由

在`route/app.php`中添加证书类型路由：
```php
Route::group('certificateType', function () {
    Route::get('index', 'CertificateType/index');
    Route::get('add', 'CertificateType/add');
    Route::post('add', 'CertificateType/add');
    Route::get('edit/:id', 'CertificateType/edit');
    Route::post('edit/:id', 'CertificateType/edit');
    Route::delete('delete/:id', 'CertificateType/delete');
    Route::get('getOptions', 'CertificateType/getOptions');
})->middleware('auth')->middleware('admin');
```

### 7. 更新证书表结构

```sql
-- 为证书表添加证书类型ID字段
ALTER TABLE `certificates` ADD COLUMN `certificate_type_id` int(11) DEFAULT NULL COMMENT '证书类型ID' AFTER `certificate_type`;

-- 添加外键约束
ALTER TABLE `certificates` ADD CONSTRAINT `fk_certificates_type_id` 
FOREIGN KEY (`certificate_type_id`) REFERENCES `certificate_types` (`id`) ON DELETE SET NULL;

-- 更新现有数据
UPDATE `certificates` c 
SET `certificate_type_id` = (SELECT `id` FROM `certificate_types` t WHERE t.`type_code` = c.`certificate_type`)
WHERE `certificate_type_id` IS NULL;
```

## 交付物

1. 证书类型数据表结构
2. 证书类型模型
3. 证书类型服务类
4. 证书类型控制器
5. 证书类型视图页面
6. 证书类型路由配置
7. 更新的证书表结构

## 验收标准

1. ✅ 证书类型可以正常增删改查
2. ✅ 证书类型分类功能正常
3. ✅ 证书类型与证书可以正常关联
4. ✅ 证书类型选项API正常工作
5. ✅ 权限控制正常

---

完成此任务后，证书类型管理模块将完整实现，为系统提供证书类型基础数据支持。