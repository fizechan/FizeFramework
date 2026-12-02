<?php

namespace Tests;

use Fize\Framework\Route;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class TestRoute extends TestCase
{
    private Route $route;
    private array $get;

    protected function setUp(): void
    {
        $this->get = $_GET;
        $_GET = [];
        $this->route = new Route([
            'rules' => [
                '/news/title110' => '/Index/news/details?id=110',
                '/news/{id}.html' => '/Index/news/details',
                '/mp/{part}' => '/Admin/{part}',
            ],
        ]);
    }

    protected function tearDown(): void
    {
        $_GET = $this->get;
    }

    public function testParsePrecedence()
    {
        self::assertSame('/Index/news/details', $this->route->parse('/news/42.html?id=3&q=test'));
        self::assertSame('42', $_GET['id']);
        self::assertSame('test', $_GET['q']);
        $this->route->parse('/news/title110?id=5');
        self::assertSame('110', $_GET['id']);
        self::assertSame('/Admin/list', $this->route->parse('/mp/list'));
        self::assertSame('/news/42xhtml', $this->route->parse('/news/42xhtml'));
    }

    public function testOptionalPathSuffix()
    {
        $route = new Route([
            'rules' => ['/news/{id}.htm' => '/Index/news/details'],
            'suffix' => '.htm',
        ]);
        self::assertSame('/Index/news/details', $route->parse('/news/42.htm'));
        self::assertSame('42', $_GET['id']);
        self::assertSame('/Admin/Test2/index', $route->parse('/Admin/Test2/index.htm?q=a.htm'));
        self::assertSame('a.htm', $_GET['q']);
        self::assertSame('/Admin/Test2/index.html', $route->parse('/Admin/Test2/index.html'));
        self::assertSame('/Admin/Test2/index.htm', (new Route([]))->parse('/Admin/Test2/index.htm'));
    }

    public function testModuleAlias()
    {
        $route = new Route([
            'rules' => ['/mp/custom.html' => '/Index/custom'],
            'suffix' => '.html',
            'module_aliases' => ['mp' => 'Admin'],
        ]);
        self::assertSame('/Admin/System/User/index', $route->resolvePath('/mp/System/User/index.html'));
        self::assertSame('/Admin/System/User/index', $route->parse('/mp/System/User/index.html?q=test'));
        self::assertSame('test', $_GET['q']);
        self::assertSame('/mp2/User/index', $route->parse('/mp2/User/index.html'));
        self::assertSame('/Index/custom', $route->parse('/mp/custom.html'));
        $route->addRules(['/Admin/test/{name}.html' => '/Admin/Test2/test']);
        self::assertSame('/Admin/Test2/test', $route->parse('/mp/test/example.html'));
        self::assertSame('example', $_GET['name']);
    }

    public function testCreate()
    {
        self::assertSame('/news/title110', $this->route->create('/Index/news/details', ['id' => 110]));
        self::assertSame('/news/42.html', $this->route->create('/Index/news/details', ['id' => 42]));
        self::assertSame('/Index/news/details?q=test', $this->route->create('/Index/news/details', ['q' => 'test']));
        $url = $this->route->create('/news/{id}.html', ['id' => '中文 空格', 'q' => '更多 结果']);
        self::assertSame('/news/' . rawurlencode('中文 空格') . '.html', explode('?', $url)[0]);
        self::assertSame('/Index/news/details', $this->route->parse($url));
        self::assertSame('中文 空格', $_GET['id']);
        self::assertSame('更多 结果', $_GET['q']);
    }

    public function testCompiledCacheKeepsRuleOrderAndUpdatesAfterOverride()
    {
        $dir = sys_get_temp_dir() . '/fize-route-' . bin2hex(random_bytes(8));
        $config = [
            'cache_dir' => $dir,
            'rules' => [
                '/{section}/list' => '/Admin/{section}',
                '/news/list' => '/Index/list',
            ],
        ];
        try {
            $route = new Route($config);
            self::assertSame('/Admin/news', $route->resolvePath('/news/list'));
            $files = glob($dir . '/*.php');
            self::assertCount(1, $files);
            $inode = fileinode($files[0]);

            $warm = new Route($config);
            self::assertSame('/news/list', $warm->create('/Admin/news'));
            self::assertSame('/Admin/news', $warm->resolvePath('/news/list'));
            clearstatcache();
            self::assertSame($inode, fileinode($files[0]));

            $warm->addRules(['/{section}/list' => '/Reports/{section}']);
            self::assertSame('/Reports/news', $warm->resolvePath('/news/list'));
            self::assertSame('/news/list', $warm->create('/Reports/news'));
            self::assertCount(2, glob($dir . '/*.php'));
        } finally {
            foreach (glob($dir . '/*.php') as $file) {
                unlink($file);
            }
            if (is_dir($dir)) {
                rmdir($dir);
            }
        }
    }

    public function testMissingExplicitPlaceholder()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->route->create('/news/{id}.html');
    }
}
