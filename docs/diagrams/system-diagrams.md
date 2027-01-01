# System diagrams

These diagrams describe the proposed Phase 3 design. Database details are refined in Phase 4 and implementation follows in later phases.

## 1. System architecture

```mermaid
flowchart LR
    Staff[Admin, Manager, Tour Guide] --> UI[Tour Management frontend]
    Tourist[Customer / Tourist] --> TW[Tourist testing website]
    UI -->|HTTP JSON via Fetch| API[Tour Management Core PHP REST API]
    TW -->|HTTP JSON via Fetch| API
    Other[Other group clients] -->|Authorized REST requests| API
    API --> PDO[PDO connection]
    PDO --> DB[(MySQL)]
    API --> Integration[External service clients]
    Integration --> Hotel[Hotel provider]
    Integration --> Restaurant[Restaurant provider]
    Integration --> Taxi[Taxi provider]
```

The external connections are planned. Provider contracts and availability require confirmation.

## 2. Use cases

```mermaid
flowchart LR
    Admin[Admin] --> Users((Manage users))
    Manager[Manager] --> Packages((Manage packages))
    Manager --> Schedule((Manage schedules))
    Manager --> Assign((Assign guides))
    Guide[Tour Guide] --> Plans((Manage own tour plans))
    Guide --> Places((Browse places))
    Guide --> Participants((View assigned participants))
    Customer[Customer / Tourist] --> Search((Browse and search))
    Customer --> Book((Submit tour booking))
    Customer --> History((View or cancel own bookings))
    Customer --> Tickets((Book travel-agency tickets))
    Customer --> Hotels((Reserve hotel rooms))
    Customer --> Restaurants((Book restaurant seats))
    Customer --> Taxis((Order taxis))
    Admin --> Auth((Authenticate and manage profile))
    Manager --> Auth
    Guide --> Auth
    Customer --> Auth
```

Actor permissions are proposed where the course PDF leaves them open. External services include hotel, restaurant and taxi requests. Travel-agency ticket booking remains a separate unresolved use case.

## 3. Tour booking activity

```mermaid
flowchart TD
    A[Select package and schedule] --> B{Authenticated customer?}
    B -->|No| C[Request login]
    B -->|Yes| D[Submit booking request]
    D --> E[Validate request and lock schedule]
    E --> F{Schedule available and capacity sufficient?}
    F -->|No| G[Roll back and return error]
    F -->|Yes| H[Create booking and participants]
    H --> I[Commit transaction]
    I --> J[Return booking details]
```

## 4. Guide tour plan activity

```mermaid
flowchart TD
    A[Guide submits plan operation] --> B[Authenticate and authorize]
    B --> C{Owns plan or authorized?}
    C -->|No| D[Reject operation]
    C -->|Yes| E[Validate input and dependencies]
    E --> F{Valid?}
    F -->|No| G[Return validation error]
    F -->|Yes| H[Save or delete plan]
    H --> I[Return result]
```

For creation, ownership is assigned to the authenticated guide. Deletion must respect existing schedules and bookings.

## 5. Authentication sequence

```mermaid
sequenceDiagram
    actor User
    participant UI as Web interface
    participant API as Core PHP REST API
    participant DB as MySQL via PDO
    participant Session as PHP session storage
    User->>UI: Enter credentials
    UI->>API: Submit login
    API->>DB: Find user and password hash
    DB-->>API: User record
    API->>API: Verify password with password_verify
    alt Valid credentials
        API->>Session: Regenerate session ID and store user identity
        API-->>UI: Set session cookie
    else Invalid credentials
        API-->>UI: Return 401
    end
```

Use native PHP sessions with HttpOnly and SameSite cookie settings, Secure cookies over HTTPS, and CSRF protection for state-changing requests. Invalidate the session on logout.

## 6. Booking sequence

```mermaid
sequenceDiagram
    actor Customer
    participant API as REST API
    participant DB as MySQL
    Customer->>API: Submit schedule and participant count
    API->>API: Authenticate and validate
    API->>DB: Begin transaction and lock schedule row
    API->>DB: Read current capacity usage
    DB-->>API: Schedule and active booking counts
    alt Capacity sufficient
        API->>DB: Insert booking and participants
        API->>DB: Commit
        API-->>Customer: 201 booking details
    else Capacity insufficient
        API->>DB: Roll back
        API-->>Customer: 409 capacity conflict
    end
```

All booking creation, cancellation and relevant status changes must coordinate on the same schedule lock. The proposed active statuses and transaction rules are documented in [Database design](../database-design.md).

## 7. External service sequence

```mermaid
sequenceDiagram
    actor Tourist
    participant UI as Tourist website
    participant API as Tour API
    participant Client as Provider client
    participant Provider as Confirmed external provider
    Tourist->>UI: Request reservation
    UI->>API: Submit request
    API->>Client: Validate and translate request
    Client->>Provider: Call confirmed contract
    alt Provider succeeds
        Provider-->>Client: Confirmation
        Client-->>API: Normalized result
        API-->>UI: Show provider confirmation
    else Failure or timeout
        Client-->>API: Error or uncertain outcome
        API-->>UI: Show accurate status and guidance
    end
```

