<?php

use Fize\Database\Core\Db as CoreDb;
use Fize\Framework\App;
use Fize\Framework\Facade\Boot;
use Fize\Framework\Facade\Cache;
use Fize\Framework\Facade\Config;
use Fize\Framework\Facade\Cookie;
use Fize\Framework\Facade\Db;
use Fize\Framework\Facade\Env;
use Fize\Framework\Facade\Lang;
use Fize\Framework\Facade\Logger;
use Fize\Framework\Facade\Route;
use Fize\Framework\Facade\Session;
use Fize\Framework\Facade\View;

/**
 * 当前应用
 * @return App
 * @deprecated 不建议使用！
 */
function app(): App
{
    return App::getInstance();
}

/**
 * 获取底层框架配置
 * @param string|null $key 如果指定该值，则返回该值指定的配置。
 * @return mixed
 */
function boot(?string $key = null)
{
    return Boot::get($key);
}

/**
 * 读取或设置缓存
 * @param string                $key   键名
 * @param mixed                 $value 键值，读取模式时，该参数指默认值。
 * @param DateInterval|int|null $ttl   以秒为单位的过期时长，设置模式时有效。
 * @param bool|null             $isSet 是否是设置模式，为null表示自动识别。
 * @return mixed 读取模式返回缓存值，设置模式返回布尔。
 */
function cache(string $key, $value = null, $ttl = null, ?bool $isSet = null)
{
    if (is_null($isSet)) {
        if ($ttl) {
            $isSet = true;
        } elseif (is_null($value)) {
            $isSet = false;
        } else {
            $isSet = true;
        }
    }

    if ($isSet) {
        return Cache::set($key, $value, $ttl);
    } else {
        $default = $value;
        return Cache::get($key, $default);
    }
}

/**
 * 获取一个缓存
 * @param string $key     键名
 * @param mixed  $default 默认值
 * @return mixed
 */
function cache_get(string $key, $default = null)
{
    return Cache::get($key, $default);
}

/**
 * 设置一个缓存
 * @param string                $key   键名
 * @param mixed                 $value 值
 * @param DateInterval|int|null $ttl   以秒为单位的过期时长
 * @return bool
 */
function cache_set(string $key, $value, $ttl = null): bool
{
    return Cache::set($key, $value, $ttl);
}

/**
 * 获取配置
 * @param string      $name    配置名
 * @param string|null $key     键名，层级以.分隔
 * @param mixed       $default 如未找到该配置时返回的默认值
 * @return mixed
 */
function config(string $name, ?string $key = null, $default = null)
{
    return Config::get($name, $key, $default);
}

/**
 * 获取或设置COOKIE
 * @param string      $key    键名
 * @param string|null $value  键值，读取模式时，该参数指默认值。
 * @param array|int   $config 有效时长或临时指定的配置
 * @param bool|null   $isSet  是否是设置模式，为null表示自动识别。
 * @return false|string|void
 */
function cookie(string $key, ?string $value = null, $config = [], ?bool $isSet = null)
{
    if (is_null($isSet)) {
        if ($value) {
            $isSet = true;
        } else {
            $isSet = false;
        }
    }

    if ($isSet) {
        Cookie::set($key, $value, $config);
    } else {
        $default = $value;
        return Cookie::get($key, $default, $config);
    }
}

/**
 * 设置一个 cookie
 *
 * 参数 `$config` :
 *   类型为 int 表示有效时长，array 表示临时指定的配置
 * @param string    $key    键名
 * @param string    $value  键值
 * @param array|int $config 有效时长或临时指定的配置
 */
function cookie_set(string $key, string $value, $config = [])
{
    Cookie::set($key, $value, $config);
}

/**
 * 获取指定 cookie 值
 *
 * 参数 `$config` :
 *   附加和设置 cookie 时相同的配置才能获取到
 * @param string      $key     cookie 名
 * @param string|null $default 默认值
 * @param array       $config  附加设置
 * @return mixed
 */
function cookie_get(string $key, ?string $default = null, array $config = [])
{
    return Cookie::get($key, $default, $config);
}

/**
 * 指定当前要操作的表
 *
 * 支持链式调用
 * @param string      $name   表名
 * @param string|null $prefix 表前缀，默认为null表示使用当前前缀。
 * @return CoreDb
 */
function db(string $name, ?string $prefix = null): CoreDb
{
    return Db::table($name, $prefix);
}

/**
 * 获取环境变量值
 * @param string|null $name    环境变量名
 * @param mixed       $default 默认值
 * @return mixed
 */
function env(?string $name = null, $default = null)
{
    return Env::get($name, $default);
}

/**
 * 获取译文
 * @param string $key    键名
 * @param array  $params 参数
 * @return string
 */
function lang(string $key, array $params = []): string
{
    return Lang::get($key, $params);
}

/**
 * 当前语言
 * @return string
 */
function locale(): string
{
    return Lang::locale();
}

/**
 * 记录日志
 * @param string $level   日志级别
 * @param string $message 日志内容
 * @param array  $context 占位符内容
 */
function logger(string $level, string $message, array $context = [])
{
    Logger::log($level, $message, $context);
}

/**
 * 获取或设置SESSION
 * @param string     $name  名称
 * @param mixed|null $value 值，读取模式时，该参数指默认值。
 * @param bool|null  $isSet 是否是设置模式，为null表示自动识别。
 * @return mixed|void
 */
function session(string $name, $value = null, ?bool $isSet = null)
{
    if (is_null($isSet)) {
        if ($value) {
            $isSet = true;
        } else {
            $isSet = false;
        }
    }

    if ($isSet) {
        Session::set($name, $value);
    } else {
        $default = $value;
        return Session::get($name, $default);
    }
}

/**
 * 设置一个 Session 值
 * @param string $name  名称
 * @param mixed  $value 值
 */
function session_set(string $name, $value)
{
    Session::set($name, $value);
}

/**
 * 获取一个 Session 值
 * @param string $name    名称
 * @param mixed  $default 默认值
 * @return mixed
 */
function session_get(string $name, $default = null)
{
    return Session::get($name, $default);
}

/**
 * 生成链接
 * @param string $name   路由
 * @param array  $params 参数
 * @return string
 */
function url(string $name, array $params = []): string
{
    return Route::create($name, $params);
}

/**
 * 返回视图渲染内容
 * @param array       $assigns 指定变量赋值
 * @param string|null $path    模板文件路径
 * @return string
 */
function view(array $assigns = [], ?string $path = null): string
{
    return View::render($assigns, $path);
}
