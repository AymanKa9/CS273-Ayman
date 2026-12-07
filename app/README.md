# app — Phase 7 PHP pages

| File | What it does |
| --- | --- |
| `db.example.php` | Template for `db.php`: the PDO connection (ERRMODE_EXCEPTION, FETCH_ASSOC, EMULATE_PREPARES = false) with placeholder credentials. Every page requires `db.php`. |
| `insert.php` | Add Player form (Objective 1). Validates the input, runs a prepared INSERT into Players, then redirects to `read.php?added=1`. |
| `read.php` | Match Results page (Objective 4), with filters for game format and match status. JOINs Matches, Formats, MatchResults and Players and shows every match, both players, their race, games won and the winner. |

**read.php follows the Phase 7a checklist:**
- Runs a 4-table JOIN with a prepared statement (`prepare` → `execute` → `fetchAll`).
- Shows results in a `<table>` with `<thead>` headers and one `<tr>` per row in `<tbody>`.
- Two optional filters, **game format** and **match status** (Scheduled / Completed / Cancelled). Each value must be in a whitelist (real FormatIDs; the three status values), and both are passed as `?` parameters, never concatenated into the SQL.
- Scheduled and cancelled matches show **TBD** for players and **—** for the result, with a colored status badge.
- Shows "No records found." when there are no rows (try the One Pocket filter).
- Every database value is wrapped in `htmlspecialchars()` to prevent XSS.
- Database errors are logged, and the user sees a generic message.

**insert.php follows the Phase 7b checklist:**
- Form fields match the Players table: `text` (names, phone), `number` (Fargo Rating, 100–900), `email`.
- Detects the submission with `isset($_POST['submit_form'])` and `trim()`s every input.
- Validation: first and last name are required; Fargo Rating must be a whole number from 100 to 900 (or empty for a new, unrated player); email must be a valid address if given; a duplicate email is caught and reported.
- Errors are listed at the top of the form, and every field is re-filled from `$_POST`.
- Prepared `INSERT` with named parameters (`:first_name`, ...), with no user input concatenated into the SQL.
- Post-Redirect-Get: `header('Location: read.php?added=1'); exit;` so refreshing the page can't add the player twice.
- `read.php` shows **"Player added successfully."** when `?added=1` is in the URL, links to `insert.php`, and lists all players (newest first) so the new player is visible.

## Run it
1. Load the database: run `schema/schema.sql`, then `data/seed.sql` in MySQL Workbench.
2. Create your own `db.php` from the template and put your MySQL username and password in it:
   ```
   cp app/db.example.php app/db.php
   ```
   `db.php` is in `.gitignore`, so the real credentials are never committed.
3. Start PHP's built-in server and open http://localhost:8080/read.php
   ```
   php -S localhost:8080 -t app
   ```
