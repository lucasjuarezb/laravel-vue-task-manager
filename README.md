# Task Manager

Aplicación full stack construida con Laravel 11 y Vue 3 para gestionar tareas con etiquetas, filtros, papelera y autenticación por token.

El proyecto está pensado como una base pequeña pero completa para practicar flujo real de backend + frontend con una estructura limpia y decisiones habituales en Laravel.

## Highlights

- API REST en Laravel 11
- autenticación con Sanctum
- validación con Form Requests
- autorización con Policies
- relaciones many-to-many entre tareas y etiquetas
- filtros con Query Scopes
- Soft Deletes + restauración
- API Resources + paginación
- tests de feature con Pest
- frontend Vue 3 con Axios y Vite

## Demo Local

Tras ejecutar `php artisan migrate:fresh --seed`, el proyecto crea un usuario demo:

- Email: `demo@example.com`
- Password: `password123`

## Tech Stack

### Backend

- PHP 8.2
- Laravel 11
- PostgreSQL
- Laravel Sanctum
- Pest

### Frontend

- Vue 3
- Axios
- Vite
- CSS custom sobre Tailwind base

## Qué Hace La App

- registro e inicio de sesión con token
- creación de tareas con etiquetas
- edición de tareas desde la UI
- filtrado por estado, texto, etiqueta y vencimiento cercano
- listado paginado
- papelera con restauración
- feedback visual y errores de validación por campo

## Estructura

La app está organizada en piezas separadas para mantener responsabilidades claras:

- [`routes/api.php`](/home/potas/repos/laravel-app/task-manager/routes/api.php): endpoints de la API
- [`app/Http/Controllers`](/home/potas/repos/laravel-app/task-manager/app/Http/Controllers): controladores
- [`app/Http/Requests`](/home/potas/repos/laravel-app/task-manager/app/Http/Requests): validación
- [`app/Policies`](/home/potas/repos/laravel-app/task-manager/app/Policies): autorización
- [`app/Models`](/home/potas/repos/laravel-app/task-manager/app/Models): dominio y scopes
- [`app/Http/Resources`](/home/potas/repos/laravel-app/task-manager/app/Http/Resources): transformación de respuestas JSON
- [`resources/js/App.vue`](/home/potas/repos/laravel-app/task-manager/resources/js/App.vue): interfaz principal Vue
- [`tests/Feature`](/home/potas/repos/laravel-app/task-manager/tests/Feature): cobertura principal del backend

## Arranque Del Proyecto

1. Instala dependencias:

```bash
composer install
npm install
```

2. Copia la configuración:

```bash
cp .env.example .env
php artisan key:generate
```

3. Revisa PostgreSQL en `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=task_manager
DB_USERNAME=task_user
DB_PASSWORD=task_pass
```

4. Prepara la base de datos:

```bash
php artisan config:clear
php artisan migrate:fresh --seed
```

5. Levanta backend y frontend:

Terminal 1:

```bash
php artisan serve
```

Terminal 2:

```bash
npm run dev
```

Abre `http://127.0.0.1:8000`.

## Scripts Útiles

```bash
php artisan test --parallel
npm run build
php artisan route:list --path=api
```

## API Principal

- `POST /api/register`
- `POST /api/login`
- `POST /api/logout`
- `GET /api/tasks`
- `GET /api/tasks/trashed`
- `POST /api/tasks`
- `PUT /api/tasks/{id}`
- `DELETE /api/tasks/{id}`
- `POST /api/tasks/{id}/restore`
- `GET /api/tags`
- `POST /api/tags`

## Estado Actual

Incluye:

- backend funcional
- frontend funcional
- seeders demo
- tests de backend
- edición de tareas
- filtros y paginación
- papelera con restauración

Pendiente si se quisiera ampliar:

- tests E2E
- componentes Vue más pequeños
- edición y borrado de etiquetas
- despliegue
