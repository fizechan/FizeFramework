<?php

namespace Fize\Framework\Handler;

use Fize\Framework\App;
use Fize\Framework\Facade\Logger;

/**
 * 结束处理器
 */
class ShutdownHandler implements ShutdownHandlerInterface
{
    /**
     * 执行
     */
    public function run()
    {
        $app = App::getInstance();
        $debug = $app->boot->get('debug');
        if ($debug) {
//            Logger::info('耗时：' . App::timeTaken() . '.');
        }
    }
}
