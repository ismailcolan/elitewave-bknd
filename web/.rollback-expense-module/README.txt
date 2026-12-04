Rollback snapshot — NOT loaded by the app (HTTP denied).
See web/.rollback-README.txt

Module: web/modules/expense/
Snapshot: .rollback-expense-module/

Restore (emergency only, from php/web/):
  cp .rollback-expense-module/*.php .
  rm -rf modules/expense
  php routes/regenerate.php

Prefer git checkout instead when possible.
