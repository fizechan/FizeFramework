<?php

namespace Fize\Framework;

/**
 * 路由
 */
class Route
{

    /**
     * @var array 路由配置
     */
    protected array $config;

    /**
     * 根据配置初始化
     * @param array $config 路由配置
     */
    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * 解析查询字符串
     * @param string $query
     * @return array
     */
    private function parseQuery(string $query): array
    {
        $params = [];
        parse_str($query, $params);
        return $params;
    }

    /**
     * 解析伪静态URL并返回实际路由
     *
     * 配置中键为对外 URL 模式，值为实际路由；模式中的 <name> 占位符会捕获并写入 $_GET。
     * @param string $url 请求URL
     * @return string 实际路由
     */
    public function parse(string $url): string
    {
        $request = parse_url($url);
        $requestPath = $request['path'] ?? '';
        $requestParams = isset($request['query']) ? $this->parseQuery($request['query']) : [];

        foreach ($this->config['routes'] ?? [] as $pattern => $target) {
            $patternPath = parse_url((string)$pattern, PHP_URL_PATH) ?: (string)$pattern;
            $captures = [];
            if (!$this->matchPath($patternPath, $requestPath, $captures)) {
                continue;
            }

            $targetUrl = parse_url($target);
            $targetPath = $targetUrl['path'] ?? '';
            $targetParams = isset($targetUrl['query']) ? $this->parseQuery($targetUrl['query']) : [];
            $params = array_merge($requestParams, $captures);

            $resolvedPath = $this->replacePathPlaceholders($targetPath, $captures);

            foreach ($targetParams as $key => $value) {
                if (is_string($value) && $this->isPlaceholder($value)) {
                    $name = substr($value, 1, -1);
                    if (array_key_exists($name, $params)) {
                        $params[$key] = $params[$name];
                    }
                } else {
                    $params[$key] = $value;
                }
            }

            $_GET = array_merge($_GET, $params);
            return $resolvedPath;
        }

        $_GET = array_merge($_GET, $requestParams);
        return $requestPath;
    }

    /**
     * 根据路由名称或实际路由生成URL
     * @param string $name   路由名称、URL 模式或实际路由
     * @param array  $params 参数
     * @return string
     */
    public function create(string $name, array $params = []): string
    {
        $routes = $this->config['routes'] ?? [];
        $pattern = $this->findPattern($name, $routes, $params);
        if ($pattern === null) {
            return $this->appendQuery($name, $params);
        }

        $targetUrl = parse_url($routes[$pattern]);
        $targetParams = isset($targetUrl['query']) ? $this->parseQuery($targetUrl['query']) : [];
        foreach ($targetParams as $key => $value) {
            if (is_string($value) && $this->isPlaceholder($value)) {
                $name = substr($value, 1, -1);
                if (array_key_exists($name, $params)) {
                    $params[$key] = $params[$name];
                    if ($key !== $name) {
                        unset($params[$name]);
                    }
                }
            }
        }

        $path = $this->replacePlaceholders($pattern, $params);

        return $this->appendQuery($path, $params);
    }

    /**
     * 查找与目标路由匹配的 URL 模式
     * @param string $name   路由名称、URL 模式或实际路由
     * @param array  $routes 路由配置
     * @param array  $params 参数
     * @return string|null
     */
    private function findPattern(string $name, array $routes, array $params): ?string
    {
        if (array_key_exists($name, $routes)) {
            return $name;
        }

        $searchPath = parse_url($name, PHP_URL_PATH) ?: $name;
        $fallback = null;
        foreach ($routes as $pattern => $target) {
            if ($target === $name) {
                return (string)$pattern;
            }
            $targetPath = parse_url($target, PHP_URL_PATH) ?: '';
            if ($targetPath !== $searchPath) {
                continue;
            }
            if ($fallback === null) {
                $fallback = (string)$pattern;
            }
            if ($params && $this->patternHasParam((string)$pattern, $params)) {
                return (string)$pattern;
            }
        }

        return $fallback;
    }

    /**
     * 判断 URL 模式是否包含指定参数对应的占位符
     * @param string $pattern URL 模式
     * @param array  $params  参数
     * @return bool
     */
    private function patternHasParam(string $pattern, array $params): bool
    {
        foreach (explode('/', $pattern) as $part) {
            if ($this->isPlaceholder($part) && array_key_exists(substr($part, 1, -1), $params)) {
                return true;
            }
        }
        return false;
    }

    /**
     * 匹配模板路径并提取占位参数
     * @param string $template
     * @param string $path
     * @param array $captures
     * @return bool
     */
    private function matchPath(string $template, string $path, array &$captures): bool
    {
        $templateParts = explode('/', trim($template, '/'));
        $pathParts = explode('/', trim($path, '/'));
        if (count($templateParts) !== count($pathParts)) {
            return false;
        }

        foreach ($templateParts as $index => $part) {
            if ($this->isPlaceholder($part)) {
                $captures[substr($part, 1, -1)] = rawurldecode($pathParts[$index]);
            } elseif ($part !== $pathParts[$index]) {
                return false;
            }
        }
        return true;
    }

    /**
     * 判断字符串是否为占位符
     * @param mixed $value
     * @return bool
     */
    private function isPlaceholder($value): bool
    {
        return is_string($value) && strlen($value) >= 3 && $value[0] === '<' && substr($value, -1) === '>';
    }

    /**
     * 替换路径中的占位符并移除已消费参数
     * @param string $path
     * @param array $params
     * @return string
     */
    private function replacePlaceholders(string $path, array &$params): string
    {
        $parts = explode('/', $path);
        foreach ($parts as &$part) {
            if (!$this->isPlaceholder($part)) {
                continue;
            }
            $name = substr($part, 1, -1);
            if (!array_key_exists($name, $params)) {
                continue;
            }
            $part = rawurlencode((string)$params[$name]);
            unset($params[$name]);
        }
        unset($part);
        return implode('/', $parts);
    }

    /**
     * 使用捕获值替换目标路径中的占位符
     * @param string $path
     * @param array $captures
     * @return string
     */
    private function replacePathPlaceholders(string $path, array $captures): string
    {
        $parts = explode('/', $path);
        foreach ($parts as &$part) {
            if (!$this->isPlaceholder($part)) {
                continue;
            }
            $name = substr($part, 1, -1);
            if (array_key_exists($name, $captures)) {
                $part = $captures[$name];
            }
        }
        unset($part);
        return implode('/', $parts);
    }

    /**
     * 将未消费参数附加到URL
     * @param string $url
     * @param array $params
     * @return string
     */
    private function appendQuery(string $url, array $params): string
    {
        if (!$params) {
            return $url;
        }
        $separator = strpos($url, '?') === false ? '?' : '&';
        return $url . $separator . http_build_query($params);
    }
}
