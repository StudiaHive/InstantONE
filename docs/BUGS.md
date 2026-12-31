# Журнал ошибок и исправлений (`InstantONE`)

Здесь хранятся подробные технические разборы найденных ошибок, причины сбоев, внесённые исправления и заметки для будущих выпусков.

---

## Выпуск `1.0.1` (31.12.2026)

### 1. Исправленные ошибки форума (`components/forum`)

1. **Быстрый ответ на форуме завершался ошибкой (404)**
   - **Причина:** форма быстрого ответа в `templates/_default_/components/com_forum_view_thread.tpl:166` отправляла POST-запрос на `/forum/reply{$thread.id}-1.html`, тогда как маршрут в `components/forum/router.php:158` принимал только `/forum/reply([0-9]+).html` (без суффикса `-1`).
   - **Исправление:**
     - в `templates/_default_/components/com_forum_view_thread.tpl:166` адрес формы изменён на `/forum/reply{$thread.id}.html`;
     - в `components/forum/router.php:158` шаблон расширен до `/^forum\/reply([0-9]+)(?:\-[0-9]+)?\.html$/i` для обратной совместимости со старым форматом ссылок.

2. **Двойное экранирование при склейке сообщений одного автора**
   - **Причина:** `components/forum/frontend.php` экранирует `$message_bb` и `$message_html` через `$inDB->escape_string()` до передачи в `cms_model_forum::addPost()`. В `components/forum/model.php` при склейке двух сообщений (< 20 минут) вызывался повторный `escape_string()`, который внутри `core/classes/db.class.php` выполняет `stripcslashes()` и искажает слэши/переводы строк.
   - **Исправление:** в `components/forum/model.php` экранируются только ранее сохранённый текст `$last_post` и HTML-разделитель, без повторного прогона уже экранированных `$post['content']` и `$post['content_html']`.

3. **Предупреждения PHP 8.x при первом сообщении, пустых данных и активности пользователя**
   - `components/forum/model.php` (`addPost()`): добавлена проверка `if ($last_post)` перед обращением к `$last_post['pubdate']` и `$last_post['user_id']`.
   - `components/forum/model.php` (`getForums()`): инициализирован массив `$nested_forums = array();`.
   - `components/forum/frontend.php`: инициализированы `$is_forum_moder = false`, `$last_post = array('content' => '')`, `$thread = array()`, `$pagination = ''`; убраны подавления `@` при передаче `id` в шаблон; добавлены `'edittimes' => 0` и проверка результата `$model->addPost()`.
   - `components/forum/psearch.php` (`postPage::getPage()`): добавлена проверка `if ($post_num === false) { return 1; }`.

4. **Игнорирование настройки числа вложений (`fa_max`)**
   - **Причина:** в `templates/_default_/components/com_forum_add.tpl` в параметрах `MultiFile` дважды был указан ключ `max` (`max: ' {$cfg.fa_max}'` и `max:3`), из-за чего всегда действовало ограничение `3`.
   - **Исправление:** удалён лишний дубликат `max:3` и лишние пробелы в значениях `max`/`accept`.

### 2. Исправления роутеров (`[a-zA-z]` → `[a-zA-Z]`)
В 10 маршрутах диапазоны имён пользователей содержали опечатку `A-z` (захватывает символы `[`, `\`, `]`, `^`, `_`, `` ` ``). Исправлено на `A-Z` в:
- `components/forum/router.php` (1 место);
- `components/board/router.php` (2 места);
- `components/comments/router.php` (2 места);
- `components/users/router.php` (5 мест).

### 3. Совместимость BBCode и Smarty с PHP 8.2–8.4
- `includes/bbcode/bbcode.lib.php`:
  - `code_2html()`: безопасное чтение `$_LANG['CODE']` и содержимого блока `$elem['val']` (устранены предупреждения на пустом `[code][/code]` и при отсутствии ключа `CODE`);
  - `url_2html()`: добавлена проверка `HTTP_HOST` перед вызовом `strstr()` (устранён `Deprecated: Passing null to parameter #2`).
- `includes/smarty/libs/plugins/modifier.escape.php`: заменён устаревший в PHP 8.2+ `mb_convert_encoding(..., 'HTML-ENTITIES', ...)` на `mb_encode_numericentity(...)`.
- `includes/smarty/libs/plugins/modifiercompiler.unescape.php`: заменён `mb_convert_encoding(..., 'HTML-ENTITIES')` на `html_entity_decode(..., ENT_QUOTES | ENT_HTML5, ...)`.

### 4. Релизная гигиена
- В `.gitattributes` добавлены правила `export-ignore` для служебных файлов репозитория (`/.gitattributes`, `/.gitignore`, `/.github`, `/CHANGELOG.md`, `/README.md`, `/docs`, `/tests`, `/includes/myphp/test.php`).
- В `README.md` и `readme.txt` обновлены версия (`1.0.1`) и дата (`2026-12-31`).

---

## Что остаётся проверить и на будущее

- **Живой прогон с MySQL/MariaDB в браузере:** на локальном компьютере не установлен сервер MySQL/MariaDB, поэтому установка и отправка сообщений через браузер в этой среде не прогонялись. Рекомендуется проверить вживую на тестовом стенде с MySQL/MariaDB (включая быстрый ответ, склейку двух ответов подряд < 20 минут и загрузку вложений).
- **CSRF в `components/forum/vote.php`:** в голосовании за сообщения форума сейчас отсутствует проверка CSRF-токена (отдельная задача на усиление безопасности с синхронным обновлением `components/forum/js/common.js`).
