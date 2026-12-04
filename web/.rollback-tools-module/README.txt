Rollback snapshot — NOT loaded by the app (HTTP denied).
See web/.rollback-README.txt

Module: web/modules/tools/
Snapshot: .rollback-tools-module/

Restore (emergency only, from php/web/):
  cp .rollback-tools-module/*.php .
  rm -rf modules/tools
  php routes/regenerate.php

Prefer git checkout instead when possible.
