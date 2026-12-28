# SaaS POS

A powerful **Multi-Tenant Point of Sale (POS) SaaS Platform** built with Laravel 13 and Filament 5. Designed to help retail, wholesale, electronics, and other businesses manage sales, inventory, purchases, customers, suppliers, and finances from one platform.

## Features

### 1. Sales Management
- Create and manage sales
- Generate sales invoices
- Partial and full payments
- Due management
- Sales returns and adjustments
- Automatic SMS notifications after sales

### 2. Product & Inventory Management
- Product and category management
- Stock management
- Multiple units of measurement
- Purchase batch management
- FIFO-based costing
- IMEI and serial number tracking
- Damaged product management
- Stock adjustments

### 3. Purchase Management
- Create and manage purchases
- Purchase invoices
- Supplier management
- Purchase returns
- Purchase reports

### 4. Customer Management
- Customer profiles
- Customer ledger
- Customer due tracking
- Customer wallet and balance
- Customer purchase history
- Promotional SMS to customers

### 5. Supplier Management
- Supplier profiles
- Supplier ledger
- Supplier due tracking
- Supplier wallet and balance
- Purchase history

### 6. Financial Management
- Expense management
- Payment management
- Multiple payment accounts
- Bank account management
- Payment transaction history
- Multiple shop owners
- Owner investment management
- Owner withdrawal management

### 7. Reports & Analytics
- Sales reports
- Purchase reports
- Customer reports
- Stock reports
- Profit and loss reports
- Expense reports
- Financial summaries

### 8. User & Access Management
- Multiple staff accounts
- Role-based access control
- Custom permissions
- User management

### 9. SMS & Communication
- Automatic SMS after successful sales
- SMS notifications with invoice and due information
- Promotional bulk SMS to customers

### 10. SaaS & Multi-Tenant Management
- Multi-tenant shop management
- Dedicated shop panels
- Superadmin panel
- Subscription management
- Shop management
- Demo shop with seeded data

### 11. Additional Features
- English and Bangla language support
- Dynamic software settings
- Responsive user interface
- AI Support

## Tech Stack

- **Backend:** Laravel 13
- **Admin Panel:** Filament 5
- **Frontend:** Blade / Livewire
- **Database:** SQLite / MySQL
- **Package Manager:** Composer / npm
- **Build Tool:** Vite
- **Architecture:** Multi-Tenant SaaS

## Requirements

- PHP 8.3+ (PHP 8.4 recommended)
- Composer
- Node.js 20+
- npm
- SQLite or MySQL
- [Laravel Herd](https://herd.laravel.com/) (Optional)

## Installation

### 1. Clone the Repository

```bash
git clone <repository-url> saas-pos
cd saas-pos
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Configure Environment

```bash
cp .env.example .env
php artisan key:generate
```

Update `APP_URL` in your `.env` file.

For Laravel Herd:

```env
APP_URL=https://saas-pos.test
```

### 4. Install Frontend Dependencies

```bash
npm install
npm run build
```

### 5. Database Configuration

SQLite is the default database.

Create the database file if it does not exist:

```bash
touch database/database.sqlite
```

For MySQL, update your `.env` file:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=saas_pos
DB_USERNAME=root
DB_PASSWORD=
```

Make sure the MySQL database exists before running migrations.

### 6. Run Migrations & Seed Demo Data

```bash
php artisan migrate:fresh --seed
```

**Warning:** This command drops all existing tables and recreates the database. Use it only on a local or disposable database.

### 7. Start the Application

If you are using Laravel Herd, the application will be served automatically.

Without Herd:

```bash
composer run dev
```

Open:

```text
http://localhost:8000
```

## Demo Login Credentials

After running `php artisan migrate:fresh --seed`, you can access the application using the following credentials.

### Shop Owner

| Field | Value |
|---|---|
| Panel | Shop Panel |
| URL | `/user` |
| Email | `admin@admin.com` |
| Password | `password123` |
| Shop | Demo Store |

### Superadmin

| Field | Value |
|---|---|
| Panel | Superadmin Panel |
| URL | `/superadmin` |
| Email | `superadmin@admin.com` |
| Password | `password` |

**Note:** Demo credentials are for local development only. Change them before deploying to production.

## Application Panels

| Panel | URL | Description |
|---|---|---|
| Shop Panel | `/user` | Manage daily shop operations |
| Superadmin Panel | `/superadmin` | Manage the SaaS platform |

## Testing

Run the test suite:

```bash
php artisan test --compact
```

Or:

```bash
php artisan test
```

## Useful Artisan Commands

Clear application caches:

```bash
php artisan optimize:clear
```

Run migrations:

```bash
php artisan migrate
```

Rebuild frontend assets:

```bash
npm run build
```

Run the queue worker:

```bash
php artisan queue:work
```

## Project Structure

```text
saas-pos/
├── app/
│   ├── Filament/
│   │   ├── Resources/
│   │   └── Pages/
│   ├── Models/
│   ├── Providers/
│   └── ...
├── bootstrap/
├── config/
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── database.sqlite
├── public/
├── resources/
│   ├── views/
│   ├── css/
│   └── js/
├── routes/
├── tests/
├── .env.example
├── composer.json
├── package.json
└── README.md
```

## Security

- Never commit your `.env` file.
- Use strong passwords in production.
- Change default demo credentials.
- Configure proper tenant access restrictions.
- Keep Laravel and dependencies updated.
- Configure HTTPS for production deployments.

## License

This project is currently proprietary software. All rights reserved unless otherwise specified.

---

**Built with Laravel 13 and Filament 5.**