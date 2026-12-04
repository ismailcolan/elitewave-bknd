Rollback snapshot — NOT loaded by the app (HTTP denied).
See web/.rollback-README.txt

Module: web/modules/booking/
Snapshot: .rollback-booking-module/

Restore (emergency only, from php/web/):
  cp .rollback-booking-module/*.php .
  rm -rf modules/booking
  php routes/regenerate.php

Prefer git checkout instead when possible.
