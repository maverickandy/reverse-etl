# Reverse ETL Platform

A PHP-based Reverse ETL SaaS platform built with Laravel 12 that syncs data from data warehouses to business tools.

## Features

- **Multi-tenant architecture** with automatic tenant isolation
- **Source Management** - Connect to data warehouses (PostgreSQL, Snowflake, BigQuery)
- **Destination Management** - Send data to business tools (Webhooks, Salesforce, HubSpot)
- **Data Model Management** - Define SQL queries with visual editor and preview
- **Sync Configuration** - Schedule and map data syncs (Coming soon)
- **Workflow Orchestration** - Temporal.io integration (Coming soon)

## Prerequisites

Before you begin, ensure you have the following installed:

- **PHP 8.3+** with extensions: PDO, pdo_pgsql, redis, crypt
- **Composer 2.0+**
- **Node.js 18+** and npm
- **PostgreSQL 15+**
- **Redis 6+**

### macOS Installation (via Homebrew)

```bash
# Install dependencies
brew install php@8.3 composer postgresql@15 redis node

# Start services
brew services start postgresql@15
brew services start redis

# Install PHP Redis extension
pecl install redis
```

### Ubuntu/Debian Installation

```bash
# Install PHP and extensions
sudo apt update
sudo apt install php8.3 php8.3-cli php8.3-pgsql php8.3-redis php8.3-curl php8.3-mbstring php8.3-xml

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Install PostgreSQL
sudo apt install postgresql-15 postgresql-client-15

# Install Redis
sudo apt install redis-server

# Install Node.js
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install nodejs
```

## Installation

### 1. Clone the Repository

```bash
cd /path/to/your/projects
git clone <repository-url> reverse-etl
cd reverse-etl
```

### 2. Install PHP Dependencies

```bash
composer install
```

### 3. Install Node Dependencies

```bash
npm install
```

### 4. Environment Configuration

```bash
# Copy example environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

### 5. Configure Database

Edit your `.env` file with PostgreSQL credentials:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=reverse_etl
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

Create the database:

```bash
# Connect to PostgreSQL
psql postgres

# Create database
CREATE DATABASE reverse_etl;

# Exit psql
\q
```

### 6. Configure Redis

Update your `.env` file:

```env
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### 7. Run Migrations

```bash
php artisan migrate
```

This will create:
- **Authentication tables** (users, password resets, sessions)
- **Tenant system** (tenants table)
- **Connector tables** (sources, destinations)
- **Data model tables** (models, syncs, sync_runs, sync_logs)
- **Package tables** (permissions, roles, activity logs)

### 8. Build Frontend Assets

```bash
npm run build
```

For development with hot reload:

```bash
npm run dev
```

### 9. Start the Application

```bash
php artisan serve
```

The application will be available at: `http://localhost:8000`

## First Time Setup

### 1. Register an Account

1. Navigate to `http://localhost:8000/register`
2. Create your account
3. Verify your email (if configured)

### 2. Add Your First Source

1. Go to Dashboard → **Add Source**
2. Enter source details:
   - **Name**: e.g., "Production PostgreSQL"
   - **Type**: PostgreSQL
   - **Host**: your-database-host
   - **Port**: 5432
   - **Database**: your_database
   - **Username**: your_username
   - **Password**: your_password
3. Click **Test Connection** to verify
4. Click **Create Source**

### 3. Add Your First Destination

1. Go to Dashboard → **Add Destination**
2. Enter destination details:
   - **Name**: e.g., "Webhook Endpoint"
   - **Type**: Webhook
   - **URL**: https://your-api.com/webhook
   - **Authentication**: Select type (Bearer, API Key, Basic, or None)
   - **Batch Mode**: Enable to send all records at once
3. Click **Test Connection** to verify
4. Click **Create Destination**

### 4. Create a Data Model

1. Go to **Data Models** → **Add Model**
2. Enter model details:
   - **Name**: e.g., "Active Users"
   - **Description**: "All active users from the last 30 days"
   - **Source**: Select your source
   - **Query Type**: Raw SQL
3. Write your SQL query in the editor:
   ```sql
   SELECT id, email, name, created_at
   FROM users
   WHERE active = true
     AND created_at > NOW() - INTERVAL '30 days'
   ```
