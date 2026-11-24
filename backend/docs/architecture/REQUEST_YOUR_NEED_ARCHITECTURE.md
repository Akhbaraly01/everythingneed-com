# Request Your Need — Architecture Document

**Date:** 2026-11-10

---

## 1. Overview

"Request Your Need" is the global customer-facing mechanism for users to submit custom service requests that don't fit the standard browse-and-purchase flow. It is distinct from the admin "Publish Need" action, which is when a category admin publishes an approved need to the public marketplace.

### Key Distinction

| Action | Actor | Purpose |
|---|---|---|
| **Request Your Need** | Customer | Submit a custom request for something they need |
| **Publish Need** | Category Admin | Publish an approved need to the marketplace |

---

## 2. Data Model

### 2.1 NeedCategory (hierarchical)

```
need_categories
├── id (UUID, PK)
├── name
├── slug (unique)
├── description
├── icon
├── color
├── sort_order
├── parent_id (UUID, FK → need_categories.id, nullable)
├── service_category_id (UUID, FK → service_categories.id, nullable)
├── form_schema (JSON — array of field definitions)
├── form_schema_version (int)
├── requires_image (boolean)
├── requires_verified_provider (boolean)
├── is_active (boolean)
├── timestamps
├── soft_deletes
```

### 2.2 NeedRequest

```
need_requests
├── id (UUID, PK)
├── user_id (UUID, FK → users.id)
├── category_id (UUID, FK → need_categories.id)
├── request_number (unique, e.g. NR-FLT-001)
├── title
├── description
├── subcategory
├── status (enum: draft, submitted, under_review, published, matched, in_progress, completed, cancelled)
├── visibility (enum: private, public)
├── currency
├── pricing_basis (enum: fixed, quote, negotiable)
├── location
├── is_remote (boolean)
├── is_asap (boolean)
├── answers (JSON — form field answers)
├── form_schema_version (int)
├── timestamps
├── soft_deletes
```

### 2.3 NeedItem (admin-published marketplace items)

```
need_items
├── id (UUID, PK)
├── category_id (UUID, FK → need_categories.id)
├── name
├── slug
├── description
├── price (nullable — null for quote-based)
├── status (enum: draft, published, archived)
├── is_available (boolean)
├── published_at
├── deliverables
├── requirements
├── estimated_duration
├── cancellation_terms
├── timestamps
├── soft_deletes
```

### 2.4 Hierarchy Example

```
NeedCategory: Transportation (slug: transportation, parent: null)
├── NeedCategory: Flight Services (slug: flight-services, parent: transportation)
├── NeedCategory: Passenger Transport (slug: passenger-transport, parent: transportation)
├── NeedCategory: Moving & Relocation (slug: moving-services, parent: transportation)
├── NeedCategory: Delivery & Logistics (slug: delivery-logistics, parent: transportation)
└── NeedCategory: Vehicle & Equipment Hire (slug: vehicle-equipment-hire, parent: transportation)

NeedCategory: Building Services (slug: building-services, parent: null)
├── NeedCategory: Electrical (slug: electrical, parent: building-services)
├── NeedCategory: Plumbing (slug: plumbing, parent: building-services)
├── NeedCategory: Carpentry (slug: carpentry, parent: building-services)
└── ...
```

---

## 3. Request Lifecycle

```
Customer submits "Request Your Need"
    │
    ▼
NeedRequest created (status: submitted)
    │
    ▼
CategoryAdminResolver resolves admin
    │  1. Exact: user assigned to this category
    │  2. Ancestor: user assigned to parent category
    │  3. Platform: platform-level admin
    │
    ▼
Admin reviews request (status: under_review)
    │
    ├── If unavailable on platform → Admin publishes as NeedItem (status: published)
    │       │
    │       ▼
    │   NeedItem visible on marketplace
    │       │
    │       ▼
    │   Providers can contact customer via:
    │       ├── Live chat (Workroom)
    │       ├── Contact form (CategoryAdminContact component)
    │       └── Image attachment (if requires_image = true)
    │
    └── If available → Admin matches to existing provider/item
            │
            ▼
        NeedRequest status: matched → in_progress → completed
```

---

## 4. Dynamic Forms

### 4.1 Form Schema Structure

Each NeedCategory stores a `form_schema` JSON array:

```json
[
  {
    "key": "trip_type",
    "label": "Trip type",
    "type": "select",
    "required": true,
    "options": ["One-way", "Return", "Multi-city"]
  },
  {
    "key": "origin_airport",
    "label": "Origin city or airport code",
    "type": "text",
    "required": true
  },
  {
    "key": "departure_date",
    "label": "Departure date",
    "type": "date",
    "required": true
  }
]
```

### 4.2 Field Types

| Type | HTML Element | Validation |
|---|---|---|
| text | `<input type="text">` | string, max 255 |
| textarea | `<textarea>` | string, max 5000 |
| number | `<input type="number">` | numeric |
| date | `<input type="date">` | date format |
| select | `<select>` | must be in options |
| boolean | `<input type="checkbox">` | boolean |

### 4.3 Frontend Rendering

