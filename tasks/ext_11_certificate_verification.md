# EXT-11: 证书验证功能

## 任务概述

实现证书验证功能，创建一个独立的验证页面，用户可以通过扫描二维码或输入证书编号来验证证书的真伪，系统会查询证书库并显示相应的证书信息。支持多语言国际化，满足不同地区用户的需求。

## 前置条件

- 已完成所有MVP任务
- 已完成EXT-01到EXT-10扩展任务

## 具体步骤

### 1. 创建国际化配置

#### 1.1 创建语言包目录结构
```
app/lang/
├── zh-cn.php          # 中文简体
├── zh-tw.php          # 中文繁体
├── en-us.php          # 英语
├── ja-jp.php          # 日语
└── ko-kr.php          # 韩语
```

#### 1.2 创建中文语言包
创建`app/lang/zh-cn.php`：
```php
<?php
return [
    // 通用
    'site_name' => '船舶证书管理系统',
    'loading' => '加载中...',
    'error' => '错误',
    'success' => '成功',
    'warning' => '警告',
    'info' => '信息',
    'confirm' => '确认',
    'cancel' => '取消',
    'ok' => '确定',
    'yes' => '是',
    'no' => '否',
    'back' => '返回',
    'save' => '保存',
    'delete' => '删除',
    'edit' => '编辑',
    'view' => '查看',
    'search' => '搜索',
    'print' => '打印',
    'share' => '分享',
    'close' => '关闭',
    
    // 证书验证
    'verification' => '证书验证',
    'verification_title' => '证书真伪验证',
    'verification_subtitle' => '请输入证书编号或扫描二维码验证证书真伪',
    'certificate_no' => '证书编号',
    'certificate_no_placeholder' => '请输入证书编号',
    'verify' => '验证',
    'verifying' => '验证中，请稍候...',
    'scan_qr_code' => '扫描二维码验证',
    'scan_qr_code_desc' => '使用手机扫描上方二维码',
    'verification_steps' => '验证步骤',
    'step_input' => '在输入框中输入证书编号，或扫描证书上的二维码',
    'step_click' => '点击"验证"按钮，系统将自动查询证书信息',
    'step_view' => '查看验证结果，确认证书状态和有效期',
    'verification_result' => '验证结果',
    'verification_passed' => '验证通过',
    'verification_failed' => '验证失败',
    'no_certificate' => '无此证书号',
    'certificate_not_found' => '未找到相关证书信息',
    'check_certificate_no' => '请检查证书编号是否正确，或联系系统管理员',
    
    // 证书信息
    'certificate_name' => '证书名称',
    'certificate_type' => '证书类型',
    'issue_authority' => '发证机关',
    'issue_date' => '发证日期',
    'expire_date' => '到期日期',
    'ship_name' => '船舶名称',
    'owner_name' => '持有人',
    'status' => '状态',
    'valid' => '有效',
    'expired' => '已过期',
    'archived' => '已归档',
    'verify_time' => '验证时间',
    'expiring_soon' => '即将到期',
    'expiring_soon_desc' => '此证书将在30天内到期',
    
    // 按钮
    'btn_verify' => '验证',
    'btn_print_result' => '打印验证结果',
    'btn_share' => '分享',
    'btn_back_home' => '返回首页',
    'btn_back_verification' => '返回验证',
    'btn_re_verify' => '重新验证',
    
    // 消息
    'msg_certificate_no_empty' => '请输入证书编号',
    'msg_verification_failed' => '验证失败，请重试',
    'msg_link_copied' => '链接已复制到剪贴板',
];
```

