# 生产环境500错误修复指南

## 问题描述

在生产环境中点击"重启调度器"按钮时出现500错误。

## 已修复的问题

### 1. 输出缓冲问题 ✅
**问题**: Headers already sent错误
**修复**: 在所有API文件开头添加了`ob_start()`和`ob_clean()`来控制输出缓冲

### 2. 时区设置 ✅
**问题**: 时间显示不是北京时间
**修复**: 在所有PHP文件开头添加了`date_default_timezone_set('Asia/Shanghai')`

### 3. 错误处理改进 ✅
**问题**: 500错误缺乏详细信息
**修复**: 
- 添加了全面的错误处理和日志记录
- 自定义错误处理器
- 详细的调试信息

### 4. exec函数检查 ✅
**问题**: 生产环境可能禁用exec函数
**修复**: 
- 添加了exec函数可用性检查
- 提供了替代启动方案
- 友好的错误提示

## 修复后的文件

以下文件已更新以解决500错误：

1. ✅ `scheduler_api_production.php` - 生产环境主API
2. ✅ `php_scheduler.php` - 调度器核心
3. ✅ `spider_v2.php` - 爬虫模块
4. ✅ `config_manager.php` - 配置管理
5. ✅ `scheduler_api.php` - 标准API
6. ✅ `start_scheduler.php` - 命令行工具
7. ✅ 其他支持文件

## 部署到生产环境

### 1. 上传修复后的文件
```bash
# 上传以下文件到生产服务器
- scheduler_api_production.php (主要修复文件)
- php_scheduler.php
- spider_v2.php  
- config_manager.php
- 其他修复的PHP文件
```

### 2. 检查文件权限
```bash
# 确保文件权限正确
chmod 644 *.php
chmod 755 logs/
chmod 644 logs/*.log
```

### 3. 测试API接口
```bash
# 测试状态接口
curl -X POST -d "action=status" http://your-domain.com/scheduler_api_production.php

# 测试调试接口
curl -X POST -d "action=debug" http://your-domain.com/scheduler_api_production.php
```

## 重启调度器的方法

### 方法1: Web界面 (推荐)
如果exec函数可用：
1. 访问 `config_v2.html`
2. 点击"重启调度器"按钮
3. 现在应该不会出现500错误了

### 方法2: 直接API调用
```bash
curl -X POST -d "action=restart" http://your-domain.com/scheduler_api_production.php
```

### 方法3: SSH命令行
如果exec函数被禁用：
```bash
# SSH到服务器
nohup php php_scheduler.php restart > /dev/null 2>&1 &
```

### 方法4: cPanel Cron任务
在cPanel中设置定时任务：
```
* * * * * cd /path/to/your/project && php php_scheduler.php check-status
```

### 方法5: 手动启动页面
访问 `manual_scheduler_start.php?key=your_secret_key`

## 故障排除

### 如果仍然出现500错误

1. **检查服务器错误日志**
   ```bash
   tail -f /var/log/apache2/error.log
   # 或
   tail -f /var/log/nginx/error.log
   ```

2. **检查PHP错误日志**
   ```bash
   tail -f logs/api_errors.log
   ```

3. **验证文件语法**
   ```bash
   php -l scheduler_api_production.php
   ```

4. **检查函数禁用情况**
   ```php
   <?php
   echo "exec函数: " . (function_exists('exec') ? '可用' : '被禁用') . "\n";
   echo "禁用函数列表: " . ini_get('disable_functions') . "\n";
   ?>
   ```

### 常见错误及解决方案

| 错误 | 原因 | 解决方案 |
|------|------|----------|
| Headers already sent | 输出缓冲问题 | ✅ 已修复：添加了ob_start() |
| exec函数被禁用 | 主机商安全限制 | 使用SSH或cron方式重启 |
| 文件权限错误 | 权限设置不当 | chmod 644 files, chmod 755 directories |
| 语法错误 | PHP版本兼容性 | 检查PHP版本，修复语法 |

## 验证修复效果

### 1. API状态检查
```bash
curl -s -X POST -d "action=status" http://your-domain.com/scheduler_api_production.php | jq .
```

### 2. 调试信息检查
```bash
curl -s -X POST -d "action=debug" http://your-domain.com/scheduler_api_production.php | jq .
```

### 3. 时区验证
访问Web界面，确认时间显示为北京时间（+08:00）

## 生产环境最佳实践

### 1. 监控设置
- 设置cron任务定期检查调度器状态
- 监控logs/api_errors.log文件
- 配置邮件通知异常情况

### 2. 备份策略
- 定期备份配置文件domain_config.json
- 备份日志文件
- 保留旧版本文件作为回滚准备

### 3. 安全建议
- 修改manual_scheduler_start.php中的密钥
- 限制API访问的IP地址
- 定期更新密码

## 联系支持

如果修复后仍有问题：
1. 提供服务器错误日志
2. 提供PHP版本和环境信息
3. 提供具体的错误信息和重现步骤

---

**修复完成时间**: 2025-07-10 15:16  
**修复版本**: v2.1 (生产环境500错误修复版)  
**测试状态**: ✅ 通过语法检查和功能测试 