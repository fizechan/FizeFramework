<?php

namespace App\Index\Controller;

use RuntimeException;
use Fize\Framework\Controller\CommonController;
use Fize\Framework\Facade\Config;
use Fize\Framework\Facade\Db;
use Fize\View\View;


class Index extends CommonController
{

    public function index()
    {
        $version = Config::get('app', 'version');
        View::assign('version', $version);

        $rows = Db::table('user')->limit(10)->select();
        View::assign('users', $rows);

        View::assign('title', 'Hello FizeFramework.');
        View::assign('body', 'This is a Demo for FizeFramework.');

        logger('debug', "测试写入日志");

        return View::render();
    }

    public function test_error()
    {
        $num = 1 / 0;
        var_dump($num);
    }

    public function test_exception()
    {
        throw new RuntimeException('测试异常1', 500);
    }
}
