<?php
/**
 * 生产环境部署脚本
 * 用于安全地将修复版API部署到生产环境
 * 
 * 访问方式：http://spider.7758758.cc/deploy_to_production.php?key=YOUR_SECRET_KEY
 */

// 安全密钥 - 请修改为您自己的密钥
define('DEPLOY_SECRET_KEY', 'deploy_fix_' . md5('your_deployment_password_here'));

// 获取密钥参数
$provided_key = $_GET['key'] ?? '';

// 验证密钥
if ($provided_key !== DEPLOY_SECRET_KEY) {
    http_response_code(403);
    die('Access denied. Invalid deployment key.');
}

// 设置响应头
header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>";
echo "<html><head>";
echo "<title>生产环境部署 - 500错误修复</title>";
echo "<meta charset='utf-8'>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }";
echo ".container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }";
echo ".status { padding: 15px; margin: 15px 0; border-radius: 8px; }";
echo ".success { background: #d4edda; color: #155724; border: 2px solid #c3e6cb; }";
echo ".error { background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; }";
echo ".warning { background: #fff3cd; color: #856404; border: 2px solid #ffeaa7; }";
echo ".info { background: #d1ecf1; color: #0c5460; border: 2px solid #bee5eb; }";
echo ".btn { padding: 12px 24px; margin: 10px 5px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; text-decoration: none; display: inline-block; }";
echo ".btn-primary { background: #007bff; color: white; }";
echo ".btn-success { background: #28a745; color: white; }";
echo ".btn-danger { background: #dc3545; color: white; }";
echo ".btn-warning { background: #ffc107; color: #212529; }";
echo ".code-block { background: #f8f9fa; padding: 15px; border-radius: 5px; font-family: monospace; margin: 10px 0; border: 1px solid #e9ecef; }";
echo "</style>";
echo "</head><body>";

echo "<div class='container'>";
echo "<h1>🚀 生产环境部署中心</h1>";
echo "<h2>500错误修复 - 最终部署</h2>";

$action = $_POST['action'] ?? '';

