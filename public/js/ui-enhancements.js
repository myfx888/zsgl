/**
 * 船舶证书管理系统 UI 增强脚本
 * 提供通用的交互功能和用户体验增强
 */

// 全局变量
let isLoading = false;
let retryAttempts = 0;
const maxRetryAttempts = 3;

// 页面加载完成后初始化
$(document).ready(function() {
    initializeUIEnhancements();
    initializeKeyboardShortcuts();
    initializeFormValidation();
    initializeLoadingOverlay();
    initializeBackToTop();
    initializeTooltips();
    initializeAnimations();
});

/**
 * 初始化UI增强功能
 */
function initializeUIEnhancements() {
    // 为所有卡片添加悬停效果
    $('.card').addClass('fade-in');
    
    // 为所有按钮添加点击反馈
    $('.btn').on('click', function() {
        const $this = $(this);
        if (!$this.hasClass('btn-loading')) {
            $this.addClass('btn-loading');
            setTimeout(() => {
                $this.removeClass('btn-loading');
            }, 300);
        }
    });
    
    // 为所有表单添加提交前确认
    $('form[data-confirm]').on('submit', function(e) {
        const confirmMessage = $(this).data('confirm');
        if (!confirm(confirmMessage)) {
            e.preventDefault();
            return false;
        }
    });
    
    // 为所有外部链接添加新窗口打开
    $('a[href^="http"]:not([target])').attr('target', '_blank').attr('rel', 'noopener noreferrer');
    
    // 为所有文件输入添加文件大小验证
    $('input[type="file"]').on('change', function() {
        validateFileSize(this);
    });
}

/**
 * 初始化键盘快捷键
 */
function initializeKeyboardShortcuts() {
    $(document).on('keydown', function(e) {
        // Ctrl+Enter 提交表单
        if (e.ctrlKey && e.keyCode === 13) {
            const $activeForm = $('form:visible').last();
            if ($activeForm.length) {
                e.preventDefault();
                $activeForm.submit();
            }
        }
        
        // Escape 关闭模态框
        if (e.keyCode === 27) {
            $('.modal.show').modal('hide');
        }
        
        // Alt+L 聚焦到登录/用户名输入框
        if (e.altKey && e.keyCode === 76) {
            e.preventDefault();
            $('#username, input[name="username"]').first().focus();
        }
        
        // Alt+P 聚焦到密码输入框
        if (e.altKey && e.keyCode === 80) {
            e.preventDefault();
            $('#password, input[name="password"]').first().focus();
        }
        
        // Alt+H 返回首页
        if (e.altKey && e.keyCode === 72) {
            e.preventDefault();
            window.location.href = '/';
        }
    });
}

/**
 * 初始化表单验证
 */
function initializeFormValidation() {
    // 实时验证用户名
    $('input[name="username"]').on('input', function() {
        const $this = $(this);
        const value = $this.val().trim();
        
        if (value.length < 3) {
            showFieldValidation($this, '用户名至少需要3个字符', false);
        } else if (!/^[a-zA-Z0-9_]+$/.test(value)) {
            showFieldValidation($this, '用户名只能包含字母、数字和下划线', false);
        } else {
            showFieldValidation($this, '用户名格式正确', true);
        }
    });
    
    // 实时验证邮箱
    $('input[type="email"]').on('input', function() {
        const $this = $(this);
        const value = $this.val().trim();
        
        if (value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            showFieldValidation($this, '请输入有效的邮箱地址', false);
        } else if (value) {
            showFieldValidation($this, '邮箱格式正确', true);
        } else {
            clearFieldValidation($this);
        }
    });
    
    // 实时验证手机号
    $('input[name="phone"], input[type="tel"]').on('input', function() {
        const $this = $(this);
        const value = $this.val().trim();
        
        if (value && !/^1[3-9]\d{9}$/.test(value)) {
            showFieldValidation($this, '请输入有效的手机号', false);
        } else if (value) {
            showFieldValidation($this, '手机号格式正确', true);
        } else {
            clearFieldValidation($this);
        }
    });
    
    // 实时验证密码强度
    $('input[name="password"], input[name="new_password"]').on('input', function() {
        const $this = $(this);
        const value = $this.val();
        const $strengthBar = $this.siblings('.password-strength');
        
        if ($strengthBar.length) {
            updatePasswordStrength(value, $strengthBar);
        }
        
        if (value.length < 6) {
            showFieldValidation($this, '密码至少需要6个字符', false);
        } else {
            clearFieldValidation($this);
        }
    });
    
    // 确认密码验证
    $('input[name="confirm_password"]').on('input', function() {
        const $this = $(this);
        const value = $this.val();
        const $passwordField = $('input[name="password"], input[name="new_password"]').first();
        const passwordValue = $passwordField.val();
        
        if (value && value !== passwordValue) {
            showFieldValidation($this, '两次输入的密码不一致', false);
        } else if (value && value === passwordValue) {
            showFieldValidation($this, '密码匹配', true);
        } else {
            clearFieldValidation($this);
        }
    });
}

