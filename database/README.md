# RouteWise database migration

Standalone Node.js script that prepares the `routewise_db` MySQL/MariaDB
database used by the RouteWise PHP application.

It is **idempotent**: it creates the database if needed, creates only the
tables that are missing, and never drops or overwrites existing tables or data.

## Run

```bash
cd database
npm install
npm run migrate
```

Or, if `mysql2` is already available:

```bash
node database/migrate.js
```

Use `node migrate.js --help` to see the available options.

## Configuration

The script reads these environment variables (defaults match
`app/config/database.php`):

| Variable | Default        | Description          |
| -------- | -------------- | -------------------- |
| `DB_HOST`| `127.0.0.1`    | MySQL host           |
| `DB_PORT`| `3306`         | MySQL port           |
| `DB_USER`| `root`         | MySQL user           |
| `DB_PASS`| *(empty)*      | MySQL password       |
| `DB_NAME`| `routewise_db` | Database to migrate  |

Example with a password:

```bash
DB_USER=root DB_PASS=secret npm run migrate
```

## Tables created

`users`, `drivers`, `vehicles`, `parcels`, `parcel_events`, `routes`,
`deliveries`, `route_stops`, `notifications`, `remember_tokens`.

Tables are created in foreign-key-safe order. The script also checks existing
tables for all expected columns and prints a warning if any are missing; it
does not modify existing tables.