A timeout can leave a reservation outcome unknown. Avoid automatic retries of booking requests unless the provider supports safe idempotency. Mock responses must be labeled.

## 8. Class diagram

```mermaid
classDiagram
    class User
    class GuideProfile
    class Place
    class TourPlan
    class TourPackage
    class TourSchedule
    class GuideAssignment
    class Booking
    class Participant
    class BookingService
    class ProviderClient {
      <<interface>>
      +request(operation, data)
    }
    class HotelServiceClient
    class RestaurantServiceClient
    class TaxiServiceClient
    User "1" --> "0..1" GuideProfile
    GuideProfile "1" --> "0..*" TourPlan : owns
    TourPlan "1" --> "0..*" TourPackage
    TourPackage "0..*" --> "0..*" Place
    TourPackage "1" --> "0..*" TourSchedule
    TourSchedule "1" --> "0..*" GuideAssignment
    GuideProfile "1" --> "0..*" GuideAssignment
    User "1" --> "0..*" Booking
    TourSchedule "1" --> "0..*" Booking
    Booking "1" --> "1..*" Participant
    BookingService ..> Booking
    BookingService ..> TourSchedule
    ProviderClient <|.. HotelServiceClient
    ProviderClient <|.. RestaurantServiceClient
    ProviderClient <|.. TaxiServiceClient
```

This is a logical class view. The interface describes a common client contract; concrete provider operations may differ.

## 9. Conceptual entity relationship diagram

```mermaid
erDiagram
    USERS ||--o| GUIDE_PROFILES : has
    GUIDE_PROFILES ||--o{ TOUR_PLANS : owns
    TOUR_PLANS ||--o{ TOUR_PACKAGES : contains
    TOUR_PACKAGES ||--o{ PACKAGE_PLACES : includes
    PLACES ||--o{ PACKAGE_PLACES : appears_in
    TOUR_PACKAGES ||--o{ TOUR_SCHEDULES : has
    TOUR_SCHEDULES ||--o{ GUIDE_ASSIGNMENTS : has
    GUIDE_PROFILES ||--o{ GUIDE_ASSIGNMENTS : receives
    USERS ||--o{ BOOKINGS : makes
    TOUR_SCHEDULES ||--o{ BOOKINGS : receives
    BOOKINGS ||--|{ PARTICIPANTS : includes
    USERS {
      bigint id PK
      string email UK
      string password_hash
      string role
    }
    GUIDE_PROFILES {
      bigint id PK
      bigint user_id FK,UK
      text professional_details
    }
    PLACES {
      bigint id PK
      string name
      string city
      string country
    }
    TOUR_PLANS {
      bigint id PK
      bigint guide_id FK
      string title
    }
    TOUR_PACKAGES {
      bigint id PK
      bigint plan_id FK
      decimal price_per_person
      string currency
      int duration_minutes
    }
    PACKAGE_PLACES {
      bigint package_id PK,FK
      bigint place_id PK,FK
    }
    TOUR_SCHEDULES {
      bigint id PK
      bigint package_id FK
      datetime starts_at
      datetime ends_at
      int capacity
      string status
    }
    GUIDE_ASSIGNMENTS {
      bigint schedule_id PK,FK
      bigint guide_id PK,FK
    }
    BOOKINGS {
      bigint id PK
      bigint user_id FK
      bigint schedule_id FK
      string status
      decimal price_per_person
      string currency
    }
    PARTICIPANTS {
      bigint id PK
      bigint booking_id FK
      string full_name
    }
```

The ERD shows core relationships and selected attributes. The [database design](../database-design.md) and [SQL schema](../../database/tour_management.sql) define complete columns, constraints, indexes, deletion rules and data types.

## 10. REST API architecture

```mermaid
flowchart LR
    Client[Browser or group client] --> Apache[Apache or hosting web server]
    Apache --> Router[Core PHP router]
    Router --> Middleware[Parsing, authentication and authorization]
    Middleware --> Controller[Controller]
    Controller --> Service[Domain service]
    Service --> Model[PDO prepared statements]
    Model --> DB[(MySQL)]
    Service --> ClientLayer[External provider client]
    ClientLayer --> Provider[External API]
```

## 11. Service integration architecture

```mermaid
flowchart TD
    API[Tour Management API] --> H[Hotel client]
    API --> R[Restaurant client]
    API --> T[Taxi client]
    H --> HP[Hotel service]
    R --> RP[Restaurant service]
    T --> TP[Taxi service]
    H -.-> HM[Labeled hotel mock]
    R -.-> RM[Labeled restaurant mock]
    T -.-> TM[Labeled taxi mock]
```

Each client has its own configurable base URL, timeout and confirmed contract. Mocks are explicitly enabled for development and cannot confirm real reservations. Travel-agency ticket integration is pending teacher clarification.
