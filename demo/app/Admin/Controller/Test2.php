<?php

namespace App\Admin\Controller;

use Fize\Framework\Controller\CommonController;
use Fize\Framework\Facade\Cache;
use Fize\Framework\Facade\Request;
use Fize\Framework\Response;
use Psr\Log\LogLevel;

class Test2 extends CommonController
{

    public function index()
    {
        var_dump($_GET);
        $url = url('/Admin/Test2/test', ['name' => 'cfz']);
        var_dump($url);
        echo 'admin/Test2/index';
        echo "<a href='{$url}'>测试链接跳转</a>";

        Cache::set('username', "陈峰展");
        $username = Cache::get('username');
        var_dump($username);
        $result = cache('myName', 'Fize');
        var_dump($result);
        $myName = cache('myName');
        var_dump($myName);
    }

    public function test()
    {
        var_dump($_GET);
        echo 'admin/Test2/test';
    }

    /**
     * 本例用于测试关键字作为方法名的可用性
     */
    public function echo()
    {
        var_dump($_GET);
        echo 'admin/Test2/echo';
    }

    public function tboot()
    {
        $root_path = boot('root_path');
        var_dump($root_path);
    }

    public function tcookie()
    {
        $value = cookie('username');
        if (!$value) {
            cookie('username', '陈峰展');
            echo "设置了COOKIE";
        }
        var_dump($value);
    }

    public function tsession()
    {
        session('loginUser', '陈峰展');
        $loginUser = session('loginUser');
        var_dump($loginUser);
    }

    public function tlogger()
    {
        logger(LogLevel::INFO, "测试一下！");
        echo "测试Logger组件.";
    }

    public function trequest()
    {
        $ip = Request::ip();
        var_dump($ip);
    }

    public function tresponse()
    {
        $data = [
            'key1' => '陈',
            'key2' => '峰',
            'key3' => '展',
            'age'  => 37
        ];
        return $data;
    }

    public function tresponse2()
    {
        $data = [
            'key1' => '陈',
            'key2' => '峰',
            'key3' => '展',
            'age'  => 37
        ];
        $response = Response::json($data);
        return $response;
    }
}
