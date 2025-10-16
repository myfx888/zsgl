# 船舶证书管理系统独立任务框架

## 任务优先级说明

### 最高优先级（核心基础）
- 项目基础框架搭建
- 数据库核心表结构创建
- 用户认证核心功能实现
- 基础权限控制框架实现

### 高优先级（核心业务）
- 船舶信息管理基础模块
- 证书类型管理基础模块
- 证书信息管理核心模块
- 证书申请基础流程
- 审批流程核心引擎

### 中优先级（扩展功能）
- 公司信息管理模块
- 船员信息管理模块
- 文件上传基础功能
- 证书查询基础功能
- 证书续期基础流程
- 证书归档基础功能

### 低优先级（辅助功能）
- 到期提醒基础系统
- 系统日志基础功能
- 统计报表基础模块
- 消息通知基础功能
- 前端基础框架搭建
- 基础UI界面实现
- 系统配置管理模块
- 数据导入导出功能

### 最低优先级（优化完善）
- 系统监控基础功能
- 前端界面美化优化
- 响应式设计实现

## 独立任务详细框架

### 1. 项目基础框架搭建（最高优先级）

#### 1.1 任务目标
建立ThinkPHP项目基础架构，配置开发环境

#### 1.2 具体实施步骤
1. **环境准备**
   - 安装PHP 8.0+
   - 安装MySQL 8.0
   - 安装Composer
   - 配置Web服务器（Apache/Nginx）

2. **ThinkPHP框架安装**
   ```bash
   composer create-project topthink/think ship-certificate-system
   cd ship-certificate-system
   ```

3. **基础配置**
   - 配置数据库连接（`.env`文件）
   - 配置应用基础设置（`config/app.php`）
   - 配置路由规则（`route/app.php`）
   - 配置中间件

4. **目录结构创建**
   ```
   app/
   ├── controller/          # 控制器目录
   │   ├── admin/          # 后台控制器
   │   ├── api/            # API控制器
   │   └── index/          # 前台控制器
   ├── model/              # 模型目录
   ├── service/            # 服务层目录
   ├── validate/           # 验证器目录
   ├── middleware/         # 中间件目录
   ├── common/             # 公共函数目录
   └── event/              # 事件目录
   ```

5. **基础类库创建**
   - 基础控制器（`BaseController.php`）
   - 基础模型（`BaseModel.php`）
   - 公共工具类（`Utils.php`）
   - 响应处理类（`Response.php`）

#### 1.3 交付物
- 完整的ThinkPHP项目框架
- 基础配置文件
- 目录结构
- 基础类库

#### 1.4 验收标准
- 项目可以正常启动
- 数据库连接正常
- 基础路由可以访问

---

### 2. 数据库核心表结构创建（最高优先级）

#### 2.1 任务目标
创建系统核心数据表结构，建立基础数据关系

#### 2.2 具体实施步骤
1. **核心表结构设计**
   - 用户表（users）
   - 角色表（roles）
   - 权限表（permissions）
   - 用户角色关联表（user_roles）
   - 角色权限关联表（role_permissions）

2. **业务表结构设计**
   - 船舶信息表（ships）
   - 证书类型表（certificate_types）
   - 证书信息表（certificates）

