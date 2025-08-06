<?php
/**
 * PHP调度器管理API v2
 */

// 设置时区为北京时间
date_default_timezone_set('Asia/Shanghai');

// 初始化响应数组
$response = ['success' => false, 'message' => '', 'data' => null];

// 错误处理函数
function handleError($message, $code = 500) {
    global $response;
    
    // 记录错误到日志
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] API Error: $message" . PHP_EOL;
    
    // 确保日志目录存在且可写
    if (!is_dir(__DIR__ . '/logs')) {
        @mkdir(__DIR__ . '/logs', 0755, true);
    }
    
    if (is_writable(__DIR__ . '/logs') || is_writable(__DIR__)) {
        @file_put_contents(__DIR__ . '/logs/api_errors.log', $logMessage, FILE_APPEND | LOCK_EX);
    }
    
    $response['success'] = false;
    $response['message'] = $message;
    
    // 设置HTTP状态码
    http_response_code($code);
    
    // 输出JSON响应
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit();
}

// 设置错误处理
set_error_handler(function($severity, $message, $file, $line) {
    handleError("PHP错误: $message (在 $file:$line)");
});

set_exception_handler(function($exception) {
    handleError("未捕获的异常: " . $exception->getMessage());
});

register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && $error['type'] === E_ERROR) {
        handleError("致命错误: " . $error['message'] . " (在 " . $error['file'] . ":" . $error['line'] . ")");
    }
});

