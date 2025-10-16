<?php
/**
 * 简单测试登录API响应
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
        'password' => 'password',
        'expected_role' => 'user',
        'expected_redirect' => '/'
    ]
];

echo "=== 登录API测试 ===\n\n";

// 使用file_get_contents模拟登录请求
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
    
    // 创建HTTP上下文
    $options = [
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => $postData
        ]
    ];
    $context = stream_context_create($options);
    
    // 执行请求
    $response = file_get_contents('http://localhost:8080/auth/doLogin', false, $context);
    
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
            echo "响应解析失败\n";
            echo "原始响应: " . substr($response, 0, 200) . "...\n";
        }
    } else {
        echo "请求失败\n";
    }
    
    echo "\n" . str_repeat("-", 50) . "\n\n";
}

echo "测试完成！\n";