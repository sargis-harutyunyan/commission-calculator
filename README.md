# Reseller Commission Calculator

A small PHP project for calculating reseller commissions.

Built with PHP 8.1+, MySQL, PDO and BCMath.

## Project Structure

- `src/Dto/` - request data
- `src/Domain/` - commission calculations and validation
- `src/Service/` - main business logic
- `src/Repository/` - database queries
- `database/` - database schema
- `examples/` - usage example
- `tests/` - PHPUnit tests

## How It Works

Each reseller level has its own commission percentage, stored in the database.

Default percentages:
- Level 1: 5%
- Level 2: 3%
- Level 3: 2%
- Level 4: 1%
- Level 5: 0.5%

GGR is always in USD. The commission is first calculated in USD and then converted to the reseller's currency using exchange rates from the DB. A rate is the price of one currency unit in USD, so the payout is `commission_usd / rate`.

If GGR is zero or negative, the commission is 0.

Duplicate transactions are handled using `reseller_id` and `source_tx_id`. If the transaction already exists with the same parameters, the existing record is returned. Otherwise, an exception is thrown. The unique key in the database also covers two identical requests running at the same time. Transaction ids are case-sensitive.

## How to Run

1. Run `composer install`.
2. Import `database/schema.sql` into MySQL.
3. Configure the database connection in `examples/example.php`.
4. Run `php examples/example.php`.

## Tests and Static Analysis

- `composer test` runs PHPUnit. The tests use an in-memory SQLite database, so MySQL is not needed.
- `composer stan` runs PHPStan (level 6).
