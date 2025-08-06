#!/usr/bin/env php
<?php
/**
 * 调度器请求处理脚本
 * 用于处理exec函数被禁用时的启动/重启请求
 * 
 * 使用方式：
 * 1. 命令行：php process_scheduler_requests.php
 * 2. Cron任务：* * * * * cd /path/to/project && php process_scheduler_requests.php
 * 3. Web访问：http://domain.com/process_scheduler_requests.php
 */

// 设置时区为北京时间
date_default_timezone_set('Asia/Shanghai');

// 确保脚本可以在命令行和Web环境中运行
if (php_sapi_name() !== 'cli') {
    // Web环境下设置响应头
    header('Content-Type: application/json; charset=utf-8');
}

require_once 'php_scheduler.php';

$results = array(
    'timestamp' => date('Y-m-d H:i:s'),
    'processed' => array(),
    'errors' => array(),
    'success' => false
);

try {
    $scheduler = new PHPScheduler();
    
    // 处理启动请求
    $startRequestFile = 'logs/start_request.flag';
    if (file_exists($startRequestFile)) {
        $results['processed'][] = '发现启动请求文件';
        
        // 读取请求数据
        $requestData = json_decode(file_get_contents($startRequestFile), true);
        if ($requestData) {
            $results['processed'][] = '启动请求时间: ' . $requestData['timestamp'];
            
            // 检查调度器状态
            $status = $scheduler->getStatus();
            if (!$status['running']) {
                // 调度器未运行，尝试启动
                $results['processed'][] = '调度器未运行，尝试启动...';
                
                if (function_exists('exec')) {
                    // 启动调度器
                    $command = 'php php_scheduler.php start > /dev/null 2>&1 &';
                    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                        $command = 'start /B php php_scheduler.php start > NUL 2>&1';
                    }
                    
                    exec($command, $output, $returnCode);
                    
                    // 等待启动
                    sleep(3);
                    $newStatus = $scheduler->getStatus();
                    
                    if ($newStatus['running']) {
                        $results['processed'][] = '调度器启动成功 (PID: ' . $newStatus['pid'] . ')';
                        // 删除请求文件
                        unlink($startRequestFile);
                        $results['processed'][] = '启动请求文件已删除';
                    } else {
                        $results['errors'][] = '调度器启动失败';
                    }
                } else {
                    $results['errors'][] = 'exec函数不可用，无法启动调度器';
                }
            } else {
                $results['processed'][] = '调度器已在运行 (PID: ' . $status['pid'] . ')';
                // 删除请求文件
                unlink($startRequestFile);
                $results['processed'][] = '启动请求文件已删除（调度器已运行）';
            }
        } else {
            $results['errors'][] = '无法解析启动请求文件';
        }
    }
    
    // 处理重启请求
    $restartRequestFile = 'logs/restart_request.flag';
    if (file_exists($restartRequestFile)) {
        $results['processed'][] = '发现重启请求文件';
        
        // 读取请求数据
        $requestData = json_decode(file_get_contents($restartRequestFile), true);
        if ($requestData) {
            $results['processed'][] = '重启请求时间: ' . $requestData['timestamp'];
            
            // 检查调度器状态
            $status = $scheduler->getStatus();
            
            if (function_exists('exec')) {
                if ($status['running']) {
                    // 先停止调度器
                    $results['processed'][] = '停止当前调度器 (PID: ' . $status['pid'] . ')';
                    
                    if (function_exists('posix_kill')) {
                        $sigterm = defined('SIGTERM') ? SIGTERM : 15;
                        posix_kill($status['pid'], $sigterm);
                    } else {
                        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                            exec("taskkill /PID " . $status['pid'] . " /F");
                        } else {
                            exec("kill " . $status['pid']);
                        }
                    }
                    
                    // 等待停止
                    $maxWait = 10;
                    $waited = 0;
                    while ($waited < $maxWait) {
                        sleep(1);
                        $waited++;
                        $checkStatus = $scheduler->getStatus();
                        if (!$checkStatus['running']) {
                            break;
                        }
                    }
                    
                    $results['processed'][] = '调度器停止完成';
                }
                
                // 启动调度器
                $results['processed'][] = '启动调度器...';
                $command = 'php php_scheduler.php start > /dev/null 2>&1 &';
                if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                    $command = 'start /B php php_scheduler.php start > NUL 2>&1';
                }
                
                exec($command, $output, $returnCode);
                
                // 等待启动
                sleep(3);
                $finalStatus = $scheduler->getStatus();
                
                if ($finalStatus['running']) {
                    $results['processed'][] = '调度器重启成功 (PID: ' . $finalStatus['pid'] . ')';
                    // 删除请求文件
                    unlink($restartRequestFile);
                    $results['processed'][] = '重启请求文件已删除';
                } else {
                    $results['errors'][] = '调度器重启失败';
                }
            } else {
                $results['errors'][] = 'exec函数不可用，无法重启调度器';
            }
        } else {
            $results['errors'][] = '无法解析重启请求文件';
        }
    }
    
    // 如果没有请求文件
    if (!file_exists($startRequestFile) && !file_exists($restartRequestFile)) {
        $results['processed'][] = '没有发现待处理的请求文件';
    }
    
    $results['success'] = empty($results['errors']);
    
} catch (Exception $e) {
    $results['errors'][] = 'Exception: ' . $e->getMessage();
    $results['success'] = false;
}

// 记录处理结果到日志
$logEntry = date('Y-m-d H:i:s') . ' - Request Processor: ' . 
           'Success=' . ($results['success'] ? 'true' : 'false') . 
           ', Processed=' . count($results['processed']) . 
           ', Errors=' . count($results['errors']) . PHP_EOL;

error_log($logEntry, 3, 'logs/request_processor.log');

// 输出结果
if (php_sapi_name() === 'cli') {
    // 命令行输出
    echo "=== 调度器请求处理结果 ===\n";
    echo "时间: " . $results['timestamp'] . "\n";
    echo "状态: " . ($results['success'] ? '成功' : '失败') . "\n\n";
    
    if (!empty($results['processed'])) {
        echo "处理记录:\n";
        foreach ($results['processed'] as $item) {
            echo "  - " . $item . "\n";
        }
        echo "\n";
    }
    
    if (!empty($results['errors'])) {
        echo "错误信息:\n";
        foreach ($results['errors'] as $error) {
            echo "  ❌ " . $error . "\n";
        }
        echo "\n";
    }
    
    echo "详细日志: logs/request_processor.log\n";
} else {
    // Web输出
    echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

exit($results['success'] ? 0 : 1);
?> 