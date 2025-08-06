# PHP博客爬虫系统 v2

这是一个完整的PHP爬虫和定时任务管理系统，支持自动登录、缓存清理和PHP内置调度器。

## 主要特性

- 🔐 **智能登录**: 自动识别和填写登录表单
- 🍪 **会话管理**: 智能Cookie处理和会话维持
- 🎯 **表单解析**: 自动解析HTML表单并提取字段
- ⏰ **PHP调度器**: 内置定时任务调度器，无需系统cron
- 🌐 **Web管理界面**: 现代化的配置管理界面
- 📊 **实时监控**: 任务执行状态监控和统计
- 📝 **详细日志**: 完整的执行日志和调试信息
- ⚙️ **动态配置**: 基于JSON的动态配置管理
- 🔄 **错误重试**: 网络错误自动重试机制
- 📱 **多平台支持**: 支持Windows、Linux、macOS

## 文件结构

### 核心组件
- `php_scheduler.php` - PHP内置调度器核心
- `spider_v2.php` - 升级版爬虫类
- `config_manager.php` - 动态配置管理器
- `domain_config.json` - 配置数据文件

### 管理工具
- `start_scheduler.php` - 命令行管理工具
- `scheduler_api.php` - Web API接口
- `config_api.php` - 配置管理API
- `config_v2.html` - Web管理界面

### 文档
- `README.md` - 本说明文档
- `PHP调度器使用说明.md` - 详细使用指南

## 系统要求

- PHP 7.0+ (建议PHP 8.0+)
- 启用 cURL 扩展
- 启用 DOM 扩展
- 启用 JSON 扩展
- CLI模式支持 (用于调度器)
- 文件读写权限

## 快速开始

### 1. 基本配置

首先配置目标域名和登录凭据：

```bash
# 通过Web界面配置 (推荐)
打开 config_v2.html 进行可视化配置

# 或者直接编辑配置文件
vim domain_config.json
```

### 2. 启动调度器

```bash
# 启动PHP调度器
php start_scheduler.php start

# 后台运行
nohup php start_scheduler.php start > /dev/null 2>&1 &

# 或使用screen/tmux
screen -S scheduler
php start_scheduler.php start
```

### 3. 管理调度器

```bash
# 查看状态
php start_scheduler.php status

# 停止调度器
php start_scheduler.php stop

# 重启调度器
php start_scheduler.php restart

# 查看日志
php start_scheduler.php logs
```

## 功能说明

### PHP调度器

- **纯PHP实现**: 不依赖系统cron，使用内置循环机制
- **实时监控**: 提供状态监控和执行统计
- **智能调度**: 精确的时间控制和任务执行
- **异常处理**: 完善的错误恢复机制

### 爬虫功能

- **自动登录**: 智能表单识别和提交
- **会话管理**: Cookie自动处理和维持
- **页面操作**: 支持按钮点击、表单提交等
- **响应处理**: 智能结果判断和处理

### 配置管理

- **Web界面**: 现代化的可视化配置界面
- **动态配置**: 实时生效，无需重启
- **配置验证**: 自动测试连接和登录
- **安全存储**: 密码加密存储

## Web管理界面

访问 `config_v2.html` 可以进行：

1. **基本配置**
   - 域名设置和连接测试
   - 用户凭据管理
   - 定时任务配置

2. **调度器管理**
   - 启动/停止/重启调度器
   - 实时状态监控
   - 执行日志查看

3. **统计监控**
   - 执行次数和成功率
   - 平均执行时间
   - 最近运行记录

## API接口

系统提供REST API用于集成：

```bash
# 获取调度器状态
curl -X GET "scheduler_api.php?action=status"

# 启动调度器
curl -X POST -d "action=start" scheduler_api.php

# 获取配置
curl -X GET "config_api.php?action=get_config"

# 更新配置
curl -X POST -H "Content-Type: application/json" \
     -d '{"domain":"http://example.com"}' \
     "config_api.php?action=update_domain"
```

## 高级用法

### 后台服务化

创建systemd服务文件 `/etc/systemd/system/php-scheduler.service`:

```ini
[Unit]
Description=PHP Scheduler Service
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/path/to/your/project
ExecStart=/usr/bin/php start_scheduler.php start
Restart=always
RestartSec=10

[Install]
WantedBy=multi-user.target
```

启用服务：
```bash
sudo systemctl enable php-scheduler
sudo systemctl start php-scheduler
```

### 监控集成

可以集成到监控系统中：

```bash
# 检查调度器状态
php start_scheduler.php status | grep "运行中"

# 获取统计数据
curl -s "scheduler_api.php?action=status" | jq '.data.stats'
```

## 日志系统

### 日志类型

- `logs/php_scheduler_YYYY-MM-DD.log` - 调度器执行日志
- `logs/task_stats.json` - 统计数据文件
- `logs/scheduler.pid` - 进程ID文件
- `logs/api_errors.log` - API错误日志

### 日志轮换

建议设置日志轮换：

```bash
# 创建logrotate配置
cat > /etc/logrotate.d/php-scheduler << EOF
/path/to/project/logs/*.log {
    daily
    rotate 30
    compress
    missingok
    notifempty
}
EOF
```

## 故障排除

### 常见问题

1. **调度器无法启动**
   - 检查PHP CLI版本和扩展
   - 确认文件权限
   - 查看错误日志

2. **任务执行失败**
   - 测试网络连接
   - 验证登录凭据
   - 检查目标网站状态

3. **Web界面无法访问**
   - 检查Web服务器配置
   - 确认文件权限
   - 查看浏览器控制台错误

### 调试模式

启用详细日志：

```bash
# 以调试模式启动
php start_scheduler.php start 2>&1 | tee debug.log
```

## 安全建议

1. **配置文件权限**: 限制配置文件访问权限
2. **密码安全**: 使用强密码，定期更换
3. **网络安全**: 仅在必要时开放Web界面访问
4. **日志管理**: 定期清理和归档日志文件
5. **监控告警**: 设置异常情况告警

## 性能优化

1. **资源控制**: 调度器占用资源极少，通常不需要特殊优化
2. **网络优化**: 根据目标网站调整请求间隔
3. **日志优化**: 合理设置日志级别和轮换策略

## 扩展开发

### 自定义任务

可以扩展 `BlogSpiderV2::runFullTask()` 方法：

```php
public function runFullTask() {
    $this->login();
    $this->clearCache();
    // 添加自定义任务
    $this->customTask();
    return true;
}
```

### 多任务支持

可以扩展调度器支持多个任务：

```php
// 在调度器中添加任务管理
$tasks = [
    'cache_clear' => '00:00',
    'data_backup' => '02:00',
    'report_generate' => '06:00'
];
```

## 版本历史

- **v2.0** - PHP调度器版本，Web管理界面
- **v1.0** - 基础爬虫版本，命令行操作

## 许可证

MIT License

## 技术支持

如遇问题请：
1. 查看详细使用说明文档
2. 检查日志文件
3. 使用测试命令诊断问题
4. 提交Issue或联系开发者 