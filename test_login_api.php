<?php
/**
 * 测试登录API响应
 */

// 测试数据
$testCases = [
    [
        'username' => 'admin',
        'password' => 'admin123',
        'expected_role' => 'admin',
        'expected_redirect' => '/admin/dashboard'
    ],
    [
        'username' => 'testuser',
        'password' => 'test123',
        'expected_role' => 'user',
        'expected_redirect' => '/'
    ]
];

echo "=== 登录API测试 ===\n\n";

// 使用curl模拟登录请求
foreach ($testCases as $index => $testCase) {
    echo "测试用例 " . ($index + 1) . ":\n";
    echo "用户名: " . $testCase['username'] . "\n";
    echo "期望角色: " . $testCase['expected_role'] . "\n";
    echo "期望跳转路径: " . $testCase['expected_redirect'] . "\n";
    
    // 准备POST数据
    $postData = http_build_query([
        'username' => $testCase['username'],
        'password' => $testCase['password']
    ]);
    
    // 创建curl请求
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'http://localhost:8080/auth/doLogin');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false); // 不自动跟随重定向
    
    // 执行请求
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    echo "HTTP状态码: " . $httpCode . "\n";
    
    if ($response) {
        $responseData = json_decode($response, true);
        if ($responseData) {
            echo "响应状态: " . ($responseData['code'] ?? 'N/A') . "\n";
            echo "响应消息: " . ($responseData['msg'] ?? 'N/A') . "\n";
            
            if (isset($responseData['data']['redirect'])) {
                echo "实际跳转路径: " . $responseData['data']['redirect'] . "\n";
                
                // 验证跳转路径是否正确
                if (strpos($responseData['data']['redirect'], $testCase['expected_redirect']) !== false) {
                    echo "✓ 跳转路径正确\n";
                } else {
                    echo "✗ 跳转路径错误\n";
                }
            }
            
            if (isset($responseData['data']['user']['role'])) {
                echo "用户角色: " . $responseData['data']['user']['role'] . "\n";
                
                // 验证角色是否正确
                if ($responseData['data']['user']['role'] === $testCase['expected_role']) {
                    echo "✓ 用户角色正确\n";
                } else {
                    echo "✗ 用户角色错误\n";
                }
            }
        } else {
            echo "响应解析失败: " . $response . "\n";
        }
    } else {
        echo "请求失败\n";
    }
    
    echo "\n" . str_repeat("-", 50) . "\n\n";
}

echo "测试完成！\n";