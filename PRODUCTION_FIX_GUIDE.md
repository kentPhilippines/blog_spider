# 🚨 生产环境500错误修复指南

## 问题描述
生产环境 `http://spider.7758758.cc/scheduler_api.php` 在执行 POST 请求 `action=start` 时返回500错误。

## ✅ 立即解决方案

### 第一步：部署修复版API

1. **上传新文件到生产服务器**
   ```bash
   # 将以下文件上传到生产服务器
   - scheduler_api_production.php    # 生产环境专用API
   - production_debug.php           # 诊断脚本
   ```

2. **测试新API是否工作**
   ```bash
   # 测试健康检查
   curl -X POST -d 'action=health' http://spider.7758758.cc/scheduler_api_production.php
   
   # 测试调试信息
   curl -X POST -d 'action=debug' http://spider.7758758.cc/scheduler_api_production.php
   ```

### 第二步：诊断问题原因

执行诊断脚本：
```bash
curl http://spider.7758758.cc/production_debug.php
```

**常见问题及解决方案：**

#### 1. exec函数被禁用
**症状：** 返回 "exec函数被禁用" 错误
**解决：** 联系服务器管理员在 `php.ini` 中启用exec函数
```ini
# 在php.ini中移除exec从disable_functions
disable_functions = 
```

#### 2. 文件权限问题
**症状：** "logs目录不可写" 错误
**解决：** 设置正确的文件权限
```bash
chmod 755 logs/
chmod 666 logs/*.log
```

#### 3. PHP路径问题
**症状：** 调度器启动失败
**解决：** 在服务器上找到正确的PHP路径
```bash
which php
# 然后修改scheduler_api_production.php中的$phpPath变量
```

### 第三步：切换到新API

1. **备份原始文件**
   ```bash
   cp scheduler_api.php scheduler_api_backup.php
   ```

2. **替换API文件**
   ```bash
   cp scheduler_api_production.php scheduler_api.php
   ```

3. **验证修复**
   ```bash
   # 测试所有功能
   curl -X POST -d 'action=status' http://spider.7758758.cc/scheduler_api.php
   curl -X POST -d 'action=start' http://spider.7758758.cc/scheduler_api.php
   ```

## 🔧 技术改进详情

### 新API的主要改进：

1. **全面的错误处理**
   - 捕获所有类型的PHP错误（Exception、Error、Fatal Error）
   - 详细的错误日志记录
   - 防止错误输出影响JSON格式

2. **环境兼容性检查**
   - 检查必要函数是否可用
   - 检查文件权限
   - 更好的跨平台命令执行

3. **新增功能**
   - `health` - 健康检查接口
   - `debug` - 系统诊断接口
   - 详细的启动失败信息

4. **生产环境优化**
   - 使用 `nohup` 确保后台运行
   - 更好的进程管理
   - 详细的操作日志

## 📊 API接口说明

### 新增接口

#### `/scheduler_api.php?action=health`
健康检查接口，返回系统状态
```json
{
    "success": true,
    "data": {
        "status": "ok",
        "timestamp": "2025-07-09 20:38:00",
        "php_version": "8.1.0",
        "functions_available": {
            "exec": true,
            "posix_kill": true,
            "file_operations": true
        },
        "files_writable": {
            "logs_dir": true,
            "config_file": true
        }
    }
}
```

#### `/scheduler_api.php?action=debug`
详细的系统诊断信息
```json
{
    "success": true,
    "data": {
        "php_info": { ... },
        "function_availability": { ... },
        "file_permissions": { ... }
    }
}
```

### 改进的现有接口

#### `/scheduler_api.php` POST `action=start`
- ✅ 增加了预检查（函数可用性、文件权限）
- ✅ 更详细的错误信息
- ✅ 更好的命令执行方式
- ✅ 完整的启动日志记录

## 🔍 故障排除

### 1. 如果仍然出现500错误

**检查Web服务器错误日志：**
```bash
# Nginx
tail -f /var/log/nginx/error.log

# Apache
tail -f /var/log/apache2/error.log
```

**检查PHP错误日志：**
```bash
tail -f logs/api_errors.log
```

### 2. 如果exec函数被禁用

**临时解决方案：** 手动启动调度器
```bash
# SSH到服务器执行
cd /path/to/your/project
nohup php php_scheduler.php start > /dev/null 2>&1 &
```

**永久解决方案：** 联系系统管理员修改PHP配置

### 3. 验证调度器运行状态

```bash
# 检查进程
ps aux | grep php_scheduler

# 检查PID文件
cat logs/scheduler.pid

# 检查日志
tail -f logs/php_scheduler_$(date +%Y-%m-%d).log
```

## 📋 部署清单

### 上传到生产服务器的文件：
- [ ] `scheduler_api_production.php` - 新的生产环境API
- [ ] `production_debug.php` - 诊断脚本

### 操作步骤：
- [ ] 备份原始 `scheduler_api.php`
- [ ] 运行诊断脚本确认环境
- [ ] 测试新API功能
- [ ] 替换原始API文件
- [ ] 验证所有功能正常

### 验证项目：
- [ ] `action=health` 返回成功
- [ ] `action=status` 正常工作
- [ ] `action=start` 不再返回500错误
- [ ] 调度器能够正常启动和停止
- [ ] 错误日志记录正常

## 🎯 预期结果

修复完成后，您应该能够：
1. ✅ POST `action=start` 不再返回500错误
2. ✅ 调度器正常启动并运行
3. ✅ 所有API接口正常响应
4. ✅ 详细的错误日志记录
5. ✅ 系统健康状态监控

## 🆘 紧急联系

如果问题仍然存在，请提供以下信息：
1. 诊断脚本的完整输出
2. Web服务器错误日志
3. `logs/api_errors.log` 的内容
4. PHP版本和配置信息

---
**最后更新：** 2025-07-09  
**版本：** 1.0  
**状态：** 生产就绪 