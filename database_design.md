# 船舶证书管理系统数据库设计

## 数据库概述

本文档详细描述了船舶证书管理系统的数据库设计，包括所有数据表的结构、关系和约束。

## 数据库表设计

### 1. 用户表 (users)

| 字段名 | 数据类型 | 长度 | 是否为空 | 默认值 | 注释 |
|--------|----------|------|----------|--------|------|
| id | int | 11 | NO | | 主键，自增 |
| username | varchar | 50 | NO | | 用户名，唯一 |
| password | varchar | 255 | NO | | 密码，加密存储 |
| real_name | varchar | 50 | NO | | 真实姓名 |
| email | varchar | 100 | YES | NULL | 电子邮箱 |
| phone | varchar | 20 | YES | NULL | 联系电话 |
| role_type | tinyint | 1 | NO | 1 | 角色类型：1-船舶公司，2-船员，3-监管部门 |
| company_id | int | 11 | YES | NULL | 所属公司ID |
| status | tinyint | 1 | NO | 1 | 状态：1-正常，0-禁用 |
| last_login_time | datetime | | YES | NULL | 最后登录时间 |
| create_time | datetime | | NO | | 创建时间 |
| update_time | datetime | | NO | | 更新时间 |

### 2. 公司信息表 (companies)

| 字段名 | 数据类型 | 长度 | 是否为空 | 默认值 | 注释 |
|--------|----------|------|----------|--------|------|
| id | int | 11 | NO | | 主键，自增 |
| company_name | varchar | 100 | NO | | 公司名称 |
| company_code | varchar | 50 | NO | | 公司编码，唯一 |
| address | varchar | 200 | YES | NULL | 公司地址 |
| contact_person | varchar | 50 | YES | NULL | 联系人 |
| contact_phone | varchar | 20 | YES | NULL | 联系电话 |
| business_license | varchar | 100 | YES | NULL | 营业执照号 |
| status | tinyint | 1 | NO | 1 | 状态：1-正常，0-禁用 |
| create_time | datetime | | NO | | 创建时间 |
| update_time | datetime | | NO | | 更新时间 |

### 3. 船舶信息表 (ships)

| 字段名 | 数据类型 | 长度 | 是否为空 | 默认值 | 注释 |
|--------|----------|------|----------|--------|------|
| id | int | 11 | NO | | 主键，自增 |
| ship_name | varchar | 100 | NO | | 船舶名称 |
| ship_code | varchar | 50 | NO | | 船舶编码，唯一 |
| imo_number | varchar | 20 | YES | NULL | IMO编号 |
| ship_type | varchar | 50 | YES | NULL | 船舶类型 |
| build_year | int | 4 | YES | NULL | 建造年份 |
| deadweight | decimal | 10,2 | YES | NULL | 载重吨 |
| company_id | int | 11 | NO | | 所属公司ID |
| status | tinyint | 1 | NO | 1 | 状态：1-正常，0-停运，2-维修 |
| create_time | datetime | | NO | | 创建时间 |
| update_time | datetime | | NO | | 更新时间 |

### 4. 船员信息表 (crew_members)

| 字段名 | 数据类型 | 长度 | 是否为空 | 默认值 | 注释 |
|--------|----------|------|----------|--------|------|
| id | int | 11 | NO | | 主键，自增 |
| user_id | int | 11 | NO | | 关联用户ID |
| crew_code | varchar | 50 | NO | | 船员编号，唯一 |
| ship_id | int | 11 | YES | NULL | 所属船舶ID |
| position | varchar | 50 | YES | NULL | 职务 |
| certificate_number | varchar | 100 | YES | NULL | 适任证书编号 |
| join_date | date | | YES | NULL | 上船日期 |
| leave_date | date | | YES | NULL | 下船日期 |
| status | tinyint | 1 | NO | 1 | 状态：1-在船，0-离船 |
| create_time | datetime | | NO | | 创建时间 |
| update_time | datetime | | NO | | 更新时间 |

