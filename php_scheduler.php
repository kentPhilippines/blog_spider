<?php
/**
 * PHP内置定时任务调度器
 * 不依赖系统cron，使用PHP内置功能实现定时执行
 */

// 设置时区为北京时间
date_default_timezone_set('Asia/Shanghai');

require_once 'config_manager.php';
require_once 'spider_v2.php';

class PHPScheduler {
    private $configManager;
    private $running = false;
    private $logFile;
    private $pidFile;
    
    public function __construct() {
        $this->configManager = new ConfigManager();
        $this->logFile = 'logs/php_scheduler_' . date('Y-m-d') . '.log';
        $this->pidFile = 'logs/scheduler.pid';
        
        // 确保日志目录存在
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        // 只在CLI模式下设置错误处理和信号处理，避免影响API响应
        if (php_sapi_name() === 'cli') {
            set_error_handler([$this, 'errorHandler']);
            register_shutdown_function([$this, 'shutdownHandler']);
            
            // 处理信号（如果支持）
            if (function_exists('pcntl_signal')) {
                pcntl_signal(SIGTERM, [$this, 'signalHandler']);
                pcntl_signal(SIGINT, [$this, 'signalHandler']);
                pcntl_signal(SIGHUP, [$this, 'signalHandler']);
            }
        }
    }
    
    /**
     * 写入日志
     */
    private function writeLog($message) {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] $message" . PHP_EOL;
        
        file_put_contents($this->logFile, $logMessage, FILE_APPEND | LOCK_EX);
        
