# AI To-Do

> **Vibe coding ready.** Проект собран с прицелом на комфортный флоу разработки и эстетичный UI.

Современное приложение-список задач на Laravel 12 и Inertia.js с интерфейсом в стиле iOS. Позволяет создавать заметки, переключать статусы («Выполнено», «Отложено»), редактировать карточки и сортировать их простым перетаскиванием — всё в духе vibe coding.

## Возможности

- Добавление, редактирование и удаление задач.
- Переключение статусов: текущая, выполненная, отложенная.
- Быстрое завершение или откладывание из карточки задачи.
- Drag-and-drop сортировка с сохранением порядка.
- Модальное окно для редактирования и чистый UI в стиле iOS.
- Тестовое покрытие основных сценариев управления задачами.

## Технологический стек

- **Backend:** Laravel 12 (PHP 8.2)
- **Frontend:** Inertia.js v2, Vue 3, Tailwind CSS v4
- **Инфраструктура:** Vite, Laravel Wayfinder, Pest, Laravel Pint

## Быстрый старт

```bash
git clone <repository-url>
cd ai-todo
cp .env.example .env
composer install
npm install
```

1. Настройте `.env` (укажите параметры БД, очередей и т.д.).
2. Создайте файл SQLite (если выбрана SQLite):
   ```bash
   touch database/database.sqlite
   ```
3. Примените миграции:
   ```bash
   php artisan migrate
   ```

## Запуск приложения

В отдельных терминалах (или используйте `npm run dev` с `php artisan serve`):

```bash
php artisan serve
npm run dev
```

Приложение будет доступно по адресу `http://localhost:8000`.

## Тестирование

```bash
php artisan test
# либо выборочно
php artisan test --filter=TaskManagementTest
```

## Стиль кода и линтеры

- PHP: `vendor/bin/pint --dirty`
- JavaScript/TypeScript/Vue: `npm run lint`
- Форматирование ресурсов: `npm run format`

## Структура

- `app/Http/Controllers/TaskController.php` — REST-контроллер задач.
- `app/Http/Requests/*TaskRequest.php` — валидация для CRUD и сортировки.
- `app/Models/Task.php` — модель с наборами статусов и скоупом сортировки.
- `resources/js/pages/Tasks/Index.vue` — основная страница Inertia (UI, drag-and-drop).
- `tests/Feature/TaskManagementTest.php` — ключевые feature-тесты.

## Полезные команды

```bash
# генерация типобезопасных маршрутов Wayfinder
php artisan wayfinder:generate

# запуск вручную тестового набора
php artisan test --filter=TaskManagementTest
```

---

Готово к использованию и дальнейшему расширению — остаётся добавить аутентификацию, напоминания или интеграцию с календарём по вкусу. Удачной разработки и побольше vibe coding!

