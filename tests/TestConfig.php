<?php

namespace Tests;

use Fize\Framework\Config;
use PHPUnit\Framework\TestCase;

class TestConfig extends TestCase
{

    public function testGet()
    {
        $config = new Config(__DIR__ . '/../demo/config', 'index');
        $app = $config->get('app');
        var_dump($app);

        self::assertEquals('1.0', $app['version']);
    }

    public function testCompiledConfigLifecycle()
    {
        $dir = sys_get_temp_dir() . '/fize-config-' . bin2hex(random_bytes(8));
        mkdir($dir . '/config/Admin', 0700, true);
        $file = $dir . '/config/sample.php';
        $override = $dir . '/config/Admin/sample.php';
        $cacheDir = $dir . '/runtime/bootstrap/config';
        try {
            file_put_contents($file, "<?php return ['value' => 'a'];");
            $config = new Config($dir . '/config');
            self::assertSame('a', $config->get('sample', 'value'));
            $files = glob($cacheDir . '/*.cache');
            self::assertCount(1, $files);
            $inode = fileinode($files[0]);
            self::assertSame('a', (new Config($dir . '/config'))->get('sample', 'value'));
            clearstatcache();
            self::assertSame($inode, fileinode($files[0]));

            file_put_contents($file, "<?php return ['value' => 'b'];");
            self::assertSame('b', (new Config($dir . '/config'))->get('sample', 'value'));
            $config->setModule('Admin');
            self::assertSame('b', $config->get('sample', 'value'));
            file_put_contents($override, "<?php return ['value' => 'admin'];");
            self::assertSame('admin', (new Config($dir . '/config', 'Admin'))->get('sample', 'value'));
            unlink($override);
            self::assertSame('b', (new Config($dir . '/config', 'Admin'))->get('sample', 'value'));
        } finally {
            foreach (glob($cacheDir . '/*.cache') as $cache) {
                unlink($cache);
            }
            foreach ([$override, $file] as $source) {
                if (is_file($source)) {
                    unlink($source);
                }
            }
            foreach ([$cacheDir, dirname($cacheDir), $dir . '/runtime', $dir . '/config/Admin', $dir . '/config', $dir] as $path) {
                if (is_dir($path)) {
                    rmdir($path);
                }
            }
        }
    }
}
