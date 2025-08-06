<?php
/**
 * PHP调度器管理API - 生产环境版本
 */

// 设置时区为北京时间
date_default_timezone_set('Asia/Shanghai');

/**
 * 生产环境专用调度器API - 解决500错误
 */

// 启用输出缓冲以防止headers already sent错误
ob_start();

// 严格的错误处理
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// 自定义错误处理器
function handleError($severity, $message, $file, $line) {
    error_log(date('Y-m-d H:i:s') . " - PHP Error: $message in $file:$line" . PHP_EOL, 3, 'logs/api_errors.log');
}

function handleException($exception) {
    error_log(date('Y-m-d H:i:s') . " - Uncaught Exception: " . $exception->getMessage() . PHP_EOL, 3, 'logs/api_errors.log');
}

function handleFatalError() {
    $error = error_get_last();
    if ($error && ($error['type'] === E_ERROR || $error['type'] === E_PARSE || $error['type'] === E_CORE_ERROR)) {
        error_log(date('Y-m-d H:i:s') . " - Fatal Error: {$error['message']} in {$error['file']}:{$error['line']}" . PHP_EOL, 3, 'logs/api_errors.log');
    }
}

set_error_handler('handleError');
set_exception_handler('handleException');
register_shutdown_function('handleFatalError');

// 清理任何之前的输出
if (ob_get_length()) {
    ob_clean();
}

// 设置响应头
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// 初始化响应
$response = [
    'success' => false,
    'message' => '',
    'data' => null,
    'debug' => []
];

