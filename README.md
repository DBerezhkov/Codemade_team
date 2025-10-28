# Balance Management System

Система управления балансами пользователей на Laravel 10 + PostgreSQL + Docker.

## Описание

REST API для управления балансами пользователей с поддержкой:
- Пополнение баланса
- Списание средств
- Перевод между пользователями
- Проверка баланса
- Защита от отрицательного баланса
- Транзакции БД для целостности данных
- Блокировки для защиты от race conditions

## Технологии

- **PHP:** 8.2+
- **Laravel:** 10.x
- **База данных:** PostgreSQL 15
- **Контейнеризация:** Docker + Docker Compose
- **Веб-сервер:** Nginx
- **Тестирование:** PHPUnit

---

## Быстрый старт

### Шаг 1: Убедитесь что Docker запущен

```powershell
# Проверьте что Docker Desktop запущен
docker --version
```

### Шаг 2: Запустите проект

```powershell
# Соберите и запустите контейнеры
docker-compose up -d --build

# Установите зависимости
docker-compose exec app composer install

# Создайте .env файл
docker-compose exec app cp .env.example .env

# Сгенерируйте ключ приложения
docker-compose exec app php artisan key:generate

# Запустите миграции
docker-compose exec app php artisan migrate --seed
```

### Шаг 3: Откройте в браузере

```
http://localhost:8080
```

Вы увидите веб-интерфейс для работы с API.

---

## API Endpoints

### База URL: `http://localhost:8080/api`

### 1. Пополнение баланса

**POST** `/api/deposit`

```json
{
  "user_id": 1,
  "amount": 5000.00,
  "comment": "Зарплата за октябрь"
}
```

**Ответ (200):**
```json
{
  "success": true,
  "message": "Средства успешно зачислены",
  "data": {
    "user_id": 1,
    "balance": 5000.00,
    "transaction_id": 1,
    "type": "deposit",
    "amount": 5000.00
  }
}
```

---

### 2. Списание средств

**POST** `/api/withdraw`

```json
{
  "user_id": 1,
  "amount": 1500.00,
  "comment": "Оплата аренды"
}
```

**Ответ (200):**
```json
{
  "success": true,
  "message": "Средства успешно списаны",
  "data": {
    "user_id": 1,
    "balance": 3500.00,
    "transaction_id": 2,
    "type": "withdraw",
    "amount": 1500.00
  }
}
```

**Ошибка (409):**
```json
{
  "success": false,
  "message": "Недостаточно средств на балансе"
}
```

---

### 3. Перевод между пользователями

**POST** `/api/transfer`

```json
{
  "from_user_id": 1,
  "to_user_id": 2,
  "amount": 1000.00,
  "comment": "Возврат долга"
}
```

**Ответ (200):**
```json
{
  "success": true,
  "message": "Перевод успешно выполнен",
  "data": {
    "from_user_id": 1,
    "to_user_id": 2,
    "amount": 1000.00,
    "from_balance": 2500.00,
    "to_balance": 1000.00,
    "transaction_id": 3
  }
}
```

---

### 4. Получение баланса

**GET** `/api/balance/{user_id}`

Пример: `GET /api/balance/1`

**Ответ (200):**
```json
{
  "success": true,
  "data": {
    "user_id": 1,
    "balance": 2500.00
  }
}
```

**Ошибка (404):**
```json
{
  "success": false,
  "message": "Пользователь не найден"
}
```

---

## Тестирование

### Запуск тестов

```powershell
docker-compose exec app php artisan test
```

### Тестовые пользователи

После `php artisan migrate --seed` создаются 3 пользователя:
- **User 1** - Алексей Петров
- **User 2** - Мария Иванова
- **User 3** - Дмитрий Сидоров

Все с начальным балансом **0.00**

---

## Postman коллекция

### Импорт коллекции

1. Откройте Postman
2. Нажмите **Import**
3. Выберите файл: `POSTMAN_COLLECTION.json`
4. Готово

