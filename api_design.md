# 船舶证书管理系统API接口设计

## API概述

本文档详细描述了船舶证书管理系统的RESTful API接口设计，包括请求格式、响应格式和错误处理机制。

## 通用规范

### 请求格式
- 请求方法：GET, POST, PUT, DELETE
- 内容类型：application/json
- 字符编码：UTF-8

### 响应格式
```json
{
    "code": 200,
    "message": "success",
    "data": {},
    "timestamp": "2023-12-01 10:00:00"
}
```

### 状态码说明
- 200: 请求成功
- 400: 请求参数错误
- 401: 未授权
- 403: 禁止访问
- 404: 资源不存在
- 500: 服务器内部错误

## 认证接口

### 1. 用户登录
- **接口地址**: /api/auth/login
- **请求方法**: POST
- **请求参数**:
```json
{
    "username": "admin",
    "password": "123456"
}
```
- **响应数据**:
```json
{
    "code": 200,
    "message": "登录成功",
    "data": {
        "user_id": 1,
        "username": "admin",
        "real_name": "管理员",
        "role_type": 3,
        "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
        "expire_time": "2023-12-01 10:00:00"
    }
}
```

### 2. 用户登出
- **接口地址**: /api/auth/logout
- **请求方法**: POST
- **请求头**: Authorization: Bearer {token}
- **响应数据**:
```json
{
    "code": 200,
    "message": "登出成功"
}
```

### 3. 修改密码
- **接口地址**: /api/auth/change-password
- **请求方法**: PUT
- **请求头**: Authorization: Bearer {token}
- **请求参数**:
```json
{
    "old_password": "123456",
    "new_password": "654321"
}
```

## 用户管理接口

### 1. 获取用户列表
- **接口地址**: /api/users
- **请求方法**: GET
- **请求头**: Authorization: Bearer {token}
- **查询参数**:
  - page: 页码（默认1）
  - limit: 每页数量（默认20）
  - role_type: 角色类型（可选）
  - status: 状态（可选）
- **响应数据**:
```json
{
    "code": 200,
    "message": "获取成功",
    "data": {
        "total": 100,
        "per_page": 20,
        "current_page": 1,
        "data": [
            {
                "id": 1,
                "username": "admin",
                "real_name": "管理员",
                "email": "admin@example.com",
                "role_type": 3,
                "company_name": "监管机构",
                "status": 1,
                "create_time": "2023-12-01 10:00:00"
            }
        ]
    }
}
```

### 2. 创建用户
- **接口地址**: /api/users
- **请求方法**: POST
- **请求头**: Authorization: Bearer {token}
- **请求参数**:
```json
{
    "username": "newuser",
    "password": "123456",
    "real_name": "新用户",
    "email": "newuser@example.com",
    "phone": "13800138000",
    "role_type": 1,
    "company_id": 1
}
```

### 3. 更新用户信息
- **接口地址**: /api/users/{id}
- **请求方法**: PUT
- **请求头**: Authorization: Bearer {token}
- **请求参数**:
```json
{
    "real_name": "更新姓名",
    "email": "update@example.com",
    "phone": "13900139000",
    "status": 1
}
```

### 4. 删除用户
- **接口地址**: /api/users/{id}
- **请求方法**: DELETE
- **请求头**: Authorization: Bearer {token}

## 船舶管理接口

### 1. 获取船舶列表
- **接口地址**: /api/ships
- **请求方法**: GET
- **请求头**: Authorization: Bearer {token}
- **查询参数**:
  - page: 页码
  - limit: 每页数量
  - company_id: 公司ID（可选）
  - status: 状态（可选）
- **响应数据**:
```json
{
    "code": 200,
    "message": "获取成功",
    "data": {
        "total": 50,
        "per_page": 20,
        "current_page": 1,
        "data": [
            {
                "id": 1,
                "ship_name": "远洋号",
                "ship_code": "YY001",
                "imo_number": "9876543",
                "ship_type": "货船",
                "build_year": 2020,
                "deadweight": 50000.00,
                "company_name": "远洋运输公司",
                "status": 1,
                "create_time": "2023-12-01 10:00:00"
            }
        ]
    }
}
```

