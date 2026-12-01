<?php

namespace Fize\Framework;

use InvalidArgumentException;

/**
 * 启动
 */
class Boot
{

    /**
     * @var array 环境配置
     */
    protected array $cfg;

    /**
     * 构造
     * @param array $cfg 环境配置，必须包含 root_path
     */
    public function __construct(array $cfg = [])
    {
        $this->init($cfg);
    }

    /**
     * 环境初始化
     * @param array $cfg 参数
     */
    protected function init(array $cfg)
    {
        $defaultCfg = [
            'root_path'      => null,          // 根目录
            'app_dir'        => 'app',         // 应用文件夹
            'config_dir'     => 'config',      // 配置文件夹
            'runtime_dir'    => 'runtime',     // 运行时文件夹
            'controller_dir' => 'Controller',  // 控制器文件夹
            'view_dir'       => 'View',        // 视图文件夹
            'module'         => true,          // true表示开启分组并自动判断，false表示关闭分组，字符串表示指定分组
            'default_module' => 'Index',       // 开启分组时的默认分组
            'debug'          => false,         // 是否调试模式
        ];
        $cfg = array_merge($defaultCfg, $cfg);
        if ($cfg['root_path'] === null || $cfg['root_path'] === '') {
            throw new InvalidArgumentException(lang('root_path is required'));
        }
        $this->cfg = $cfg;
    }

    /**
     * 获取底层框架配置
     * @param string|null $key 如果指定该值，则返回该值指定的配置
     * @return mixed
     */
    public function get(?string $key = null)
    {
        if ($key) {
            return $this->cfg[$key] ?? null;
        }
        return $this->cfg;
    }

    /**
     * 获取根目录路径
     * @return string
     */
    public function rootPath(): string
    {
        return $this->cfg['root_path'];
    }

    /**
     * 获取应用文件夹名称
     * @return string
     */
    public function appDir(): string
    {
        return $this->cfg['app_dir'];
    }

    /**
     * 获取配置文件夹名称
     * @return string
     */
    public function configDir(): string
    {
        return $this->cfg['config_dir'];
    }

    /**
     * 获取运行时文件夹名称
     * @return string
     */
    public function runtimeDir(): string
    {
        return $this->cfg['runtime_dir'];
    }

    /**
     * 获取应用控制器文件夹名称
     * @return string
     */
    public function controllerDir(): string
    {
        return $this->cfg['controller_dir'];
    }

    /**
     * 获取应用视图文件夹名称
     * @return string
     */
    public function viewDir(): string
    {
        return $this->cfg['view_dir'];
    }

    /**
     * 获取应用目录路径
     * @return string
     */
    public function appPath(): string
    {
        return $this->cfg['root_path'] . '/' . $this->cfg['app_dir'];
    }

    /**
     * 获取配置目录路径
     * @return string
     */
    public function configPath(): string
    {
        return $this->cfg['root_path'] . '/' . $this->cfg['config_dir'];
    }

    /**
     * 获取运行目录路径
     * @return string
     */
    public function runtimePath(): string
    {
        return $this->cfg['root_path'] . '/' . $this->cfg['runtime_dir'];
    }

    /**
     * 获取视图目录路径
     * @return string
     */
    public function viewPath(): string
    {
        return $this->cfg['root_path'] . '/' . $this->cfg['view_dir'];
    }

    /**
     * 获取核心框架路径
     * @return string
     */
    public function frameworkPath(): string
    {
        return dirname(__FILE__, 2);
    }
}