try {
    // 设置CORS头
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Content-Type: application/json; charset=utf-8');
    
    // 检查请求方法
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
    
    // 获取操作参数
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    if (empty($action)) {
        handleError('请指定操作类型', 400);
    }
    
    // 检查必要文件是否存在
    if (!file_exists(__DIR__ . '/php_scheduler.php')) {
        handleError('调度器文件不存在');
    }
    
    if (!file_exists(__DIR__ . '/config_manager.php')) {
        handleError('配置管理器文件不存在');
    }
    
    if (!file_exists(__DIR__ . '/domain_config.json')) {
        handleError('配置文件不存在');
    }
    
    // 检查并创建logs目录
    if (!is_dir(__DIR__ . '/logs')) {
        if (!@mkdir(__DIR__ . '/logs', 0755, true)) {
            handleError('无法创建日志目录');
        }
    }
    
    if (!is_writable(__DIR__ . '/logs')) {
        handleError('日志目录不可写');
    }
    
    // 检查关键函数是否可用
    $requiredFunctions = ['getmypid', 'file_get_contents', 'file_put_contents'];
    foreach ($requiredFunctions as $func) {
        if (!function_exists($func)) {
            handleError("必需的PHP函数不可用: $func");
        }
    }
    
    // 包含必要文件
    require_once __DIR__ . '/php_scheduler.php';
    
    // 实例化调度器
    if (!class_exists('PHPScheduler')) {
        handleError('PHPScheduler类不存在');
    }
    
    $scheduler = new PHPScheduler();
    
    // 处理不同的操作
    switch ($action) {
        case 'status':
            $status = $scheduler->getStatus();
            
            // 获取任务统计
            $statsFile = __DIR__ . '/logs/task_stats.json';
            $stats = [];
            if (file_exists($statsFile)) {
                $json = @file_get_contents($statsFile);
                if ($json !== false) {
                    $stats = json_decode($json, true) ?: [];
                }
            }
            
            // 获取最近日志
            $logFile = __DIR__ . '/logs/php_scheduler_' . date('Y-m-d') . '.log';
            $recentLogs = [];
            if (file_exists($logFile)) {
                $lines = @file($logFile, FILE_IGNORE_NEW_LINES);
                if ($lines !== false) {
                    $recentLogs = array_slice($lines, -10);
                }
            }
            
            $response['success'] = true;
            $response['data'] = [
                'status' => $status,
                'stats' => $stats,
                'recent_logs' => $recentLogs
            ];
            break;
            
        case 'start':
            // 检查是否已在运行
            $status = $scheduler->getStatus();
            if ($status['running']) {
                handleError('调度器已在运行中 (PID: ' . $status['pid'] . ')', 409);
            }
            
            // 检查exec函数是否可用
            if (!function_exists('exec')) {
                handleError('exec函数在当前环境中不可用，无法启动调度器');
            }
            
            // 构建启动命令
            $phpPath = defined('PHP_BINARY') && PHP_BINARY ? PHP_BINARY : 'php';
            $schedulerPath = __DIR__ . '/php_scheduler.php';
            
            if (PHP_OS_FAMILY === 'Windows') {
                $command = "start /B \"\" \"$phpPath\" \"$schedulerPath\" start > NUL 2>&1";
            } else {
                $command = "nohup \"$phpPath\" \"$schedulerPath\" start > /dev/null 2>&1 &";
            }
            
            // 执行启动命令
            $output = [];
            $returnCode = 0;
            @exec($command, $output, $returnCode);
            
            // 等待进程启动
            $maxWait = 5;
            $waited = 0;
            $started = false;
            
            while ($waited < $maxWait) {
                sleep(1);
                $waited++;
                $newStatus = $scheduler->getStatus();
                if ($newStatus['running']) {
                    $started = true;
                    break;
                }
            }
            
            if ($started) {
                $response['success'] = true;
                $response['message'] = '调度器启动成功 (PID: ' . $newStatus['pid'] . ')';
                $response['data'] = $newStatus;
            } else {
                handleError('调度器启动失败，请检查系统权限和日志文件');
            }
            break;
            
        case 'stop':
            $status = $scheduler->getStatus();
            if (!$status['running']) {
                handleError('调度器未运行', 409);
            }
            
            $pid = $status['pid'];
            $stopped = false;
            
            // 尝试优雅停止
            if (function_exists('posix_kill') && defined('SIGTERM')) {
                $result = @posix_kill($pid, SIGTERM);
                if ($result) {
                    $stopped = true;
                }
            }
            
            // 如果优雅停止失败，尝试强制停止
            if (!$stopped && function_exists('exec')) {
                if (PHP_OS_FAMILY === 'Windows') {
                    @exec("taskkill /PID $pid /F", $output, $returnCode);
                } else {
                    @exec("kill -9 $pid", $output, $returnCode);
                }
                $stopped = ($returnCode === 0);
            }
            
            if (!$stopped) {
                handleError('无法停止调度器进程');
            }
            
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
            } else {
                handleError('调度器停止超时，请手动检查进程');
            }
            break;
            
        case 'restart':
            // 组合停止和启动操作
            $status = $scheduler->getStatus();
            
            // 如果正在运行，先停止
            if ($status['running']) {
                $pid = $status['pid'];
                
                if (function_exists('posix_kill') && defined('SIGTERM')) {
                    @posix_kill($pid, SIGTERM);
                } else if (function_exists('exec')) {
                    if (PHP_OS_FAMILY === 'Windows') {
                        @exec("taskkill /PID $pid /F");
                    } else {
                        @exec("kill $pid");
                    }
                }
                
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
            
            // 启动调度器
            if (!function_exists('exec')) {
                handleError('exec函数不可用，无法重启调度器');
            }
            
            $phpPath = defined('PHP_BINARY') && PHP_BINARY ? PHP_BINARY : 'php';
            $schedulerPath = __DIR__ . '/php_scheduler.php';
            
            if (PHP_OS_FAMILY === 'Windows') {
                $command = "start /B \"\" \"$phpPath\" \"$schedulerPath\" start > NUL 2>&1";
            } else {
                $command = "nohup \"$phpPath\" \"$schedulerPath\" start > /dev/null 2>&1 &";
            }
            
            @exec($command);
            
            // 等待启动
            sleep(3);
            $finalStatus = $scheduler->getStatus();
            
            if ($finalStatus['running']) {
                $response['success'] = true;
                $response['message'] = '调度器重启成功 (PID: ' . $finalStatus['pid'] . ')';
                $response['data'] = $finalStatus;
            } else {
                handleError('调度器重启失败');
            }
            break;
            
        case 'logs':
            $date = $_GET['date'] ?? date('Y-m-d');
            
            // 验证日期格式
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                handleError('无效的日期格式', 400);
            }
            
            $logFile = __DIR__ . '/logs/php_scheduler_' . $date . '.log';
            
            if (!file_exists($logFile)) {
                handleError('指定日期的日志文件不存在', 404);
            }
            
            $lines = @file($logFile, FILE_IGNORE_NEW_LINES);
            if ($lines === false) {
                handleError('无法读取日志文件');
            }
            
            $response['success'] = true;
            $response['data'] = [
                'date' => $date,
                'total_lines' => count($lines),
                'logs' => $lines
            ];
            break;
            
        case 'clear_stats':
            $statsFile = __DIR__ . '/logs/task_stats.json';
            if (file_exists($statsFile)) {
                if (!@unlink($statsFile)) {
                    handleError('无法删除统计文件');
                }
            }
            
            $response['success'] = true;
            $response['message'] = '统计数据已清空';
            break;
            
        case 'health':
            // 健康检查接口
            $response['success'] = true;
            $response['message'] = 'API服务正常';
            $response['data'] = [
                'php_version' => PHP_VERSION,
                'os' => PHP_OS_FAMILY,
                'timestamp' => date('Y-m-d H:i:s'),
                'functions_available' => [
                    'exec' => function_exists('exec'),
                    'posix_kill' => function_exists('posix_kill'),
                    'getmypid' => function_exists('getmypid')
                ]
            ];
            break;
            
        default:
            handleError('不支持的操作: ' . $action, 400);
    }
    
} catch (Exception $e) {
    handleError('服务器错误: ' . $e->getMessage());
} catch (Error $e) {
    handleError('PHP错误: ' . $e->getMessage());
}

// 输出响应
echo json_encode($response, JSON_UNESCAPED_UNICODE);
?> 