# Smart Blood Inventory System

A high-performance Cold Chain Monitoring & Blood Bag Inventory Management System built with Laravel 11, MySQL, and Sanctum token-based authentication. 

---

## 1. Key Features
*   **Role-Based Access Control (RBAC):** Restrict endpoints by permission scope (`admin`, `staff`, and `monitoring_user`).
*   **Dynamic Data Scoping:** Staff users can only see and manage items belonging to their assigned blood banks; Admins retain global access.
*   **Cold Chain Analytics:** Single-round-trip database query for refrigerator analytics (min, max, average, safe/unsafe minutes, and safety risk percentage).
*   **Automatic Expiry Sweeper:** Scheduled console task sweeps and marks expired blood bags.
*   **Try-Catch Exception Safety:** All controller endpoints wrap operations in uniform catch blocks, returning standard HTTP error structures.
*   **Premium Glassmorphic Dashboard UI:** Beautiful dark-themed analytics console for visual monitoring of stock and temperature safety alerts.

---

## 2. Database Schema

### `blood_banks`
*   `id` (PK)
*   `name`
*   `location`
*   `contact_number`
*   Audit columns (`created_by`, `updated_by`, `verified_by`) & `timestamps` / `soft_deletes`.

### `refrigerators`
*   `id` (PK)
*   `blood_bank_id` (FK to `blood_banks`)
*   `name`
*   `code` (Unique)
*   `min_safe_temp` (Integer, default 2)
*   `max_safe_temp` (Integer, default 6)
*   Audit columns & `timestamps` / `soft_deletes`.

### `blood_bags`
*   `id` (PK)
*   `refrigerator_id` (FK to `refrigerators`, index with `status`)
*   `bag_number` (Unique)
*   `blood_group` (Mutated automatically to uppercase)
*   `donor_name`
*   `collection_date` (Cast to date)
*   `expiry_date` (Cast to date, index)
*   `quantity_ml` (Integer)
*   `status` (Enum: `available`, `reserved`, `dispatched`, `expired`)
*   Audit columns & `timestamps`.

### `temperature_logs`
*   `id` (PK)
*   `refrigerator_id` (FK to `refrigerators`, composite index with `recorded_at`)
*   `temperature` (Decimal 5,2)
*   `recorded_at` (Datetime, index)
*   `timestamps`.

### `blood_bank_user` (Pivot)
*   `id` (PK)
*   `blood_bank_id` (FK to `blood_banks`)
*   `user_id` (FK to `users`)
*   Audit columns & `timestamps` / `soft_deletes`.

---

## 3. Installation & Database Setup

### Prerequisites
*   PHP 8.2+
*   Composer
*   MySQL/MariaDB

### Setup Steps
1. Clone the repository and install dependencies:
   ```bash
   composer install
   ```
2. Configure your `.env` file with your database credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=saveblood
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Run migrations and seed roles/permissions:
   ```bash
   php artisan migrate:fresh --seed
   ```
4. Start the local server:
   ```bash
   php artisan serve --host=192.168.29.215 --port=8000
   ```

---

## 4. API Endpoints Reference

### Authentication (Open)
*   `POST /api/registration` - Create user.
*   `POST /api/login` - Authenticate and get Bearer Token.

### Blood Banks (Requires `blood-bags.view` or `blood-bags.manage`)
*   `POST /api/blood-banks` - Create new bank.
*   `GET /api/blood-banks` - List banks (support `?critical=1` filter).
*   `GET /api/blood-banks/{id}` - Details with nested fridges and bags.

### Refrigerators (Requires `blood-bags.view` or `blood-bags.manage`)
*   `POST /api/refrigerators` - Create refrigerator with temperature thresholds.
*   `GET /api/refrigerators` - List units (N+1 query prevention + withCount of available bags).
*   `GET /api/refrigerators/{id}/analytics` - Aggregated temperature calculations.

### Temperature Logs
*   `POST /api/temperature-logs` - Record real-time temperature.

### Blood Bags (Requires `blood-bags.view` or `blood-bags.manage`)
*   `POST /api/blood-bags` - Create bag.
*   `GET /api/blood-bags` - Paginated list with filtering.
*   `GET /api/blood-bags/{id}` - Get bag info with `days_until_expiry`.
*   `PUT /api/blood-bags/{id}` - Update details/status.
*   `DELETE /api/blood-bags/{id}` - Delete bag.
*   `GET /api/blood-bags/expiring-soon` - Bags expiring in 24h.
*   `GET /api/blood-bags/expired` - Log expired inventory.
*   `GET /api/blood-bags/near-risk-percentage` - Compute ratio of active vs expiring bags.

### Dashboard Analytics
*   `GET /api/dashboard` - Get full JSON analytics object.
*   `GET /dashboard` - Render Blade UI template.

---

## 5. Verification & Testing

### Running Tests
To run the automated suite of 23 test assertions verifying model accessors, API endpoints, permissions, role scoping, and analytics logic:
```bash
$env:DB_CONNECTION="mysql"; php artisan test
```

### Manual Testing with Postman/Hoppscotch
An import-ready Postman collection schema is configured at the root of this project:
*   [saveblood_postman_collection.json](file:///d:/saveblood/saveblood_postman_collection.json)

For details regarding request/response shapes, headers, and validations, consult the:
*   [API_DOCUMENTATION.md](file:///d:/saveblood/API_DOCUMENTATION.md)

---

## 6. Background Scheduling
The automated blood bag sweep is registered in the console kernel. To execute it manually or configure cron:
*   **Run command once:**
    ```bash
    php artisan blood-bags:sweep-expired
    ```
*   **Configure task scheduler (Cron):**
    ```bash
    * * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
    ```
