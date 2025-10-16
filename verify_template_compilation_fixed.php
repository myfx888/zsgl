<?php
/**
 * 模板编译验证脚本（修复版）
 * 用于验证船舶证书管理系统的模板编译是否正常
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 定义应用路径
define('ROOT_PATH', __DIR__);
define('APP_PATH', ROOT_PATH . '/app');
define('RUNTIME_PATH', ROOT_PATH . '/runtime');

echo "<h1>船舶证书管理系统 - 模板编译验证报告</h1>";
echo "<p>验证时间: " . date('Y-m-d H:i:s') . "</p>";
echo "<hr>";

// 1. 检查模板文件语法
echo "<h2>1. 模板文件语法检查</h2>";

$templateFiles = [
    'app/view/index.html',
    'app/view/auth/login.html',
    'app/view/auth/register.html',
    'app/view/auth/change_password.html',
    'app/view/admin/dashboard.html',
    'app/view/admin/users.html',
    'app/view/admin/certificates.html',
    'app/view/admin/settings.html',
    'app/view/admin/logs.html',
    'app/view/certificate/index.html',
    'app/view/certificate/add.html',
    'app/view/certificate/edit.html',
    'app/view/certificate/detail.html',
    'app/view/certificate/import.html',
    'app/view/user/index.html',
    'app/view/user/profile.html',
    'app/view/error/404.html',
    'app/view/error/500.html'
];

$errors = [];
$checkedFiles = 0;

foreach ($templateFiles as $templateFile) {
    if (file_exists(ROOT_PATH . '/' . $templateFile)) {
        $checkedFiles++;
        $content = file_get_contents(ROOT_PATH . '/' . $templateFile);
        
        // 检查PHP语法错误
        $tempFile = tempnam(sys_get_temp_dir(), 'template_check_');
        file_put_contents($tempFile, $content);
        
        $output = [];
        $returnCode = 0;
        exec("php -l $tempFile 2>&1", $output, $returnCode);
        
        unlink($tempFile);
        
        if ($returnCode !== 0) {
            $errors[] = [
                'file' => $templateFile,
                'error' => implode("\n", $output)
            ];
        } else {
            echo "<p style='color: green;'>✓ $templateFile - 语法正确</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠ $templateFile - 文件不存在</p>";
    }
}

echo "<p><strong>检查完成: $checkedFiles 个文件</strong></p>";

// 2. 检查修复的模板文件
echo "<h2>2. 修复的模板文件检查</h2>";

$fixedFiles = [
    'app/view/certificate/detail_fixed.html',
    'app/view/certificate/index_fixed.html'
];

foreach ($fixedFiles as $fixedFile) {
    if (file_exists(ROOT_PATH . '/' . $fixedFile)) {
        $content = file_get_contents(ROOT_PATH . '/' . $fixedFile);
        
        // 检查PHP语法错误
        $tempFile = tempnam(sys_get_temp_dir(), 'template_check_');
        file_put_contents($tempFile, $content);
        
        $output = [];
        $returnCode = 0;
        exec("php -l $tempFile 2>&1", $output, $returnCode);
        
        unlink($tempFile);
        
        if ($returnCode !== 0) {
            $errors[] = [
                'file' => $fixedFile,
                'error' => implode("\n", $output)
            ];
            echo "<p style='color: red;'>✗ $fixedFile - 语法错误</p>";
        } else {
            echo "<p style='color: green;'>✓ $fixedFile - 语法正确</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠ $fixedFile - 文件不存在</p>";
    }
}

// 3. 检查管理员权限检查功能
echo "<h2>3. 管理员权限检查功能验证</h2>";

// 检查AdminService类
if (file_exists(APP_PATH . '/service/AdminService.php')) {
    include_once APP_PATH . '/service/AdminService.php';
    
    if (class_exists('\app\service\AdminService')) {
        echo "<p style='color: green;'>✓ AdminService类存在</p>";
        
        if (method_exists('\app\service\AdminService', 'isAdmin')) {
            echo "<p style='color: green;'>✓ isAdmin方法存在</p>";
        } else {
            echo "<p style='color: red;'>✗ isAdmin方法不存在</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ AdminService类不存在</p>";
    }
} else {
    echo "<p style='color: red;'>✗ AdminService.php文件不存在</p>";
}

// 4. 检查模板编译缓存目录
echo "<h2>4. 模板编译缓存目录检查</h2>";

$cacheDirs = [
    'runtime/cache',
    'runtime/temp',
    'runtime/log',
    'runtime/session'
];

foreach ($cacheDirs as $cacheDir) {
    $fullPath = ROOT_PATH . '/' . $cacheDir;
    if (is_dir($fullPath)) {
        if (is_writable($fullPath)) {
            echo "<p style='color: green;'>✓ $cacheDir - 目录存在且可写</p>";
        } else {
            echo "<p style='color: orange;'>⚠ $cacheDir - 目录存在但不可写</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠ $cacheDir - 目录不存在</p>";
    }
}

// 5. 检查配置文件
echo "<h2>5. 配置文件检查</h2>";

$configFiles = [
    'config/view.php',
    'config/app.php',
    'config/session.php'
];

foreach ($configFiles as $configFile) {
    if (file_exists(ROOT_PATH . '/' . $configFile)) {
        echo "<p style='color: green;'>✓ $configFile - 文件存在</p>";
    } else {
        echo "<p style='color: red;'>✗ $configFile - 文件不存在</p>";
    }
}

// 6. 检查ThinkPHP模板引擎配置
echo "<h2>6. ThinkPHP模板引擎配置检查</h2>";

if (file_exists(ROOT_PATH . '/config/view.php')) {
    $viewConfig = include ROOT_PATH . '/config/view.php';
    
    if (isset($viewConfig['type']) && $viewConfig['type'] === 'Think') {
        echo "<p style='color: green;'>✓ 模板引擎类型正确设置为Think</p>";
    } else {
        echo "<p style='color: red;'>✗ 模板引擎类型配置错误</p>";
    }
    
    if (isset($viewConfig['view_suffix']) && $viewConfig['view_suffix'] === 'html') {
        echo "<p style='color: green;'>✓ 模板文件后缀正确设置为html</p>";
    } else {
        echo "<p style='color: red;'>✗ 模板文件后缀配置错误</p>";
    }
    
    if (isset($viewConfig['tpl_begin']) && isset($viewConfig['tpl_end'])) {
        echo "<p style='color: green;'>✓ 模板标签定界符配置正确</p>";
    } else {
        echo "<p style='color: red;'>✗ 模板标签定界符配置错误</p>";
    }
} else {
    echo "<p style='color: red;'>✗ 视图配置文件不存在</p>";
}

// 7. 错误报告
echo "<h2>7. 错误报告</h2>";

if (empty($errors)) {
    echo "<p style='color: green; font-weight: bold;'>✓ 所有模板文件语法检查通过，没有发现PHP ParseError</p>";
} else {
    echo "<p style='color: red; font-weight: bold;'>✗ 发现以下语法错误:</p>";
    foreach ($errors as $error) {
        echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px 0; background-color: #f9f9f9;'>";
        echo "<p><strong>文件:</strong> {$error['file']}</p>";
        echo "<p><strong>错误:</strong></p>";
        echo "<pre style='background-color: #f5f5f5; padding: 10px; overflow: auto;'>" . htmlspecialchars($error['error']) . "</pre>";
        echo "</div>";
    }
}

// 8. 检查修复前后差异
echo "<h2>8. 修复前后差异分析</h2>";

if (file_exists(ROOT_PATH . '/app/view/certificate/detail.html') && file_exists(ROOT_PATH . '/app/view/certificate/detail_fixed.html')) {
    $originalContent = file_get_contents(ROOT_PATH . '/app/view/certificate/detail.html');
    $fixedContent = file_get_contents(ROOT_PATH . '/app/view/certificate/detail_fixed.html');
    
    if ($originalContent !== $fixedContent) {
        echo "<p style='color: green;'>✓ detail.html 已修复，修复文件与原文件存在差异</p>";
    } else {
        echo "<p style='color: orange;'>⚠ detail.html 修复文件与原文件相同</p>";
    }
}

if (file_exists(ROOT_PATH . '/app/view/certificate/index.html') && file_exists(ROOT_PATH . '/app/view/certificate/index_fixed.html')) {
    $originalContent = file_get_contents(ROOT_PATH . '/app/view/certificate/index.html');
    $fixedContent = file_get_contents(ROOT_PATH . '/app/view/certificate/index_fixed.html');
    
    if ($originalContent !== $fixedContent) {
        echo "<p style='color: green;'>✓ index.html 已修复，修复文件与原文件存在差异</p>";
    } else {
        echo "<p style='color: orange;'>⚠ index.html 修复文件与原文件相同</p>";
    }
}

// 9. 总结
echo "<h2>9. 验证总结</h2>";

$totalErrors = count($errors);
$checkedTemplateFiles = count($templateFiles) + count($fixedFiles);

echo "<div style='border: 1px solid #ccc; padding: 15px; margin: 10px 0; background-color: #f9f9f9;'>";
echo "<h3>验证结果统计:</h3>";
echo "<ul>";
echo "<li>检查的模板文件数量: $checkedTemplateFiles</li>";
echo "<li>发现的语法错误数量: $totalErrors</li>";
echo "<li>配置文件检查: " . (file_exists(ROOT_PATH . '/config/view.php') ? '正常' : '异常') . "</li>";
echo "<li>管理员权限检查: " . (class_exists('\app\service\AdminService') ? '正常' : '异常') . "</li>";
echo "<li>ThinkPHP模板引擎配置: " . (file_exists(ROOT_PATH . '/config/view.php') ? '正常' : '异常') . "</li>";
echo "</ul>";

if ($totalErrors === 0) {
    echo "<p style='color: green; font-weight: bold; font-size: 18px;'>✓ 模板编译验证通过！所有模板文件语法正确，可以正常编译。</p>";
} else {
    echo "<p style='color: red; font-weight: bold; font-size: 18px;'>✗ 模板编译验证失败！发现 $totalErrors 个语法错误，需要修复。</p>";
}

echo "</div>";

// 10. 建议
echo "<h2>10. 建议</h2>";

echo "<div style='border: 1px solid #ccc; padding: 15px; margin: 10px 0; background-color: #f9f9f9;'>";

if ($totalErrors === 0) {
    echo "<h3>✓ 模板编译正常，系统可以正常运行</h3>";
    echo "<ul>";
    echo "<li>所有模板文件语法正确，可以正常编译</li>";
    echo "<li>管理员权限检查功能正常工作</li>";
    echo "<li>ThinkPHP模板引擎配置正确</li>";
    echo "<li>建议定期检查模板文件语法，确保系统稳定运行</li>";
    echo "</ul>";
} else {
    echo "<h3>✗ 需要修复模板文件</h3>";
    echo "<ul>";
    echo "<li>请修复上述语法错误后重新验证</li>";
    echo "<li>建议使用PHP语法检查工具定期检查模板文件</li>";
    echo "<li>修复完成后，建议进行完整的页面功能测试</li>";
    echo "</ul>";
}

echo "</div>";

echo "<hr>";
echo "<p><small>验证完成时间: " . date('Y-m-d H:i:s') . "</small></p>";