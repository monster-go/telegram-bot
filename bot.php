<?php
/**
 * Telegram机器人启动文件
 */

// 引入必要的类文件
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/ApiClient.php';
require_once __DIR__ . '/TelegramBot.php';

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 设置时区
date_default_timezone_set('Asia/Shanghai');

// 检查配置文件
$configFile = __DIR__ . '/config.php';
if (!file_exists($configFile)) {
    die("错误: 配置文件不存在，请先配置 config.php 文件\n");
}

// 加载配置
$config = require $configFile;

// 检查必要的配置
if (empty($config['telegram']['bot_token']) || $config['telegram']['bot_token'] === 'YOUR_BOT_TOKEN_HERE') {
    die("错误: 请在 config.php 中设置正确的 Telegram Bot Token\n");
}

if (empty($config['api']['base_url'])) {
    die("错误: 请在 config.php 中设置正确的 API 基础URL\n");
}

try {
    // 创建并启动机器人
    $bot = new TelegramBot();
    $bot->start();
    
} catch (Exception $e) {
    echo "启动机器人时发生错误: " . $e->getMessage() . "\n";
    exit(1);
}

