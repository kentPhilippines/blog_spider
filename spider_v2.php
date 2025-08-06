<?php
/**
 * 博客爬虫程序 V2 - 支持配置管理
 * 使用配置文件管理域名和其他设置
 */

// 设置时区为北京时间
date_default_timezone_set('Asia/Shanghai');

require_once 'config_manager.php';

class BlogSpiderV2 {
    private $cookieFile;
    private $userAgent;
    private $configManager;
    private $currentDomain; // 当前处理的域名配置
    
    public function __construct() {
        $this->cookieFile = tempnam(sys_get_temp_dir(), 'spider_cookies');
        $this->userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36';
        $this->configManager = new ConfigManager();
    }
    
    /**
     * 设置当前处理的域名配置
     */
    public function setCurrentDomain($domainConfig) {
        $this->currentDomain = $domainConfig;
        // 为每个域名使用独立的Cookie文件
        $this->cookieFile = tempnam(sys_get_temp_dir(), 'spider_cookies_' . $domainConfig['id']);
    }
    
    /**
     * 获取配置管理器
     */
    public function getConfigManager() {
        return $this->configManager;
    }
    
    /**
     * 获取当前域名配置
     */
    public function getCurrentDomain() {
        return $this->currentDomain;
    }
    
    /**
     * 记录日志到文件
     */
    private function log($message, $level = 'INFO') {
        $timestamp = date('Y-m-d H:i:s');
        $domainName = $this->currentDomain['name'] ?? 'Unknown';
        $logMessage = "[$timestamp] [$level] [$domainName] $message";
        
        // 只在CLI模式下输出到控制台，避免影响API响应
        if (php_sapi_name() === 'cli') {
            echo $logMessage . "\n";
        }
        
        // 记录到文件
        $logFile = 'logs/spider_' . date('Y-m-d') . '.log';
        if (!is_dir('logs')) {
            mkdir('logs', 0755, true);
        }
        file_put_contents($logFile, $logMessage . "\n", FILE_APPEND | LOCK_EX);
    }
    
    /**
     * 发送HTTP请求
     */
    private function sendRequest($url, $postData = null, $headers = []) {
        $this->log("🌐 准备发送HTTP请求到: $url");
        if ($postData) {
            $this->log("📤 POST数据: " . json_encode($postData));
        }
        
        $ch = curl_init();
        
        $defaultOptions = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_USERAGENT => $this->userAgent,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_REFERER => $url,
        ];
        
        if ($postData) {
            $defaultOptions[CURLOPT_POST] = true;
            $defaultOptions[CURLOPT_POSTFIELDS] = http_build_query($postData);
            $defaultOptions[CURLOPT_HTTPHEADER] = array_merge([
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language: zh-CN,zh;q=0.8,en-US;q=0.5,en;q=0.3',
                'Accept-Encoding: gzip, deflate',
                'Connection: keep-alive',
                'Upgrade-Insecure-Requests: 1',
            ], $headers);
        }
        
