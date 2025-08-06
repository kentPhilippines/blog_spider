# 生产环境部署指南 - 解决500错误

## 🔍 问题分析

在生产环境中POST请求报错500的主要原因：

### 1. 常见原因
- **错误报告被关闭**：原始API关闭了所有错误输出，隐藏了真实错误
- **函数被禁用**：`exec`, `posix_kill` 等函数在生产环境可能被禁用
- **文件权限问题**：logs目录没有写入权限
- **依赖文件问题**：require_once的文件可能有语法错误
- **输出缓冲问题**：ob_start/ob_end_clean可能导致输出冲突

### 2. 环境差异
- 开发环境vs生产环境的PHP配置不同
- 生产环境通常有更严格的安全限制
- Web服务器用户权限限制

## 🚀 解决方案

### 步骤1: 诊断问题

```bash
# 运行诊断脚本
php diagnose_production.php
```

### 步骤2: 使用调试版本API（临时）

```bash
# 测试调试版本以获取详细错误信息
curl -X POST -d 'action=test' http://localhost:8000/scheduler_api_debug.php
```

### 步骤3: 部署优化版本

1. **备份原文件**
```bash
cp scheduler_api.php scheduler_api_backup.php
```

2. **部署新版本**
```bash
cp scheduler_api_v2.php scheduler_api.php
```

3. **设置权限**
```bash
chmod 755 scheduler_api.php
chmod 755 logs/
```

### 步骤4: 验证部署

```bash
# 测试健康检查
curl -X POST -d 'action=health' http://localhost:8000/scheduler_api.php

# 测试状态查询
curl -X POST -d 'action=status' http://localhost:8000/scheduler_api.php

# 测试启动功能
curl -X POST -d 'action=start' http://localhost:8000/scheduler_api.php
```

## 🔧 主要改进

### 1. 更好的错误处理
- 捕获所有类型的错误（Exception, Error, Fatal Error）
- 详细的错误日志记录
- 正确的HTTP状态码返回

### 2. 环境兼容性
- 检查关键函数是否可用
- 使用`@`操作符抑制非关键警告
- 更好的文件路径处理

### 3. 安全性提升
- 输入验证和清理
- 防止路径遍历攻击
- 更安全的命令执行

### 4. 新增功能
- 健康检查接口 (`action=health`)
- 更详细的状态信息
- 改进的日志管理

## 📋 API接口说明

### 可用操作

| 操作 | 说明 | 示例 |
|------|------|------|
| `status` | 查看调度器状态 | `POST action=status` |
| `start` | 启动调度器 | `POST action=start` |
| `stop` | 停止调度器 | `POST action=stop` |
| `restart` | 重启调度器 | `POST action=restart` |
| `logs` | 查看日志 | `GET action=logs&date=2025-07-09` |
| `clear_stats` | 清空统计 | `POST action=clear_stats` |
| `health` | 健康检查 | `POST action=health` |

### 响应格式

```json
{
    "success": true,
    "message": "操作成功信息",
    "data": {
        "status": {
            "running": true,
            "pid": 12345,
            "task_enabled": true,
            "next_run": "2025-07-10 02:00:00"
        }
    }
}
```

### 错误响应

```json
{
    "success": false,
    "message": "具体错误信息",
    "data": null
}
```

## 🛠️ 故障排除

### 如果仍然出现500错误

1. **检查PHP错误日志**
```bash
tail -f /var/log/php_errors.log
# 或者
tail -f logs/api_errors.log
```

2. **检查Web服务器错误日志**
```bash
# Apache
tail -f /var/log/apache2/error.log

# Nginx
tail -f /var/log/nginx/error.log
```

3. **检查文件权限**
```bash
ls -la scheduler_api.php
ls -la logs/
```

4. **测试PHP语法**
```bash
php -l scheduler_api.php
php -l php_scheduler.php
```

### 常见错误及解决方法

#### 1. "exec函数在当前环境中不可用"
**解决方法：**
- 联系服务器管理员启用exec函数
- 或者修改php.ini移除exec from disable_functions

#### 2. "日志目录不可写"
**解决方法：**
```bash
chmod 755 logs/
chown www-data:www-data logs/  # 根据Web服务器用户调整
```

#### 3. "调度器启动失败"
**解决方法：**
- 检查PHP CLI是否可用：`which php`
- 检查调度器脚本权限：`chmod +x php_scheduler.php`
- 查看调度器日志：`tail -f logs/php_scheduler_*.log`

## 📞 技术支持

如果问题仍然存在，请提供以下信息：

1. **环境信息**
```bash
php -v
uname -a
whoami
```

2. **权限信息**
```bash
ls -la scheduler_api.php
ls -la logs/
```

3. **错误日志**
```bash
tail -20 logs/api_errors.log
tail -20 logs/api_debug.log
```

4. **PHP配置**
```bash
php -m | grep -E 'exec|posix'
php -i | grep -E 'disable_functions|safe_mode'
```

## ✅ 验证清单

部署完成后，请验证以下项目：

- [ ] API健康检查返回成功
- [ ] 状态查询正常工作
- [ ] 启动/停止功能正常
- [ ] 日志文件正常生成
- [ ] 错误日志记录正常
- [ ] 调度器可以正常运行

## 🎯 最佳实践

1. **监控日志**：定期检查错误日志
2. **权限管理**：使用最小必需权限
3. **备份配置**：定期备份配置文件
4. **版本控制**：使用Git管理代码变更
5. **安全更新**：定期更新PHP和依赖项 