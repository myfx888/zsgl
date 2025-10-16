# EXT-01: 船舶信息管理模块

## 任务概述

实现船舶信息管理模块，包括船舶信息的增删改查、与证书的关联管理等功能，为证书管理提供船舶基础数据支持。

## 前置条件

- 已完成所有MVP任务
- 数据库已添加船舶相关表结构

## 具体步骤

### 1. 创建船舶数据表

```sql
-- 船舶信息表
CREATE TABLE `ships` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '船舶ID',
  `ship_name` varchar(100) NOT NULL COMMENT '船舶名称',
  `ship_code` varchar(50) NOT NULL COMMENT '船舶编码',
  `imo_number` varchar(20) DEFAULT NULL COMMENT 'IMO编号',
  `ship_type` varchar(50) DEFAULT NULL COMMENT '船舶类型',
  `build_year` int(4) DEFAULT NULL COMMENT '建造年份',
  `deadweight` decimal(10,2) DEFAULT NULL COMMENT '载重吨',
  `length` decimal(8,2) DEFAULT NULL COMMENT '船长',
  `width` decimal(8,2) DEFAULT NULL COMMENT '船宽',
  `depth` decimal(8,2) DEFAULT NULL COMMENT '船深',
  `flag_state` varchar(50) DEFAULT NULL COMMENT '船旗国',
  `owner_name` varchar(100) DEFAULT NULL COMMENT '船东名称',
  `company_id` int(11) NOT NULL COMMENT '所属公司ID',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-正常，0-停运，2-维修',
  `remark` text COMMENT '备注',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_ship_code` (`ship_code`),
  KEY `idx_company_id` (`company_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='船舶信息表';
```

### 2. 创建船舶模型

创建`app/model/Ship.php`：
```php
<?php
namespace app\model;

use think\Model;

class Ship extends Model
{
    protected $name = 'ships';
    
    // 关联公司
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
    
    // 关联证书
    public function certificates()
    {
        return $this->hasMany(Certificate::class, 'ship_id');
    }
    
    // 获取船舶列表
    public static function getShipList($params = [])
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $keyword = $params['keyword'] ?? '';
        $ship_type = $params['ship_type'] ?? '';
        $status = $params['status'] ?? '';
        
        $where = [];
        
        if ($keyword) {
            $where[] = function ($query) use ($keyword) {
                $query->whereLike('ship_name', "%{$keyword}%")
                      ->whereOr('ship_code', 'like', "%{$keyword}%")
                      ->whereOr('imo_number', 'like', "%{$keyword}%");
            };
        }
        
        if ($ship_type) {
            $where[] = ['ship_type', '=', $ship_type];
        }
        
        if ($status !== '') {
            $where[] = ['status', '=', $status];
        }
        
        return self::where($where)
                   ->with(['company'])
                   ->order('create_time', 'desc')
                   ->paginate(['list_rows' => $limit, 'page' => $page]);
    }
}
```

### 3. 创建船舶控制器

创建`app/controller/Ship.php`：
```php
<?php
namespace app\controller;

use app\model\Ship;
use think\facade\View;

class Ship extends BaseController
{
    /**
     * 船舶列表
     */
    public function index()
    {
        if (request()->isAjax()) {
            $params = [
                'page' => input('get.page', 1),
                'limit' => input('get.limit', 10),
                'keyword' => input('get.keyword', ''),
                'ship_type' => input('get.ship_type', ''),
                'status' => input('get.status', ''),
            ];
            
            $list = Ship::getShipList($params);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $params['page'],
                'limit' => $params['limit']
            ]);
        }
        
        return View::fetch('ship/index');
    }
    
    /**
     * 添加船舶
     */
    public function add()
    {
        if (request()->isPost()) {
            $data = input('post.');
            
            // 验证数据
            $validate = [
                'ship_name' => 'require|max:100',
                'ship_code' => 'require|max:50|unique:ships',
                'imo_number' => 'max:20',
                'ship_type' => 'max:50',
                'build_year' => 'number|between:1900,' . date('Y'),
                'company_id' => 'require|integer',
            ];
            
            // 验证逻辑...
            
            $ship = new Ship;
            $ship->save($data);
            
            return $this->success('船舶添加成功');
        }
        
        return View::fetch('ship/add');
    }
    
    // 其他方法...
}
```

### 4. 创建船舶视图

创建`app/view/ship/index.html`：
```html
{extend name="layout"}

{block name="content"}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>船舶管理</h4>
    <a href="/ship/add" class="btn btn-primary">添加船舶</a>
</div>

<!-- 搜索筛选 -->
<div class="card mb-4">
    <div class="card-body">
        <form id="searchForm" class="row g-3">
            <div class="col-md-3">
                <input type="text" class="form-control" name="keyword" placeholder="搜索船舶名称、编码、IMO">
            </div>
            <div class="col-md-2">
                <select class="form-select" name="ship_type">
                    <option value="">所有类型</option>
                    <option value="货船">货船</option>
                    <option value="客船">客船</option>
                    <option value="油轮">油轮</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary">搜索</button>
            </div>
        </form>
    </div>
</div>

<!-- 船舶列表 -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>船舶名称</th>
                        <th>船舶编码</th>
                        <th>IMO编号</th>
                        <th>船舶类型</th>
                        <th>载重吨</th>
                        <th>所属公司</th>
                        <th>状态</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody id="shipList">
                    <!-- 数据将通过JavaScript加载 -->
                </tbody>
            </table>
        </div>
    </div>
</div>
{/block}

{block name="script"}
<script>
function loadShipList(page = 1) {
    const formData = new FormData(document.getElementById('searchForm'));
    const params = new URLSearchParams(formData);
    params.set('page', page);
    params.set('limit', 10);
    
    fetch('/ship/index?' + params.toString(), {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.code === 200) {
            renderShipList(data.data.list);
        }
    });
}

function renderShipList(list) {
    const tbody = document.getElementById('shipList');
    tbody.innerHTML = '';
    
    list.forEach(item => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${item.ship_name}</td>
            <td>${item.ship_code}</td>
            <td>${item.imo_number || '-'}</td>
            <td>${item.ship_type || '-'}</td>
            <td>${item.deadweight || '-'}</td>
            <td>${item.company ? item.company.company_name : '-'}</td>
            <td>
                <span class="badge ${item.status == 1 ? 'bg-success' : item.status == 0 ? 'bg-danger' : 'bg-warning'}">
                    ${item.status == 1 ? '正常' : item.status == 0 ? '停运' : '维修'}
                </span>
            </td>
            <td>
                <a href="/ship/edit/${item.id}" class="btn btn-sm btn-outline-primary">编辑</a>
                <a href="/ship/detail/${item.id}" class="btn btn-sm btn-outline-info">详情</a>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

// 页面加载时获取数据
document.addEventListener('DOMContentLoaded', function() {
    loadShipList();
});
</script>
{/block}
```

### 5. 配置路由

在`route/app.php`中添加船舶路由：
```php
Route::group('ship', function () {
    Route::get('index', 'Ship/index');
    Route::get('add', 'Ship/add');
    Route::post('add', 'Ship/add');
    Route::get('edit/:id', 'Ship/edit');
    Route::post('edit/:id', 'Ship/edit');
    Route::get('detail/:id', 'Ship/detail');
    Route::delete('delete/:id', 'Ship/delete');
})->middleware('auth');
```

## 交付物

1. 船舶数据表结构
2. 船舶模型
3. 船舶控制器
4. 船舶视图页面
5. 船舶路由配置

## 验收标准

1. ✅ 船舶信息可以正常增删改查
2. ✅ 船舶与证书可以正常关联
3. ✅ 搜索筛选功能正常
4. ✅ 权限控制正常

---

完成此任务后，船舶信息管理模块将完整实现，为系统提供船舶基础数据支持。