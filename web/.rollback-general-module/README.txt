Rollback snapshot — NOT loaded by the app (HTTP denied).
See web/.rollback-README.txt

Module: web/modules/general/
Snapshot: .rollback-general-module/

Restore (emergency only, from php/web/):
  cp .rollback-general-module/*.php .
  rm -rf modules/general
  php routes/regenerate.php

Prefer git checkout instead when possible.
