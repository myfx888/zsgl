<?php
declare (strict_types = 1);

namespace app\controller;

use app\controller\BaseController;

/**
 * 首页控制器
 */
class Index extends BaseController
{
    /**
     * 首页
     */
    public function index()
    {
        return '<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>船舶证书管理系统</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 100px 0;
        }
        .feature-card {
            transition: transform 0.3s;
            height: 100%;
        }
        .feature-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <!-- 导航栏 -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="bi bi-shield-check me-2"></i>船舶证书管理系统
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="#">首页</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/auth/login">登录</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/auth/register">注册</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/verification">证书验证</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- 英雄区域 -->
    <section class="hero-section text-center">
        <div class="container">
            <h1 class="display-4 fw-bold mb-4">船舶证书管理系统</h1>
            <p class="lead mb-5">高效、安全、便捷的船舶证书管理解决方案</p>
            <div class="d-flex justify-content-center">
                <a href="/auth/login" class="btn btn-light btn-lg me-3">
                    <i class="bi bi-box-arrow-in-right me-2"></i>立即登录
                </a>
                <a href="/verification" class="btn btn-outline-light btn-lg">
                    <i class="bi bi-search me-2"></i>验证证书
                </a>
            </div>
        </div>
    </section>

    <!-- 功能特性 -->
    <section class="py-5">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col">
                    <h2 class="fw-bold">系统功能</h2>
                    <p class="text-muted">全面的证书管理功能，满足您的各种需求</p>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card feature-card shadow-sm h-100">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon text-primary mb-3">
                                <i class="bi bi-file-earmark-text" style="font-size: 3rem;"></i>
                            </div>
                            <h5 class="card-title">证书管理</h5>
                            <p class="card-text">完整的证书信息管理，包括添加、编辑、删除和查询功能</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card shadow-sm h-100">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon text-success mb-3">
                                <i class="bi bi-upload" style="font-size: 3rem;"></i>
                            </div>
                            <h5 class="card-title">文件上传</h5>
                            <p class="card-text">支持证书文件上传，批量导入证书信息，提高工作效率</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card shadow-sm h-100">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon text-info mb-3">
                                <i class="bi bi-search" style="font-size: 3rem;"></i>
                            </div>
                            <h5 class="card-title">高级搜索</h5>
                            <p class="card-text">多条件组合搜索，快速定位所需证书信息</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card shadow-sm h-100">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon text-warning mb-3">
                                <i class="bi bi-bell" style="font-size: 3rem;"></i>
                            </div>
                            <h5 class="card-title">到期提醒</h5>
                            <p class="card-text">自动检测即将到期的证书，及时发送提醒通知</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card shadow-sm h-100">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon text-danger mb-3">
                                <i class="bi bi-graph-up" style="font-size: 3rem;"></i>
                            </div>
                            <h5 class="card-title">统计报表</h5>
                            <p class="card-text">丰富的统计图表，直观展示证书数据分布</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card shadow-sm h-100">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon text-secondary mb-3">
                                <i class="bi bi-shield-check" style="font-size: 3rem;"></i>
                            </div>
                            <h5 class="card-title">证书验证</h5>
                            <p class="card-text">独立的证书验证功能，支持多语言国际化</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 页脚 -->
    <footer class="bg-light py-4 mt-5">
        <div class="container text-center">
            <p class="mb-0 text-muted">&copy; 2023 船舶证书管理系统 v1.0.0</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css"></script>
</body>
</html>';
    }
}