<?php
/******************************************************************************/
//                                                                            //
//                           InstantCMS v1.10.7                               //
//                        http://www.instantcms.ru/                           //
//                                                                            //
//                   written by InstantCMS Team, 2007-2016                    //
//                produced by InstantSoft, (www.instantsoft.ru)               //
//                                                                            //
//                        LICENSED BY GNU/GPL v2                              //
//                                                                            //
/******************************************************************************/

@set_time_limit(0);

session_start();

header('Content-Type: text/html; charset=utf-8');
define('VALID_CMS', 1);

define('PATH', $_SERVER['DOCUMENT_ROOT']);

if (!file_exists(PATH.'/includes/config.inc.php')) {
    header('Location: /install/');
    exit;
}

include(PATH.'/core/cms.php');
$inCore = cmsCore::getInstance(false, true);

cmsCore::loadClass('user');
cmsCore::loadClass('cron');
cmsCore::loadClass('actions');
cmsCore::loadClass('page');

$inConf = cmsConfig::getInstance();
$inDB   = cmsDatabase::getInstance();
$inUser = cmsUser::getInstance();

if (!$inUser->update() || !cmsCore::checkAccessByIp($inConf->allow_ip)) { cmsCore::error404(); }

$version_next = cmsBrand::get('product_version');
$product      = htmlspecialchars(cmsBrand::get('name'));

function mig_h($s) { return htmlspecialchars((string)$s); }

// Проверка структуры базы: возвращает список проблем
function mig_check($inDB) {
    $problems = array();
    $prefix = cmsConfig::getConfig('db_prefix').'_';
    $tables = array('users','user_groups','user_profiles','components','modules','modules_bind','menu','content','category','plugins','event_hooks','blog_posts','cron_jobs','translations_fields');
    foreach ($tables as $t) {
        if (!$inDB->query("SELECT 1 FROM cms_{$t} LIMIT 1", true)) { $problems[] = 'Не найдена таблица '.$prefix.$t; }
    }
    if (!$problems) {
        $cols = array('modules'=>'is_strict_bind', 'menu'=>'is_lax', 'blog_posts'=>'edit_date', 'users'=>'invdate');
        foreach ($cols as $t=>$c) {
            if (!$inDB->query("SELECT `{$c}` FROM cms_{$t} LIMIT 1", true)) { $problems[] = 'Не найдено поле '.$prefix.$t.'.'.$c; }
        }
    }
    return $problems;
}

if (empty($_SESSION['mig_token'])) { $_SESSION['mig_token'] = bin2hex(random_bytes(16)); }

$error = '';
$done  = false;
$log   = array();

$problems = mig_check($inDB);

