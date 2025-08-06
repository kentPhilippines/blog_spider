<?php
/**
 * 测试新配置系统的功能
 */

require_once 'config_manager.php';
require_once 'spider_v2.php';

echo "🧪 测试新配置系统功能\n";
echo "=" . str_repeat("=", 50) . "\n";

try {
    // 1. 测试配置管理器
    echo "\n📋 测试1: 配置管理器功能\n";
    echo "-" . str_repeat("-", 30) . "\n";
    
    $configManager = new ConfigManager();
    echo "✅ 配置管理器初始化成功\n";
    
    // 获取当前域名列表
    $domains = $configManager->getDomains();
    echo "📊 当前域名数量: " . count($domains) . "\n";
    
    if (!empty($domains)) {
        echo "🌐 域名列表:\n";
        foreach ($domains as $domain) {
            $status = $domain['enabled'] ? '启用' : '禁用';
            echo "  - ID:{$domain['id']} {$domain['name']} ({$domain['domain']}) [{$status}]\n";
            echo "    用户: {$domain['username']}\n";
            echo "    登录: {$domain['login_interface']}\n";
            echo "    删除: {$domain['delete_interface']}\n";
        }
    }
    
    // 2. 测试爬虫功能
    echo "\n🕷️ 测试2: 爬虫功能\n";
    echo "-" . str_repeat("-", 30) . "\n";
    
    $spider = new BlogSpiderV2();
    echo "✅ 爬虫实例创建成功\n";
    
    $enabledDomains = $configManager->getEnabledDomains();
    echo "📊 启用的域名数量: " . count($enabledDomains) . "\n";
    
    if (!empty($enabledDomains)) {
        // 测试第一个启用的域名
        $testDomain = $enabledDomains[0];
        echo "🎯 测试域名: {$testDomain['name']}\n";
        
        $spider->setCurrentDomain($testDomain);
        echo "✅ 域名配置设置成功\n";
        
        // 显示配置信息
        echo "📝 配置信息:\n";
        echo "  - 域名: {$testDomain['domain']}\n";
        echo "  - 用户: {$testDomain['username']}\n";
        echo "  - 登录URL: " . $spider->getLoginUrl() . "\n";
        echo "  - 删除URL: " . $spider->getDeleteUrl() . "\n";
        
        // 测试连接
        echo "\n🔗 测试连接性:\n";
        $testResult = $configManager->testDomainConnection(
            $testDomain['domain'], 
            $testDomain['login_interface']
        );
        
        if ($testResult['success']) {
            echo "✅ 连接测试成功: {$testResult['message']}\n";
        } else {
            echo "❌ 连接测试失败: {$testResult['message']}\n";
        }
    } else {
        echo "⚠️ 没有启用的域名，无法进行连接测试\n";
    }
    
    // 3. 测试统计功能
    echo "\n📊 测试3: 统计功能\n";
    echo "-" . str_repeat("-", 30) . "\n";
    
    $stats = $configManager->getStats();
    echo "统计信息:\n";
    echo "  - 总域名数: {$stats['total_domains']}\n";
    echo "  - 启用域名: {$stats['enabled_domains']}\n";
    echo "  - 禁用域名: {$stats['disabled_domains']}\n";
    echo "  - 任务状态: " . ($stats['task_enabled'] ? '启用' : '禁用') . "\n";
    echo "  - 最后更新: {$stats['last_updated']}\n";
    
    // 4. 测试配置文件结构
    echo "\n📄 测试4: 配置文件结构\n";
    echo "-" . str_repeat("-", 30) . "\n";
    
    $allConfig = $configManager->getAllConfig();
    echo "配置文件结构检查:\n";
    echo "  - domains: " . (isset($allConfig['domains']) ? '✅' : '❌') . "\n";
    echo "  - last_updated: " . (isset($allConfig['last_updated']) ? '✅' : '❌') . "\n";
    echo "  - task_enabled: " . (isset($allConfig['task_enabled']) ? '✅' : '❌') . "\n";
    echo "  - task_time: " . (isset($allConfig['task_time']) ? '✅' : '❌') . "\n";
    
    // 检查旧格式字段是否已移除
    echo "旧格式字段检查:\n";
    echo "  - username (应移除): " . (isset($allConfig['username']) ? '❌ 仍存在' : '✅ 已移除') . "\n";
    echo "  - password (应移除): " . (isset($allConfig['password']) ? '❌ 仍存在' : '✅ 已移除') . "\n";
    echo "  - interfaces (应移除): " . (isset($allConfig['interfaces']) ? '❌ 仍存在' : '✅ 已移除') . "\n";
    
    // 5. 演示添加域名功能
    echo "\n➕ 测试5: 添加测试域名\n";
    echo "-" . str_repeat("-", 30) . "\n";
    
    $testDomainName = "测试域名_" . date('Hi');
    $testDomainUrl = "http://test" . rand(100, 999) . ".example.com";
    
    try {
        $newId = $configManager->addDomain(
            $testDomainName,
            $testDomainUrl,
            "testuser",
            "testpass",
            "/login.php",
            "/delete.php"
        );
        
        echo "✅ 测试域名添加成功，ID: $newId\n";
        
        // 立即删除测试域名
        $configManager->deleteDomain($newId);
        echo "✅ 测试域名删除成功\n";
        
    } catch (Exception $e) {
        echo "❌ 添加测试域名失败: " . $e->getMessage() . "\n";
    }
    
    echo "\n🎉 所有测试完成！\n";
    echo "=" . str_repeat("=", 50) . "\n";
    
} catch (Exception $e) {
    echo "\n❌ 测试过程中发生错误: " . $e->getMessage() . "\n";
    echo "堆栈跟踪:\n" . $e->getTraceAsString() . "\n";
} 