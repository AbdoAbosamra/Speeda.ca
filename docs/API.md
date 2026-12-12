# Read-only API (v1)

Public directory data for automations (n8n) and the future mobile app.
Code: `routes/api.php`, `app/Http/Controllers/Api/V1/DirectoryController.php`.

## Access

1. Admin › API tokens (`/admin/api-tokens`): create a token named after its user ("n8n").
   It is shown once. Revoke it there at any time.
2. Send it on every request: `Authorization: Bearer <token>`.
3. A token works only while the admin who made it is an active admin.
4. Limits: 60 requests a minute per token. Answers are cached for one hour.

## Endpoints

| GET | Returns |
| --- | --- |
| `/api/v1/categories` | `id`, `slug`, `parent_id`, `is_section`, `names` (en/ar/fr), `url`, `providers_count` |
| `/api/v1/regions` | `key` (e.g. `cluster_ottawa`), `slug`, `name`, `url`, `providers_count` |
| `/api/v1/coverage` | one row per category × region: `category_id`, `region_key`, `providers_count`, `url` |

Counts are the ones the public list shows: active listings of active
accounts, matched by their base city and their active service areas.
No phone, WhatsApp, email or address is ever returned.

## Rules for clients

- Key your data on `id` and region `key`. They never change.
- Slugs and `url` can change (a renamed category). Always take the link from
  the API; never build it by hand. Old links redirect, so following redirects
  also works.

## n8n

HTTP Request node, method GET, authentication "Header Auth" with name
`Authorization` and value `Bearer <token>`. The response is `{ "data": [...], "meta": {...} }`.