        curl_setopt_array($ch, $defaultOptions);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            $this->log("❌ cURL错误: $error", 'ERROR');
            return false;
        }
        
        $this->log("📨 HTTP状态码: $httpCode");
        $this->log("📄 响应长度: " . strlen($response) . " 字节");
        
        return [
            'content' => $response,
            'http_code' => $httpCode
        ];
    }
    
    /**
     * 解析HTML表单
     */
    private function parseForm($html) {
        $this->log("🔍 开始解析HTML表单");
        
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        @$doc->loadHTML($html);
        libxml_clear_errors();
        
        $forms = $doc->getElementsByTagName('form');
        $this->log("📋 找到 " . $forms->length . " 个表单");
        
        if ($forms->length > 0) {
            $form = $forms->item(0);
            $inputs = $form->getElementsByTagName('input');
            
            $formData = [];
            $this->log("🔍 解析表单字段:");
            
            foreach ($inputs as $input) {
                $type = strtolower($input->getAttribute('type'));
                $name = strtolower($input->getAttribute('name'));
                $value = $input->getAttribute('value');
                
                if ($type !== 'submit' && !empty($name)) {
                    $formData[$name] = $value;
                    $this->log("  - $name: $value");
                }
            }
            
            return $formData;
        }
        
        $this->log("❌ 未找到表单", 'ERROR');
        return false;
    }
    
    /**
     * 解析登录页面
     */
    private function parseLoginPage($html) {
        $this->log("🔍 开始解析登录页面");
        
        if (!$this->currentDomain) {
            $this->log("❌ 未设置当前域名配置", 'ERROR');
            return false;
        }
        
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        @$doc->loadHTML($html);
        libxml_clear_errors();
        
        $forms = $doc->getElementsByTagName('form');
        if ($forms->length === 0) {
            $this->log("❌ 未找到登录表单", 'ERROR');
            return false;
        }
        
        $loginForm = $forms->item(0);
        $inputs = $loginForm->getElementsByTagName('input');
        
        $formData = [];
        $this->log("🔍 解析登录表单字段:");
        
        foreach ($inputs as $input) {
            $name = $input->getAttribute('name');
            $type = strtolower($input->getAttribute('type'));
            $value = $input->getAttribute('value');
            
            if (!empty($name)) {
                $formData[$name] = $value;
                $this->log("  - $name [$type]: $value");
            }
        }
        
        // 设置用户名和密码
        foreach ($formData as $name => &$value) {
            $nameLower = strtolower($name);
            if (strpos($nameLower, 'user') !== false || 
                strpos($nameLower, 'name') !== false || 
                strpos($nameLower, 'account') !== false ||
                $nameLower === 'username' || $nameLower === 'user_name') {
                $value = $this->currentDomain['username'];
                $this->log("✏️ 设置用户名字段 $name: " . $this->currentDomain['username']);
            } elseif (strpos($nameLower, 'pass') !== false || 
                      strpos($nameLower, 'pwd') !== false ||
                      $nameLower === 'password') {
                $value = $this->currentDomain['password'];
                $this->log("✏️ 设置密码字段 $name");
            }
        }
        
        $action = $loginForm->getAttribute('action');
        $loginUrl = $this->getLoginUrl();
        
        // 处理相对路径
        if (empty($action)) {
            $action = $loginUrl;
        } elseif (substr($action, 0, 1) === '/') {
            $action = rtrim($this->currentDomain['domain'], '/') . $action;
        } elseif (!filter_var($action, FILTER_VALIDATE_URL)) {
            $action = rtrim($this->currentDomain['domain'], '/') . '/' . ltrim($action, '/');
        }
        
        return [
            'action' => $action,
            'data' => $formData
        ];
    }
    
    /**
     * 获取登录URL
     */
    public function getLoginUrl() {
        if (!$this->currentDomain) {
            throw new Exception('未设置当前域名配置');
        }
        return rtrim($this->currentDomain['domain'], '/') . $this->currentDomain['login_interface'];
    }
    
    /**
     * 获取删除缓存URL
     */
    public function getDeleteUrl() {
        if (!$this->currentDomain) {
            throw new Exception('未设置当前域名配置');
        }
        return rtrim($this->currentDomain['domain'], '/') . $this->currentDomain['delete_interface'];
    }
    
    /**
     * 执行登录
     */
    public function login() {
        if (!$this->currentDomain) {
            $this->log("❌ 未设置当前域名配置", 'ERROR');
            return false;
        }
        
        $this->log("🚀 开始登录流程");
        $this->log("🌐 域名: " . $this->currentDomain['name']);
        $this->log("👤 用户名: " . $this->currentDomain['username']);
        
        // 1. 获取登录页面
        $loginUrl = $this->getLoginUrl();
        $this->log("📄 获取登录页面: $loginUrl");
        
        $response = $this->sendRequest($loginUrl);
        if (!$response) {
            $this->log("❌ 无法获取登录页面", 'ERROR');
            return false;
        }
        
        // 保存登录页面响应用于调试
        $responseFile = 'login_page_response_' . date('Y-m-d_H-i-s') . '.html';
        file_put_contents($responseFile, $response['content']);
        $this->log("📁 登录页面响应已保存到: $responseFile");
        
        // 2. 解析登录表单
        $loginForm = $this->parseLoginPage($response['content']);
        if (!$loginForm) {
            $this->log("❌ 解析登录表单失败", 'ERROR');
            return false;
        }
        
        // 3. 提交登录表单
        $this->log("📤 提交登录表单到: " . $loginForm['action']);
        $loginResponse = $this->sendRequest($loginForm['action'], $loginForm['data']);
        
        if (!$loginResponse) {
            $this->log("❌ 登录请求失败", 'ERROR');
            return false;
        }
        
        // 保存登录响应用于调试
        $loginResponseFile = 'login_response_' . date('Y-m-d_H-i-s') . '.html';
        file_put_contents($loginResponseFile, $loginResponse['content']);
        $this->log("📁 登录响应已保存到: $loginResponseFile");
        
        // 4. 检查登录结果
        $loginResult = $this->checkLoginResult($loginResponse);
        if ($loginResult) {
            $this->log("✅ 登录成功！");
            return true;
        } else {
            $this->log("❌ 登录失败", 'ERROR');
            return false;
        }
    }
    
    /**
     * 检查登录结果
     */
    private function checkLoginResult($response) {
        $content = $response['content'];
        $httpCode = $response['http_code'];
        
        $this->log("🔍 分析登录结果...");
        
        // 检查HTTP状态码
        if ($httpCode >= 400) {
            $this->log("❌ HTTP错误: $httpCode", 'ERROR');
            return false;
        }
        
        // 检查响应内容长度
        $contentLength = strlen($content);
        $this->log("📊 响应内容长度: $contentLength 字节");
        
        // 检查成功标识
        $successIndicators = [
            'success', '成功', 'dashboard', 'admin', 'welcome',
            'logout', '登出', '退出', 'main', 'index'
        ];
        
        $failureIndicators = [
            'error', '错误', 'fail', '失败', 'invalid', '无效',
            'login', '登录', 'password', '密码', 'username', '用户名'
        ];
        
        $contentLower = strtolower($content);
        
        // 检查成功标识
        foreach ($successIndicators as $indicator) {
            if (strpos($contentLower, strtolower($indicator)) !== false) {
                $this->log("✅ 发现成功标识: $indicator");
                return true;
            }
        }
        
        // 检查失败标识
        foreach ($failureIndicators as $indicator) {
            if (strpos($contentLower, strtolower($indicator)) !== false) {
                $this->log("❌ 发现失败标识: $indicator");
                return false;
            }
        }
        
        // 如果没有明确的标识，根据内容长度判断
        if ($contentLength > 1000) {
            $this->log("💡 根据内容长度判断：可能登录成功");
            return true;
        } else {
            $this->log("❓ 登录状态未知，内容较短可能表示失败");
            return false;
        }
    }
    
    /**
     * 执行删除缓存操作
     */
    public function deleteCacheAll() {
        if (!$this->currentDomain) {
            $this->log("❌ 未设置当前域名配置", 'ERROR');
            return false;
        }
        
        $this->log("🗑️ 开始执行删除缓存操作");
        
        $deleteUrl = $this->getDeleteUrl();
        $this->log("🌐 删除接口: $deleteUrl");
        
        $response = $this->sendRequest($deleteUrl);
        if (!$response) {
            $this->log("❌ 删除缓存请求失败", 'ERROR');
            return false;
        }
        
        // 保存响应用于调试
        $responseFile = 'delete_cache_response_' . date('Y-m-d_H-i-s') . '.html';
        file_put_contents($responseFile, $response['content']);
        $this->log("📁 删除缓存响应已保存到: $responseFile");
        
        // 检查操作结果
        $content = $response['content'];
        $contentLower = strtolower($content);
        
        if (strpos($contentLower, 'success') !== false || 
            strpos($contentLower, '成功') !== false ||
            strpos($contentLower, 'ok') !== false) {
            $this->log("✅ 删除缓存操作成功！");
            return true;
        } else {
            $this->log("❓ 删除缓存操作结果未知");
            return false;
        }
    }
    
    /**
     * 访问指定URL
     */
    public function visitUrl($url) {
        $this->log("🌐 访问URL: $url");
        
        $response = $this->sendRequest($url);
        if ($response) {
            $this->log("✅ 访问成功");
            return $response;
        } else {
            $this->log("❌ 访问失败", 'ERROR');
            return false;
        }
    }
    
    /**
     * 执行完整任务（针对单个域名）
     */
    public function runTaskForDomain($domainConfig) {
        $this->setCurrentDomain($domainConfig);
        
        $this->log("🚀 开始执行任务");
        $this->log("🏷️ 域名: " . $domainConfig['name']);
        
        // 1. 登录
        if (!$this->login()) {
            $this->log("❌ 登录失败，跳过后续操作", 'ERROR');
            return false;
        }
        
        // 2. 删除缓存
        if (!$this->deleteCacheAll()) {
            $this->log("❌ 删除缓存失败", 'ERROR');
            return false;
        }
        
        $this->log("🎉 任务执行完成！");
        return true;
    }
    
    /**
     * 执行所有启用域名的完整任务
     */
    public function runFullTask() {
        $this->log("🚀 开始执行所有域名的完整任务");
        
        $enabledDomains = $this->configManager->getEnabledDomains();
        
        if (empty($enabledDomains)) {
            $this->log("⚠️ 没有启用的域名配置", 'WARN');
            return false;
        }
        
        $successCount = 0;
        $totalCount = count($enabledDomains);
        
        foreach ($enabledDomains as $domain) {
            $this->log("=" . str_repeat("=", 50));
            $this->log("🎯 处理域名: " . $domain['name']);
            
            if ($this->runTaskForDomain($domain)) {
                $successCount++;
                $this->log("✅ 域名 '{$domain['name']}' 处理成功");
            } else {
                $this->log("❌ 域名 '{$domain['name']}' 处理失败", 'ERROR');
            }
        }
        
        $this->log("=" . str_repeat("=", 50));
        $this->log("📊 任务执行完成！成功: $successCount/$totalCount");
        
        return $successCount > 0;
    }
    
    /**
     * 析构函数
     */
    public function __destruct() {
        // 清理临时cookie文件
        if (file_exists($this->cookieFile)) {
            unlink($this->cookieFile);
        }
    }
}