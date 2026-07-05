# Smart Blood Inventory: API Documentation & Test Guide

This document describes all API endpoints, authentication mechanisms, request examples, response formats, and error handling conventions for the Smart Blood Inventory management system.

A ready-to-import Postman Collection is also available at the root of the project: [saveblood_postman_collection.json](file:///d:/saveblood/saveblood_postman_collection.json).

---

## 1. Authentication & Headers

The API uses **Laravel Sanctum** token-based authentication.

### Required Headers (For Protected Routes)
```http
Authorization: Bearer <your_api_token>
Accept: application/json
Content-Type: application/json
```

---

## 2. Global Error Handling Standards

All endpoints implement robust try-catch blocks and request validation wrappers, returning standardized JSON response shapes.

### 2.1 Request Validation Errors (`422 Unprocessable Entity`)
Returned when required inputs are missing, invalid, or conflict with database constraints (e.g. duplicate unique keys).
```json
{
  "success": false,
  "message": "Validation failed",
  "data": {
    "status": [
      "The selected status is invalid."
    ]
  },
  "error": "Validation Error"
}
```

### 2.2 Forbidden / Insufficient Permission Errors (`403 Forbidden`)
Returned when a user is authenticated but lacks the necessary role or permission to execute the action.
```json
{
  "success": false,
  "message": "Forbidden: Insufficient permissions.",
  "error": "Forbidden: Insufficient permissions."
}
```

### 2.3 Server Exception Errors (`500 Internal Server Error`)
Returned when an unexpected runtime exception is caught inside any controller.
```json
{
  "success": false,
  "message": "An unexpected error occurred while processing your request.",
  "error": "Detailed exception error message details here..."
}
```

---

## 3. API Endpoints

### 3.1 Authentication Endpoints

#### **User Registration**
*   **Endpoint:** `POST /api/registration`
*   **Access:** Open
*   **Body Example:**
    ```json
    {
      "name": "Jane Doe",
      "email": "jane.doe@example.com",
      "password": "securepassword123",
      "role": "staff"
    }
    ```
*   **Response (200 OK):**
    ```json
    {
      "token": "1|abc123xyz...",
      "user": {
        "id": 1,
        "name": "Jane Doe",
        "email": "jane.doe@example.com"
      }
    }
    ```

#### **User Login**
*   **Endpoint:** `POST /api/login`
*   **Access:** Open
*   **Body Example:**
    ```json
    {
      "email": "jane.doe@example.com",
      "password": "securepassword123",
      "role": "staff"
    }
    ```
*   **Response (200 OK):**
    ```json
    {
      "success": true,
      "message": "Login successful",
      "data": {
        "token": "2|xyz987abc...",
        "user": { "id": 1, "name": "Jane Doe", "email": "jane.doe@example.com" },
        "role": { "id": 2, "name": "Staff", "slug": "staff" }
      },
      "error": null
    }
    ```

---

### 3.2 Blood Bank Endpoints

#### **Create Blood Bank**
*   **Endpoint:** `POST /api/blood-banks`
*   **Access:** Authenticated, requires `blood-bags.manage` permission (Admins & Staff)
*   **Body Example:**
    ```json
    {
      "name": "City Central Blood Bank",
      "location": "Building A, Ground Floor",
      "contact_number": "+1-555-0100"
    }
    ```
*   **Response (201 Created):**
    ```json
    {
      "success": true,
      "message": "Blood bank created successfully",
      "data": {
        "id": 1,
        "name": "City Central Blood Bank",
        "location": "Building A, Ground Floor",
        "contact_number": "+1-555-0100",
        "created_by": 1,
        "updated_by": 1,
        "verified_by": 1
      }
    }
    ```

#### **List Blood Banks**
*   **Endpoint:** `GET /api/blood-banks`
*   **Access:** Authenticated, requires `blood-bags.view` permission (Admins, Staff, & Monitors)
*   **Filter Query:** `?critical=1` (Optional: Filters only blood banks containing at least one refrigerator with a critical temperature log > 8.0°C)
*   **Response (200 OK):**
    ```json
    {
      "success": true,
      "data": [
        {
          "id": 1,
          "name": "City Central Blood Bank",
          "location": "Building A, Ground Floor",
          "refrigerators_count": 2
        }
      ]
    }
    ```

#### **Get Blood Bank Details**
*   **Endpoint:** `GET /api/blood-banks/{id}`
*   **Access:** Authenticated, requires `blood-bags.view` permission (Scoped to assigned banks for Staff)
*   **Response (200 OK):** Eager loads nested refrigerators and their blood bags in a single request chain:
    ```json
    {
      "success": true,
      "data": {
        "id": 1,
        "name": "City Central Blood Bank",
        "refrigerators": [
          {
            "id": 1,
            "blood_bank_id": 1,
            "name": "Fridge A",
            "blood_bags": [
              {
                "id": 1,
                "bag_number": "BAG-001",
                "status": "available"
              }
            ]
          }
        ]
      }
    }
    ```

---

### 3.3 Refrigerator Endpoints

#### **Create Refrigerator**
*   **Endpoint:** `POST /api/refrigerators`
*   **Access:** Authenticated, requires `blood-bags.manage` permission
*   **Body Example:**
    ```json
    {
      "blood_bank_id": 1,
      "name": "Main Fridge A",
      "code": "REF-MAIN-01",
      "min_safe_temp": 2,
      "max_safe_temp": 6
    }
    ```
*   **Response (201 Created):**
    ```json
    {
      "success": true,
      "message": "Refrigerator created successfully",
      "data": {
        "id": 1,
        "blood_bank_id": 1,
        "name": "Main Fridge A",
        "code": "REF-MAIN-01",
        "min_safe_temp": 2,
        "max_safe_temp": 6
      }
    }
    ```

#### **Get Refrigerator Analytics**
*   **Endpoint:** `GET /api/refrigerators/{id}/analytics`
*   **Access:** Authenticated, requires `blood-bags.view` permission (Scoped to assigned banks for Staff)
*   **Query Parameters:** `?start_date=2026-07-04 00:00:00&end_date=2026-07-05 23:59:59`
*   **Response (200 OK):** Returns single-round-trip aggregated calculations:
    ```json
    {
      "success": true,
      "data": {
        "refrigerator_id": 1,
        "start_date": "2026-07-04 00:00:00",
        "end_date": "2026-07-05 23:59:59",
        "avg_temp": 4.56,
        "max_temp": 8.50,
        "min_temp": 2.10,
        "total_minutes": 2880,
        "unsafe_minutes": 45,
        "risk_percentage": 1.56
      }
    }
    ```

---

### 3.4 Temperature Log Endpoints

#### **Create Temperature Log**
*   **Endpoint:** `POST /api/temperature-logs`
*   **Access:** Authenticated, requires `blood-bags.manage` permission
*   **Body Example:**
    ```json
    {
      "refrigerator_id": 1,
      "temperature": 4.5
    }
    ```
*   **Response (201 Created):**
    ```json
    {
      "success": true,
      "message": "Temperature log created successfully",
      "data": {
        "id": 1,
        "refrigerator_id": 1,
        "temperature": 4.5,
        "status": "safe",
        "recorded_at": "2026-07-05 11:25:00"
      }
    }
    ```

---

### 3.5 Blood Bag Endpoints

#### **Create Blood Bag**
*   **Endpoint:** `POST /api/blood-bags`
*   **Access:** Authenticated, requires `blood-bags.manage` permission (Scoped to assigned banks for Staff)
*   **Body Example:**
    ```json
    {
      "refrigerator_id": 1,
      "bag_number": "BAG-99881-A",
      "blood_group": "o-",
      "donor_name": "Sarah Connor",
      "collection_date": "2026-07-01",
      "expiry_date": "2026-08-12",
      "quantity_ml": 450,
      "status": "available"
    }
    ```
*   **Response (201 Created):**
    ```json
    {
      "success": true,
      "message": "Blood bag created successfully",
      "data": {
        "id": 1,
        "refrigerator_id": 1,
        "bag_number": "BAG-99881-A",
        "blood_group": "O-",
        "donor_name": "Sarah Connor",
        "collection_date": "2026-07-01T00:00:00.000000Z",
        "expiry_date": "2026-08-12T00:00:00.000000Z",
        "quantity_ml": 450,
        "status": "available"
      }
    }
    ```

#### **List Blood Bags**
*   **Endpoint:** `GET /api/blood-bags`
*   **Access:** Authenticated, requires `blood-bags.view` permission (Paginates 15 rows, scoped to assigned banks for Staff)
*   **Filters (Optional Query Params):** `?status=available&blood_group=O-&refrigerator_id=1`
*   **Response (200 OK):**
    ```json
    {
      "success": true,
      "data": {
        "current_page": 1,
        "data": [
          {
            "id": 1,
            "refrigerator_id": 1,
            "bag_number": "BAG-99881-A",
            "blood_group": "O-",
            "donor_name": "Sarah Connor",
            "collection_date": "2026-07-01",
            "expiry_date": "2026-08-12",
            "quantity_ml": 450,
            "status": "available"
          }
        ]
      }
    }
    ```

#### **Get Blood Bag Details**
*   **Endpoint:** `GET /api/blood-bags/{id}`
*   **Access:** Authenticated, requires `blood-bags.view` permission
*   **Response (200 OK):** Eager loads refrigerator details:
    ```json
    {
      "success": true,
      "data": {
        "id": 1,
        "bag_number": "BAG-99881-A",
        "blood_group": "O-",
        "days_until_expiry": 38,
        "refrigerator": { "id": 1, "name": "Fridge A" }
      }
    }
    ```

#### **Update Blood Bag**
*   **Endpoint:** `PUT /api/blood-bags/{id}`
*   **Access:** Authenticated, requires `blood-bags.manage` permission (Scoped to assigned banks for Staff)
*   **Body Example:**
    ```json
    {
      "status": "reserved"
    }
    ```
*   **Response (200 OK):**
    ```json
    {
      "success": true,
      "message": "Blood bag updated successfully",
      "data": {
        "id": 1,
        "bag_number": "BAG-99881-A",
        "status": "reserved"
      }
    }
    ```

#### **Delete Blood Bag**
*   **Endpoint:** `DELETE /api/blood-bags/{id}`
*   **Access:** Authenticated, requires `blood-bags.manage` permission (Scoped to assigned banks for Staff)
*   **Response (200 OK):**
    ```json
    {
      "success": true,
      "message": "Blood bag deleted successfully"
    }
    ```

#### **Get Expiring Soon Bags**
*   **Endpoint:** `GET /api/blood-bags/expiring-soon`
*   **Access:** Authenticated, requires `blood-bags.view` permission (Returns bags expiring within 24h)
*   **Response (200 OK):**
    ```json
    {
      "success": true,
      "data": [
        {
          "id": 2,
          "bag_number": "BAG-EXPIRING-SOON",
          "expiry_date": "2026-07-06"
        }
      ]
    }
    ```

#### **Get Expired Bags**
*   **Endpoint:** `GET /api/blood-bags/expired`
*   **Access:** Authenticated, requires `blood-bags.view` permission (Returns both physically expired bags and those marked as 'expired')
*   **Response (200 OK):**
    ```json
    {
      "success": true,
      "data": [
        {
          "id": 3,
          "bag_number": "BAG-EXPIRED",
          "status": "expired"
        }
      ]
    }
    ```

#### **Get Near-Risk Inventory Percentage**
*   **Endpoint:** `GET /api/blood-bags/near-risk-percentage`
*   **Access:** Authenticated, requires `blood-bags.view` permission
*   **Response (200 OK):**
    ```json
    {
      "success": true,
      "data": {
        "expiring_soon_count": 1,
        "active_count": 10,
        "percentage": 10.00
      }
    }
    ```