4. Click **Preview Results** to test the query
5. Review the detected columns
6. Select a **Primary Key** (e.g., `id`)
7. Click **Create Model**

## Development

### Running Queue Workers

For processing background jobs:

```bash
php artisan queue:work
```

### Running Laravel Horizon

For monitoring queues with a dashboard:

```bash
php artisan horizon
```

Access Horizon at: `http://localhost:8000/horizon`

### Running Tests

```bash
php artisan test
```

### Code Style

```bash
# Run PHP CS Fixer
./vendor/bin/pint
```

## Directory Structure

```
reverse-etl/
├── app/
│   ├── Http/
│   │   └── Controllers/          # Controllers (Source, Destination, DataModel)
│   ├── Models/                   # Eloquent models
│   ├── Services/
│   │   └── Connectors/           # Connector abstraction layer
│   ├── Scopes/                   # Global scopes (TenantScope)
│   └── Traits/                   # Reusable traits (BelongsToTenant)
├── database/
│   └── migrations/               # Database migrations
├── resources/
│   └── views/                    # Blade templates
│       ├── dashboard.blade.php
│       ├── sources/              # Source management views
│       ├── destinations/         # Destination management views
│       └── models/               # Data model management views
├── routes/
│   └── web.php                   # Web routes
└── public/                       # Public assets
```

## Architecture

### Multi-Tenancy

All data is automatically isolated by tenant using Laravel's global scopes:

- **TenantScope** - Automatically filters queries by `tenant_id`
- **BelongsToTenant** trait - Auto-assigns tenant on creation

### Connectors

The connector system uses the Factory pattern:

- **SourceConnector** interface - Contract for data sources
- **DestinationConnector** interface - Contract for destinations
- **ConnectorFactory** - Creates connector instances

**Available Connectors:**
- PostgreSQL source (with Generator pattern for memory efficiency)
- Webhook destination (with retry logic)

### Security

- **Credential Encryption** - All credentials encrypted using Laravel Crypt
- **CSRF Protection** - All forms protected
- **Tenant Isolation** - Global scopes prevent cross-tenant access
- **Input Validation** - Server-side validation on all inputs
- **Audit Logging** - Spatie Activity Log tracks changes

## Technology Stack

- **Backend**: Laravel 12, PHP 8.3
- **Frontend**: Blade, Alpine.js, Tailwind CSS
- **Database**: PostgreSQL 15
- **Cache/Queue**: Redis
- **Asset Building**: Vite
- **SQL Editor**: CodeMirror 5

## Troubleshooting

### Redis Connection Error

```bash
# Verify Redis is running
redis-cli ping
# Should return: PONG

# If not running, start it
brew services start redis  # macOS
sudo systemctl start redis # Linux
```

### Database Connection Error

```bash
# Verify PostgreSQL is running
psql -U postgres -c "SELECT version();"

# Check if database exists
psql -U postgres -l | grep reverse_etl

# If not running, start it
brew services start postgresql@15  # macOS
sudo systemctl start postgresql    # Linux
```

### PHP Redis Extension Not Found

```bash
# Install via PECL
pecl install redis

# Verify installation
php -m | grep redis
```

### CodeMirror Not Loading

Make sure you've built the frontend assets:

```bash
npm run build
```

### Permission Denied Errors

```bash
# Fix storage permissions
chmod -R 775 storage bootstrap/cache
```

## Contributing

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/my-feature`
3. Commit your changes: `git commit -am 'Add new feature'`
4. Push to the branch: `git push origin feature/my-feature`
5. Submit a pull request

## License

This project is licensed under the MIT License.

## Support

For issues and questions:
- Create an issue on GitHub
- Check the documentation in `/docs`
- Review SKILLS_LEARNED.md for technical details

## Roadmap

- [x] Multi-tenant architecture
- [x] Source management (PostgreSQL)
- [x] Destination management (Webhooks)
- [x] Data model management with SQL editor
- [x] Query preview and column detection
- [ ] Sync configuration wizard
- [ ] Field mapping interface
- [ ] Schedule configuration
- [ ] Temporal workflow integration
- [ ] Sync execution engine
- [ ] Additional connectors (Snowflake, BigQuery, Salesforce, HubSpot)
- [ ] Real-time sync monitoring
- [ ] Usage analytics and reporting

---

Built with Laravel 12 + PostgreSQL + Redis + Alpine.js
