<?php
/**
 * Telegram机器人主类
 */

class TelegramBot
{
    private $config;
    private $apiClient;
    private $logger;
    
    public function __construct()
    {
        $this->config = require __DIR__ . '/config.php';
        $this->apiClient = new ApiClient($this->config['api']);
        $this->logger = new Logger($this->config['logging']);
        
        $this->logger->info('Telegram机器人初始化完成');
    }
    
    /**
     * 启动机器人
     */
    public function start()
    {
        $this->logger->info('正在启动Telegram机器人...');
        
        if ($this->config['bot']['polling']) {
            $this->startPolling();
        } else {
            $this->setupWebhook();
        }
    }
    
    /**
     * 启动轮询模式
     */
    private function startPolling()
    {
        $this->logger->info('使用轮询模式启动机器人');
        
        $offset = 0;
        
        while (true) {
            try {
                $updates = $this->getUpdates($offset);
                
                if (!empty($updates)) {
                    foreach ($updates as $update) {
                        $this->handleUpdate($update);
                        $offset = $update['update_id'] + 1;
                    }
                }
                
                sleep(1); // 避免过于频繁的请求
                
            } catch (Exception $e) {
                $this->logger->error('轮询过程中发生错误: ' . $e->getMessage());
                sleep(5); // 出错时等待更长时间
            }
        }
    }
    
    /**
     * 设置Webhook
     */
    private function setupWebhook()
    {
        $webhookUrl = $this->config['bot']['webhook_url'];
        
        if (empty($webhookUrl)) {
            throw new Exception('Webhook URL未配置');
        }
        
        $this->logger->info('设置Webhook: ' . $webhookUrl);
        
        $result = $this->sendRequest('setWebhook', [
            'url' => $webhookUrl,
            'allowed_updates' => $this->config['bot']['allowed_updates']
        ]);
        
        if ($result['ok']) {
            $this->logger->info('Webhook设置成功');
        } else {
            $this->logger->error('Webhook设置失败: ' . $result['description']);
        }
    }
    
    /**
     * 获取更新
     */
    private function getUpdates($offset = 0)
    {
        $params = [
            'offset' => $offset,
            'timeout' => 20,
            'allowed_updates' => $this->config['bot']['allowed_updates']
        ];
        
        $result = $this->sendRequest('getUpdates', $params);
        
        if ($result['ok']) {
            return $result['result'];
        }
        
        return [];
    }
    
    /**
     * 处理更新
     */
    private function handleUpdate($update)
    {
        $this->logger->debug('收到更新: ' . json_encode($update));
        
        if (isset($update['message'])) {
            $this->handleMessage($update['message']);
        } elseif (isset($update['callback_query'])) {
            $this->handleCallbackQuery($update['callback_query']);
        }
    }
    
    /**
     * 处理消息
     */
    private function handleMessage($message)
    {
        $chatId = $message['chat']['id'];
        $text = $message['text'] ?? '';
        $from = $message['from'];
        
        $this->logger->info("收到消息 - 用户: {$from['first_name']} ({$from['id']}), 内容: {$text}");
        
        // 处理命令
        if (strpos($text, '/') === 0) {
            $this->handleCommand($chatId, $text, $from);
        } else {
            $this->handleTextMessage($chatId, $text, $from);
        }
    }
    
    /**
     * 处理命令
     */
    private function handleCommand($chatId, $text, $from)
    {
        $command = explode(' ', $text)[0];
        
        switch ($command) {
            case '/start':
                $this->handleStartCommand($chatId, $from);
                // $this->sendMessage($chatId, "🎉 测试问候：START 命令收到！");
                break;
            case '/help':
                $this->handleHelpCommand($chatId);
                break;
            case '/health':
                $this->handleHealthCommand($chatId);
                break;
            default:
                $this->sendMessage($chatId, '❓ 未知命令，使用 /help 查看可用命令');
                break;
        }
    }
    
