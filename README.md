# Image Upload API

Laravel API-проект с авторизацией (Sanctum) и закрытыми эндпоинтами для загрузки, просмотра списка, получения и удаления изображений.

## Стек

- PHP 8.5 / Laravel 13
- MariaDB 11
- Nginx
- Docker Compose

## Требования

- Docker
- Docker Compose

## Запуск проекта в Docker

1. Клонируйте репозиторий и перейдите в папку проекта:

```bash
git clone <url-репозитория>
cd image-upload-project
```

2. Создайте файл:

```bash
cp .env.example .env
```

3. При необходимости обновите `APP_URL` в `.env`:

```env
APP_URL=http://localhost:8083
```

4. Укажите `USER_ID` и `GROUP_ID` в `.env` (нужно, чтобы PHP-контейнер мог писать в `storage/` и `bootstrap/cache/`):

```bash
id -u
id -g
```

Вставьте полученные значения в `.env`:

```env
USER_ID=1000
GROUP_ID=1000
```

5. Поднимите контейнеры:

```bash
docker compose up -d --build
```

6. Установите PHP-зависимости:

```bash
docker compose exec php composer install
```

7. Сгенерируйте ключ приложения:

```bash
docker compose exec php php artisan key:generate
```

8. Выполните миграции:

```bash
docker compose exec php php artisan migrate
```

После запуска приложение доступно по адресу: [http://localhost:8083](http://localhost:8083)

## Полезные команды

Остановить контейнеры:

```bash
docker compose down
```

Посмотреть логи PHP-контейнера:

```bash
docker compose logs -f php
```

Очистить кэш Laravel:

```bash
docker compose exec php php artisan optimize:clear
```

## API эндпоинты

Все эндпоинты изображений защищены `auth:sanctum` (нужен Bearer token).

### Авторизация

- `POST /api/auth/register` — регистрация
- `POST /api/auth/login` — вход (возвращает token)
- `POST /api/auth/logout` — выход
- `GET /api/auth/me` — текущий пользователь

### Изображения

- `GET /api/images` — список своих изображений
- `POST /api/images` — загрузка изображения (`multipart/form-data`, поле `image`, только `png/jpeg`, максимум 5MB)
- `GET /api/images/{image}` — получить своё изображение
- `DELETE /api/images/{image}` — удалить своё изображение

Пример загрузки через `curl`:

```bash
curl -X POST http://localhost:8083/api/images \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>" \
  -F "image=@/path/to/photo.png"
```

## Тесты

Запуск всех тестов:

```bash
docker compose exec php php artisan test
```

Запуск тестов только для Image API:

```bash
docker compose exec php php artisan test --compact tests/Feature/ImageApiTest.php
```

Запуск одного теста:

```bash
docker compose exec php php artisan test --compact --filter=test_store_png
```

Тесты используют `sqlite` in-memory (настройка в `phpunit.xml`) и не затрагивают основную MySQL базу.
