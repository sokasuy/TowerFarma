<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== laravel/v13 rules ===

# Laravel 13

- Use `search-docs` for version-specific Laravel documentation and code examples before changes that depend on Laravel APIs or behavior.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>

- From the main session, delegate every repo search and test run to the Haiku 5.5 subagents (`search` to map the repo, `grep` to find call sites, `audit` to check diffs and run tests) to keep the main context small.
- Before finishing a change to authentication, roles or rights, attachments, stock, journal, HPP or period logic, or one that adds a route or form, run `audit`, then `review` (Opus 5.6), then `audit` again if `review` fixed anything. Skip it for text or layout changes. Pass every "Needs user decision" item to the user and change nothing for it until they agree; record the fixes in `CHANGELOG.md`.
- Record every change to this project in `CHANGELOG.md` as part of the same task, without being asked: code, configuration, dependencies, database changes, and tooling. Write it in Indonesian, follow the existing timeline format (date and time in WIB, newest at the bottom of the timeline), and update the "Kondisi saat ini", database, and open-items sections when they are affected.
- Capslock rule for stored values: free-text inputs may be auto-uppercased. Never auto-uppercase `userid`, or any column whose value comes from a dropdown sourced from another database table: store and display it with the exact casing of its source.
- Master Role Right rule: every new web form must obey the logged-in role's rights in `msroleright`. For a form named `FormXxx`: (1) register it in `msformlist` with an insert-if-missing migration (see `2026_12_29_100001_register_web_forms.php`), no rights seeded unless the user asks; (2) put `->middleware('form:FormXxx')` on its routes (the right comes from the route name: index/show/edit = melihat, create/store = menambah, destroy = menghapus, print = mencetak, anything else = memperbaharui); (3) put its menu item, with `'can' => 'FormXxx'`, inside the `submenu` of the matching parent menu in `config/adminlte.php` (a parent with no visible child is hidden automatically); (4) hide buttons with `@can('FormXxx', 'menambah')` etc. and render the edit page read-only without `memperbaharui`; (5) test that a role without rights gets 403. Superuser always passes. Dashboard and the user's own profile/security pages are exempt.
- COA account rule (`mscoa`): pickers in master forms offer no discontinued account, except the one the record already stores. Every master form that stores a `noakun` must be listed in `Coa::USED_BY`, so that discontinuing an account still in use shows a warning and asks for confirmation before saving.
- Discontinued manufacturer rule: a manufacturer with `msmanufacturer.discontinue = true` is never a choice in a transaction form; filter the picker and validate the same way on the server. `trpurchasingdetail.namapabrik` stores the name, so keep the source casing. An old transaction that already stores a discontinued name may keep it.
- Attachment rule: every form with attachments reuses the shared module (`Attachment::OWNERS`, `AttachmentController`, `attachments/index.blade.php`); a new owner adds one `OWNERS` row and the "Lampiran" links. Multiple files at once, each at most 20 MB (`Attachment::maxBytes()`), common formats (Office, PDF, images, GIF, video). The upload form can rename each file and open it before uploading. Saved files can be renamed (extension fixed; needs `memperbaharui`) and deleted (needs `menghapus`), viewed in a pop-up where the browser can, and opened with the device's native app. They are reachable only through the owning record of the owning form. Root folder is `ATTACHMENT_PATH` in `.env` (default `resources/attachment`), then one folder per attachment table, form, and record (encoded code). In `attachmentmaster`: `kode` = the master's code, or its name if it has none; `pathtofile` = path from the project root including the file name (write it with `Attachment::storedPath()`; a folder outside the project stays absolute); `namafile` = name with extension; `keterangan` is free text; ignore `ispublic`. Transaction forms use `attachmentdokumen` (`FormPembelian` does): same columns, but `nodokumen` = the document number instead of `kode`, plus `jenisdokumen` (6th element of the `OWNERS` row, e.g. `PEMBELIAN`); its folder is `attachmentdokumen/{form}/...`, and attachments stay allowed on cancelled or `CLOSED` documents. `FormPembayaran` uses it too (`jenisdokumen` `PEMBAYARAN`, no paid lock). Once a purchase is paid (`trhutang.nominalbayar` > 0, partial included), its attachments can only be added: delete and rename are refused. `attachmentkaryawan` is not used yet.
- Stock transaction rule (`trtransactionmaterial`): `qtyfactor` is `1` for stock in and `-1` for stock out, and `qty` stays positive. `trxsource` = source form name (e.g. `FormPembelian`), `trxsourcetable` = source table, `trxsourcetablerid` = that row's `rid`; every table with these three columns is filled the same way. Stock is per item, so the source is the detail table, not the header. Only stockable lines post, with qty converted to the item's main (`utama`) unit; every `trtransactionmaterial` row also stores `satuan` = that main unit (a reversing row copies it). `trpurchasingdetail` stores `satuanstok` (main unit), `konversi` (main units per bought unit, `1` when bought in the main unit) and `qtystok`; all three are empty for non-stockable lines. A stored line whose item and unit do not change keeps its `konversi` on edit: a conversion changed in the master affects later transactions only. Cancelling never deletes stock rows: it adds `qtyfactor` -1 rows on the cancel date, so the sum nets to 0 (only editing a live transaction rewrites its rows). See `app/Actions/Purchasing/SavePurchasing.php`.
- Journal rule (every transaction that posts a journal): `journalno` is auto-generated, `JE` + yymmdd + a 4-digit counter that resets when yymmdd changes; `journaldate` = `tgltransaksi`; `deskripsitransaksi` summarises the source transaction, parts separated by `|`; debit/kredit follows the account's default balance in `mscoa`, and an unbalanced journal is refused. Cancelling a transaction creates a reversing journal (dated on the cancel date) whose descriptions are `CANCELLATION-` + the original description.
- Period status rule (every transaction): if (`trxsource`, `periodname`) is missing in `trperiodstatus`, create it as `OPEN`, except a backdated month when later months already have purchases or stock movements (any source, see `OpenPeriod::laterActivity`): create it `CLOSED`. Every save closes the earlier periods of the same `trxsource`. A `CLOSED` period refuses new input and edits (also moving a transaction out of it). Cancel asks for a cancel date (default the transaction date) and an optional cancel note. While the transaction's period is not `CLOSED`, the cancel date must be in the same month as the transaction. Only when it is `CLOSED` may (and must) the cancel date be in a later `OPEN` period, after a warning and a confirmation that the server also requires (`konfirmasi`). That cancel posts stock-out rows and negative `trhppdetail` rows in the cancel month, changing that month's HPP, and leaves the transaction month unchanged.
- HPP rule (`trhpp`, per item, per month): HPP = (opening qty x previous HPP + value in this month) / (opening qty + qty in this month). Opening qty = net `trtransactionmaterial` before the month; previous HPP = the latest earlier `trhpp` row. Every item with an HPP has one `trhpp` row per month: closing a period (a later save, a cancel, or by hand in Period Status) creates the next month's rows at once, and a month without `trhppdetail` rows repeats the previous HPP. A change in an earlier month is carried forward to every later month. Use `App\Actions\Hpp\MonthlyHpp` for this. Period status is per `trxsource`: before adding a second form that moves stock, ask how closing works across sources, or a month could be edited after a later month already used its HPP.
- Opening stock data follows `ATURAN_STOK_AWAL.md`; keep that file in step with any change to the stock, HPP, expiry or period rules.
- `DIAGRAM_SISTEM.md` holds the data flow diagrams and the ERD (Mermaid). Any change to data flow, tables, columns, or a new form updates it in the same task, without being asked; a new table that holds transactions also goes into the delete script of `ATURAN_STOK_AWAL.md`.
- Expiry rule (`msitemexpirydate`): a purchase line of a stockable item requires `tglexpired`; saving writes one row per (`kodeitem`, `tglexpired`, `nofaktur`) and cancelling sets `cancelled` and `tglcancel` (rows are kept). Master Item shows the not-cancelled rows of stockable items only. An item can change from stockable to non-stockable only when its total stock (`sum(qty * qtyfactor)`, opening stock included) is 0. Opening stock expiry rows use `nofaktur` = `STOK AWAL`, which no purchase may use.
- Every transaction save reuses `App\Actions\Journal\Journal` and `App\Actions\Period\OpenPeriod` inside one `Cache::lock('save-transaction')` and one DB transaction, because document numbers have no unique index.
- Project rules that the user asks to remember, or states as applying to later work, are written in this file (it is committed, so every computer gets it), not only in local Claude memory.
- Detail display rule: every detail (lines of a transaction or record, histories, reports) is displayed as a table, with an easy-to-understand interface (clear headings, totals where they help, filters labelled).
- Main unit rule: once an item has a transaction or HPP row (`Item::isUsed`, add each new transaction table there), its main (`utama`) unit cannot be moved to another unit or renamed; conversion numbers may change. A non-main unit used by a transaction line (`Item::usedUnits`) cannot be renamed or removed. These checks (`Item::lockedChanges`) run again in `SaveItem` inside the `save-transaction` lock.
- `msgeneral` category `jatuh tempo`: `kode` is required, a whole number of days (0-32767, no leading zero), unique in the category. A term stored by a transaction (`General::usedByTransaction`, add each new transaction table there) is read-only: `kode`, `keterangan` and `kategori`.
- Due date rule: `mssupplier.jatuhtempo` is required; it and `trpurchasing.jatuhtempo` store the `kode` (number of days) of `msgeneral` category `jatuh tempo`. A purchase takes the supplier's value by default (it can be changed); `tgljatuhtempo` = `tglfaktur` + that many days, computed by the server. `trpurchasing.tgllunas` = the latest `tglpelunasanfaktur` while the invoice is fully paid, otherwise null.
- Cancel date rule (every form): `tglcancel` never exceeds today.
- Transaction dates (`tglfaktur`, `tglpembayaran`, `tglpelunasanfaktur`, `tglkerugian`) never exceed today, and a purchase `nofaktur` may not look like a payment number (`PAY` + 10 digits).
- Period closing warning (every transaction form, cancel included): before saving a date that will set an earlier period of the same source to `CLOSED`, show a warning. Include `periods.closing-warning` inside the form with `$openStarts` (`OpenPeriod::openStarts`) and mark the transaction date inputs with `data-period-date`.
- Payment rules (`FormPembayaran`, decided by the user): journal `notransaksi` = `nopembayaran`. Partial payment is allowed. One payment is for exactly one supplier (`trpayment.kodesupplier`). A saved payment can be edited while its period is not `CLOSED` and no loss was recorded; `tglpembayaran`, the bank account, the supplier and `nominalpembayaran` can never change. An invoice may have more than one line in a payment (edit or later allocation); a stored line left unchanged is not re-checked against another payment's cancel date. A purchase with any payment can be neither edited nor cancelled until the payment is cancelled, and its cancel date is on or after its payments' cancel dates. An invoice is not paid again with a date before the cancel date of an earlier payment of it.
- Potongan per faktur can be cancelled (`payments.lines.destroy`, right `menghapus`): the `trpaymentdetail` row is kept with `cancel`/`tglcancel` and hidden from the payment form, the original journal is untouched, and one reversing journal (debit `1203`, credit liability) is added on the cancel date, which follows the cancel date rule of the settlement date's period. The debt and the leftover return; neither may be used with a date before that cancel date. A payment with a cancelled line can no longer be edited (only cancel lines, allocate, write off, or cancel the payment). Until then, stored lines may be edited or removed on the edit page as long as the date rules pass.
- Edit lock (every transaction form): only one user at a time may change a transaction. Use `App\Actions\Locking\EditLock` (`acquire` on the edit page, `lock` route + `partials/edit-lock.blade.php` for the heartbeat and release, `guard` around every update, cancel and other change, hidden `token_edit`). Others see the page read-only with the holder's name. Only a user whose page has an action button (save, cancel, allocate, write off) takes the lock; view-only access never locks. The `.lock` routes therefore map to `melihat` in `AuthorizeForm`, and the controller itself requires `memperbaharui` or `menghapus`.
- A purchase with payment history (any `trpaymentdetail` row, cancelled ones included) keeps its `tglfaktur` and `kodesupplier`.
- Bank account lock: once a bank is used by any transaction (`Bank::isUsed`, add each new transaction table there), `msbank.bankaccount` cannot change.
- Desktop app: ignore everything about the desktop app until the user asks about it again (2027-01-02); do not raise it in replies.
- Payment periods are independent of purchase and stock periods. A payment period cannot be reopened while any payment has a payment, settlement, loss or cancel date after it (a payment cancelled in its own month excepted).
- Overpayment: `trpayment.nominalpembayaran` is the money paid and may exceed the invoices; the leftover sits in `1203` (each 1203 row belongs to exactly one supplier and one payment number), may settle other invoices later (also after the payment period is `CLOSED`), or be written off in full to `7203` (`tglkerugian` defaults to today, is between `tglpembayaran` and today, and never in a `CLOSED` payment period). Each save writes one journal per settlement date, with a single `1203` row (separate allocations stay separate journals). `trpaymentdetail.tglpelunasanfaktur` defaults to the payment date, is never before it, and dates the settlement. Journals: on `tglpembayaran` credit bank for the whole amount, debit the liability of invoices settled that day and `1203` for the rest; on a later settlement date debit liability, credit `1203`; write-off debit `7203`, credit `1203`. Cancel reverses all of them.
- Sales receipts (not built yet) follow the same rules: customer overpayment goes to `2103`, and differences (more or less) to `7103` (LEBIH/KURANG SELISIH PEMBAYARAN).
- Menu rule: in every menu group of `config/adminlte.php`, the `Master` submenu is the first entry.
- Period status is changed (OPEN/CLOSED) only in `FormPeriodStatus` (Akunting > Period Status); rows are created by transactions. A `CLOSED` period can be reopened only when later periods have no live transaction (all cancelled with a cancel date in their own month); HPP already carried into later months then changes only through that forward propagation.
- Account pickers of transactions: distribution accounts offer only debit-balance accounts of the groups in `Coa::distributionChoices`, so `7101`/`7102` are not offered; `5202` (retur & diskon) is not a line account but the invoice deduction (`trpurchasing.potongan`, `nominalfaktur` = subtotal - potongan).
- Master Bank rule (`msbank`): `registryidbank` is unique and is the attachment key. It is generated from the first 3 and last 3 digits of `norekening`, the user may type it only when that result is already taken, and it never changes after the bank is created. The bank account is an ASET `11xx` account; the bank charge account is `6502` only.
