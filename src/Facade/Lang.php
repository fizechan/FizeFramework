<?php

namespace Fize\Framework\Facade;

use Fize\Framework\App;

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
        $app = App::getInstance();
        return $app->lang->get($key, $params);
    }
}