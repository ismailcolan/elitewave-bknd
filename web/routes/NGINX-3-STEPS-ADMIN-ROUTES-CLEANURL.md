# Elite Wave ERP — Nginx 3-Step Setup Guide

**Target server:** `elitewave360.in`  
**Active Nginx config file:** `/etc/nginx/sites-enabled/elitewave360.in.conf`  
*(Note: `sites-enabled/elitewave360.in.conf` is a standalone file, not a symlink to `sites-available/`. Always edit `sites-enabled/`.)*  
**PHP-FPM socket:** `unix:/run/php/elitewave360-php74.sock`  
**App folder on disk (do not rename):** `/home/elitewave360/public_html/php/web/`

---

## Before You Start (Backup)

```bash
sudo cp /etc/nginx/sites-enabled/elitewave360.in.conf /etc/nginx/sites-enabled/elitewave360.in.conf.bak
```

Place each step's block inside the `server { ... }` block, right **above**:

```nginx
location ~ ^/(web|user|api|includes|MD|plivo_sms|secure_payment|stats|swift_mailer|test|test_phonepe|Twillio)/ {
```

---

## Step 1: Point `/admin/` URL to `php/web/` (URL Change Only)

Maps `https://elitewave360.in/admin/...` to `/home/elitewave360/public_html/php/web/` without changing folder names or Git history.

```nginx
location = /admin { return 301 /admin/; }

location ^~ /admin/ {
    alias /home/elitewave360/public_html/php/web/;
    index login.php index.php index.html;

    location ~ ^/admin/(.+\.php)$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/elitewave360-php74.sock;
        fastcgi_param SCRIPT_FILENAME /home/elitewave360/public_html/php/web/$1;
    }
}
```

### Test & Reload

```bash
sudo nginx -t && sudo systemctl reload nginx
```

### Verify Step 1

- `https://elitewave360.in/admin/login.php` -> HTTP 200
- `https://elitewave360.in/admin/expense_gcn_list.php` -> HTTP 200

*(Optional: to redirect old `/web/` bookmarks to `/admin/`, add `location ~ ^/web/(.*)$ { return 301 /admin/$1; }` once Step 1 is verified.)*

---

## Step 2: Add Module-Wise `routes/dispatch.php` Routing (Remove Root `T` Symlinks)

Once Step 1 works, **replace** the `location ^~ /admin/ { ... }` block with this.  
This supports **module-prefixed URLs** like `/admin/expense/debit_note_list.php` (and keeps top-level `/admin/login.php` and `/admin/debit_note_list.php` working):

```nginx
location ^~ /admin/ {
    alias /home/elitewave360/public_html/php/web/;
    index login.php index.php index.html;

    # 1. Module-wise URLs: /admin/{module}/{script}.php -> routes/dispatch.php
    location ~ ^/admin/(billing|booking|dashboard|expense|general|gst_tds|marketing|mis|partners|portal|tools)/([^/]+\.php)$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/elitewave360-php74.sock;
        fastcgi_param SCRIPT_FILENAME /home/elitewave360/public_html/php/web/routes/dispatch.php;
        fastcgi_param QUERY_STRING "ew_module=$1&ew_script=$2&$query_string";
    }

    # 2. Top-level /admin/foo.php -> web/foo.php if real file exists, else routes/dispatch.php
    location ~ ^/admin/([^/]+\.php)$ {
        set $ew_script $1;
        set $ew_file /home/elitewave360/public_html/php/web/routes/dispatch.php;
        set $ew_qs "ew_script=$ew_script&$query_string";
        if (-f /home/elitewave360/public_html/php/web/$ew_script) {
            set $ew_file /home/elitewave360/public_html/php/web/$ew_script;
            set $ew_qs $query_string;
        }
        include fastcgi_params;
        fastcgi_pass unix:/run/php/elitewave360-php74.sock;
        fastcgi_param SCRIPT_FILENAME $ew_file;
        fastcgi_param QUERY_STRING $ew_qs;
    }

    # 3. Subfolder PHP under /admin/ (e.g. /admin/api/public/chat_quote.php)
    location ~ ^/admin/(.+\.php)$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/elitewave360-php74.sock;
        fastcgi_param SCRIPT_FILENAME /home/elitewave360/public_html/php/web/$1;
    }
}
```

### Test & Reload

```bash
sudo nginx -t && sudo systemctl reload nginx
```

### Remove Root `T` Symlinks (App Server)

```bash
EW_NO_ROOT_LINKS=1 php /home/elitewave360/public_html/php/web/routes/regenerate.php
```

### Verify Step 2

- `https://elitewave360.in/admin/login.php` -> HTTP 200
- `https://elitewave360.in/admin/expense/debit_note_list.php` -> HTTP 200
- `https://elitewave360.in/admin/billing/credit_note_list.php` -> HTTP 200
- `https://elitewave360.in/admin/expense_gcn_list.php` -> HTTP 200 (legacy flat URL still works)

---

## Step 3: Enable Extensionless URLs (Final Block — Replaces Step 2)

Once Step 2 works, **replace the entire** `location ^~ /admin/ { ... }` block (from Step 2) with this **complete** block. It is the final version and already includes all Step 2 module URLs, so do not keep the Step 2 block alongside it.

It supports:

