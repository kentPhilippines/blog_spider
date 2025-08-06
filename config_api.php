<?php
/**
 * 配置管理API
 */

// 设置时区为北京时间
date_default_timezone_set('Asia/Shanghai');

/**
 * 配置API接口
 * 处理前端配置请求
 */

// 关闭错误输出到浏览器，防止影响JSON格式
error_reporting(0);
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// 处理OPTIONS请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once 'config_manager.php';
require_once 'spider_v2.php';

// 读取JSON数据
$json_data = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && 
    strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $json_string = file_get_contents('php://input');
    if ($json_string) {
        $json_data = json_decode($json_string, true);
    }
}

try {
    $configManager = new ConfigManager();
    
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    
    switch ($action) {
        case 'get_config':
            echo json_encode([
                'success' => true,
                'config' => $configManager->getAllConfig()
            ]);
            break;
            
        case 'get_domains':
            echo json_encode([
                'success' => true,
                'domains' => $configManager->getDomains()
            ]);
            break;
            
        case 'get_domain':
            $id = $_GET['id'] ?? '';
            if (empty($id)) {
                throw new Exception('域名ID不能为空');
            }
            
            $domain = $configManager->getDomainById($id);
            if (!$domain) {
                throw new Exception('域名不存在');
            }
            
            echo json_encode([
                'success' => true,
                'domain' => $domain
            ]);
            break;
            
        case 'add_domain':
            $name = $json_data['name'] ?? $_POST['name'] ?? '';
            $domain = $json_data['domain'] ?? $_POST['domain'] ?? '';
            $enabled = isset($json_data['enabled']) ? $json_data['enabled'] : (($_POST['enabled'] ?? '0') === '1');
            
            if (empty($name) || empty($domain)) {
                throw new Exception('域名名称和地址不能为空');
            }
            
            // 获取可选的高级配置，如果为空则使用默认值
            $username = $json_data['username'] ?? $_POST['username'] ?? '';
            $password = $json_data['password'] ?? $_POST['password'] ?? '';
            $loginInterface = $json_data['login_interface'] ?? $_POST['login_interface'] ?? '';
            $deleteInterface = $json_data['delete_interface'] ?? $_POST['delete_interface'] ?? '';
            
            // 如果为空则使用默认值
            if (empty($username)) $username = 'administrator';
            if (empty($password)) $password = 'pax2017htgl';
            if (empty($loginInterface)) $loginInterface = '/@admin/efe.php?_s=/public/login.html';
            if (empty($deleteInterface)) $deleteInterface = '/@admin/efe.php?_s=/huancun/delall.html';
            
            $id = $configManager->addDomain($name, $domain, $username, $password, $loginInterface, $deleteInterface);
            
            if (!$enabled) {
                $configManager->toggleDomain($id);
            }
            
            echo json_encode([
                'success' => true,
                'message' => '域名添加成功',
                'id' => $id
            ]);
            break;
            
        case 'update_domain':
            $id = $json_data['id'] ?? $_POST['id'] ?? '';
            $name = $json_data['name'] ?? $_POST['name'] ?? '';
            $domain = $json_data['domain'] ?? $_POST['domain'] ?? '';
            $enabled = isset($json_data['enabled']) ? $json_data['enabled'] : (($_POST['enabled'] ?? '0') === '1');
            
            if (empty($id)) {
                throw new Exception('域名ID不能为空');
            }
            
            // 如果只传递了enabled状态（用于切换启用/禁用），则只更新状态
            if (isset($json_data['enabled']) && !isset($json_data['name'])) {
                $newStatus = $configManager->toggleDomain($id, $enabled);
                echo json_encode([
                    'success' => true,
                    'message' => '域名状态已' . ($newStatus ? '启用' : '禁用'),
                    'enabled' => $newStatus
                ]);
                break;
            }
            
            if (empty($name) || empty($domain)) {
                throw new Exception('域名名称和地址不能为空');
            }
            
            // 获取现有域名信息以保持其他字段不变
            $existingDomain = $configManager->getDomainById($id);
            if (!$existingDomain) {
                throw new Exception('域名不存在');
            }
            
            // 获取可选的高级配置，如果为空则保持原值
            $username = $json_data['username'] ?? $_POST['username'] ?? '';
            $password = $json_data['password'] ?? $_POST['password'] ?? '';
            $loginInterface = $json_data['login_interface'] ?? $_POST['login_interface'] ?? '';
            $deleteInterface = $json_data['delete_interface'] ?? $_POST['delete_interface'] ?? '';
            
            // 如果传递的值为空，保持原有值；如果有值则更新
            if (empty($username)) $username = $existingDomain['username'];
            if (empty($password)) $password = $existingDomain['password'];
            if (empty($loginInterface)) $loginInterface = $existingDomain['login_interface'];
            if (empty($deleteInterface)) $deleteInterface = $existingDomain['delete_interface'];
            
            $configManager->updateDomain($id, $name, $domain, $username, $password, $loginInterface, $deleteInterface, $enabled);
            
            echo json_encode([
                'success' => true,
                'message' => '域名更新成功'
            ]);
            break;
            
        case 'delete_domain':
            $id = $json_data['id'] ?? $_POST['id'] ?? '';
            if (empty($id)) {
                throw new Exception('域名ID不能为空');
            }
            
            $configManager->deleteDomain($id);
            
            echo json_encode([
                'success' => true,
                'message' => '域名删除成功'
            ]);
            break;
            
        case 'toggle_domain':
            $id = $json_data['id'] ?? $_POST['id'] ?? '';
            if (empty($id)) {
                throw new Exception('域名ID不能为空');
            }
            
            $newStatus = $configManager->toggleDomain($id);
            
            echo json_encode([
                'success' => true,
                'message' => '域名状态已' . ($newStatus ? '启用' : '禁用'),
                'enabled' => $newStatus
            ]);
            break;
            
        case 'test_connection':
            $domain = $json_data['domain'] ?? $_POST['domain'] ?? '';
            $loginInterface = $json_data['login_interface'] ?? $_POST['login_interface'] ?? '';
            
            if (empty($domain) || empty($loginInterface)) {
                throw new Exception('域名和登录接口不能为空');
            }
            
            $result = $configManager->testDomainConnection($domain, $loginInterface);
            
            echo json_encode([
                'success' => $result['success'],
                'message' => $result['message']
            ]);
            break;
            
        case 'test_domain':
            $domain = $json_data['domain'] ?? $_POST['domain'] ?? '';
            
            if (empty($domain)) {
                throw new Exception('域名不能为空');
            }
            
            // 使用默认登录接口进行测试
            // 从配置中获取该域名的登录接口
            $domains = $configManager->getDomains();
            $loginInterface = '/@admin/efe.php?_s=/public/login.html'; // 默认接口
            
            foreach ($domains as $domainConfig) {
                if ($domainConfig['domain'] === $domain) {
                    $loginInterface = $domainConfig['login_interface'] ?: '/@admin/efe.php?_s=/public/login.html';
                    break;
                }
            }
            $result = $configManager->testDomainConnection($domain, $loginInterface);
            
            echo json_encode([
                'success' => $result['success'],
                'message' => $result['message'],
                'result' => $result
            ]);
            break;
            
        case 'update_task':
            $enabled = ($_POST['enabled'] ?? '0') === '1';
            $time = $_POST['time'] ?? '00:00';
            
            // 验证时间格式
            if (!preg_match('/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/', $time)) {
                throw new Exception('时间格式错误');
            }
            
            $configManager->updateTaskConfig($enabled, $time);
            
            echo json_encode([
                'success' => true,
                'message' => '任务设置已保存'
            ]);
            break;
            
        case 'get_stats':
            echo json_encode([
                'success' => true,
                'stats' => $configManager->getStats()
            ]);
            break;
            
        case 'batch_import_domains':
            // 批量导入域名
            try {
                $domains = $json_data['domains'] ?? [];
                
                if (empty($domains) || !is_array($domains)) {
                    throw new Exception('没有有效的域名数据');
                }
                
                $importedCount = 0;
                $skippedCount = 0;
                $errors = [];
                
                // 获取现有域名列表以检查重复
                $existingDomains = $configManager->getDomains();
                $existingUrls = array_column($existingDomains, 'domain');
                
                foreach ($domains as $index => $domainData) {
                    try {
                        $name = trim($domainData['name'] ?? '');
                        $domain = trim($domainData['domain'] ?? '');
                        
                        if (empty($name) || empty($domain)) {
                            $errors[] = "第 " . ($index + 1) . " 行：缺少必填字段 name 或 domain";
                            continue;
                        }
                        
                        // 检查是否重复
                        if (in_array($domain, $existingUrls)) {
                            $skippedCount++;
                            continue;
                        }
                        
                        // 获取可选字段，设置默认值
                        $username = trim($domainData['username'] ?? '') ?: 'administrator';
                        $password = trim($domainData['password'] ?? '') ?: 'pax2017htgl';
                        $loginInterface = trim($domainData['login_interface'] ?? '') ?: '/@admin/efe.php?_s=/public/login.html';
                        $deleteInterface = trim($domainData['delete_interface'] ?? '') ?: '/@admin/efe.php?_s=/huancun/delall.html';
                        
                        // 处理enabled字段
                        $enabled = true; // 默认启用
                        if (isset($domainData['enabled'])) {
                            if (is_bool($domainData['enabled'])) {
                                $enabled = $domainData['enabled'];
                            } else {
                                $enabled = ($domainData['enabled'] === '1' || 
                                          strtolower($domainData['enabled']) === 'true' ||
                                          $domainData['enabled'] === true);
                            }
                        }
                        
                        // 添加域名
                        $id = $configManager->addDomain($name, $domain, $username, $password, $loginInterface, $deleteInterface);
                        
                        // 如果需要禁用，则切换状态
                        if (!$enabled) {
                            $configManager->toggleDomain($id);
                        }
                        
                        $importedCount++;
                        $existingUrls[] = $domain; // 添加到已存在列表，避免批量导入中的重复
                        
                    } catch (Exception $e) {
                        $errors[] = "第 " . ($index + 1) . " 行：" . $e->getMessage();
                    }
                }
                
                // 准备响应消息
                $message = "批量导入完成！";
                if ($importedCount > 0) {
                    $message .= "成功导入 {$importedCount} 个域名。";
                }
                if ($skippedCount > 0) {
                    $message .= "跳过 {$skippedCount} 个重复域名。";
                }
                if (!empty($errors)) {
                    $message .= "发生 " . count($errors) . " 个错误。";
                }
                
                echo json_encode([
                    'success' => true,
                    'message' => $message,
                    'imported_count' => $importedCount,
                    'skipped_count' => $skippedCount,
                    'error_count' => count($errors),
                    'errors' => $errors
                ], JSON_UNESCAPED_UNICODE);
                
            } catch (Exception $e) {
                echo json_encode([
                    'success' => false,
                    'message' => $e->getMessage()
                ], JSON_UNESCAPED_UNICODE);
            }
            break;

        case 'run_task':
            // 立即执行爬虫任务
            try {
                $configManager = new ConfigManager();
                
                // 获取所有启用的域名
                $domains = $configManager->getDomains();
                $activeDomains = array_filter($domains, function($domain) {
                    return $domain['enabled'] === true;
                });
                
                if (empty($activeDomains)) {
                    throw new Exception('没有启用的域名配置');
                }
                
                $results = [];
                $successCount = 0;
                $failCount = 0;
                
                // 为每个启用的域名执行任务
                foreach ($activeDomains as $domain) {
                    try {
                        // 为当前域名创建新的爬虫实例
                        $domainSpider = new BlogSpiderV2();
                        
                        // 使用输出缓冲捕获日志输出
                        ob_start();
                        $result = $domainSpider->runTaskForDomain($domain);
                        ob_end_clean(); // 丢弃输出
                        
                        if ($result) {
                            $successCount++;
                            $results[] = [
                                'domain' => $domain['name'],
                                'status' => 'success',
                                'message' => '任务执行成功'
                            ];
                        } else {
                            $failCount++;
                            $results[] = [
                                'domain' => $domain['name'],
                                'status' => 'failed',
                                'message' => '任务执行失败'
                            ];
                        }
                    } catch (Exception $e) {
                        $failCount++;
                        $results[] = [
                            'domain' => $domain['name'],
                            'status' => 'error',
                            'message' => $e->getMessage()
                        ];
                    }
                }
                
                $totalCount = count($activeDomains);
                $message = "任务执行完成！总计: {$totalCount}个域名，成功: {$successCount}个，失败: {$failCount}个";
                
                echo json_encode([
                    'success' => true,
                    'message' => $message,
                    'data' => [
                        'total' => $totalCount,
                        'success' => $successCount,
                        'failed' => $failCount,
                        'results' => $results
                    ]
                ], JSON_UNESCAPED_UNICODE);
                
            } catch (Exception $e) {
                echo json_encode([
                    'success' => false,
                    'message' => $e->getMessage()
                ], JSON_UNESCAPED_UNICODE);
            }
            break;
            
        default:
            throw new Exception('无效的操作');
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}