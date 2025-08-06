<?php
/**
 * PHP调度器管理API
 */

// 设置时区为北京时间
date_default_timezone_set('Asia/Shanghai');

// 关闭错误输出到浏览器，防止影响JSON格式
error_reporting(0);
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);

// 启用输出缓冲捕获所有可能的输出
ob_start();

require_once 'php_scheduler.php';

// 设置CORS头
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

// 兼容PHP 5.4以下版本的数组语法
$response = array('success' => false, 'message' => '', 'data' => null);

try {
    // 兼容PHP 5.6+的获取参数方式
    $action = '';
    if (isset($_POST['action']) && !empty($_POST['action'])) {
        $action = $_POST['action'];
    } elseif (isset($_GET['action']) && !empty($_GET['action'])) {
        $action = $_GET['action'];
    }
    
    if (empty($action)) {
        throw new Exception('请指定操作类型');
    }
    
    $scheduler = new PHPScheduler();
    
    switch ($action) {
        case 'status':
            $status = $scheduler->getStatus();
            
            // 获取任务统计
            $statsFile = 'logs/task_stats.json';
            $stats = array(); // 兼容PHP 5.4以下版本
            if (file_exists($statsFile)) {
                $json = file_get_contents($statsFile);
                $decoded = json_decode($json, true);
                $stats = $decoded ? $decoded : array();
            }
            
            // 获取最近日志
            $logFile = 'logs/php_scheduler_' . date('Y-m-d') . '.log';
            $recentLogs = array(); // 兼容PHP 5.4以下版本
            if (file_exists($logFile)) {
                $lines = file($logFile, FILE_IGNORE_NEW_LINES);
                if ($lines) {
                    $recentLogs = array_slice($lines, -10); // 最近10条日志
                }
            }
            
            $response['success'] = true;
            $response['data'] = array(
                'status' => $status,
                'stats' => $stats,
                'recent_logs' => $recentLogs
            );
            break;
            
        case 'start':
            // 检查是否已在运行
            $status = $scheduler->getStatus();
            if ($status['running']) {
                throw new Exception('调度器已在运行中 (PID: ' . $status['pid'] . ')');
            }
            
            // 不依赖exec函数的启动方式
            if (function_exists('exec')) {
                // 如果exec函数可用，使用传统方式启动
                $command = 'php php_scheduler.php start > /dev/null 2>&1 &';
                if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                    $command = 'start /B php php_scheduler.php start > NUL 2>&1';
                }
                exec($command, $output, $returnCode);
                
                // 等待检查启动结果
                sleep(2);
                $newStatus = $scheduler->getStatus();
                
                if ($newStatus['running']) {
                    $response['success'] = true;
                    $response['message'] = '调度器启动成功 (PID: ' . $newStatus['pid'] . ')';
                    $response['data'] = $newStatus;
                } else {
                    throw new Exception('调度器启动失败，请检查日志');
                }
            } else {
                // exec函数被禁用时的替代方案
                $startRequestFile = 'logs/start_request.flag';
                $startTime = date('Y-m-d H:i:s');
                
                // 创建启动请求文件
                $requestData = array(
                    'action' => 'start',
                    'timestamp' => $startTime,
                    'requested_by' => 'api',
                    'status' => 'pending'
                );
                
                if (file_put_contents($startRequestFile, json_encode($requestData, JSON_PRETTY_PRINT))) {
                    $response['success'] = true;
                    $response['message'] = 'exec函数被禁用，已创建启动请求文件。请使用以下方式之一启动调度器：';
                    $response['data'] = array(
                        'exec_disabled' => true,
                        'start_request_file' => $startRequestFile,
                        'alternatives' => array(
                            'cron_command' => 'cd ' . getcwd() . ' && php php_scheduler.php start',
                            'manual_url' => 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/manual_scheduler_start.php',
                            'ssh_command' => 'nohup php php_scheduler.php start > /dev/null 2>&1 &'
                        ),
                        'instructions' => array(
                            '1. 设置Cron任务（推荐）：在cPanel中添加每分钟检查的Cron任务',
                            '2. SSH手动启动：如果有SSH访问权限',
                            '3. 使用手动启动页面：访问manual_scheduler_start.php',
                            '4. 联系主机提供商：请求启用exec函数'
                        )
                    );
                } else {
                    throw new Exception('无法创建启动请求文件，请检查logs目录权限');
                }
            }
            break;
            
        case 'stop':
            $status = $scheduler->getStatus();
            if (!$status['running']) {
                throw new Exception('调度器未运行');
            }
            
            $pid = $status['pid'];
            
            // 发送停止信号（兼容性改进）
            if (function_exists('posix_kill')) {
                // 确保SIGTERM常量存在，或使用数字15作为替代
                $sigterm = defined('SIGTERM') ? SIGTERM : 15;
                $result = posix_kill($pid, $sigterm);
                if (!$result) {
                    throw new Exception('发送停止信号失败');
                }
            } else {
                // Windows或其他系统（兼容性改进）
                if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                    exec("taskkill /PID $pid /F", $output, $returnCode);
                } else {
                    exec("kill $pid", $output, $returnCode);
                }
                
                if ($returnCode !== 0) {
                    throw new Exception('停止进程失败');
                }
            }
            
            // 等待进程停止
            $maxWait = 10; // 最多等待10秒
            $waited = 0;
            while ($waited < $maxWait) {
                sleep(1);
                $waited++;
                $newStatus = $scheduler->getStatus();
                if (!$newStatus['running']) {
                    break;
                }
            }
            
            $finalStatus = $scheduler->getStatus();
            if (!$finalStatus['running']) {
                $response['success'] = true;
                $response['message'] = '调度器已停止';
                $response['data'] = $finalStatus;
            } else {
                throw new Exception('调度器停止超时，请手动检查');
            }
            break;
            
        case 'restart':
            // 先停止再启动
            $status = $scheduler->getStatus();
            $stopSuccess = false;
            
            if ($status['running']) {
                // 停止调度器（兼容性改进）
                $pid = $status['pid'];
                if (function_exists('posix_kill')) {
                    $sigterm = defined('SIGTERM') ? SIGTERM : 15;
                    $result = posix_kill($pid, $sigterm);
                    if ($result) {
                        // 等待停止
                        $maxWait = 10;
                        $waited = 0;
                        while ($waited < $maxWait) {
                            sleep(1);
                            $waited++;
                            $newStatus = $scheduler->getStatus();
                            if (!$newStatus['running']) {
                                $stopSuccess = true;
                                break;
                            }
                        }
                    }
                } else if (function_exists('exec')) {
                    // 使用exec停止进程
                    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                        exec("taskkill /PID $pid /F", $output, $returnCode);
                    } else {
                        exec("kill $pid", $output, $returnCode);
                    }
                    
                    if ($returnCode === 0) {
                        // 等待停止
                        $maxWait = 10;
                        $waited = 0;
                        while ($waited < $maxWait) {
                            sleep(1);
                            $waited++;
                            $newStatus = $scheduler->getStatus();
                            if (!$newStatus['running']) {
                                $stopSuccess = true;
                                break;
                            }
                        }
                    }
                } else {
                    // 无法停止进程的情况
                    throw new Exception('无法停止调度器：posix_kill和exec函数都不可用。请手动停止进程或联系系统管理员。');
                }
            } else {
                $stopSuccess = true; // 调度器本来就没运行
            }
            
            // 启动调度器
            if (function_exists('exec')) {
                // 如果exec函数可用，使用传统方式启动
                $command = 'php php_scheduler.php start > /dev/null 2>&1 &';
                if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                    $command = 'start /B php php_scheduler.php start > NUL 2>&1';
                }
                
                exec($command);
                
                // 等待启动
                sleep(2);
                $finalStatus = $scheduler->getStatus();
                
                if ($finalStatus['running']) {
                    $response['success'] = true;
                    $response['message'] = '调度器重启成功 (PID: ' . $finalStatus['pid'] . ')';
                    $response['data'] = $finalStatus;
                } else {
                    throw new Exception('调度器重启失败：启动阶段失败');
                }
            } else {
                // exec函数被禁用时的替代方案
                $restartRequestFile = 'logs/restart_request.flag';
                $restartTime = date('Y-m-d H:i:s');
                
                // 创建重启请求文件
                $requestData = array(
                    'action' => 'restart',
                    'timestamp' => $restartTime,
                    'requested_by' => 'api',
                    'stop_success' => $stopSuccess,
                    'status' => 'pending'
                );
                
                if (file_put_contents($restartRequestFile, json_encode($requestData, JSON_PRETTY_PRINT))) {
                    $message = $stopSuccess ? 
                        '调度器已停止，exec函数被禁用，已创建重启请求文件。' :
                        '调度器可能仍在运行，exec函数被禁用，已创建重启请求文件。';
                    
                    $response['success'] = true;
                    $response['message'] = $message . '请使用以下方式之一重启调度器：';
                    $response['data'] = array(
                        'exec_disabled' => true,
                        'stop_success' => $stopSuccess,
                        'restart_request_file' => $restartRequestFile,
                        'alternatives' => array(
                            'cron_command' => 'cd ' . getcwd() . ' && php php_scheduler.php restart',
                            'manual_url' => 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/manual_scheduler_start.php',
                            'ssh_command' => 'nohup php php_scheduler.php restart > /dev/null 2>&1 &'
                        ),
                        'instructions' => array(
                            '1. 设置Cron任务：检查并处理重启请求文件',
                            '2. SSH手动重启：如果有SSH访问权限',
                            '3. 使用手动启动页面：访问manual_scheduler_start.php',
                            '4. 联系主机提供商：请求启用exec函数'
                        )
                    );
                } else {
                    throw new Exception('无法创建重启请求文件，请检查logs目录权限');
                }
            }
            break;
            
        case 'logs':
            // 兼容PHP 5.6+的获取日期参数方式
            $date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
            $logFile = 'logs/php_scheduler_' . $date . '.log';
            
            if (!file_exists($logFile)) {
                throw new Exception('指定日期的日志文件不存在');
            }
            
            $lines = file($logFile, FILE_IGNORE_NEW_LINES);
            $response['success'] = true;
            $response['data'] = array(
                'date' => $date,
                'total_lines' => count($lines),
                'logs' => $lines
            );
            break;
            
        case 'clear_stats':
            $statsFile = 'logs/task_stats.json';
            if (file_exists($statsFile)) {
                unlink($statsFile);
            }
            
            $response['success'] = true;
            $response['message'] = '统计数据已清空';
            break;
            
        case 'health':
            // 系统健康检查
            $healthData = array(
                'php_version' => PHP_VERSION,
                'php_sapi' => php_sapi_name(),
                'server_os' => PHP_OS,
                'timestamp' => date('Y-m-d H:i:s'),
                'functions' => array(
                    'exec' => function_exists('exec'),
                    'posix_kill' => function_exists('posix_kill'),
                    'posix_getpid' => function_exists('posix_getpid'),
                    'file_get_contents' => function_exists('file_get_contents'),
                    'json_decode' => function_exists('json_decode')
                ),
                'directories' => array(
                    'logs_writable' => is_writable('logs'),
                    'logs_exists' => is_dir('logs'),
                    'current_dir_writable' => is_writable('.')
                ),
                'files' => array(
                    'php_scheduler_exists' => file_exists('php_scheduler.php'),
                    'config_exists' => file_exists('domain_config.json'),
                    'config_readable' => is_readable('domain_config.json')
                ),
                'request_files' => array(
                    'start_request' => file_exists('logs/start_request.flag'),
                    'restart_request' => file_exists('logs/restart_request.flag')
                )
            );
            
            // 检查调度器状态
            try {
                $schedulerStatus = $scheduler->getStatus();
                $healthData['scheduler'] = $schedulerStatus;
            } catch (Exception $e) {
                $healthData['scheduler'] = array('error' => $e->getMessage());
            }
            
            // 生成健康状态总结
            $issues = array();
            if (!$healthData['functions']['exec']) {
                $issues[] = 'exec函数被禁用，需要使用替代启动方式';
            }
            if (!$healthData['directories']['logs_writable']) {
                $issues[] = 'logs目录不可写，日志功能可能受影响';
            }
            if (!$healthData['files']['php_scheduler_exists']) {
                $issues[] = 'php_scheduler.php文件不存在';
            }
            if (!$healthData['files']['config_exists']) {
                $issues[] = 'domain_config.json配置文件不存在';
            }
            
            $healthData['overall_status'] = empty($issues) ? 'healthy' : 'issues_detected';
            $healthData['issues'] = $issues;
            $healthData['recommendations'] = array();
            
            if (!$healthData['functions']['exec']) {
                $healthData['recommendations'][] = '设置Cron任务：* * * * * cd ' . getcwd() . ' && php php_scheduler.php check-requests';
                $healthData['recommendations'][] = '或联系主机提供商启用exec函数';
            }
            
            $response['success'] = true;
            $response['data'] = $healthData;
            break;
            
        default:
            throw new Exception('不支持的操作: ' . $action);
    }
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
    
    // 记录错误日志
    error_log(date('Y-m-d H:i:s') . ' - Scheduler API Error: ' . $e->getMessage() . PHP_EOL, 3, 'logs/api_errors.log');
}

// 清理输出缓冲区，防止任何意外输出影响JSON
ob_end_clean();

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

// 立即终止脚本，防止任何后续输出
exit(); 