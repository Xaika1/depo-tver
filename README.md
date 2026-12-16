# ДЕПО-ТВЕРЬ.РФ

Сайт учебного центра «ДЕПО-ТВЕРЬ.РФ» (г. Тверь) на WordPress.

- `wp-content/themes/depo-tver` — дочерняя тема Hello Elementor
- `wp-content/plugins/depo-core` — типы записей, поля, настройки организации, формы заявок
- `wp-content/plugins/depo-sveden` — раздел «Сведения об образовательной организации» (`/sveden/`) с разметкой itemprop
- `wp-content/plugins/depo-cabinet` — личный кабинет слушателя (`/cabinet/`): регистрация и вход, заявки и статусы обучения, учебные материалы и документы, управление слушателями в админ-панели
- `docs` — техническая документация модулей
- `deploy` — конфигурация веб-сервера, редиректы, robots.txt
- `scripts` — локальный запуск в Docker и сборка архивов

## Локальный запуск

```bash
./scripts/install.sh
```

Сайт: http://localhost:8090, админ-панель: http://localhost:8090/wp-admin (admin / admin).
Личный кабинет: http://localhost:8090/cabinet/ (демо-слушатель student@example.com / student123).

Остановка: `./scripts/stop.sh`. Сборка архивов темы и плагинов: `./scripts/package.sh`.
