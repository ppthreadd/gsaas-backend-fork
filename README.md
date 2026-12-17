# GSAS Backend — Setup Guide

A Laravel-based backend for the Graduate School Application System (GSAS).

---

## Table of Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Option A: Docker Setup](#option-a-docker-setup)
- [Option B: Manual Setup (No Docker)](#option-b-manual-setup-no-docker)
  - [1. PostgreSQL](#1-postgresql)
  - [2. Redis](#2-redis)
  - [3. Meilisearch](#3-meilisearch)
  - [4. Mail (SMTP)](#4-mail-smtp)
  - [5. Environment Variables](#5-environment-variables)
  - [6. Migrations](#6-migrations)
  - [7. Post-Setup Commands](#7-post-setup-commands)

---

## Requirements

| Requirement | Version |
|---|---|
| PHP | 8.5+ |
| Composer | 2.x |
| PostgreSQL | 15+ |
| Redis | 7+ |
| Meilisearch | 1.x |
| Docker & Docker Compose | (for Option A only) |

---

## Installation

```bash
git clone <repository-url>
cd gsas-backend

composer install

cp .env.example .env
php artisan key:generate
```

---

## Option A: Docker Setup

This project uses **Laravel Sail** for Docker-based development. All services (PostgreSQL, Redis, Meilisearch) are included.

### 1. Start all services

```bash
./vendor/bin/sail up -d
```

### 2. Run migrations

```bash
./vendor/bin/sail artisan migrate
```

### 3. Optimize

```bash
./vendor/bin/sail artisan optimize
```

### 4. Configure Meilisearch

```bash
./vendor/bin/sail artisan app:update-meilisearch-settings
```

### 5. Import searchable records

```bash
./vendor/bin/sail artisan scout:import "App\Models\ApplicationInfo"
```

### 6. Start the queue worker

```bash
./vendor/bin/sail artisan queue:work --queue=emails
```

> **Tip:** You can alias `./vendor/bin/sail` to `sail` by adding `alias sail='./vendor/bin/sail'` to your shell profile.

---

## Option B: Manual Setup (No Docker)

### 1. PostgreSQL

Install PostgreSQL and create the database and user:

```sql
CREATE DATABASE gsas;
CREATE USER gsas_user WITH PASSWORD 'your_password';
GRANT ALL PRIVILEGES ON DATABASE gsas TO gsas_user;
```

Update your `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=gsas
DB_USERNAME=gsas_user
DB_PASSWORD=your_password
```

---

### 2. Redis

Install Redis and ensure it is running:

```bash
# Ubuntu/Debian
sudo apt install redis-server
sudo systemctl enable --now redis

# macOS
brew install redis
brew services start redis
```

Update your `.env`:

```env
CACHE_STORE=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

---

### 3. Meilisearch

Install and run Meilisearch:

```bash
curl -L https://install.meilisearch.com | sh
./meilisearch --master-key="masterKey"
```

Or via Docker (standalone, no Sail):

```bash
docker run -d \
  -p 7700:7700 \
  -e MEILI_MASTER_KEY="masterKey" \
  -v $(pwd)/meili_data:/meili_data \
  getmeili/meilisearch:latest
```

Update your `.env`:

```env
SCOUT_DRIVER=meilisearch
MEILISEARCH_HOST=http://127.0.0.1:7700
MEILISEARCH_KEY=masterKey
```

---

### 4. Mail (SMTP)

For local development, you can use [Mailpit](https://github.com/axllent/mailpit) or any SMTP provider.

**Mailpit (local):**

```bash
# macOS
brew install mailpit
brew services start mailpit

# Ubuntu/Debian
sudo apt install mailpit
sudo systemctl enable --now mailpit
```

```env
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS=gs email
MAIL_FROM_NAME="${APP_NAME}"
```

**Production SMTP (e.g. Gmail, Resend, Mailgun):**

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=your_smtp_username
MAIL_PASSWORD=your_smtp_password
MAIL_ENCRYPTION=smtps
MAIL_FROM_ADDRESS=up admissions email
MAIL_FROM_NAME="${APP_NAME}"
```

---

### 5. Environment Variables

Copy and fill in the full `.env`:

```env
APP_NAME=GSAS
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

# Database
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=gsas
DB_USERNAME=gsas_user
DB_PASSWORD=your_password

# Cache & Sessions
CACHE_STORE=redis
SESSION_DRIVER=database
QUEUE_CONNECTION=database

# Redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Mail
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_FROM_ADDRESS=gs admissions gmail
MAIL_FROM_NAME="${APP_NAME}"

# Meilisearch
SCOUT_DRIVER=meilisearch
MEILISEARCH_HOST=http://<localhost/host:7700
MEILISEARCH_KEY=masterKey

# Frontend
CLIENT_BASE_URL=http://localhost:3000
```

---

### 6. Migrations

```bash
php artisan migrate
```

To wipe and re-run with seeders:

```bash
php artisan migrate:fresh --seed
```

---

### 7. Post-Setup Commands

Run these once after every fresh install, or after wiping Meilisearch data.

#### Optimize (cache config, routes, views)

```bash
php artisan optimize
```

#### Configure Meilisearch filterable attributes

```bash
php artisan app:update-meilisearch-settings
```

This configures the `application_info` index with the following filterable attributes:
`current_status`, `term_id`, `program_code`, `college_name`, `program_level`, `is_psae_applicant`

#### Import searchable records into Meilisearch

```bash
php artisan scout:import "App\Models\ApplicationInfo"
```

#### Start the queue worker

```bash
php artisan queue:work --queue=emails
```

---

## Common Artisan Commands

| Command | Description |
|---|---|
| `php artisan optimize` | Cache config, routes, and views |
| `php artisan optimize:clear` | Clear all caches |
| `php artisan migrate` | Run pending migrations |
| `php artisan migrate:fresh --seed` | Wipe and re-migrate with seeders |
| `php artisan app:update-meilisearch-settings` | Configure Meilisearch index settings |
| `php artisan scout:import "App\Models\ApplicationInfo"` | Index all application records |
| `php artisan scout:flush "App\Models\ApplicationInfo"` | Remove all records from the index |
| `php artisan queue:work --queue=emails` | Start the email queue worker |
| `php artisan cache:clear` | Clear the application cache |
