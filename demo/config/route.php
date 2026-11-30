<?php

/**
 * 路由配置
 *
 * 键为对外 URL 模式，值为实际路由；<name> 为占位符，匹配到的值会写入 $_GET。
 * 按配置顺序从上到下匹配，命中即停止。
 */
return [
    'routes' => [
        '/news/title110'                                  => '/index/news/details?id=110',  // 固定参数
        '/news/<id>'                                      => '/index/news/details',         // 路径占位符
        '/event/<year>/<month>/<day>/<title>'             => '/index/event/detail',
        '/event2/<year>/<month>/<day>/<title>'            => '/index/event2/detail',
        '/mp/<part>'                                      => '/admin/<part>',               // 模块命名隐藏
    ],
];
