<?php

namespace Fize\Framework\Handler;

use Fize\Exception\DataException;
use Fize\Exception\HttpException\HttpResponseException;
use Fize\Exception\NotFoundException\PageNotFoundException;
use Fize\Framework\Facade\Logger;
use Fize\View\ViewFactory;
use Fize\Web\Response;
use Fize\Web\Request;
use Throwable;

/**
 * 异常处理器
 */
class ExceptionHandler implements ExceptionHandlerInterface
{

    /**
     * 执行
     * @param Throwable $exception 异常
     */
    public function run(Throwable $exception)
    {
        if ($exception instanceof HttpResponseException) {
            $response = $exception->getResponse();
            $response->send();
            return;
        }
        $this->stack($exception);
        $type = get_class($exception);
        if ($exception instanceof PageNotFoundException) {
            Logger::notice("[404] Not Found：{$exception->path()}。");
            $appdir = dirname(__FILE__, 3) . '/app';
            $view = ViewFactory::create('PHP', ['view' => $appdir . '/view']);
            $view->assign('exception', $exception);
            $response = Response::html($view->render('page_404'));
            $response->withStatus(404)->send();
        } else {
            Logger::error("[{$exception->getCode()}] {$type} {$exception->getMessage()} : {$exception->getFile()}, Line: {$exception->getLine()}.");
            $appdir = dirname(__FILE__, 3) . '/app';
            $view = ViewFactory::create('PHP', ['view' => $appdir . '/view']);
            $view->assign('exception', $exception);
            $response = Response::html($view->render('handler_exception'));
            $response->withStatus(500)->send();
        }
    }

    /**
     * 记录堆栈消息
     * @param Throwable $exception 错误对象
     * @return string
     */
    protected function stack(Throwable $exception): string
    {
        $errmsg = '[ type ] ' . get_class($exception) . "\n";
        $errmsg .= $exception->getMessage() . "\n";

        $extend_data = [];
        if ($exception instanceof DataException) {
            $extend_data = $exception->getData();
        }
        // @todo 待修改
        if (isset($extend_data['Database Status']['Error SQL'])) {
            $errmsg .= '[ sql ] ' . $extend_data['Database Status']['Error SQL'] . "\n";
        }

        $errmsg .= '[ file ] ' . $exception->getFile() . " ";
        $errmsg .= '[ line ] ' . $exception->getLine() . " ";
        $errmsg .= '[ code ] ' . $exception->getCode() . "\n";
        $errmsg .= '[ IP ] ' . Request::ip() . "\n";
        $errmsg .= '[ user-agent ] ' . Request::header('user-agent') . "\n";
        $errmsg .= "----------trace----------\n";
        foreach ($exception->getTrace() as $trace) {
            $file = $trace['file'] ?? '';
            $line = $trace['line'] ?? '';
            $class = $trace['class'] ?? '';
            $function = $trace['function'] ?? '';
            $function = $class . ($trace['type'] ?? '') . $function;
            $errmsg .= '[ file ] ' . $file . " ";
            $errmsg .= '[ line ] ' . $line . " ";
            $errmsg .= '[ function ] ' . $function . "\n";
        }
        $errmsg .= "----------trace----------\n";

        if ($extend_data) {
            $errmsg .= "----------data----------\n";
            $errmsg .= print_r($extend_data, true) . "\n";
            $errmsg .= "----------data----------\n";
        }

        $post = Request::post();
        if ($post) {
            $errmsg .= "----------post----------\n";
            $errmsg .= print_r($post, true) . "\n";
            $errmsg .= "----------post----------\n";
        }

        $files = Request::files();
        if ($files) {
            $uploads = [];
            foreach ($files as $field => $file) {
                $metadata = array_intersect_key($file, array_flip(['name', 'full_path', 'type', 'size', 'error']));
                $content = ['content' => $file['name']];
                array_walk_recursive($content, static function (&$value) {
                    $value = '[上传文件]';
                });
                $uploads[$field] = $metadata + $content;
            }
            $errmsg .= "----------files----------\n";
            $errmsg .= print_r($uploads, true) . "\n";
            $errmsg .= "----------files----------\n";
        }

        $fname = date('Ymd-His') . '.log';
        $dir = FIZE_RUNTIME_PATH . '/stack/' . date('Ym');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $path = $dir . '/' . $fname;
        file_put_contents($path, $errmsg);
        return $fname;
    }
}
