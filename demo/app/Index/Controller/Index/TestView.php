<?php


namespace App\Index\Controller\Index;

use Fize\Framework\Controller\CommonController;
use Fize\View\View;


class TestView extends CommonController
{

    public function view()
    {
        return View::render();
    }
}
