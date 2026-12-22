# Laravel Order Number Generator

A lightweight service for generating sequential and readable order numbers in Laravel applications.

It uses database transactions and row-level locking to coordinate number generation when multiple orders are created around the same time.

## Features

- Generate sequential order numbers.
- Support custom order prefixes.
- Maintain separate sequences for each prefix and date.
- Use database transactions.
- Prevent duplicate sequence values through database row locking.
- Retry transactions when deadlocks occur.

## Requirements

- PHP 8.3 or later
- Laravel 13.x
- A database engine that supports transactions and row-level locking, such as MySQL or PostgreSQL.

## Installation

Copy the files into their corresponding directories.

Run the migration:

```bash
php artisan migrate
```

## Usage

Resolve the service through Laravel's container:

```php
use App\Services\OrderNumberGenerator;

$generator = app(OrderNumberGenerator::class);

$orderNumber = $generator->generate();
```

Example output:

```text
ORD-20261222-000001
```

## Custom Prefix

You can provide a custom prefix:

```php
$orderNumber = $generator->generate('INV');
```

Example output:

```text
INV-20261222-000001
```

Prefixes must start with a letter and contain only uppercase letters and numbers. The maximum length is 10 characters.

## Sequence Behavior

Sequences are maintained separately for each prefix and date.

For example:

```text
ORD-20261222-000001
ORD-20261222-000002
INV-20261222-000001
ORD-20261223-000001
```

The sequence resets when the date changes.

## Running Tests

```bash
php artisan test --filter=OrderNumberGeneratorTest
```

## Important Notes

- Generate the order number inside the same database transaction used to create the order whenever possible.
- The generated number is not an order record. Store it in your orders table.
- Add a unique index to the order number column in your orders table.
- Sequence numbers are not guaranteed to be gapless if an order transaction is rolled back.
- Use a production database engine that supports row-level locking. SQLite tests do not prove concurrent production behavior.
- Keep the database clock and application clock consistent.

## License

MIT
