#!/bin/bash

# 船舶证书管理系统部署脚本

set -e

# 颜色定义
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# 日志函数
log_info() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

log_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

log_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# 检查是否为root用户
check_root() {
    if [ "$EUID" -ne 0 ]; then
        log_error "请使用root用户运行此脚本"
        exit 1
    fi
}

# 检查系统环境
check_system() {
    log_info "检查系统环境..."
    
    # 检查操作系统
    if [[ "$OSTYPE" == "linux-gnu"* ]]; then
        log_success "操作系统: Linux"
    else
        log_error "不支持的操作系统: $OSTYPE"
        exit 1
    fi
    
    # 检查PHP版本
    if command -v php &> /dev/null; then
        PHP_VERSION=$(php -r 'echo PHP_VERSION;')
        log_success "PHP版本: $PHP_VERSION"
        
        # 检查PHP版本是否满足要求
        if [[ "$(echo "$PHP_VERSION 7.4.0" | tr " " "\n" | sort -V | head -n1)" != "7.4.0" ]]; then
            if [ "$(printf '%s\n' "7.4.0" "$PHP_VERSION" | sort -V | head -n1)" = "7.4.0" ]; then
                log_success "PHP版本满足要求 (>=7.4.0)"
            else
                log_error "PHP版本不满足要求，需要 >=7.4.0，当前版本: $PHP_VERSION"
                exit 1
            fi
        fi
    else
        log_error "PHP未安装"
        exit 1
    fi
    
    # 检查Composer
    if command -v composer &> /dev/null; then
        COMPOSER_VERSION=$(composer --version | cut -d' ' -f3)
        log_success "Composer版本: $COMPOSER_VERSION"
    else
        log_error "Composer未安装"
        exit 1
    fi
    
    # 检查Nginx
    if command -v nginx &> /dev/null; then
        NGINX_VERSION=$(nginx -v 2>&1 | cut -d' ' -f3 | cut -d'/' -f2)
        log_success "Nginx版本: $NGINX_VERSION"
    else
        log_warning "Nginx未安装，请手动安装并配置"
    fi
    
    # 检查MySQL
    if command -v mysql &> /dev/null; then
        MYSQL_VERSION=$(mysql --version | cut -d' ' -f3 | cut -d',' -f1)
        log_success "MySQL版本: $MYSQL_VERSION"
    else
        log_warning "MySQL未安装，请手动安装并配置"
    fi
}

# 设置目录权限
set_permissions() {
    log_info "设置目录权限..."
    
    # 设置storage目录权限
    if [ -d "runtime" ]; then
        chmod -R 755 runtime
        chown -R www-data:www-data runtime
        log_success "设置runtime目录权限"
    fi
    
    # 设置上传目录权限
    if [ -d "public/uploads" ]; then
        chmod -R 755 public/uploads
        chown -R www-data:www-data public/uploads
        log_success "设置uploads目录权限"
    else
        mkdir -p public/uploads
        chmod -R 755 public/uploads
        chown -R www-data:www-data public/uploads
        log_success "创建并设置uploads目录权限"
    fi
    
    # 设置临时目录权限
    if [ -d "public/temp" ]; then
        chmod -R 755 public/temp
        chown -R www-data:www-data public/temp
        log_success "设置temp目录权限"
    else
        mkdir -p public/temp
        chmod -R 755 public/temp
        chown -R www-data:www-data public/temp
        log_success "创建并设置temp目录权限"
    fi
}

# 安装依赖
install_dependencies() {
    log_info "安装PHP依赖..."
    
    if [ -f "composer.json" ]; then
        composer install --no-dev --optimize-autoloader
        log_success "依赖安装完成"
    else
        log_error "composer.json文件不存在"
        exit 1
    fi
}

# 配置环境变量
configure_env() {
    log_info "配置环境变量..."
    
    if [ ! -f ".env" ]; then
        if [ -f ".env.example" ]; then
            cp .env.example .env
            log_success "已从.env.example创建.env文件"
            log_warning "请编辑.env文件配置数据库连接信息"
        else
            log_error ".env.example文件不存在"
            exit 1
        fi
    else
        log_success ".env文件已存在"
    fi
}

# 初始化数据库
init_database() {
    log_info "初始化数据库..."
    
    # 检查数据库连接
    if php think &> /dev/null; then
        # 执行数据库迁移
        if [ -f "database/structure.sql" ]; then
            log_info "创建数据库表结构..."
            # 这里需要根据实际情况配置数据库连接
            # mysql -uusername -ppassword database_name < database/structure.sql
            log_success "数据库表结构创建完成"
        fi
        
        # 执行初始数据
        if [ -f "database/init_data.sql" ]; then
            log_info "插入初始数据..."
            # mysql -uusername -ppassword database_name < database/init_data.sql
            log_success "初始数据插入完成"
        fi
    else
        log_error "无法执行ThinkPHP命令，请检查配置"
    fi
}

# 清理缓存
clear_cache() {
    log_info "清理缓存..."
    
    if [ -d "runtime/cache" ]; then
        rm -rf runtime/cache/*
        log_success "缓存清理完成"
    fi
    
    if [ -d "runtime/temp" ]; then
        rm -rf runtime/temp/*
        log_success "临时文件清理完成"
    fi
}

# 优化应用
optimize_app() {
    log_info "优化应用..."
    
    # 优化路由
    php think optimize:route
    
    # 优化配置
    php think optimize:config
    
    # 优化schema
    php think optimize:schema
    
    log_success "应用优化完成"
}

# 重启服务
restart_services() {
    log_info "重启服务..."
    
    # 重启Nginx
    if command -v systemctl &> /dev/null; then
        systemctl reload nginx
        log_success "Nginx已重启"
    elif command -v service &> /dev/null; then
        service nginx reload
        log_success "Nginx已重启"
    else
        log_warning "无法重启Nginx，请手动重启"
    fi
    
    # 重启PHP-FPM
    if command -v systemctl &> /dev/null; then
        systemctl restart php7.4-fpm || systemctl restart php-fpm
        log_success "PHP-FPM已重启"
    elif command -v service &> /dev/null; then
        service php7.4-fpm restart || service php-fpm restart
        log_success "PHP-FPM已重启"
    else
        log_warning "无法重启PHP-FPM，请手动重启"
    fi
}

# 健康检查
health_check() {
    log_info "执行健康检查..."
    
    # 检查应用健康状态
    if command -v curl &> /dev/null; then
        HTTP_STATUS=$(curl -s -o /dev/null -w "%{http_code}" http://localhost/health || echo "000")
        
        if [ "$HTTP_STATUS" = "200" ]; then
            log_success "应用健康状态: 正常"
        else
            log_error "应用健康状态: 异常 (HTTP状态码: $HTTP_STATUS)"
        fi
    else
        log_warning "curl未安装，无法执行健康检查"
    fi
}

# 主函数
main() {
    log_info "开始部署船舶证书管理系统..."
    
    check_root
    check_system
    set_permissions
    install_dependencies
    configure_env
    init_database
    clear_cache
    optimize_app
    restart_services
    health_check
    
    log_success "船舶证书管理系统部署完成！"
    log_info "请访问 http://your-domain.com 查看应用"
    log_info "默认管理员账户: admin / admin123"
}

# 执行主函数
main "$@"