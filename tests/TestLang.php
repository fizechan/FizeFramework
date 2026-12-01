<?php

namespace Tests;

use Fize\Framework\Lang;
use PHPUnit\Framework\TestCase;

class TestLang extends TestCase
{
    public function testCoreMessagesBeforeApplicationInitialization(): void
    {
        $config = require dirname(__DIR__) . '/app/config/lang.php';
        $get = $_GET;
        try {
            foreach (['zh-cn' => '未找到容器条目 [service]', 'en' => 'Container entry [service] not found'] as $locale => $expected) {
                $_GET[$config['get_key']] = $locale;
                $lang = new Lang(null, $config);
                self::assertSame($locale, $lang->locale());
                self::assertSame($expected, $lang->get('Container entry [{id}] not found', ['id' => 'service']));
            }
        } finally {
            $_GET = $get;
        }
    }

    public function testLanguageSelectionAndLookup(): void
    {
        $config = ['dir' => 'translations', 'default' => 'fr', 'get_key' => 'l', 'cookie_key' => 'pref'];
        $get = $_GET;
        $cookie = $_COOKIE;
        try {
            $_GET['l'] = 'en';
            $_COOKIE['pref'] = 'fr';
            $lang = new Lang(__DIR__ . '/fixtures', $config);
            self::assertSame('Hello Ada {suffix}', $lang->get('welcome', ['name' => 'Ada']));
            self::assertSame('Français', $lang->get('fallback'));
            self::assertSame('missing', $lang->get('missing'));

            $_COOKIE['pref'] = 'en';
            foreach (['../translations/fr', ['fr'], 'unknown'] as $invalid) {
                $_GET['l'] = $invalid;
                $lang = new Lang(__DIR__ . '/fixtures', $config);
                self::assertSame('Hello {name} {suffix}', $lang->get('welcome'));
            }

            // 核心 zh-cn 包存在，应优先于 Cookie。
            $_GET['l'] = 'zh-cn';
            $lang = new Lang(__DIR__ . '/fixtures', $config);
            self::assertSame('Salut', $lang->get('welcome'));
        } finally {
            $_GET = $get;
            $_COOKIE = $cookie;
        }
    }
}
