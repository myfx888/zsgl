<?php
/**
 * 最终的文件上传测试脚本
 */

// 模拟登录
function simulateLogin() {
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query([
                'username' => 'admin',
                'password' => 'admin123'
            ])
        ]
    ]);
    
    $response = @file_get_contents('http://localhost:8080/auth/login', false, $context);
    
    if ($response === false) {
        return [
            'success' => false,
            'message' => '登录请求失败'
        ];
    }
    
    return [
        'success' => true,
        'message' => '登录请求已发送'
    ];
}

// 创建一个简单的文本文件用于测试
function createTestFile() {
    $filePath = __DIR__ . '/test_upload.txt';
    $content = "This is a test file for upload testing.\nCreated at: " . date('Y-m-d H:i:s') . "\n";
    file_put_contents($filePath, $content);
    return $filePath;
}

// 检查证书添加页面是否可以访问
function testCertificatePageAccess() {
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "User-Agent: PHP Test Script\r\n" .
                        "Cookie: PHPSESSID=test_session\r\n"
        ]
    ]);
    
    $response = @file_get_contents('http://localhost:8080/certificate/add', false, $context);
    
    if ($response === false) {
        return [
            'success' => false,
            'message' => '无法访问证书添加页面'
        ];
    }
    
    // 检查页面是否包含文件上传相关的HTML元素
    $hasFileUploadArea = strpos($response, 'file-upload-area') !== false;
    $hasUploadScript = strpos($response, 'uploadFile') !== false;
    $hasUploadEndpoint = strpos($response, '/certificate/uploadFile') !== false;
    
    return [
        'success' => true,
        'has_file_upload_area' => $hasFileUploadArea,
        'has_upload_script' => $hasUploadScript,
        'has_upload_endpoint' => $hasUploadEndpoint,
        'message' => '证书添加页面访问成功'
    ];
}

// 检查上传目录是否存在并且可写
function checkUploadDirectory() {
    $uploadDir = __DIR__ . '/public/uploads';
    
    if (!is_dir($uploadDir)) {
        return [
            'success' => false,
            'message' => '上传目录不存在'
        ];
    }
    
    if (!is_writable($uploadDir)) {
        return [
            'success' => false,
            'message' => '上传目录不可写'
        ];
    }
    
    return [
        'success' => true,
        'message' => '上传目录正常'
    ];
}

// 检查文件上传服务的代码
function checkFileUploadService() {
    $serviceFile = __DIR__ . '/app/service/FileUploadService.php';
    
    if (!file_exists($serviceFile)) {
        return [
            'success' => false,
            'message' => 'FileUploadService.php 不存在'
        ];
    }
    
    $serviceContent = file_get_contents($serviceFile);
    
    $checks = [
        'has_upload_method' => strpos($serviceContent, 'public static function uploadFile') !== false,
        'has_validation' => strpos($serviceContent, '$allowedTypes') !== false,
        'has_size_check' => strpos($serviceContent, 'getSize') !== false,
        'has_error_handling' => strpos($serviceContent, 'try') !== false,
        'has_logging' => strpos($serviceContent, 'Log::') !== false
    ];
    
    return [
        'success' => true,
        'checks' => $checks,
        'message' => 'FileUploadService.php 检查完成'
    ];
}

// 检查证书控制器的代码
function checkCertificateController() {
    $controllerFile = __DIR__ . '/app/controller/CertificateController.php';
    
    if (!file_exists($controllerFile)) {
        return [
            'success' => false,
            'message' => 'CertificateController.php 不存在'
        ];
    }
    
    $controllerContent = file_get_contents($controllerFile);
    
    $checks = [
        'has_upload_method' => strpos($controllerContent, 'public function uploadFile') !== false,
        'has_file_import' => strpos($controllerContent, 'use app\\service\\FileUploadService') !== false,
        'has_error_handling' => strpos($controllerContent, 'try') !== false,
        'has_response_handling' => strpos($controllerContent, 'return $this->success') !== false
    ];
    
    return [
        'success' => true,
        'checks' => $checks,
        'message' => 'CertificateController.php 检查完成'
    ];
}

// 模拟文件上传请求
function testFileUpload($filePath) {
    $boundary = '----WebKitFormBoundary' . substr(md5(microtime()), 0, 16);
    
    // 读取文件内容
    $fileContent = file_get_contents($filePath);
    
    $postdata = "--$boundary\r\n";
    $postdata .= "Content-Disposition: form-data; name=\"file\"; filename=\"" . basename($filePath) . "\"\r\n";
    $postdata .= "Content-Type: text/plain\r\n\r\n";
    $postdata .= $fileContent . "\r\n";
    $postdata .= "--$boundary--\r\n";

    $headers = "POST /certificate/uploadFile HTTP/1.1\r\n";
    $headers .= "Host: localhost:8080\r\n";
    $headers .= "Content-Type: multipart/form-data; boundary=$boundary\r\n";
    $headers .= "Content-Length: " . strlen($postdata) . "\r\n";
    $headers .= "Cookie: PHPSESSID=test_session\r\n\r\n";

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => $headers,
            'content' => $postdata
        ]
    ]);

    $response = @file_get_contents('http://localhost:8080/certificate/uploadFile', false, $context);

    if ($response !== false) {
        return [
            'success' => true,
            'response' => $response
        ];
    } else {
        return [
            'success' => false,
            'message' => '上传请求失败'
        ];
    }
}