### Запросы в коллекции

```
Balance Management API
├── Deposit (Пополнение)
├── Withdraw (Списание)
├── Transfer (Перевод)
├── Get Balance (Баланс)
└── Health Check
```

### Пример полного сценария

**1. Пополните пользователя 1:**
```
POST /api/deposit
{
  "user_id": 1,
  "amount": 10000,
  "comment": "Начальное пополнение"
}
→ Баланс: 10000
```

**2. Пополните пользователя 2:**
```
POST /api/deposit
{
  "user_id": 2,
  "amount": 5000,
  "comment": "Начальное пополнение"
}
→ Баланс: 5000
```

**3. Спишите у пользователя 1:**
```
POST /api/withdraw
{
  "user_id": 1,
  "amount": 3000,
  "comment": "Покупка"
}
→ Баланс: 7000
```

**4. Переведите от 1 к 2:**
```
POST /api/transfer
{
  "from_user_id": 1,
  "to_user_id": 2,
  "amount": 2000,
  "comment": "Перевод"
}
→ Баланс 1: 5000
→ Баланс 2: 7000
```

**5. Проверьте балансы:**
```
GET /api/balance/1  → 5000.00
GET /api/balance/2  → 7000.00
```

---

## Веб-интерфейс (Demo)

Откройте: `http://localhost:8080`

Интерфейс содержит формы для:
- Пополнения баланса
- Списания средств
- Перевода между пользователями
- Проверки баланса

Все операции выполняются через API с отображением результата в реальном времени.

---

## Команды управления

### Просмотр логов

```powershell
# Все логи
docker-compose logs -f

# Только приложение
docker-compose logs -f app

# Laravel логи
docker-compose exec app tail -f storage/logs/laravel.log
```

### Остановка/запуск

```powershell
# Остановить
docker-compose stop

# Запустить
docker-compose start

# Перезапустить
docker-compose restart

# Остановить и удалить контейнеры
docker-compose down

# Остановить и удалить всё (включая volumes)
docker-compose down -v
```

### Работа с базой данных

```powershell
# Подключиться к PostgreSQL
docker-compose exec db psql -U balance_user -d balance_db

# Сброс и пересоздание БД
docker-compose exec app php artisan migrate:fresh --seed

# Просмотр миграций
docker-compose exec app php artisan migrate:status
```

### Очистка кеша

```powershell
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan config:clear
docker-compose exec app php artisan view:clear
```

---

## Структура проекта

```
balance-management/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── BalanceController.php    # API контроллер
│   │   └── Requests/                    # Валидация запросов
│   ├── Models/                          # Eloquent модели
│   │   ├── User.php
│   │   ├── Balance.php
│   │   └── Transaction.php
│   └── Services/
│       └── BalanceService.php           # Бизнес-логика
├── database/
│   └── migrations/                       # Миграции БД
├── routes/
│   ├── api.php                          # API маршруты
│   └── web.php                          # Web маршруты
├── public/
│   └── demo.html                        # Веб-интерфейс
├── tests/
│   └── Feature/
│       └── BalanceTest.php              # Функциональные тесты
├── docker/
│   └── nginx/
│       └── default.conf                 # Конфигурация Nginx
├── docker-compose.yml                    # Docker Compose конфигурация
├── Dockerfile                           # PHP-FPM образ
└── README.md                            # Эта документация
```

---

## Конфигурация

### Порты

- **8080** - Nginx (HTTP)
- **5432** - PostgreSQL (внутри Docker сети)

### Переменные окружения (.env)

```env
APP_NAME="Balance Management"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8080

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=balance_db
DB_USERNAME=balance_user
DB_PASSWORD=balance_password
```

---

## Решение проблем

### Порт 8080 занят

```powershell
# Измените порт в docker-compose.yml
# Найдите строку "8080:80" и замените на "8081:80"
```

