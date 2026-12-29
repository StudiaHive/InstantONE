<?php
/**
 * InstantONE branding layer.
 *
 * core/config/brand.ini:   mode = instantone | instantcms
 * core/config/version.ini: product_version and core_version
 *
 * Language files, SQL dumps and images keep their original InstantCMS
 * content. The product name is substituted at runtime, so third-party
 * 1.x language packs and extensions keep working unchanged.
 * InstantONE images live next to the originals with the ".instantone" suffix.
 */
class cmsBrand {

    const MODE_ONE  = 'instantone';
    const MODE_ICMS = 'instantcms';

    private static $config = null;

    public static function rootPath() {
        return dirname(__DIR__);
    }

    private static function readIni($name) {
        $file = self::rootPath() . '/core/config/' . $name;
        $cfg  = is_readable($file) ? @parse_ini_file($file) : array();
        return is_array($cfg) ? $cfg : array();
    }

    private static function config() {
        if (self::$config === null) {
            self::$config = self::readIni('brand.ini') + self::readIni('version.ini') + array(
                'mode'            => self::MODE_ONE,
                'name'            => 'InstantONE',
                'original_name'   => 'InstantCMS',
                'url'             => 'https://github.com/StudiaHive/InstantONE',
                'product_version' => '1.0.0',
                'product_date'    => '2026-12-29',
                'core_version'    => '1.11.0',
            );
            if (!in_array(self::$config['mode'], array(self::MODE_ONE, self::MODE_ICMS), true)) {
                self::$config['mode'] = self::MODE_ONE;
            }
        }
        return self::$config;
    }

    public static function get($key) {
        $cfg = self::config();
        return isset($cfg[$key]) ? $cfg[$key] : null;
    }

    public static function mode() { return self::get('mode'); }

    public static function isOne() { return self::mode() === self::MODE_ONE; }

    public static function name() {
        return self::isOne() ? self::get('name') : self::get('original_name');
    }

    public static function url() { return self::get('url'); }

    /** Version shown to users. CORE_VERSION stays the compatibility version. */
    public static function version() {
        return self::isOne() ? self::get('product_version') : (defined('CORE_VERSION') ? CORE_VERSION : self::get('core_version'));
    }

    /** Persists the chosen mode. Returns false if brand.ini is not writable. */
    public static function setMode($mode) {
        if (!in_array($mode, array(self::MODE_ONE, self::MODE_ICMS), true)) { return false; }
        if ($mode === self::mode()) { return true; }
        $file = self::rootPath() . '/core/config/brand.ini';
        if (!is_writable($file)) { return false; }
        $ini = preg_replace('/^mode\s*=.*$/m', 'mode = ' . $mode, file_get_contents($file), 1);
        if (@file_put_contents($file, $ini) === false) { return false; }
        self::$config = null;
        return true;
    }

    /** Replaces the product name in a user-facing string, leaving URLs intact. */
    public static function text($text) {
        if (!self::isOne() || !is_string($text) || stripos($text, 'instantcms') === false) {
            return $text;
        }
        $urls = array();
        $protected = preg_replace_callback('~https?://[^\s\'"<>]+~i', function ($m) use (&$urls) {
            $urls[] = $m[0];
            return "\x00" . (count($urls) - 1) . "\x00";
        }, $text);
        if ($protected === null) { return $text; }
        $name = self::get('name');
        $protected = str_replace(array('InstantCMS', 'INSTANTCMS', 'Instantcms'), $name, $protected);
        return preg_replace_callback("~\x00(\d+)\x00~", function ($m) use ($urls) {
            return $urls[(int) $m[1]];
        }, $protected);
    }

    private static function lang() {
        return class_exists('cmsConfig', false) ? cmsConfig::getConfig('lang') : 'ru';
    }

    /** Applies branding to the loaded language strings. */
    public static function applyLang(&$lang) {
        if (!self::isOne() || !is_array($lang)) { return; }
        foreach ($lang as $key => $value) {
            if (is_string($value) && strpos($value, 'nstant') !== false) {
                $lang[$key] = self::text($value);
            }
        }
        $name = self::get('name');
        $over = array();
        if (self::lang() === 'ru') {
            $over = array(
                'INS_WELCOME_NOTES'   => '<p>Скрипт установки проверит сервер на соответствие техническим требованиям и выполнит все необходимые действия для начала работы с ' . $name . '.</p><p>Устанавливать ' . $name . ' можно только в корневую директорию сайта.</p><p>Перед началом установки создайте новую базу данных MySQL на вашем хостинге. Сравнение (COLLATION) должно быть любым из utf8_* в соответствии с вашими потребностями. В большинстве случаев это utf8_general_ci.</p><p>' . $name . ' распространяется по лицензии GNU/GPL версии 2. Вы должны согласиться с условиями этой лицензии для установки системы.</p>',
                'INS_CHECKPHP_HINT'   => 'Для корректной работы ' . $name . ' необходимы интерпретатор PHP версии не ниже 7.4 (рекомендуется PHP 8.4), веб-сервер Apache с mod_rewrite (можно использовать и чистый nginx, но правила .htaccess придётся переписать) и сервер баз данных MySQL версии 5.7 или новее.<br>Ниже указаны текущая версия PHP, требуемые расширения и их наличие.',
                'CFG_KEYWORDS'        => $name . ', система управления сайтом, движок сайта, CMS, движок социальной сети',
                'CFG_METADESC'        => $name . ' — система управления сайтом с социальными функциями',
                'AD_ICMS_RAVE'        => 'Проект ' . $name,
                'AD_ICMS_OFFICIAL'    => 'Страница проекта ' . $name,
                'AD_ICMS_FORUM'       => 'Сообщить о проблеме',
                'VIP_BILLING_INFO'    => 'Для поддержки VIP-клубов необходим компонент «Биллинг пользователей»',
            );
        } elseif (self::lang() === 'en') {
            $over = array(
                'INS_WELCOME_NOTES'   => '<p>The installer will check that the server meets the requirements and perform all steps needed to start working with ' . $name . '.</p><p>' . $name . ' can only be installed in the root directory of the site.</p><p>Before installing, create a new MySQL database. Use any utf8_* collation; in most cases utf8_general_ci is fine.</p><p>' . $name . ' is distributed under the GNU/GPL version 2. You must accept the license terms to install the system.</p>',
                'INS_CHECKPHP_HINT'   => $name . ' requires PHP 7.4 or newer (PHP 8.4 recommended), Apache with mod_rewrite (plain nginx works too if the .htaccess rules are rewritten) and MySQL 5.7 or newer.<br>The current PHP version and the required extensions are listed below.',
                'CFG_KEYWORDS'        => $name . ', content management system, site engine, CMS, social network engine',
                'CFG_METADESC'        => $name . ' is a content management system with social features',
                'AD_ICMS_RAVE'        => $name . ' project',
                'AD_ICMS_OFFICIAL'    => $name . ' project page',
                'AD_ICMS_FORUM'       => 'Report an issue',
                'VIP_BILLING_INFO'    => 'VIP clubs require the "Billing" component',
            );
        }
        foreach ($over as $key => $value) {
            if (isset($lang[$key])) { $lang[$key] = $value; }
        }
    }