#### 1.3 创建英文语言包
创建`app/lang/en-us.php`：
```php
<?php
return [
    // 通用
    'site_name' => 'Ship Certificate Management System',
    'loading' => 'Loading...',
    'error' => 'Error',
    'success' => 'Success',
    'warning' => 'Warning',
    'info' => 'Information',
    'confirm' => 'Confirm',
    'cancel' => 'Cancel',
    'ok' => 'OK',
    'yes' => 'Yes',
    'no' => 'No',
    'back' => 'Back',
    'save' => 'Save',
    'delete' => 'Delete',
    'edit' => 'Edit',
    'view' => 'View',
    'search' => 'Search',
    'print' => 'Print',
    'share' => 'Share',
    'close' => 'Close',
    
    // 证书验证
    'verification' => 'Certificate Verification',
    'verification_title' => 'Certificate Authenticity Verification',
    'verification_subtitle' => 'Please enter the certificate number or scan the QR code to verify the authenticity of the certificate',
    'certificate_no' => 'Certificate Number',
    'certificate_no_placeholder' => 'Please enter certificate number',
    'verify' => 'Verify',
    'verifying' => 'Verifying, please wait...',
    'scan_qr_code' => 'Scan QR Code to Verify',
    'scan_qr_code_desc' => 'Use your mobile phone to scan the QR code above',
    'verification_steps' => 'Verification Steps',
    'step_input' => 'Enter the certificate number in the input box, or scan the QR code on the certificate',
    'step_click' => 'Click the "Verify" button, the system will automatically query certificate information',
    'step_view' => 'View the verification results to confirm the certificate status and validity period',
    'verification_result' => 'Verification Result',
    'verification_passed' => 'Verification Passed',
    'verification_failed' => 'Verification Failed',
    'no_certificate' => 'No such certificate number',
    'certificate_not_found' => 'No certificate information found',
    'check_certificate_no' => 'Please check if the certificate number is correct, or contact the system administrator',
    
    // 证书信息
    'certificate_name' => 'Certificate Name',
    'certificate_type' => 'Certificate Type',
    'issue_authority' => 'Issuing Authority',
    'issue_date' => 'Issue Date',
    'expire_date' => 'Expiry Date',
    'ship_name' => 'Ship Name',
    'owner_name' => 'Owner',
    'status' => 'Status',
    'valid' => 'Valid',
    'expired' => 'Expired',
    'archived' => 'Archived',
    'verify_time' => 'Verification Time',
    'expiring_soon' => 'Expiring Soon',
    'expiring_soon_desc' => 'This certificate will expire within 30 days',
    
    // 按钮
    'btn_verify' => 'Verify',
    'btn_print_result' => 'Print Verification Result',
    'btn_share' => 'Share',
    'btn_back_home' => 'Back to Home',
    'btn_back_verification' => 'Back to Verification',
    'btn_re_verify' => 'Re-verify',
    
    // 消息
    'msg_certificate_no_empty' => 'Please enter certificate number',
    'msg_verification_failed' => 'Verification failed, please try again',
    'msg_link_copied' => 'Link copied to clipboard',
];
```

### 2. 创建国际化服务类

