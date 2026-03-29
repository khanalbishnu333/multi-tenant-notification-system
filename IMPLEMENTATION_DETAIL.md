# AgentCIS Notification System: Implementation & Testing Guide

This document provides a detailed breakdown of the architectural choices, implementation logic, and testing procedures for the notification system.

## 🏗️ Architectural Framework (The "Why")

We built the system following the **Senior Engineer** specifications of the **AgentCIS** platform, prioritizing scalability, multi-tenancy, and clean code.

### 1. The Layered Approach

- **Controllers**: Thinned down to only handle request validation and standardized JSON responses. They interact strictly with the **Service Layer**.
- **Services (`NotificationService`)**: The central coordinator. This is where business rules (e.g., Broadcast logic) live.
- **Repositories (`NotificationRepository`)**: Abstracts the database. This allows for clean multi-tenant scoping (`tenant_id`) and high-performance summary calculations.
- **DTOs (`NotificationDTO`)**: Ensuring type-safety and decoupling logic from HTTP Request structures.

### 2. High-Performance Broadcasting

- **Memory Optimized Chunking**: The system uses `User::where(...)->chunk(100)` when broadcasting to all users in a tenant. This ensures stable memory even with 10k+ users.
- **Asynchronous Processing**: We use **Redis** (via Jobs) to offload the sending simulation. API latency is minimized to <50ms even for bulk requests.
- **Custom Rate Limiting**: Implemented a `CustomRateLimitMiddleware` backed by the Cache layer. It enforces a strict 10/hr limit per Agent/Customer.

### 3. Resilience & Auditing Strategy

- **Exponential Backoff**: Configured with a `backoff` schedule (30s, 60s, 120s...). This ensures transient provider failures don't drop messages.
- **Integrated Event Sourcing**: Every state transition (Queued → Processing → Sent/Failed) is recorded as a single event in the `notification_events` table for unified observability.

---

## 🛠️ Step-by-Step Testing Process

### 1. Local Setup

```bash
# Clean install
php artisan migrate:fresh --seed

# Start the worker
php artisan queue:work --verbose
```

### 2. Manual Test: Bulk Broadcast

Hit `POST /api/notifications` with:

```json
{
    "recipient_id": "all",
    "channel": "email",
    "content": "Broadcast test to all users."
}
```

**Observation**: Terminal should immediately begin processing multiple jobs in a **Chunked Loop**.

### 3. Manual Test: Lifecycle Timeline

Once a notification is processed, hit the timeline endpoint:
`GET /api/notifications/{id}/timeline`

**Observation**: Observe the full audit history (Queued → Processing → Sent) for that specific notification.

### 4. Demonstrating Failure & Retry

Send a request to `fail@example.com`.
**Observation**: Observe terminal output showing attempt 1/3, 2/3... according to the **Exponential Backoff** schedule.

### 5. Verifying Rate Limiting

Hit any notification endpoint 11 times.
**Observation**: The 11th request will return a `429 Too Many Requests` error with a `retry_after` timestamp.

---

## ✅ Final Automated Verification

Run the full PHPUnit suite:

```bash
php artisan test
```

**Expectation**: All core functionality tests (Authentication, Tenant Isolation, Rate Limiting, Summaries) should pass.
