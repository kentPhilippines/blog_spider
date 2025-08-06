<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🕷️ PHP爬虫调度器管理系统</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Microsoft YaHei', sans-serif;
        }
        
        .main-container {
            padding: 20px 0;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            transition: transform 0.3s ease;
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
        }
        
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
            animation: pulse 2s infinite;
        }
        
        .status-running {
            background: #28a745;
        }
        
        .status-stopped {
            background: #dc3545;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        
        .btn-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            border-radius: 25px;
            padding: 10px 25px;
            transition: all 0.3s ease;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .stats-card {
            background: linear-gradient(45deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .log-container {
            background: #1e1e1e;
            color: #00ff00;
            border-radius: 8px;
            padding: 15px;
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
            max-height: 300px;
            overflow-y: auto;
        }
        
        .hero-section {
            text-align: center;
            padding: 40px 0;
            color: white;
        }
        
        .feature-icon {
            font-size: 3rem;
            color: white;
            margin-bottom: 20px;
        }
        
        .loading-spinner {
            display: none;
        }
        
        .alert-floating {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1050;
            min-width: 300px;
        }
    </style>
</head>
<body>
    <div class="container main-container">
        <!-- 英雄区域 -->
        <div class="hero-section">
            <h1 class="display-4 mb-3">🕷️ PHP爬虫调度器</h1>
            <p class="lead">智能定时任务管理系统</p>
            <p class="text-white-75">无需系统cron，纯PHP实现的高效调度器</p>
        </div>
        
        <!-- 调度器控制面板 -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-cpu me-2"></i>调度器控制中心
                        </h5>
                        <div class="d-flex align-items-center">
                            <span class="badge bg-info me-2" id="environmentBadge">环境检测中...</span>
                            <span class="badge bg-secondary me-2" id="timezoneBadge">北京时间 (UTC+8)</span>
                        </div>
                    </div>
                    <div class="card-body">


                        <!-- 主控制面板 -->
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <div class="d-flex align-items-center mb-3">
                                    <span class="status-indicator status-stopped" id="statusIndicator"></span>
                                    <h6 class="mb-0 me-3">状态: <span id="statusText">检查中...</span></h6>
                                    <span class="badge bg-secondary" id="pidBadge">PID: -</span>
                                </div>
                                <div id="nextRunInfo" class="text-muted small mb-2">
                                    <i class="bi bi-clock me-1"></i>下次执行时间: 检查中...
                                </div>
                                <div id="serverTimeInfo" class="text-muted small">
                                    <i class="bi bi-globe me-1"></i>服务器时间: <span id="serverTime">--</span>
                                </div>
                            </div>
                            <div class="col-md-6 text-end">
                                <div class="btn-group me-2" role="group">
                                    <button class="btn btn-success" id="startBtn" onclick="controlScheduler('start')" title="启动调度器">
                                        <i class="bi bi-play me-1"></i>启动
                                    </button>
                                    <button class="btn btn-warning" id="stopBtn" onclick="controlScheduler('stop')" title="停止调度器">
                                        <i class="bi bi-stop me-1"></i>停止
                                    </button>
                                    <button class="btn btn-info" id="restartBtn" onclick="controlScheduler('restart')" title="重启调度器">
                                        <i class="bi bi-arrow-clockwise me-1"></i>重启
                                    </button>
                                </div>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-outline-secondary" onclick="refreshStatus()" title="刷新状态">
                                        <i class="bi bi-arrow-clockwise me-1"></i>刷新
                                    </button>
                                    <button class="btn btn-outline-primary" onclick="runTask()" title="立即执行任务">
                                        <i class="bi bi-lightning me-1"></i>执行
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- 进度条和倒计时 -->
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <small class="text-muted">今日执行进度</small>
                                    <small class="text-muted" id="progressText">等待状态更新...</small>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-success progress-bar-striped" id="progressBar" role="progressbar" style="width: 0%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- 快速操作区 -->
                        <div class="row mt-3 pt-3 border-top">
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">快速操作</small>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-info" onclick="toggleLogs()" title="查看日志">
                                            <i class="bi bi-file-text me-1"></i>日志
                                        </button>
                                        <button class="btn btn-outline-secondary" onclick="exportConfig()" title="导出配置">
                                            <i class="bi bi-download me-1"></i>导出
                                        </button>
                                        <button class="btn btn-outline-success" onclick="testConnection()" title="测试连接">
                                            <i class="bi bi-wifi me-1"></i>测试
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- 统计信息 -->
        <div class="row mb-4" id="statsRow" style="display: none;">
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(45deg, #667eea 0%, #764ba2 100%);">
                    <h3 id="totalRuns">0</h3>
                    <p class="mb-0">总运行次数</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(45f, #f093fb 0%, #f5576c 100%);">
                    <h3 id="successRate">0%</h3>
                    <p class="mb-0">成功率</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(45deg, #4facfe 0%, #00f2fe 100%);">
                    <h3 id="avgTime">0s</h3>
                    <p class="mb-0">平均时间</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(45deg, #43e97b 0%, #38f9d7 100%);">
                    <h6 id="lastRun">从未</h6>
                    <p class="mb-0">最后运行</p>
                </div>
            </div>
        </div>
        
        <!-- 功能菜单 -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="bi bi-gear-fill"></i>
                        </div>
                        <h5 class="card-title">系统配置</h5>
                        <p class="card-text">管理域名、用户凭据和定时任务设置</p>
                        <a href="config_v2.html" class="btn btn-custom">
                            <i class="bi bi-arrow-right me-1"></i>进入配置
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="bi bi-play-circle-fill"></i>
                        </div>
                        <h5 class="card-title">立即执行</h5>
                        <p class="card-text">手动触发登录和缓存清理任务</p>
                        <button class="btn btn-custom" onclick="runTask()">
                            <i class="bi bi-rocket me-1"></i>执行任务
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="bi bi-file-text-fill"></i>
                        </div>
                        <h5 class="card-title">查看日志</h5>
                        <p class="card-text">查看调度器执行日志和统计信息</p>
                        <button class="btn btn-custom" onclick="toggleLogs()">
                            <i class="bi bi-journal-text me-1"></i>查看日志
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- 日志显示区域 -->
        <div class="row" id="logsSection" style="display: none;">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-terminal me-2"></i>实时日志
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="log-container" id="logContent">
                            <div class="text-center text-muted">暂无日志信息</div>
                        </div>
                        <div class="text-end mt-3">
                            <button class="btn btn-outline-primary btn-sm" onclick="refreshLogs()">
                                <i class="bi bi-arrow-clockwise me-1"></i>刷新日志
                            </button>
                            <button class="btn btn-outline-secondary btn-sm" onclick="toggleLogs()">
                                <i class="bi bi-x-lg me-1"></i>关闭
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- 页脚 -->
        <div class="text-center text-white mt-5">
            <p>&copy; 2024 PHP爬虫调度器管理系统 | 版本 2.0</p>
            <p>
                <a href="README.md" class="text-white-50 me-3">
                    <i class="bi bi-book me-1"></i>使用说明
                </a>
                <a href="PHP调度器使用说明.md" class="text-white-50">
                    <i class="bi bi-info-circle me-1"></i>详细文档
                </a>
            </p>
        </div>
    </div>
    
    <!-- 浮动提示 -->
    <div id="alertContainer" class="alert-floating"></div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 全局配置
        let config = {
            apiEndpoint: 'scheduler_api.php',
            environment: 'development',
            timezone: 'Asia/Shanghai',
            retryCount: 3,
            refreshInterval: 30000,
            autoStart: true
        };

        // 页面加载完成后初始化
        document.addEventListener('DOMContentLoaded', function() {
            initializeApp();
        });

        // 应用初始化
        async function initializeApp() {
            showAlert('正在初始化系统...', 'info');
            
            try {
                await detectEnvironment();
                await refreshStatus();
                
                // 检查调度器状态，如果未运行则自动启动
                await autoStartScheduler();
                
                startAutoRefresh();
                updateServerTime();
                
                showAlert('系统初始化完成！', 'success');
            } catch (error) {
                console.error('初始化失败:', error);
                showAlert('系统初始化失败: ' + error.message, 'danger');
            }
        }

        // 自动启动调度器
        async function autoStartScheduler() {
            try {
                const data = await apiCall(`${config.apiEndpoint}?action=status`);
                
                if (data.success && !data.data.status.running) {
                    showAlert('调度器未运行，正在自动启动...', 'info');
                    
                    const startResult = await apiCall(config.apiEndpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'action=start'
                    });
                    
                    if (startResult.success) {
                        showAlert('调度器自动启动成功！', 'success');
                        setTimeout(refreshStatus, 1000);
                    } else {
                        showAlert('调度器自动启动失败: ' + startResult.message, 'warning');
                    }
                }
            } catch (error) {
                console.error('自动启动调度器失败:', error);
                showAlert('自动启动调度器失败: ' + error.message, 'warning');
            }
        }

        // 环境检测
        async function detectEnvironment() {
            const endpoints = [
                { name: 'scheduler_api_production.php', env: 'production' },
                { name: 'scheduler_api_v2.php', env: 'development_v2' },
                { name: 'scheduler_api.php', env: 'development' }
            ];

            let workingEndpoint = null;
            let detectedEnv = 'unknown';

            for (const endpoint of endpoints) {
                try {
                    const response = await fetch(endpoint.name + '?action=status', {
                        method: 'GET',
                        timeout: 5000
                    });
                    
                    if (response.ok) {
                        const text = await response.text();
                        const data = JSON.parse(text);
                        if (data && typeof data === 'object') {
                            workingEndpoint = endpoint.name;
                            detectedEnv = endpoint.env;
                            break;
                        }
                    }
                } catch (error) {
                    console.log(`测试端点 ${endpoint.name} 失败:`, error.message);
                }
            }

            config.apiEndpoint = workingEndpoint || 'scheduler_api.php';
            config.environment = detectedEnv;

            // 更新环境标识
            const envBadge = document.getElementById('environmentBadge');
            const envColors = {
                'production': 'bg-danger',
                'development_v2': 'bg-warning',
                'development': 'bg-info',
                'unknown': 'bg-secondary'
            };
            
            envBadge.className = `badge ${envColors[detectedEnv]} me-2`;
            envBadge.textContent = {
                'production': '生产环境',
                'development_v2': '开发环境V2',
                'development': '开发环境',
                'unknown': '未知环境'
            }[detectedEnv];

        }

        // 显示提示信息（改进版）
        function showAlert(message, type = 'info', duration = 5000) {
            const alertContainer = document.getElementById('alertContainer');
            const alertId = 'alert-' + Date.now();
            
            const alertHTML = `
                <div class="alert alert-${type} alert-dismissible fade show" id="${alertId}" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-${getAlertIcon(type)} me-2"></i>
                        <div>${message}</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            
            alertContainer.insertAdjacentHTML('beforeend', alertHTML);
            
            // 自动移除
            setTimeout(() => {
                const alert = document.getElementById(alertId);
                if (alert) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }
            }, duration);
        }

        // 获取提示图标
        function getAlertIcon(type) {
            const icons = {
                'success': 'check-circle',
                'danger': 'exclamation-triangle',
                'warning': 'exclamation-circle',
                'info': 'info-circle'
            };
            return icons[type] || 'info-circle';
        }

        // 带重试的API调用
        async function apiCall(endpoint, options = {}, retries = config.retryCount) {
            for (let i = 0; i < retries; i++) {
                try {
                    const response = await fetch(endpoint, {
                        timeout: 10000,
                        ...options
                    });
                    
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                    }
                    
                    const text = await response.text();
                    const data = JSON.parse(text);
                    return data;
                } catch (error) {
                    console.error(`API调用失败 (尝试 ${i + 1}/${retries}):`, error.message);
                    
                    if (i === retries - 1) {
                        throw error;
                    }
                    
                    // 等待后重试
                    await new Promise(resolve => setTimeout(resolve, 1000 * (i + 1)));
                }
            }
        }

        // 刷新调度器状态（改进版）
        async function refreshStatus() {
            try {
                const data = await apiCall(`${config.apiEndpoint}?action=status`);
                
                if (data.success) {
                    updateUI(data.data);
                } else {
                    showAlert('获取状态失败: ' + data.message, 'warning');
                }
            } catch (error) {
                console.error('刷新状态失败:', error);
                showAlert('网络错误: ' + error.message, 'danger');
                updateUIOffline();
            }
        }

        // 更新界面（改进版）
        function updateUI(data) {
            const { status, stats } = data;
            
            // 更新状态指示器
            const indicator = document.getElementById('statusIndicator');
            const statusText = document.getElementById('statusText');
            const pidBadge = document.getElementById('pidBadge');
            const nextRunInfo = document.getElementById('nextRunInfo');
            
            if (status.running) {
                indicator.className = 'status-indicator status-running';
                statusText.textContent = '运行中';
                pidBadge.textContent = `PID: ${status.pid}`;
                pidBadge.className = 'badge bg-success';
                
                if (status.next_run) {
                    nextRunInfo.innerHTML = `<i class="bi bi-clock me-1"></i>下次执行: ${formatDateTime(status.next_run)}`;
                }
                
                // 计算进度条
                updateProgressBar(status.next_run);
            } else {
                indicator.className = 'status-indicator status-stopped';
                statusText.textContent = '已停止';
                pidBadge.textContent = 'PID: -';
                pidBadge.className = 'badge bg-secondary';
                nextRunInfo.innerHTML = status.task_enabled ? 
                    '<i class="bi bi-exclamation-triangle me-1"></i>任务已启用但调度器未运行' : 
                    '<i class="bi bi-x-circle me-1"></i>定时任务已禁用';
                
                document.getElementById('progressBar').style.width = '0%';
                document.getElementById('progressText').textContent = '调度器未运行';
            }
            
            // 更新按钮状态
            document.getElementById('startBtn').disabled = status.running;
            document.getElementById('stopBtn').disabled = !status.running;
            document.getElementById('restartBtn').disabled = false;
            
            // 更新统计信息
            if (stats && stats.total_runs > 0) {
                document.getElementById('statsRow').style.display = 'block';
                document.getElementById('totalRuns').textContent = stats.total_runs || 0;
                document.getElementById('successRate').textContent = (stats.success_rate || 0) + '%';
                document.getElementById('avgTime').textContent = (stats.average_execution_time || 0) + 's';
                document.getElementById('lastRun').textContent = formatDateTime(stats.last_run) || '从未';
            }

            // 更新服务器时间
            if (data.server_time) {
                document.getElementById('serverTime').textContent = formatDateTime(data.server_time);
            }
        }

        // 离线状态UI更新
        function updateUIOffline() {
            const indicator = document.getElementById('statusIndicator');
            const statusText = document.getElementById('statusText');
            const pidBadge = document.getElementById('pidBadge');
            
            indicator.className = 'status-indicator status-offline';
            statusText.textContent = '连接失败';
            pidBadge.textContent = 'OFFLINE';
            pidBadge.className = 'badge bg-danger';
            
            // 禁用所有按钮
            ['startBtn', 'stopBtn', 'restartBtn'].forEach(id => {
                document.getElementById(id).disabled = true;
            });
        }

        // 更新进度条（改进版，支持北京时间）
        function updateProgressBar(nextRunTime) {
            if (!nextRunTime) return;
            
            try {
                // 使用服务器时间计算进度，确保时区一致
                const now = new Date();
                const nextRun = new Date(nextRunTime);
                
                // 获取北京时间的今天开始和结束
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                const tomorrow = new Date(today);
                tomorrow.setDate(tomorrow.getDate() + 1);
                
                const totalMs = tomorrow - today;
                const passedMs = now - today;
                const progress = Math.max(0, Math.min(100, (passedMs / totalMs) * 100));
                
                document.getElementById('progressBar').style.width = progress + '%';
                
                const remainingMs = nextRun - now;
                if (remainingMs > 0) {
                    const hours = Math.floor(remainingMs / (1000 * 60 * 60));
                    const minutes = Math.floor((remainingMs % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((remainingMs % (1000 * 60)) / 1000);
                    
                    if (hours > 0) {
                        document.getElementById('progressText').textContent = `距离执行还有 ${hours}小时 ${minutes}分钟`;
                    } else if (minutes > 0) {
                        document.getElementById('progressText').textContent = `距离执行还有 ${minutes}分钟 ${seconds}秒`;
                    } else {
                        document.getElementById('progressText').textContent = `即将执行 (${seconds}秒后)`;
                    }
                } else {
                    document.getElementById('progressText').textContent = '正在执行任务...';
                }
            } catch (error) {
                console.error('进度条更新失败:', error);
                document.getElementById('progressText').textContent = '时间计算错误';
            }
        }

        // 控制调度器（改进版）
        async function controlScheduler(action) {
            const button = document.getElementById(action + 'Btn');
            const originalText = button.innerHTML;
            
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>处理中...';
            
            try {
                const data = await apiCall(config.apiEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=${action}`
                });
                
                if (data.success) {
                    showAlert(data.message, 'success');
                    setTimeout(refreshStatus, 1000);
                } else {
                    showAlert(data.message, 'danger');
                }
            } catch (error) {
                showAlert('操作失败: ' + error.message, 'danger');
            } finally {
                button.disabled = false;
                button.innerHTML = originalText;
            }
        }

        // 执行任务（改进版）
        async function runTask() {
            showAlert('正在执行任务，请稍候...', 'info');
            
            try {
                const data = await apiCall('config_api.php?action=run_task', {
                    method: 'POST'
                });
                
                if (data.success) {
                    let message = data.message;
                    if (data.data && data.data.results) {
                        message += '<br><small>';
                        data.data.results.forEach(result => {
                            const icon = result.status === 'success' ? '✅' : '❌';
                            message += `${icon} ${result.domain}: ${result.message}<br>`;
                        });
                        message += '</small>';
                    }
                    showAlert(message, 'success', 8000);
                } else {
                    showAlert('任务执行失败: ' + data.message, 'danger');
                }
            } catch (error) {
                showAlert('网络错误: ' + error.message, 'danger');
            }
        }

        // 切换日志显示
        function toggleLogs() {
            const logsSection = document.getElementById('logsSection');
            if (logsSection && logsSection.style.display === 'none') {
                logsSection.style.display = 'block';
                refreshLogs();
            } else if (logsSection) {
                logsSection.style.display = 'none';
            } else {
                showAlert('日志功能暂未实现', 'info');
            }
        }

        // 刷新日志（改进版）
        async function refreshLogs() {
            try {
                const data = await apiCall(`${config.apiEndpoint}?action=logs`);
                
                if (data.success && data.data.logs) {
                    const logContent = document.getElementById('logContent');
                    if (logContent) {
                        logContent.innerHTML = data.data.logs.map(log => `<div>${escapeHtml(log)}</div>`).join('');
                        logContent.scrollTop = logContent.scrollHeight;
                    }
                } else {
                    const logContent = document.getElementById('logContent');
                    if (logContent) {
                        logContent.innerHTML = '<div class="text-center text-muted">暂无日志信息</div>';
                    }
                }
            } catch (error) {
                console.error('获取日志失败:', error);
                const logContent = document.getElementById('logContent');
                if (logContent) {
                    logContent.innerHTML = '<div class="text-danger">日志加载失败: ' + error.message + '</div>';
                }
            }
        }

        // 新增功能：导出配置
        async function exportConfig() {
            try {
                showAlert('正在导出配置...', 'info');
                
                const data = await apiCall('config_api.php?action=export_config');
                
                if (data.success) {
                    const blob = new Blob([JSON.stringify(data.data, null, 2)], { type: 'application/json' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = `blog_spider_config_${new Date().toISOString().split('T')[0]}.json`;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                    
                    showAlert('配置导出成功！', 'success');
                } else {
                    showAlert('导出失败: ' + data.message, 'danger');
                }
            } catch (error) {
                showAlert('导出失败: ' + error.message, 'danger');
            }
        }

        // 新增功能：测试连接
        async function testConnection() {
            showAlert('正在测试连接...', 'info');
            
            const startTime = Date.now();
            
            try {
                const data = await apiCall(`${config.apiEndpoint}?action=debug`);
                const endTime = Date.now();
                const responseTime = endTime - startTime;
                
                if (data.success) {
                    showAlert(`连接测试成功！响应时间: ${responseTime}ms`, 'success');
                } else {
                    showAlert('连接测试失败: ' + data.message, 'warning');
                }
            } catch (error) {
                const endTime = Date.now();
                const responseTime = endTime - startTime;
                showAlert(`连接测试失败: ${error.message} (用时: ${responseTime}ms)`, 'danger');
            }
        }

        // 自动刷新
        function startAutoRefresh() {
            setInterval(refreshStatus, config.refreshInterval);
        }

        // 更新服务器时间显示
        function updateServerTime() {
            setInterval(() => {
                const now = new Date();
                document.getElementById('serverTime').textContent = formatDateTime(now);
            }, 1000);
        }

        // 格式化日期时间（北京时间）
        function formatDateTime(dateStr) {
            if (!dateStr) return '';
            
            try {
                const date = new Date(dateStr);
                return date.toLocaleString('zh-CN', {
                    timeZone: 'Asia/Shanghai',
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                });
            } catch (error) {
                console.error('日期格式化失败:', error);
                return dateStr;
            }
        }

        // HTML转义函数
        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, function(m) { return map[m]; });
        }

        // 添加CSS样式
        const style = document.createElement('style');
        style.textContent = `
            .status-indicator {
                width: 12px;
                height: 12px;
                border-radius: 50%;
                display: inline-block;
                margin-right: 8px;
                animation: pulse 2s infinite;
            }
            .status-running {
                background-color: #28a745;
            }
            .status-stopped {
                background-color: #6c757d;
                animation: none;
            }
            .status-offline {
                background-color: #dc3545;
                animation: blink 1s infinite;
            }
            @keyframes pulse {
                0% { opacity: 1; }
                50% { opacity: 0.5; }
                100% { opacity: 1; }
            }
            @keyframes blink {
                0%, 50% { opacity: 1; }
                51%, 100% { opacity: 0.3; }
            }
            .progress-bar-striped {
                animation: progress-bar-stripes 1s linear infinite;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html> 