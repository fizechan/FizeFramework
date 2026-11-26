<?php

namespace Fize\Framework\Handler;

use Fize\Exception\HttpException\HttpResponseException;
use Fize\Exception\NotFoundException\PageNotFoundException;
use Fize\Framework\Facade\Logger;
use Fize\View\ViewFactory;
use Fize\Web\Response;
use Throwable;

/**
 * 异常处理器
 */
class ExceptionHandler implements ExceptionHandlerInterface
{

    /**
     * 执行
     * @param Throwable $exception 异常
     * @todo 堆栈没有保存下来，不便于问题排查
     */
    public function run(Throwable $exception)
    {
        if ($exception instanceof HttpResponseException) {
            $response = $exception->getResponse();
            $response->send();
        } elseif ($exception instanceof PageNotFoundException) {
            Logger::notice("[404]Not Found：{$exception->path()}。");
            $appdir = dirname(__FILE__, 3) . '/app';
            $view = ViewFactory::create('PHP', ['view' => $appdir . '/view']);
            $view->assign('exception', $exception);
            $response = Response::html($view->render('404'));
            $response->withStatus(404)->send();
        } else {
            Logger::error("[{$exception->getCode()}]{$exception->getMessage()} : {$exception->getFile()} Line: {$exception->getLine()}");
            $appdir = dirname(__FILE__, 3) . '/app';
            $view = ViewFactory::create('PHP', ['view' => $appdir . '/view']);
            $view->assign('exception', $exception);
            $response = Response::html($view->render('handler_exception'));
            $response->withStatus(500)->send();
        }
    }
}
