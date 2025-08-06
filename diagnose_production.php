<?php
/**
 * 生产环境诊断脚本
 * 检查可能导致500错误的问题
 */

// 只在CLI模式下运行
if (php_sapi_name() !== 'cli') {
    echo "此脚本只能在命令行模式下运行\n";
    exit(1);
}

echo "🔍 生产环境诊断开始...\n\n";

$issues = [];
$warnings = [];
$suggestions = [];

// 检查PHP版本
echo "📋 PHP环境检查:\n";
echo "   - PHP版本: " . PHP_VERSION . "\n";
echo "   - 操作系统: " . PHP_OS_FAMILY . "\n";
echo "   - SAPI: " . php_sapi_name() . "\n";

if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    $issues[] = "PHP版本过低，建议升级到7.4+";
}

// 检查关键函数
echo "\n🔧 关键函数检查:\n";
$criticalFunctions = [
    'exec' => '执行系统命令',
    'getmypid' => '获取进程ID',
    'file_get_contents' => '文件读取',
    'file_put_contents' => '文件写入',
    'posix_kill' => '进程信号控制',
    'json_encode' => 'JSON编码',
    'json_decode' => 'JSON解码'
];

foreach ($criticalFunctions as $func => $desc) {
    $available = function_exists($func);
    echo "   - $func ($desc): " . ($available ? '✅ 可用' : '❌ 不可用') . "\n";
    
    if (!$available) {
        if ($func === 'exec') {
            $issues[] = "exec函数被禁用，无法启动/停止调度器";
        } elseif ($func === 'posix_kill') {
            $warnings[] = "posix_kill不可用，将使用备用方式停止进程";
        } elseif (in_array($func, ['file_get_contents', 'file_put_contents', 'json_encode', 'json_decode'])) {
            $issues[] = "$func函数不可用，这是核心功能";
        }
    }
}

// 检查禁用函数
echo "\n🚫 禁用函数检查:\n";
$disabledFunctions = ini_get('disable_functions');
if ($disabledFunctions) {
    $disabled = array_map('trim', explode(',', $disabledFunctions));
    $problematic = array_intersect($disabled, array_keys($criticalFunctions));
    
    if (!empty($problematic)) {
        echo "   ❌ 关键函数被禁用: " . implode(', ', $problematic) . "\n";
        $issues[] = "关键函数被禁用，请联系服务器管理员启用";
    } else {
        echo "   ✅ 关键函数未被禁用\n";
    }
} else {
    echo "   ✅ 无函数被禁用\n";
}

// 检查文件和目录
echo "\n📁 文件系统检查:\n";
$requiredFiles = [
    'php_scheduler.php' => '调度器主文件',
    'config_manager.php' => '配置管理器',
    'domain_config.json' => '配置文件'
];

foreach ($requiredFiles as $file => $desc) {
    $exists = file_exists($file);
    echo "   - $file ($desc): " . ($exists ? '✅ 存在' : '❌ 不存在') . "\n";
    
    if (!$exists) {
        $issues[] = "必需文件不存在: $file";
    }
}

// 检查目录权限
echo "\n📂 目录权限检查:\n";
$logsDir = __DIR__ . '/logs';

if (!is_dir($logsDir)) {
    echo "   - logs目录: ❌ 不存在\n";
    if (mkdir($logsDir, 0755, true)) {
        echo "   - 创建logs目录: ✅ 成功\n";
    } else {
        $issues[] = "无法创建logs目录";
        echo "   - 创建logs目录: ❌ 失败\n";
    }
} else {
    echo "   - logs目录: ✅ 存在\n";
}

if (is_dir($logsDir)) {
    $writable = is_writable($logsDir);
    echo "   - logs目录写权限: " . ($writable ? '✅ 可写' : '❌ 不可写') . "\n";
    
    if (!$writable) {
        $issues[] = "logs目录不可写，需要设置正确的权限";
        $suggestions[] = "运行: chmod 755 logs/";
    }
}

// 检查内存和时间限制
echo "\n⚙️  PHP配置检查:\n";
$memoryLimit = ini_get('memory_limit');
$maxExecutionTime = ini_get('max_execution_time');
$postMaxSize = ini_get('post_max_size');

echo "   - 内存限制: $memoryLimit\n";
echo "   - 执行时间限制: " . ($maxExecutionTime == 0 ? '无限制' : $maxExecutionTime . '秒') . "\n";
echo "   - POST最大大小: $postMaxSize\n";

// 转换内存限制为字节进行比较
function parseSize($size) {
    $size = trim($size);
    $last = strtolower($size[strlen($size)-1]);
    $size = (int)$size;
    switch($last) {
        case 'g': $size *= 1024;
        case 'm': $size *= 1024;
        case 'k': $size *= 1024;
    }
    return $size;
}

if (parseSize($memoryLimit) < parseSize('128M')) {
    $warnings[] = "内存限制较低，建议至少128M";
}

if ($maxExecutionTime > 0 && $maxExecutionTime < 60) {
    $warnings[] = "执行时间限制较短，可能影响长时间操作";
}

// 检查错误日志
echo "\n📋 错误日志检查:\n";
$errorLogFile = 'logs/api_errors.log';
if (file_exists($errorLogFile)) {
    $errorLines = file($errorLogFile, FILE_IGNORE_NEW_LINES);
    $recentErrors = array_slice($errorLines, -5);
    
    echo "   - 错误日志文件: ✅ 存在 (" . count($errorLines) . " 条记录)\n";
    echo "   - 最近错误:\n";
    
    foreach ($recentErrors as $error) {
        echo "     • $error\n";
    }
} else {
    echo "   - 错误日志文件: ⚠️  不存在 (可能是新安装)\n";
}

// 总结报告
echo "\n" . str_repeat("=", 60) . "\n";
echo "📊 诊断总结报告\n";
echo str_repeat("=", 60) . "\n";

if (empty($issues) && empty($warnings)) {
    echo "🎉 恭喜！未发现问题，系统配置正常。\n";
} else {
    if (!empty($issues)) {
        echo "❌ 发现 " . count($issues) . " 个严重问题:\n";
        foreach ($issues as $i => $issue) {
            echo "   " . ($i + 1) . ". $issue\n";
        }
        echo "\n";
    }
    
    if (!empty($warnings)) {
        echo "⚠️  发现 " . count($warnings) . " 个警告:\n";
        foreach ($warnings as $i => $warning) {
            echo "   " . ($i + 1) . ". $warning\n";
        }
        echo "\n";
    }
}

if (!empty($suggestions)) {
    echo "💡 修复建议:\n";
    foreach ($suggestions as $i => $suggestion) {
        echo "   " . ($i + 1) . ". $suggestion\n";
    }
    echo "\n";
}

echo "🔧 常见修复方法:\n";
echo "   1. 检查PHP配置: php -m | grep -E 'exec|posix'\n";
echo "   2. 设置目录权限: chmod 755 logs/\n";
echo "   3. 查看PHP错误日志: tail -f /var/log/php_errors.log\n";
echo "   4. 测试API调试版本: POST scheduler_api_debug.php\n";
echo "   5. 使用优化版本: 将 scheduler_api_v2.php 重命名为 scheduler_api.php\n";

echo "\n📞 如果问题仍然存在:\n";
echo "   - 查看日志文件: logs/api_debug.log\n";
echo "   - 联系系统管理员检查服务器配置\n";
echo "   - 确认Web服务器用户有执行PHP脚本的权限\n";

echo "\n🏁 诊断完成\n"; 