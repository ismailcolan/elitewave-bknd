Rollback snapshot — NOT loaded by the app (HTTP denied).
See web/.rollback-README.txt

Module: web/modules/marketing/
Snapshot: .rollback-marketing-module/

Restore (emergency only, from php/web/):
  cp .rollback-marketing-module/*.php .
  rm -rf modules/marketing
  php routes/regenerate.php

Prefer git checkout instead when possible.
