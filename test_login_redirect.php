<?php
/**
 * 测试登录跳转功能
 */

// 模拟登录请求的测试数据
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

echo "=== 登录跳转功能测试 ===\n\n";

foreach ($testCases as $index => $testCase) {
    echo "测试用例 " . ($index + 1) . ":\n";
    echo "用户名: " . $testCase['username'] . "\n";
    echo "期望角色: " . $testCase['expected_role'] . "\n";
    echo "期望跳转路径: " . $testCase['expected_redirect'] . "\n";
    echo "测试URL: http://localhost:8080/auth/login\n";
    echo "请手动测试登录功能，然后按Enter继续...\n";
    trim(fgets(STDIN));
    echo "\n";
}

echo "测试完成！\n";
echo "管理员账户应跳转到: http://localhost:8080/admin/dashboard\n";
echo "普通用户账户应跳转到: http://localhost:8080/\n";