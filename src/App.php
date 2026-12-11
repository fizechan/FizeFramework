<?php

namespace Fize\Framework;

use Closure;
use Fize\Exception\NotSetException\ParameterNotSetException;
use Fize\Exception\RuntimeException;
use Fize\Framework\Exception\ActionNotFoundException;
use Fize\Framework\Exception\ControllerNotFoundException;
use Fize\Framework\Exception\ModuleNotFoundException;
use Fize\Framework\Facade\Cache;
use Fize\Framework\Facade\Cookie;
use Fize\Framework\Facade\Db;
use Fize\Framework\Facade\Logger;
use Fize\Framework\Facade\Request;
use Fize\Framework\Facade\Session;
use Fize\Framework\Facade\View;
use Fize\Framework\Handler\ErrorHandlerInterface;
use Fize\Framework\Handler\ExceptionHandlerInterface;
use Fize\Framework\Handler\ShutdownHandlerInterface;
use Fize\Framework\Middleware\MiddlewareInterface;
use Fize\Framework\Middleware\MiddlewarePipeline;
use Fize\IO\Directory;
use Fize\Web\Response;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use Throwable;

/**
 * 应用
 */
class App
{

    /**
     * @var App 当前应用实例
     */
    protected static App $instance;

    /**
     * @var Boot
     */
    public Boot $boot;

    /**
     * @var Env
     */
    public Env $env;

    /**
     * @var Config
     */
    public Config $config;

    /**
     * @var Container
     */
    protected Container $container;

    /**
     * @var Route
     */
    public Route $route;

    public Lang $lang;

    /**
     * @var string 当前实际路由
     */
    protected string $routePath;

    /**
     * @var string|null 当前分组
     */
    protected static ?string $module;

    /**
     * @var string 当前控制器
     */
    protected static string $controller;

    /**
     * @var string 当前操作
     */
    protected static string $action;

    /**
     * @var string 当前控制器类全限定名
     */
    protected static string $class;

    /**
     * @var float 程序启动时时间戳
     */
    protected static float $microtimeStart;

    /**
     * 构造。
     *
     * 在此执行所有准备流程。
     * @param array $cfg 环境配置
     * @throws ReflectionException
     */
    public function __construct(array $cfg = [])
    {
        $this->init($cfg);
        require_once dirname(__FILE__, 2) . "/app/common/constants.php";
        $this->registerComponent();
        $this->setHandler();
        $this->check();
    }

    /**
     * 获取已初始化的语言服务，供启动期间的异常输出使用。
     */
    public static function currentLang(): ?Lang
    {
        return self::$instance->lang ?? null;
    }

    /**
     * 获取当前应用实例
     * @return App
     */
    public static function getInstance(): App
    {
        if (!isset(self::$instance)) {
            throw new RuntimeException(lang('FizeFramework has not been instantiated'));  // 尚未实例化。
        }
        return self::$instance;
    }

    /**
     * 获取容器
     * @return Container
     */
    public function container(): Container
    {
        return $this->container;
    }

    /**
     * 加载框架和项目的同一组路由定义
     */
    protected function loadRouteRules(string $name): void
    {
        foreach ([dirname(__DIR__) . '/app/route', $this->boot->rootPath() . '/route'] as $dir) {
            $file = $dir . '/' . $name . '.php';
            if (is_file($file)) {
                $this->route->addRules(require $file);
            }
        }
    }

