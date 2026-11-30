# TollMate

TollMate is a Laravel and MySQL toll route and fare estimator for Java, Indonesia. The calculator uses the official BPJT tariff snapshot stored in MySQL and never invents a fare when a published pair is missing. The current snapshot covers 57 toll roads, 177 locations, 266 gates, 944 directed gate pairs, and 4,720 active tariff rows.

## Requirements

- PHP 8.4.1 or newer, with PDO MySQL enabled
- Composer dependencies from this project
- MySQL or XAMPP MySQL
- Node.js and npm for the first asset build

The Laravel 13 dependencies in the current lock file reject the PHP 7.3 bundled with some older XAMPP installs. Upgrade XAMPP/PHP before running Artisan, Composer scripts, migrations, or Pint.

## Local setup

1. Start Apache and MySQL in XAMPP. The local database `tollmate` has been created for this project.
2. Set `.env` to the local MySQL credentials. The defaults here assume XAMPP's `root` account with no password; adjust them if your MySQL setup differs.
3. Install PHP and JS dependencies if needed, then run:

   ```sh
   composer install
   php artisan migrate:fresh --seed
   npm install
   npm run build
   php artisan serve --host=127.0.0.1 --port=8010
   ```

4. Open `http://127.0.0.1:8010`. On Windows you can also double-click `Jalankan TollMate.bat`, which starts the server on port 8010 and opens the app.

The seeder reads `database/seeders/data/java-toll-tariffs.json` and creates the five vehicle classes, all locations, toll roads, gates, directed gate pairs, and tariffs from the BPJT snapshot. The JSON is generated from the official BPJT publications linked below; no fare is hand-entered in the seeder.

## Data sources

- [Tarif Tol Trans Jawa](https://bpjt.pu.go.id/wp-content/uploads/Tarif-Tol-TransJawa.pdf)
- [Tarif Tol Jabodetabek](https://bpjt.pu.go.id/wp-content/uploads/Tarif-Tol-Jabodetabek.pdf)
- [Tarif Tol Non-Trans](https://bpjt.pu.go.id/wp-content/uploads/Tarif-Tol-Non-Trans.pdf)

Each road stores its latest BPJT decree number and source note. Each tariff stores its source URL and validity date so a fare can be traced back to the published table.

A few BPJT rows publish different fares for opposite directions. The snapshot keeps the source values but normalizes the affected pairs so a return trip does not use an obviously truncated fare: an exact 10x difference is treated as a duplicated zero, and other directional differences use the higher published value. The list of affected pairs is stored in the `corrections` array inside the JSON.

## First admin account

Set `TOLLMATE_ADMIN_NAME`, `TOLLMATE_ADMIN_EMAIL`, and a private `TOLLMATE_ADMIN_PASSWORD` in `.env`, then run `php artisan db:seed`. The seeder promotes or creates that account as an admin. Remove the password value from `.env` after seeding. User registration always creates a regular user.

## Add route data

Use the **Ruang admin** section to add locations, toll roads, gates, directed gate connections, and tariffs. Connection records represent a separately chargeable entry/exit pair. Add one tariff for each vehicle class and validity period. Mark test-only values as demonstration data; verified tariffs require a source URL. The calculator uses the newest tariff that is valid for today's date in Indonesia and shows its source beside the fare. A route will not be shown if one of its required connections has no active tariff for the selected vehicle class.

Admin dropdowns show related road, gate, location, route, and vehicle-class names. You can define curated routes and add their ordered connections under **Detail urutan rute**. When no curated route exists for a location pair, TollMate finds up to three distinct low-fare paths from the active connection graph.

## Main tables

`users`, `vehicle_classes`, `locations`, `toll_roads`, `toll_gates`, `toll_connections`, `toll_tariffs`, `routes`, `route_details`, and `search_histories` are connected with foreign keys. `toll_tariffs` retains valid-from/valid-until dates and source metadata. Search history stores a snapshot of the route result so later tariff edits do not rewrite an earlier search.

```mermaid
erDiagram
    USERS ||--o{ SEARCH_HISTORIES : saves
    LOCATIONS ||--o{ TOLL_GATES : contains
    TOLL_ROADS ||--o{ TOLL_GATES : has
    TOLL_ROADS ||--o{ TOLL_CONNECTIONS : groups
    TOLL_GATES ||--o{ TOLL_CONNECTIONS : entry_gate
    TOLL_GATES ||--o{ TOLL_CONNECTIONS : exit_gate
    TOLL_CONNECTIONS ||--o{ TOLL_TARIFFS : priced_by
    VEHICLE_CLASSES ||--o{ TOLL_TARIFFS : selects
    LOCATIONS ||--o{ ROUTES : origin
    LOCATIONS ||--o{ ROUTES : destination
    ROUTES ||--o{ ROUTE_DETAILS : orders
    TOLL_CONNECTIONS ||--o{ ROUTE_DETAILS : uses
    LOCATIONS ||--o{ SEARCH_HISTORIES : origin
    LOCATIONS ||--o{ SEARCH_HISTORIES : destination
    VEHICLE_CLASSES ||--o{ SEARCH_HISTORIES : selected
```

Each tariff belongs to one directed, chargeable gate pair and vehicle class. Date ranges let admins retain earlier prices while scheduling a new tariff. The fare total is the sum of separately chargeable connections in the selected path.

The route finder uses directed, separately priced gate connections for the chosen vehicle class. Optional distance is displayed when supplied. Search history is saved for authenticated users; guest users can calculate without a saved history.
