<?php
/**
 * 日志记录类
 */

class Logger
{
    private $config;
    private $logFile;
    
    public function __construct($config)
    {
        $this->config = $config;
        $this->logFile = $config['log_file'];
        
        // 确保日志目录存在
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    /**
     * 记录调试信息
     */
    public function debug($message, $context = [])
    {
        $this->log('DEBUG', $message, $context);
    }
    
    /**
     * 记录一般信息
     */
    public function info($message, $context = [])
    {
        $this->log('INFO', $message, $context);
    }
    
    /**
     * 记录警告信息
     */
    public function warning($message, $context = [])
    {
        $this->log('WARNING', $message, $context);
    }
    
    /**
     * 记录错误信息
     */
    public function error($message, $context = [])
    {
        $this->log('ERROR', $message, $context);
    }
    
    /**
     * 记录日志
     */
    private function log($level, $message, $context = [])
    {
        if (!$this->config['enabled']) {
            return;
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $logEntry = "[{$timestamp}] [{$level}] {$message}{$contextStr}" . PHP_EOL;
        
        file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        // 同时输出到控制台
        echo $logEntry;
    }
}

