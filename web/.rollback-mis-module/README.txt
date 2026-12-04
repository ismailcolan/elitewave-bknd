Rollback snapshot — NOT loaded by the app (HTTP denied).
See web/.rollback-README.txt

Module: web/modules/mis/
Snapshot: .rollback-mis-module/

Restore (emergency only, from php/web/):
  cp .rollback-mis-module/*.php .
  rm -rf modules/mis
  php routes/regenerate.php

Prefer git checkout instead when possible.