3. **数据库创建脚本**
   ```sql
   -- 创建数据库
   CREATE DATABASE ship_certificate_system DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci;
   
   -- 用户表
   CREATE TABLE `users` (
     `id` int(11) NOT NULL AUTO_INCREMENT,
     `username` varchar(50) NOT NULL COMMENT '用户名',
     `password` varchar(255) NOT NULL COMMENT '密码',
     `real_name` varchar(50) NOT NULL COMMENT '真实姓名',
     `email` varchar(100) DEFAULT NULL COMMENT '邮箱',
     `phone` varchar(20) DEFAULT NULL COMMENT '手机号',
     `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-正常，0-禁用',
     `create_time` datetime NOT NULL COMMENT '创建时间',
     `update_time` datetime NOT NULL COMMENT '更新时间',
     PRIMARY KEY (`id`),
     UNIQUE KEY `idx_username` (`username`)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';
   ```

4. **索引创建**
   - 主键索引
   - 唯一索引
   - 普通索引
   - 复合索引

5. **初始数据插入**
   - 默认管理员账号
   - 基础角色数据
   - 基础权限数据
   - 基础证书类型数据

#### 2.3 交付物
- 数据库创建脚本
- 表结构文档
- 初始数据脚本
- 索引优化方案

#### 2.4 验收标准
- 所有表创建成功
- 数据关系正确
- 索引生效
- 初始数据插入成功

---

### 3. 用户认证核心功能实现（最高优先级）

#### 3.1 任务目标
实现用户登录、注册、退出等基础认证功能

#### 3.2 具体实施步骤
1. **用户模型创建**
   ```php
   // app/model/User.php
   namespace app\model;
   
   use think\Model;
   use think\facade\Hash;
   
   class User extends Model
   {
       // 密码加密
       public function setPasswordAttr($value)
       {
           return Hash::make($value);
       }
       
       // 密码验证
       public function checkPassword($password)
       {
           return Hash::check($password, $this->password);
       }
   }
   ```

2. **认证控制器创建**
   ```php
   // app/controller/api/Auth.php
   namespace app\controller\api;
   
   use app\model\User;
   use think\facade\Jwt;
   
   class Auth
   {
       // 用户登录
       public function login()
       {
           // 登录逻辑实现
       }
       
       // 用户注册
       public function register()
       {
           // 注册逻辑实现
       }
       
       // 用户退出
       public function logout()
       {
           // 退出逻辑实现
       }
   }
   ```

3. **JWT认证中间件**
   ```php
   // app/middleware/AuthMiddleware.php
   namespace app\middleware;
   
   class AuthMiddleware
   {
       public function handle($request, \Closure $next)
       {
           // JWT验证逻辑
           return $next($request);
       }
   }
   ```

4. **认证路由配置**
   ```php
   // route/app.php
   Route::group('api/auth', function () {
       Route::post('login', 'api.Auth/login');
       Route::post('register', 'api.Auth/register');
       Route::post('logout', 'api.Auth/logout');
   });
   ```

5. **API接口测试**
   - 登录接口测试
   - 注册接口测试
   - 退出接口测试
   - JWT令牌验证测试

#### 3.3 交付物
- 用户模型
- 认证控制器
- JWT中间件
- 路由配置
- API测试文档

#### 3.4 验收标准
- 用户可以正常注册
- 用户可以正常登录
- JWT令牌生成和验证正常
- 用户可以正常退出

---

### 4. 基础权限控制框架实现（最高优先级）

#### 4.1 任务目标
实现基于RBAC的权限控制框架

#### 4.2 具体实施步骤
1. **权限模型创建**
   ```php
   // app/model/Role.php
   namespace app\model;
   
   class Role extends Model
   {
       // 角色与权限多对多关系
       public function permissions()
       {
           return $this->belongsToMany(Permission::class);
       }
   }
   
   // app/model/Permission.php
   namespace app\model;
   
   class Permission extends Model
   {
       // 权限与角色多对多关系
       public function roles()
       {
           return $this->belongsToMany(Role::class);
       }
   }
   ```

2. **权限服务类创建**
   ```php
   // app/service/PermissionService.php
   namespace app\service;
   
   class PermissionService
   {
       // 检查用户权限
       public function checkPermission($userId, $permission)
       {
           // 权限检查逻辑
       }
       
       // 获取用户权限列表
       public function getUserPermissions($userId)
       {
           // 获取权限列表逻辑
       }
   }
   ```

3. **权限中间件创建**
   ```php
   // app/middleware/PermissionMiddleware.php
   namespace app\middleware;
   
   class PermissionMiddleware
   {
       public function handle($request, \Closure $next, $permission)
       {
           // 权限验证逻辑
           return $next($request);
       }
   }
   ```

4. **权限管理控制器**
   ```php
   // app/controller/admin/Permission.php
   namespace app\controller\admin;
   
   class Permission
   {
       // 权限列表
       public function index()
       {
           // 权限列表逻辑
       }
       
       // 添加权限
       public function add()
       {
           // 添加权限逻辑
       }
       
       // 编辑权限
       public function edit()
       {
           // 编辑权限逻辑
       }
   }
   ```

5. **权限配置**
   - 路由权限配置
   - 角色权限分配
   - 权限验证规则

#### 4.3 交付物
- 权限模型
- 权限服务类
- 权限中间件
- 权限管理控制器
- 权限配置文档

#### 4.4 验收标准
- 权限模型关系正确
- 权限检查功能正常
- 权限中间件生效
- 权限管理界面可用

---

### 5. 船舶信息管理基础模块（高优先级）

#### 5.1 任务目标
实现船舶信息的基础管理功能

#### 5.2 具体实施步骤
1. **船舶模型创建**
   ```php
   // app/model/Ship.php
   namespace app\model;
   
   class Ship extends Model
   {
       // 关联公司
       public function company()
       {
           return $this->belongsTo(Company::class);
       }
       
       // 关联证书
       public function certificates()
       {
           return $this->hasMany(Certificate::class);
       }
   }
   ```

2. **船舶服务类创建**
   ```php
   // app/service/ShipService.php
   namespace app\service;
   
   class ShipService
   {
       // 获取船舶列表
       public function getShipList($params = [])
       {
           // 获取列表逻辑
       }
       
       // 添加船舶
       public function addShip($data)
       {
           // 添加船舶逻辑
       }
       
       // 更新船舶
       public function updateShip($id, $data)
       {
           // 更新船舶逻辑
       }
       
       // 删除船舶
       public function deleteShip($id)
       {
           // 删除船舶逻辑
       }
   }
   ```

3. **船舶控制器创建**
   ```php
   // app/controller/api/Ship.php
   namespace app\controller\api;
   
   class Ship
   {
       // 船舶列表
       public function index()
       {
           // 列表逻辑
       }
       
       // 船舶详情
       public function detail()
       {
           // 详情逻辑
       }
       
       // 添加船舶
       public function add()
       {
           // 添加逻辑
       }
       
       // 更新船舶
       public function update()
       {
           // 更新逻辑
       }
       
       // 删除船舶
       public function delete()
       {
           // 删除逻辑
       }
   }
   ```

4. **船舶验证器创建**
   ```php
   // app/validate/Ship.php
   namespace app\validate;
   
   class Ship extends Validate
   {
       protected $rule = [
           'ship_name' => 'require|max:100',
           'ship_code' => 'require|max:50|unique:ships',
           'imo_number' => 'max:20',
           'ship_type' => 'max:50',
       ];
       
       protected $message = [
           'ship_name.require' => '船舶名称不能为空',
           'ship_code.require' => '船舶编码不能为空',
           'ship_code.unique' => '船舶编码已存在',
       ];
   }
   ```

5. **船舶路由配置**
   ```php
   // route/app.php
   Route::group('api/ships', function () {
       Route::get('list', 'api.Ship/index');
       Route::get('detail/:id', 'api.Ship/detail');
       Route::post('add', 'api.Ship/add');
       Route::put('update/:id', 'api.Ship/update');
       Route::delete('delete/:id', 'api.Ship/delete');
   })->middleware('auth');
   ```

#### 5.3 交付物
- 船舶模型
- 船舶服务类
- 船舶控制器
- 船舶验证器
- 船舶路由配置

#### 5.4 验收标准
- 船舶信息可以正常增删改查
- 数据验证规则生效
- API接口响应正确
- 权限控制正常

---

## 任务依赖关系图

```mermaid
graph TD
    A[项目基础框架搭建] --> B[数据库核心表结构创建]
    B --> C[用户认证核心功能实现]
    C --> D[基础权限控制框架实现]
    D --> E[船舶信息管理基础模块]
    D --> F[证书类型管理基础模块]
    E --> G[证书信息管理核心模块]
    F --> G
    G --> H[证书申请基础流程]
    H --> I[审批流程核心引擎]
    
    D --> J[公司信息管理模块]
    D --> K[船员信息管理模块]
    I --> L[文件上传基础功能]
    G --> M[证书查询基础功能]
    I --> N[证书续期基础流程]
    G --> O[证书归档基础功能]
    
    O --> P[到期提醒基础系统]
    I --> Q[系统日志基础功能]
    G --> R[统计报表基础模块]
    P --> S[消息通知基础功能]
    
    S --> T[前端基础框架搭建]
    T --> U[基础UI界面实现]
    U --> V[系统配置管理模块]
    V --> W[数据导入导出功能]
    
    W --> X[系统监控基础功能]
    U --> Y[前端界面美化优化]
    Y --> Z[响应式设计实现]
```

## 任务实施建议

### 实施顺序
1. **第一阶段**：完成最高优先级任务（1-4），建立系统核心基础
2. **第二阶段**：完成高优先级任务（5-9），实现核心业务功能
3. **第三阶段**：完成中优先级任务（10-15），扩展业务功能
4. **第四阶段**：完成低优先级任务（16-23），完善辅助功能
5. **第五阶段**：完成最低优先级任务（24-26），优化用户体验

### 任务分配建议
- **后端开发工程师**：负责1-19项任务
- **前端开发工程师**：负责20-26项任务
- **全栈开发工程师**：可以负责所有任务

### 质量控制
- 每个任务完成后进行代码审查
- 每个阶段完成后进行集成测试
- 定期进行项目进度评估
- 及时调整任务优先级和实施计划

## 风险控制

### 技术风险
- 核心框架稳定性风险
- 数据库设计合理性风险
- 权限控制安全性风险

### 进度风险
- 任务复杂度评估风险
- 开发人员技能风险
- 需求变更风险

### 应对措施
- 建立技术评审机制
- 制定详细的开发规范
- 建立风险预警机制
- 准备备选技术方案