创建`app/service/I18nService.php`：
```php
<?php
namespace app\service;

use think\facade\Request;
use think\facade\Session;

class I18nService
{
    /**
     * 获取当前语言
     */
    public static function getCurrentLanguage()
    {
        // 优先级：URL参数 > Session > 浏览器语言 > 默认语言
        $lang = Request::param('lang', '');
        
        if (empty($lang)) {
            $lang = Session::get('language', '');
        }
        
        if (empty($lang)) {
            $lang = self::getBrowserLanguage();
        }
        
        // 验证语言是否支持
        $supportedLanguages = ['zh-cn', 'zh-tw', 'en-us', 'ja-jp', 'ko-kr'];
        if (!in_array($lang, $supportedLanguages)) {
            $lang = 'zh-cn'; // 默认中文
        }
        
        return $lang;
    }
    
    /**
     * 获取浏览器语言
     */
    private static function getBrowserLanguage()
    {
        $acceptLanguage = Request::header('Accept-Language', '');
        
        if (empty($acceptLanguage)) {
            return 'zh-cn';
        }
        
        // 解析Accept-Language头
        $languages = [];
        $parts = explode(',', $acceptLanguage);
        
        foreach ($parts as $part) {
            $part = trim($part);
            $semicolonPos = strpos($part, ';');
            
            if ($semicolonPos !== false) {
                $lang = substr($part, 0, $semicolonPos);
                $quality = substr($part, $semicolonPos + 1);
                $quality = substr($quality, 2); // 去掉 "q="
            } else {
                $lang = $part;
                $quality = 1.0;
            }
            
            $languages[$lang] = floatval($quality);
        }
        
        // 按质量排序
        arsort($languages);
        
        // 获取最高质量的语言
        $browserLang = key($languages);
        
        // 映射到支持的语言
        $langMap = [
            'zh' => 'zh-cn',
            'zh-cn' => 'zh-cn',
            'zh-tw' => 'zh-tw',
            'zh-hk' => 'zh-tw',
            'en' => 'en-us',
            'en-us' => 'en-us',
            'ja' => 'ja-jp',
            'ja-jp' => 'ja-jp',
            'ko' => 'ko-kr',
            'ko-kr' => 'ko-kr',
        ];
        
        return $langMap[$browserLang] ?? 'zh-cn';
    }
    
    /**
     * 设置语言
     */
    public static function setLanguage($lang)
    {
        $supportedLanguages = ['zh-cn', 'zh-tw', 'en-us', 'ja-jp', 'ko-kr'];
        
        if (in_array($lang, $supportedLanguages)) {
            Session::set('language', $lang);
            return true;
        }
        
        return false;
    }
    
    /**
     * 获取翻译文本
     */
    public static function translate($key, $params = [], $lang = '')
    {
        if (empty($lang)) {
            $lang = self::getCurrentLanguage();
        }
        
        // 获取语言包
        $langFile = app_path() . 'lang/' . $lang . '.php';
        
        if (!file_exists($langFile)) {
            // 如果语言文件不存在，使用默认语言
            $lang = 'zh-cn';
            $langFile = app_path() . 'lang/' . $lang . '.php';
        }
        
        $translations = include $langFile;
        
        // 获取翻译
        $text = $translations[$key] ?? $key;
        
        // 替换参数
        if (!empty($params) && is_array($params)) {
            foreach ($params as $key => $value) {
                $text = str_replace('{' . $key . '}', $value, $text);
            }
        }
        
        return $text;
    }
    
    /**
     * 获取支持的语言列表
     */
    public static function getSupportedLanguages()
    {
        return [
            'zh-cn' => [
                'name' => '简体中文',
                'native_name' => '简体中文',
                'code' => 'zh-cn',
                'flag' => '🇨🇳'
            ],
            'zh-tw' => [
                'name' => '繁體中文',
                'native_name' => '繁體中文',
                'code' => 'zh-tw',
                'flag' => '🇹🇼'
            ],
            'en-us' => [
                'name' => 'English',
                'native_name' => 'English',
                'code' => 'en-us',
                'flag' => '🇺🇸'
            ],
            'ja-jp' => [
                'name' => 'Japanese',
                'native_name' => '日本語',
                'code' => 'ja-jp',
                'flag' => '🇯🇵'
            ],
            'ko-kr' => [
                'name' => 'Korean',
                'native_name' => '한국어',
                'code' => 'ko-kr',
                'flag' => '🇰🇷'
            ]
        ];
    }
}
```

### 3. 创建国际化中间件

创建`app/middleware/I18nMiddleware.php`：
```php
<?php
namespace app\middleware;

use app\service\I18nService;
use think\Request;

class I18nMiddleware
{
    /**
     * 处理请求
     */
    public function handle(Request $request, \Closure $next)
    {
        // 设置当前语言
        $lang = I18nService::getCurrentLanguage();
        
        // 将语言传递给视图
        $request->lang = $lang;
        
        // 设置语言cookie（有效期为30天）
        cookie('think_var', $lang, 30 * 24 * 3600);
        
        return $next($request);
    }
}
```

### 4. 更新证书验证服务类