try {
    // 检查必要文件
    if (!file_exists('php_scheduler.php')) {
        throw new Exception('php_scheduler.php文件不存在');
    }
    
    require_once 'php_scheduler.php';
    
    // 获取操作参数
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
            $stats = [];
            if (file_exists($statsFile)) {
                $json = file_get_contents($statsFile);
                $decoded = json_decode($json, true);
                $stats = $decoded ? $decoded : [];
            }
            
            $response['success'] = true;
            $response['data'] = [
                'status' => $status,
                'stats' => $stats,
                'timestamp' => date('Y-m-d H:i:s'),
            ];
            break;
            
        case 'start':
            $status = $scheduler->getStatus();
            if ($status['running']) {
                throw new Exception('调度器已在运行中 (PID: ' . $status['pid'] . ')');
            }
            
            // 检查exec函数可用性
            if (!function_exists('exec')) {
                $response['success'] = false;
                $response['message'] = 'exec函数被禁用，无法自动启动调度器';
                $response['data'] = [
                    'exec_disabled' => true,
                    'alternatives' => [
                        'ssh_command' => 'nohup php php_scheduler.php start > /dev/null 2>&1 &',
                        'cron_job' => 'php ' . getcwd() . '/php_scheduler.php start',
                        'manual_url' => 'manual_scheduler_start.php'
                    ]
                ];
                break;
            }
            
            // 尝试启动
            $phpPath = PHP_BINARY ?: 'php';
            $scriptPath = 'php_scheduler.php';
            $workDir = getcwd();
            
            if (PHP_OS_FAMILY === 'Windows') {
                $command = "cd /d \"$workDir\" && start /B \"$phpPath\" \"$scriptPath\" start > NUL 2>&1";
            } else {
                $command = "cd \"$workDir\" && nohup \"$phpPath\" \"$scriptPath\" start > /dev/null 2>&1 &";
            }
            
            error_log(date('Y-m-d H:i:s') . " - Attempting to start scheduler with command: $command" . PHP_EOL, 3, 'logs/api_errors.log');
            
            exec($command, $output, $returnCode);
            
            // 等待启动完成
            sleep(3);
            $newStatus = $scheduler->getStatus();
            
            if ($newStatus['running']) {
                $response['success'] = true;
                $response['message'] = '调度器启动成功 (PID: ' . $newStatus['pid'] . ')';
                $response['data'] = $newStatus;
                
                error_log(date('Y-m-d H:i:s') . " - Scheduler started successfully, PID: " . $newStatus['pid'] . PHP_EOL, 3, 'logs/api_errors.log');
            } else {
                $errorMsg = '调度器启动失败';
                if ($returnCode !== 0) {
                    $errorMsg .= "，命令返回码: $returnCode";
                }
                if (!empty($output)) {
                    $errorMsg .= "，输出: " . implode(' ', $output);
                }
                
                error_log(date('Y-m-d H:i:s') . " - $errorMsg" . PHP_EOL, 3, 'logs/api_errors.log');
                throw new Exception($errorMsg);
            }
            break;
            
        case 'stop':
            $status = $scheduler->getStatus();
            if (!$status['running']) {
                throw new Exception('调度器未运行');
            }
            
            $pid = $status['pid'];
            
            // 发送停止信号
            $stopSuccess = false;
            if (function_exists('posix_kill')) {
                $result = posix_kill($pid, SIGTERM);
                if ($result) {
                    $stopSuccess = true;
                } else {
                    throw new Exception('发送停止信号失败');
                }
            } elseif (function_exists('exec')) {
                if (PHP_OS_FAMILY === 'Windows') {
                    exec("taskkill /PID $pid /F", $output, $returnCode);
                } else {
                    exec("kill -TERM $pid", $output, $returnCode);
                }
                
                if ($returnCode === 0) {
                    $stopSuccess = true;
                } else {
                    throw new Exception('停止进程失败，返回码: ' . $returnCode);
                }
            } else {
                throw new Exception('无法停止进程：posix_kill和exec函数都不可用');
            }
            
            if ($stopSuccess) {
                // 等待进程停止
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
                
                $finalStatus = $scheduler->getStatus();
                if (!$finalStatus['running']) {
                    $response['success'] = true;
                    $response['message'] = '调度器已停止';
                    $response['data'] = $finalStatus;
                    
                    error_log(date('Y-m-d H:i:s') . " - Scheduler stopped successfully" . PHP_EOL, 3, 'logs/api_errors.log');
                } else {
                    throw new Exception('调度器停止超时，PID: ' . $pid);
                }
            }
            break;
            
        case 'restart':
            // 检查exec函数
            if (!function_exists('exec')) {
                throw new Exception('exec函数被禁用，无法自动重启调度器。请使用SSH或cron方式重启。');
            }
            
            $status = $scheduler->getStatus();
            $stopSuccess = false;
            
            // 第一步：停止调度器
            if ($status['running']) {
                $pid = $status['pid'];
                error_log(date('Y-m-d H:i:s') . " - Stopping scheduler, PID: $pid" . PHP_EOL, 3, 'logs/api_errors.log');
                
                if (function_exists('posix_kill')) {
                    $result = posix_kill($pid, SIGTERM);
                    if (!$result) {
                        error_log(date('Y-m-d H:i:s') . " - Failed to send SIGTERM to PID: $pid" . PHP_EOL, 3, 'logs/api_errors.log');
                    }
                } else {
                    if (PHP_OS_FAMILY === 'Windows') {
                        exec("taskkill /PID $pid /F", $output, $returnCode);
                    } else {
                        exec("kill -TERM $pid", $output, $returnCode);
                    }
                    
                    if ($returnCode !== 0) {
                        error_log(date('Y-m-d H:i:s') . " - Failed to kill PID $pid, return code: $returnCode" . PHP_EOL, 3, 'logs/api_errors.log');
                    }
                }
                
                // 等待停止
                $maxWait = 8;
                $waited = 0;
                while ($waited < $maxWait) {
                    sleep(1);
                    $waited++;
                    $newStatus = $scheduler->getStatus();
                    if (!$newStatus['running']) {
                        $stopSuccess = true;
                        error_log(date('Y-m-d H:i:s') . " - Scheduler stopped after {$waited}s" . PHP_EOL, 3, 'logs/api_errors.log');
                        break;
                    }
                }
                
                if (!$stopSuccess) {
                    error_log(date('Y-m-d H:i:s') . " - Scheduler stop timeout after {$maxWait}s" . PHP_EOL, 3, 'logs/api_errors.log');
                }
            } else {
                $stopSuccess = true;
                error_log(date('Y-m-d H:i:s') . " - Scheduler was not running" . PHP_EOL, 3, 'logs/api_errors.log');
            }
            
            // 第二步：启动调度器
            $phpPath = PHP_BINARY ?: 'php';
            $scriptPath = 'php_scheduler.php';
            $workDir = getcwd();
            
            if (PHP_OS_FAMILY === 'Windows') {
                $command = "cd /d \"$workDir\" && start /B \"$phpPath\" \"$scriptPath\" start > NUL 2>&1";
            } else {
                $command = "cd \"$workDir\" && nohup \"$phpPath\" \"$scriptPath\" start > /dev/null 2>&1 &";
            }
            
            error_log(date('Y-m-d H:i:s') . " - Starting scheduler with command: $command" . PHP_EOL, 3, 'logs/api_errors.log');
            
            exec($command, $output, $returnCode);
            
            // 等待启动
            sleep(3);
            $finalStatus = $scheduler->getStatus();
            
            if ($finalStatus['running']) {
                $response['success'] = true;
                $response['message'] = '调度器重启成功 (PID: ' . $finalStatus['pid'] . ')';
                $response['data'] = $finalStatus;
                
                error_log(date('Y-m-d H:i:s') . " - Scheduler restarted successfully, PID: " . $finalStatus['pid'] . PHP_EOL, 3, 'logs/api_errors.log');
            } else {
                $errorMsg = '调度器重启失败：启动阶段失败';
                if ($returnCode !== 0) {
                    $errorMsg .= "，返回码: $returnCode";
                }
                if (!empty($output)) {
                    $errorMsg .= "，输出: " . implode(' ', $output);
                }
                
                $response['debug'] = [
                    'stop_success' => $stopSuccess,
                    'command' => $command,
                    'return_code' => $returnCode,
                    'output' => $output,
                    'final_status' => $finalStatus
                ];
                
                error_log(date('Y-m-d H:i:s') . " - $errorMsg" . PHP_EOL, 3, 'logs/api_errors.log');
                throw new Exception($errorMsg);
            }
            break;
            
        case 'logs':
            $date = $_GET['date'] ?? date('Y-m-d');
            $logFile = 'logs/php_scheduler_' . $date . '.log';
            
            if (!file_exists($logFile)) {
                throw new Exception('指定日期的日志文件不存在: ' . $date);
            }
            
            $lines = file($logFile, FILE_IGNORE_NEW_LINES);
            $response['success'] = true;
            $response['data'] = [
                'date' => $date,
                'total_lines' => count($lines),
                'logs' => $lines
            ];
            break;
            
        case 'clear_stats':
            $statsFile = 'logs/task_stats.json';
            if (file_exists($statsFile)) {
                unlink($statsFile);
            }
            
            $response['success'] = true;
            $response['message'] = '统计数据已清空';
            break;
            
        case 'debug':
            // 调试信息接口
            $debug = [
                'php_info' => [
                    'version' => PHP_VERSION,
                    'os' => PHP_OS_FAMILY,
                    'sapi' => php_sapi_name(),
                    'memory_limit' => ini_get('memory_limit'),
                    'max_execution_time' => ini_get('max_execution_time'),
                    'disabled_functions' => ini_get('disable_functions')
                ],
                'function_availability' => [
                    'exec' => function_exists('exec'),
                    'shell_exec' => function_exists('shell_exec'),
                    'posix_kill' => function_exists('posix_kill'),
                    'posix_getpid' => function_exists('posix_getpid')
                ],
                'file_permissions' => [
                    'logs_dir' => [
                        'exists' => is_dir('logs'),
                        'writable' => is_writable('logs')
                    ],
                    'config_file' => [
                        'exists' => file_exists('domain_config.json'),
                        'readable' => is_readable('domain_config.json')
                    ],
                    'scheduler_script' => [
                        'exists' => file_exists('php_scheduler.php'),
                        'readable' => is_readable('php_scheduler.php')
                    ]
                ]
            ];
            
            $response['success'] = true;
            $response['data'] = $debug;
            break;
            
        default:
            throw new Exception('不支持的操作: ' . $action);
    }
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
    
    // 记录详细错误信息
    $errorDetails = [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'action' => $action ?? 'unknown',
        'php_version' => PHP_VERSION,
        'os' => PHP_OS_FAMILY
    ];
    
    error_log(date('Y-m-d H:i:s') . ' - Scheduler API Exception: ' . json_encode($errorDetails) . PHP_EOL, 3, 'logs/api_errors.log');
    
} catch (Error $e) {
    $response['success'] = false;
    $response['message'] = 'Fatal error: ' . $e->getMessage();
    
    error_log(date('Y-m-d H:i:s') . ' - Fatal Error: ' . $e->getMessage() . PHP_EOL, 3, 'logs/api_errors.log');
}

// 清理输出缓冲区并发送响应
ob_end_clean();
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
exit();
?> 