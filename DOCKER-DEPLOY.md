# Deploy Docker — FlashSuite Pro (ERP Express)

Setup ini menjalankan seluruh stack di Docker:

- **app** → Nginx + PHP-FPM 8.3 + Queue Worker
- **postgres** → PostgreSQL 16
- **queue** → `php artisan queue:work`

```
Internet / LAN
      │
      ▼
┌──────────────────────────── Docker host ─────────────────────────────┐
│                                                                      │
│  ┌──────────────── app container ────────────────┐                   │
│  │  nginx :80  →  php-fpm :9000                  │                   │
│  │  (port host ${APP_PORT} → 80)                 │                   │
│  └───────────────────────┬───────────────────────┘                   │
│                          │ postgres:5432                             │
│  ┌──────────────── queue container ──────────────┐                   │
│  │  php artisan queue:work                       │                   │
│  └───────────────────────────────────────────────┘                   │
│                          │                                           │
│  ┌───────────────────────▼───────────────────────┐                   │
│  │  postgres container (postgres:16-alpine)      │                   │
│  │  volume: erp-express_postgres_data            │                   │
│  └───────────────────────────────────────────────┘                   │
└──────────────────────────────────────────────────────────────────────┘
```

---

## 1. Prasyarat di server

- Docker Engine + Docker Compose v2 (`docker compose version`)
- Port yang dipakai (default `8080`) terbuka di firewall
- Tidak perlu PostgreSQL terinstall di host

---

## 2. Siapkan file `.env`

Dari direktori project:

```bash
cp .env.docker.example .env
```

Generate `APP_KEY`:

```bash
echo "base64:$(openssl rand -base64 32)"
```

Edit `.env` dan isi minimal:

```env
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:hasil-generate-di-atas
APP_URL=http://IP-ATAU-DOMAIN-SERVER:8080

APP_PORT=8080

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=trading_erp
DB_USERNAME=erp_user
DB_PASSWORD=password_kuat_anda
DB_SSLMODE=disable

# Port PostgreSQL di host (untuk DBeaver/pgAdmin), bind ke 127.0.0.1 saja
POSTGRES_HOST_PORT=5433

RUN_MIGRATIONS=true
```

> **Penting:** password yang mengandung `$` harus ditulis `$$`
> (contoh `p@$$word`), atau gunakan password alfanumerik.
> `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` dipakai container
> `postgres` saat inisialisasi database pertama kali.

> Jika nanti dipasang reverse proxy HTTPS (Nginx/Caddy/Traefik) di host,
> ubah `APP_URL=https://domain-anda.com` dan aktifkan
> `SESSION_SECURE_COOKIE=true`.

---

## 3. Build & jalankan

```bash
docker compose up -d --build
```

Cek status dan log:

```bash
docker compose ps
docker compose logs -f app
docker compose logs -f postgres
```

Urutan start otomatis:

1. container `postgres` start, healthcheck `pg_isready` harus lolos,
2. container `app` start, lalu entrypoint membuat `storage:link`,
   `config:cache`, `view:cache`, dan menjalankan migrasi,
3. container `queue` start setelah `app` healthy.

Akses aplikasi di:

```
http://IP-SERVER:8080
```

---

## 4. Seed data awal (opsional)

```bash
docker compose exec app php artisan db:seed --force
```

Akun default (password: `password`):

| Role    | Email                    |
|---------|--------------------------|
| Admin   | admin@erpexpress.com     |
| Sales   | sales@erpexpress.com     |
| Gudang  | gudang@erpexpress.com    |
| Finance | finance@erpexpress.com   |

> Segera ganti password setelah login pertama.

---

## 5. Akses PostgreSQL dari host (opsional)

Port `POSTGRES_HOST_PORT` (default `5433`) hanya di-bind ke `127.0.0.1`,
jadi tidak terbuka ke publik. Cocok untuk DBeaver/pgAdmin:

```
Host     : 127.0.0.1
Port     : 5433
Database : trading_erp
User     : erp_user
Password : (sesuai .env)
```

Atau lewat CLI:

```bash
docker compose exec postgres psql -U erp_user -d trading_erp
```

---