### Ошибка подключения к БД

```powershell
# Пересоздайте контейнеры
docker-compose down -v
docker-compose up -d --build
docker-compose exec app php artisan migrate --seed
```

### API возвращает HTML вместо JSON

```powershell
# Очистите кеш
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan config:clear
docker-compose restart
```

### Контейнеры не запускаются

```powershell
# Проверьте Docker Desktop запущен
docker --version

# Проверьте логи
docker-compose logs

# Пересоберите образы
docker-compose build --no-cache
docker-compose up -d
```

---

## Особенности реализации

### Транзакции БД

Все операции выполняются в транзакциях для обеспечения целостности данных:

```php
DB::transaction(function () {
    // Операции с балансом
});
```

### Защита от Race Conditions

Используется `lockForUpdate()` для блокировки записей:

```php
$balance = Balance::where('user_id', $userId)
    ->lockForUpdate()
    ->first();
```

### Валидация

Все входные данные валидируются через Form Requests:
- Проверка типов данных
- Минимальные/максимальные значения
- Пользовательские правила (например, запрет перевода самому себе)

### HTTP коды ответа

- **200** - Успешная операция
- **404** - Пользователь не найден
- **409** - Недостаточно средств
- **422** - Ошибка валидации

---

## Примечания

- **Конкурентность:** Система защищена от race conditions через блокировки БД
- **Транзакции:** Все операции атомарны - либо выполняются полностью, либо откатываются
- **Логирование:** Все транзакции записываются в таблицу `transactions`
- **Отрицательный баланс:** Невозможен благодаря проверкам и блокировкам

---

## Тестирование в PowerShell (без Postman)

### Пополнение

```powershell
$body = @{
    user_id = 1
    amount = 10000
    comment = "Тест"
} | ConvertTo-Json

Invoke-WebRequest -Uri "http://localhost:8080/api/deposit" `
    -Method POST `
    -ContentType "application/json" `
    -Body $body
```

### Списание

```powershell
$body = @{
    user_id = 1
    amount = 3000
    comment = "Тест"
} | ConvertTo-Json

Invoke-WebRequest -Uri "http://localhost:8080/api/withdraw" `
    -Method POST `
    -ContentType "application/json" `
    -Body $body
```

### Перевод

```powershell
$body = @{
    from_user_id = 1
    to_user_id = 2
    amount = 2000
    comment = "Тест"
} | ConvertTo-Json

Invoke-WebRequest -Uri "http://localhost:8080/api/transfer" `
    -Method POST `
    -ContentType "application/json" `
    -Body $body
```

### Проверка баланса

```powershell
Invoke-WebRequest -Uri "http://localhost:8080/api/balance/1"
```

---

## Запуск с нуля (полная последовательность)

```powershell
# 1. Запустите Docker Desktop

# 2. Соберите контейнеры
docker-compose up -d --build

# 3. Установите зависимости
docker-compose exec app composer install

# 4. Создайте .env файл (если нет)
docker-compose exec app cp .env.example .env

# 5. Сгенерируйте ключ
docker-compose exec app php artisan key:generate

# 6. Создайте таблицы и тестовых пользователей
docker-compose exec app php artisan migrate --seed

# 7. Откройте браузер
# http://localhost:8080

# 8. Импортируйте коллекцию в Postman
# Файл: POSTMAN_COLLECTION.json
```

---

## Контакты

Если возникли вопросы - проверьте:
1. Docker Desktop запущен
2. Контейнеры работают: `docker-compose ps`
3. Логи: `docker-compose logs -f`

---

## Готово

Система готова к использованию.

- Веб-интерфейс: http://localhost:8080
- API: http://localhost:8080/api
- База данных: PostgreSQL на порту 5432 (внутри Docker)

Для тестирования используйте:
- Браузер (веб-интерфейс)
- Postman (импортируйте POSTMAN_COLLECTION.json)
- PowerShell (примеры выше)
