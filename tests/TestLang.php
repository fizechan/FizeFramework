<?php

namespace Tests;

use Fize\Framework\Lang;
use PHPUnit\Framework\TestCase;

class TestLang extends TestCase
{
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

            // 核心 zh-cn 包存在，即使为空也应优先于 Cookie。
            $_GET['l'] = 'zh-cn';
            $lang = new Lang(__DIR__ . '/fixtures', $config);
            self::assertSame('Salut', $lang->get('welcome'));
        } finally {
            $_GET = $get;
            $_COOKIE = $cookie;
        }
    }
}
