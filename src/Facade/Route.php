<?php

namespace Fize\Framework\Facade;

use Fize\Framework\App;

/**
 * 路由
 */
class Route
{

    /**
     * 根据实际路由或明确指定的对外模板生成链接
     * @param string $name   路由
     * @param array  $params 参数
     * @return string
     */
    public static function create(string $name, array $params = []): string
    {
        $app = App::getInstance();
        return $app->route->create($name, $params);
    }
}