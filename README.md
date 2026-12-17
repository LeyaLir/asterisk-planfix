# asterisk-planfix

**Архив, 2018–2021.** Модуль интеграции IP-АТС Asterisk с CRM ПланФикс: набор сценариев AGI на PHP и небольшой веб-обработчик. Раньше распространялся ООО «Открытые автоматизированные системы» по платной лицензии, теперь открыт под MIT. Проверка лицензии из кода удалена.

## Что умеет

- Показывает в ПланФиксе входящие и исходящие звонки сотрудников: начало, ответ, завершение.
- Подставляет имя звонящего из адресной книги ПланФикса.
- Записывает разговоры, перекодирует их в MP3 и передаёт ссылку на запись в ПланФикс.
- Звонит из карточки ПланФикса через Asterisk Manager Interface (AMI).
- Приводит номера провайдера к международному формату (ITU-T) по простым правилам или регулярным выражениям.

## Состав

Файлы разложены по путям, куда их нужно установить:

| Путь | Назначение |
|---|---|
| `var/lib/asterisk/agi-bin/config.php` | настройки интеграции |
| `var/lib/asterisk/agi-bin/map.php` | правила преобразования номеров и сопоставление внутренних номеров сотрудникам |
| `var/lib/asterisk/agi-bin/planfix.php` | запросы к API телефонии ПланФикса |
| `var/lib/asterisk/agi-bin/contact.php` | имя абонента по номеру |
| `var/lib/asterisk/agi-bin/event.php` | события звонка: `in`/`out`, `start`/`answer`/`end` |
| `var/lib/asterisk/agi-bin/start_record.php`, `send_record.php` | запись разговора и отправка ссылки |
| `usr/local/bin/ast2mp3` | перекодирование записи в MP3 (lame) и отправка |
| `var/www/html/index.php` | приём команд от ПланФикса (исходящий звонок через AMI) |
| `etc/asterisk/*.conf` | шаблоны диалплана: простой (`extensions.conf`), для FreePBX (`extensions_custom.conf`, `isabeel.conf`) |
| `var/lib/asterisk/agi-bin/phpagi*.php` | библиотека phpagi 2.20 |

## Требования

- GNU/Linux, Asterisk 11 или новее;
- PHP 7 или 8 и веб-сервер (Apache 2.4 или nginx с php-fpm);
- `lame` для MP3;
- HTTPS-адрес, доступный ПланФиксу. Рекомендуется обратный прокси с сертификатом Let's Encrypt, по желанию fail2ban и ограничение доступа по странам.

## Установка

1. Скопируйте `usr` и `var` в корень файловой системы сервера.
2. Дополните диалплан по шаблону из `etc/asterisk/`.
3. Создайте пользователя AMI в `/etc/asterisk/manager.conf`:

   ```ini
   [pf]
   secret = ВашПароль
   read = system,call,reporting,config,agi,dtmf,cc,user,cdr,log
   write = system,reporting,command,agi,aoc,user,originate,call,message
   displayconnects = no
   allowmultiplelogin = yes
   ```

4. Заполните `config.php`:
   - `$user`, `$passwd` — пользователь AMI из п. 3;
   - `$context` — контекст диалплана, из которого начинается звонок из ПланФикса, например `from-internal`;
   - `$sipdomain` — SIP-домен по умолчанию, если нужен;
   - `$apitoken` — локальный токен, который ПланФикс передаёт АТС («Ключ авторизации АТС»). Сгенерировать: `head -c 32 /dev/urandom | sha256sum | cut -d" " -f1`;
   - `$planfixapi` — «Адрес для принятия запросов» из настроек интеграции ПланФикса;
   - `$planfixtoken` — «Ключ авторизации (token) ПланФикса»;
   - `$localurl` — «Адрес АТС», внешний HTTPS-адрес этого сервера.
5. Настройте `map.php`. В простом режиме ключ массива — число цифр в номере от провайдера, значение — добавляемый префикс; `8` меняется на `+7`, `00` и `810` — на `+`. В расширенном режиме правила задаются регулярными выражениями.
6. В ПланФиксе: «Управление аккаунтом → Интеграция с другими сервисами → Виртуальные АТС → API ПланФикс телефонии».

## Безопасность

`index.php` запускает звонки через AMI по запросу с токеном `$apitoken`. Используйте длинный случайный токен, отдавайте обработчик только по HTTPS и закройте к нему доступ всем, кроме адресов ПланФикса.

## English

**Archive (2018–2021).** PHP AGI scripts that integrate the Asterisk PBX with the PlanFix CRM: call events, caller name lookup, call recording to MP3 with links in PlanFix, click-to-call through AMI, and number normalisation. Formerly a commercial product of Open Automated Systems LLC; now MIT-licensed with the license check removed. See the Russian sections above for installation.

## Лицензия

MIT, см. [LICENSE](LICENSE). phpagi 2.20 (© Matthew Asham, David Eder и др.) — под GNU LGPL 2.1, как указано в заголовках файлов; для PHP 8 в нём заменено обращение к символам строки `$str{n}` на `$str[n]`.
