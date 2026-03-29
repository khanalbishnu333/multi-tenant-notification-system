# Multi-Tenant Notification System (AgentCIS Assignment)

A production-grade, multi-tenant notification engine designed for high-throughput SaaS environments. This system handles individual alerts, targeted group notifications, and tenant-wide broadcasts with granular per-user tracking and an event-sourced audit trail.

---

## Table of Contents

1. [Setup Instructions](#-setup-instructions)
2. [Environment Configuration](#-environment-configuration)
3. [Database Setup](#-database-setup)
4. [Queue Configuration](#-queue-configuration)
5. [Testing Instructions](#-testing-instructions)
6. [Extended Features](#-extended-features)
7. [API Documentation](#-api-documentation)
8. [Design Decisions](#-design-decisions)
9. [Assumptions](#-assumptions)
10. [Technical Requirements](#-technical-requirements)
11. [Common Use Cases](#-common-use-cases)

## Setup Instructions

Follow these steps to get the project running locally:

1.  **Clone the Repository**:

    ```bash
    git clone [repository-url]
    cd multi-tenant-notification-system
    ```

2.  **Install Dependencies**:

    ```bash
    composer install
    ```

3.  **Prepare Environment**:

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

---

## Environment Configuration

Ensure the following variables are configured in your `.env` file:

- `DB_CONNECTION`: Set to `sqlite` or `mysql` (default is `sqlite`).
- `QUEUE_CONNECTION`: Set to `database`.
- `CACHE_STORE`: Set to `database` (used for summary caching).

---

## Database Setup

Initialize the system with multi-tenant demo data:

1.  **Run Migrations & Seeders**:
    ```bash
    php artisan migrate:fresh --seed
    ```
    _This creates the necessary tenants, users for the API._

---

## Queue Configuration

Asynchronous processing is critical for performance:

1.  **Monitor Queue Workers**:

    ```bash
    # Run a simple worker
    php artisan queue:work

    # Or use listen for development
    php artisan queue:listen
    ```

    _All notifications are dispatched to the `default` queue with **5 automatic retries** and **3 max exceptions** to ensure deliverability during transient failures._

---

## Testing Instructions

The system includes a comprehensive feature test suite:

1.  **Run All Tests**:
    ```bash
    php artisan test
    ```
    _Expected output: 8 passed (covering Creation, Broadcasting, Summary, Timeline, Resourcing, and Rate Limiting)._

---

## Extended Features

The system is designed for massive scale and easy extensibility:

1.  **Strategy Pattern Delivery**:
    - **Decoupled Channels**: Using a `ChannelManager` and specific `ChannelStrategy` classes (Email/SMS/Push).
    - **Future Proof**: Add new delivery types (Slack, Webhooks) without changing core business logic.
2.  **Job Scheduling**:
    - **Delayed Dispatching**: Supports `scheduled_at` timestamps.
    - **Native Queue Support**: Leverages Laravel's `job->delay()` for performance-optimized scheduling.

---

## API Documentation

    -We used id and uuid  both for notification and user table for easy  to view data in database from id and send uuid to frontend for better security.
    -We used tenant_id for tenant isolation.
    -We used pivot table for notification recipients.
    -Add notification event for event sourcing.

### 1. Send Notification

**POST** `/api/notifications`

**Request Body**:

```json
{
    "is_public": 1, // 1 for tenant-wide, 0 for targeted
    "recipient_ids": ["uuid-1"], // Optional: User UUIDs if not public //we send user uuid in api request
    "channel": "push", // choice: email, sms, push
    "content": "Alert Message",
    "scheduled_at": "2026-04-01T12:00:00Z", //  or 2026-03-30 10:00:00 //Optional datetime
    "metadata": { "icon": "warning" }
}
```

**Success Response (201)**:

```json
{
    "status": "success",
    "message": "Notification queued successfully",
    "data": { "notification": { "id": "uuid-..." } }
}
```

### 2. Recent & Filtered History

**GET** `/api/notifications`
Supports advanced filtering via the `filters[]` array:

- **Status Filter**: `?filters[status]=sent`
- **Global Search**: `?filters[search]=maintenance`
- **Public/Private**: `?filters[is_public]=1`
- **Pagination**: `?per_page=10`

### 3. Get Delivery Summary

**GET** `/api/notifications/summary`
Returns a cached count of notifications categorized by their current state (pending, processing, sent, failed).

### 4. View Timeline (Audit Trail)

**GET** `/api/notifications/{uuid}/timeline`
Returns a chronological list of lifecycle events for a specific notification.

### 5. View Recipient Status

**GET** `/api/notifications/{uuid}/recipients`
Lists all targeted users and their individual delivery status (sent/failed).

---

## Design Decisions

- **Layered Architecture**: I implemented a **Controller → Service → Repository → DTO → Job** pattern.
  This separates concerns, making it easy to swap input sources or third-party providers without touching core business logic.
- **Relational Junction Table**: For mass notifications, instead of duplicating content or using JSON blobs, I used a `notification_recipients` junction table. This allows us to track **individual delivery status** and attempts per user without inflating the main `notifications` table.
- **Transactional Integrity**: The creation process is wrapped in a **DB Transaction**. This ensures that the notification record, its recipients, and the initial audit log are created atomically.
- **Channel Strategy Pattern**: Delivery logic is decoupled into a dedicated **[`ChannelManager`](ChannelManager.php)**. This allows the system to support new message types without modifying core queue jobs, adhering to the Open/Closed Principle.
- **Public UUID Identifiers**: I avoided exposing auto-incrementing integer IDs in the API. All public interaction uses **secure UUIDs**, which enhances security and prevents data enumeration.

---

## Assumptions

1.  **Multi-Tenancy**: It is assumed that every user belongs to exactly one `Tenant`. Data isolation is strictly enforced via `tenant_id` scoping at the Repository layer.
2.  **Auth Layer**: For development and manual API testing (Postman), a forced login is currently enabled via `Auth::loginUsingId(1)` in `api.php`. In a full production environment, this should be replaced by a standard login/token exchange.
3.  **Delivery Channel**: The actual delivery (SMTP, Twilio) is mocked with `Log::debug`. A production implementation would involve a `NotificationProviderInterface` injected into the Job worker.
4.  **Broadcast Performance**: For public broadcasts, the system expands the recipient list at the worker level rather than at creation time to maintain low API response latency.

---

## Technical Requirements

- **PHP**: ^8.3
- **Framework**: Laravel 13.x
- **Database**: SQLite (Development) / MySQL or PostgreSQL (Production)
- **Cache/Queue**: Redis or Database

---

## Common Use Cases

1.  **System Maintenance Alerts**: Sending a tenant-wide broadcast to all users about upcoming downtime.
2.  **Marketing Notifications**: Targeted push notifications to specific user segments via the `recipient_ids` array.
3.  **Critical Security OTPs**: Using the **SMS Channel** strategy for high-priority password reset or login verifications.
4.  **Scheduled Reminders**: Deferring notifications (e.g., "Your subscription expires in 3 days") using the `scheduled_at` feature.
5.  **Multi-Platform Sync**: Simultaneously pushing content to Email, SMS, and Mobile apps using the extensible strategy pattern.