| URL type | Example | Result |
|---|---|---|
| Module + `.php` | `/admin/expense/debit_note_list.php` | `routes/dispatch.php` |
| Module, no `.php` | `/admin/expense/debit_note_list` | `routes/dispatch.php` |
| Top-level, no `.php` | `/admin/expense_gcn_list` | `web/expense_gcn_list.php` or `routes/dispatch.php` |
| Top-level `.php` | `/admin/expense_gcn_list.php` | same as above |
| Subfolder `.php` | `/admin/api/public/chat_quote.php` | direct |
| Static files | `/admin/images/elw_360_32_32-1.png` | served as files |
| Internal folders | `/admin/modules/...`, `/admin/routes/...`, `/admin/include/...`, `/admin/unused/...` | HTTP 404 |
| Hidden folders | `/admin/.rollback-billing-module/...`, `/admin/.htaccess` | HTTP 404 |

```nginx
location = /admin { return 301 /admin/; }

location ^~ /admin/ {
    alias /home/elitewave360/public_html/php/web/;
    index login.php index.php index.html;

    # 0. Block internal folders and hidden files (must stay first)
    location ~ ^/admin/(modules|routes|include|unused)/ {
        return 404;
    }
    location ~ /\. {
        return 404;
    }

    # 1. Module URL with .php: /admin/booking/delivery_status.php
    location ~ ^/admin/(billing|booking|dashboard|expense|general|gst_tds|marketing|mis|partners|portal|tools)/([^/]+\.php)$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/elitewave360-php74.sock;
        fastcgi_param SCRIPT_FILENAME /home/elitewave360/public_html/php/web/routes/dispatch.php;
        fastcgi_param QUERY_STRING "ew_module=$1&ew_script=$2&$query_string";
    }

    # 2. Module URL without .php: /admin/booking/delivery_status
    location ~ ^/admin/(billing|booking|dashboard|expense|general|gst_tds|marketing|mis|partners|portal|tools)/([A-Za-z0-9_\-]+)$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/elitewave360-php74.sock;
        fastcgi_param SCRIPT_FILENAME /home/elitewave360/public_html/php/web/routes/dispatch.php;
        fastcgi_param QUERY_STRING "ew_module=$1&ew_script=$2.php&$query_string";
    }

    # 3. Top-level URL without .php: /admin/expense_gcn_list
    location ~ ^/admin/([A-Za-z0-9_\-]+)$ {
        set $ew_slug $1;
        if (-d /home/elitewave360/public_html/php/web/$ew_slug) {
            return 301 /admin/$ew_slug/;
        }
        set $ew_script "${ew_slug}.php";
        set $ew_file /home/elitewave360/public_html/php/web/routes/dispatch.php;
        set $ew_qs "ew_script=$ew_script&$query_string";
        if (-f /home/elitewave360/public_html/php/web/$ew_script) {
            set $ew_file /home/elitewave360/public_html/php/web/$ew_script;
            set $ew_qs $query_string;
        }
        include fastcgi_params;
        fastcgi_pass unix:/run/php/elitewave360-php74.sock;
        fastcgi_param SCRIPT_FILENAME $ew_file;
        fastcgi_param QUERY_STRING $ew_qs;
    }

    # 4. Top-level .php URL: /admin/expense_gcn_list.php
    location ~ ^/admin/([^/]+\.php)$ {
        set $ew_script $1;
        set $ew_file /home/elitewave360/public_html/php/web/routes/dispatch.php;
        set $ew_qs "ew_script=$ew_script&$query_string";
        if (-f /home/elitewave360/public_html/php/web/$ew_script) {
            set $ew_file /home/elitewave360/public_html/php/web/$ew_script;
            set $ew_qs $query_string;
        }
        include fastcgi_params;
        fastcgi_pass unix:/run/php/elitewave360-php74.sock;
        fastcgi_param SCRIPT_FILENAME $ew_file;
        fastcgi_param QUERY_STRING $ew_qs;
    }

    # 5. Other PHP under /admin/ (e.g. /admin/api/public/chat_quote.php)
    location ~ ^/admin/(.+\.php)$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/elitewave360-php74.sock;
        fastcgi_param SCRIPT_FILENAME /home/elitewave360/public_html/php/web/$1;
    }
}
```

### Test & Reload

```bash
sudo nginx -t && sudo systemctl reload nginx
```

### Verify Step 3

- `https://elitewave360.in/admin/login` -> HTTP 200
- `https://elitewave360.in/admin/dashboard` -> HTTP 200
- `https://elitewave360.in/admin/expense_gcn_list` -> HTTP 200
- `https://elitewave360.in/admin/expense_gcn_list.php` -> HTTP 200 (still works for existing links/AJAX)
- `https://elitewave360.in/admin/expense/debit_note_list` -> HTTP 200
- `https://elitewave360.in/admin/expense/debit_note_list.php` -> HTTP 200
- `https://elitewave360.in/admin/images/elw_360_32_32-1.png` -> HTTP 200 (static assets)
- `https://elitewave360.in/admin/modules/expense/pages/debit_note_list.php` -> HTTP 404 (blocked)
- `https://elitewave360.in/admin/routes/dispatch.php` -> HTTP 404 (blocked)

---

## Rollback

```bash
sudo cp /etc/nginx/sites-enabled/elitewave360.in.conf.bak /etc/nginx/sites-enabled/elitewave360.in.conf
sudo nginx -t && sudo systemctl reload nginx
```

If you removed root symlinks in Step 2 and need them back:

```bash
php /home/elitewave360/public_html/php/web/routes/regenerate.php
```