    /** Picks the branded counterpart of an asset (path relative to site root). */
    public static function asset($relative) {
        if (!self::isOne()) { return $relative; }
        $dot = strrpos($relative, '.');
        if ($dot === false) { return $relative; }
        $base = substr($relative, 0, $dot) . '.instantone';
        foreach (array(substr($relative, $dot), '.svg', '.png') as $ext) {
            if (is_readable(self::rootPath() . '/' . $base . $ext)) { return $base . $ext; }
        }
        return $relative;
    }

    public static function attribution() {
        return self::lang() === 'en' ? 'Based on InstantCMS' : 'Основано на InstantCMS';
    }

    /** Copyright sign with the attribution shown only on hover, focus or tap. */
    public static function origin() {
        $a = htmlspecialchars(self::attribution());
        return '<span class="ione-origin" tabindex="0" title="' . $a . '" data-origin="' . $a . '">&copy;</span>';
    }

    public static function head($generator = false) {
        if (!self::isOne()) { return ''; }
        $h = '';
        if ($generator) { $h .= '<meta name="generator" content="' . htmlspecialchars(self::name()) . '" />' . "\n"; }
        $h .= '<link rel="icon" href="/favicon.instantone.svg" type="image/svg+xml" />' . "\n";
        $h .= '<link rel="alternate icon" href="/favicon.instantone.ico" />' . "\n";
        $h .= '<link rel="stylesheet" type="text/css" href="/includes/brand/origin.css" />' . "\n";
        $h .= '<script type="text/javascript" src="/includes/brand/origin.js" defer></script>' . "\n";
        return $h;
    }

    /** Unlinks references to instantcms.ru in a fragment of admin markup. */
    public static function unlink($html) {
        if (!self::isOne()) { return $html; }
        return preg_replace('~<a[^>]+href="https?://(www\.)?instantcms\.ru[^"]*"[^>]*>(.*?)</a>~is', '$2', $html);
    }

    /** Rebrands the stock content right after a fresh installation. */
    public static function brandInstalledData($inDB) {
        if (!self::isOne()) { return; }
        $name = $inDB->escape_string(self::get('name'));
        $map = array(
            'actions_log'  => array('object', 'description'),
            'banners'      => array('title'),
            'blogs'        => array('title'),
            'blog_posts'   => array('content', 'content_html'),
            'clubs'        => array('title'),
            'photo_albums' => array('title'),
            'users'        => array('status'),
            'user_wall'    => array('content'),
        );
        foreach ($map as $table => $fields) {
            $set = array();
            foreach ($fields as $f) { $set[] = "`{$f}` = REPLACE(`{$f}`, 'InstantCMS', '{$name}')"; }
            $inDB->query("UPDATE cms_{$table} SET " . implode(', ', $set), true);
        }
        $slug = strtolower(preg_replace('/[^a-z0-9]/i', '', $name));
        $inDB->query("UPDATE cms_blogs SET seolink = '{$slug}-lovers' WHERE seolink = 'instantcms-lovers'", true);
        $inDB->query("UPDATE cms_banners SET title = REPLACE(REPLACE(title, ' - Бесплатная система', ' — система'), ' - Free Content Management Systems', ' — Content Management System') WHERE fileurl = 'banner468x60v1.gif'", true);
        $banner = self::lang() === 'en' ? 'banner468x60v1-en.instantone.gif' : 'banner468x60v1.instantone.gif';
        $inDB->query("UPDATE cms_banners SET fileurl = '{$banner}', link = '/' WHERE fileurl = 'banner468x60v1.gif'", true);
        $inDB->query("UPDATE cms_modules SET content = REPLACE(content, '<a target=\"_blank\" href=\"http://www.instantcms.ru\">', '<a href=\"/\">') WHERE is_external = 0", true);
    }
}

if (!function_exists('cms_brand_text')) {
    function cms_brand_text($text) { return cmsBrand::text($text); }
}
