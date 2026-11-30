# Ops / прод (МосАгро)

Статус на **2026-11-30**. Секреты - только в `docs/credentials.local.md` (не в git).

Прод: https://mos-agro.ru · cutover DNS 2026-11-29 · чеклист: `docs/release-checklist.md`.

## Репозиторий и код

- GitHub: https://github.com/npl-garuda/mosagro (ветка `main`)
- Локальный корень: `/Users/npl/MOSAGRO`
- Движок в git: `laravel/` - полный Laravel (модели, Filament, migrations, views, public CSS/JS/images)
- Runtime на VPS: `/var/www/mosagro` (`.env`, `vendor`, кэши, `storage/app` uploads - только на сервере)
- Клон монорепо на VPS: `/opt/mosagro` (`git pull` для справки; webroot отдельно)
- **Актуальная тройка:** git `main` = локальный `laravel/` = `/var/www/mosagro` (без `.env` / `vendor` / uploads)
- Дизайн/вёрстка-эталон: `design_v3/`, `layout/` (не смешивать с runtime)
- `docs/credentials.local.md`, `.env`, бэкапы drawio - в `.gitignore`

### Снять движок с VPS в git

```bash
rsync -avz --delete \
  -e 'ssh -p 4222 -i ~/.ssh/id_ed25519 -o IdentitiesOnly=yes' \
  --exclude '.env' --exclude '.env.*' --exclude 'vendor/' --exclude 'node_modules/' \
  --exclude 'storage/logs/*' --exclude 'storage/framework/cache/data/' \
  --exclude 'storage/framework/sessions/*' --exclude 'storage/framework/views/*' \
  --exclude 'bootstrap/cache/*.php' --exclude 'public/storage' \
  --exclude 'storage/app/public/*' \
  root@87.242.65.116:/var/www/mosagro/ laravel/
```

### Деплой `laravel/` на прод

```bash
rsync -avz -e 'ssh -p 4222 -i ~/.ssh/id_ed25519 -o IdentitiesOnly=yes' \
  --exclude '.env' --exclude 'vendor/' --exclude 'node_modules/' \
  --exclude 'storage/logs/*' --exclude 'storage/framework/cache/data/' \
  --exclude 'storage/framework/sessions/*' --exclude 'storage/framework/views/*' \
  --exclude 'bootstrap/cache/*.php' --exclude 'public/storage' \
  laravel/ root@87.242.65.116:/var/www/mosagro/
ssh -p 4222 -i ~/.ssh/id_ed25519 -o IdentitiesOnly=yes root@87.242.65.116 \
  'cd /var/www/mosagro && php artisan migrate --force && php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache'
```

После смены `.env` на сервере всегда: `php artisan config:cache`.

Правило Cursor: после правок в `laravel/` сразу деплоить (см. `.cursor/rules/deploy-to-prod.mdc`).

### Git push

- Remote: `https://github.com/npl-garuda/mosagro.git` (через `gh` auth)

## VPS

| Параметр | Значение |
| --- | --- |
| IP | `87.242.65.116` |
| SSH | порт **4222**, только ключ |
| ОС | Ubuntu 26.04, ~1.5 ГБ RAM + swap 2 ГБ |
| UFW | allow `4222`, `80`, `443` |
| Стек | Nginx 1.28, PHP 8.5-FPM, MySQL 8.4 (127.0.0.1), Composer 2.9 |
| App | Laravel **13** + Filament **4** |
| Docroot | `/var/www/mosagro/public` |
| SSL | Let's Encrypt `/etc/letsencrypt/live/mos-agro.ru/` (до 2027-02-27) |
| Nginx site | `/etc/nginx/sites-enabled/mosagro` |

Каноникал: `mos-agro.ru`. `www` и HTTP → `301 https://mos-agro.ru`. Техдоступ по IP остаётся на `:80` без SSL.

Старый shared Masterhost после cutover не обслуживает домен; не трогать без отдельного решения о выводе из эксплуатации.

## Laravel `.env` (прод)

- `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=error`
- `APP_URL=https://mos-agro.ru`
- `SESSION_SECURE_COOKIE=true`
- `APP_LOCALE=ru`
- `QUEUE_CONNECTION=sync`
- `MAIL_SCHEME=smtps` + SMTP Mastermail `:465`
- `SESSION_DRIVER=database`
- `YANDEX_METRIKA_ID` - пока не задан (подключается в `partials/metrika`)

Права `.env`: `chown root:www-data` + `chmod 640`.

