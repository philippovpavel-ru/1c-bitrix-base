# Безопасность перед запуском: `academy.events`

Дата проверки: 09.12.2026  
Стенд: `http://localhost:8588`

## Что проверено в коде

- Все значения из БД и запроса, которые выводятся в HTML, проходят через `HtmlFilter::encode()`.
- Атрибуты HTML заключены в двойные кавычки.
- Значения из PHP в JS передаются через `data-*` (карточка мероприятия и список заявок).
- Форма настроек модуля выводит `bitrix_sessid_post()` и обрабатывается только при `check_bitrix_sessid()`.
- Для `register` и `cancel` включён фильтр `Csrf` и разрешён только `POST`.
- `MODE` в `registration.list` ограничен значениями `my` / `all`.
- Статус в отчёте ограничен списком допустимых статусов.
- Имена полей, сортировки и фильтры не берутся из запроса без проверки.
- Доступ к заявкам проверяется через `Academy\Events\Access`: владелец заявки или организатор.
- `MODE=all` и отчёт недоступны без прав организатора; выборка заявок в этом случае не выполняется.
- SQL-запросы с параметрами используют `SqlExpression` / ORM.

## Исправлено в рамках аудита

- `local/templates/events/components/bitrix/news.detail/event/template.php`:
  экранированы название свойства, `DISPLAY_VALUE`, `LIST_PAGE_URL` и заголовок страницы.
- `local/templates/events/components/bitrix/news.list/afisha/template.php`:
  экранированы `NAME`, `DETAIL_PAGE_URL` и `DISPLAY_VALUE`.
- `local/components/academy/event.host/templates/compact/template.php` и
  `local/modules/academy.events/install/components/academy/event.host/templates/compact/template.php`:
  исправлен незакрытый `</div>` (теперь `</span>`).
- `events/registration-test.php` закрыт проверкой прав администратора: страница оставлена для следующих уроков,
  но больше не выполняет запись заявок для обычных посетителей.

## Проактивный фильтр и сканер

- Проактивный фильтр включён: `OnBeforeProlog` → `CSecurityFilter`, XSS-детектор `CSecurityXSSDetect` активен.
- Сканер безопасности запущен, результаты сохранены.
- Статический анализ кода: **0 проблемных мест** (таблица `b_sec_xscan_results` пуста).
- Сканер выдал **11 HIGHT и 6 MIDDLE**. Все HIGHT-замечания относятся к окружению и настройкам стенда,
  а не к коду модуля: внешнее сканирование localhost, пароль БД, пароль администратора, уровень
  безопасности админ-группы, `debug`, права на файлы, устаревшие модули.

## Задачи к запуску

- [ ] Сменить пароль администратора `adminadmin` на сильный, включить двухэтапную авторизацию.
- [ ] Повысить уровень безопасности административной группы.
- [ ] Сменить пароль БД, добавить разный регистр, цифры и спецсимволы; обновить `.env_mysql`,
      `docker-compose.yml` и `/bitrix/.settings.php`.
- [ ] Выключить `exception_handling.debug` в `/bitrix/.settings.php`.
- [ ] Убрать права `777` с `/local`, `/local/components`, `/local/modules`.
- [ ] Обновить модули платформы (`main`, `iblock`, `sale`, `mail` и остальные из отчёта сканера).
- [ ] Включить капчу при восстановлении пароля, ограничение хостов и 2FA.
- [ ] PHP: `allow_url_fopen = Off`, `session.cookie_secure = On` (после перехода на HTTPS).
- [ ] Определить `BX_TEMPORARY_FILES_DIRECTORY` вне корня сайта.
- [ ] Выполнить внешнее сканирование на публичном домене (сейчас localhost в приватной сети).
- [x] Обработчик `OnBeforeMailSend` в `local/php_interface/init.php` переведён на запись
      в `BX_TEMPORARY_FILES_DIRECTORY` / `sys_get_temp_dir()`; старый `bitrix/modules/mail.log` удалён.
- [x] `events/registration-test.php` закрыт проверкой прав администратора.

## Как повторить проверку кода

```bash
grep -rn "<?=" events local --include="*.php" | grep -v "HtmlFilter::encode"
grep -rn "getQuery\|getPost\|_GET\|_POST\|_REQUEST" events local --include="*.php"
```

Сканер: `/bitrix/admin/security_scanner.php?lang=ru` (запуск от администратора).
