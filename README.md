# МосАгро - справочник проекта

Живой вход в проект: **текущее состояние**, где что лежит, куда смотреть по ops / SEO / контенту.  
Исторический план этапов и согласований: [`PLAN.md`](PLAN.md) (не обновлять как основной статус - ориентир здесь).

Обновлено: **2026-11-30** (лого в шапке desktop на всю высоту меню).

## Что это

B2B-сайт ООО «МосАгро»: витрина СЗР/удобрений оптом + админка Filament. Цен на сайте нет - заявки на прайс и дилерство.

| | |
| --- | --- |
| Прод | https://mos-agro.ru/ |
| Админка | https://mos-agro.ru/admin |
| Техдоступ по IP | http://87.242.65.116/ (HTTP, без SSL) |
| Git | https://github.com/npl-garuda/mosagro (`main`) |
| Стек | Laravel 13 + Filament 4, Nginx, PHP 8.5, MySQL 8.4 |

## Текущее состояние (кратко)

**Прод (DNS cutover 2026-11-29)**
- Канонический хост: `https://mos-agro.ru` (`www` и HTTP → 301 на apex HTTPS)
- SSL Let's Encrypt (до 2027-02-27), `APP_URL` / `SESSION_SECURE_COOKIE` настроены
- Security headers: `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`; `server_tokens off`; fail2ban (SSH :4222)
- Публичная витрина по `design_v3` / `layout` → Blade в `laravel/`
- Каталог, поиск, галерея фото, бейджи новинка / эксклюзив / новый дизайн
- `/exclusive` = товары с основной категорией `floora`
- Формы `/price` и `/dealer` (throttle, thanks только после отправки)
- Legal / реквизиты + скачивание карточки организации
- SEO волны 1–2: robots, sitemap, canonical/OG/JSON-LD, noindex admin, поля `seo_*` в админке
- Партнёры: CRUD в админке → полоса на витрине (слайдер)
- Админы: CRUD учёток (Система → Администраторы); в панель Filament пускаются все пользователи из `users`

**Открыто**
1. Наблюдение 24–48 ч после cutover → затем HSTS
2. `YANDEX_METRIKA_ID` в `.env` + цели на формы (волна 3)
3. Вебмастер / GSC: sitemap, главное зеркало
4. Полный каталог от заказчика (фото, тексты, документы) + seo по чеклисту
5. `expose_php=Off`, по желанию `composer audit` / CAPTCHA

Чеклист cutover: [`docs/release-checklist.md`](docs/release-checklist.md).

## Карта документов

| Документ | Зачем |
| --- | --- |
| [`docs/ops.md`](docs/ops.md) | VPS, деплой rsync, почта, безопасность, SEO ops |
| [`docs/release-checklist.md`](docs/release-checklist.md) | Cutover HTTPS/DNS и пост-релизное наблюдение |
| [`docs/credentials.local.md`](docs/credentials.local.md) | Секреты (SSH, `.env`, пароли) - **не в git** |
| [`docs/seo.md`](docs/seo.md) | SEO-аудит, ядро запросов, волны 1–4, чеклисты карточки и cutover |
| [`docs/nginx-cutover.example.conf`](docs/nginx-cutover.example.conf) | Образец nginx (сверка с боевым `/etc/nginx/sites-enabled/mosagro`) |
| [`docs/copy.md`](docs/copy.md) | Тексты витрины, SEO title/description черновик |
| [`docs/data-model.md`](docs/data-model.md) | Сущности БД, правила каталога / exclusive / заявок |
| [`docs/sitemap.md`](docs/sitemap.md) | Карта URL публички и админки |
| [`PLAN.md`](PLAN.md) | Исходный план этапов, зафиксированные продуктовые решения |
| [`docs/prototype-wireframes.drawio`](docs/prototype-wireframes.drawio) | Прототип wireframes |

Исходники юр. текстов / лого / карточка клиента - в `docs/*.docx`, `docs/logo.png`, xls (по мере наличия).

## Структура репозитория

```
laravel/          # runtime-движок (в git) ↔ VPS /var/www/mosagro
docs/             # справочники и секреты (credentials.local - gitignore)
design_v3/        # эталон макетов
layout/           # статическая вёрстка-эталон (не webroot)
PLAN.md           # исторический план
README.md         # этот файл
```

На VPS дополнительно: `/opt/mosagro` - клон монорепо (`git pull`); webroot приложения - `/var/www/mosagro`.

**Синхрон тройки:** `git main` ≈ локальный `laravel/` ≈ `/var/www/mosagro` (без `.env`, `vendor`, uploads). Команды деплоя/съёма - в [`docs/ops.md`](docs/ops.md). После rsync на VPS - права `storage/` на `www-data` (иначе падают загрузки PDF/фото в админке).

## Админка (Filament)

- Каталог: бренды, категории, товары (галерея, флаги, seo_*), фасовки
- Контент: разделы/документы, партнёры (на витрине)
- Заявки + получатели писем
- Система: администраторы (все записи `users` имеют доступ в панель)

Логин основного админа - в `docs/credentials.local.md`.

## SEO (срез)

- Прод: `/robots.txt`, `/sitemap.xml`, canonical, OG, Schema.org на `https://mos-agro.ru`
- Cutover: чеклист в `docs/seo.md` и `docs/release-checklist.md`; 301 - `laravel/config/legacy_redirects.php`; Метрика - `YANDEX_METRIKA_ID` в `.env` (пока не задан)

## Контакты продукта (публичные)

- Email: `sales@mos-agro.ru`
- Адрес на сайте: Москва, проезд Нансена, 1
- Телефонов компании на сайте нет (осознанно)

## Как обновлять этот README

При смене статуса (этап, URL, новый важный док) - править **сначала** блок «Текущее состояние» и таблицу документов. Детали деплоя и команд - только в `docs/ops.md`, не дублировать сюда длинными блоками.
