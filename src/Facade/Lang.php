<?php

namespace Fize\Framework\Facade;

use Fize\Framework\App;
use Fize\Framework\Lang as Language;

/**
 * 语言
 */
class Lang
{
    /**
     * 获取译文
     * @param string $key    键名
     * @param array  $params 参数
     * @return string
     */
    public static function get(string $key, array $params = []): string
    {
        return self::service()->get($key, $params);
    }

    public static function locale(): string
    {
        return self::service()->locale();
    }

    private static function service(): Language
    {
        return App::currentLang() ?? new Language(null, require dirname(__DIR__, 2) . '/app/config/lang.php');
    }
}