    /**
     * 初始化
     * @param array $cfg 环境配置
     */
    protected function init(array $cfg)
    {
        self::$microtimeStart = microtime(true);

        $this->container = new Container();

        $this->container->set(ContainerInterface::class, $this->container);
        $this->container->set(Container::class, $this->container);
        $this->container->set(App::class, $this);

        $this->boot = new Boot($cfg);
        $this->container->set(Boot::class, $this->boot);

        $this->env = new Env();
        $envFile = $this->boot->rootPath() . '/.env';
        if (is_file($envFile)) {
            $this->env->load($envFile);
        }
        $this->container->set(Env::class, $this->env);

        $this->config = new Config($this->boot->configPath(), null, $this->boot->runtimePath());
        $this->container->set(Config::class, $this->config);

        date_default_timezone_set($this->config->get('app', 'timezone'));

        $routeConfig = $this->config->get('route');
        if ($this->boot->get('module') !== true) {
            unset($routeConfig['module_aliases']);
        }
        $routeConfig['cache_dir'] = $this->boot->runtimePath() . '/bootstrap/route';
        $this->route = new Route($routeConfig);
        $this->container->set(Route::class, $this->route);

        $this->loadRouteRules('Common');
        $key = $this->config->get('route', 'get_key');
        $url = $key !== '' && isset($_GET[$key]) ? $_GET[$key] : ($_SERVER['PATH_INFO'] ?? '');
        $this->checkModule($url);
        if (self::$module !== null) {
            $this->loadRouteRules(self::$module);
        }
        $this->routePath = trim($this->route->parse($url), '/');
        $this->config->setModule(self::$module);

        $this->lang = new Lang($this->boot->rootPath(), $this->config->get('lang'));
        $this->container->set(Lang::class, $this->lang);

        self::$instance = $this;
    }

    /**
     * 加载中间件管道
     * @return MiddlewarePipeline
     */
    protected function loadMiddleware(): MiddlewarePipeline
    {
        $pipeline = new MiddlewarePipeline();
        $config = $this->config->get('middleware');
        if ($config && !empty($config['global'])) {
            foreach ($config['global'] as $middleware_class) {
                $middleware = new $middleware_class();
                if ($middleware instanceof MiddlewareInterface) {
                    $pipeline->pipe($middleware);
                }
            }
        }
        return $pipeline;
    }

    /**
     * 注册组件
     *
     * 轻量组件（Cookie、Request）在构造时初始化，
     * 重量组件（Database、Cache、Log、Session、View）建议通过延迟访问器按需加载。
     * @todo 考虑使用门面类替代。
     */
    protected function registerComponent()
    {
        $appConfig = $this->config->get('app');

        if ($appConfig['use_cookie']) {
            $cookieConfig = $this->config->get('cookie');
            new Cookie($cookieConfig);
        }

        if ($appConfig['use_request']) {
            $requestConfig = $this->config->get('request');
            new Request($requestConfig);
        }

        $dbConfig = $this->config->get('database');
        if ($appConfig['use_database']) {
            if ($dbConfig) {
                $db_mode = $dbConfig['mode'] ?? null;
                new Db($dbConfig['type'], $dbConfig['config'], $db_mode);
            }
        }

        if ($appConfig['use_cache']) {
            $cache_config = $this->config->get('cache');
            if ($cache_config['handler'] == 'DataBase') {  // Cache 使用 Db 处理器时的默认配置
                if (empty($cache_config['config']['database'])) {
                    $cache_config['config']['database'] = $dbConfig;
                }
            }
            new Cache($cache_config['handler'], $cache_config['config']);
        }

        $loggerConfig = $this->config->get('logger');  // Log 使用 Db 处理器时的默认配置
        if ($loggerConfig['handler'] == 'DataBase') {  // Log 使用 Db 处理器时的默认配置
            if (empty($loggerConfig['config']['database'])) {
                $loggerConfig['config']['database'] = $dbConfig;
            }
        }
        new Logger($loggerConfig['handler'], $loggerConfig['config']);

        if ($appConfig['use_session']) {
            $sessionConfig = $this->config->get('session');
            if ($sessionConfig['save_handler']['type'] == 'DataBase') {  // Session 使用 Db 处理器时的默认配置
                if (empty($sessionConfig['save_handler']['config']['database'])) {
                    $sessionConfig['save_handler']['config']['database'] = $dbConfig;
                }
            }
            new Session($sessionConfig);
        }

        if ($appConfig['use_view']) {
            $path_dir = self::$module ? $this->boot->appPath() . '/' . self::$module . '/' . $this->boot->viewDir() : $this->boot->appPath() . '/' . $this->boot->viewDir();
            if (Directory::exists($path_dir)) {
                $config_view = $this->config->get('view');
                new View($config_view['handler'], $config_view['config']);
            }
        }
    }

