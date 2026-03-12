## Funds Transfer Service (Symfony + MySQL + Redis)

### Requirements

- PHP 8.3+
- Composer
- MySQL 8+
- Redis 7+
- Symfony CLI (optional but recommended)

### Installation

```bash
cd /Users/nks/projects/assignment
composer install
```

### Configuration

Edit `.env` (or `.env.local`) and set at least:

```env
DATABASE_URL="mysql://app:app@127.0.0.1:3306/assignment"
REDIS_URL="redis://127.0.0.1:6379"
```

### Database

```bash
php bin/console doctrine:database:create
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

### Running the application

Start MySQL and Redis with Docker:

```bash
docker compose up -d
```

Then start the Symfony HTTP server:

```bash
symfony server:start
# or
php -S 127.0.0.1:8000 -t public
```

### API Overview

- **Create account**
  - **POST** `/api/accounts`
  - Body:
    ```json
    {
      "id": "optional-account-id",
      "initialBalance": 100000
    }
    ```
  - Response `201 Created`:
    ```json
    {
      "id": "generated-or-provided-id",
      "balance": 100000
    }
    ```

- **Get account balance**
  - **GET** `/api/accounts/{id}`
  - Response `200 OK`:
    ```json
    {
      "id": "account-id",
      "balance": 123450
    }
    ```

- **Create transfer**
  - **POST** `/api/transfers`
  - Body:
    ```json
    {
      "fromAccountId": "source-id",
      "toAccountId": "target-id",
      "amount": 1000,
      "idempotencyKey": "unique-transfer-key"
    }
    ```
  - Response `201 Created` (idempotent by `idempotencyKey`):
    ```json
    {
      "status": "SUCCESS",
      "transferId": "unique-transfer-key",
      "fromAccountId": "source-id",
      "toAccountId": "target-id",
      "amount": 1000
    }
    ```

### Tests

Run the full test suite:

```bash
php bin/phpunit
```

### Approximate time spent

Time spent: ~2 hours

### AI tools

Cursor

### AI prompts

Implement fund transfers between accounts Ensure system reliability under load Maintain transaction integrity by using the latest PHP with Symfony and MySQL + Redis for appropriate persistence and caching layers for handling high-load scenarios. Follow modern PHP development practices and code organization Include comprehensive test coverage with integration tests Implement proper error handling and logging Create clear documentation for setup and usage

The suite includes unit tests for the transfer logic and integration tests that hit the HTTP API and database.