// 主测试流程
echo "=== 证书添加页面文件上传功能测试 ===\n\n";

// 1. 检查服务器状态
echo "1. 检查服务器状态...\n";
$serverCheck = @file_get_contents('http://localhost:8080');
if ($serverCheck === false) {
    echo "   ✗ 错误：服务器未运行\n";
    exit(1);
}
echo "   ✓ 服务器正常运行\n\n";

// 2. 检查上传目录
echo "2. 检查上传目录...\n";
$uploadDirCheck = checkUploadDirectory();
if ($uploadDirCheck['success']) {
    echo "   ✓ " . $uploadDirCheck['message'] . "\n\n";
} else {
    echo "   ✗ " . $uploadDirCheck['message'] . "\n\n";
}

// 3. 检查FileUploadService
echo "3. 检查FileUploadService...\n";
$serviceCheck = checkFileUploadService();
if ($serviceCheck['success']) {
    echo "   ✓ " . $serviceCheck['message'] . "\n";
    foreach ($serviceCheck['checks'] as $check => $result) {
        echo "   ✓ " . str_replace('_', ' ', $check) . ": " . ($result ? '是' : '否') . "\n";
    }
    echo "\n";
} else {
    echo "   ✗ " . $serviceCheck['message'] . "\n\n";
}

// 4. 检查CertificateController
echo "4. 检查CertificateController...\n";
$controllerCheck = checkCertificateController();
if ($controllerCheck['success']) {
    echo "   ✓ " . $controllerCheck['message'] . "\n";
    foreach ($controllerCheck['checks'] as $check => $result) {
        echo "   ✓ " . str_replace('_', ' ', $check) . ": " . ($result ? '是' : '否') . "\n";
    }
    echo "\n";
} else {
    echo "   ✗ " . $controllerCheck['message'] . "\n\n";
}

// 5. 尝试登录
echo "5. 尝试登录...\n";
$loginResult = simulateLogin();
if ($loginResult['success']) {
    echo "   ✓ " . $loginResult['message'] . "\n\n";
} else {
    echo "   ✗ " . $loginResult['message'] . "\n\n";
}

// 6. 访问证书添加页面
echo "6. 访问证书添加页面...\n";
$pageCheck = testCertificatePageAccess();
if ($pageCheck['success']) {
    echo "   ✓ " . $pageCheck['message'] . "\n";
    if ($pageCheck['has_file_upload_area']) {
        echo "   ✓ 包含文件上传区域\n";
    } else {
        echo "   ⚠ 可能被重定向到登录页面（需要先登录）\n";
    }
    echo "   ✓ 包含上传脚本: " . ($pageCheck['has_upload_script'] ? '是' : '否') . "\n";
    echo "   ✓ 包含上传端点: " . ($pageCheck['has_upload_endpoint'] ? '是' : '否') . "\n\n";
} else {
    echo "   ✗ " . $pageCheck['message'] . "\n\n";
}

// 7. 创建测试文件
echo "7. 创建测试文件...\n";
$testFile = createTestFile();
echo "   ✓ 测试文件已创建: " . basename($testFile) . "\n\n";

// 8. 测试文件上传
echo "8. 测试文件上传...\n";
$uploadResult = testFileUpload($testFile);
if ($uploadResult['success']) {
    echo "   ✓ 上传请求已发送\n";
    
    // 尝试解析JSON响应
    $responseData = json_decode($uploadResult['response'], true);
    if ($responseData) {
        echo "   ✓ 响应格式: JSON\n";
        echo "   ✓ 状态码: " . $responseData['code'] . "\n";
        echo "   ✓ 消息: " . $responseData['msg'] . "\n";
        
        if ($responseData['code'] === 200 && isset($responseData['data']['file_path'])) {
            echo "   ✓ 文件路径: " . $responseData['data']['file_path'] . "\n";
            
            // 检查文件是否真的上传成功
            $uploadedFile = __DIR__ . '/public/' . $responseData['data']['file_path'];
            if (file_exists($uploadedFile)) {
                echo "   ✓ 文件已成功保存到服务器\n";
                echo "   ✓ 文件大小: " . filesize($uploadedFile) . " 字节\n";
            } else {
                echo "   ✗ 文件未在服务器上找到\n";
            }
        } else {
            echo "   ✗ 上传失败或响应格式异常\n";
        }
    } else {
        echo "   ✗ 响应不是有效的JSON格式\n";
        echo "   原始响应: " . substr($uploadResult['response'], 0, 200) . "...\n";
    }
} else {
    echo "   ✗ " . $uploadResult['message'] . "\n";
}

// 9. 检查uploads目录中的文件
echo "\n9. 检查uploads目录...\n";
$uploadDir = __DIR__ . '/public/uploads';
$files = glob($uploadDir . '/*');
if (count($files) > 0) {
    echo "   ✓ 上传目录中有 " . count($files) . " 个文件\n";
    foreach ($files as $file) {
        echo "   - " . basename($file) . " (" . filesize($file) . " 字节)\n";
    }
} else {
    echo "   ⚠ 上传目录中没有文件\n";
}

// 清理测试文件
@unlink($testFile);

echo "\n=== 测试完成 ===\n";