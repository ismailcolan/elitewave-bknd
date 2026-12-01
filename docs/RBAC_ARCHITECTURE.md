# EliteWave 360 — RBAC Architecture & Implementation Plan

**Branch:** `feature/rbac` (staging: `elitewave360.colanapps.in`)  
**Scope:** Staging only — live (`elitewave360.in`) is separate and was not changed for this work.

---

## 1. Goal

Replace hardcoded role checks (`if role == AD`, `if role == DR`, …) with a **Role-Based Access Control (RBAC)** matrix so Super Admin can control, per role:

| Layer | Controls |
|--------|----------|
| **Module** | Show/hide whole sidebar modules (e.g. Bookings, Expense) |
| **Screen** | Show/hide individual pages inside a module |
| **Action** | Create / Edit / Delete on each screen |

---

## 2. Roles

| Code | Label | Notes |
|------|--------|--------|
| `SA` | Super Admin | Always full access; matrix not editable |
| `AD` | Admin | Configurable via Role Permissions |
| `EX` | Executive | Legacy `USER` maps to `EX` |
| `DR` | Driver | Configurable |
| `CL` | Customer | Configurable |

Source of role on login: `users.role` → `$_SESSION['role']` → normalized via `rbac_normalize_role()`.

---

## 3. Architecture Overview

```
┌─────────────────────────────────────────────────────────────┐
│  Super Admin UI: role_permissions.php                       │
│  (module accordion + screen toggles + sticky Save)          │
└───────────────────────────┬─────────────────────────────────┘
                            │ POST JSON
                            ▼
┌─────────────────────────────────────────────────────────────┐
│  rbac_api.php  →  rbac_save.php                             │
│  Saves module + screen permissions, bumps perm version      │
└───────────────────────────┬─────────────────────────────────┘
                            │
                            ▼
┌─────────────────────────────────────────────────────────────┐
│  MySQL (staging DB): ew_* RBAC tables                       │
└───────────────────────────┬─────────────────────────────────┘
                            │ load once / when version changes
                            ▼
┌─────────────────────────────────────────────────────────────┐
│  Session cache                                              │
│  $_SESSION['rbac_modules'], ['rbac_screens'],               │
│  ['rbac_module_menu'], ['rbac_perm_version']                │
└───────────────────────────┬─────────────────────────────────┘
                            │
        ┌───────────────────┼───────────────────┐
        ▼                   ▼                   ▼
   menu.php            Page UI              save_details /
   ew_rbac_mod()       ew_rbac_can_*()      expense_*_data
   ew_rbac_show()      (Create/Edit/Delete) rbac_guard_form_*
```

---

## 4. File Structure

| File | Responsibility |
|------|----------------|
| `web/include/rbac_config.php` | Role labels, normalize, display helpers |
| `web/include/rbac_matrix.php` | Module names, screen catalog, default matrix + screen overrides |
| `web/include/rbac_schema.php` | Table create/seed, settings get/set, **request caches** |
| `web/include/rbac.php` | Runtime: load session, permission checks, menu/CRUD helpers, form guard |
| `web/include/rbac_save.php` | Persist module + screen matrix from API |
| `web/rbac_api.php` | JSON API: get/save matrix, enforce flag |
| `web/rbac_install.php` | Install / repair schema |
| `web/role_permissions.php` | Super Admin matrix UI |
| `web/include/connect.php` | Bootstraps RBAC + optional page guard |
| `web/include/menu.php` | Menu visibility via `ew_rbac_mod` / `ew_rbac_show` only |
| `web/include/css_js.php` | Injects `EW_RBAC` flags + CSS to hide Create/Edit/Delete |

---

## 5. Database Schema

| Table | Purpose |
|-------|---------|
| `ew_app_role` | Role codes / names |
| `ew_app_module` | Modules (dashboard, marketing, consignment, …) |
| `ew_app_screen` | Screens mapped to modules (`screen_code` = PHP file) |
| `ew_role_permission` | **Module-level** View/Create/Edit/Delete per role |
| `ew_role_screen_permission` | **Screen-level** overrides per role |
| `ew_rbac_setting` | e.g. `rbac_enforce`, `rbac_perm_version` |
| `ew_super_page` | Super-only pages (Role Permissions, Backup) |

### Permission resolution order

1. Role is `SA` → allow everything  
2. **Module View = OFF** → all screens in that module denied (module is master switch)  
3. Else if screen has override (`use_module_default = 0`) → use screen flags  
4. Else → inherit module flags  

