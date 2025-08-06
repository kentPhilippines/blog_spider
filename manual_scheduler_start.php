<?php
/**
 * 手动调度器启动脚本
 * 专为exec函数被禁用的共享主机环境设计
 * 
 * 访问方式：http://spider.7758758.cc/manual_scheduler_start.php?key=YOUR_SECRET_KEY
 */

// 设置时区为北京时间
date_default_timezone_set('Asia/Shanghai');

// 安全密钥 - 请修改为您自己的密钥
define('SECRET_KEY', 'spider_start_' . md5('your_secret_password_here'));

// 获取密钥参数
$provided_key = $_GET['key'] ?? '';

// 验证密钥
if ($provided_key !== SECRET_KEY) {
    http_response_code(403);
    die('Access denied. Invalid key.');
}

// 设置响应头
header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>";
echo "<html><head>";
echo "<title>手动启动调度器</title>";
echo "<meta charset='utf-8'>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 40px; }";
echo ".status { padding: 10px; margin: 10px 0; border-radius: 5px; }";
echo ".success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }";
echo ".error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }";
echo ".info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }";
echo "</style>";
echo "</head><body>";

echo "<h1>🚀 手动调度器启动程序</h1>";

try {
    require_once 'config_manager.php';
    require_once 'php_scheduler.php';
    
    // 检查当前状态
    $scheduler = new PHPScheduler();
    $status = $scheduler->getStatus();
    
    echo "<div class='info'>";
    echo "<h3>📊 当前状态</h3>";
    echo "<p><strong>调度器运行中：</strong> " . ($status['running'] ? '是 (PID: ' . $status['pid'] . ')' : '否') . "</p>";
    echo "<p><strong>下次执行时间：</strong> " . $status['next_run'] . "</p>";
    echo "<p><strong>任务启用：</strong> " . ($status['task_enabled'] ? '是' : '否') . "</p>";
    echo "</div>";
    
    // 如果已经在运行，显示停止选项
    if ($status['running']) {
        echo "<div class='success'>";
        echo "<h3>✅ 调度器已在运行</h3>";
        echo "<p>PID: " . $status['pid'] . "</p>";
        echo "<p>如需停止，请使用API：</p>";
        echo "<code>curl -X POST -d 'action=stop' http://spider.7758758.cc/scheduler_api.php</code>";
        echo "</div>";
        
        // 显示日志
        $logFile = 'logs/php_scheduler_' . date('Y-m-d') . '.log';
        if (file_exists($logFile)) {
            $lines = file($logFile, FILE_IGNORE_NEW_LINES);
            $recentLogs = array_slice($lines, -10);
            
            echo "<div class='info'>";
            echo "<h3>📝 最近日志</h3>";
            echo "<pre>";
            foreach ($recentLogs as $line) {
                echo htmlspecialchars($line) . "\n";
            }
            echo "</pre>";
            echo "</div>";
        }
        
    } else {
        // 如果未运行，显示启动选项
        echo "<div class='info'>";
        echo "<h3>⚠️ 调度器未运行</h3>";
        echo "<p>由于exec函数被禁用，无法通过API自动启动。</p>";
        echo "</div>";
        
        // 检查配置
        $configManager = new ConfigManager();
        $config = $configManager->getTaskConfig();
        
        if (!$config['task_enabled']) {
            echo "<div class='error'>";
            echo "<h3>❌ 任务被禁用</h3>";
            echo "<p>请先在配置中启用任务。</p>";
            echo "</div>";
        } else {
            echo "<div class='success'>";
            echo "<h3>🔧 手动启动选项</h3>";
            echo "<p>请选择以下方式之一启动调度器：</p>";
            echo "<ol>";
            echo "<li><strong>SSH方式：</strong> 如果您有SSH访问权限<br>";
            echo "<code>cd " . getcwd() . " && nohup php php_scheduler.php start > /dev/null 2>&1 &</code></li>";
            echo "<li><strong>cPanel Cron Jobs：</strong> 在cPanel中设置定时任务<br>";
            echo "<code>0 2 * * * cd " . getcwd() . " && php php_scheduler.php start</code></li>";
            echo "<li><strong>联系主机提供商：</strong> 请求启用exec函数</li>";
            echo "</ol>";
            echo "</div>";
        }
        
        // 显示域名统计
        $domains = $configManager->getDomains();
        $activeDomains = array_filter($domains, function($domain) {
            return $domain['enabled'] ?? false;
        });
        
        echo "<div class='info'>";
        echo "<h3>📈 配置统计</h3>";
        echo "<p><strong>总域名数：</strong> " . count($domains) . "</p>";
        echo "<p><strong>启用域名数：</strong> " . count($activeDomains) . "</p>";
        echo "<p><strong>任务时间：</strong> " . ($config['task_time'] ?? '未设置') . "</p>";
        echo "</div>";
    }
    
    // 显示系统信息
    echo "<div class='info'>";
    echo "<h3>🔧 系统信息</h3>";
    echo "<p><strong>PHP版本：</strong> " . PHP_VERSION . "</p>";
    echo "<p><strong>操作系统：</strong> " . PHP_OS_FAMILY . "</p>";
    echo "<p><strong>SAPI：</strong> " . php_sapi_name() . "</p>";
    echo "<p><strong>exec函数：</strong> " . (function_exists('exec') ? '可用' : '被禁用') . "</p>";
    echo "<p><strong>posix_kill函数：</strong> " . (function_exists('posix_kill') ? '可用' : '不可用') . "</p>";
    echo "</div>";
    
    // 快速操作链接
    echo "<div class='info'>";
    echo "<h3>🔗 快速操作</h3>";
    echo "<p>";
    echo "<a href='scheduler_api.php?action=status' target='_blank'>查看状态 (JSON)</a> | ";
    echo "<a href='scheduler_api.php?action=health' target='_blank'>健康检查</a> | ";
    echo "<a href='config_v2.html' target='_blank'>配置管理</a>";
    echo "</p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>";
    echo "<h3>❌ 错误</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "<hr>";
echo "<p><small>最后更新：" . date('Y-m-d H:i:s') . " | 密钥：" . substr(SECRET_KEY, 0, 8) . "...</small></p>";
echo "</body></html>";
?> 