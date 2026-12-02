<?php


namespace App\Index\Controller\Index\Sub2;

use Fize\Framework\Controller\CommonController;
use Fize\Framework\Facade\Config;
use Fize\Framework\Facade\Db;
use Fize\Framework\Facade\View;


class TestView extends CommonController
{

    public function view()
    {
        $version = Config::get('app', 'version');
        View::assign('version', $version);

        $rows = Db::table('user')->limit(10)->select();
        View::assign('users', $rows);

        View::assign('title', 'Hello FizeFramework.');
        View::assign('body', 'This is a Demo for FizeFramework.');

        return View::render();
    }

    public function view2()
    {
        $version = Config::get('app', 'version');
        $users = Db::table('user')->limit(10)->select();
        $assigns = [
            'version' => $version,
            'users' => $users,
            'title' => 'Hello FizeFramework.',
            'body' => 'This is a Demo for FizeFramework.'
        ];
        return view($assigns);
    }
}
