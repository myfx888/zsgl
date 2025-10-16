-- 船舶证书管理系统初始数据
-- MySQL 8.0

USE `ship_certificate_system`;

-- 插入默认管理员用户
INSERT INTO `users` (`username`, `password`, `real_name`, `email`, `phone`, `role`, `status`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '系统管理员', 'admin@ship-certificate.com', '13800138000', 'admin', 1);

-- 插入测试用户
INSERT INTO `users` (`username`, `password`, `real_name`, `email`, `phone`, `role`, `status`) VALUES
('testuser', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '测试用户', 'test@example.com', '13900139000', 'user', 1);

-- 插入证书类型
INSERT INTO `certificate_types` (`type_name`, `type_code`, `description`, `sort_order`, `status`) VALUES
('船舶安全证书', 'SAFETY', '船舶安全证书，包括船舶构造安全、设备安全等', 1, 1),
('船员适任证书', 'COMPETENCY', '船员适任证书，证明船员具备相应职务的资格', 2, 1),
('船舶检验证书', 'INSPECTION', '船舶检验证书，包括年度检验、特别检验等', 3, 1),
('船舶登记证书', 'REGISTRATION', '船舶登记证书，证明船舶所有权和登记信息', 4, 1),
('防污染证书', 'ANTI_POLLUTION', '防污染证书，包括油污损害民事责任保险证书等', 5, 1),
('载重线证书', 'LOAD_LINE', '载重线证书，规定船舶最大载重线', 6, 1),
('吨位证书', 'TONNAGE', '吨位证书，证明船舶的总吨位和净吨位', 7, 1),
('最低配员证书', 'MANNING', '最低配员证书，规定船舶最低安全配员', 8, 1);

-- 插入测试船舶
INSERT INTO `ships` (`ship_name`, `ship_no`, `ship_type`, `owner_name`, `owner_phone`, `registration_date`, `status`) VALUES
('远洋号', 'SH2023001', '货船', '远洋航运公司', '13800138001', '2023-01-01', 1),
('海鸥号', 'SH2023002', '客船', '海鸥客运公司', '13800138002', '2023-02-01', 1),
('蓝鲸号', 'SH2023003', '油轮', '蓝鲸航运公司', '13800138003', '2023-03-01', 1);

-- 插入测试证书
INSERT INTO `certificates` (`certificate_name`, `certificate_no`, `certificate_type`, `certificate_type_id`, `ship_id`, `issue_date`, `expire_date`, `issue_authority`, `user_id`, `status`, `remarks`) VALUES
('船舶安全证书', 'CERT2023001', '船舶安全证书', 1, 1, '2023-01-15', '2024-01-15', '中国海事局', 1, 1, '船舶安全证书示例'),
('船员适任证书', 'CERT2023002', '船员适任证书', 2, 1, '2023-02-15', '2025-02-15', '中国海事局', 1, 1, '船员适任证书示例'),
('船舶检验证书', 'CERT2023003', '船舶检验证书', 3, 2, '2023-03-15', '2024-03-15', '中国船级社', 1, 1, '船舶检验证书示例');

-- 插入系统消息
INSERT INTO `messages` (`user_id`, `title`, `content`, `type`, `status`) VALUES
(1, '欢迎使用船舶证书管理系统', '欢迎使用船舶证书管理系统！本系统提供全面的证书管理功能，包括证书信息管理、到期提醒、统计报表等。如有任何问题，请联系系统管理员。', 'system', 0),
(2, '欢迎使用船舶证书管理系统', '欢迎使用船舶证书管理系统！本系统提供全面的证书管理功能，包括证书信息管理、到期提醒、统计报表等。如有任何问题，请联系系统管理员。', 'system', 0);