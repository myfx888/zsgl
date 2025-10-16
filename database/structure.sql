-- 船舶证书管理系统数据库表结构
-- MySQL 8.0

-- 创建数据库
CREATE DATABASE IF NOT EXISTS `ship_certificate_system` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `ship_certificate_system`;

-- 用户表
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '用户ID',
  `username` varchar(50) NOT NULL COMMENT '用户名',
  `password` varchar(255) NOT NULL COMMENT '密码',
  `real_name` varchar(50) DEFAULT NULL COMMENT '真实姓名',
  `email` varchar(100) DEFAULT NULL COMMENT '邮箱',
  `phone` varchar(20) DEFAULT NULL COMMENT '手机号',
  `role` enum('user','admin') NOT NULL DEFAULT 'user' COMMENT '角色：user-普通用户，admin-管理员',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-正常，0-禁用',
  `last_login_time` datetime DEFAULT NULL COMMENT '最后登录时间',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_username` (`username`),
  KEY `idx_email` (`email`),
  KEY `idx_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

-- 船舶表
CREATE TABLE `ships` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '船舶ID',
  `ship_name` varchar(100) NOT NULL COMMENT '船舶名称',
  `ship_no` varchar(50) DEFAULT NULL COMMENT '船舶编号',
  `ship_type` varchar(50) DEFAULT NULL COMMENT '船舶类型',
  `owner_name` varchar(50) DEFAULT NULL COMMENT '船东名称',
  `owner_phone` varchar(20) DEFAULT NULL COMMENT '船东联系电话',
  `registration_date` date DEFAULT NULL COMMENT '登记日期',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-正常，0-禁用',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_ship_name` (`ship_name`),
  KEY `idx_ship_no` (`ship_no`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='船舶表';

-- 证书类型表
CREATE TABLE `certificate_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '类型ID',
  `type_name` varchar(50) NOT NULL COMMENT '类型名称',
  `type_code` varchar(20) DEFAULT NULL COMMENT '类型代码',
  `description` text COMMENT '类型描述',
  `sort_order` int(11) DEFAULT '0' COMMENT '排序',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-正常，0-禁用',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_type_name` (`type_name`),
  KEY `idx_type_code` (`type_code`),
  KEY `idx_sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='证书类型表';

-- 证书表
CREATE TABLE `certificates` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '证书ID',
  `certificate_name` varchar(100) NOT NULL COMMENT '证书名称',
  `certificate_no` varchar(50) NOT NULL COMMENT '证书编号',
  `certificate_type` varchar(50) NOT NULL COMMENT '证书类型',
  `certificate_type_id` int(11) DEFAULT NULL COMMENT '证书类型ID',
  `ship_id` int(11) DEFAULT NULL COMMENT '船舶ID',
  `issue_date` date DEFAULT NULL COMMENT '发证日期',
  `expire_date` date DEFAULT NULL COMMENT '到期日期',
  `issue_authority` varchar(100) DEFAULT NULL COMMENT '发证机关',
  `certificate_file` varchar(255) DEFAULT NULL COMMENT '证书文件路径',
  `user_id` int(11) NOT NULL COMMENT '所属用户ID',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-有效，2-已过期，3-已归档',
  `remarks` text COMMENT '备注',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_certificate_no` (`certificate_no`),
  KEY `idx_certificate_type` (`certificate_type`),
  KEY `idx_certificate_type_id` (`certificate_type_id`),
  KEY `idx_ship_id` (`ship_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_expire_date` (`expire_date`),
  CONSTRAINT `fk_certificates_ship_id` FOREIGN KEY (`ship_id`) REFERENCES `ships` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_certificates_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='证书表';

-- 证书申请表
CREATE TABLE `certificate_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '申请ID',
  `application_no` varchar(50) NOT NULL COMMENT '申请编号',
  `applicant_id` int(11) NOT NULL COMMENT '申请人ID',
  `certificate_name` varchar(100) NOT NULL COMMENT '证书名称',
  `certificate_type` varchar(50) NOT NULL COMMENT '证书类型',
  `certificate_type_id` int(11) DEFAULT NULL COMMENT '证书类型ID',
  `ship_id` int(11) DEFAULT NULL COMMENT '船舶ID',
  `issue_date` date DEFAULT NULL COMMENT '发证日期',
  `expire_date` date DEFAULT NULL COMMENT '到期日期',
  `issue_authority` varchar(100) DEFAULT NULL COMMENT '发证机关',
  `application_reason` text COMMENT '申请原因',
  `attachments` text COMMENT '附件信息',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-待提交，2-待审批，3-审批中，4-已通过，5-已拒绝',
  `approver_id` int(11) DEFAULT NULL COMMENT '审批人ID',
  `approve_time` datetime DEFAULT NULL COMMENT '审批时间',
  `approve_remarks` text COMMENT '审批备注',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_application_no` (`application_no`),
  KEY `idx_applicant_id` (`applicant_id`),
  KEY `idx_certificate_type` (`certificate_type`),
  KEY `idx_certificate_type_id` (`certificate_type_id`),
  KEY `idx_ship_id` (`ship_id`),
  KEY `idx_status` (`status`),
  KEY `idx_approver_id` (`approver_id`),
  CONSTRAINT `fk_applications_applicant_id` FOREIGN KEY (`applicant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_applications_approver_id` FOREIGN KEY (`approver_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='证书申请表';

-- 证书续期表
CREATE TABLE `certificate_renewals` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '续期ID',
  `certificate_id` int(11) NOT NULL COMMENT '原证书ID',
  `new_certificate_id` int(11) DEFAULT NULL COMMENT '新证书ID',
  `renewal_reason` text COMMENT '续期原因',
  `old_expire_date` date DEFAULT NULL COMMENT '原到期日期',
  `new_expire_date` date DEFAULT NULL COMMENT '新到期日期',
  `applicant_id` int(11) NOT NULL COMMENT '申请人ID',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-待提交，2-待审批，3-审批中，4-已通过，5-已拒绝',
  `approver_id` int(11) DEFAULT NULL COMMENT '审批人ID',
  `approve_time` datetime DEFAULT NULL COMMENT '审批时间',
  `approve_remarks` text COMMENT '审批备注',
  `apply_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '申请时间',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_certificate_id` (`certificate_id`),
  KEY `idx_new_certificate_id` (`new_certificate_id`),
  KEY `idx_applicant_id` (`applicant_id`),
  KEY `idx_status` (`status`),
  KEY `idx_approver_id` (`approver_id`),
  CONSTRAINT `fk_renewals_certificate_id` FOREIGN KEY (`certificate_id`) REFERENCES `certificates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_renewals_new_certificate_id` FOREIGN KEY (`new_certificate_id`) REFERENCES `certificates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_renewals_applicant_id` FOREIGN KEY (`applicant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_renewals_approver_id` FOREIGN KEY (`approver_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='证书续期表';

-- 到期提醒表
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
  CONSTRAINT `fk_reminders_certificate_id` FOREIGN KEY (`certificate_id`) REFERENCES `certificates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reminders_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='到期提醒表';

-- 操作日志表
CREATE TABLE `operation_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '日志ID',
  `user_id` int(11) DEFAULT NULL COMMENT '用户ID',
  `username` varchar(50) DEFAULT NULL COMMENT '用户名',
  `action` varchar(50) NOT NULL COMMENT '操作类型',
  `module` varchar(50) NOT NULL COMMENT '模块',
  `description` varchar(255) DEFAULT NULL COMMENT '操作描述',
  `ip_address` varchar(45) DEFAULT NULL COMMENT 'IP地址',
  `user_agent` text COMMENT '用户代理',
  `request_data` text COMMENT '请求数据',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_module` (`module`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='操作日志表';

-- 系统日志表
CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '日志ID',
  `level` varchar(20) NOT NULL COMMENT '日志级别',
  `message` text NOT NULL COMMENT '日志消息',
  `context` text COMMENT '上下文',
  `ip_address` varchar(45) DEFAULT NULL COMMENT 'IP地址',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_level` (`level`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统日志表';

-- 安全日志表
CREATE TABLE `security_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '日志ID',
  `event` varchar(50) NOT NULL COMMENT '安全事件',
  `user_id` int(11) DEFAULT NULL COMMENT '用户ID',
  `username` varchar(50) DEFAULT NULL COMMENT '用户名',
  `ip_address` varchar(45) DEFAULT NULL COMMENT 'IP地址',
  `user_agent` text COMMENT '用户代理',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_event` (`event`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='安全日志表';

-- 证书验证日志表
CREATE TABLE `certificate_verification_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '日志ID',
  `certificate_id` int(11) DEFAULT NULL COMMENT '证书ID',
  `certificate_no` varchar(100) NOT NULL COMMENT '证书编号',
  `ip_address` varchar(45) DEFAULT NULL COMMENT 'IP地址',
  `user_agent` text COMMENT '用户代理',
  `verify_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '验证时间',
  PRIMARY KEY (`id`),
  KEY `idx_certificate_id` (`certificate_id`),
  KEY `idx_certificate_no` (`certificate_no`),
  KEY `idx_verify_time` (`verify_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='证书验证日志表';

-- 搜索历史表
CREATE TABLE `search_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '历史ID',
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `search_params` text NOT NULL COMMENT '搜索参数',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='搜索历史表';

-- 消息表
CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '消息ID',
  `user_id` int(11) NOT NULL COMMENT '接收用户ID',
  `title` varchar(100) NOT NULL COMMENT '消息标题',
  `content` text NOT NULL COMMENT '消息内容',
  `type` varchar(20) NOT NULL DEFAULT 'system' COMMENT '消息类型',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '状态：0-未读，1-已读',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `read_time` datetime DEFAULT NULL COMMENT '阅读时间',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_type` (`type`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_messages_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='消息表';