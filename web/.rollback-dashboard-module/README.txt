Rollback snapshot — NOT loaded by the app (HTTP denied).
See web/.rollback-README.txt

Module: web/modules/dashboard/
Snapshot: .rollback-dashboard-module/

Restore (emergency only, from php/web/):
  cp .rollback-dashboard-module/*.php .
  rm -rf modules/dashboard
  php routes/regenerate.php

Prefer git checkout instead when possible.
