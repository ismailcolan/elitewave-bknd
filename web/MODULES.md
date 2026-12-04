# Elite Wave ERP – folder layout

Public URL: `https://elitewave360.in/admin/` (on disk folder is still `php/web/` — see `routes/NGINX-ADMIN-URL-FOR-IT.txt`)

| Path | Purpose |
|------|---------|
| `modules/` | All screen logic (`pages`, `ajax`, `export`, `pdf` per menu module) |
| `routes/` | `ew_app_routes.php` + `dispatch.php` + `regenerate.php` only |
| `include/` | connect, menu, shared functions |
| Root hubs only | ~24 files: `login.php`, `fetch_details.php`, `save_details.php`, … (no screen list here) |
| Root symlinks | **Removed** — open `routes/` for screen PHP; Nginx `try_files` required (see `routes/NGINX-REQUIRED-now.txt`) |

## Modules (menu)

`dashboard`, `expense`, `marketing`, `booking`, `billing`, `gst_tds`, `mis`, `partners`, `portal`, `tools`, `general`

## After adding a file under `modules/`

```bash
php web/routes/regenerate.php
```

Optional root symlinks (if Nginx has no `try_files` to `routes/`):

```bash
EW_ROOT_LINKS=1 php web/routes/regenerate.php
```

## Rollback snapshots

See [.rollback-README.txt](.rollback-README.txt). Folders `.rollback-*` are offline backups only.