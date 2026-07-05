# Smart Blood Inventory System: Architectural Design Document

This document details the architectural patterns, security layers, data flows, database optimizations, and design decisions implemented in the Smart Blood Inventory System.

---

## 1. Architectural Style & Design Philosophy

The application is structured as a **hybrid REST API and dynamic server-rendered UI** using Laravel 11. It adheres to clean architecture principles:
*   **Controller Layer (API Handlers):** Slim controller methods handling request inputs, validating shapes, checking permissions, and delegating data aggregation.
*   **Eloquent Model Layer (Data Domain):** Active record entities managing validation casting, schema relationships, custom attributes (accessors), and write-mutators.
*   **Security Middleware Layer (Auth Gateways):** Decoupled authentication and permission evaluation before requests reach controller business logic.

```mermaid
graph TD
    Client[Client / Browser / Hoppscotch] -->|HTTP Request| Routing[Laravel Routing Engine]
    Routing -->|Sanctum Middleware| Auth[Authentication Filter]
    Auth -->|Custom Middleware| Permissions[EnsureUserHasPermission Middleware]
    Permissions -->|Allowed| Controller[Controller Handlers]
    Controller -->|Try-Catch Block| Exec[Execute Business Logic]
    Exec -->|Query Database| Model[Eloquent Models]
    Model -->|Query| DB[(MySQL Database)]
    Exec -->|Data Output| Format[JSON Response / Blade HTML]
    Format -->|HTTP Response| Client
```

---

## 2. Multi-Tenant Role & Permission Scoping

The system employs a strict scoping boundary between different user roles to secure medical and operational logs.

### 2.1 Role Schemas & Keys
*   `admin`: Holds all administrative system keys (global permission bypass).
*   `staff`: Operates inside assigned blood bank nodes. Has read and write permissions (`blood-bags.manage`, `blood-bags.view`) but scoped strictly via blood bank associations.
*   `monitoring_user`: Has read-only permissions (`blood-bags.view`) for live dashboards.

### 2.2 Data Isolation Logic (Multi-Tenancy)
For staff members, isolation is dynamically forced at the controller query builder level.
When querying items:
```php
if (!$user->hasRole('admin')) {
    // Pluck ID array of banks this staff member belongs to
    $assignedBankIds = $user->bloodBanks()->pluck('blood_banks.id');
    
    // Scopes the query so they cannot load other blood banks
    $query->whereIn('blood_bank_id', $assignedBankIds);
}
```
If a staff member attempts to directly request a blood bag or refrigerator ID belonging to another location, the query throws a `ModelNotFoundException` or aborts with a `403 Forbidden` response.

---

## 3. Database Schema Optimization & Eager Loading

To maintain fast execution when storing millions of temperature records and checking available blood bags, we utilize targeted schema optimization.

### 3.1 Composite & Cover Indexes
*   **Temperature Log Optimization:** The analytics filters require sorting/grouping temperature readings inside specific timeframes for specific refrigerators.
    *   *Solution:* Added a composite index on `(refrigerator_id, recorded_at)`. The database engine scans the index B-Tree instantly instead of traversing millions of rows (preventing full table scans).
*   **Blood Bag Status Optimization:** Quick counts of available bags per refrigerator are computed using a composite index on `(refrigerator_id, status)`.

### 3.2 Preventing N+1 Performance Issues
Standard ORM calls in loops run multiple sub-queries. The system prevents this by explicitly declaring eager loading relationships in controllers:
```php
// Eager-loads refrigerators AND their nested blood bags in one optimized query
$bloodBank = BloodBank::with('refrigerators.bloodBags')->findOrFail($id);
```
Additionally, `withCount('refrigerators')` is utilized to load structural counts alongside parent queries rather than loading collection arrays into memory.

---

## 4. Temperature-Risk Analytics Engine

The Refrigerator Analytics endpoint (`GET /api/refrigerators/{id}/analytics`) computes daily statistics using an **optimized single-database aggregation query** rather than fetching records into memory and looping in PHP.

### 4.1 SQL Raw Aggregation
```sql
SELECT 
    AVG(temperature) as avg_temp,
    MAX(temperature) as max_temp,
    MIN(temperature) as min_temp,
    COUNT(*) as total_minutes,
    SUM(CASE WHEN temperature > 6 THEN 1 ELSE 0 END) as unsafe_minutes
FROM temperature_logs
WHERE refrigerator_id = :id AND recorded_at BETWEEN :start AND :end
```
*   **Average Health Score calculation:** The health score is calculated as `(safe_minutes / total_minutes) * 100`. 
*   **Efficiency:** By delegating math calculations to the MySQL engine, we minimize network serialization costs, memory usage in PHP, and compute analytics in sub-milliseconds even on large tables.

---

## 5. Automated System Sweepers

Bags of blood have strict shelf-life limitations. To prevent human error in inventory status labeling:
1.  **Scheduled Command:** An Artisan console sweeper (`blood-bags:sweep-expired`) runs in the background.
2.  **State Machine Transition:** The command runs a single batch database update to transition expired inventory states to `'expired'`:
    ```php
    BloodBag::where('status', '!=', BloodBagStatus::Expired)
            ->where('expiry_date', '<', now())
            ->update(['status' => BloodBagStatus::Expired]);
    ```
3.  **Cron Registration:** Configured inside Laravel Scheduler to run automatically every 15 minutes.

---

## 6. Resilience & Exception Boundaries

Every controller method is enclosed inside structured **exception boundaries** (`try-catch` structures). This guarantees that:
*   Users never see ugly raw stack traces or database connection string dumps in production.
*   Client API integrations get standardized, parseable JSON error objects.
*   All validation errors return HTTP 422 with validation issues parsed as key-value pairs, maintaining clear client-side form-validation feedback.
