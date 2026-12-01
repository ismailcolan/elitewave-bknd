# Customer login (CL), My Bookings, and Track Shipment

## Account linking

| Item | Value |
|------|--------|
| Role | `users.role = 'CL'` |
| Client link | `users.company_name` = `client.client_id` |
| Session scope | `$_SESSION['company_id']` copied from `users.company_name` on every login path |

**Activate a customer**

1. **Client List** → **Enable customer login** (user-plus icon), or  
2. **Users** → **Client Company User** → pick client → role **Customer (`CL`)**.

Remember-me (`persistID` cookie) sets `company_id` via `ew_user_session_bootstrap_from_row()` in `login.php` and `index.php`.

## My Bookings

- Menu: **My Bookings** → `transaction_list.php`
- Data: partition tables `transaction_{1-4}_{YYYY}` where `consigner` OR `consignee` = session client id
- Do not use `transaction.client_id` alone for ownership

## Track Shipment

- From list: **Track Shipment** → `track_consignment.php?grn_no=…`
- Logged-in scoped users: server enforces consigner/consignee match (`ew_client_booking_scope_sql`)
- Public API: `api/public/track_consignment.php` unchanged (GRN + tracking code, no session)

## Helpers

`web/include/client_booking_access.php`

- `ew_client_booking_scope_sql()`
- `ew_client_owns_booking()`
- `ew_client_deny_unless_owns_booking()` — used on `transaction_pdf.php`
- `ew_user_session_bootstrap_from_row()`