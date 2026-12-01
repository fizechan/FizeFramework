<?php

namespace Fize\Framework;

/**
 * 语言
 */
class Lang
{
    private array $messages;

    public function __construct(string $rootPath, array $config)
    {
        $directories = [dirname(__DIR__) . '/app/lang', $rootPath . '/' . $config['dir']];
        $default = $config['default'];
        $defaultMessages = $this->load($directories, $default);
        $this->messages = $defaultMessages ?? [];

        foreach ([$_GET[$config['get_key']] ?? null, $_COOKIE[$config['cookie_key']] ?? null] as $locale) {
            if ($locale === $default && $defaultMessages !== null) {
                break;
            }
            $messages = $this->load($directories, $locale);
            if ($messages !== null) {
                $this->messages = array_replace($this->messages, $messages);
                break;
            }
        }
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
     * 获取译文并替换 {name} 形式的占位符。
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
