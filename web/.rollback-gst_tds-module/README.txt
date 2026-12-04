Rollback snapshot — NOT loaded by the app (HTTP denied).
See web/.rollback-README.txt

Module: web/modules/gst_tds/
Snapshot: .rollback-gst_tds-module/

Restore (emergency only, from php/web/):
  cp .rollback-gst_tds-module/*.php .
  rm -rf modules/gst_tds
  php routes/regenerate.php

Prefer git checkout instead when possible.
