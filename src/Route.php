<?php

namespace Fize\Framework;

use InvalidArgumentException;

/**
 * 路由
 */
class Route
{
    private const PLACEHOLDER = '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/';

    /**
     * @var array 对外路径模板 => 实际路由
     */
    private array $rules;

    private ?array $compiled = null;

    private ?string $cacheDir;

    private string $suffix;

    private array $moduleAliases;

    /**
     * 构造
     * @param array $config 配置
     */
    public function __construct(array $config = [])
    {
        $this->cacheDir = $config['cache_dir'] ?? null;
        $this->rules = $config['rules'] ?? [];
        $this->suffix = $config['suffix'] ?? '';
        $this->moduleAliases = $config['module_aliases'] ?? [];
    }

    /**
     * 加载后续定义，同名模板覆盖之前的定义
     * @param array $rules 路由规则
     * @return void
     */
    public function addRules(array $rules): void
    {
        if (!$rules) {
            return;
        }
        $this->compiled = null;
        $this->rules = array_replace($this->rules, $rules);
    }

    /**
     * 预匹配路径，用于确定模块。
     * @param string $url URL
     * @return string
     */
    public function resolvePath(string $url): string
    {
        return $this->resolve($url)[0];
    }

    /**
     * 解析请求，将查询、占位符及规则固定参数写入 GET。
     * @param string $url URL
     * @return string
     */
    public function parse(string $url): string
    {
        [$path, $params] = $this->resolve($url);
        $_GET = array_replace($_GET, $params);
        return $path;
    }

