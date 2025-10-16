<?php
/**
 * 简单的文件上传测试脚本
 */

// 检查证书添加页面是否可以访问
function testCertificatePageAccess() {
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "User-Agent: PHP Test Script\r\n"
        ]
    ]);
    
    $response = file_get_contents('http://localhost:8080/certificate/add', false, $context);
    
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

// 创建一个简单的图片文件用于测试
function createTestImage() {
    $imagePath = __DIR__ . '/test_image.png';
    
    // 创建一个简单的PNG图片
    $img = imagecreate(100, 100);
    $bg = imagecolorallocate($img, 255, 255, 255);
    $text = imagecolorallocate($img, 0, 0, 0);
    imagestring($img, 3, 30, 40, "TEST", $text);
    
    imagepng($img, $imagePath);
    imagedestroy($img);
    
    return $imagePath;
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

// 主测试流程
echo "=== 证书添加页面文件上传功能测试 ===\n\n";

// 1. 检查服务器是否运行
echo "1. 检查服务器状态...\n";
$serverCheck = @file_get_contents('http://localhost:8080');
if ($serverCheck === false) {
    echo "   错误：服务器未运行\n";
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

// 3. 访问证书添加页面
echo "3. 访问证书添加页面...\n";
$pageCheck = testCertificatePageAccess();
if ($pageCheck['success']) {
    echo "   ✓ " . $pageCheck['message'] . "\n";
    echo "   ✓ 包含文件上传区域: " . ($pageCheck['has_file_upload_area'] ? '是' : '否') . "\n";
    echo "   ✓ 包含上传脚本: " . ($pageCheck['has_upload_script'] ? '是' : '否') . "\n";
    echo "   ✓ 包含上传端点: " . ($pageCheck['has_upload_endpoint'] ? '是' : '否') . "\n\n";
} else {
    echo "   ✗ " . $pageCheck['message'] . "\n\n";
}

// 4. 创建测试文件
echo "4. 创建测试文件...\n";
$testImage = createTestImage();
echo "   ✓ 测试图片已创建: " . basename($testImage) . "\n\n";

// 5. 检查FileUploadService类
echo "5. 检查FileUploadService类...\n";
$serviceFile = __DIR__ . '/app/service/FileUploadService.php';
if (file_exists($serviceFile)) {
    echo "   ✓ FileUploadService.php 存在\n";
    
    // 检查关键方法
    $serviceContent = file_get_contents($serviceFile);
    $hasUploadMethod = strpos($serviceContent, 'public static function uploadFile') !== false;
    $hasValidation = strpos($serviceContent, '$allowedTypes') !== false;
    $hasSizeCheck = strpos($serviceContent, 'getSize') !== false;
    
    echo "   ✓ 包含上传方法: " . ($hasUploadMethod ? '是' : '否') . "\n";
    echo "   ✓ 包含文件类型验证: " . ($hasValidation ? '是' : '否') . "\n";
    echo "   ✓ 包含文件大小检查: " . ($hasSizeCheck ? '是' : '否') . "\n\n";
} else {
    echo "   ✗ FileUploadService.php 不存在\n\n";
}

// 6. 检查CertificateController
echo "6. 检查CertificateController...\n";
$controllerFile = __DIR__ . '/app/controller/CertificateController.php';
if (file_exists($controllerFile)) {
    echo "   ✓ CertificateController.php 存在\n";
    
    $controllerContent = file_get_contents($controllerFile);
    $hasUploadMethod = strpos($controllerContent, 'public function uploadFile') !== false;
    $hasFileImport = strpos($controllerContent, 'use app\\service\\FileUploadService') !== false;
    
    echo "   ✓ 包含uploadFile方法: " . ($hasUploadMethod ? '是' : '否') . "\n";
    echo "   ✓ 导入FileUploadService: " . ($hasFileImport ? '是' : '否') . "\n\n";
} else {
    echo "   ✗ CertificateController.php 不存在\n\n";
}

// 7. 模拟文件上传请求
echo "7. 模拟文件上传请求...\n";
$boundary = '----WebKitFormBoundary' . substr(md5(microtime()), 0, 16);
$postdata = "--$boundary\r\n";
$postdata .= "Content-Disposition: form-data; name=\"file\"; filename=\"" . basename($testImage) . "\"\r\n";
$postdata .= "Content-Type: " . mime_content_type($testImage) . "\r\n\r\n";
$postdata .= file_get_contents($testImage) . "\r\n";
$postdata .= "--$boundary--\r\n";

$headers = "POST /certificate/uploadFile HTTP/1.1\r\n";
$headers .= "Host: localhost:8080\r\n";
$headers .= "Content-Type: multipart/form-data; boundary=$boundary\r\n";
$headers .= "Content-Length: " . strlen($postdata) . "\r\n\r\n";

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => $headers,
        'content' => $postdata
    ]
]);

$response = @file_get_contents('http://localhost:8080/certificate/uploadFile', false, $context);

if ($response !== false) {
    echo "   ✓ 上传请求已发送\n";
    
    // 尝试解析JSON响应
    $responseData = json_decode($response, true);
    if ($responseData) {
        echo "   ✓ 响应格式: JSON\n";
        echo "   ✓ 状态码: " . $responseData['code'] . "\n";
        echo "   ✓ 消息: " . $responseData['msg'] . "\n";
        if (isset($responseData['data']['file_path'])) {
            echo "   ✓ 文件路径: " . $responseData['data']['file_path'] . "\n";
            
            // 检查文件是否真的上传成功
            $uploadedFile = __DIR__ . '/public/' . $responseData['data']['file_path'];
            if (file_exists($uploadedFile)) {
                echo "   ✓ 文件已成功保存到服务器\n";
            } else {
                echo "   ✗ 文件未在服务器上找到\n";
            }
        }
    } else {
        echo "   ✗ 响应不是有效的JSON格式\n";
        echo "   原始响应: " . substr($response, 0, 200) . "...\n";
    }
} else {
    echo "   ✗ 上传请求失败\n";
}

// 清理测试文件
@unlink($testImage);

echo "\n=== 测试完成 ===\n";