/**
 * 显示字段验证反馈
 */
function showFieldValidation($field, message, isValid) {
    const $feedback = $field.siblings('.valid-feedback, .invalid-feedback');
    
    if ($feedback.length) {
        $feedback.remove();
    }
    
    const $newFeedback = $('<div>')
        .addClass(isValid ? 'valid-feedback' : 'invalid-feedback')
        .text(message);
    
    $field.after($newFeedback);
    $field.removeClass('is-valid is-invalid').addClass(isValid ? 'is-valid' : 'is-invalid');
}

/**
 * 清除字段验证反馈
 */
function clearFieldValidation($field) {
    $field.removeClass('is-valid is-invalid');
    $field.siblings('.valid-feedback, .invalid-feedback').remove();
}

/**
 * 更新密码强度指示器
 */
function updatePasswordStrength(password, $strengthBar) {
    $strengthBar.removeClass().addClass('password-strength');
    
    if (password.length === 0) {
        return;
    }
    
    let strength = 0;
    
    // 长度检测
    if (password.length >= 6) strength++;
    if (password.length >= 10) strength++;
    
    // 复杂度检测
    if (/[a-z]/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^a-zA-Z0-9]/.test(password)) strength++;
    
    // 更新强度条
    if (strength <= 2) {
        $strengthBar.addClass('strength-weak');
    } else if (strength <= 4) {
        $strengthBar.addClass('strength-medium');
    } else {
        $strengthBar.addClass('strength-strong');
    }
}

/**
 * 初始化加载遮罩
 */
function initializeLoadingOverlay() {
    if (!$('#loadingOverlay').length) {
        $('body').append(`
            <div class="loading-overlay" id="loadingOverlay">
                <div class="loading-spinner"></div>
            </div>
        `);
    }
}

/**
 * 显示加载遮罩
 */
function showLoading() {
    isLoading = true;
    $('#loadingOverlay').addClass('show');
    $('body').css('overflow', 'hidden');
}

/**
 * 隐藏加载遮罩
 */
function hideLoading() {
    isLoading = false;
    $('#loadingOverlay').removeClass('show');
    $('body').css('overflow', '');
}

/**
 * 初始化返回顶部按钮
 */
function initializeBackToTop() {
    if (!$('.back-to-top').length) {
        $('body').append(`
            <button class="back-to-top" id="backToTop" title="返回顶部">
                <i class="bi bi-arrow-up"></i>
            </button>
        `);
    }
    
    $(window).on('scroll', function() {
        if ($(this).scrollTop() > 200) {
            $('#backToTop').addClass('show');
        } else {
            $('#backToTop').removeClass('show');
        }
    });
    
    $('#backToTop').on('click', function() {
        $('html, body').animate({ scrollTop: 0 }, 500);
    });
}

/**
 * 初始化工具提示
 */
function initializeTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // 为没有工具提示的按钮添加基本的工具提示
    $('.btn[title]:not([data-bs-toggle="tooltip"])').each(function() {
        new bootstrap.Tooltip(this);
    });
}

/**
 * 初始化动画效果
 */
function initializeAnimations() {
    // 为页面元素添加渐入动画
    $('.card, .btn, .form-control').each(function(index) {
        const $this = $(this);
        $this.css('animation-delay', `${index * 0.05}s`);
    });
    
    // 为模态框添加动画
    $('.modal').on('show.bs.modal', function() {
        $(this).find('.modal-content').addClass('fade-in');
    });
    
    $('.modal').on('hidden.bs.modal', function() {
        $(this).find('.modal-content').removeClass('fade-in');
    });
}

/**
 * 增强的AJAX请求函数，带重试机制
 */
