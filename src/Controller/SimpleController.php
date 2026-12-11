<?php

namespace Fize\Framework\Controller;

use Fize\Framework\App;

/**
 * 简易控制器
 */
abstract class SimpleController
{

    protected App $app;

    protected ControllerHandle $handle;

    /**
     * 是否批量验证
     * @var bool
     */
    protected bool $batchValidate = false;

    /**
     * 控制器中间件
     * @var array
     */
    protected array $middleware = [];

    /**
     * 构造方法
     */
    public function __construct()
    {
        $this->app = App::getInstance();
        $this->handle = new ControllerHandle($this->batchValidate);
    }
}