## 6. Update aplikasi (deploy ulang)

```bash
# dari direktori project di server
docker compose up -d --build
```

`RUN_MIGRATIONS=true` akan menjalankan migrasi baru otomatis saat container `app` start.
Jika ingin migrasi manual, set `RUN_MIGRATIONS=false` lalu:

```bash
docker compose exec app php artisan migrate --force
```

Data PostgreSQL dan file upload **tidak hilang** saat rebuild.

---

## 7. Perintah harian

```bash
# log aplikasi
docker compose logs -f app
docker compose logs -f queue
docker compose logs -f postgres

# artisan
docker compose exec app php artisan about
docker compose exec app php artisan migrate:status
docker compose exec app php artisan optimize:clear

# psql
docker compose exec postgres psql -U erp_user -d trading_erp

# restart
docker compose restart app queue

# stop (data tetap aman)
docker compose down
```

---

## 8. Data persisten & backup

| Volume                        | Isi                                      |
|-------------------------------|------------------------------------------|
| `erp-express_postgres_data`   | Database PostgreSQL 16                   |
| `erp-express_storage_data`    | Upload, logo, PDF, log aplikasi          |

### Backup database

```bash
mkdir -p backups
docker compose exec -T postgres \
  pg_dump -U erp_user -d trading_erp -Fc \
  > backups/trading_erp-$(date +%F).dump
```

### Restore database

```bash
docker compose exec -T postgres \
  pg_restore -U erp_user -d trading_erp --clean --if-exists \
  < backups/trading_erp-2026-12-07.dump
```

### Backup file upload / storage

```bash
mkdir -p backups
docker run --rm \
  -v erp-express_storage_data:/data \
  -v "$PWD/backups":/backup \
  alpine tar czf /backup/storage-$(date +%F).tar.gz -C /data .
```

---

## 9. Troubleshooting

### Container `app` menunggu / restart terus
Cek container database:

```bash
docker compose ps
docker compose logs postgres
```

Biasanya karena `DB_PASSWORD` kosong (compose akan menolak start) atau
password berisi `$` yang tidak di-escape.

### `password authentication failed`
Jika Anda **mengubah `DB_PASSWORD` setelah volume database pernah dibuat**,
password di dalam PostgreSQL tidak ikut berubah. Perbaiki dengan:

```bash
docker compose exec postgres psql -U erp_user -d postgres \
  -c "ALTER USER erp_user WITH PASSWORD 'password_baru';"
```

Lalu update `.env` dan recreate:

```bash
docker compose up -d --force-recreate app queue
```

Alternatif (menghapus semua data — hati-hati):

```bash
docker compose down -v
docker compose up -d --build
```

### `ERROR: APP_KEY belum diisi di file .env`
Isi `APP_KEY` di `.env`, lalu:

```bash
docker compose up -d --force-recreate app queue
```

### Port bentrok (`address already in use`)
Ubah di `.env`:

```env
APP_PORT=8081
POSTGRES_HOST_PORT=5434
```

Lalu `docker compose up -d`.

### Halaman 502 Bad Gateway
Lihat log aplikasi:

```bash
docker compose logs -f app
docker compose exec app tail -f storage/logs/laravel.log
```

### Perubahan `.env` tidak terbaca
`docker compose restart` tidak membaca ulang `env_file`. Gunakan:

```bash
docker compose up -d --force-recreate app queue
```

---

## 10. Struktur file Docker

| File                        | Fungsi                                             |
|-----------------------------|----------------------------------------------------|
| `Dockerfile`                | Multi-stage build: composer, Vite asset, runtime   |
| `docker-compose.yml`        | Service `app`, `queue`, dan `postgres:16`          |
| `docker/nginx.conf`         | Konfigurasi Nginx (root ke `public/`)              |
| `docker/supervisord.conf`   | Menjalankan Nginx + PHP-FPM dalam satu container   |
| `docker/php.ini`            | Setting PHP/OPcache production                     |
| `docker/entrypoint.sh`      | Storage link, cache, migrasi otomatis              |
| `.env.docker.example`       | Template environment untuk Docker                  |
| `.dockerignore`             | File yang tidak ikut build context                 |
