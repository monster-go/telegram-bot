#!/bin/bash

# Telegram机器人启动脚本

echo "正在启动Telegram数据库查询机器人..."

# 检查PHP是否安装
if ! command -v php &> /dev/null; then
    echo "错误: PHP未安装，请先安装PHP"
    exit 1
fi

# 检查PHP版本
PHP_VERSION=$(php -r "echo PHP_VERSION;")
echo "PHP版本: $PHP_VERSION"

# 检查必要的PHP扩展
REQUIRED_EXTENSIONS=("curl" "json")
for ext in "${REQUIRED_EXTENSIONS[@]}"; do
    if ! php -m | grep -q "$ext"; then
        echo "错误: PHP扩展 $ext 未安装"
        exit 1
    fi
done

# 检查配置文件
if [ ! -f "config.php" ]; then
    echo "正在创建配置文件..."
    echo "请编辑 config.php 文件，设置正确的配置参数"
    echo "特别是 telegram.bot_token 和 api.base_url"
    exit 1
fi

# 检查配置
if grep -q "YOUR_BOT_TOKEN_HERE" config.php; then
    echo "错误: 请在 config.php 中设置正确的 Telegram Bot Token"
    exit 1
fi

# 创建日志目录
mkdir -p logs

# 检查bot-api服务器
API_URL=$(php -r "\$config = require 'config.php'; echo \$config['api']['base_url'];")
echo "检查API服务器: $API_URL"

if curl -s "$API_URL/api/health" > /dev/null; then
    echo "✅ API服务器连接正常"
else
    echo "⚠️  警告: 无法连接到API服务器，请确保bot-api服务正在运行"
fi

# 启动机器人
echo "正在启动机器人..."
php bot.php

