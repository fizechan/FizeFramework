# FizeFramework

Fize 出品的 WEB 开发框架 —— 一个轻巧、自由、灵活的 PHP MVC 框架。

## 特性

- **MVC 架构**：模块(Module) → 控制器(Controller) → 操作(Action) 三层结构
- **多模块支持**：支持按模块分组管理业务，也可关闭模块直接使用
- **路由解析**：基于 `Route` 的占位符路由，支持请求解析与 URL 生成
- **配置分层**：框架默认配置 → 应用配置 → 公共配置 → 模块配置，逐层递归合并覆盖
- **容器与依赖注入**：内置 PSR-11 容器，控制器方法参数支持按类型自动注入
- **中间件**：基于 `MiddlewareInterface` 的全局中间件管道
- **异常处理**：错误、异常、结束三大处理器，均可通过配置替换
- **组件集成**：Cache、Database、Logger、Session、Cookie、Request、View 统一注册
- **门面与助手函数**：`Facade` 门面及 `config()`、`env()`、`db()`、`logger()` 等助手函数
- **响应自动识别**：控制器返回 `Response`、字符串或数组时自动按 HTML/JSON 输出

## 环境要求

- PHP >= 7.4.0
- Composer

## 安装

```bash
composer require fize/framework
```

## 框架目录

```
src/
├── App.php                 # 应用入口，注册组件、接管异常、执行控制器
├── Boot.php                # 启动参数（root_path、目录名、module、debug 等）
├── Config.php              # 分层配置读取与合并
├── Container.php           # PSR-11 容器
├── Env.php                 # 环境变量（.env、$_ENV、getenv）
├── Route.php               # 占位符路由（请求解析 / URL 生成）
├── Lang.php / Facade.php
├── Controller/             # Controller、SimpleController、CommonController、ControllerHandle
├── Middleware/             # MiddlewareInterface、MiddlewarePipeline
├── Handler/                # Error、Exception、Shutdown 处理器及接口
├── Exception/              # Module/Controller/Action/Container 相关异常
└── Facade/                 # App、Config、Db、Env、Lang、Logger、View
app/
├── common/                 # functions.php（助手函数）、constants.php（FIZE_* 常量）、interiors.php（内部函数）
├── config/                 # 框架默认配置
├── lang/                   # 语言包
├── route/                  # 公共及模块路由定义
└── view/                   # 内置视图：handler_error、handler_exception、msg_success、msg_error、page_404
```

## 项目结构

```
project/
├── app/                    # 应用目录（app_dir）
│   └── Index/              # 模块（默认模块 default_module）
│       ├── Controller/     # 控制器（controller_dir）
│       │   └── Index.php
│       ├── Validator/      # 验证器（validator.dir 默认为 validator）
│       └── View/           # 视图（view_dir）
├── config/                 # 配置目录（config_dir）
│   ├── app.php             # 应用配置
│   ├── cache.php
│   ├── controller.php
│   ├── cookie.php
│   ├── database.php
│   ├── handler.php
│   ├── logger.php
│   ├── middleware.php
│   ├── request.php
│   ├── session.php
│   ├── route.php           # 路由参数
│   ├── validator.php
│   ├── view.php
│   ├── common/             # 公共配置，覆盖应用配置
│   └── Index/              # 模块配置，覆盖公共配置
├── route/                  # Common.php 和 {模块名}.php 路由定义
├── runtime/                # 运行时目录（缓存、日志、编译视图）
├── public/
│   └── index.php           # 入口文件
└── composer.json
```

## 快速开始

### 1. 创建入口文件 `public/index.php`

```php
<?php

require __DIR__ . '/../vendor/autoload.php';

$app = new \Fize\Framework\App([
    'root_path' => dirname(__DIR__),
    'debug'     => true,  // 开发环境开启调试
]);
$app->run();
```

`App` 构造时依次完成：读取启动参数、加载 `.env`、初始化配置、确定模块、定义 `FIZE_*` 常量、注册组件、接管错误/异常/结束处理。

### 2. 创建控制器

在 `app/Index/Controller/` 下创建 `Index.php`：

