# Monthly reconciliation reports

Open the **Monthly reports** banking tab before **History**, select one owned bank
account and a calendar month, then generate the report. The same reports work for
any supported bank; the Santander workbook is a reporting reference, not imported
business data or a replacement matching algorithm.

- **Bank/ERP balances** is the first/default report, following the accountant's
  workbook: January through the selected month, one month-end bank close,
  Dolibarr bank close, exact bank-minus-Dolibarr difference and comment per row.
  A second table lists cumulative pending bank movements with date, description,
  original reference, signed amount, receipt/payment direction, booking month,
  stable source identity and comment, followed by the complete pending total.
  CSV and print from this view contain these two sections only. Earlier-month
  balances use current evidence; they are not saved historical closes. The
  optional entered official balance applies only to the selected month.
- **Reconciliation map:** bank and native ledger closing balances, signed open
  items on both sides, adjusted balances and unexplained/opening/month differences.
- **Quality checks:** source integrity, exact currencies and amounts, duplicate or
  conflicting links, supplied balance continuity, missing evidence and ageing.
- **Pending bank / Pending ERP:** separate subtabs for each side, including
  unresolved earlier periods; each keeps its own filters and page.
- **Bank statement / Dolibarr bank ledger:** monthly detail plus carried open items.
- **CSV:** complete report, independent of the visible page; exact decimal values
  and formula-injection protection for untrusted text. **Print view** includes the
  map, checks and both open-item lists; use the browser's print/PDF action.

The ERP side is the native **bank ledger**, not the general ledger/trial balance.
Closing ledger balance is the exact sum of owned-account movements with native
operation dates before the next month. There is no combined-currency total.

## Evidence and cutoff

Reports read current records. They do not claim to reproduce the state of a past
approved close. A match counts only when both booking dates fall before the
selected cutoff and the existing owned-account link, signed amount, currency,
statement reference and reconciliation state agree. Cross-month links remain open
on the earlier side. No report operation runs the matcher, creates native records,
changes reconciliations, saves a close or installs a scheduler.

Supplied bank balances are provisional evidence. Optional **Official bank closing
balance** is a user confirmation for this report only, accepted as an exact dot
decimal and retained across report views/exports; it is not saved. Missing or
ambiguous evidence remains unknown. Native ledger balances never substitute for
bank balances. Integrity errors prevent a complete reconciliation conclusion.
Eight-decimal fixed-point arithmetic rejects overflow rather than rounding source
amounts; displayed amounts use the module's two-decimal formatter.

The workbook's Excel capacity checks do not apply. The first report's Nature is
only receipt/payment from the signed amount; payment methods are not guessed.
Comments are empty or identify unavailable/review evidence, and can be completed
in the exported CSV. They are not saved in Dolibarr. Original source identities
are retained rather than assigning workbook row numbers. Classifications, saved
accountant comments, preparer/reviewer approvals and immutable period locking
require a separate close workflow.

In Bank/ERP balances, Ref. / type stays on one line with an ellipsis in screen
and print views. The full value remains in the cell text and hover title, and
filtering and CSV exports retain the complete reference.

An independently applied [opening reconciliation](OPENING_RECONCILIATION.md) can
establish the historical boundary and official opening bank balance for one owned
account. Reports starting on or after that date verify its native ledger and
opening adjustment, accept intact earlier evidence separately from transaction
matches, and carry only post-start pending items. Calculated subsequent closes
remain provisional. A report never applies, changes or repairs an opening.

## Implementation and checks

`KreaBankMonthlyReport` loads only SELECT projections through `KreaBankIntegration`
and owner-scoped native bank rows. It refuses more than 20,000 rows per side rather
than producing truncated totals. `monthlyreport.php` enforces native/module read
permissions and denies external users. The renderer/export are shared in
`lib/kreabank_monthly_report.lib.php`; tables paginate only after complete totals.
The workbook renderer/export is in `lib/kreabank_monthly_balances.lib.php`.
Its annual view reads the evidence once and assembles each cutoff in memory,
retaining global claim guards and per-month opening applicability. Future
malformed values cannot invalidate earlier months. Missing bank evidence remains
unknown; invalid-date/amount/currency pending evidence also makes its total
unknown. The pending-bank total is independent of the balance difference because
ERP-only open items can exist.
Stored evidence accepts valid four-digit Gregorian years, including native dates
with leading zeroes, without changing the original financial record. Calendar
validation still rejects year zero, missing dates and impossible dates/times.

```sh
php test/test_monthly_report.php
php test/test_monthly_balances.php
php test/test_monthly_report_view.php
php test/test_monthly_report_native_translation.php
node test/test_monthly_report_client.cjs
php test/test_monthly_report_database.php
php test/test_monthly_balances_database.php
php test/test_navigation.php
```

The database suite uses only the guarded disposable localhost:33317
`kreabank_auto_test` fixture and installed Dolibarr source. Never run it against
an installation database. The view suite's `--html [en_US|pt_PT] [balances|summary|checks|pending|bank|ledger|print]`
mode renders synthetic data without an application bootstrap or database.

Design reference: existing `bankstatement.php`, native bank annual reporting and
installed Dolibarr `/admin/tools/ui/content/tables.php` and
`/admin/tools/ui/components/buttons.php`. Preserve the native left menu and shared
operational navigation. Monthly reporting is its own active tab; the former
Bank statement action is removed. The selected-account toolbar retains the owned
account as a hidden control, with month, optional exact closing balance and compact
CSV/print actions. Detailed evidence/basis explanations remain expandable and open
in print. Summary and indicators sit side by side on desktop and stack on mobile.
Historical report values never use the header’s current-balance panel.