更新`app/service/CertificateVerificationService.php`，添加国际化支持：
```php
<?php
namespace app\service;

use app\model\Certificate;
use app\service\I18nService;
use think\facade\Db;

class CertificateVerificationService
{
    /**
     * 根据证书编号验证证书
     */
    public static function verifyCertificate($certificateNo, $lang = '')
    {
        if (empty($lang)) {
            $lang = I18nService::getCurrentLanguage();
        }
        
        if (empty($certificateNo)) {
            return [
                'code' => 400, 
                'msg' => I18nService::translate('msg_certificate_no_empty', [], $lang)
            ];
        }
        
        // 查询证书信息
        $certificate = Certificate::where('certificate_no', $certificateNo)
                               ->with(['user', 'ship'])
                               ->find();
        
        if (!$certificate) {
            return [
                'code' => 404, 
                'msg' => I18nService::translate('no_certificate', [], $lang)
            ];
        }
        
        // 检查证书状态
        $statusText = I18nService::translate('unknown', [], $lang);
        $statusColor = 'secondary';
        
        if ($certificate->status == 1) {
            $statusText = I18nService::translate('valid', [], $lang);
            $statusColor = 'success';
        } elseif ($certificate->status == 2) {
            $statusText = I18nService::translate('expired', [], $lang);
            $statusColor = 'danger';
        } elseif ($certificate->status == 3) {
            $statusText = I18nService::translate('archived', [], $lang);
            $statusColor = 'secondary';
        }
        
        // 检查是否即将到期
        $isExpiring = false;
        if ($certificate->expire_date) {
            $expireDate = new \DateTime($certificate->expire_date);
            $today = new \DateTime();
            $interval = $today->diff($expireDate);
            
            if ($interval->days > 0 && $interval->days <= 30) {
                $isExpiring = true;
            }
        }
        
        // 记录验证日志
        self::logVerification($certificate->id, $certificateNo);
        
        return [
            'code' => 200,
            'msg' => I18nService::translate('verification_passed', [], $lang),
            'data' => [
                'id' => $certificate->id,
                'certificate_name' => $certificate->certificate_name,
                'certificate_no' => $certificate->certificate_no,
                'certificate_type' => $certificate->certificate_type,
                'issue_date' => $certificate->issue_date,
                'expire_date' => $certificate->expire_date,
                'issue_authority' => $certificate->issue_authority,
                'status' => $certificate->status,
                'status_text' => $statusText,
                'status_color' => $statusColor,
                'is_expiring' => $isExpiring,
                'ship_name' => $certificate->ship ? $certificate->ship->ship_name : '',
                'owner_name' => $certificate->user ? $certificate->user->real_name : '',
                'verify_time' => date('Y-m-d H:i:s')
            ]
        ];
    }
    
    // ... 其他方法保持不变 ...
}
```

### 5. 更新证书验证控制器

更新`app/controller/Verification.php`，添加国际化支持：
```php
<?php
namespace app\controller;

use app\service\CertificateVerificationService;
use app\service\I18nService;
use think\facade\View;

class Verification extends BaseController
{
    /**
     * 证书验证页面
     */
    public function index()
    {
        $lang = I18nService::getCurrentLanguage();
        $supportedLanguages = I18nService::getSupportedLanguages();
        
        return View::fetch('verification/index', [
            'lang' => $lang,
            'supportedLanguages' => $supportedLanguages
        ]);
    }
    
    /**
     * 切换语言
     */
    public function switchLanguage()
    {
        $lang = input('post.lang');
        
        if (I18nService::setLanguage($lang)) {
            return json([
                'code' => 200,
                'msg' => I18nService::translate('success', [], $lang)
            ]);
        } else {
            return json([
                'code' => 400,
                'msg' => I18nService::translate('error', [], $lang)
            ]);
        }
    }
    
    /**
     * 执行证书验证
     */
    public function verify()
    {
        $certificateNo = input('post.certificate_no');
        $lang = input('post.lang', I18nService::getCurrentLanguage());
        
        $result = CertificateVerificationService::verifyCertificate($certificateNo, $lang);
        
        return json($result);
    }
    
    // ... 其他方法保持不变 ...
}
```

### 6. 更新证书验证视图

