#!/bin/bash

# 船舶证书管理系统 - 快速启动脚本

# 设置颜色
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# 显示标题
echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}   船舶证书管理系统 - 快速启动${NC}"
echo -e "${BLUE}========================================${NC}"
echo

# 检查PHP是否安装
if ! command -v php &> /dev/null; then
    echo -e "${RED}[错误] PHP未安装或未添加到PATH环境变量${NC}"
    echo "请先安装PHP 7.4+版本并添加到PATH环境变量"
    exit 1
fi

# 显示PHP版本
echo -e "${GREEN}[信息] 检测到PHP版本:${NC}"
php -v | grep "PHP" | head -1
echo

# 检查Composer是否安装
if ! command -v composer &> /dev/null; then
    echo -e "${YELLOW}[警告] Composer未安装或未添加到PATH环境变量${NC}"
    echo "如果需要安装依赖，请先安装Composer"
    echo
fi

# 检查.env文件
if [ ! -f ".env" ]; then
    echo -e "${GREEN}[信息] 创建.env配置文件...${NC}"
    cp .env.example .env
    echo -e "${GREEN}[信息] 已从.env.example创建.env文件，请根据需要修改配置${NC}"
    echo
fi

# 创建必要的目录
mkdir -p runtime/cache runtime/log runtime/temp public/uploads public/temp

# 检查vendor目录
if [ ! -d "vendor" ]; then
    echo -e "${YELLOW}[警告] vendor目录不存在，可能需要安装依赖${NC}"
    echo "如果需要安装依赖，请运行: composer install"
    echo
fi

# 显示菜单
echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}   选择启动方式:${NC}"
echo -e "${BLUE}========================================${NC}"
echo
echo "1. 使用PHP内置服务器 (推荐)"
echo "2. 打开项目文件夹"
echo "3. 查看本地运行指南"
echo "4. 退出"
echo

read -p "请输入选项 (1-4): " choice

case $choice in
    1)
        echo
        echo -e "${GREEN}[信息] 启动PHP内置服务器...${NC}"
        echo -e "${GREEN}[信息] 服务器将在 http://localhost:8000 启动${NC}"
        echo -e "${GREEN}[信息] 按 Ctrl+C 停止服务器${NC}"
        echo
        echo -e "${BLUE}========================================${NC}"
        echo -e "${BLUE}   服务器已启动，请在浏览器中访问:${NC}"
        echo -e "${BLUE}   http://localhost:8000${NC}"
        echo -e "${BLUE}========================================${NC}"
        echo
        echo "默认登录账户:"
        echo "管理员: admin / admin123"
        echo "普通用户: user / user123"
        echo
        php think run
        ;;
    2)
        echo
        echo -e "${GREEN}[信息] 打开项目文件夹...${NC}"
        if command -v xdg-open &> /dev/null; then
            xdg-open .
        elif command -v open &> /dev/null; then
            open .
        else
            echo "无法打开文件管理器，请手动打开当前目录"
        fi
        ;;
    3)
        echo
        echo -e "${GREEN}[信息] 打开本地运行指南...${NC}"
        if command -v xdg-open &> /dev/null; then
            xdg-open LOCAL_RUN_GUIDE.md
        elif command -v open &> /dev/null; then
            open LOCAL_RUN_GUIDE.md
        else
            echo "无法打开文件，请手动查看 LOCAL_RUN_GUIDE.md"
        fi
        ;;
    4)
        echo -e "${GREEN}[信息] 退出...${NC}"
        exit 0
        ;;
    *)
        echo -e "${RED}[错误] 无效的选项，请重新选择${NC}"
        exit 1
        ;;
esac

echo
echo -e "${GREEN}感谢使用船舶证书管理系统！${NC}"