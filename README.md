# Notification Service

Микросервис массовой рассылки SMS / Email уведомлений с приоритезацией трафика,
гарантией доставки и идемпотентностью входящих запросов.

## Запуск

```bash
cp .env.example .env
docker-compose up --build
```

После сборки:

 http://localhost:8080

Контейнер `app` при старте применяет миграции (`php artisan migrate --force`).

## Тесты

Тесты гоняют реальную цепочку (`DB → Job → Provider → Status → Webhook`) под Postgres и Redis в синхронной очереди (`QUEUE_CONNECTION=sync`):

```bash
docker-compose run --rm app php artisan migrate --env=testing --force
docker-compose run --rm app php artisan test
```

## Что я хотел бы доделать, если бы было больше времени

* Метрики.
* OpenAPI-схема.