### 5. 证书类型表 (certificate_types)

| 字段名 | 数据类型 | 长度 | 是否为空 | 默认值 | 注释 |
|--------|----------|------|----------|--------|------|
| id | int | 11 | NO | | 主键，自增 |
| type_name | varchar | 100 | NO | | 证书类型名称 |
| type_code | varchar | 50 | NO | | 证书类型编码，唯一 |
| category | tinyint | 1 | NO | 1 | 分类：1-船舶证书，2-船员证书 |
| valid_period | int | 11 | NO | 0 | 有效期（月），0表示永久 |
| required_documents | text | | YES | NULL | 所需材料，JSON格式 |
| template_url | varchar | 255 | YES | NULL | 证书模板URL |
| description | text | | YES | NULL | 证书描述 |
| status | tinyint | 1 | NO | 1 | 状态：1-启用，0-禁用 |
| create_time | datetime | | NO | | 创建时间 |
| update_time | datetime | | NO | | 更新时间 |

### 6. 证书信息表 (certificates)

| 字段名 | 数据类型 | 长度 | 是否为空 | 默认值 | 注释 |
|--------|----------|------|----------|--------|------|
| id | int | 11 | NO | | 主键，自增 |
| certificate_no | varchar | 100 | NO | | 证书编号，唯一 |
| certificate_type_id | int | 11 | NO | | 证书类型ID |
| ship_id | int | 11 | YES | NULL | 船舶ID（船舶证书） |
| crew_member_id | int | 11 | YES | NULL | 船员ID（船员证书） |
| company_id | int | 11 | NO | | 所属公司ID |
| issue_date | date | | NO | | 发证日期 |
| expire_date | date | | YES | NULL | 到期日期 |
| issue_authority | varchar | 100 | YES | NULL | 发证机关 |
| certificate_file | varchar | 255 | YES | NULL | 证书文件路径 |
| status | tinyint | 1 | NO | 1 | 状态：1-有效，2-即将到期，3-已过期，4-已归档 |
| reminder_sent | tinyint | 1 | NO | 0 | 是否已发送提醒：0-未发送，1-已发送 |
| create_time | datetime | | NO | | 创建时间 |
| update_time | datetime | | NO | | 更新时间 |

### 7. 证书申请表 (certificate_applications)

| 字段名 | 数据类型 | 长度 | 是否为空 | 默认值 | 注释 |
|--------|----------|------|----------|--------|------|
| id | int | 11 | NO | | 主键，自增 |
| application_no | varchar | 50 | NO | | 申请编号，唯一 |
| certificate_type_id | int | 11 | NO | | 证书类型ID |
| ship_id | int | 11 | YES | NULL | 船舶ID |
| crew_member_id | int | 11 | YES | NULL | 船员ID |
| company_id | int | 11 | NO | | 申请公司ID |
| applicant_id | int | 11 | NO | | 申请人ID |
| application_reason | text | | YES | NULL | 申请原因 |
| application_documents | text | | YES | NULL | 申请材料，JSON格式 |
| current_approver_id | int | 11 | YES | NULL | 当前审批人ID |
| status | tinyint | 1 | NO | 1 | 状态：1-待审批，2-审批中，3-已通过，4-已拒绝，5-已撤回 |
| reject_reason | text | | YES | NULL | 拒绝原因 |
| create_time | datetime | | NO | | 创建时间 |
| update_time | datetime | | NO | | 更新时间 |

### 8. 证书审批记录表 (certificate_approvals)

