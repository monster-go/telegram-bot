# Telegram 数据库查询机器人

这是一个用PHP开发的Telegram机器人，用于查询数据库信息。

## 功能

- 基本的start和help命令
- 调用bot-api服务器获取数据
- 日志记录功能
- 支持轮询和Webhook两种模式

## 目录结构

```
telegram-bot/
├── bot.php              # 机器人启动文件
├── TelegramBot.php      # 机器人主类
├── ApiClient.php        # API客户端类
├── Logger.php           # 日志记录类
├── config.php           # 配置文件
├── logs/                # 日志目录
└── README.md            # 说明文档
```

## 配置

1. 复制并编辑配置文件：
```bash
cp config.php config.php.bak
# 编辑 config.php 文件
```

2. 设置必要的配置项：
   - `telegram.bot_token`: 你的Telegram Bot Token
   - `api.base_url`: bot-api服务器的URL

## 运行

### 方式一：命令行运行
```bash
php bot.php
```

### 方式二：后台运行
```bash
nohup php bot.php > /dev/null 2>&1 &
```

### 方式三：使用systemd服务
创建服务文件 `/etc/systemd/system/telegram-bot.service`：
```ini
[Unit]
Description=Telegram Bot
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/root/code/telegram-bot
ExecStart=/usr/bin/php bot.php
Restart=always
RestartSec=10

[Install]
WantedBy=multi-user.target
```

启动服务：
```bash
sudo systemctl enable telegram-bot
sudo systemctl start telegram-bot
```

## 日志

日志文件位于 `logs/bot.log`，包含以下信息：
- 机器人启动和停止
- 收到的消息和命令
- API调用结果
- 错误信息

## 开发

### 添加新命令
1. 在 `TelegramBot.php` 的 `handleCommand` 方法中添加新的case
2. 实现对应的处理方法
3. 在 `handleHelpCommand` 中添加命令说明

### 添加新的API调用
1. 在 `ApiClient.php` 中添加新的方法
2. 在机器人代码中调用API方法

## 故障排除

1. **机器人无响应**
   - 检查Bot Token是否正确
   - 检查网络连接
   - 查看日志文件

2. **API调用失败**
   - 检查bot-api服务器是否运行
   - 检查API URL配置
   - 查看日志文件

3. **权限问题**
   - 确保日志目录可写
   - 检查文件权限

## 注意事项

- 机器人使用轮询模式，会持续运行
- 建议使用supervisor或systemd管理进程
- 定期清理日志文件
- 保护好Bot Token，不要泄露

