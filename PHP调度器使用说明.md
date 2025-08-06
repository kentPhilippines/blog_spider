# PHP调度器使用说明

## 概述

PHP调度器是一个不依赖系统cron的纯PHP定时任务解决方案，使用内置循环机制实现定时执行功能。

## 主要特性

- ✅ **纯PHP实现** - 无需系统cron支持
- ✅ **实时监控** - 提供状态监控和日志记录
- ✅ **Web管理界面** - 可视化配置和管理
- ✅ **命令行工具** - 支持命令行启动和控制
- ✅ **统计分析** - 详细的执行统计和成功率分析
- ✅ **错误处理** - 完善的异常处理和恢复机制

## 文件结构

```
├── php_scheduler.php      # 主调度器类
├── scheduler_api.php      # Web API接口
├── start_scheduler.php    # 命令行管理工具
├── config_v2.html         # Web管理界面
├── config_manager.php     # 配置管理器
├── spider_v2.php          # 爬虫执行器
└── logs/                  # 日志目录
    ├── php_scheduler_*.log  # 调度器日志
    ├── task_stats.json      # 统计数据
    └── scheduler.pid        # 进程ID文件
```

## 使用方法

### 1. 命令行管理

#### 启动调度器
```bash
php start_scheduler.php start
```

#### 停止调度器
```bash
php start_scheduler.php stop
```

#### 查看状态
```bash
php start_scheduler.php status
```

#### 重启调度器
```bash
php start_scheduler.php restart
```

#### 查看日志
```bash
# 查看今天的日志
php start_scheduler.php logs

# 查看指定日期的日志
php start_scheduler.php logs 2024-01-01
```

#### 功能测试
```bash
php start_scheduler.php test
```

### 2. Web界面管理

访问 `config_v2.html` 使用可视化界面管理：

1. **基本配置** - 设置域名、用户凭据、定时任务
2. **调度器管理** - 启动/停止/重启调度器，查看状态
3. **监控统计** - 查看执行统计、成功率、最近运行记录

### 3. 后台运行

#### 使用 nohup
```bash
nohup php start_scheduler.php start > /dev/null 2>&1 &
```

#### 使用 screen
```bash
screen -S scheduler
php start_scheduler.php start
# 按 Ctrl+A 然后 D 来分离screen
```

#### 使用 tmux
```bash
tmux new-session -d -s scheduler 'php start_scheduler.php start'
```

## 配置说明

### 域名配置
- 设置目标网站的完整URL
- 支持HTTP和HTTPS协议
- 可通过Web界面测试连接

### 用户凭据
- 设置登录用户名和密码
- 密码会被安全加密存储
- 支持登录测试功能

### 定时任务设置
- **执行时间**: 设置每天执行的具体时间 (HH:MM格式)
- **启用状态**: 开启或关闭定时任务
- **实时生效**: 配置更改后立即生效

## 工作原理

1. **循环检测**: 调度器使用while循环持续运行
2. **时间判断**: 每30秒检查一次是否到达执行时间
3. **任务执行**: 到时间后自动执行登录和缓存清理
4. **日志记录**: 详细记录执行过程和结果
5. **统计分析**: 统计成功率、执行时间等指标

## 监控功能

### 实时状态
- 运行状态 (运行中/已停止)
- 进程ID
- 下次执行时间
- 剩余等待时间

### 执行统计
- 总运行次数
- 成功/失败次数
- 成功率百分比
- 平均执行时间
- 最后运行时间

### 日志系统
- 每日日志文件
- 详细执行记录
- 错误信息追踪
- 性能指标记录

## 错误处理

### 自动重试
- 网络连接失败自动重试
- 登录失败智能处理
- 超时保护机制

### 异常恢复
- 进程异常退出检测
- PID文件自动清理
- 资源释放保护

### 日志记录
- 所有错误详细记录
- 调试信息输出
- 性能监控数据

## 注意事项

### 系统要求
- PHP 7.0+
- CLI模式支持
- 文件读写权限
- 网络访问权限

### 性能考虑
- 调度器占用资源极少
- 30秒检查间隔平衡性能和及时性
- 日志文件自动按日分割

### 安全建议
- 定期备份配置文件
- 监控日志文件大小
- 设置合理的执行超时时间
- 保护敏感配置信息

## 故障排除

### 调度器无法启动
1. 检查PHP CLI版本
2. 确认文件权限
3. 查看错误日志

### 任务执行失败
1. 测试网络连接
2. 验证登录凭据
3. 检查目标网站状态

### 进程异常退出
1. 查看系统资源使用情况
2. 检查PHP错误日志
3. 重启调度器服务

## API接口

调度器提供REST API接口用于集成：

```php
# 获取状态
GET scheduler_api.php?action=status

# 启动调度器
POST scheduler_api.php (action=start)

# 停止调度器  
POST scheduler_api.php (action=stop)

# 查看日志
GET scheduler_api.php?action=logs&date=2024-01-01
```

## 开发扩展

### 自定义任务
可以通过修改 `BlogSpiderV2::runFullTask()` 方法来扩展任务功能。

### 添加通知
可以集成邮件、短信或其他通知方式来报告执行结果。

### 多任务支持
可以扩展调度器以支持多个不同的定时任务。

---

**技术支持**: 如有问题请查看日志文件或联系开发者。 