    private function resolve(string $url): array
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);
        $match = $this->matchRules($path);
        if ($match === null && $this->moduleAliases) {
            $segments = explode('/', ltrim($path, '/'), 2);
            if (isset($this->moduleAliases[$segments[0]])) {
                $segments[0] = $this->moduleAliases[$segments[0]];
                $path = '/' . implode('/', $segments);
                $match = $this->matchRules($path);
            }
        }
        if ($match !== null) {
            return [$match[0], array_replace($query, $match[1])];
        }
        if ($this->suffix !== '' && substr($path, -strlen($this->suffix)) === $this->suffix) {
            $path = substr($path, 0, -strlen($this->suffix));
        }
        return [$path, $query];
    }

    /** 按有序规则集缓存，公共规则和加载模块后的规则可分别复用。 */
    private function compiledRules(): array
    {
        if ($this->compiled !== null) {
            return $this->compiled;
        }

        $file = null;
        if ($this->cacheDir !== null) {
            $file = $this->cacheDir . '/v1-' . hash('sha256', serialize($this->rules)) . '.php';
            if (is_file($file)) {
                return $this->compiled = require $file;
            }
        }

        $compiled = ['rules' => [], 'forward' => [], 'reverse' => []];
        foreach ($this->rules as $pattern => $target) {
            [$path, $fixed] = $this->splitTarget($target);
            $id = count($compiled['rules']);
            $compiled['rules'][] = [
                'pattern' => $pattern,
                'path' => $path,
                'fixed' => $fixed,
                'forward' => $this->compilePath($pattern),
                'reverse' => $this->compilePath($path),
            ];
            foreach (['forward' => $pattern, 'reverse' => $path] as $direction => $template) {
                $first = ltrim($template, '/')[0] ?? '';
                // 以占位符起始的模板必须参与所有前缀的匹配。
                $compiled[$direction][$first === '{' ? '*' : '=' . $first][] = $id;
            }
        }
        if ($file !== null) {
            $this->writeCompiled($file, $compiled);
        }
        return $this->compiled = $compiled;
    }

    private function writeCompiled(string $file, array $compiled): void
    {
        $dir = dirname($file);
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            return;
        }
        $tmp = tempnam($dir, '.route-');
        if ($tmp === false) {
            return;
        }
        try {
            $data = "<?php\nreturn " . var_export($compiled, true) . ";\n";
            if (file_put_contents($tmp, $data) === strlen($data)) {
                rename($tmp, $file);
            }
        } finally {
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }
    }

    private function candidates(string $direction, string $path): iterable
    {
        $compiled = $this->compiledRules();
        $groups = $compiled[$direction];
        $ids = $groups['=' . (ltrim($path, '/')[0] ?? '')] ?? [];
        if (isset($groups['*'])) {
            $ids = array_merge($ids, $groups['*']);
            sort($ids, SORT_NUMERIC);
        }
        foreach ($ids as $id) {
            yield $compiled['rules'][$id];
        }
    }

    private function matchRules(string $path): ?array
    {
        foreach ($this->candidates('forward', $path) as $rule) {
            $captures = $this->matchPath($rule['forward'], $path);
            if ($captures === null) {
                continue;
            }
            $path = preg_replace_callback(self::PLACEHOLDER, static function ($match) use ($captures) {
                return $captures[$match[1]] ?? $match[0];
            }, $rule['path']);
            return [$path, array_replace($captures, $rule['fixed'])];
        }
        return null;
    }

    /**
     * 转义模板的固定部分，占位符仅匹配一个非空路径片段。
     * @param string $template 模板
     * @return array
     */
    private function compilePath(string $template): array
    {
        $parts = preg_split(self::PLACEHOLDER, trim($template, '/'), -1, PREG_SPLIT_DELIM_CAPTURE);
        $regex = '';
        $names = [];
        foreach ($parts as $index => $part) {
            if ($index % 2 === 0) {
                $regex .= preg_quote($part, '~');
            } else {
                $names[] = $part;
                $regex .= '([^/]+?)';
            }
        }
        return ['~^' . $regex . '$~D', $names];
    }

    private function matchPath(array $matcher, string $path): ?array
    {
        [$regex, $names] = $matcher;
        if (!preg_match($regex, trim($path, '/'), $matches)) {
            return null;
        }
        $values = [];
        foreach ($names as $index => $name) {
            $value = rawurldecode($matches[$index + 1]);
            if (isset($values[$name]) && $values[$name] !== $value) {
                return null;
            }
            $values[$name] = $value;
        }
        return $values;
    }

    private function splitTarget(string $target): array
    {
        $parts = explode('?', $target, 2);
        parse_str($parts[1] ?? '', $fixed);
        return [$parts[0], $fixed];
    }

    /**
     * 根据实际路由或明确指定的对外模板生成链接
     * @param string $name   路由
     * @param array  $params 参数
     * @return string
     */
    public function create(string $name, array $params = []): string
    {
        [$path, $query] = $this->splitTarget($name);
        $params = array_replace($query, $params);
        if (isset($this->rules[$path])) {
            [, $fixed] = $this->splitTarget($this->rules[$path]);
            $url = $this->render($path, $params, $fixed);
            if ($url === null) {
                throw new InvalidArgumentException(lang('Route parameters are missing or conflict with the rule: {path}', ['path' => $path]));
            }
            return $url;
        }

        foreach ($this->candidates('reverse', $path) as $rule) {
            $fixed = $rule['fixed'];
            $captures = $this->matchPath($rule['reverse'], $path);
            if ($captures === null || array_diff_key($fixed, $params)) {
                continue;
            }
            if (!$this->includes($params, array_intersect_key($captures, $params))) {
                continue;
            }
            $url = $this->render($rule['pattern'], array_replace($params, $captures), $fixed);
            if ($url !== null) {
                return $url;
            }
        }
        return $this->appendQuery($path, $params);
    }

    private function includes(array $params, array $required): bool
    {
        foreach ($required as $key => $value) {
            if (!isset($params[$key]) || !is_scalar($params[$key]) || (string)$params[$key] !== $value) {
                return false;
            }
        }
        return true;
    }

    private function render(string $pattern, array $params, array $fixed): ?string
    {
        if (!$this->includes($params, array_intersect_key($fixed, $params))) {
            return null;
        }
        preg_match_all(self::PLACEHOLDER, $pattern, $matches, PREG_SET_ORDER);
        $replacements = [];
        $remaining = array_diff_key($params, $fixed);
        foreach ($matches as [$token, $key]) {
            if (!isset($params[$key]) || !is_scalar($params[$key]) || (string)$params[$key] === '') {
                return null;
            }
            $replacements[$token] = rawurlencode((string)$params[$key]);
            unset($remaining[$key]);
        }
        return $this->appendQuery(strtr($pattern, $replacements), $remaining);
    }

    private function appendQuery(string $path, array $params): string
    {
        $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        return $query === '' ? $path : $path . '?' . $query;
    }
}