---

## 6. Runtime Behaviour

### 6.1 Menu (always matrix-driven)

- `ew_rbac_mod('consignment')` → show/hide **Bookings** rail (module View)  
- `ew_rbac_show('transactions.php')` → show/hide that link (screen View + parent module View)  
- No legacy `if ($_SESSION['role'] == 'AD')` in menu  

### 6.2 Page access (optional enforce)

- Setting: `rbac_enforce`  
- When **ON**: `rbac_guard_page()` redirects if screen View is denied  
- When **OFF**: direct URL may still open; menu/buttons still follow matrix  

### 6.3 Create / Edit / Delete

- `ew_rbac_flags()` / `ew_rbac_can_create|edit|delete()` from session  
- Global CSS classes: `ew-rbac-no-create`, `ew-rbac-no-edit`, `ew-rbac-no-delete`  
- Key list pages (e.g. expense lists) also gate buttons in PHP  
- `save_details.php` + expense APIs block denied actions server-side  

### 6.4 Performance

- Cache `rbac_tables_ready` and settings **per request** (avoid hundreds of `SHOW TABLES`)  
- Permissions loaded into session; reload when `rbac_perm_version` changes after Save  

---

## 7. UI — Role Permissions

- Role tabs: SA (fixed) / Admin / Executive / Driver / Customer  
- Search on the **right** of the tab row  
- **Accordion modules** (closed by default); expand to edit screens  
- Module toggles = master; screen toggles = fine-grained  
- **Sticky Save permissions** bar (offset so it does not cover the fixed sidebar)  

---

## 8. Implementation Plan (what was done)

### Phase A — Foundation

1. Create `feature/rbac` on staging; keep live untouched  
2. Add schema + seed (`rbac_schema`, `rbac_matrix`)  
3. Add runtime helpers (`rbac.php`) with SA full access  
4. Wire `connect.php` to load session + optional page guard  

### Phase B — Menu = RBAC only

1. Remove SA→AD / EX→USER menu aliasing and role `if`s  
2. Drive rails/links with `ew_rbac_mod` / `ew_rbac_show`  
3. Fix Role Permissions link visibility for Super Admin  

### Phase C — Matrix UI

1. Build `role_permissions.php` + `rbac_api.php`  
2. Accordion modules, toggles (not checkboxes), sticky Save  
3. Save **all** screen toggle states (so UI matches DB)  
4. Module View OFF clears/hides whole module (including stale screen overrides)  

### Phase D — CRUD actions

1. Inject page flags via `css_js.php`  
2. Hide Create / Edit / Delete in UI when unchecked  
3. Guard `save_details` + expense data endpoints  

### Phase E — Performance & polish

1. Cache table/setting lookups  
2. Session version bump on Save so Admin sessions refresh without re-login  
3. Sticky sidebar + sticky Save layout on Role Permissions page  

---

## 8. Modules in catalog

| Module code | Menu label |
|-------------|------------|
| `dashboard` | Dashboard |
| `marketing` | Marketing |
| `consignment` | Bookings |
| `expense` | Expense |
| `invoice` | Invoicing |
| `mis` | MIS |
| `party` | Customers |
| `portal` | Portal |
| `tools` | Tools |
| `setup` | General |

Screens are listed in `rbac_screen_catalog()` (`rbac_matrix.php`).

---

## 9. How to use (ops)

1. Login as **Super Admin**  
2. Open **Tools → Role Permissions**  
3. Select role (e.g. Admin)  
4. Module View OFF → that module disappears for that role  
5. Module View ON → set screen View/Create/Edit/Delete as needed  
6. Click **Save permissions**  
7. Login as that role → hard refresh (Ctrl+F5)  

---

## 10. Rules to remember

| Rule | Effect |
|------|--------|
| Super Admin | Always full access |
| Module View OFF | Module + all its screens hidden |
| Module View ON | Screen toggles control each page/action |
| Save | Persists modules + every screen row; bumps `rbac_perm_version` |
| Staging vs live | Separate DBs/apps — configure staging RBAC only until promoted |

---

## 11. Suggested next steps (not all done)

- [ ] Gate remaining list/form pages in PHP the same way as expense lists  
- [ ] Expand form_name → screen map in `rbac_guard_form_action` for all masters  
- [ ] Promote `feature/rbac` to live after QA on staging  
- [ ] Optional: re-expose “Block pages without View” (enforce) in UI if needed  

---

*Document generated from the staging `feature/rbac` implementation.*