```php
<?php

namespace App\Index\Controller;

use Fize\Framework\Controller\CommonController;

class Index extends CommonController
{
    public function index()
    {
        return 'Hello FizeFramework';  // 字符串自动按 HTML 输出
    }
}
```

若需使用视图，在 `app/Index/View/` 下创建模板（如 `index.twig` 或 PHP 模板），控制器返回 `View::render()` 即可；同时需在 `config/view.php` 中把 `handler` 与 `config.view` 指向该目录（`View` 组件仅在模块视图目录存在时才会注册）。`App::run()` 会把视图路径设置为 `控制器/操作`。

### 3. 配置 Web 服务器

将 Web 服务器的根目录指向 `public/`，并将不存在的文件请求转发到 `index.php`。

Apache 示例（`public/.htaccess`）：

```apache
<IfModule mod_rewrite.c>
  Options +FollowSymlinks -Multiviews
  RewriteEngine On

  RewriteCond %{REQUEST_FILENAME} !-d
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteRule ^(.*)$ index.php/$1 [QSA,PT,L]
</IfModule>
```

## 路由

默认从 `PATH_INFO` 读取请求路径。需要从查询参数读取时，在项目 `config/route.php` 设置 `'get_key' => '_r'`，即可使用 `index.php?_r=/news/42.html`。该配置默认为空；指定的参数缺省时仍读取 `PATH_INFO`。

框架和项目的 `route/` 目录存放规则，每个文件直接返回「对外路径模板 => 实际路由」数组。加载顺序为框架 `Common.php`、项目 `Common.php`、框架 `{模块名}.php`、项目 `{模块名}.php`。文件可省略，后加载的同名模板覆盖先前定义。

自动模块模式下，把隐藏模块名的别名放在 `Common.php`。框架先用公共规则识别模块，未匹配时取路径首段，空路径使用默认模块。固定模块模式加载公共规则和指定模块规则，关闭模块时只加载公共规则。模块文件名应与模块目录大小写一致。

```php
// demo/route/Common.php
return [
    '/news/title110'  => '/Index/news/details?id=110',
    '/news/{id}.html' => '/Index/news/details',
    '/mp/{part}'      => '/Admin/{part}',
];
```

请求按规则顺序匹配，未命中时使用原路径。访问 `/news/42.html?id=9` 时，操作 `News::details($id)` 接收 `42`。捕获的路径参数覆盖同名查询参数，目标路由中的固定查询参数优先级最高。

在控制器中，可按实际路由或对外模板生成链接。按实际路由生成时，选取第一条占位符齐全且固定参数吻合的规则。已消费的参数用于生成路径，其余参数附加到查询字符串。

```php
$route = $this->app->route;
$route->create('/Index/news/details', ['id' => 42]);         // /news/42.html
$route->create('/Index/news/details', ['id' => 110]);        // /news/title110
$route->create('/news/{id}.html', ['id' => 42, 'page' => 2]); // /news/42.html?page=2
```

按实际路由生成时，找不到可用规则会返回普通路径及查询字符串。显式传入模板但缺少占位参数时会抛出 `InvalidArgumentException`。也可从容器获取同一路由实例 `$app->container()->get(\Fize\Framework\Route::class)`。

## 配置系统

配置按以下顺序合并，后者覆盖前者（数组使用 `array_replace_recursive` 递归合并）：

1. **框架默认配置**：`vendor/fize/framework/app/config/`
2. **应用配置**：`config/*.php`
3. **公共配置**：`config/common/*.php`
4. **当前模块配置**：`config/{module}/*.php`

配置文件名为配置名，返回纯数组；以 `.` 分隔读取层级键：

```php
$app = new \Fize\Framework\App(['root_path' => __DIR__]);

$version = $app->config->get('app.version');
$defaultController = $app->config->get('controller.default_controller');

// 等价方式
$version = $app->container()->get(\Fize\Framework\Config::class)->get('app.version');
$version = \Fize\Framework\Facade\Config::get('app.version');
$version = config('app.version');  // 助手函数
```