    /**
     * 接管异常处理
     * @throws ReflectionException
     */
    protected function setHandler()
    {
        $app = $this;

        // 系统错误处理
        set_error_handler(function ($errno, $errstr, $errfile = null, $errline = 0) use ($app) {
            $class = $app->config->get('handler', 'error');
            /**
             * @var ErrorHandlerInterface $handler
             */
            $handler = $app->container()->make($class);
            return $handler->run($errno, $errstr, $errfile, $errline);
        });

        // 系统异常处理
        set_exception_handler(function (Throwable $exception) use ($app) {
            $class = $app->config->get('handler', 'exception');
            /**
             * @var ExceptionHandlerInterface $handler
             */
            $handler = $app->container()->make($class);
            $handler->run($exception);
        });

        // 接管结束任务
        register_shutdown_function(function () use ($app) {
            $class = $app->config->get('handler', 'shutdown');
            /**
             * @var ShutdownHandlerInterface $handler
             */
            $handler = $app->container()->make($class);
            $handler->run();
        });
    }

    /**
     * 检测并确定模块
     */
    protected function checkModule(string $url)
    {
        if ($this->boot->get('module') === false) {  // 不使用分组
            self::$module = null;
        } elseif ($this->boot->get('module') === true) {  // 自动判断分组
            $route = trim($this->route->resolvePath($url), '/');
            if ($route) {
                $routes = explode('/', $route);
                self::$module = $routes[0];
            } else {
                self::$module = $this->boot->get('default_module');
            }
        } else {
            self::$module = $this->boot->get('module');
        }
        $path = $this->boot->appPath() . '/' . self::$module;
        if (self::$module !== null && (!preg_match('/^\w+$/uD', self::$module) || !Directory::exists($path))) {
            throw new ModuleNotFoundException(self::$module, $path);
        }
    }

    /**
     * 检测控制器是否可用
     * @param string $controller 控制器名
     * @param bool   $throw      如果控制器不存在是否抛出错误
     * @return bool
     */
    protected function checkController(string $controller, bool $throw = false): bool
    {
        $config_controller = $this->config->get('controller');
        $class_path = '\\' . ucfirst($this->boot->appDir());
        if (self::$module) {
            $class_path .= '\\' . self::$module;
        }
        $class_path .= '\\' . $this->boot->controllerDir() . '\\' . $controller;
        $class = $class_path . $config_controller['controller_postfix'];
        if (!class_exists($class)) {
            $class = $class_path;
        }
        if (!class_exists($class)) {
            if ($throw) {
                throw new ControllerNotFoundException(self::$module, $controller, $class);
            }
            return false;
        }
        self::$class = $class;
        return true;
    }

    /**
     * 进行检测并确定各参数值
     */
    protected function check()
    {
        $config_controller = $this->config->get('controller');
        $route = $this->routePath;

        if ($route) {
            $routes = explode('/', $route);
            if ($this->boot->get('module') === true) {  // 自动判断
                array_shift($routes);                  // 第一个即为模块名
            }

            if (count($routes) == 0) {  // 默认
                self::$controller = $config_controller['default_controller'];
                self::$action = $config_controller['default_action'];
            } elseif (count($routes) == 1) {  // 单个即为控制器
                self::$controller = ucfirst($routes[0]);
                self::$action = $config_controller['default_action'];
            } else {
                // 最后一个是操作
                $t_routes = $routes;
                self::$action = array_pop($t_routes);
                $t_routes[count($t_routes) - 1] = ucfirst($t_routes[count($t_routes) - 1]);
                self::$controller = implode('\\', $t_routes);
                if (!$this->checkController(self::$controller)) {  // 整个URL都是控制器
                    self::$controller = implode('\\', $routes);
                    self::$action = $config_controller['default_action'];
                }
            }
        } else {
            self::$controller = $config_controller['default_controller'];
            self::$action = $config_controller['default_action'];
        }

        $this->checkController(self::$controller, true);
        if (!method_exists(self::$class, self::$action)) {
            $message = lang('Action not found: {path}', ['path' => self::$class . '->' . self::$action]);
            throw new ActionNotFoundException(self::$module, self::$controller, self::$action, null, $message);
        }
    }

