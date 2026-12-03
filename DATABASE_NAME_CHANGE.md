# Separate IT 107 database

This project now uses **securespace_it107_db**. The existing **securespace_db** is not referenced by the three SQL imports or the default config sample.

## Fresh install
1. Back up any existing databases before importing.
2. In phpMyAdmin, import `database/securespace.sql` first. It creates and selects `securespace_it107_db`.
3. Select `securespace_it107_db`, then import `database/security_monitoring_migration.sql` and `database/final_security.sql`, in that order.
4. Your external `C:/secure-private/config.php` must use `const DB_NAME = 'securespace_it107_db';`. A pre-existing private config is NOT overwritten by this ZIP.
5. Do not delete or rename your old `securespace_db`.
