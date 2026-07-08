<?php
/**
 * API客户端类
 * 用于与bot-api服务器通信
 */

class ApiClient
{
    private $config;
    private $baseUrl;
    
    public function __construct($config)
    {
        $this->config = $config;
        $this->baseUrl = rtrim($config['base_url'], '/');
    }
    
    /**
     * 获取Hello消息
     */
    public function getHello()
    {
        return $this->sendRequest('GET', '/api/hello');
    }
    
    /**
     * 发送Hello消息（POST）
     */
    public function postHello($data = [])
    {
        return $this->sendRequest('POST', '/api/hello', $data);
    }
    
    /**
     * 健康检查
     */
    public function getHealth()
    {
        return $this->sendRequest('GET', '/api/health');
    }
    
    /**
     * 发送HTTP请求
     */
    private function sendRequest($method, $endpoint, $data = null)
    {
        $url = $this->baseUrl . $endpoint;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->config['timeout']);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];
        
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($data !== null) {
                $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
                $headers[] = 'Content-Length: ' . strlen($jsonData);
            }
        }
        
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("API请求失败: " . $error);
        }
        
        if ($httpCode >= 400) {
            throw new Exception("API返回错误: HTTP " . $httpCode);
        }
        
        $result = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("API响应解析失败: " . json_last_error_msg());
        }
        
        return $result;
    }
}

