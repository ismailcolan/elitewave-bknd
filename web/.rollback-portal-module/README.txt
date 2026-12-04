Rollback snapshot — NOT loaded by the app (HTTP denied).
See web/.rollback-README.txt

Module: web/modules/portal/
Snapshot: .rollback-portal-module/

Restore (emergency only, from php/web/):
  cp .rollback-portal-module/*.php .
  rm -rf modules/portal
  php routes/regenerate.php

Prefer git checkout instead when possible.