#### 6.1 更新验证页面
更新`app/view/verification/index.html`，添加国际化支持：
```html
<!DOCTYPE html>
<html lang="{$lang|default='zh-cn'}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{:I18nService::translate('verification')} - {:I18nService::translate('site_name')}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/css/custom.css" rel="stylesheet">
    <style>
        /* 样式保持不变，添加语言切换器样式 */
        .language-switcher {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
        
        .language-dropdown {
            min-width: 120px;
        }
        
        @media (max-width: 768px) {
            .language-switcher {
                top: 10px;
                right: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- 语言切换器 -->
    <div class="language-switcher">
        <div class="dropdown">
            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" id="languageDropdown" data-bs-toggle="dropdown">
                {$supportedLanguages[$lang]['flag']} {$supportedLanguages[$lang]['native_name']}
            </button>
            <ul class="dropdown-menu language-dropdown">
                {foreach $supportedLanguages as $code => $language}
                <li>
                    <a class="dropdown-item language-option" href="#" data-lang="{$code}">
                        {$language['flag']} {$language['native_name']}
                    </a>
                </li>
                {/foreach}
            </ul>
        </div>
    </div>
    
    <div class="verification-container">
        <div class="verification-header">
            <h1><i class="bi bi-shield-check me-2"></i>{:I18nService::translate('verification')}</h1>
            <p>{:I18nService::translate('verification_subtitle')}</p>
        </div>
        
        <div class="card verification-card">
            <div class="search-box">
                <input type="text" class="form-control search-input" id="certificateNo" placeholder="{:I18nService::translate('certificate_no_placeholder')}" maxlength="100">
                <button class="btn btn-primary search-button" id="searchBtn">
                    <i class="bi bi-search"></i>
                </button>
            </div>
            
            <div class="qr-section">
                <p class="mb-2">{:I18nService::translate('scan_qr_code')}</p>
                <div class="qr-code">
                    <img src="/images/qr-code.png" alt="{:I18nService::translate('scan_qr_code')}" class="img-fluid">
                </div>
                <p class="text-muted small mt-2">{:I18nService::translate('scan_qr_code_desc')}</p>
            </div>
        </div>
        
        <div class="card verification-steps">
            <h5 class="mb-3">{:I18nService::translate('verification_steps')}</h5>
            <div class="step-item">
                <div class="step-number">1</div>
                <div>{:I18nService::translate('step_input')}</div>
            </div>
            <div class="step-item">
                <div class="step-number">2</div>
                <div>{:I18nService::translate('step_click')}</div>
            </div>
            <div class="step-item">
                <div class="step-number">3</div>
                <div>{:I18nService::translate('step_view')}</div>
            </div>
        </div>
        
        <div class="loading" id="loading">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">{:I18nService::translate('verifying')}</span>
            </div>
            <p class="mt-2">{:I18nService::translate('verifying')}</p>
        </div>
        
        <div class="result-container" id="resultContainer">
            <!-- 验证结果将通过JavaScript加载 -->
        </div>
        
        <div class="text-center mt-4">
            <a href="/" class="btn btn-outline-secondary">
                <i class="bi bi-house me-1"></i>{:I18nService::translate('btn_back_home')}
            </a>
        </div>
    </div>
    
    <script>
        // 定义翻译函数
        const translations = {
            // 从后端获取翻译文本
            '{:I18nService::translate("certificate_no_placeholder')}': '{:I18nService::translate("certificate_no_placeholder")}',
            '{:I18nService::translate("msg_certificate_no_empty")}': '{:I18nService::translate("msg_certificate_no_empty")}',
            '{:I18nService::translate("verifying")}': '{:I18nService::translate("verifying")}',
            '{:I18nService::translate("verification_passed")}': '{:I18nService::translate("verification_passed")}',
            '{:I18nService::translate("verification_failed")}': '{:I18nService::translate("verification_failed")}',
            '{:I18nService::translate("no_certificate")}': '{:I18nService::translate("no_certificate")}',
            '{:I18nService::translate("msg_verification_failed")}': '{:I18nService::translate("msg_verification_failed")}',
            '{:I18nService::translate("valid")}': '{:I18nService::translate("valid")}',
            '{:I18nService::translate("expired")}': '{:I18nService::translate("expired")}',
            '{:I18nService::translate("archived")}': '{:I18nService::translate("archived")}',
            '{:I18nService::translate("verify_time")}': '{:I18nService::translate("verify_time")}',
            '{:I18nService::translate("expiring_soon_desc")}': '{:I18nService::translate("expiring_soon_desc")}',
            '{:I18nService::translate("btn_print_result")}': '{:I18nService::translate("btn_print_result")}',
            '{:I18nService::translate("btn_share")}': '{:I18nService::translate("btn_share")}',
            '{:I18nService::translate("msg_link_copied")}': '{:I18nService::translate("msg_link_copied")}'
        };
        
        function t(key) {
            return translations[key] || key;
        }
        
        $(document).ready(function() {
            // 语言切换
            $('.language-option').on('click', function(e) {
                e.preventDefault();
                const lang = $(this).data('lang');
                
                $.post('/verification/switchLanguage', {
                    lang: lang
                }, function(data) {
                    if (data.code === 200) {
                        location.reload();
                    }
                });
            });
            
            // 搜索按钮点击事件
            $('#searchBtn').on('click', function() {
                verifyCertificate();
            });
            
            // 输入框回车事件
            $('#certificateNo').on('keypress', function(e) {
                if (e.which === 13) {
                    verifyCertificate();
                }
            });
            
            // 从URL获取证书编号（如果有）
            const urlParams = new URLSearchParams(window.location.search);
            const certificateNo = urlParams.get('certificate_no');
            if (certificateNo) {
                $('#certificateNo').val(certificateNo);
                verifyCertificate();
            }
        });
        
        function verifyCertificate() {
            const certificateNo = $('#certificateNo').val().trim();
            
            if (!certificateNo) {
                showMessage(t('msg_certificate_no_empty'), 'warning');
                return;
            }
            
            // 显示加载状态
            $('#loading').show();
            $('#resultContainer').hide();
            
            // 发送验证请求
            $.post('/verification/verify', {
                certificate_no: certificateNo,
                lang: '{$lang}'
            }, function(data) {
                $('#loading').hide();
                
                if (data.code === 200) {
                    showResult(data.data);
                } else {
                    showError(data.msg);
                }
            }).fail(function() {
                $('#loading').hide();
                showError(t('msg_verification_failed'));
            });
        }
        
        function showResult(data) {
            const statusClass = data.status === 1 ? 'success' : 
                                data.status === 2 ? 'expired' : 
                                'archived';
            
            const resultHtml = `
                <div class="card certificate-card ${statusClass}">
                    <div class="card-header bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">${t('verification_result')}</h5>
                            <span class="badge bg-${data.status_color}">${data.status_text}</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>${t('certificate_name')}：</strong>${data.certificate_name}</p>
                                <p><strong>${t('certificate_no')}：</strong>${data.certificate_no}</p>
                                <p><strong>${t('certificate_type')}：</strong>${data.certificate_type}</p>
                                <p><strong>${t('issue_authority')}：</strong>${data.issue_authority || '-'}</p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>${t('issue_date')}：</strong>${data.issue_date || '-'}</p>
                                <p><strong>${t('expire_date')}：</strong>${data.expire_date || '-'}</p>
                                <p><strong>${t('ship_name')}：</strong>${data.ship_name || '-'}</p>
                                <p><strong>${t('owner_name')}：</strong>${data.owner_name || '-'}</p>
                            </div>
                        </div>
                        ${data.is_expiring ? `<div class="alert alert-warning mt-3"><i class="bi bi-exclamation-triangle me-1"></i>${t('expiring_soon_desc')}</div>` : ''}
                        <div class="alert alert-info mt-3">
                            <i class="bi bi-info-circle me-1"></i>
                            ${t('verify_time')}：${data.verify_time}
                        </div>
                        <div class="text-center mt-3">
                            <button class="btn btn-primary" onclick="printResult()">
                                <i class="bi bi-printer me-1"></i>${t('btn_print_result')}
                            </button>
                            <button class="btn btn-outline-secondary ms-2" onclick="shareResult()">
                                <i class="bi bi-share me-1"></i>${t('btn_share')}
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            $('#resultContainer').html(resultHtml).show();
            
            // 滚动到结果区域
            $('html, body').animate({
                scrollTop: $('#resultContainer').offset().top - 20
            }, 500);
        }
        
        function showError(message) {
            const resultHtml = `
                <div class="alert alert-danger" role="alert">
                    <h4 class="alert-heading"><i class="bi bi-exclamation-triangle me-2"></i>${t('verification_failed')}</h4>
                    <p>${message}</p>
                    <hr>
                    <p class="mb-0">${t('check_certificate_no')}</p>
                </div>
            `;
            
            $('#resultContainer').html(resultHtml).show();
        }
        
        function showMessage(message, type) {
            const alertClass = type === 'success' ? 'alert-success' : 
                               type === 'error' ? 'alert-danger' : 
                               type === 'warning' ? 'alert-warning' : 'alert-info';
            
            const alert = `
                <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            
            $('.verification-container').prepend(alert);
            
            setTimeout(function() {
                $('.alert').alert('close');
            }, 3000);
        }
        
        function printResult() {
            window.print();
        }
        
        function shareResult() {
            const certificateNo = $('#certificateNo').val();
            const url = window.location.origin + '/verification/result?certificate_no=' + encodeURIComponent(certificateNo);
            
            if (navigator.share) {
                navigator.share({
                    title: t('verification_result'),
                    text: t('certificate_no') + ': ' + certificateNo,
                    url: url
                });
            } else {
                // 复制链接到剪贴板
                const tempInput = document.createElement('input');
                tempInput.value = url;
                document.body.appendChild(tempInput);
                tempInput.select();
                document.execCommand('copy');
                document.body.removeChild(tempInput);
                
                showMessage(t('msg_link_copied'), 'success');
            }
        }
    </script>
</body>
</html>
```

### 7. 配置中间件

在`middleware.php`中注册国际化中间件：
```php
return [
    'alias'    => [
        'auth' => app\middleware\AuthMiddleware::class,
        'admin' => app\middleware\AdminMiddleware::class,
        'i18n' => app\middleware\I18nMiddleware::class,
    ],
    'priority' => [
        think\middleware\SessionInit::class,
        app\middleware\I18nMiddleware::class,
        app\middleware\AuthMiddleware::class,
        app\middleware\AdminMiddleware::class,
    ],
];
```

### 8. 更新验证路由

在`route/app.php`中更新验证路由，添加国际化中间件：
```php
// 证书验证路由（无需登录）
Route::group('verification', function () {
    Route::get('/', 'Verification/index')->middleware('i18n');
    Route::post('/verify', 'Verification/verify')->middleware('i18n');
    Route::get('/result', 'Verification/result')->middleware('i18n');
    Route::post('/switchLanguage', 'Verification/switchLanguage')->middleware('i18n');
    
    // 带语言参数的路由
    Route::get('/{lang}', function($lang) {
        app\service\I18nService::setLanguage($lang);
        return redirect('/verification');
    })->where('lang', '[a-z]{2}-[a-z]{2}');
});
```

## 交付物

1. 国际化配置文件（5种语言）
2. 国际化服务类
3. 国际化中间件
4. 更新的证书验证服务类
5. 更新的证书验证控制器
6. 更新的证书验证页面
7. 更新的路由配置

## 验收标准

1. ✅ 支持多语言切换功能正常
2. ✅ 证书编号验证功能正常
3. ✅ 二维码扫描验证功能正常
4. ✅ 验证结果展示正确
5. ✅ 浏览器语言自动识别正常
6. ✅ 语言偏好保存正常
7. ✅ 移动端适配正常

## 注意事项

1. **语言包维护**：需要定期更新和维护语言包，确保翻译准确性
2. **性能优化**：语言包加载需要考虑性能优化，可以使用缓存机制
3. **SEO优化**：多语言URL需要考虑SEO优化，添加hreflang标签
4. **测试覆盖**：需要测试各种语言环境下的功能正常性
5. **用户体验**：语言切换应该流畅，不影响用户操作流程

---

完成此任务后，证书验证功能将支持多语言国际化，为不同国家和地区的用户提供本地化的验证体验。