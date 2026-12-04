Rollback snapshot — NOT loaded by the app (HTTP denied).
See web/.rollback-README.txt

Module: web/modules/billing/
Snapshot: .rollback-billing-module/

Restore (emergency only, from php/web/):
  cp .rollback-billing-module/*.php .
  rm -rf modules/billing
  php routes/regenerate.php

Prefer git checkout instead when possible.
