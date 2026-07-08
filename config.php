<?php
/**
 * Telegram机器人配置文件
 */

return [
    // Telegram Bot配置
    'telegram' => [
        // 'bot_token' => '8595368437:AAGTtqH3Ch4lBA4yzwUohwBCqeJFmmIfLu0', // 请替换为你的机器人Token
        'api_url' => 'https://api.telegram.org/bot',
    ],
    
    // API服务器配置
    'api' => [
        'base_url' => 'http://172.26.5.120:12111', // 请根据实际部署情况修改
        'timeout' => 10, // 请求超时时间（秒）
    ],
    
    // 日志配置
    'logging' => [
        'enabled' => true,
        'log_file' => __DIR__ . '/logs/bot.log',
        'log_level' => 'info', // debug, info, warning, error
    ],
    
    // 机器人配置
    'bot' => [
        'webhook_url' => '', // Webhook URL（如果使用webhook模式）
        'polling' => true, // 是否使用轮询模式
        'allowed_updates' => ['message', 'callback_query'], // 允许的更新类型
    ]
];

