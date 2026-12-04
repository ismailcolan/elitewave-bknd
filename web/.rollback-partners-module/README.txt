Rollback snapshot — NOT loaded by the app (HTTP denied).
See web/.rollback-README.txt

Module: web/modules/partners/
Snapshot: .rollback-partners-module/

Restore (emergency only, from php/web/):
  cp .rollback-partners-module/*.php .
  rm -rf modules/partners
  php routes/regenerate.php

Prefer git checkout instead when possible.