Deploy the controller, class, both report libraries, list library, CSS, JS and translations together. No schema
migration, job or module reactivation is required. Source publication does not
deploy production. Roll back these files and the shared navigation together.

See the [2026-11-14 production deployment record](deployment-2026-11-14.md) for
verified runtime identity, checks and rollback locations.

Summary and Checks show complete compact tables without list filters or pagination.
The four transaction tables in Pending bank, Pending ERP, Bank and Dolibarr use native Dolibarr
header filters, sortable headers and pagination (configured list size, maximum
5,000). Each transaction table owns independent namespaced state. Filters and sorting
apply to the complete prepared display rows before paging; loader inputs, totals,
CSV and print remain complete. Unknown amounts stay unknown and support an em-dash
filter. Shared column widths and wrapped references keep both sides aligned and
within the desktop browser width. Known native movement markers and source captions
are translated for display and filtering; original evidence and CSV remain unchanged.
Phone layouts retain readable transaction columns with horizontal scrolling confined
to each table frame; native headings and page controls wrap above them.
Deploy the shared `lib/kreabank_worklist_view.lib.php` label helper with these views.
See `lib/kreabank_monthly_list.lib.php` and the pure/native view suites.
Legacy `view=pending` links open Pending bank. Full print and CSV retain both sides.

The first report also reuses the existing guarded bank-statement balance
projection for Fintable transactions without supplied running balances. These
calculated closes are provisional, retain the bank snapshot date in the tooltip
and CSV comment, and fail closed on incomplete, changed or conflicting feed
evidence. Earlier cutoffs subtract later source movements from the same snapshot;
months before any bank evidence remain unknown. Same-day feed collections use
the projection's exact statement/rank/ID order, only when all calculated rows
share that snapshot. Other report views retain their original balance contract.
The shared projection's optional owned-account/calendar endpoint mode calculates
only the latest feed line before the cutoff. The report derives earlier running
balances from its complete source set in memory, within the same SELECT snapshot;
it does not issue a correlated balance calculation for every historical row.

## Production acceptance — 2026-11-18

The accountant's report from
[`6ae0b3a`](https://github.com/kreativitat/kreaBank/commit/6ae0b3a1604fb682aec097291930218ede3ad1a6)
was confirmed live within KreaBank **1.20.72**, deployed source
[`ac87dd4`](https://github.com/kreativitat/kreaBank/commit/ac87dd4636ca7b446c9a1c9ff228466afb825872).
All ten report runtime paths matched that source exactly, including the newer
descriptor and translations. No replacement or downgrade was necessary.

Authenticated checks in the Codex internal browser verified the first/default
Saldos banco/ERP view, owned-account month selection, native pagination, complete
CSV and print sections, translated labels and desktop/mobile rendering without
page overflow. Exact CSV figures matched independent read-only SQL sums for ten
native month-end balances and the three bank closes supported by available
history. Original eight-decimal figures, signed differences and the complete
pending total were retained. Reports can advance between views as existing
reconciliation activity continues; they are not immutable closes.

On production PHP 8.1.34, the matching staged source passed 22 balance-report and
91 native translation/render/CSV checks. No production database test fixture,
financial action, schema update, configuration change or scheduler operation was
performed. Existing unavailable historical balances and data-review conditions
remain visible. The browser's physical print/PDF dialog was not exercised.

### Compact references — 2026-11-19

The Ref. / type display patch from
[`8e6e753`](https://github.com/kreativitat/kreaBank/commit/8e6e753e8b867b9a6ce1c43e53c6f6b275c45125)
was deployed only to `lib/kreabank_monthly_balances.lib.php` and
`css/monthly-report.css`. The installed 1.20.72 descriptor and version marker
were retained to avoid deploying unrelated newer features. Both live file hashes
and the publicly served CSS matched the reviewed source; production PHP 8.1 lint,
renderer/export/native translation checks and source CI passed. Stable module
configuration and scheduler definitions were unchanged, and private source
preimages were retained for rollback. No schema or financial operation ran.

Visual row-height and print-layout acceptance is **UNVERIFIED** for this patch:
both internal-browser and Chrome access were unavailable in the chat. Synthetic
DOM checks confirmed full escaped tooltip/text retention, suffix filtering and
unchanged complete CSV references.

### Historical native dates — 2026-12-03

The date-reader fix from
[`216dcab`](https://github.com/kreativitat/kreaBank/commit/216dcab86fafa20ae377852a72b372c7002cd449)
was deployed only to `class/KreaBankMonthlyReport.class.php`. Its SHA-256 is
`f20c10abd95180d55ccce8e6a46db689950aa9b0ebfd168ae53f9e2d157eb59f`;
the guarded preimage was retained privately for rollback. Existing module release
markers and all financial records, configuration and jobs were retained.

The affected account's report now displays all twelve native month-end balances
and five bank closes supported by available history. All twelve native figures
matched independent owner-scoped SQL sums in a read-only transaction. Existing
opening and reconciliation-link discrepancies remain visible for review; missing
earlier bank history remains unknown. The stored historical date was not changed.

Production PHP 8.1.34 lint, PHP 8.1 regression/render/export checks, guarded
disposable database suites and source CI passed. The internal browser verified
the restored table; a dedicated Chrome cPanel terminal supplied the hosting
fallback after SSH timed out and internal hosting authentication had expired.
Only the source class was replaced atomically, followed by timestamp refresh for
opcode revalidation. No schema migration or module reactivation was required.