    /**
     * 处理start命令
     */
    private function handleStartCommand($chatId, $from)
    {
        $this->logger->info("处理start命令 - 用户: {$from['first_name']} ({$from['id']})");
        
        // 调用API获取Hello消息
        try {
            $apiResponse = $this->apiClient->getHello();
            
            if ($apiResponse['success']) {
                $message = "🎉 欢迎使用数据库查询机器人！\n\n";
                $message .= "👋 " . $apiResponse['message'] . "\n\n";
                $message .= "我是您的数据库助手，可以帮助您查询各种信息。\n\n";
                $message .= "使用 /help 查看可用命令。";
                
                $this->sendMessage($chatId, $message);
                $this->logger->info("成功调用API并发送欢迎消息");
            } else {
                $this->sendMessage($chatId, "❌ 无法连接到API服务器，请稍后重试。");
                $this->logger->error("API调用失败: " . ($apiResponse['message'] ?? '未知错误'));
            }
            
        } catch (Exception $e) {
            $this->sendMessage($chatId, "❌ 系统错误，请稍后重试。");
            $this->logger->error("处理start命令时发生错误: " . $e->getMessage());
        }
    }
    
    /**
     * 处理help命令
     */
    private function handleHelpCommand($chatId)
    {
        $message = "🤖 <b>数据库查询机器人帮助</b>\n\n";
        $message .= "<b>可用命令：</b>\n";
        $message .= "/start - 开始使用机器人\n";
        $message .= "/help - 显示此帮助信息\n";
        $message .= "/health - 健康检查\n\n";
        $message .= "<b>功能说明：</b>\n";
        $message .= "• 查询用户信息\n";
        $message .= "• 查询订单详情\n";
        $message .= "• 查询账户余额\n";
        $message .= "• 查看系统统计\n\n";
        $message .= "更多功能正在开发中...";
        
        $this->sendMessage($chatId, $message, 'HTML');
    }
    
    /**
     * 处理health命令
     */
    private function handleHealthCommand($chatId)
    {
        $message = "🤖 <b>健康检查</b>\n\n";
        $message .= "健康检查中...";
        
        $result = $this->apiClient->getHealth();
        if ($result['success']) {
            // 打印检查的各项结果
            $message .= "健康检查成功: " . json_encode($result);
        } else {
            $message .= "健康检查失败: " . $result['message'];
        }
        
        $this->sendMessage($chatId, $message, 'HTML');
    }

    /**
     * 处理普通文本消息
     */
    private function handleTextMessage($chatId, $text, $from)
    {
        $message = "🤖 您好！我是数据库查询机器人。\n\n";
        $message .= "请使用以下命令：\n";
        $message .= "/start - 开始使用\n";
        $message .= "/help - 查看帮助\n\n";
        $message .= "更多功能正在开发中...";
        
        $this->sendMessage($chatId, $message);
    }
    
    /**
     * 处理回调查询
     */
    private function handleCallbackQuery($callbackQuery)
    {
        $chatId = $callbackQuery['message']['chat']['id'];
        $data = $callbackQuery['data'];
        
        $this->logger->info("收到回调查询: {$data}");
        
        // 处理回调查询逻辑
        $this->answerCallbackQuery($callbackQuery['id'], "功能开发中...");
    }
    
    /**
     * 发送消息
     */
    private function sendMessage($chatId, $text, $parseMode = null)
    {
        $params = [
            'chat_id' => $chatId,
            'text' => $text
        ];
        
        if ($parseMode) {
            $params['parse_mode'] = $parseMode;
        }
        
        $result = $this->sendRequest('sendMessage', $params);
        
        if (!$result['ok']) {
            $this->logger->error("发送消息失败: " . $result['description']);
        }
        
        return $result;
    }
    
    /**
     * 回答回调查询
     */
    private function answerCallbackQuery($callbackQueryId, $text = null)
    {
        $params = ['callback_query_id' => $callbackQueryId];
        
        if ($text) {
            $params['text'] = $text;
        }
        
        return $this->sendRequest('answerCallbackQuery', $params);
    }
    
    /**
     * 发送请求到Telegram API
     */
    private function sendRequest($method, $params = [])
    {
        $url = $this->config['telegram']['api_url'] . $this->config['telegram']['bot_token'] . '/' . $method;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen(json_encode($params))
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        // 对于 getUpdates 使用更长的超时时间（长轮询）
        if ($method === 'getUpdates') {
            curl_setopt($ch, CURLOPT_TIMEOUT, 35); // 比 Telegram 的 timeout 参数大 5 秒
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10); // 连接超时 10 秒
        } else {
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("cURL错误: " . $error);
        }
        
        if ($httpCode !== 200) {
            throw new Exception("HTTP错误: " . $httpCode);
        }
        
        $result = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("JSON解析错误: " . json_last_error_msg());
        }
        
        return $result;
    }
}

