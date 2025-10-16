<?php
/**
 * 证书添加页面测试脚本
 */

// 检查页面是否可以正常访问
function testCertificatePage() {
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "User-Agent: PHP Test Script\r\n"
        ]
    ]);
    
    $response = @file_get_contents('http://localhost:8080/certificate/add', false, $context);
    
    if ($response === false) {
        return [
            'success' => false,
            'message' => '无法访问证书添加页面'
        ];
    }
    
    // 检查页面内容
    $hasFileUploadArea = strpos($response, 'id="fileUploadArea"') !== false;
    $hasFileInput = strpos($response, 'id="certificate_file"') !== false;
    $hasDebugLogs = strpos($response, 'console.log') !== false;
    $hasClickHandler = strpos($response, "$('#fileUploadArea').on('click'") !== false;
    
    return [
        'success' => true,
        'has_file_upload_area' => $hasFileUploadArea,
        'has_file_input' => $hasFileInput,
        'has_debug_logs' => $hasDebugLogs,
        'has_click_handler' => $hasClickHandler,
        'message' => '证书添加页面检查完成'
    ];
}

// 主测试流程
echo "=== 证书添加页面测试 ===\n\n";

// 1. 测试页面访问
echo "1. 测试证书添加页面访问...\n";
$pageTest = testCertificatePage();

if ($pageTest['success']) {
    echo "   ✓ " . $pageTest['message'] . "\n";
    echo "   ✓ 包含文件上传区域: " . ($pageTest['has_file_upload_area'] ? '是' : '否') . "\n";
    echo "   ✓ 包含文件输入元素: " . ($pageTest['has_file_input'] ? '是' : '否') . "\n";
    echo "   ✓ 包含调试日志: " . ($pageTest['has_debug_logs'] ? '是' : '否') . "\n";
    echo "   ✓ 包含点击处理: " . ($pageTest['has_click_handler'] ? '是' : '否') . "\n";
} else {
    echo "   ✗ " . $pageTest['message'] . "\n";
}

echo "\n=== 测试完成 ===\n";
echo "\n请在浏览器中访问以下链接进行手动测试:\n";
echo "http://localhost:8080/certificate/add\n";
echo "\n或者访问测试页面:\n";
echo "http://localhost:8080/test_upload_browser.html\n";
echo "\n请打开浏览器控制台查看调试日志，然后测试:\n";
echo "1. 点击上传区域是否能弹出文件选择对话框\n";
echo "2. 拖拽文件是否能正常上传\n";
echo "3. 查看控制台是否有错误信息\n";