if (!$problems && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = isset($_POST['mig_token']) ? (string)$_POST['mig_token'] : '';
    $login = cmsCore::request('login', 'str', '');
    $pass  = cmsCore::request('pass', 'str', '');
    $mode  = cmsCore::request('brand_mode', array(cmsBrand::MODE_ONE, cmsBrand::MODE_ICMS), cmsBrand::MODE_ONE);

    $admin = false;
    if ($token !== '' && hash_equals($_SESSION['mig_token'], $token) && $login !== '' && $pass !== '') {
        $field = strpos($login, '@') !== false ? 'email' : 'login';
        $admin = $inDB->get_field('cms_users u INNER JOIN cms_user_groups g ON g.id = u.group_id',
            "u.{$field} = '{$login}' AND u.password = md5('{$pass}') AND g.is_admin = 1 AND u.is_locked = 0 AND u.is_deleted = 0", 'u.id');
    }

    if (!$admin) {
        sleep(1);
        $error = 'Неверный логин или пароль администратора.';
    } else {

        // Шаг из InstantCMS 1.10.6 -> 1.10.7; для более новых баз ничего не меняет
        $col = $inDB->fetch_assoc($inDB->query("SHOW COLUMNS FROM `cms_blog_posts` LIKE 'edit_date'"));
        if (stripos((string)$col['Default'], 'CURRENT_TIMESTAMP') === false || stripos((string)$col['Extra'], 'on update') !== false) {
            if (!$inDB->query("ALTER TABLE `cms_blog_posts` CHANGE `edit_date` `edit_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP")) {
                $error = 'Не удалось обновить таблицу blog_posts: '.mig_h($inDB->error());
            } else {
                $log[] = 'Структура таблицы записей блогов обновлена с версии 1.10.6.';
            }
        } else {
            $log[] = 'Структура базы данных актуальна, изменения не требуются.';
        }

        if (!$error) {
            $log[] = 'Данные сохранены: пользователей — '.$inDB->rows_count('cms_users', '1=1').', материалов — '.$inDB->rows_count('cms_content', '1=1').', компонентов — '.$inDB->rows_count('cms_components', '1=1').'.';

            if (cmsBrand::setMode($mode)) {
                $log[] = 'Оформление сайта: '.mig_h(cmsBrand::name()).'.';
            } else {
                $log[] = 'Не удалось записать файл core/config/brand.ini. Укажите в нём вручную: mode = '.$mode;
            }

            cmsCore::clearCache();
            $log[] = 'Кэш очищен.';

            unset($_SESSION['mig_token']);
            $done = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<title><?php echo $product; ?> — обновление сайта</title>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<?php echo cmsBrand::head(); ?>
<style type="text/css">
	body { font-family:Arial, sans-serif; font-size:14px; background:#eef1f5; color:#222; margin:0; }
	a { color: #0f7f75; }
	#wrapper { max-width:640px; margin:40px auto; background:#fff; border-radius:8px; overflow:hidden; box-shadow:0 2px 10px rgba(0,0,0,.1); }
	h1 { margin:0; padding:22px 28px; background:#16324F; color:#fff; font-size:22px; font-weight:normal; }
	.inner { padding:20px 28px 28px; line-height:20px; }
	.migrate p.ok { margin:8px 0; padding-left:22px; background:url(/admin/images/actions/on.gif) no-repeat 0 3px; }
	.error { color:#b00020; font-weight:bold; }
	.important { margin:10px 0 18px; border:solid 1px silver; border-radius:6px; padding:12px 15px 12px 60px; background:url(important.png) no-repeat 14px 14px; }
	label.f { display:block; margin:12px 0 4px; font-weight:bold; }
	input[type=text], input[type=password] { width:100%; box-sizing:border-box; padding:8px; border:1px solid #bdc3c7; border-radius:4px; font-size:14px; }
	label.r { display:block; margin:6px 0; }
	button { margin-top:18px; padding:10px 22px; background:#17A398; color:#fff; border:0; border-radius:4px; font-size:15px; cursor:pointer; }
	.nextlink { margin-top:15px; font-size:17px; }
</style>
</head>
<body>
<div id="wrapper" class="migrate">
	<h1>Обновление сайта до <?php echo $product.' '.mig_h($version_next); ?></h1>
	<div class="inner">
<?php if ($problems) { ?>
		<p class="error">Структура базы данных не подходит для обновления.</p>
		<ul><?php foreach ($problems as $p) { echo '<li>'.mig_h($p).'</li>'; } ?></ul>
		<p>Поддерживается обновление с InstantCMS 1.10.6, 1.10.7 и 1.11.0. Более старые версии сначала обновите до 1.10.6 штатными пакетами InstantCMS.</p>
<?php } elseif ($done) { ?>
		<?php foreach ($log as $l) { echo '<p class="ok">'.$l.'</p>'; } ?>
		<p><strong>Обновление завершено. Удалите папки /migrate/ и /install/, прежде чем продолжить.</strong></p>
		<div class="nextlink"><a href="/">Перейти на сайт</a></div>
<?php } else { ?>
		<div class="important">Перед обновлением сделайте резервную копию файлов и базы данных. Материалы, пользователи и настройки сайта сохранятся.</div>
		<?php if ($error) { echo '<p class="error">'.$error.'</p>'; } ?>
		<form method="post" action="/migrate/index.php">
			<input type="hidden" name="mig_token" value="<?php echo $_SESSION['mig_token']; ?>" />
			<label class="f" for="login">Логин или e-mail администратора</label>
			<input type="text" id="login" name="login" required />
			<label class="f" for="pass">Пароль</label>
			<input type="password" id="pass" name="pass" required />
			<label class="f">Оформление</label>
			<label class="r"><input type="radio" name="brand_mode" value="instantone" <?php if (cmsBrand::isOne()) echo 'checked'; ?> /> <?php echo $product; ?></label>
			<label class="r"><input type="radio" name="brand_mode" value="instantcms" <?php if (!cmsBrand::isOne()) echo 'checked'; ?> /> Оставить оформление InstantCMS</label>
			<button type="submit">Обновить</button>
		</form>
<?php } ?>
	</div>
</div>
</body>
</html>
