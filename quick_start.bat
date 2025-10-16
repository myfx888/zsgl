@echo off
chcp 65001 >nul
title 船舶证书管理系统 - 快速启动

echo ========================================
echo    船舶证书管理系统 - 快速启动
echo ========================================
echo.

:: 检查PHP是否安装
php -v >nul 2>&1
if %errorlevel% neq 0 (
    echo [错误] PHP未安装或未添加到PATH环境变量
    echo 请先安装PHP 7.4+版本并添加到PATH环境变量
    echo.
    pause
    exit /b 1
)

:: 显示PHP版本
echo [信息] 检测到PHP版本:
php -v | findstr /r "PHP [0-9]"
echo.

:: 检查Composer是否安装
composer --version >nul 2>&1
if %errorlevel% neq 0 (
    echo [警告] Composer未安装或未添加到PATH环境变量
    echo 如果需要安装依赖，请先安装Composer
    echo.
)

:: 检查.env文件
if not exist ".env" (
    echo [信息] 创建.env配置文件...
    copy .env.example .env >nul
    echo [信息] 已从.env.example创建.env文件，请根据需要修改配置
    echo.
)

:: 创建必要的目录
if not exist "runtime" mkdir runtime
if not exist "runtime\cache" mkdir runtime\cache
if not exist "runtime\log" mkdir runtime\log
if not exist "runtime\temp" mkdir runtime\temp
if not exist "public\uploads" mkdir public\uploads
if not exist "public\temp" mkdir public\temp

:: 检查vendor目录
if not exist "vendor" (
    echo [警告] vendor目录不存在，可能需要安装依赖
    echo 如果需要安装依赖，请运行: composer install
    echo.
)

echo ========================================
echo    选择启动方式:
echo ========================================
echo.
echo 1. 使用PHP内置服务器 (推荐)
echo 2. 打开项目文件夹
echo 3. 查看本地运行指南
echo 4. 退出
echo.
set /p choice=请输入选项 (1-4): 

if "%choice%"=="1" goto start_server
if "%choice%"=="2" goto open_folder
if "%choice%"=="3" goto open_guide
if "%choice%"=="4" goto end

echo [错误] 无效的选项，请重新选择
goto choice

:start_server
echo.
echo [信息] 启动PHP内置服务器...
echo [信息] 服务器将在 http://localhost:8000 启动
echo [信息] 按 Ctrl+C 停止服务器
echo.
echo ========================================
echo    服务器已启动，请在浏览器中访问:
echo    http://localhost:8000
echo ========================================
echo.
echo 默认登录账户:
echo 管理员: admin / admin123
echo 普通用户: user / user123
echo.
php think run
goto end

:open_folder
echo.
echo [信息] 打开项目文件夹...
explorer .
goto end

:open_guide
echo.
echo [信息] 打开本地运行指南...
start LOCAL_RUN_GUIDE.md
goto end

:end
echo.
echo 感谢使用船舶证书管理系统！
pause