| 字段名 | 数据类型 | 长度 | 是否为空 | 默认值 | 注释 |
|--------|----------|------|----------|--------|------|
| id | int | 11 | NO | | 主键，自增 |
| application_id | int | 11 | NO | | 申请ID |
| approver_id | int | 11 | NO | | 审批人ID |
| approval_level | tinyint | 1 | NO | 1 | 审批级别 |
| approval_result | tinyint | 1 | NO | 1 | 审批结果：1-通过，2-拒绝 |
| approval_comment | text | | YES | NULL | 审批意见 |
| approval_time | datetime | | NO | | 审批时间 |
| create_time | datetime | | NO | | 创建时间 |

### 9. 系统日志表 (system_logs)

| 字段名 | 数据类型 | 长度 | 是否为空 | 默认值 | 注释 |
|--------|----------|------|----------|--------|------|
| id | int | 11 | NO | | 主键，自增 |
| user_id | int | 11 | YES | NULL | 用户ID |
| action | varchar | 100 | NO | | 操作类型 |
| module | varchar | 50 | NO | | 操作模块 |
| description | text | | YES | NULL | 操作描述 |
| ip_address | varchar | 50 | YES | NULL | IP地址 |
| user_agent | varchar | 255 | YES | NULL | 用户代理 |
| create_time | datetime | | NO | | 创建时间 |

### 10. 消息通知表 (notifications)

| 字段名 | 数据类型 | 长度 | 是否为空 | 默认值 | 注释 |
|--------|----------|------|----------|--------|------|
| id | int | 11 | NO | | 主键，自增 |
| user_id | int | 11 | NO | | 接收用户ID |
| title | varchar | 200 | NO | | 通知标题 |
| content | text | | NO | | 通知内容 |
| type | tinyint | 1 | NO | 1 | 通知类型：1-系统通知，2-审批通知，3-到期提醒 |
| related_id | int | 11 | YES | NULL | 关联ID |
| is_read | tinyint | 1 | NO | 0 | 是否已读：0-未读，1-已读 |
| create_time | datetime | | NO | | 创建时间 |
| read_time | datetime | | YES | NULL | 阅读时间 |

## 数据库关系图

```mermaid
erDiagram
    users ||--o{ crew_members : "has"
    users }|--|| companies : "belongs_to"
    companies ||--o{ ships : "owns"
    companies ||--o{ certificates : "owns"
    ships ||--o{ certificates : "has"
    ships ||--o{ crew_members : "has"
    crew_members ||--o{ certificates : "has"
    certificate_types ||--o{ certificates : "defines"
    certificate_types ||--o{ certificate_applications : "defines"
    users ||--o{ certificate_applications : "applies"
    users ||--o{ certificate_approvals : "approves"
    certificate_applications ||--o{ certificate_approvals : "has"
    users ||--o{ system_logs : "generates"
    users ||--o{ notifications : "receives"
```

## 索引设计

### 主要索引
1. **用户表**
   - idx_username: username (唯一索引)
   - idx_email: email (唯一索引)
   - idx_role_type: role_type

2. **船舶信息表**
   - idx_ship_code: ship_code (唯一索引)
   - idx_company_id: company_id
   - idx_status: status

3. **证书信息表**
   - idx_certificate_no: certificate_no (唯一索引)
   - idx_ship_id: ship_id
   - idx_crew_member_id: crew_member_id
   - idx_company_id: company_id
   - idx_status: status
   - idx_expire_date: expire_date

4. **证书申请表**
   - idx_application_no: application_no (唯一索引)
   - idx_company_id: company_id
   - idx_applicant_id: applicant_id
   - idx_status: status

## 数据初始化

### 系统基础数据
1. 默认管理员账号
2. 证书类型基础数据
3. 系统参数配置

### 示例数据
1. 示例公司数据
2. 示例船舶数据
3. 示例证书数据

## 数据库维护

### 备份策略
1. 每日自动备份
2. 重要操作前手动备份
3. 定期恢复测试

### 性能优化
1. 定期分析查询性能
2. 优化慢查询
3. 定期维护索引

### 数据安全
1. 敏感数据加密
2. 访问权限控制
3. 操作日志记录