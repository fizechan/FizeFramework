<?php

namespace Fize\Framework;

/**
 * 配置
 */
class Config
{

    /**
     * @var string 配置目录
     */
    protected string $dir;

    private string $cacheDir;

    /**
     * @var string|null 当前模块
     */
    protected ?string $module;

    /**
     * @var array 已读取到的配置
     */
    protected array $config = [];

    /**
     * 初始化
     * @param string      $dir    配置目录
     * @param string|null $module 指定要附加配置的模块名
     * @param string|null $runtimeDir 运行目录
     */
    public function __construct(string $dir, ?string $module = null, ?string $runtimeDir = null)
    {
        $this->dir = $dir;
        $this->cacheDir = ($runtimeDir ?? dirname($dir) . '/runtime') . '/bootstrap/config';
        $this->module = $module;
    }

    /**
     * 设置模块
     * @param string|null $module 模块名
     */
    public function setModule(?string $module = null): void
    {
        if ($this->module !== $module) {
            $this->config = [];
            $this->module = $module;
        }
    }

    /**
     * 从配置数组中获取配置
     * @param array       $config 配置数组
     * @param string|null $key    键名，层级以.分隔
     * @return mixed
     */
    protected static function getByKey(array $config, ?string $key = null)
    {
        if (is_null($key)) {
            return $config;
        }

        $keys = explode('.', $key);
        $cfg_temp = $config;
        foreach ($keys as $key_item) {
            if (isset($cfg_temp[$key_item])) {
                $cfg_temp = $cfg_temp[$key_item];
            } else {
                return null;
            }
        }
        return $cfg_temp;
    }

    /**
     * 获取配置
     * @param string      $name    配置名
     * @param string|null $key     键名，层级以.分隔
     * @param mixed       $default 如未找到该配置时返回的默认值
     * @return mixed
     */
    public function get(string $name, ?string $key = null, $default = null)
    {
        if (!isset($this->config[$name])) {
            $this->config[$name] = $this->load($name);
        }
        return self::getByKey($this->config[$name], $key) ?? $default;
    }

    private function load(string $name): array
    {
        $file_name = $name . '.php';
        $cfg_files = [];
        $cfg_files[] = __DIR__ . '/../app/config/' . $file_name;  // 框架配置
        $cfg_files[] = $this->dir . '/' . $file_name;             // 应用配置
        $cfg_files[] = $this->dir . '/common/' . $file_name;      // 应用公共配置覆盖
        if ($this->module) {
            $cfg_files[] = $this->dir . '/' . $this->module . '/' . $file_name;  // 应用模块配置覆盖
        }

        $versions = [];
        foreach ($cfg_files as $file) {
            clearstatcache(true, $file);
            if (is_file($file)) {
                $stat = stat($file);
                // 文件时间戳只有秒精度，同秒修改用内容摘要区分。
                $recent = max($stat['mtime'], $stat['ctime']) >= time() - 1;
                $versions[$file] = [$stat['ino'], $stat['size'], $stat['mtime'], $stat['ctime'], $recent ? hash_file('sha256', $file) : null];
            }
        }

        $cacheFile = $this->cacheDir . '/' . hash('sha256', serialize($cfg_files)) . '.cache';
        $signature = hash('sha256', serialize($versions));
        if (is_file($cacheFile)) {
            $data = file_get_contents($cacheFile);
            $entry = $data === false ? null : unserialize($data, ['allowed_classes' => false]);
            if (($entry['signature'] ?? null) === $signature && is_array($entry['config'] ?? null)) {
                return $entry['config'];
            }
        }

        $config = [];
        $cacheable = true;
        foreach (array_keys($versions) as $file) {
            $append = require $file;
            if (is_array($append)) {
                $config = array_replace_recursive($config, $append);
            }
            $cacheable = $cacheable && $this->isLiteralConfig($file);
        }
        if ($cacheable && $versions) {
            $this->writeCache($cacheFile, serialize(['signature' => $signature, 'config' => $config]));
        }
        return $config;
    }

    /** 仅持久化字面量配置，环境变量、常量和函数仍按请求求值。 */
    private function isLiteralConfig(string $file): bool
    {
        foreach (token_get_all(file_get_contents($file)) as $token) {
            if (is_string($token)) {
                if (strpos('[](),;+-', $token) === false) {
                    return false;
                }
                continue;
            }
            if ($token[0] === T_STRING && in_array(strtolower($token[1]), ['true', 'false', 'null'], true)) {
                continue;
            }
            if (!in_array($token[0], [T_OPEN_TAG, T_RETURN, T_ARRAY, T_DOUBLE_ARROW, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_CONSTANT_ENCAPSED_STRING, T_LNUMBER, T_DNUMBER], true)) {
                return false;
            }
        }
        return true;
    }

    private function writeCache(string $file, string $data): void
    {
        if (!is_dir($this->cacheDir) && !mkdir($this->cacheDir, 0700, true) && !is_dir($this->cacheDir)) {
            return;
        }
        $temp = tempnam($this->cacheDir, '.config-');
        if ($temp !== false) {
            try {
                if (file_put_contents($temp, $data) === strlen($data)) {
                    rename($temp, $file);
                }
            } finally {
                if (is_file($temp)) {
                    unlink($temp);
                }
            }
        }
    }
}
