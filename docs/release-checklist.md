# Release checklist - mos-agro.ru
Статус: cutover выполнен (2026-11-29), идёт наблюдение 24-48 часов
Последняя проверка: 2026-11-30 (UTC+3)
Текущее состояние DNS:
- `A` для `mos-agro.ru` и `www.mos-agro.ru` -> `87.242.65.116`
- конфликтующих `AAAA` нет
Решения:
- Канонический хост: `mos-agro.ru`
- `www.mos-agro.ru` - 301 на `https://mos-agro.ru`
- `noindex` оставить для `/admin`
- HSTS включить после 24-48 часов наблюдения
- IP allowlist для `/admin` не включать
- Пароль админа не менять
- Доступ в Filament: все учётки из `users` (`canAccessPanel()` = true)
## 1) Предполетная проверка
- [x] Проверить DNS A для `mos-agro.ru` и `www.mos-agro.ru`
- [x] Проверить, что SSH доступ к VPS стабильный
- [x] Снять бэкап текущего nginx-конфига и `.env`
- [x] Проверить текущий `APP_URL` и `SESSION_SECURE_COOKIE`
## 2) SSL сертификат (Let's Encrypt)
- [x] Выпустить сертификат для `mos-agro.ru` и `www.mos-agro.ru`
- [x] Проверить `certbot renew --dry-run`
- [x] Проверить пути сертификатов в nginx
## 3) Nginx конфигурация
- [x] Настроить `:80` для `mos-agro.ru` и `www.mos-agro.ru` -> `301 https://mos-agro.ru`
- [x] Настроить `:443` для `www.mos-agro.ru` -> `301 https://mos-agro.ru`
- [x] Настроить `:443` для `mos-agro.ru` -> Laravel (`/var/www/mosagro/public`)
- [x] Оставить техдоступ по IP
- [x] Включить `server_tokens off`
- [x] Проверить `nginx -t` и перезагрузить nginx
- [x] Открыть UFW `443/tcp`
## 4) Laravel под HTTPS
- [x] В `.env`: `APP_URL=https://mos-agro.ru`
- [x] В `.env`: `SESSION_SECURE_COOKIE=true`
- [x] Выполнить `php artisan optimize:clear`
- [x] Выполнить `php artisan config:cache`
- [x] Выполнить `php artisan route:cache`
- [x] Выполнить `php artisan view:cache`
## 5) Проверка индексации и админки
- [x] Публичные страницы индексируемы
- [x] `/admin` остается с `noindex`
- [x] `/admin/login` доступен и работает вход
- [x] Все администраторы из `users` могут войти в панель
## 6) Smoke перед DNS cutover
- [x] Проверить `/`, `/catalog`, карточку товара
- [x] Проверить отправку `/price` и `/dealer`
- [x] Проверить отсутствие mixed content на HTTPS
- [x] Проверить логи nginx/php на ошибки
## 7) DNS cutover (финальный шаг)
- [x] Переключить A записи `mos-agro.ru` и `www.mos-agro.ru` на VPS
- [x] Удалить `AAAA` записи (или выставить корректный IPv6 именно нашего VPS)
- [x] Дождаться распространения DNS
- [x] Проверить редиректы:
  - `http://mos-agro.ru` -> `https://mos-agro.ru`
  - `http://www.mos-agro.ru` -> `https://mos-agro.ru`
  - `https://www.mos-agro.ru` -> `https://mos-agro.ru`
## 8) Наблюдение 24-48 часов
- [ ] Мониторинг доступности и ошибок 4xx/5xx
- [ ] Мониторинг отправки форм и админки
- [ ] После стабилизации включить HSTS
## 9) Включение HSTS (после наблюдения)
- [ ] Добавить заголовок HSTS на HTTPS хост
- [ ] Начать с короткого `max-age` и повысить после проверки
- [ ] Финальная проверка на нескольких браузерах
## Фактически выполнено
- [x] Cutover DNS на VPS `87.242.65.116`
- [x] Установлен `certbot` и `python3-certbot-nginx`
- [x] Сертификат выпущен: `/etc/letsencrypt/live/mos-agro.ru/` (до 2027-02-27)
- [x] Включен HTTPS nginx-конфиг
- [x] Включен `server_tokens off`
- [x] Включены заголовки `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`
- [x] Установлен и включен `fail2ban` (jail `sshd`, порт `4222`)
- [x] Cookies на HTTPS идут с флагом `secure`
- [x] Партнёры с админки на витрине
- [x] `canAccessPanel()` пускает всех пользователей из `users` (не только `admin@mos-agro.ru`)
- [x] Логотип в подвале цветной (как в шапке; без CSS grayscale/invert)
- [x] Логотип в шапке на desktop увеличен до высоты меню (72px; mobile без изменений)