        // 只在CLI模式下输出到控制台，避免影响API响应
        if (php_sapi_name() === 'cli') {
            echo $logMessage;
        }
    }
    
    /**
     * 错误处理器
     */
    public function errorHandler($severity, $message, $file, $line) {
        $this->writeLog("PHP错误: $message 在 $file:$line");
    }
    
    /**
     * 关闭处理器
     */
    public function shutdownHandler() {
        $error = error_get_last();
        if ($error && $error['type'] === E_ERROR) {
            $this->writeLog("致命错误: " . $error['message'] . " 在 " . $error['file'] . ":" . $error['line']);
        }
        
        // 只在CLI模式下执行清理，避免影响API响应
        if (php_sapi_name() === 'cli') {
            $this->cleanup();
        } else {
            // 在非CLI模式下，只清理PID文件，不输出日志
            if (file_exists($this->pidFile)) {
                unlink($this->pidFile);
            }
        }
    }
    
    /**
     * 信号处理器
     */
    public function signalHandler($signal) {
        $this->writeLog("收到信号: " . $signal . "，正在优雅关闭...");
        $this->running = false;
    }
    
    /**
     * 检查是否已有实例在运行
     */
    private function checkRunning() {
        if (file_exists($this->pidFile)) {
            $pid = (int)file_get_contents($this->pidFile);
            
            // 检查进程是否仍在运行
            if ($pid > 0 && $this->isProcessRunning($pid)) {
                throw new Exception("调度器已在运行 (PID: $pid)");
            } else {
                // 清理无效的PID文件
                unlink($this->pidFile);
            }
        }
    }
    
    /**
     * 检查进程是否在运行
     */
    private function isProcessRunning($pid) {
        if (function_exists('posix_kill')) {
            return posix_kill($pid, 0);
        } else {
            // Windows兼容性检查
            $output = [];
            if (PHP_OS_FAMILY === 'Windows') {
                exec("tasklist /FI \"PID eq $pid\" 2>NUL", $output);
                return count($output) > 1;
            } else {
                exec("ps -p $pid", $output);
                return count($output) > 1;
            }
        }
    }
    
    /**
     * 创建PID文件
     */
    private function createPidFile() {
        $pid = getmypid();
        file_put_contents($this->pidFile, $pid);
    }
    
    /**
     * 清理资源
     */
    private function cleanup() {
        if (file_exists($this->pidFile)) {
            unlink($this->pidFile);
        }
        
        // 只在CLI模式下记录停止日志，避免影响API响应
        if (php_sapi_name() === 'cli') {
            $this->writeLog("调度器已停止");
        } else {
            // 在非CLI模式下，只写入文件不输出到控制台
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[$timestamp] 调度器已停止" . PHP_EOL;
            file_put_contents($this->logFile, $logMessage, FILE_APPEND | LOCK_EX);
        }
    }
    
    /**
     * 获取下次执行时间
     */
    private function getNextRunTime() {
        $taskTime = $this->configManager->get('task_time', '00:00');
        list($hour, $minute) = explode(':', $taskTime);
        
        $now = new DateTime();
        $nextRun = new DateTime();
        $nextRun->setTime((int)$hour, (int)$minute, 0);
        
        // 如果今天的执行时间已过，设置为明天
        if ($nextRun <= $now) {
            $nextRun->add(new DateInterval('P1D'));
        }
        
        return $nextRun;
    }
    
    /**
     * 执行定时任务
     */
    private function executeTask() {
        $this->writeLog("🎯 =================== 开始执行定时任务 ===================");
        $this->writeLog("⏰ 执行时间: " . date('Y-m-d H:i:s'));
        
        try {
            require_once 'spider_v2.php';
            
            $spider = new BlogSpiderV2();
            $configManager = $spider->getConfigManager();
            
            // 记录当前配置信息
            $this->writeLog("📋 当前配置信息:");
            $domains = $configManager->getDomains();
            $activeDomains = array_filter($domains, function($domain) {
                return $domain['enabled'] === true;
            });
            
            $this->writeLog("   - 活跃域名数量: " . count($activeDomains));
            foreach ($activeDomains as $domain) {
                $this->writeLog("   - 域名: " . $domain['name'] . " (" . $domain['domain'] . ")");
            }
            
            $this->writeLog("   - 用户名: " . $configManager->get('username'));
            $this->writeLog("   - 任务时间: " . $configManager->get('task_time'));
            $this->writeLog("========================================================");
            
            if (empty($activeDomains)) {
                $this->writeLog("⚠️ 没有启用的域名配置，跳过任务执行");
                return;
            }
            
            $successCount = 0;
            $failCount = 0;
            $totalCount = count($activeDomains);
            
            // 为每个启用的域名执行任务
            foreach ($activeDomains as $index => $domain) {
                $this->writeLog("🌐 执行域名任务 " . ($index + 1) . "/$totalCount: " . $domain['name']);
                $this->writeLog("-------------------------------------------------------");
                
                try {
                    // 执行单个域名任务
                    $result = $spider->runTaskForDomain($domain);
                    
                    if ($result) {
                        $successCount++;
                        $this->writeLog("✅ 域名 " . $domain['name'] . " 任务执行成功");
                    } else {
                        $failCount++;
                        $this->writeLog("❌ 域名 " . $domain['name'] . " 任务执行失败");
                    }
                    
                } catch (Exception $e) {
                    $failCount++;
                    $this->writeLog("❌ 域名 " . $domain['name'] . " 任务执行异常: " . $e->getMessage());
                }
                
                $this->writeLog("-------------------------------------------------------");
                
                // 如果不是最后一个域名，等待一下避免请求过快
                if ($index < $totalCount - 1) {
                    $this->writeLog("⏸️ 等待 3 秒后处理下个域名...");
                    sleep(3);
                }
            }
            
            // 记录执行统计
            $this->writeLog("📊 =================== 任务执行统计 ===================");
            $this->writeLog("✅ 成功: $successCount 个域名");
            $this->writeLog("❌ 失败: $failCount 个域名");
            $this->writeLog("📝 总计: $totalCount 个域名");
            $this->writeLog("🎯 成功率: " . ($totalCount > 0 ? round($successCount / $totalCount * 100, 2) : 0) . "%");
            $this->writeLog("⏱️ 结束时间: " . date('Y-m-d H:i:s'));
            $this->writeLog("========================================================");
            
            // 更新统计信息
            $this->updateTaskStats($successCount, $failCount);
            
        } catch (Exception $e) {
            $this->writeLog("❌ 任务执行过程中发生严重错误: " . $e->getMessage());
            $this->updateTaskStats(0, 1);
        }
        
        $this->writeLog("🏁 =================== 定时任务执行完成 ===================");
    }
    
    /**
     * 更新任务统计
     */
    private function updateTaskStats($successCount, $failCount) {
        $statsFile = 'logs/task_stats.json';
        
        // 读取现有统计
        $stats = [];
        if (file_exists($statsFile)) {
            $json = file_get_contents($statsFile);
            $stats = json_decode($json, true) ?: [];
        }
        
        // 初始化统计结构
        if (!isset($stats['total_runs'])) {
            $stats['total_runs'] = 0;
            $stats['successful_runs'] = 0;
            $stats['failed_runs'] = 0;
            $stats['total_execution_time'] = 0;
            $stats['last_run'] = null;
            $stats['last_success'] = null;
            $stats['last_failure'] = null;
            $stats['recent_runs'] = [];
        }
        
        // 更新统计
        $stats['total_runs']++;
        $stats['successful_runs'] += $successCount;
        $stats['failed_runs'] += $failCount;
        $stats['last_run'] = date('Y-m-d H:i:s');
        
        // 记录最近10次运行
        $runRecord = [
            'time' => date('Y-m-d H:i:s'),
            'success' => $successCount > 0,
            'execution_time' => 0,
            'error' => $failCount > 0 ? '失败' : null
        ];
        
        array_unshift($stats['recent_runs'], $runRecord);
        $stats['recent_runs'] = array_slice($stats['recent_runs'], 0, 10);
        
        // 计算成功率
        $stats['success_rate'] = $stats['total_runs'] > 0 ? 
            round(($stats['successful_runs'] / $stats['total_runs']) * 100, 2) : 0;
        
        // 计算平均执行时间
        $stats['average_execution_time'] = $stats['total_runs'] > 0 ? 
            round($stats['total_execution_time'] / $stats['total_runs'], 2) : 0;
        
        // 保存统计
        $json = json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        file_put_contents($statsFile, $json, LOCK_EX);
    }
    
    /**
     * 启动调度器
     */
    public function start() {
        try {
            $this->checkRunning();
            $this->createPidFile();
            
            $this->writeLog("🚀 PHP调度器启动");
            $this->writeLog("📂 工作目录: " . getcwd());
            $this->writeLog("🆔 进程ID: " . getmypid());
            $this->writeLog("📋 配置文件: domain_config.json");
            
            $this->running = true;
            $lastTaskCheck = null;
            
            while ($this->running) {
                // 处理信号（如果支持）
                if (function_exists('pcntl_signal_dispatch')) {
                    pcntl_signal_dispatch();
                }
                
                // 重新加载配置
                $this->configManager = new ConfigManager();
                
                // 检查是否启用了定时任务
                if (!$this->configManager->get('task_enabled', true)) {
                    $this->writeLog("定时任务已禁用，等待中...");
                    sleep(60); // 每分钟检查一次
                    continue;
                }
                
                $now = new DateTime();
                $nextRun = $this->getNextRunTime();
                
                // 如果是新的检查周期，显示下次执行时间
                $currentCheck = $now->format('Y-m-d H:i');
                if ($currentCheck !== $lastTaskCheck) {
                    $this->writeLog("⏰ 下次执行时间: " . $nextRun->format('Y-m-d H:i:s'));
                    $this->writeLog("⏳ 剩余时间: " . $this->getTimeUntil($nextRun));
                    $lastTaskCheck = $currentCheck;
                }
                
                // 检查是否到了执行时间
                if ($now >= $nextRun) {
                    $this->executeTask();
                    
                    // 等待到下一分钟，避免重复执行
                    sleep(60);
                } else {
                    // 每30秒检查一次
                    sleep(30);
                }
            }
            
        } catch (Exception $e) {
            $this->writeLog("❌ 调度器启动失败: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * 停止调度器
     */
    public function stop() {
        $this->running = false;
        $this->writeLog("🛑 收到停止信号，正在关闭调度器...");
    }
    
    /**
     * 获取距离指定时间的剩余时间描述
     */
    private function getTimeUntil(DateTime $target) {
        $now = new DateTime();
        $interval = $now->diff($target);
        
        $parts = [];
        if ($interval->d > 0) $parts[] = $interval->d . '天';
        if ($interval->h > 0) $parts[] = $interval->h . '小时';
        if ($interval->i > 0) $parts[] = $interval->i . '分钟';
        
        return empty($parts) ? '即将执行' : implode(' ', $parts);
    }
    
    /**
     * 获取调度器状态
     */
    public function getStatus() {
        $status = [
            'running' => false,
            'pid' => null,
            'next_run' => null,
            'task_enabled' => $this->configManager->get('task_enabled', true)
        ];
        
        if (file_exists($this->pidFile)) {
            $pid = (int)file_get_contents($this->pidFile);
            if ($this->isProcessRunning($pid)) {
                $status['running'] = true;
                $status['pid'] = $pid;
            }
        }
        
        if ($status['task_enabled']) {
            $status['next_run'] = $this->getNextRunTime()->format('Y-m-d H:i:s');
        }
        
        return $status;
    }
}

// 如果是直接运行此脚本
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    $command = $argv[1] ?? 'start';
    
    try {
        $scheduler = new PHPScheduler();
        
        switch ($command) {
            case 'start':
                echo "启动PHP调度器...\n";
                $scheduler->start();
                break;
                
            case 'status':
                $status = $scheduler->getStatus();
                echo "调度器状态:\n";
                echo "  运行中: " . ($status['running'] ? '是' : '否') . "\n";
                echo "  进程ID: " . ($status['pid'] ?: '无') . "\n";
                echo "  任务启用: " . ($status['task_enabled'] ? '是' : '否') . "\n";
                echo "  下次执行: " . ($status['next_run'] ?: '无') . "\n";
                break;
                
            case 'stop':
                if (file_exists('logs/scheduler.pid')) {
                    $pid = (int)file_get_contents('logs/scheduler.pid');
                    if (function_exists('posix_kill')) {
                        posix_kill($pid, SIGTERM);
                        echo "已发送停止信号给进程 $pid\n";
                    } else {
                        echo "当前系统不支持信号，请手动停止进程 $pid\n";
                    }
                } else {
                    echo "调度器未运行\n";
                }
                break;
                
            default:
                echo "用法: php php_scheduler.php [start|stop|status]\n";
                echo "  start  - 启动调度器\n";
                echo "  stop   - 停止调度器\n";
                echo "  status - 查看状态\n";
                break;
        }
        
    } catch (Exception $e) {
        echo "错误: " . $e->getMessage() . "\n";
        exit(1);
    }
} 