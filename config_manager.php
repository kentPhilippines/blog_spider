<?php
/**
 * 配置管理器类
 * 负责管理域名、用户凭据、调度器设置等配置
 */

// 设置时区为北京时间
date_default_timezone_set('Asia/Shanghai');

class ConfigManager {
    private $configFile = 'domain_config.json';
    private $config;
    
    public function __construct() {
        $this->loadConfig();
    }
    
    /**
     * 加载配置文件
     */
    private function loadConfig() {
        if (!file_exists($this->configFile)) {
            $this->createDefaultConfig();
        }
        
        $content = file_get_contents($this->configFile);
        $this->config = json_decode($content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('配置文件格式错误: ' . json_last_error_msg());
        }
    }
    
    /**
     * 创建默认配置文件
     */
    private function createDefaultConfig() {
        $defaultConfig = [
            'domains' => [],
            'last_updated' => date('Y-m-d H:i:s'),
            'task_enabled' => false,
            'task_time' => '00:00'
        ];
        
        file_put_contents($this->configFile, json_encode($defaultConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->config = $defaultConfig;
    }
    
    /**
     * 保存配置到文件
     */
    private function saveConfig() {
        $this->config['last_updated'] = date('Y-m-d H:i:s');
        $result = file_put_contents($this->configFile, json_encode($this->config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        if ($result === false) {
            throw new Exception('无法保存配置文件');
        }
        
        return true;
    }
    
    /**
     * 获取所有域名配置
     */
    public function getDomains() {
        return $this->config['domains'] ?? [];
    }
    
    /**
     * 获取启用的域名配置
     */
    public function getEnabledDomains() {
        $domains = $this->getDomains();
        return array_filter($domains, function($domain) {
            return $domain['enabled'] ?? false;
        });
    }
    
    /**
     * 根据ID获取域名配置
     */
    public function getDomainById($id) {
        $domains = $this->getDomains();
        foreach ($domains as $domain) {
            if ($domain['id'] == $id) {
                return $domain;
            }
        }
        return null;
    }
    
    /**
     * 添加域名配置
     */
    public function addDomain($name, $domain, $username, $password, $loginInterface, $deleteInterface) {
        // 验证域名格式
        if (!$this->isValidDomain($domain)) {
            throw new Exception('无效的域名格式');
        }
        
        // 检查域名是否已存在
        if ($this->isDomainExists($domain)) {
            throw new Exception('域名已存在');
        }
        
        $newId = $this->getNextDomainId();
        $newDomain = [
            'id' => $newId,
            'name' => $name,
            'domain' => $domain,
            'username' => $username,
            'password' => $password,
            'login_interface' => $loginInterface,
            'delete_interface' => $deleteInterface,
            'enabled' => true,
            'added_time' => date('Y-m-d H:i:s')
        ];
        
        $this->config['domains'][] = $newDomain;
        $this->saveConfig();
        
        return $newId;
    }
    
    /**
     * 更新域名配置
     */
    public function updateDomain($id, $name, $domain, $username, $password, $loginInterface, $deleteInterface, $enabled = true) {
        $domains = &$this->config['domains'];
        
        for ($i = 0; $i < count($domains); $i++) {
            if ($domains[$i]['id'] == $id) {
                // 如果域名有变化，检查新域名是否已存在
                if ($domains[$i]['domain'] !== $domain && $this->isDomainExists($domain)) {
                    throw new Exception('域名已存在');
                }
                
                if (!$this->isValidDomain($domain)) {
                    throw new Exception('无效的域名格式');
                }
                
                $domains[$i]['name'] = $name;
                $domains[$i]['domain'] = $domain;
                $domains[$i]['username'] = $username;
                $domains[$i]['password'] = $password;
                $domains[$i]['login_interface'] = $loginInterface;
                $domains[$i]['delete_interface'] = $deleteInterface;
                $domains[$i]['enabled'] = $enabled;
                
                $this->saveConfig();
                return true;
            }
        }
        
        throw new Exception('域名不存在');
    }
    
    /**
     * 删除域名配置
     */
    public function deleteDomain($id) {
        $domains = &$this->config['domains'];
        
        for ($i = 0; $i < count($domains); $i++) {
            if ($domains[$i]['id'] == $id) {
                array_splice($domains, $i, 1);
                $this->saveConfig();
                return true;
            }
        }
        
        throw new Exception('域名不存在');
    }
    
    /**
     * 切换域名启用状态
     */
    public function toggleDomain($id) {
        $domains = &$this->config['domains'];
        
        for ($i = 0; $i < count($domains); $i++) {
            if ($domains[$i]['id'] == $id) {
                $domains[$i]['enabled'] = !($domains[$i]['enabled'] ?? false);
                $this->saveConfig();
                return $domains[$i]['enabled'];
            }
        }
        
        throw new Exception('域名不存在');
    }
    
    /**
     * 获取下一个域名ID
     */
    private function getNextDomainId() {
        $maxId = 0;
        foreach ($this->config['domains'] as $domain) {
            if ($domain['id'] > $maxId) {
                $maxId = $domain['id'];
            }
        }
        return $maxId + 1;
    }
    
    /**
     * 检查域名是否已存在
     */
    private function isDomainExists($domain) {
        foreach ($this->config['domains'] as $existingDomain) {
            if ($existingDomain['domain'] === $domain) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * 验证域名格式
     */
    private function isValidDomain($domain) {
        return filter_var($domain, FILTER_VALIDATE_URL) !== false;
    }
    
    /**
     * 测试域名连接
     */
    public function testDomainConnection($domain, $loginInterface) {
        $fullUrl = rtrim($domain, '/') . $loginInterface;
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $fullUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return [
                'success' => false,
                'message' => "连接错误: $error"
            ];
        }
        
        if ($httpCode >= 200 && $httpCode < 400) {
            return [
                'success' => true,
                'message' => "连接成功 (HTTP $httpCode)",
                'http_code' => $httpCode
            ];
        } else {
            return [
                'success' => false,
                'message' => "HTTP错误码: $httpCode"
            ];
        }
    }
    
    /**
     * 获取任务配置
     */
    public function getTaskConfig() {
        return [
            'enabled' => $this->config['task_enabled'] ?? false,
            'time' => $this->config['task_time'] ?? '00:00'
        ];
    }
    
    /**
     * 更新任务配置
     */
    public function updateTaskConfig($enabled, $time) {
        $this->config['task_enabled'] = $enabled;
        $this->config['task_time'] = $time;
        $this->saveConfig();
    }
    
    /**
     * 获取配置值
     */
    public function get($key, $default = null) {
        return $this->config[$key] ?? $default;
    }
    
    /**
     * 设置配置值
     */
    public function set($key, $value) {
        $this->config[$key] = $value;
        $this->saveConfig();
    }
    
    /**
     * 获取完整配置
     */
    public function getAllConfig() {
        return $this->config;
    }
    
    /**
     * 获取统计信息
     */
    public function getStats() {
        $domains = $this->getDomains();
        $enabledDomains = $this->getEnabledDomains();
        
        return [
            'total_domains' => count($domains),
            'enabled_domains' => count($enabledDomains),
            'disabled_domains' => count($domains) - count($enabledDomains),
            'task_enabled' => $this->config['task_enabled'] ?? false,
            'last_updated' => $this->config['last_updated'] ?? 'N/A'
        ];
    }
}