### 2. 创建船舶
- **接口地址**: /api/ships
- **请求方法**: POST
- **请求头**: Authorization: Bearer {token}
- **请求参数**:
```json
{
    "ship_name": "新船舶",
    "ship_code": "SHIP001",
    "imo_number": "1234567",
    "ship_type": "客船",
    "build_year": 2022,
    "deadweight": 30000.00,
    "company_id": 1
}
```

### 3. 更新船舶信息
- **接口地址**: /api/ships/{id}
- **请求方法**: PUT
- **请求头**: Authorization: Bearer {token}
- **请求参数**:
```json
{
    "ship_name": "更新船舶名称",
    "status": 1
}
```

## 证书管理接口

### 1. 获取证书列表
- **接口地址**: /api/certificates
- **请求方法**: GET
- **请求头**: Authorization: Bearer {token}
- **查询参数**:
  - page: 页码
  - limit: 每页数量
  - certificate_type_id: 证书类型ID（可选）
  - ship_id: 船舶ID（可选）
  - status: 状态（可选）
- **响应数据**:
```json
{
    "code": 200,
    "message": "获取成功",
    "data": {
        "total": 100,
        "per_page": 20,
        "current_page": 1,
        "data": [
            {
                "id": 1,
                "certificate_no": "CERT001",
                "certificate_type_name": "船舶安全证书",
                "ship_name": "远洋号",
                "crew_member_name": null,
                "company_name": "远洋运输公司",
                "issue_date": "2023-01-01",
                "expire_date": "2024-01-01",
                "issue_authority": "海事局",
                "status": 1,
                "days_until_expiry": 30
            }
        ]
    }
}
```

### 2. 获取证书详情
- **接口地址**: /api/certificates/{id}
- **请求方法**: GET
- **请求头**: Authorization: Bearer {token}
- **响应数据**:
```json
{
    "code": 200,
    "message": "获取成功",
    "data": {
        "id": 1,
        "certificate_no": "CERT001",
        "certificate_type_id": 1,
        "certificate_type_name": "船舶安全证书",
        "ship_id": 1,
        "ship_name": "远洋号",
        "crew_member_id": null,
        "crew_member_name": null,
        "company_id": 1,
        "company_name": "远洋运输公司",
        "issue_date": "2023-01-01",
        "expire_date": "2024-01-01",
        "issue_authority": "海事局",
        "certificate_file": "/uploads/certificates/CERT001.pdf",
        "status": 1,
        "create_time": "2023-12-01 10:00:00",
        "update_time": "2023-12-01 10:00:00"
    }
}
```

### 3. 创建证书
- **接口地址**: /api/certificates
- **请求方法**: POST
- **请求头**: Authorization: Bearer {token}
- **请求参数**:
```json
{
    "certificate_type_id": 1,
    "ship_id": 1,
    "certificate_no": "CERT002",
    "issue_date": "2023-12-01",
    "expire_date": "2024-12-01",
    "issue_authority": "海事局"
}
```

### 4. 上传证书文件
- **接口地址**: /api/certificates/{id}/upload
- **请求方法**: POST
- **请求头**: Authorization: Bearer {token}
- **请求参数**: multipart/form-data
  - file: 证书文件

## 证书申请接口

### 1. 获取申请列表
- **接口地址**: /api/certificate-applications
- **请求方法**: GET
- **请求头**: Authorization: Bearer {token}
- **查询参数**:
  - page: 页码
  - limit: 每页数量
  - status: 状态（可选）
  - certificate_type_id: 证书类型ID（可选）

### 2. 提交证书申请
- **接口地址**: /api/certificate-applications
- **请求方法**: POST
- **请求头**: Authorization: Bearer {token}
- **请求参数**:
```json
{
    "certificate_type_id": 1,
    "ship_id": 1,
    "application_reason": "证书即将到期，需要续期",
    "application_documents": [
        {
            "document_type": "申请表",
            "file_path": "/uploads/documents/application.pdf"
        }
    ]
}
```

