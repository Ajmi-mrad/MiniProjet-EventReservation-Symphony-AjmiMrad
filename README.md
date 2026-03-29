# EventBook

## 1. Project Description
EventBook is a Symfony-based event reservation platform.

The application provides:
- Public event browsing and event details
- Reservation creation and confirmation flow
- Admin dashboard for event CRUD and reservation tracking
- Authentication stack with admin form login, JWT tokens, refresh tokens, and WebAuthn passkeys

Project context: ISSAT Sousse, FIA3-GL mini-project.

## 2. Technologies Used
- PHP 8.2+
- Symfony 7
- Doctrine ORM + Doctrine Migrations
- PostgreSQL 15
- Twig (server-rendered UI)
- Vanilla CSS and Vanilla JavaScript
- Docker + Docker Compose + Nginx (HTTPS local setup)
- LexikJWTAuthenticationBundle
- GesdinetJWTRefreshTokenBundle
- WebAuthn (passkey support)

## 3. Installation Guide (Step-by-Step)

### Option A: Local PHP environment
1. Clone the repository:
```bash
git clone <your-repository-url>
cd MiniProjet-EventReservation-Symphony-AjmiMrad
```

2. Install dependencies:
```bash
composer install
```

3. Create local environment override:
```bash
cp .env .env.local
```

4. Configure `.env.local` values:
- `APP_SECRET`
- `DATABASE_URL`
- `JWT_PASSPHRASE`
- `APP_DOMAIN` (for local WebAuthn relying party)

5. Generate JWT keypair:
```bash
php bin/console lexik:jwt:generate-keypair
```

6. Create database and run migrations:
```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

7. Create default admin user:
```bash
php bin/console app:create-admin
```

8. Run the app:
```bash
symfony server:start
```

### Option B: Docker environment
1. Generate local TLS certificate:
```bash
chmod +x docker/ssl/generate-cert.sh
./docker/ssl/generate-cert.sh
```

2. Start containers:
```bash
docker compose up -d --build
```

3. Install PHP dependencies inside container:
```bash
docker compose exec php composer install
```

4. Run migrations:
```bash
docker compose exec php php bin/console doctrine:migrations:migrate
```

5. Create default admin user:
```bash
docker compose exec php php bin/console app:create-admin
```

6. Open application:
- `https://localhost:8443`
- `http://localhost:8080` (redirects to HTTPS)

## 4. Usage Instructions

### Public routes
- `GET /` : list upcoming events
- `GET /event/{id}` : event details
- `GET|POST /event/{id}/reserve` : reservation form and submission
- `GET /reservation/{id}/confirmation` : reservation confirmation
- `GET /about`, `GET /contact`, `GET /privacy` : informational pages

### Admin routes
- `GET|POST /admin/login`
- `GET /admin/dashboard`
- `GET|POST /admin/event/new`
- `GET|POST /admin/event/{id}/edit`
- `POST /admin/event/{id}/delete`
- `GET /admin/event/{id}/reservations`

### API authentication routes
- `POST /api/auth/register/options`
- `POST /api/auth/register/verify`
- `POST /api/auth/login/options`
- `POST /api/auth/login/verify`
- `POST /api/auth/login/password`
- `POST /api/token/refresh`
- `GET /api/auth/me`

## 5. Project Structure
```text
.
├── bin/
├── config/
│   ├── packages/
│   └── routes/
├── docker/
│   ├── nginx/
│   └── ssl/
├── migrations/
├── public/
│   ├── css/
│   ├── js/
│   ├── favicon.svg
│   ├── robots.txt
│   └── sitemap.xml
├── src/
│   ├── Command/
│   ├── Controller/
│   ├── Entity/
│   ├── Repository/
│   └── Service/
└── templates/
    ├── admin/
    ├── event/
    ├── page/
    └── reservation/
```

## 6. Team Members
- Ajmi Mrad
- Team Member 2 (placeholder)
- Team Member 3 (placeholder)