配置文件中可直接使用启动阶段定义的常量：`FIZE_ROOT_PATH`、`FIZE_APP_PATH`、`FIZE_CONFIG_PATH`、`FIZE_RUNTIME_PATH`、`FIZE_VIEW_PATH`。

## 启动参数

在创建 `App` 时传入，由 `Boot` 管理，`root_path` 必填。

| 参数 | 说明 | 默认值 |
|------|------|--------|
| `root_path` | 项目根目录 | （必填） |
| `app_dir` | 应用文件夹 | `app` |
| `config_dir` | 配置文件夹 | `config` |
| `runtime_dir` | 运行时文件夹 | `runtime` |
| `controller_dir` | 控制器文件夹 | `Controller` |
| `view_dir` | 视图文件夹 | `View` |
| `module` | `true` 自动判断模块，`false` 关闭模块，字符串指定模块 | `true` |
| `default_module` | 默认模块 | `Index` |
| `debug` | 是否调试模式 | `false` |

```php
$app->boot->rootPath();
$app->boot->appPath();
$app->boot->configPath();
$app->boot->runtimePath();
$app->boot->get('debug');
```

### 环境变量

`Env` 初始化时载入 `$_ENV`；若存在 `root_path/.env`（INI 格式，支持分组）则读取并覆盖同名项；读取未命中时回退到 `getenv('PHP_*')`。键名统一转为大写，`.` 转为 `_`，并转换 `true/false/on/off`。

```php
$debug = $app->env->get('app.debug');
$debug = \Fize\Framework\Facade\Env::get('app.debug');
$debug = env('app.debug', false);  // 助手函数
```

## 控制器

控制器继承关系：

- `SimpleController`：构造时绑定当前 `App`，创建 `ControllerHandle`，并提供 `$this->app`、`$this->handle`、`$middleware`
- `CommonController extends SimpleController`：提供 `validate()`、`success()`、`error()`、`result()`、`redirect()` 等快捷方法（内部委托 `ControllerHandle`）
- `Controller\Controller`：旧版控制器基类，已标记 `@deprecated`，仅提供 `bindApp()` 与一组同名快捷方法

```php
namespace App\Index\Controller;

use Fize\Framework\Controller\CommonController;

class News extends CommonController
{
    public function detail($id)
    {
        $this->success('操作成功', '', '/news/list');
    }

    public function save()
    {
        $this->validate();          // 校验当前 POST 数据
        $this->result(['id' => 1]); // 返回 JSON
    }
}
```

快捷方法签名：

| 方法 | 参数 |
|------|------|
| `result` | `$data, $msg = '', $code = 0, $type = '', $header = []` |
| `success` | `$msg = '', $data = '', $url = null, $code = 0, $wait = 3, $header = []` |
| `error` | `$msg = '', $code = 500, $url = null, $data = '', $wait = 3, $header = []` |
| `redirect` | `$url, $params = [], $code = 302, $with = []` |
| `validate` | `$data = null, $validate = null, $message = [], $batch = false, $throw = true` |

### 自动参数绑定

`App::run()` 通过反射解析操作方法的参数：

- **对象类型参数**：从容器获取；`Request` 可直接新建；无构造函数的可实例化类也会自动创建
- **标量类型参数**：从 `Request::get()` 获取
- 有默认值的参数缺省时使用默认值；必需参数缺失抛出 `Fize\Exception\NotSetException\ParameterNotSetException`

```php
public function detail(string $id, int $page = 1, \Fize\Web\Request $request)
{
    // $id、$page 来自 GET 参数，$request 由容器注入
}
```

## 中间件

中间件需实现 `Fize\Framework\Middleware\MiddlewareInterface`：

```php
namespace App\Middleware;

use Fize\Framework\Middleware\MiddlewareInterface;
use Fize\Web\Request;

class CorsMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next)
    {
        $response = $next($request);  // 返回 Response 可中断管道
        return $response;
    }
}
```

在 `config/middleware.php` 的 `global` 中注册，按顺序对每个请求生效：

```php
return [
    'global' => [
        \App\Middleware\CorsMiddleware::class,
    ],
    'route'  => [
        // 命名路由中间件配置项（尚未接入执行流程）
    ],
];
```

## 数据验证