## Публичный сайт (актуально)

Маршруты: `/`, `/about`, `/catalog`, `/catalog/{category}`, `/catalog/{category}/{product}`, `/exclusive`, `/documents`, `/documents/{section}`, `/price`, `/price/thanks`, `/dealer`, `/dealer/thanks`, `/contacts`, `/privacy`, `/consent`, `/requisites`.

Редиректы 301 на `/price`: `/cart`, `/checkout`, `/login`, `/cabinet`.

### Каталог и карточка

- Категории и товары из админки; фильтры-чипы + живой поиск по названию
- Несколько фото товара (`product_images`); первое = основное; на карточке слайдер + миниатюры
- Бейджи «Новинка» / «Эксклюзив» / «Новый дизайн» от флагов `is_new` / `is_exclusive` / `is_new_design`
- `/exclusive` - товары с **основной** категорией `floora`; кнопка «Смотреть в каталоге» → `/catalog/floora`

### Формы

- `/price` и `/dealer`: одинаковые поля; обязателен телефон; throttle `5,1`
- Сохранение в `leads` (`price_request` / `dealer_request`, статус `new`) + письмо активным `lead_recipients`
- `/price/thanks` и `/dealer/thanks` открываются **только** после успешной отправки (flash `form_thanks`); прямой заход → редирект на форму
- Галочки ПДн на форме нет; ссылки на `/privacy` и `/consent` в футере

### Legal / реквизиты

- Тексты политики и согласия из документов заказчика (исходники в `docs/*.docx`)
- Реквизиты + кнопка скачивания xls: `/files/kartochka-klienta-mosagro-vtb.xls` (без телефонов)

### Медиа

- `php artisan storage:link` → `/storage/...`
- Товары: `products/`; документы: `documents/`; партнёры: `partners/`; публичные файлы сайта: `public/files/`, `public/images/`
- Логотип витрины: `public/images/logo.png` (цветной и в шапке, и в подвале; desktop шапка - высота 72px на всю полосу меню)

## Админка Filament

- URL: `/admin` (noindex)
- CRUD: бренды, категории, товары (+ категории/primary, галерея, флаги, seo_*), фасовки, разделы/документы, партнёры, заявки, получатели, администраторы
- Заявки: список RU, сортировка `created_at desc`; статусы вручную: Новая / В работе / Закрыта; создание из админки выключено
- Партнёры: активные с лого → полоса «Наши партнеры» на витрине (слайдер)
- Виджет «Заявки сегодня» - счётчик с 00:00 Europe/Moscow
- Доступ: `canAccessPanel()` = `true` для любой учётки из `users` (Система → Администраторы)
- Основной логин: `admin@mos-agro.ru` (пароль в credentials)

## Безопасность

Сделано на проде (2026-11-29…30):
- HTTPS + `SESSION_SECURE_COOKIE=true`
- `APP_DEBUG=false`, throttle форм, `.env` 640, `FilamentUser`
- storage без исполнения PHP; SSH только ключ; UFW 4222+80+443; MySQL localhost
- `server_tokens off`; заголовки `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`
- fail2ban jail `sshd` (порт 4222)

**Ещё открыто:**
1. HSTS - после наблюдения 24–48 ч (см. `docs/release-checklist.md`)
2. `composer audit` / обновления по advisory - по графику
3. `expose_php=Off` в PHP-FPM
4. CAPTCHA на формах - по желанию
5. IP allowlist для `/admin` - решено не включать

## Почта

- SMTP: `smtp.mastermail.ru:465` SSL
- Отправка заявок проверена

## SEO

Рабочий документ: `docs/seo.md`. На движке: `/robots.txt`, `/sitemap.xml`, canonical/OG/JSON-LD, noindex admin/thanks, поля `seo_*` у товаров/категорий.

Cutover: чеклист в `docs/seo.md` + `docs/release-checklist.md`; nginx-образец `docs/nginx-cutover.example.conf`; 301 - `laravel/config/legacy_redirects.php`; Метрика - `YANDEX_METRIKA_ID` в `.env` (ожидает номер).

**Документы на сайте:** в разделе PDF группируются по полю «Препарат (товар)» у документа. После rsync: `chown -R www-data:www-data storage` (иначе падают загрузки Livewire).

## Что дальше

1. Наблюдение cutover → HSTS
2. Метрика + Вебмастер/GSC
3. Полный каталог от заказчика; контент Floora (фото, документы раздела)
4. SEO волна 4 - мониторинг