`resources/js/pages/needs/Request.tsx` dynamically renders the form based on the category's `form_schema`. The form is versioned via `form_schema_version` to handle schema evolution.

---

## 5. Privacy Separation

### Customer Requests vs Admin-Published Needs

| Aspect | NeedRequest (customer) | NeedItem (admin-published) |
|---|---|---|
| Created by | Customer | Category admin |
| Visibility | Private until published | Public marketplace |
| Contact | Via workroom/chat | Direct contact form |
| Personal info | Protected — only admin sees | Public — no customer PII |
| Image upload | Per category `requires_image` | Admin-curated images |

### Privacy Enforcement

- `NeedRequest.visibility` defaults to `private`
- Only the requesting user and resolved category admins can see a NeedRequest
- When admin publishes a NeedItem, it contains no customer PII
- Provider contact happens through the platform's messaging system, not direct contact info

---

## 6. Image Upload Policy

### Per-Category Control

`NeedCategory.requires_image` (boolean) controls whether image upload is mandatory:

```php
// NeedRequestController enforcement
if ($category->requires_image && empty($request->input('photos'))) {
    return response()->json([
        'message' => 'At least one photo is required for this category.',
    ], 422);
}
```

### Categories with `requires_image = true`

Set by `NeedCategoryPhotoPolicySeeder`:
- Building Services subcategories (electrical, plumbing, etc.)
- Vehicle Repair (damage documentation)
- Real Estate (property photos)

### Upload Mechanism

`NeedAttachmentController` handles file uploads:
- Multiple images per request
- Stored via the `Upload` module
- Attached to the NeedRequest via `need_attachments` table
- Visible only to the requesting user and resolved admins

---

## 7. Category Admin Resolution

### `Modules/Needs/Services/CategoryAdminResolver.php`

```php
class CategoryAdminResolver
{
    public function resolve(NeedCategory $category): Collection
    {
        // 1. Exact match — users assigned to this specific category
        $exact = $this->findAdminsForCategory($category);
        if ($exact->isNotEmpty()) {
            return $exact;
        }

        // 2. Ancestor match — users assigned to a parent category
        $ancestor = $this->findAdminsForAncestors($category);
        if ($ancestor->isNotEmpty()) {
            return $ancestor;
        }

        // 3. Platform fallback — platform-level admins
        return $this->findPlatformAdmins();
    }
}
```

### Admin Assignment

Users are assigned as category admins via the `category_admin` role or through direct `category_admins` table assignment:
- `category_admins.user_id` → user
- `category_admins.category_id` → NeedCategory
- Supports both exact and inherited (ancestor) assignments

---

## 8. API Endpoints

| Method | Route | Purpose |
|---|---|---|
| GET | `/needs/categories` | List all categories (hierarchical) |
| GET | `/needs/categories/{slug}` | Get category with form_schema |
| POST | `/needs/request` | Submit a Request Your Need |
| GET | `/needs/request/{id}` | View request (owner + admin only) |
| GET | `/needs/my` | List user's own requests |
| POST | `/needs/{requestId}/attachments` | Upload image attachment |
| GET | `/needs/{requestId}/attachments` | List attachments (owner + admin) |
| POST | `/needs/{requestId}/workroom` | Send message in workroom |
| GET | `/needs/{requestId}/workroom` | List workroom messages |

### Frontend Routes

| Path | Component |
|---|---|
| `/needs` | Needs index (all categories) |
| `/needs/{slug}` | Category page with items + request CTA |
| `/needs/request?category={slug}` | Dynamic request form |
| `/needs/my` | User's requests overview |
| `/needs/my/{id}` | Request detail + workroom |

---

## 9. Integration Points

### Flight Services Integration

- `/needs/request?category=flight-services` — custom flight request form
- `FlightShell.tsx` includes "Request Your Need" CTA when search yields no results
- `flights/Results.tsx` includes "Request Your Need" link for custom itineraries
- `flights/Show.tsx` includes "Request Your Need" for special requirements

### Vehicles Integration

- `vehicles/Index.tsx` — "Request Your Need" for custom vehicle requirements
- `vehicles/Show.tsx` — "Request Your Need" for specific vehicle enquiry
- `vehicles/SpareParts.tsx` — "Request Your Need" for hard-to-find parts
- `vehicles/RepairBooking.tsx` — "Request Your Need" for repair services

### Transportation Integration

- `transportation/Index.tsx` — "Request Your Need" for all transport verticals
- Custom request route: `/transportation/custom-request?lane={category}`

### Building Services Integration

- `building-services/Index.tsx` — "Request Your Need" for all building services
- Per-subcategory request forms via category form_schema

---

## 10. Future Enhancements

| Enhancement | Priority | Description |
|---|---|---|
| AI-powered need matching | Medium | Auto-match requests to providers based on form answers |
| SMS notifications | Medium | Notify admins and providers via SMS |
| Multi-language forms | Low | Translate form_schema labels |
| Category analytics | Medium | Track request volume per category |
| Provider auto-invite | Medium | Automatically invite relevant providers to new requests |