### 3. 审批证书申请
- **接口地址**: /api/certificate-applications/{id}/approve
- **请求方法**: POST
- **请求头**: Authorization: Bearer {token}
- **请求参数**:
```json
{
    "approval_result": 1,
    "approval_comment": "材料齐全，同意审批"
}
```

### 4. 拒绝证书申请
- **接口地址**: /api/certificate-applications/{id}/reject
- **请求方法**: POST
- **请求头**: Authorization: Bearer {token}
- **请求参数**:
```json
{
    "reject_reason": "材料不完整，请补充相关文件"
}
```

## 统计分析接口

### 1. 获取证书统计
- **接口地址**: /api/statistics/certificates
- **请求方法**: GET
- **请求头**: Authorization: Bearer {token}
- **查询参数**:
  - start_date: 开始日期
  - end_date: 结束日期
  - company_id: 公司ID（可选）
- **响应数据**:
```json
{
    "code": 200,
    "message": "获取成功",
    "data": {
        "total_certificates": 500,
        "valid_certificates": 450,
        "expiring_soon": 30,
        "expired_certificates": 20,
        "by_type": [
            {
                "type_name": "船舶安全证书",
                "count": 200
            },
            {
                "type_name": "船员适任证书",
                "count": 300
            }
        ],
        "monthly_trend": [
            {
                "month": "2023-01",
                "issued": 20,
                "expired": 5
            }
        ]
    }
}
```

### 2. 获取审批统计
- **接口地址**: /api/statistics/approvals
- **请求方法**: GET
- **请求头**: Authorization: Bearer {token}
- **查询参数**:
  - start_date: 开始日期
  - end_date: 结束日期

## 通知接口

### 1. 获取通知列表
- **接口地址**: /api/notifications
- **请求方法**: GET
- **请求头**: Authorization: Bearer {token}
- **查询参数**:
  - page: 页码
  - limit: 每页数量
  - is_read: 是否已读（可选）

### 2. 标记通知为已读
- **接口地址**: /api/notifications/{id}/read
- **请求方法**: PUT
- **请求头**: Authorization: Bearer {token}

### 3. 获取未读通知数量
- **接口地址**: /api/notifications/unread-count
- **请求方法**: GET
- **请求头**: Authorization: Bearer {token}

## 系统管理接口

### 1. 获取系统配置
- **接口地址**: /api/system/config
- **请求方法**: GET
- **请求头**: Authorization: Bearer {token}

### 2. 更新系统配置
- **接口地址**: /api/system/config
- **请求方法**: PUT
- **请求头**: Authorization: Bearer {token}

### 3. 获取系统日志
- **接口地址**: /api/system/logs
- **请求方法**: GET
- **请求头**: Authorization: Bearer {token}
- **查询参数**:
  - page: 页码
  - limit: 每页数量
  - user_id: 用户ID（可选）
  - action: 操作类型（可选）
  - start_date: 开始日期（可选）
  - end_date: 结束日期（可选）

## 文件上传接口

### 1. 通用文件上传
- **接口地址**: /api/upload
- **请求方法**: POST
- **请求头**: Authorization: Bearer {token}
- **请求参数**: multipart/form-data
  - file: 上传文件
  - type: 文件类型（certificate, document, avatar等）
- **响应数据**:
```json
{
    "code": 200,
    "message": "上传成功",
    "data": {
        "file_path": "/uploads/2023/12/01/filename.pdf",
        "file_name": "filename.pdf",
        "file_size": 1024000,
        "file_type": "application/pdf"
    }
}
```

## 错误响应格式

```json
{
    "code": 400,
    "message": "请求参数错误",
    "errors": {
        "username": ["用户名不能为空"],
        "password": ["密码长度至少6位"]
    },
    "timestamp": "2023-12-01 10:00:00"
}
```

## 接口权限说明

### 角色权限
1. **监管部门**：所有接口权限
2. **船舶公司**：本公司相关接口权限
3. **船员**：个人证书相关接口权限

### 权限验证
所有接口（除登录外）都需要在请求头中携带有效的token进行身份验证。

## 接口版本控制

当前版本：v1
接口地址前缀：/api/v1

未来版本升级时，将通过版本号进行区分，确保向后兼容。