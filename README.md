# Multi-Vendor Checkout System (Laravel 12 API)

A robust API-driven back-end for a multi-vendor checkout experience, featuring atomic stock deduction, per-vendor order splitting, event-driven emails, and strict role-based access control.

## Setup Instructions

1.  **Dependencies**: Run `composer install`.
2.  **Environment Setup**: Copy `.env.example` to `.env` and set up your database credentials (using MySQL). Include `DB_DATABASE=altrone_checkout`.
3.  **App Key**: Run `php artisan key:generate`.
4.  **Database Initialisation**: Create the `altrone_checkout` database.
5.  **Migrations & Seeding**: Run `php artisan migrate:fresh --seed` to scaffold tables and populate dummy data.
6.  **Start Server**: Run `php artisan serve`.

## Sample Credentials

The `DatabaseSeeder` provisions the following users for immediate testing:

-   **Admin User**
    -   Email: `admin@altrone.com`
    -   Password: `password`
    -   Role: `admin`
-   **Customer User**
    -   Email: `customer@altrone.com`
    -   Password: `password`
    -   Role: `customer`

## Architecture Decisions

This system was designed to handle high-concurrency checkout phenomena safely:

*   **Thin Controllers, Fat Services**: Business logic is separated from HTTP requests. The `CartService` and `CheckoutService` encapsulate all complex operations.
*   **Per-Vendor Splitting**: If a customer checks out a cart that contains products from multiple vendors, the system programmatically generates independent `Order` instances linked to each specific `Vendor`.
*   **Race Condition Protection**: The `CheckoutService::checkout()` method is entirely wrapped within a `DB::transaction()`. Products added to the cart are fetched using `->lockForUpdate()` exclusively locking the selected rows before evaluating item availability or deducting the stock.
*   **Price Snapshots**: `order_items` stores a `price` scalar at the time of checkout, ensuring product cost fluctuations do not retroactively alter completed orders.
*   **Event-Driven Communications**: Successful checkouts dispatch the `OrderPlaced` event. A `SendOrderNotification` queueable listener catches this to trigger a hypothetical notification (mocked via Laravel's native logging capability to `storage/logs/laravel.log`).
*   **Auto-Cancellation (Scheduler)**: The `CancelUnpaidOrders` Artisan command, executed continuously, clears out `pending` orders with unpaid payments trailing backwards past a 30-minute threshold.
