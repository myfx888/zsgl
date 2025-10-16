<?php
// 测试管理员HTTP访问
echo "===== 测试管理员HTTP访问流程 =====\n\n";

// 1. 测试登录接口
echo "1. 测试登录接口:\n";
$loginUrl = 'http://localhost:8080/auth/doLogin';
$loginData = [
    'username' => 'admin',
    'password' => 'admin123'
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $loginUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($loginData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, 'cookies.txt');
curl_setopt($ch, CURLOPT_COOKIEFILE, 'cookies.txt');

$response = curl_exec($ch);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$headers = substr($response, 0, $headerSize);
$body = substr($response, $headerSize);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

echo "   - HTTP状态码: {$httpCode}\n";
echo "   - 响应内容: {$body}\n";

if ($httpCode === 200) {
    $responseData = json_decode($body, true);
    if ($responseData && isset($responseData['code']) && $responseData['code'] === 200) {
        echo "   - 登录成功\n";
        if (isset($responseData['data']['redirect'])) {
            echo "   - 重定向URL: {$responseData['data']['redirect']}\n";
        }
    } else {
        echo "   - 登录失败\n";
    }
} else {
    echo "   - HTTP请求失败\n";
}

curl_close($ch);

echo "\n";

// 2. 测试访问管理员仪表板
echo "2. 测试访问管理员仪表板:\n";
$dashboardUrl = 'http://localhost:8080/admin/dashboard';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $dashboardUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, 'cookies.txt');
curl_setopt($ch, CURLOPT_COOKIEFILE, 'cookies.txt');
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);

$response = curl_exec($ch);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$headers = substr($response, 0, $headerSize);
$body = substr($response, $headerSize);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

echo "   - HTTP状态码: {$httpCode}\n";

// 检查是否有重定向
if ($httpCode === 302) {
    echo "   - 检测到重定向\n";
    if (preg_match('/Location: (.*)/i', $headers, $matches)) {
        $redirectUrl = trim($matches[1]);
        echo "   - 重定向到: {$redirectUrl}\n";
        
        if (strpos($redirectUrl, 'login') !== false) {
            echo "   - 错误: 被重定向到登录页面，说明权限验证失败\n";
        } else {
            echo "   - 重定向到其他页面\n";
        }
    }
} elseif ($httpCode === 200) {
    echo "   - 成功访问管理员仪表板\n";
    if (strpos($body, 'admin') !== false || strpos($body, '仪表板') !== false) {
        echo "   - 页面内容包含管理员相关信息\n";
    } else {
        echo "   - 警告: 页面内容可能不正确\n";
    }
} else {
    echo "   - HTTP请求失败\n";
}

curl_close($ch);

echo "\n";

// 3. 测试访问管理员用户管理页面
echo "3. 测试访问管理员用户管理页面:\n";
$usersUrl = 'http://localhost:8080/admin/users';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $usersUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, 'cookies.txt');
curl_setopt($ch, CURLOPT_COOKIEFILE, 'cookies.txt');
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);

$response = curl_exec($ch);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$headers = substr($response, 0, $headerSize);
$body = substr($response, $headerSize);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

echo "   - HTTP状态码: {$httpCode}\n";

if ($httpCode === 302) {
    echo "   - 检测到重定向\n";
    if (preg_match('/Location: (.*)/i', $headers, $matches)) {
        $redirectUrl = trim($matches[1]);
        echo "   - 重定向到: {$redirectUrl}\n";
    }
} elseif ($httpCode === 200) {
    echo "   - 成功访问用户管理页面\n";
} else {
    echo "   - HTTP请求失败\n";
}

curl_close($ch);

echo "\n";

// 4. 清理
if (file_exists('cookies.txt')) {
    unlink('cookies.txt');
}

echo "\n===== 测试完成 =====\n";
echo "\n分析:\n";
echo "1. 如果登录成功但访问仪表板时被重定向到登录页面，说明Session没有正确保存或中间件有问题\n";
echo "2. 如果所有页面都能正常访问，说明管理员权限验证正常\n";
echo "3. 请检查上面的输出，特别关注HTTP状态码和重定向信息\n";