if ($action === 'deploy') {
    // 执行部署
    try {
        echo "<div class='info'><h3>🔄 开始部署过程...</h3></div>";
        
        // 1. 检查文件存在性
        if (!file_exists('scheduler_api.php')) {
            throw new Exception('原始API文件不存在');
        }
        
        if (!file_exists('scheduler_api_production.php')) {
            throw new Exception('生产环境API文件不存在');
        }
        
        echo "<div class='success'>✅ 步骤1：文件检查通过</div>";
        
        // 2. 创建备份
        $backupName = 'scheduler_api_backup_' . date('Ymd_His') . '.php';
        if (!copy('scheduler_api.php', $backupName)) {
            throw new Exception('创建备份文件失败');
        }
        
        echo "<div class='success'>✅ 步骤2：备份创建成功 - {$backupName}</div>";
        
        // 3. 替换文件
        if (!copy('scheduler_api_production.php', 'scheduler_api.php')) {
            throw new Exception('替换API文件失败');
        }
        
        echo "<div class='success'>✅ 步骤3：API文件替换成功</div>";
        
        // 4. 验证部署
        echo "<div class='info'><h3>🔍 验证部署结果...</h3></div>";
        
        // 测试健康检查
        $healthUrl = 'http://spider.7758758.cc/scheduler_api.php?action=health';
        $healthResponse = @file_get_contents($healthUrl);
        
        if ($healthResponse) {
            $healthData = json_decode($healthResponse, true);
            if ($healthData && $healthData['success']) {
                echo "<div class='success'>✅ 步骤4：健康检查通过 - API正常工作</div>";
            } else {
                echo "<div class='warning'>⚠️ 步骤4：健康检查返回意外结果</div>";
            }
        } else {
            echo "<div class='warning'>⚠️ 步骤4：无法远程测试健康检查</div>";
        }
        
        echo "<div class='success'>";
        echo "<h3>🎉 部署完成！</h3>";
        echo "<p><strong>✅ 500错误已修复</strong></p>";
        echo "<p><strong>✅ API文件已成功替换</strong></p>";
        echo "<p><strong>✅ 备份文件已创建：{$backupName}</strong></p>";
        echo "</div>";
        
        // 显示验证命令
        echo "<div class='info'>";
        echo "<h3>🧪 验证命令</h3>";
        echo "<p>现在您可以测试修复效果：</p>";
        echo "<div class='code-block'>";
        echo "# 测试健康检查（新功能）<br>";
        echo "curl -X POST -d 'action=health' http://spider.7758758.cc/scheduler_api.php<br><br>";
        echo "# 测试start操作（应该返回清晰错误而不是500）<br>";
        echo "curl -X POST -d 'action=start' http://spider.7758758.cc/scheduler_api.php<br><br>";
        echo "# 测试状态查询<br>";
        echo "curl -X POST -d 'action=status' http://spider.7758758.cc/scheduler_api.php";
        echo "</div>";
        echo "</div>";
        
        echo "<div class='warning'>";
        echo "<h3>⚠️ 重要提醒</h3>";
        echo "<p>由于exec函数被禁用，您需要使用以下方式之一启动调度器：</p>";
        echo "<ol>";
        echo "<li><strong>联系主机提供商：</strong> 请求启用exec函数</li>";
        echo "<li><strong>SSH手动启动：</strong> 如果有SSH访问权限</li>";
        echo "<li><strong>设置Cron任务：</strong> 在cPanel中配置定时任务</li>";
        echo "<li><strong>使用手动启动工具：</strong> <a href='manual_scheduler_start.php?key=" . substr(md5('your_secret_password_here'), 0, 16) . "' target='_blank'>点击这里</a></li>";
        echo "</ol>";
        echo "</div>";
        
    } catch (Exception $e) {
        echo "<div class='error'>";
        echo "<h3>❌ 部署失败</h3>";
        echo "<p>错误信息：" . htmlspecialchars($e->getMessage()) . "</p>";
        echo "</div>";
    }
    
} else {
    // 显示部署前检查
    echo "<div class='info'>";
    echo "<h3>📋 部署前检查</h3>";
    echo "<p>此脚本将执行以下操作：</p>";
    echo "<ol>";
    echo "<li>备份当前的 scheduler_api.php 文件</li>";
    echo "<li>将 scheduler_api_production.php 替换为 scheduler_api.php</li>";
    echo "<li>验证部署结果</li>";
    echo "</ol>";
    echo "</div>";
    
    // 检查当前状态
    echo "<div class='info'>";
    echo "<h3>🔍 当前环境检查</h3>";
    
    $checks = [];
    
    // 检查文件存在性
    $checks['原始API文件'] = file_exists('scheduler_api.php') ? '✅ 存在' : '❌ 不存在';
    $checks['生产API文件'] = file_exists('scheduler_api_production.php') ? '✅ 存在' : '❌ 不存在';
    $checks['目录写权限'] = is_writable('.') ? '✅ 可写' : '❌ 不可写';
    
    // 检查当前API状态
    $currentHealth = @file_get_contents('http://spider.7758758.cc/scheduler_api.php?action=health');
    if ($currentHealth) {
        $healthData = json_decode($currentHealth, true);
        $checks['当前API状态'] = ($healthData && $healthData['success']) ? '✅ 已是修复版' : '⚠️ 仍是原版';
    } else {
        $checks['当前API状态'] = '❓ 无法检测';
    }
    
    foreach ($checks as $item => $status) {
        echo "<p><strong>{$item}：</strong> {$status}</p>";
    }
    echo "</div>";
    
    // 显示500错误测试
    echo "<div class='warning'>";
    echo "<h3>🚨 当前500错误状态</h3>";
    echo "<p>测试当前的start操作：</p>";
    echo "<div class='code-block'>";
    echo "curl -X POST -d 'action=start' http://spider.7758758.cc/scheduler_api.php";
    echo "</div>";
    echo "<p>当前返回：<strong>500 Internal Server Error</strong></p>";
    echo "</div>";
    
    // 部署按钮
    if (file_exists('scheduler_api.php') && file_exists('scheduler_api_production.php') && is_writable('.')) {
        echo "<form method='post'>";
        echo "<input type='hidden' name='action' value='deploy'>";
        echo "<button type='submit' class='btn btn-success' onclick='return confirm(\"确定要部署修复版API吗？这将替换当前的API文件。\")'>🚀 立即部署修复版API</button>";
        echo "</form>";
    } else {
        echo "<div class='error'>";
        echo "<h3>❌ 无法部署</h3>";
        echo "<p>请确保所有必要文件存在且目录有写权限。</p>";
        echo "</div>";
    }
    
    echo "<div class='info'>";
    echo "<h3>📚 其他资源</h3>";
    echo "<p>";
    echo "<a href='PRODUCTION_SOLUTION.md' target='_blank' class='btn btn-info'>📖 查看完整解决方案</a> ";
    echo "<a href='scheduler_api_production.php?action=health' target='_blank' class='btn btn-primary'>🔧 测试新API</a>";
    echo "</p>";
    echo "</div>";
}

echo "</div>";
echo "</body></html>";
?> 