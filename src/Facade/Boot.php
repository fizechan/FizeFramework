<?php

namespace Fize\Framework\Facade;

use Fize\Framework\App;

/**
 * 启动
 */
class Boot
{
    /**
     * 获取底层框架配置
     * @param string|null $key 如果指定该值，则返回该值指定的配置
     * @return mixed
     */
    public static function get(?string $key = null)
    {
        $app = App::getInstance();
        return $app->boot->get($key);
    }
}