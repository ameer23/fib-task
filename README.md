# FIB Payment & Payout Integration Demo

A Laravel web application demonstrating integration with **First Iraqi Bank (FIB)** staging APIs for online payments and payouts.

## Features

- Demo e-commerce store with products priced in IQD.
- **Pay with FIB:** Create payments, display QR codes, and verify payment status automatically.
- **Online Payout:** Create, authorize, and track payouts to FIB accounts.
- Payment and payout status reconciliation.
- Duplicate-payment prevention and basic admin authentication.

## Requirements

- PHP 8.3 or higher
- Composer
- SQLite and the PHP SQLite extension
- FIB staging API credentials
- FIB Personal Staging app for payment testing

## Installation

**1. Clone the repository**

```bash
git clone https://github.com/ameer23/fib-task.git
cd fib-task
```

**2. Install dependencies**

```bash
composer install
```

**3. Configure the environment**

Copy `.env.example` to `.env`:

```bash
copy .env.example .env
php artisan key:generate
```

Add the following settings to `.env` using your FIB staging credentials:

```dotenv
FIB_AUTH_BASE_URL=https://fib-stage.fib.iq
FIB_BASE_URL=https://fib.stage.fib.iq

FIB_PAYMENT_CLIENT_ID=
FIB_PAYMENT_CLIENT_SECRET=

FIB_PAYOUT_CLIENT_ID=
FIB_PAYOUT_CLIENT_SECRET=

DEMO_ADMIN_USERNAME=admin
DEMO_ADMIN_PASSWORD=
```

Set the client credentials and a strong demo admin password. Never commit `.env` to GitHub.

**4. Set up the database**

The project uses SQLite. Create `database/database.sqlite` if it does not already exist, then run:

```bash
php artisan migrate
```

**5. Start the application**

```bash
php artisan serve
```

Open the following pages:

- **Shop:** http://127.0.0.1:8000
- **Admin Payout:** http://127.0.0.1:8000/admin/payouts/create

The admin page uses HTTP Basic Authentication with the credentials configured in `.env`.

## Testing

Run the automated tests:

```bash
php artisan test
```

Both main integration flows were tested successfully in the FIB staging environment:

- **Payment:** 35,000 IQD — `PAID`
- **Payout:** 1,011 IQD — `AUTHORIZED`

Both transactions were also confirmed in the corresponding FIB staging applications. Seven automated payment safety tests passed.

## Notes

- This application is for demonstration and staging use only.
- API credentials are stored server-side.
- Real payment and payout testing requires valid FIB staging accounts.
- The demo uses local HTTP Basic Authentication for its admin interface; it is not intended as production banking authentication.
