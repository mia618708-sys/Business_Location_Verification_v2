# cPanel Deployment Baseline

Dokumen ini mendefinisikan pola deployment MVP. Ia tidak mengasumsikan Docker, Supervisor, atau Laravel Horizon tersedia pada shared hosting.

## Layout Produksi

```text
/home/<cpanel-user>/apps/business-location-api/   # Laravel backend, di luar web root
/home/<cpanel-user>/public_html/                  # Vue SPA build
/home/<cpanel-user>/api-public/                   # document root subdomain api, menunjuk ke backend/public
```

`app.<domain>` menyajikan SPA. `api.<domain>` menunjuk ke `backend/public`. Keduanya harus memakai HTTPS dan berbagi apex domain agar Sanctum cookie authentication bekerja.

## Environment Backend

Nilai rahasia hanya berada di `backend/.env` pada server. Minimal variabel berikut wajib diisi:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.example.com
FRONTEND_URL=https://app.example.com
SESSION_DOMAIN=.example.com
SANCTUM_STATEFUL_DOMAINS=app.example.com
DB_CONNECTION=pgsql
QUEUE_CONNECTION=redis
CACHE_STORE=redis
```

Tambahkan `DB_*` dan `REDIS_*` sesuai endpoint managed service yang telah lolos readiness checklist. Jangan pernah menyalin `.env` ke repository atau log deployment.

## Cron Queue Strategy

Pasang satu cron tiap menit:

```cron
* * * * * /usr/local/bin/php /home/<cpanel-user>/apps/business-location-api/artisan schedule:run >> /home/<cpanel-user>/logs/business-location-scheduler.log 2>&1
```

Laravel Scheduler kemudian menjalankan worker bounded berikut dengan lock Redis:

```bash
php artisan queue:work redis --queue=search,default --stop-when-empty --max-time=50 --max-jobs=10 --tries=3 --sleep=1
```

Karena shared hosting tidak menjalankan worker permanen, batch dapat memiliki jeda hingga sekitar satu menit sebelum job berikutnya dimulai. Desain job harus idempotent dan aman saat retry.
