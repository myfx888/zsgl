<?php
/**
 * 文件上传测试脚本
 */

// 模拟POST请求到文件上传接口
function testFileUpload($filePath) {
    $url = 'http://localhost:8080/certificate/uploadFile';
    
    // 初始化cURL
    $ch = curl_init();
    
    // 创建CURLFile对象
    $cfile = new CURLFile($filePath, mime_content_type($filePath), basename($filePath));
    
    // 准备POST数据
    $data = ['file' => $cfile];
    
    // 设置cURL选项
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    
    // 执行请求
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    
    curl_close($ch);
    
    return [
        'http_code' => $httpCode,
        'headers' => $headers,
        'body' => $body
    ];
}

// 测试文件上传
echo "=== 文件上传功能测试 ===\n\n";

// 检查测试文件是否存在
$testFile = __DIR__ . '/test.txt';
if (!file_exists($testFile)) {
    echo "错误：测试文件不存在\n";
    exit(1);
}

echo "1. 测试文件信息:\n";
echo "   文件路径: " . $testFile . "\n";
echo "   文件大小: " . filesize($testFile) . " 字节\n";
echo "   MIME类型: " . mime_content_type($testFile) . "\n\n";

echo "2. 开始测试文件上传...\n";
$result = testFileUpload($testFile);

echo "3. 上传结果:\n";
echo "   HTTP状态码: " . $result['http_code'] . "\n";
echo "   响应头:\n" . $result['headers'] . "\n";
echo "   响应体:\n" . $result['body'] . "\n\n";

// 解析JSON响应
$responseData = json_decode($result['body'], true);
if ($responseData) {
    echo "4. 解析响应数据:\n";
    echo "   状态码: " . $responseData['code'] . "\n";
    echo "   消息: " . $responseData['msg'] . "\n";
    if (isset($responseData['data'])) {
        echo "   文件路径: " . $responseData['data']['file_path'] . "\n";
        echo "   文件名: " . $responseData['data']['file_name'] . "\n";
        echo "   文件大小: " . $responseData['data']['file_size'] . " 字节\n";
    }
} else {
    echo "4. 无法解析JSON响应\n";
}

echo "\n=== 测试完成 ===\n";