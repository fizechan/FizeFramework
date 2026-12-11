<?php

namespace Fize\Framework;

/**
 * 语言
 */
class Lang
{
    private array $messages;
    private string $locale;

    public function __construct(?string $rootPath, array $config)
    {
        $directories = [dirname(__DIR__) . '/app/lang'];
        if ($rootPath !== null) {
            $directories[] = $rootPath . '/' . $config['dir'];
        }
        $default = $config['default'];
        $defaultMessages = $this->load($directories, $default);
        $this->messages = $defaultMessages ?? [];
        $this->locale = $defaultMessages === null ? 'und' : $default;

        foreach ([$_GET[$config['get_key']] ?? null, $_COOKIE[$config['cookie_key']] ?? null] as $locale) {
            if ($locale === $default && $defaultMessages !== null) {
                break;
            }
            $messages = $this->load($directories, $locale);
            if ($messages !== null) {
                $this->messages = array_replace($this->messages, $messages);
                $this->locale = $locale;
                break;
            }
        }
    }

    /**
     * 当前页面使用的语言标签。
     */
    public function locale(): string
    {
        return str_replace('_', '-', $this->locale);
    }

    private function load(array $directories, $locale): ?array
    {
        if (!is_string($locale) || !preg_match('/\A[a-zA-Z0-9]+(?:[-_][a-zA-Z0-9]+)*\z/', $locale)) {
            return null;
        }

        $messages = null;
        foreach ($directories as $directory) {
            $file = $directory . '/' . $locale . '.php';
            if (is_file($file)) {
                $messages = array_replace($messages ?? [], require $file);
            }
        }
        return $messages;
    }

    /**
     * 获取译文
     * @param string $key    键名
     * @param array  $params 参数
     * @return string
     */
    public function get(string $key, array $params = []): string
    {
        if (!isset($this->messages[$key])) {
            return $key;
        }
        $replace = [];
        foreach ($params as $name => $value) {
            $replace['{' . $name . '}'] = $value;
        }
        return strtr($this->messages[$key], $replace);
    }
}