验证器目录与后缀由 `config/validator.php` 配置，默认 `dir = validator`、`postfix = Validator`。控制器调用 `$this->validate()` 时，按 `App\{模块}\{dir}\{控制器}{postfix}` 查找验证器，并以当前操作名作为场景（示例目录为 `Validator`，此时需将 `dir` 同步配置为 `Validator`）：

```php
namespace App\Index\Validator;

use Fize\Security\Validator;

class Test extends Validator
{
    public function __construct()
    {
        parent::__construct();

        $this->rules = [
            'username' => ['isset', 'notEmpty', 'maxLength' => 50],
            'email'    => 'email',
        ];

        $this->scenes = [
            'tvalidate' => ['username', 'email'],
        ];
    }
}
```

## 异常处理

`config/handler.php` 指定三大处理器，均可替换为自定义实现：

```php
return [
    'error'     => \Fize\Framework\Handler\ErrorHandler::class,
    'exception' => \Fize\Framework\Handler\ExceptionHandler::class,
    'shutdown'  => \Fize\Framework\Handler\ShutdownHandler::class,
];
```

- **ErrorHandler**（`ErrorHandlerInterface`）：接管 `set_error_handler`，记录日志并渲染 `handler_error` 视图，返回 500
- **ExceptionHandler**（`ExceptionHandlerInterface`）：
  - `HttpResponseException`：直接发送其携带的 `Response`
  - `PageNotFoundException`：记录 404 日志并渲染 404 视图
  - 其他异常：记录错误日志并渲染 `handler_exception` 视图，返回 500
- **ShutdownHandler**（`ShutdownHandlerInterface`）：脚本结束时执行，调试模式下记录 `App::timeTaken()` 耗时

框架内置路由相关异常：`ModuleNotFoundException`、`ControllerNotFoundException`、`ActionNotFoundException`。

## 内置组件

`App` 在构造时注册组件（配置项对应 `config/` 下同名文件）：

| 组件 | 依赖包 | 配置项 | 注册说明 |
|------|--------|--------|----------|
| Cookie | `fize/web` | `cookie` | 构造时注册 |
| Request | `fize/web` | `request` | 构造时注册 |
| Database | `fize/database` | `database` | 有数据库配置时注册 |
| Cache | `fize/cache` | `cache` | 构造时注册，`DataBase` 处理器缺省复用数据库配置 |
| Logger | `fize/log` | `logger` | 构造时注册，`DataBase` 处理器缺省复用数据库配置 |
| Session | `fize/session` | `session` | 构造时注册，`DataBase` 处理器缺省复用数据库配置 |
| View | `fize/view` | `view` | 仅当模块视图目录存在时注册 |

其它依赖：`fize/exception`（HTTP 异常）、`fize/io`（文件目录）、`fize/security`（验证器）、`fize/http`、`psr/container`。

## 容器、门面与助手函数

容器实现 PSR-11（`get()` / `has()`），另有 `set()` 注册共享实例、`make()` 按构造函数类型提示装配（结果不缓存）。默认绑定：`ContainerInterface`、`Container`、`App`、`Boot`、`Env`、`Config`、`Route`。

```php
$container = $app->container();
$container->set(Foo::class, new Foo());
$foo = $container->make(Foo::class);
```

门面（`Fize\Framework\Facade\*`）：`App`、`Config`、`Db`、`Env`、`Lang`、`Logger`、`View`。

助手函数（由 `app/common/functions.php` 自动加载）：`app()`、`config()`、`env()`、`db()`、`logger()`；另有 `cache()`、`cookie()`、`session()`、`lang()`、`url()`、`view()` 等尚未实现的占位函数。

```php
config('app.version');
env('app.debug', false);
db('user')->limit(10)->select();
logger('info', '记录日志');
```

## 应用状态

```php
\Fize\Framework\App::getInstance();  // 当前应用实例
\Fize\Framework\App::module();       // 当前模块，未启用模块时为 null
\Fize\Framework\App::controller();   // 当前控制器
\Fize\Framework\App::action();       // 当前操作
\Fize\Framework\App::timeTaken();    // 已执行时间（秒）
```

## 许可证

MIT License