function enhancedAjax(options) {
    const defaultOptions = {
        timeout: 30000,
        retryOnError: true,
        showLoading: true,
        hideLoading: true
    };
    
    const mergedOptions = $.extend({}, defaultOptions, options);
    
    if (mergedOptions.showLoading) {
        showLoading();
    }
    
    function attemptRequest(attempt) {
        return $.ajax(mergedOptions)
            .done(function(data, textStatus, jqXHR) {
                if (mergedOptions.hideLoading) {
                    hideLoading();
                }
                if (mergedOptions.success) {
                    mergedOptions.success(data, textStatus, jqXHR);
                }
            })
            .fail(function(jqXHR, textStatus, errorThrown) {
                console.error(`AJAX请求失败 (尝试 ${attempt}/${maxRetryAttempts}):`, textStatus, errorThrown);
                
                if (mergedOptions.retryOnError && attempt < maxRetryAttempts && textStatus !== 'abort') {
                    retryAttempts++;
                    console.log(`正在重试... (${retryAttempts}/${maxRetryAttempts})`);
                    setTimeout(() => {
                        attemptRequest(attempt + 1);
                    }, 1000 * attempt); // 递增延迟
                } else {
                    if (mergedOptions.hideLoading) {
                        hideLoading();
                    }
                    
                    // 显示用户友好的错误消息
                    let errorMessage = '操作失败，请重试';
                    if (jqXHR.responseJSON && jqXHR.responseJSON.msg) {
                        errorMessage = jqXHR.responseJSON.msg;
                    } else if (textStatus === 'timeout') {
                        errorMessage = '请求超时，请检查网络连接';
                    } else if (textStatus === 'error') {
                        errorMessage = '网络错误，请检查连接状态';
                    }
                    
                    showAlert(errorMessage, 'danger');
                    
                    if (mergedOptions.error) {
                        mergedOptions.error(jqXHR, textStatus, errorThrown);
                    }
                }
            });
    }
    
    retryAttempts = 0;
    return attemptRequest(1);
}

/**
 * 增强的提示消息函数
 */
function showAlert(message, type, autoHide = true, duration = 3000) {
    // 移除现有的提示消息
    $('.alert-enhanced').remove();
    
    const alertId = 'alert-' + Date.now();
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show alert-enhanced" id="${alertId}" role="alert">
            <div class="d-flex align-items-center">
                <div class="flex-grow-1">
                    ${getAlertIcon(type)}
                    <span class="alert-message">${message}</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    `;
    
    // 确定插入位置
    let $insertAfter = $('.navbar').last();
    if (!$insertAfter.length) {
        $insertAfter = $('body').children().first();
    }
    
    $insertAfter.after(alertHtml);
    
    // 添加动画
    const $alert = $(`#${alertId}`);
    $alert.addClass('fade-in');
    
    // 自动隐藏
    if (autoHide) {
        setTimeout(() => {
            $alert.fadeOut(300, function() {
                $(this).remove();
            });
        }, duration);
    }
    
    return $alert;
}

/**
 * 获取提示消息图标
 */
function getAlertIcon(type) {
    const icons = {
        'success': '<i class="bi bi-check-circle-fill text-success me-2"></i>',
        'danger': '<i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>',
        'warning': '<i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>',
        'info': '<i class="bi bi-info-circle-fill text-info me-2"></i>'
    };
    return icons[type] || icons['info'];
}

/**
 * 验证文件大小
 */
function validateFileSize(input) {
    const maxSize = 10 * 1024 * 1024; // 10MB
    const file = input.files[0];
    
    if (file && file.size > maxSize) {
        showAlert('文件大小不能超过10MB', 'danger');
        $(input).val('');
        return false;
    }
    
    return true;
}

/**
 * 增强的表单验证函数
 */
function validateForm($form) {
    let isValid = true;
    const $requiredFields = $form.find('[required]');
    
    $requiredFields.each(function() {
        const $field = $(this);
        const value = $field.val().trim();
        
        if (!value) {
            showFieldValidation($field, '此字段为必填项', false);
            isValid = false;
        } else {
            clearFieldValidation($field);
        }
    });
    
    return isValid;
}

/**
 * 格式化日期
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('zh-CN', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

/**
 * 复制文本到剪贴板
 */
function copyToClipboard(text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(() => {
            showAlert('已复制到剪贴板', 'success');
        }).catch(err => {
            console.error('复制失败:', err);
            fallbackCopyToClipboard(text);
        });
    } else {
        fallbackCopyToClipboard(text);
    }
}

/**
 * 备用复制方法
 */
function fallbackCopyToClipboard(text) {
    const textArea = document.createElement('textarea');
    textArea.value = text;
    textArea.style.position = 'fixed';
    textArea.style.left = '-999999px';
    textArea.style.top = '-999999px';
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    
    try {
        document.execCommand('copy');
        showAlert('已复制到剪贴板', 'success');
    } catch (err) {
        console.error('复制失败:', err);
        showAlert('复制失败，请手动复制', 'warning');
    }
    
    document.body.removeChild(textArea);
}

/**
 * 防抖函数
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * 节流函数
 */
function throttle(func, limit) {
    let inThrottle;
    return function() {
        const args = arguments;
        const context = this;
        if (!inThrottle) {
            func.apply(context, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// 全局暴露函数
window.UIEnhancements = {
    showLoading,
    hideLoading,
    showAlert,
    validateForm,
    copyToClipboard,
    enhancedAjax,
    formatDate,
    debounce,
    throttle
};