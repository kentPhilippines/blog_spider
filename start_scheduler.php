#!/usr/bin/env php
<?php
/**
 * PHP调度器启动脚本
 * 简化版本，专注于启动和管理调度器
 */

// 设置时区为北京时间
date_default_timezone_set('Asia/Shanghai');

require_once 'php_scheduler.php';

// 检查是否以CLI模式运行
if (php_sapi_name() !== 'cli') {
    echo "此脚本只能在命令行模式下运行\n";
    exit(1);
}

// 检查是否有命令参数
$command = $argv[1] ?? '';

if (empty($command)) {
    showUsage();
    exit(1);
}

try {
    $scheduler = new PHPScheduler();
    
    switch ($command) {
        case 'start':
            echo "🚀 启动PHP调度器...\n";
            
            // 检查是否已在运行
            $status = $scheduler->getStatus();
            if ($status['running']) {
                echo "❌ 调度器已在运行中 (PID: {$status['pid']})\n";
                exit(1);
            }
            
            echo "✅ 调度器启动成功\n";
            echo "📋 工作目录: " . getcwd() . "\n";
            echo "🆔 进程ID: " . getmypid() . "\n";
            echo "⏰ 按 Ctrl+C 停止调度器\n";
            echo "----------------------------------------\n";
            
            // 启动调度器
            $scheduler->start();
            break;
            
        case 'stop':
            echo "🛑 停止PHP调度器...\n";
            
            $status = $scheduler->getStatus();
            if (!$status['running']) {
                echo "❌ 调度器未运行\n";
                exit(1);
            }
            
            $pid = $status['pid'];
            
            // 发送停止信号
            if (function_exists('posix_kill')) {
                $result = posix_kill($pid, SIGTERM);
                if ($result) {
                    echo "✅ 已发送停止信号给进程 $pid\n";
                } else {
                    echo "❌ 发送停止信号失败\n";
                    exit(1);
                }
            } else {
                echo "❌ 当前系统不支持信号控制\n";
                echo "请手动停止进程 $pid\n";
                exit(1);
            }
            
            // 等待进程停止
            echo "⏳ 等待进程停止...\n";
            $maxWait = 10;
            $waited = 0;
            
            while ($waited < $maxWait) {
                sleep(1);
                $waited++;
                $newStatus = $scheduler->getStatus();
                if (!$newStatus['running']) {
                    echo "✅ 调度器已停止\n";
                    exit(0);
                }
                echo ".";
            }
            
            echo "\n❌ 停止操作超时，进程可能仍在运行\n";
            exit(1);
            break;
            
        case 'status':
            echo "📊 PHP调度器状态\n";
            echo "----------------------------------------\n";
            
            $status = $scheduler->getStatus();
            
            echo "运行状态: " . ($status['running'] ? '✅ 运行中' : '❌ 已停止') . "\n";
            echo "进程ID: " . ($status['pid'] ?: '无') . "\n";
            echo "任务启用: " . ($status['task_enabled'] ? '✅ 已启用' : '❌ 已禁用') . "\n";
            echo "下次执行: " . ($status['next_run'] ?: '无') . "\n";
            
            // 显示统计信息
            $statsFile = 'logs/task_stats.json';
            if (file_exists($statsFile)) {
                $json = file_get_contents($statsFile);
                $stats = json_decode($json, true);
                
                if ($stats) {
                    echo "\n📈 执行统计\n";
                    echo "总运行次数: " . ($stats['total_runs'] ?? 0) . "\n";
                    echo "成功运行次数: " . ($stats['successful_runs'] ?? 0) . "\n";
                    echo "失败运行次数: " . ($stats['failed_runs'] ?? 0) . "\n";
                    echo "成功率: " . ($stats['success_rate'] ?? 0) . "%\n";
                    echo "平均执行时间: " . ($stats['average_execution_time'] ?? 0) . "秒\n";
                    echo "最后运行时间: " . ($stats['last_run'] ?? '从未') . "\n";
                }
            }
            break;
            
        case 'restart':
            echo "🔄 重启PHP调度器...\n";
            
            // 先停止
            $status = $scheduler->getStatus();
            if ($status['running']) {
                echo "⏹️  停止当前调度器...\n";
                $pid = $status['pid'];
                
                if (function_exists('posix_kill')) {
                    posix_kill($pid, SIGTERM);
                    
                    // 等待停止
                    $maxWait = 10;
                    $waited = 0;
                    while ($waited < $maxWait) {
                        sleep(1);
                        $waited++;
                        $newStatus = $scheduler->getStatus();
                        if (!$newStatus['running']) {
                            break;
                        }
                    }
                }
            }
            
            // 启动新的调度器
            echo "🚀 启动新的调度器...\n";
            echo "✅ 调度器重启成功\n";
            echo "📋 工作目录: " . getcwd() . "\n";
            echo "🆔 进程ID: " . getmypid() . "\n";
            echo "⏰ 按 Ctrl+C 停止调度器\n";
            echo "----------------------------------------\n";
            
            $scheduler->start();
            break;
            
        case 'logs':
            $date = $argv[2] ?? date('Y-m-d');
            $logFile = "logs/php_scheduler_{$date}.log";
            
            if (!file_exists($logFile)) {
                echo "❌ 日志文件不存在: $logFile\n";
                exit(1);
            }
            
            echo "📄 显示日志文件: $logFile\n";
            echo "----------------------------------------\n";
            
            $handle = fopen($logFile, 'r');
            if ($handle) {
                while (!feof($handle)) {
                    $line = fgets($handle);
                    echo $line;
                }
                fclose($handle);
            }
            break;
            
        case 'test':
            echo "🧪 测试调度器功能...\n";
            echo "----------------------------------------\n";
            
            // 测试配置加载
            echo "✅ 测试配置管理器...\n";
            $configManager = new ConfigManager();
            $domain = $configManager->get('domain', '未设置');
            $username = $configManager->get('username', '未设置');
            $taskEnabled = $configManager->get('task_enabled', false);
            echo "   域名: " . $domain . "\n";
            echo "   用户: " . $username . "\n";
            echo "   任务: " . ($taskEnabled ? '启用' : '禁用') . "\n";
            
            // 测试爬虫
            echo "✅ 测试爬虫连接...\n";
            require_once 'spider_v2.php';
            $spider = new BlogSpiderV2();
            
            try {
                echo "   正在测试登录...\n";
                $result = $spider->login();
                echo "   登录结果: " . ($result ? '成功' : '失败') . "\n";
            } catch (Exception $e) {
                echo "   登录测试失败: " . $e->getMessage() . "\n";
            }
            
            echo "✅ 测试完成\n";
            break;
            
        default:
            showUsage();
            exit(1);
    }
    
} catch (Exception $e) {
    echo "❌ 错误: " . $e->getMessage() . "\n";
    exit(1);
}

function showUsage() {
    echo "PHP调度器管理工具\n";
    echo "----------------------------------------\n";
    echo "用法: php start_scheduler.php <命令> [参数]\n\n";
    echo "命令:\n";
    echo "  start     启动调度器\n";
    echo "  stop      停止调度器\n";
    echo "  restart   重启调度器\n";
    echo "  status    查看调度器状态\n";
    echo "  logs      查看日志 [日期] (可选，默认今天)\n";
    echo "  test      测试调度器功能\n\n";
    echo "示例:\n";
    echo "  php start_scheduler.php start\n";
    echo "  php start_scheduler.php status\n";
    echo "  php start_scheduler.php logs 2024-01-01\n";
    echo "  php start_scheduler.php test\n\n";
    echo "注意:\n";
    echo "  - 启动调度器会阻塞当前终端\n";
    echo "  - 可以使用 Ctrl+C 停止调度器\n";
    echo "  - 建议在 screen 或 tmux 中运行\n";
}
