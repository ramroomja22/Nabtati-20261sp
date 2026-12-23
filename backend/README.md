# Nabtati API

REST API for **Nabtati**, a multi-nursery plant marketplace and plant care app.
Built with Laravel 13 and MySQL, consumed by the React Native (Expo) mobile app.

## Features

- **Accounts:** register, login, profile, change password (Laravel Sanctum tokens)
- **Roles:** customer, nursery manager, admin
- **Admin:** activate or deactivate users and nurseries, manage the plant and soil encyclopedia with images, manage the assistant knowledge base
- **Nursery manager:** store info and settings, categories, products with images, stock
- **Encyclopedia:** plant and soil types with care information, images and the nurseries that sell them
- **Plant suggestions:** plants ranked by light, space and care level
- **Browsing:** nurseries sorted by distance, products with filters and sorting (plants, seeds, soil)
- **Orders:** checkout split into one order per nursery, delivery fee by distance, arrangement service
- **Payments:** upload transfer proof, manager confirms or asks for a new proof, stock deducted on confirmation
- **Order flow:** preparing, out for delivery or ready for pickup, completed, reject, cancel with restock
- **Reports:** sales summary for each nursery
- **Special requests:** event arrangement, garden landscaping and planting assistance with quotations, payment and scheduling
- **Garden:** personal plants, care reminders, care history and a daily reminder notification
- **Smart assistant:** conversations answered from the knowledge base and encyclopedia, or by the Nabtati AI service
- **Plant health:** initial assessment of a plant image by the Nabtati AI service
- **Notifications:** in-app notifications sent through queued listeners

## Requirements

- PHP 8.3+ with `intl`, `pdo_mysql`, `fileinfo`
- Composer
- MySQL 8 or MariaDB 10.11

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Set these values in `.env`:

```env
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_DATABASE=nabtati_backend
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database

ADMIN_EMAIL=admin@nabtati.test
ADMIN_PASSWORD=change-me

ASSISTANT_DRIVER=knowledge_base
ASSISTANT_URL=http://127.0.0.1:5000/chat
PLANT_HEALTH_URL=http://127.0.0.1:5000/predict
```

Create the database `nabtati_backend`, then:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

The API runs on `http://127.0.0.1:8000/api/v1`. Check it with `GET /api/v1/ping`.

### Testing from a phone

The phone and the computer must be on the same network.

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Use the computer IP address instead of `127.0.0.1`, both in the app and in `APP_URL`, for example `http://192.168.1.6:8000`. Image links are built from `APP_URL`.

## Background work

Notifications are sent by queued listeners:

```bash
php artisan queue:work
```

Care reminder notifications are sent daily at 08:00:

```bash
php artisan schedule:work
```

Or run it manually:

```bash
php artisan care:send-reminders
```

## AI service

The assistant and the plant health assessment call the Nabtati AI service.

| Feature | Setting | Request | Response |
| --- | --- | --- | --- |
| Assistant | `ASSISTANT_URL` | JSON: `question`, `history`, `context` | `{"answer": "..."}` |
| Plant health | `PLANT_HEALTH_URL` | form-data file: `image` | `{"label": "...", "confidence": 0.87}` with optional `label_ar` and `advice` |

`ASSISTANT_DRIVER=knowledge_base` answers from the knowledge base and encyclopedia without the AI service. Set it to `external` when the AI service is running. If a service is unavailable, the API returns `503`.

## Demo data

The seeder fills the encyclopedia, knowledge base, four nurseries with products, a garden and a special request in the local environment. Password for all demo users: `password`.

| Role | Email |
| --- | --- |
| Admin | value of `ADMIN_EMAIL` |
| Customer | customer@nabtati.test |
| Manager, Al Yasmin nursery | manager1@nabtati.test |
| Manager, Al Rabee nursery | manager2@nabtati.test |
| Manager, Damascene Rose nursery | manager3@nabtati.test |
| Manager waiting for approval | manager4@nabtati.test |

Images are read from `database/seeders/images` (`plant-types`, `seeds`, `soil-types`, `products`).

## Tests

Tests use a separate database:

```sql
CREATE DATABASE nabtati_testing;
```

```bash
php artisan test
```

## API

All responses use the same JSON shape:

```json
{
  "success": true,
  "message": "OK",
  "data": {}
}
```

Errors return `success: false` with a message, and `errors` for validation (422).

Send `Accept: application/json` with every request. Protected endpoints also need:

```
Authorization: Bearer {token}
```

The full list of endpoints with examples is in `Nabtati.postman_collection.json`.

## Project structure

```
app/
  Console/Commands/  scheduled commands
  Enums/             fixed values (order status, product type, ...)
  Events/            order, payment and special request events
  Listeners/         queued notification listeners
  Http/
    Controllers/Api/V1/   Admin, Auth, Common, Customer, Manager, Public
    Requests/             validation and authorization
    Resources/            JSON output
    Middleware/           role and active account checks
  Models/
  Policies/          ownership rules
  Services/          business logic
  Support/           unified API responses
config/nabtati.php   AI service settings
```
