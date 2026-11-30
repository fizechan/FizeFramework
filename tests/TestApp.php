<?php

namespace Tests;

use Fize\Framework\App;
use Fize\Framework\Config;
use Fize\Framework\Env;
use Fize\Framework\Route;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/fixtures/FixtureApp.php';

class TestApp extends TestCase
{
    /**
     * @var int
     */
    protected $obLevel;
    private array $get;
    private ?string $pathInfo;

    protected function setUp(): void
    {
        $this->obLevel = ob_get_level();
        $this->get = $_GET;
        $this->pathInfo = $_SERVER['PATH_INFO'] ?? null;
        $_GET = [];
        $_SERVER['PATH_INFO'] = '';
    }

    protected function tearDown(): void
    {
        while (ob_get_level() > $this->obLevel) {
            ob_end_clean();
        }
        $_GET = $this->get;
        if ($this->pathInfo === null) {
            unset($_SERVER['PATH_INFO']);
        } else {
            $_SERVER['PATH_INFO'] = $this->pathInfo;
        }
    }

    /**
     * @return App
     */
    protected function createApp(array $env = []): App
    {
        return new FixtureApp(array_merge([
            'root_path' => dirname(__DIR__) . '/tests/fixtures',
            'app_dir'   => 'Fixture',
            'module'    => 'Index',
            'debug'     => false,
        ], $env));
    }

    public function testGetInstanceAndServices()
    {
        $app = $this->createApp(['module' => true]);

        self::assertSame($app, App::getInstance());
        self::assertSame($app->env, $app->container()->get(Env::class));
        self::assertSame($app->config, $app->container()->get(Config::class));
        self::assertSame($app->route, $app->container()->get(Route::class));
        self::assertEquals('Index', App::module());
        self::assertEquals('Index', App::controller());
        self::assertEquals('index', App::action());
    }

    public function testCommonAliasAndModuleOverride()
    {
        $_GET['path'] = '/news/42.html';
        $_SERVER['PATH_INFO'] = '/missing';
        $app = $this->createApp(['module' => true]);

        self::assertSame('Index', App::module());
        self::assertSame('details', App::action());
        self::assertArrayNotHasKey('probe', $_GET);
        self::assertSame('/news/42.html', $app->route->create('/Index/index/details', ['id' => 42]));
        $app->run();
        self::assertSame('42', ob_get_contents());
    }

    public function testModulePrefix()
    {
        $_SERVER['PATH_INFO'] = '/Index/article';
        $this->createApp(['module' => true]);
        self::assertSame('details', App::action());
        self::assertSame('article', $_GET['id']);
    }

    public function testFixedModule()
    {
        $_SERVER['PATH_INFO'] = '/article';
        $this->createApp();
        self::assertSame('details', App::action());
        self::assertSame('fixed', $_GET['id']);
    }

    public function testNoModule()
    {
        $_SERVER['PATH_INFO'] = '/plain';
        $this->createApp(['module' => false]);
        self::assertNull(App::module());
        self::assertSame('details', App::action());
        self::assertSame('plain', $_GET['id']);
    }
}