    /**
     * 执行逻辑
     *
     * 通过中间件管道包装控制器执行，支持全局中间件拦截。
     * 参数注入通过反射自动识别类型：对象类型从容器注入，标量类型从请求获取。
     */
    public function run()
    {
        $appConfig = $this->config->get('app');
        if ($appConfig['use_view']) {
            View::path(self::$controller . "/" . self::$action);
        }

        $pipeline = $this->loadMiddleware();

        $core = Closure::bind(function ($request) {
            $class = self::$class;
            $action = self::$action;
            $controller = $this->container->make($class);
            $ref_class = new ReflectionClass($class);
            $ref_method = $ref_class->getMethod($action);
            $parameters = $this->resolveParameters($ref_method, $class, $action);

            $response = call_user_func_array([$controller, $action], $parameters);
            if ($response) {
                if ($response instanceof Response) {
                    return $response;
                } elseif (is_string($response)) {
                    return Response::html($response);
                } elseif (is_array($response)) {
                    return Response::json($response);
                }
            }
            return null;
        }, $this);

        $response = $pipeline->process(new Request(), $core);
        if ($response instanceof Response) {
            $response->send();
        }
    }

    /**
     * 解析控制器方法参数
     *
     * 通过反射识别参数类型声明：
     * - 对象类型参数：从容器/服务注入
     * - 标量类型参数：从 Request::get() 获取
     * @param ReflectionMethod $ref_method 方法反射
     * @param string           $class      控制器类名
     * @param string           $action     操作名
     * @return array 解析后的参数列表
     * @throws ParameterNotSetException
     * @throws ReflectionException
     */
    protected function resolveParameters(ReflectionMethod $ref_method, string $class, string $action): array
    {
        $parameters = [];
        foreach ($ref_method->getParameters() as $parameter) {
            $name = $parameter->getName();
            $type = $parameter->getType();

            if ($type && !$type->isBuiltin()) {
                // 对象类型 → 尝试容器注入
                $type_name = $type->getName();
                $value = $this->resolveFromContainer($type_name);
                if ($value === null) {
                    if ($parameter->isOptional()) {
                        $value = $parameter->getDefaultValue();
                    } else {
                        $message = lang('Parameter [{name}] is required by {class}->{action}', [
                            'name' => $name, 'class' => $class, 'action' => $action,
                        ]);
                        throw new ParameterNotSetException($name, $action, $class, $message);
                    }
                }
                $parameters[] = $value;
            } else {
                // 标量类型 → 从请求获取
                $value = Request::get($name);
                if ($parameter->isOptional()) {
                    $value = is_null($value) ? $parameter->getDefaultValue() : $value;
                } elseif (is_null($value)) {
                    $message = lang('Parameter [{name}] is required by {class}->{action}', [
                        'name' => $name, 'class' => $class, 'action' => $action,
                    ]);
                    throw new ParameterNotSetException($name, $action, $class, $message);
                }
                $parameters[] = $value;
            }
        }
        return $parameters;
    }

    /**
     * 从容器解析依赖
     * @param string $type_name 类全限定名
     * @return object|null
     */
    protected function resolveFromContainer(string $type_name)
    {
        if ($this->container->has($type_name)) {
            return $this->container->get($type_name);
        }
        if ($type_name === Request::class) {
            return new Request();
        }
        if (class_exists($type_name)) {
            $ref = new ReflectionClass($type_name);
            if ($ref->isInstantiable() && $ref->getConstructor() === null) {
                return new $type_name();
            }
        }
        return null;
    }

    /**
     * 获取当前模块名
     * @return string|null 未启用模块时返回 null
     */
    public static function module(): ?string
    {
        return self::$module;
    }

    /**
     * 获取当前控制器
     * @return string
     */
    public static function controller(): string
    {
        return self::$controller;
    }

    /**
     * 获取当前操作
     * @return string
     */
    public static function action(): string
    {
        return self::$action;
    }

    /**
     * 获取当前程序执行所用时间
     * @return float
     */
    public static function timeTaken(): float
    {
        $microtime_now = microtime(true);
        return $microtime_now - self::$microtimeStart;
    }
}
