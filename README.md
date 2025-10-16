# 船舶证书管理系统

## 项目简介

船舶证书管理系统是一个基于ThinkPHP 6.x框架开发的专业证书管理平台，旨在为船舶公司、海事机构等提供高效、安全、便捷的证书管理解决方案。

## 功能特性

### 核心功能
- **用户管理**：用户注册、登录、权限管理
- **证书管理**：证书信息增删改查、文件上传
- **船舶管理**：船舶信息维护
- **证书验证**：独立验证页面，支持多语言

### 高级功能
- **申请审批**：证书申请、审批工作流
- **查询筛选**：多条件组合搜索
- **数据导出**：支持Excel、CSV、PDF格式
- **到期提醒**：自动检测并发送提醒
- **统计报表**：丰富的数据图表
- **系统日志**：完整的操作审计
- **响应式设计**：支持各种设备

## 技术栈

### 后端
- **框架**：ThinkPHP 6.x
- **数据库**：MySQL 8.0
- **认证**：JWT令牌认证
- **文件处理**：PhpSpreadsheet

### 前端
- **基础**：HTML5 + CSS3 + JavaScript
- **框架**：Bootstrap 5.x
- **图标**：Bootstrap Icons
- **图表**：Chart.js

## 系统要求

- PHP >= 7.4
- MySQL >= 8.0
- Apache/Nginx
- Composer

## 快速开始

### 1. 克隆项目
```bash
git clone https://github.com/ship/ship-certificate-system.git
cd ship-certificate-system
```

### 2. 安装依赖
```bash
composer install
```

### 3. 配置环境
```bash
cp .env.example .env
# 修改.env文件中的数据库配置
```

### 4. 创建数据库
```bash
mysql -h 10.0.0.145 -P 3306 -u root -p
CREATE DATABASE `ship_certificate_system` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 5. 导入数据库结构
```bash
mysql -h 10.0.0.145 -P 3306 -u root -p ship_certificate_system < database/structure.sql
mysql -h 10.0.0.145 -P 3306 -u root -p ship_certificate_system < database/init_data.sql
```

### 6. 配置Web服务器
#### Apache
确保已启用mod_rewrite模块，并将DocumentRoot指向public目录

#### Nginx
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/ship-certificate-system/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### 7. 访问系统
在浏览器中访问：`http://your-domain.com`

默认管理员账号：
- 用户名：admin
- 密码：password

## 目录结构

```
ship_certificate_system/
├── app/                    # 应用目录
│   ├── controller/         # 控制器
│   ├── model/             # 模型
│   ├── service/           # 服务类
│   ├── validate/          # 验证器
│   ├── middleware/        # 中间件
│   └── view/              # 视图
├── config/                # 配置文件
├── database/              # 数据库文件
│   ├── structure.sql      # 表结构
│   └── init_data.sql      # 初始数据
├── public/                # 公共资源
│   ├── css/              # 样式文件
│   ├── js/               # JavaScript文件
│   ├── images/           # 图片文件
│   └── uploads/          # 上传文件
├── route/                 # 路由配置
├── runtime/               # 运行时文件
├── vendor/                # Composer依赖
└── tasks/                 # 任务文档
```

## 开发指南

### 开发环境搭建

1. 安装PHP 7.4+
2. 安装MySQL 8.0+
3. 安装Composer
4. 克隆项目并安装依赖
5. 配置数据库
6. 导入数据库结构和初始数据

### 代码规范

- 遵循PSR-4自动加载规范
- 使用4个空格缩进
- 类名使用大驼峰命名
- 方法名使用小驼峰命名
- 变量名使用下划线命名

### 提交规范

- feat：新功能
- fix：修复bug
- docs：文档更新
- style：代码格式调整
- refactor：代码重构
- test：测试相关
- chore：构建过程或辅助工具的变动

## 部署说明

### 生产环境部署

1. 设置调试模式为关闭
2. 优化自动加载
3. 配置缓存
4. 设置文件权限
5. 配置HTTPS
6. 设置防火墙规则

### 性能优化

- 开启OPcache
- 使用Redis缓存
- 配置CDN加速
- 数据库索引优化
- 静态资源压缩

## 常见问题

### 1. 数据库连接失败
- 检查数据库配置是否正确
- 确认数据库服务是否启动
- 检查网络连接是否正常

### 2. 文件上传失败
- 检查上传目录权限
- 确认文件大小限制
- 检查文件类型限制

### 3. 登录失败
- 检查用户名密码是否正确
- 确认用户状态是否正常
- 检查Session配置

## 更新日志

### v1.0.0 (2023-10-15)
- 初始版本发布
- 完成MVP核心功能
- 实现基础扩展功能

## 贡献指南

1. Fork项目
2. 创建功能分支
3. 提交代码
4. 创建Pull Request

## 许可证

本项目采用MIT许可证，详情请参阅[LICENSE](LICENSE)文件。

## 联系我们

- 邮箱：team@ship-certificate.com
- 官网：https://ship-certificate.com
- 文档：https://docs.ship-certificate.com

## 致谢

感谢所有为这个项目做出贡献的开发者和用户。