# PC Monitoring System

Система мониторинга компьютеров для компьютерных клубов и залов.
Тёмная cyberpunk-тема, realtime-данные, управление ПК (выключение/перезагрузка/скриншот/RDP).

## Структура проекта

```
monitor/
├── index.php                # Точка входа, маршрутизация
├── .htaccess                # Rewrite rules
├── config/
│   └── config.php           # БД, API-ключ, часовой пояс
├── core/
│   ├── Controller.php       # Базовый контроллер
│   ├── Database.php         # PDO-подключение
│   ├── Model.php            # Базовая модель
│   ├── controllers/
│   │   ├── ApiController.php        # REST API: регистрация, данные, команды
│   │   ├── AuthController.php       # Логин/логаут
│   │   ├── AdminController.php      # Админ: дашборд, ПК, залы, пользователи
│   │   ├── EngineerController.php   # Инженер: дашборд, просмотр ПК
│   │   ├── OperatorController.php   # Оператор: дашборд, просмотр ПК
│   │   └── NotificationsController.php
│   ├── models/
│   │   ├── Computer.php
│   │   ├── Hall.php
│   │   ├── SystemData.php
│   │   └── User.php
│   └── views/
│       ├── layouts/main.php         # Шаблон: сайдбар, шапка, уведомления
│       ├── auth/login.php
│       ├── admin/                   # dashboard, computers, halls, users, view
│       ├── engineer/                # dashboard, view
│       ├── operator/                # dashboard, view
│       ├── components/computer_card.php
│       └── notifications.php
├── public/
│   ├── css/white-minimal.css        # Все стили (тёмная тема)
│   └── js/
│       ├── api.js                   # API-клиент
│       └── notifications.js         # Поллинг уведомлений, тосты, скриншоты
├── db/
│   └── pc_monitoring.sql            # Дамп БД (схема + тестовые пользователи)
└── agent-nodejs/                    # Агент для ПК
    ├── agent.js                     # Сбор метрик, отправка, очередь, команды
    ├── config.json.example          # Шаблон конфигурации
    ├── package.json
    ├── RUN.bat                      # Запуск агента (ручной)
    ├── RUN-AS-ADMIN.bat             # Запуск от администратора
    ├── install-autostart.bat        # Автозапуск через Task Scheduler
    ├── remove-autostart.bat         # Удаление из автозапуска
    ├── start-agent-hidden.vbs       # Фоновый запуск без окна
    ├── enable-rdp-admin.bat         # Включение RDP (нужны права админа)
    └── check-rdp.bat                # Проверка статуса RDP
```

## Установка сервера

1. Скопируйте проект в `OSPanel/domains/monitor/`
2. Импортируйте `db/pc_monitoring.sql` через phpMyAdmin
3. Проверьте `config/config.php` — параметры БД и API-ключ
4. Откройте `http://monitor/` (или `http://localhost/monitor/`)

### Тестовые учётные записи

| Логин   | Пароль  | Роль     |
|---------|---------|----------|
| admin   | 123456  | Админ    |
| engineer| 123456  | Инженер  |
| operator| 123456  | Оператор |

## Установка агента на ПК

1. Скопируйте папку `agent-nodejs/` на целевой компьютер
2. Установите Node.js 14+ (если нет)
3. Откройте `config.json.example`, укажите `server_url` и сохраните как `config.json`
4. Выполните `npm install`
5. Запустите `RUN.bat` (или `RUN-AS-ADMIN.bat` для RDP)

### Автозапуск

```bat
install-autostart.bat    :: Добавить в автозапуск Windows (Task Scheduler)
remove-autostart.bat     :: Убрать из автозапуска
```

### Конфигурация агента

```json
{
  "server_url": "http://192.168.0.100:81/monitor/api",
  "extra_server_urls": [],
  "hall_id": 1,
  "hall_name": "Общий зал",
  "update_interval": 10,
  "auto_register": true,
  "register_name_mode": "hostname",
  "rdp": { "enabled": true, "auto_enable": true, "port": 3389 }
}
```

- `register_name_mode`: `hostname` (имя Windows), `sequential` (ПК-01, ПК-02…), `client` (из поля `name`)
- `extra_server_urls`: запасные адреса API для отказоустойчивости
- `update_interval`: 5–300 секунд

## Роли

| Роль      | Доступ                                                        |
|-----------|---------------------------------------------------------------|
| Админ     | Дашборд, ПК (CRUD), залы, пользователи, команды, уведомления  |
| Инженер   | Дашборд, просмотр ПК, команды, уведомления                    |
| Оператор  | Дашборд, просмотр ПК, уведомления                             |

## Что мониторится

- **CPU:** загрузка, температура, модель, ядра
- **RAM:** использование, тип, частота
- **Диск:** занято/всего, тип (SSD/HDD)
- **GPU:** модель, загрузка, температура, память
- **Сеть:** IP-адрес, скорость
- **Система:** ОС, материнская плата, uptime, процессы
- **RDP:** статус, порт

## API endpoints

| Метод | URL                              | Назначение                    |
|-------|----------------------------------|-------------------------------|
| POST  | /api/register                    | Регистрация ПК                |
| POST  | /api/update-status               | Отправка метрик               |
| GET   | /api/computer/{id}               | Данные ПК                     |
| GET   | /api/history/{id}                | История метрик                |
| GET   | /api/halls                       | Залы с компьютерами           |
| GET   | /api/stats                       | Сводная статистика            |
| GET   | /api/health                      | Проверка сервера              |
| GET   | /api/ops                         | Operational health            |
| GET   | /api/commands/{computer_id}      | Команды для ПК                |
| POST  | /api/commands/{id}/complete      | Результат выполнения команды  |
| GET   | /api/notifications               | Уведомления                   |
| POST  | /api/notifications/read          | Отметить прочитанным          |
| GET   | /api/screenshots/{computer_id}   | Скриншот экрана               |

Все запросы требуют заголовок `X-API-Key: pc-monitoring-secret-key-2024`.

## Команды ПК

- `shutdown` — выключение
- `reboot` — перезагрузка
- `enable-rdp` — включить RDP

## Уведомления

- Иконка колокольчика в шапке с бейджем непрочитанных (поллинг каждые 8 сек)
- Страница `/notifications` — полный список с фильтрами по ПК и типу
- Типы: `cpu_high`, `ram_high`, `disk_low`, `screenshot`

## Troubleshooting

### Агент не подключается
1. Проверьте `config.json` → `server_url`
2. Откройте `http://monitor/index.php?url=api/health` в браузере
3. Проверьте лог `agent-nodejs/agent.log`
4. Убедитесь, что порт 81 открыт в брандмауэре

### Данные не отображаются
1. Проверьте `http://monitor/index.php?url=api/ops`
2. Если `stale_agents > 0` — проверьте сеть и очередь `queue.jsonl`
3. Сверьте время на клиенте и сервере (NTP)

### RDP не включается
1. Запустите `enable-rdp-admin.bat` от администратора
2. Проверьте `check-rdp.bat`
3. Запустите агент через `RUN-AS-ADMIN.bat`

## Требования

**Сервер:** PHP 7.4+, MySQL 5.7+, Apache/Nginx (mod_rewrite)
**Клиент:** Windows 7/10/11, Node.js 14+
