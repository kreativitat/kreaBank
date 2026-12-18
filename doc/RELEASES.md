# Changelog

## Unreleased

- Allow signed manual reconciliation of one or more customer credit-note refunds
  on an outgoing bank movement in the reconciliation-list workspace.
- Expand German translations and localize the import wizard. Bundle bank icons
  for module setup and information pages.

## 1.21.8 — 2026-12-04

- Keep automatic-rule fields stacked and readable on mobile within the native Dolibarr settings shell, overriding its fixed table-row heights only inside this editor.

## 1.21.7 — 2026-12-04

- Render automatic-rule test results with native translations escaped once, preserving accents and literal rule names.
- Use dedicated active/inactive rule labels so native document-status translations cannot mislabel enabled rules.

## 1.21.6 — 2026-12-04

- Configure automatic settlement recognition in company settings: add, edit, disable, remove and test exact descriptions, regular expressions, exclusions and settlement identity groups.
- Provide UNICRE and FECHO TPA as editable starting examples; execution and priority scans use saved rules only. Review and save the proposed rules once after upgrade to resume automatic receipts. Existing-movement matching and transfer settings are unchanged.
- Reject overlapping rules and stale settings; retain rule snapshots in receipt audits and preserve provider provenance, duplicate guards, ownership, permissions and atomic native posting.

## 1.21.5 — 2026-12-03

- Preserve valid historical native dates with leading-zero years in monthly reports, including their exact ledger totals and confirmed opening checks. Missing, zero-year and impossible dates remain unavailable.

## 1.21.4 — 2026-11-30

- Keep new bank-account references out of existing-account navigation checks so native account creation and form refreshes can proceed. Preserve native permissions, validation and existing-account ownership checks.

## 1.21.3 — 2026-11-23

- Preserve native movement-list filters, sorting and pagination through delete confirmation and completion, including payment type, accounting code and extra-field filters. Keep native permissions, confirmation, CSRF and financial deletion unchanged.

## 1.21.2 — 2026-11-19

- Keep Ref. / type values on one truncated line in the bank/ERP balances report so long references no longer increase row height. Retain the full reference on hover, for filtering and in CSV exports.

## 1.21.1 — 2026-11-18

- Preserve exact Unicode in opening reconciliation snapshots on installations with legacy database character sets.
- Verify the saved opening declaration and audit before committing; roll back the entire opening if storage changes the reviewed evidence.
- Synchronize the packaged version marker with the module descriptor.

## 1.21.0 — 2026-11-18

- Connect reviewed KreaEats payouts to bank credits through an explicitly configured, company-owned Uber clearing account.
- Reuse a complete native transfer or create both legs atomically, reconcile the receiving leg and associate it with the same payout. Preserve native cash-account operation rules and all original bank/report evidence.
- Require a signed, single-use review and current permissions; reject changed, split, duplicated or previously associated payouts and conflicting movements. Keep invoice payments, fees, adjustments, learning and unattended matching separate.

## 1.20.72 — 2026-11-18

- Display owned-account automation with the existing translated automatic-transfer label in History.


## 1.20.71 — 2026-11-18

- Automatically reconcile proven transfers across selected accounts owned by the same company, reusing reciprocal native legs or creating both together atomically.
- Recognize evidenced UNICRE settlements, distinguish terminal credits by booking day and exact amount, and reuse safe existing receipts.
- Preserve full imported references while fitting the native reference limit; retain historical value dates and block source/batch conflicts.
- Reserve bounded scan capacity for receipts and owned transfers; serialize native transfer requests with automatic runs to prevent duplicate creation.
- Keep expense debits, invoices and invoice payments outside automatic creation. Ambiguous or incomplete evidence remains pending for review.

## 1.20.70 — 2026-11-18

- Make Saldos banco/ERP the first monthly report: January-to-selected-month closing balances, exact bank-minus-Dolibarr differences and cumulative pending bank movements, following the accountant's workbook.
- Include source references, signed receipt/payment direction, original month/identity, comment columns and the full pending total. CSV and print retain both complete sections; comments can be completed in the export.
- Reuse one owned read-only evidence load, preserve per-month opening and global claim checks, and keep missing balances or incomplete pending totals unknown. No schema, scheduler or financial-record changes.
- Reuse verified Fintable balance snapshots as provisional evidence, retaining their date and rejecting incomplete or changed source data.

## 1.20.69 — 2026-11-18

- Add Setup → Opening reconciliation: preview and explicitly confirm a start date and official opening bank balance for each owned bank account. Preserve existing transactions and matches; post only the reviewed native opening-balance difference before the start date.
- Persist historical opening acceptance separately from verified transaction matches. Keep earlier imports out of pending counts and matching, preserve start-date transactions, protect opening evidence from ordinary Undo/deletion, and use the confirmed opening in monthly reports.
- Require current administrator/native/module rights, a single-use scoped review, complete locked evidence and an atomic audit. Storage initialization is explicit; no opening, balance, schedule or financial record changes on page views or deployment.

## 1.20.68 — 2026-11-18

- Separate the left-menu global Movements list from the selected-account workspace: keep its bank-account column/filter and omit workspace tabs, even when filtering one account.
- Retain the six tabs and omit the repeated bank-account column/filter only for fixed account workspace context. Preserve native search, reset, sorting, pagination and company ownership checks.

## 1.20.67 — 2026-11-17

- Add Movements between Monthly reports and History in the banking workspace, retaining the selected account in native movement-list links and navigation.
- Remove the account column, filter and column-picker option from scoped native movement lists without changing saved preferences. All-account lists retain the account column.

## 1.20.66 — 2026-11-17

- Remove the extra reconciliation-status tabs and account filter panel from the native bank-entry list. Keep its native table filters, banking header, account context and direct filtered links.

## 1.20.65 — 2026-11-15

- Preserve existing native reference evidence when enriching recorded customer transfers, so receipt details do not suppress a previously eligible match. Keep existing score and ambiguity safeguards unchanged.
- After reviewed payment-difference Undo, invalidate the restored invoice/payment and exact-amount peers while retaining unaffected reconciliation results.

## 1.20.64 — 2026-11-15

- Match existing customer transfer receipts whose customer is explicitly shared through Dolibarr, while retaining direct company ownership of all financial records and fresh visibility checks.
- Show scoped counts on reconciliation, statement and History status tabs; hide empty exceptional tabs, retaining selected states and their direct routes. Status counts do not start matching.
- Add reviewed Undo dialogs to reconciled list rows through the existing History snapshots and reconciliation service. Cancellation stays in the list; unaffected scan results remain cached.
- Align the list's amount and match filters with their headers. Group each History batch payment with its exact native bank entry.

## 1.20.63 — 2026-11-15

- Identify existing customer bank-transfer receipts in manual review by their native payment reference, customer and complete invoice allocations while retaining the original bank movement. A receipt covering several invoices remains one payment and one reconciliation target. Unattended matching retains its existing evidence.
- Require exact recorded amount, currency, ownership and allocation evidence for the enriched transfer match. Sign and recheck its current facts before reconciliation; create no customer payment or invoice allocation.

## 1.20.62 — 2026-11-15

- Remove the existing-movement selector's search and optional batch-name fields. Keep Save draft and Review selection distinct with clear labels and explanations; final reconciliation remains a separate approval.
- Retain unchanged reconciliation-list results after actions and refresh affected records instead of restarting the whole page search. Confirmations still recompute current financial evidence and enforce the existing native guards.
- Default the reconciliation list to 10 rows per page while retaining explicit page-size choices.

## 1.20.61 — 2026-11-15

- Move possible wrong-bank movements into the row's payment-bank column as an underlined warning and bank reference opening the existing reviewed correction dialog. Remove the separate other-bank section from the batch selector.
- Keep exact amount/date-only evidence separate from Match and automatic identity rules. Ambiguous, incomplete and protected records never select a correction automatically; fresh list checks prevent duplicate creation while an account issue requires review.
- Return successful bank correction to the list for a fresh same-account reconciliation, without opening the batch panel.

## 1.20.60 — 2026-11-15

- Close native invoice payment Cancel directly inside the list dialog without posting the cancel form or navigating to the supplier list in the iframe. Keep genuine prior payment-attempt refresh separate; closing an untouched dialog never restarts analysis.
- Bind the payment watcher after native iframe creation and retain final validation evidence for each attempted submit. Invalid required fields cannot block Cancel; prevented attempts never cause a refresh or erase a genuine earlier attempt.

## 1.20.59 — 2026-11-15

- Show identity-supported invoice, salary and tax payments recorded in another owned bank with a warning beside the editable bank reference. Reuse the reviewed correction dialog and preserve native payment allocations, accounting and reconciliation locks.
- Block every reconciliation approval while an account mismatch remains, including retained or previously signed single-movement choices. Recheck after correction; incomplete and competing warnings never select a payment automatically.
- Require specific liability or payment identity for tax account warnings. Preserve salary visibility and employee hierarchy when finding or correcting payroll payments.

## 1.20.58 — 2026-11-15

- Accept Dolibarr's native absent bank-reference representation when the optional payment number is blank. Preserve the exact payment reference, including native zero-reference semantics, and all amount, date, account, mode and ownership checks. Previously a successful native creation was rejected and rolled back by comparing NULL with an empty string.
- Log only a fixed failure stage and exception class for guarded payment failures; keep raw financial data, SQL and exception messages out of the warning.
- Reproduce the blank-reference failure with native salary/tax objects and cover creation, signed reconciliation, undo, reference mismatches and rollback.

## 1.20.57 — 2026-11-15

- Version the payment-dialog stylesheet URL by its deployed modification time so existing browser sessions receive mobile layout corrections immediately.

## 1.20.56 — 2026-11-15

- Reset native fixed row heights in the stacked mobile payment form so labels, controls and notes do not overlap. Keep evidence in two readable columns and preserve native desktop controls.

## 1.20.55 — 2026-11-15

- Stack native salary/tax payment fields inside narrow dialog frames and keep controls within the visible width. Preserve the desktop layout and cancellation behavior.
- Use an empty native payment-method placeholder so browser validation requires a real selection; Cancel continues to close without submission.

## 1.20.54 — 2026-11-15

- Suggest existing unpaid salary and tax records in the reconciliation list with the same Record payment control as invoices. Require exact remaining balance, complete identity, bounded dates and current native visibility; never add salary advice to unattended or bulk matching.
- Record salary/tax payments through native business objects in a guarded dialog. Lock and recheck the owned statement, bank, parent and allocations; reject existing movements, unbanked payments, conflicting claims and stale or replayed reviews. Keep amount, date and bank fixed to the statement, audit atomically and leave reconciliation separate. No parent document creation or schema change.
- Recognize the native `add_payment` submission in the shared dialog lifecycle. X, Escape and Cancel preserve the list without restarting search; an actual POST requests one scoped return refresh.

## 1.20.53 — 2026-11-15

- Fix History Undo token parsing on installed Dolibarr: use the supported `aZ09` request filter so a valid displayed review reaches the existing single-use ownership, expiry and locked-state checks. The unsupported `alphanum` filter discarded valid tokens and prevented undo without changing records.
- Reject malformed or array Undo nonces through the existing review error instead of a PHP type error.
- Exercise the actual native request helper in a database-free Undo regression, rather than a mock that ignores request filter names.

## 1.20.52 — 2026-11-15

- Reject legacy imported ledger rows as sources in the unified existing-movement selector. They already occupy native bank rows; selecting another row requires duplicate correction and cannot use ordinary staged reconciliation. Reject stale approvals under locks and retain legacy workspace entry points.
- Add guarded integration coverage joining list POST review/confirmation, native persistence, statement and History projections, undo, replay and ownership checks. Record the verified metadata-only recovery for an orphaned historical quick-tax link without recreating financial records.

## 1.20.51 — 2026-11-15

- Remove the separate Search row action and panel. Use the layers button to select one or more existing movements, with the same-day filter and visible allocation totals.
- Reconcile one selected movement through the ordinary signed native path, including eligible transfers and legacy imports. Keep multi-movement groups, their stricter membership rules and atomic undo unchanged. Competing scalar/group choices are never preselected.
- Recheck exact scalar source, target, date and linked evidence under existing locks; clear only the current user's stale staged group draft on success. Keep other-account corrections outside allocation controls and retain native invoice Record payment.

## 1.20.50 — 2026-11-15

- Restrict new payment batches to native payments on the statement booking day. On initial opening, preselect only a proved unique exact-decimal group from the complete same-day candidates; ambiguity, truncation and bounded-search exhaustion leave selection manual. Saved choices take precedence, and review/confirmation remain explicit.
- Keep batch totals, difference, selection count and review actions above a bounded, keyboard-scrollable payment list.
- Closing or cancelling the native payment dialog leaves the list and scan cache intact. Only a native payment POST attempt requests one scoped row refresh; consume its refresh URL once and pause automatic scanning. Completed scan responses cannot trigger repeated reloads.
- No schema, settings, permissions, menu or scheduler change.

## 1.20.49 — 2026-11-15

- Remove the reconciliation list's More options button, panel and POST actions entirely. Search, payment batches and native bank-movement creation retain their existing paths.
- Remove Skip line, quick tax creation and quick supplier-invoice creation from both list and selected-line workspace, including their server APIs and supplier-dialog assets. Retired actions and unsupported generic entry types fail closed; historical records remain readable.
- Draft advice in the remaining selected-line workspace requires an exact persisted amount and a complete counterparty name or bounded, non-provisional invoice reference. Repeat the same company, currency, direction and relevance checks under locks before native validation. Dates or search text alone never qualify.
- No schema, permissions, menu, module activation or scheduler changes. Keep the descriptor and VERSION at 1.20.49.

## 1.20.48 — 2026-11-15

- The row "More options" button of the Reconciliation list no longer opens the selected-line workspace. It expands inside the row, like Search, with only the tools the list lacked: tax entry, supplier invoice (product-line review dialog), skip, rule entry, payment difference and draft-invoice validation. Search, batches and bank-movement creation keep their existing row buttons.
- The new `more_entry`, `more_rule`, `more_writeoff` and `more_draft` list actions are bound to the displayed row, recheck ownership, permissions and the signed review, and refuse creation while a possible existing movement is unreviewed (the list holds no override). No schema change and no migration.

## 1.20.47 — 2026-11-15

- The selected-line reconciliation page (`reconcile.php`) is retired as a separate address. Its complete workspace — record payment, quick bank entry, tax entry, supplier invoice, payment difference, rule entry, draft validation, account correction, skip — is now served inside the Reconciliation list (`reconciliationlist.php?workspace=1`) with the same permissions, signed reviews and service calls. Each pending list row has a "More options" link to it.
- `reconcile.php` remains only as a permission-checked redirect for old links and bookmarks; it accepts no action. Deploy `line_workspace.inc.php` with `reconciliationlist.php`. No schema change and no migration.

## 1.20.46 — 2026-11-15

- Every reconciliation that would create a bank movement (invoice and tax payments, unbanked payments, payment differences, quick and rule entries; one-by-one, matched, bulk and list) is refused while a movement with the same owned account, exact signed amount and nearby date is unreviewed. On the selected-line page a separate audited confirmation of the exact list, valid 15 minutes, allows repeating the action; other pages keep the line pending.
- A bank movement mapped to one statement line is no longer offered to, or accepted for, another line, even after its reconciled flag was cleared in the native screen.
- The native internal transfer form refuses a transfer whose leg repeats an existing movement (for example one already created from the statement, or the same transfer entered twice). Entering the identical transfer again after a few seconds confirms it and is audited.
- Quick entries within rounding tolerance are stored with the exact reconciled line amount. No schema change and no migration.

## 1.20.45 — 2026-11-15

- Refuse creating a second bank movement from the selected-line creation choices (bank entry, tax, supplier invoice) and rule entries while a movement with the same owned account, exact signed amount and nearby date exists. The message links the existing movements; only an explicit, audited confirmation of the exact current list allows creation. Rule entries cannot override.
- Statement deletion locks the owner account, statement and lines before counting reconciled lines, and commits its audit with the deletion.
- Verify module tables once per deployed code version instead of on every request; module activation forces a new check. No schema change and no migration.
- Tax wrong-account review compares the exact persisted decimal amount.

## 1.20.44 — 2026-11-15

- Allocate the new bank-rule management permission in KreaBank's module-qualified range, preserving the legacy KreaTaxMatch permission and all existing grants.

## 1.20.43 — 2026-11-15

- Add opt-in, signed small-difference invoice payments with exact company limits and reason accounts. Customer closing uses native reasons; supplier residuals retain native partial-payment status.
- Audit payment, difference and account atomically; History undo reverses the created payment and reopens the invoice while preserving bank evidence. No schema or scheduler change. See [payment differences](WRITE_OFF.md).
- Keep rule actions confined to the selected-line cards that display their signed evidence.

## 1.20.42 — 2026-11-15

- Add company-owned advisory bank rules with configuration, bounded previews and signed selected-line approval. Rule usage and reconciliation audit commit together; automatic matching is unchanged. Accounting/VAT quick-entry values remain review hints.
- Existing installations must apply the idempotent rule-table migration before configuring rules. See [bank rules](BANK_RULES.md).

## 1.20.41 — 2026-11-15

- Run PHP syntax, non-database regression and Node tests in GitHub Actions on PHP 8.1/8.3 with Dolibarr 24 source. Report missing private bank fixtures as explicit skips.

## 1.20.40 — 2026-11-15

- Open the top-five transfer description suggestions on click or keyboard focus while retaining free-text entry. Reuse the native autocomplete menu.

## 1.20.39 — 2026-11-15

- Limit reusable transfer descriptions to the five most-used entries.

## 1.20.38 — 2026-11-15

- Suggest the ten most-used descriptions from committed, company-owned internal transfers. Reuse native history without extra writes or schema changes.

## 1.20.37 — 2026-11-15

- Expand transfer cards to the available width and align native date controls.
- Translate setup options, diagnostics and learning states into European Portuguese; refresh the module overview and About page.

## 1.20.36 — 2026-11-15

- Let transfer card fields expand beyond the native table-cell height so labels and controls remain aligned without overlap.

## 1.20.35 — 2026-11-15

- Preserve Portuguese accents and transfer numbering in the native transfer cards using plain-text translations for JSON labels.

## 1.20.34 — 2026-11-15

- Use KreaBank consistently for the Portuguese module and workspace name.

## 1.20.33 — 2026-11-15

- Preserve native Select2 hidden-control sizing in transfer cards; verify accessible account names, focus and exact form values with the installed selector library.

## 1.20.32 — 2026-11-15

- Present native internal transfers as responsive, labelled cards with clear account fields and an Add another transfer action. Preserve native controls, additional rows, validation and posting.

## 1.20.31 — 2026-11-14

- Replace the History Status column with compact filter tabs; preserve native filters, independent pagination and signed Undo state. Keep exceptional review/reversal warnings beside each description.

## 1.20.30 — 2026-11-14

- Replace the combined statement Status column with compact evidence-filter tabs; retain native column filters, pagination, review warnings and movement/batch links.
- Hide repeated bank/source columns in selected-bank statements. Account references and the statement icon open that account's statement, including empty accounts; pending counts retain reconciliation links.
- Place the existing fiscal/bank report directly below Movements in the native left menu without changing its permissions or destination.

## 1.20.29 — 2026-11-14

- Remove the redundant bank selector from selected-bank reconciliation views; retain the bank through native header filtering, status tabs and pagination.
- Remove the reconciliation Status column and selected-bank statement source column/filter; retain exceptional review warnings beside their match evidence.

## 1.20.28 — 2026-11-14

- Retain linked record IDs when History contains generic native reference markers; avoid repeating the translated document type as its reference.

## 1.20.27 — 2026-11-14

- Translate History document badges, native references, reconciliation methods, audit actions and score captions; search and sort by their displayed labels without rewriting audit evidence.
- Add Record payment to eligible invoice proposals using the native payment dialog; refresh current evidence at the same row on close while unpaid reconciliation remains disabled.
- Restore compact reconciliation status tabs, hide repeated bank columns in selected-bank reconciliation/statement lists, and enlarge the bank context heading.

## 1.20.26 — 2026-11-14

- Disable reconciliation of unpaid invoice/tax proposals until a payment is recorded; reject old signed approvals in the separate list.
- Separate pending bank and ERP movements into individual monthly-report subtabs with independent native list controls.
- Right-align imported, native and reconciled statement counts with their numeric headings.

## 1.20.25 — 2026-11-14

- Keep monthly transaction columns readable on phones with scrolling inside the table frame; wrap native list headings and pagination without widening the page.

## 1.20.24 — 2026-11-14

- Show the planned payment bank for unpaid invoice and tax proposals; use the same bank for list filtering and sorting.
- Translate monthly report movement labels and source captions. Align transaction columns and wrap long references within the browser width.
- Keep Summary and Checks as complete compact tables; retain native filters and pagination on the transaction subtabs.

## 1.20.23 — 2026-11-14

- Open proposed and searched record references in a new tab, using explicit native invoice, payment, tax and bank-movement identities. Keep unavailable entries and aggregate batch names unlinked.
- Place the eligible Create movement shortcut beside Search as a compact plus icon.

## 1.20.22 — 2026-11-14

- Translate native customer/supplier payment markers in expanded reconciliation and batch candidates.

## 1.20.21 — 2026-11-14

- Add native column filters, sorting, page-size controls and pagination to every monthly-report table; retain complete totals, CSV and print. Close the final table border.
- Preserve reconciliation row position when opening/closing Search and Create batch, submitting reviews and refreshing analysis. Translate native payment/transfer markers.
- Add explicit reviewed movement creation for eligible unmatched staged rows through the existing native adapter, with atomic audit and duplicate/conflict checks.

## 1.20.20 — 2026-11-14

- Give imported statements and their lines native header filters, sort controls and pagination. Filter complete owned projections without changing import totals.
- Standardize History and audit list controls, add exact amount/status filters and retain independent page state, compact search and signed Undo forms. Match displayed evidence status to SQL at one-cent decimal boundaries.

## 1.20.19 — 2026-11-14

- Align the monthly report section headings and match toolbar button heights after native-theme review.

## 1.20.18 — 2026-11-14

- Add Monthly reports before History and remove its Bank statement button.
- Compact report controls and exports, shorten view labels, and align summary balances, reconciliation map and indicators. Preserve exact calculations, unknown/provisional evidence, print and CSV.

## 1.20.17 — 2026-11-14

- Place Reconcile third, after Bank statement and Statements, throughout the banking workspace.
- Default the new reconciliation list to newest booking date first; retain explicit sort choices and page-sized analysis. Legacy reconciliation is unchanged.

## 1.20.16 — 2026-11-14

- Add a reconciliation shortcut beside each bank account’s edit icon, opening the same scoped list as its reference link.

## 1.20.15 — 2026-11-14

- Open the selected-bank reconciliation workspace from account names and pending counts, restoring access to its four tabs. Cash accounts retain native Movements; account tools and reconciliation eligibility are unchanged.

## 1.20.14 — 2026-11-14

- Keep the standalone Movements list free of reconciliation/statement/history tabs, retaining its own filters and balances.
- Send More to the page containing the newly analysed group through the actual redirect callback.

## 1.20.13 — 2026-11-14

- Limit automatic reconciliation-list analysis to the pagination-sized displayed batch. Stop after completion; More explicitly grants only the next bounded batch. Keep global payment filters pending until analysis is complete.
- Match the History reason input to its action buttons in width and height.
- Bind the clickable payment-bank correction to the exact reviewed movement, even when several payments share the bank reference.
- Move Movements from the operational tabs to the native left menu below New financial account. Reconcile becomes the first tab. No financial execution, schema or scheduler change.

## 1.20.12 — 2026-11-14

- Open the reviewed change-bank modal by clicking the payment bank reference in list rows and expanded candidates. Retain the icon shortcut, permissions and signed correction review.
- Keep native movement table scrolling inside the page so the shared banking header fits the viewport.

## 1.20.11 — 2026-11-14

- Keep History action colours above the native button gradient, preserving equal dimensions and centred labels.

## 1.20.10 — 2026-11-14

- Place Reconcile second, after Movements. Share the selected-account balance panel across operational tabs and remove the duplicate native movement banner.
- Remove the New financial account button from the accounts list; retain the native menu action, header filters and pagination. No migration or scheduler change.
- Give History entry and Undo buttons equal dimensions and centred labels, with a distinct Undo colour.

## 1.20.9 — 2026-11-14

- Open the new reconciliation list from the Reconcile banking tab and remove the header button. Preserve account scope and keep the legacy reconciliation controller dormant.

## 1.20.8 — 2026-11-14

- Keep the new Reconcile header action beside the bank identity when native tables extend beyond the viewport.

## 1.20.7 — 2026-11-14

- Restore visible access to the new reconciliation list through a compact header action, retaining the selected bank and four operational tabs.

## 1.20.6 — 2026-11-14

- Use the bounded SimpleXML spreadsheet fallback when PHP disables XMLReader methods; retain all import resource limits.

## 1.20.5 — 2026-11-14

- Correct CAMT counterparty direction and bound XLSX expansion, sparse columns and rows.
- Protect statement CSV exports from formulas and require POST/CSRF for every import wizard mutation.
- Revalidate exact feed identities and current mappings under automatic execution locks, retaining orphan duplicates in automatic and grouped review.
- Include the complete final payment-search day and stop reconciliation review on candidate-query failures. No migration or scheduler changes.
- See [module checkup and validation](MODULE_CHECKUP_20261114.md).

## 1.20.4 — 2026-11-14

- Show staged and legacy reconciliations together with verified event identities, document links and account scope.
- Bind Undo to a private displayed snapshot, revalidate under locks, preserve pending imports and commit its audit atomically.
- Correct History type filtering, independent audit filters/search, currency totals and narrow search layout. No migration or scheduler changes.

## 1.20.3 — 2026-11-14

- Hide the old reconciliation tab and separate-list sidebar shortcut; preserve both features and their direct routes.
- Show the selected bank reference and label beside Banking, with an all-account label for combined views.
- Keep the fiscal/bank report inside the native banking menu without an extra divider. No migration, menu refresh or scheduler change is needed for this update.

## 1.20.2 — 2026-11-14

- Keep the reconciliation list within the native page and retain compact icon actions.
- Preserve header filters when sorting fields containing underscores.

## 1.20.1 — 2026-11-14

- Simplify banking tabs and sidebar links; keep the fiscal/bank report outside nested menus.
- Keep selected-account pages scoped without an account switch; retain company-wide audit only in all-account History.
- Retain direct native tool and connection routes. No migration, registration refresh or scheduler change for this update.

## 1.20.0 — 2026-11-14

- Add a separate reconciliation list with native header filters/pagination, both bank accounts, inline signed approval/search and a protected bank-correction modal.
- Add private payment-batch drafts, exact grouped approval/undo and normalized component mappings; preserve existing payments and the original reconciliation screen.
- Verify groups in statements and monthly reports, preserve decimal source precision and prevent active components being reused by scalar flows.
- Existing installations require the additive payment-batch migration and native menu registration refresh; no scheduler changes. See [reconciliation list](RECONCILIATION_LIST.md).

## 1.19.43 — 2026-11-14

- Export monthly report labels as native UTF-8 text instead of HTML entities,
  preserving original evidence, exact decimal amounts and formula protection.

## 1.19.42 — 2026-11-14

- Render the missing bank-balance date once through native translation escaping,
  preserving the unknown-date dash in production monthly reports.

## 1.19.41 — 2026-11-14

- Add read-only monthly reconciliation maps, quality checks, carried open items,
  ageing and bank/native detail from existing company-owned evidence. Preserve
  calendar cutoffs and exact amounts; flag unknown balances and conflicting links.
- Export complete reports as CSV or print the map, checks and closing pending
  items. No schema, matching, financial record or scheduler changes.

## 1.19.40 — 2026-11-06

- Carry explicit all-accounts context on pending transaction links so Next and
  manual selection retain the same chronological queue across bank accounts.

## 1.19.39 — 2026-11-06

- Preserve an explicitly selected all-accounts reconciliation queue when sorting
  by date or selecting a transaction. Infer an account only for direct links that
  omit account context.

## 1.19.38 — 2026-11-06

- Keep the reconciliation queue oldest first through Next and successful
  reconciliation. Ignore saved queue rotations while retaining explicit sorting,
  search and continuation to the next displayed pending transaction.

## 1.19.37 — 2026-11-04

- Isolate account action cells from theme flex styles to preserve table alignment.

## 1.19.36 — 2026-11-04

- Use the module’s Actions translation for the account-table heading.

## 1.19.35 — 2026-11-04

- Move account edit icons to a compact, right-aligned Actions column. Keep account
  references linked to movements and retain accessible edit labels.

## 1.19.34 — 2026-11-04

- Speed up Next and selected-line loading with an indexable other-account
  amount/date lookup. Keep the same calendar-day tolerance and review safeguards.
- Extend explicit online reconciliation maintenance with a native bank
  `(amount,dateo,fk_account)` index; web requests never apply this DDL.

## 1.19.33 — 2026-11-04

- Show the selected account's Dolibarr balance, synced bank balance and bank
  refresh time above native movements, independently of list filters and pages.
- Add an Unreconciled movements view using native reconciliation status, retained
  through account selection, search, sorting and pagination.

## 1.19.32 — 2026-11-04

- Show each reconciliation candidate’s recorded bank account reference on its
  card, retaining individual approval buttons and using a dash for unbanked records.

## 1.19.31 — 2026-11-04

- Keep individual reconciliation buttons when automatic batch detection finds
  nearby payments, description hints or a learned batch prediction. Checkbox
  allocation requires the explicit Search batch payments action.

## 1.19.30 — 2026-11-04

- Show a repeated payment/reference label only once on reconciliation cards.
  Retain the counterparty line when it adds a different name.

## 1.19.29 — 2026-11-04

- Align larger candidate amounts to the right of the date on the top row. Use
  the same prominent date/amount row above each pending sidebar description.

## 1.19.28 — 2026-11-04

- Move candidate dates to the top of selected-line reconciliation cards and make
  them larger and bold for easier review.

## 1.19.27 — 2026-11-04

- Allow signed one-by-one approval of an exact existing movement in the statement
  account while another-account payment warning is visible. Preserve the other
  payment/account and retain bulk, automatic and invoice/payment creation blocks.
- Sign the approval context and warning state, revalidate under locks and audit
  the explicit choice. No schema or scheduler changes.

## 1.19.26 — 2026-11-04

- Show possible other-account invoice payments on initial line selection using
  exact amount and nearby booking dates, even without a matching bank reference
  or full supplier name. Retain explicit reviewed account correction and separate
  reconciliation; automatic matching and financial execution are unchanged.

## 1.19.25 — 2026-11-04

- Continue successful one-by-one reconciliation in the displayed pending order
  instead of restarting at the first database row. Preserve search and sort
  across signed approval, native allocation and bank/tax/invoice creation.
- Revalidate continuation against current company/account pending rows. Keep
  failed or partial actions on the selected line; financial execution is unchanged.

## 1.19.24 — 2026-11-04

- Make Next follow the selected pending line in the displayed queue, including
  after manual selection or restoring a saved order. Preserve the cyclic order
  and open the first visible line when search hides the current selection.
- No financial, schema or scheduler changes.

## 1.19.23 — 2026-11-04

- Show customer and supplier draft invoices in selected-line reconciliation.
  Expand Validate invoice and confirm before native validation; payment and
  reconciliation remain separate explicit actions.
- Enforce native permissions, company ownership and a single-use review of
  unchanged invoice/source evidence. Keep drafts outside automatic and bulk
  matching; warehouse-dependent validation opens the native invoice options.

## 1.19.22 — 2026-11-04

- Reload corrected tax movements through the same projection as ordinary
  candidates. Keep displayed tax details and the signed approval identical so
  the first reconciliation attempt after account correction is accepted.
- Preserve exact review validation; changed records still require a new review.

## 1.19.21 — 2026-11-04

- Show existing tax/invoice payments flagged in another account immediately in
  the normal matching panel, without pressing Search. Keep their standard cards,
  reviewed account correction and reconciliation safeguards; do not show an
  empty-results message or default to creation when those records are present.

## 1.19.20 — 2026-11-04

- Use the standard Record payment and reconcile action text for existing taxes.
  Translate native tax payment labels through the shared bank-label renderer.
  Keep the same candidate-card layout and controls for all reconciliation types.

## 1.19.19 — 2026-11-04

- Remove the large payment-account warning banner above one-by-one reconciliation.
  Keep existing other-account search/correction cards and server-side safeguards.

## 1.19.18 — 2026-11-04

- Reconcile existing taxes/social contributions and unbanked tax payments through
  signed manual review. Compute remaining balances from native payments; use the
  configured active payment method and native paid/partial-payment lifecycle.
- Reuse banked tax movements without duplicate candidates or financial records.
  Include tax evidence in other-account search and reviewed account correction;
  flag possible misposted DUC/social-tax payments before approval or automation.
- Recheck parent-company ownership, reviewed tax identity/method, currency and
  current balances under locks. Commit payments, links, reconciliation and audit
  atomically. No schema or scheduler change.

## 1.19.17 — 2026-11-04

- Translate native `(banktransfert)` labels in reconciliation cards and movement
  search results. Preserve stored references, signed reviews and financial data.

## 1.19.16 — 2026-11-04

- Use the same per-card action layout for ordinary bank movements, invoices and
  payments in one-by-one review. Native movements use signed approval of their
  exact persisted amount and account through the existing service.
- Keep multiple native selections and allocation controls in batch mode.
  No schema or scheduler changes.

## 1.19.15 — 2026-11-04

- Give each eligible one-by-one invoice/payment candidate its own signed action,
  including equal candidates. Confirm exactly the clicked card after revalidation;
  reject signatures from another card. Keep unsafe actions visibly disabled.
- Preserve matched/bulk ambiguity safeguards and unattended matching rules.
  No schema or scheduler changes.

## 1.19.14 — 2026-11-04

- Show candidate dates on their own line immediately below the reference and
  record type in one-by-one reconciliation, followed by the counterparty name.

## 1.19.13 — 2026-11-04

- Record an existing invoice's payment and reconcile directly in one-by-one
  review. Submit a signed displayed pair on the same page and return to its queue;
  preserve account/sort context and retain the line on failure.
- Share manual review preparation/execution with matched and bulk review. Keep
  CSRF, permissions, ownership, ambiguity and execution safeguards unchanged.
  Prevent native allocation scripts from intercepting document-only approval.
  No schema or scheduler changes.

## 1.19.12 — 2026-11-04

- Identify invoice/payment candidates correctly in selected-line reconciliation.
  Open their explicit signed individual review instead of submitting unsupported
  native-movement checkboxes. Show the payment consequence before approval.
- Review an explicit owned statement source without scanning the whole queue;
  preserve shared suggestion, ambiguity, signature and execution safeguards.
  No schema or scheduler changes.

## 1.19.11 — 2026-11-04

- Preserve distinct identical-looking rows in reviewed XLSX imports through an
  explicit verified source-file checksum and original row identity. Replays skip
  the original rows, changed identities fail closed, and older row hashes remain
  recognized. Ordinary import duplicate checks remain unchanged. No schema change.

## 1.19.10 — 2026-11-04

- Preserve a reviewed original bank file's within-day sequence, value dates and
  running balances across import batches and duplicate-skipped feed movements.
  Date sorting reverses that sequence before pagination and header filtering.
- Attach source checksum and row evidence atomically to existing statement
  metadata. Keep feed identities, staged amounts/statuses, native movements,
  payments and reconciliation receipts unchanged. No schema or scheduler change.
- Normalize description encodings in the read projection for legacy latin1
  databases; preserve UTF-8 accents without changing stored source columns.

## 1.19.9 — 2026-11-04

- Search existing movements in other owned accounts from selected-line reconciliation.
  Keep these results unselectable until an explicit, reviewed account correction.
- Preserve native movements, payments and invoice allocations. Recheck ownership,
  currency, source facts, accounting/reconciliation locks and protected operations
  under locks; commit the account-only change and its audit atomically.
  Reconciliation remains a separate action. No schema or scheduler changes.

## 1.19.8 — 2026-11-04

- Keep reconciliation primary-button text white on hover, keyboard focus and
  press. Match the native theme selector specificity so the theme's dark text cannot
  override the green button style. Financial actions remain unchanged.

## 1.19.7 — 2026-11-04

- Allow one daily Fintable collection across all active companies, defaulting to
  08:45 Europe/Lisbon. Retain support for existing two-slot schedules, slot
  idempotency, retry bounds and the single native scheduler. No schema change.

## 1.19.6 — 2026-11-04

- Flag possible invoice payments recorded in another owned account when the bank
  omits a payment reference but supplies the complete counterparty name, with the
  exact signed amount/currency and a nearby date. Require one invoice counterparty;
  normalize accents, punctuation and internal display codes for name evidence.
- Keep name evidence advisory: no cross-account reconciliation, account changes
  or relaxation of unattended matching. No schema or scheduler changes.

## 1.19.5 — 2026-11-04

- Add Next (pt_PT: Seguinte) to move the first visible pending line to the bottom
  and open the next one. Keep queue order within the tab, company, user, account
  and sort; pending status and financial records remain unchanged.
- Remove the selected-line Resolve this line later control. Bulk deferral remains
  available from pending lines. No schema or scheduler changes.

## 1.19.4 — 2026-11-03

- Wrap the native bulk paging title on small screens, preserving its page-size
  selector and eliminating horizontal overflow. Extend the synthetic native shell.

## 1.19.3 — 2026-11-03

- Align individual matched and bulk review with the reconciliation workspace:
  separate statement and existing-record summaries, allocation differences,
  explicit payment consequences and expandable evidence.
- Show live bulk selection counts and exact per-currency totals; retain signed
  manual approval, stable scanning and native navigation. Empty match results
  open the permitted creation workflow through the selected account context.
- Add synthetic view and interaction coverage. No schema or scheduler changes.

## 1.19.2 — 2026-11-03

- Open record creation when a selected statement line has no existing candidates
  and creation is permitted. Preserve explicit matching searches, restrictions
  and failed-creation inputs. No financial execution or schema changes.

## 1.19.1 — 2026-11-03

- Keep Reconcile (pt_PT: Reconciliar) inside the native Banks/Cash left-menu
  group instead of rendering it outside the group after sorting.

## 1.19.0 — 2026-11-03

- Redesign reconciliation around a compact searchable queue and a selected-line
  summary, with separate existing-entry matching and record-creation workflows.
- Show live allocation totals and differences; make bank entry, tax payment and
  supplier invoice consequences explicit. Preserve service execution safeguards.
- Add responsive queue disclosure, keyboard workflow selection and accessible
  invoice review. Retain creation inputs after errors and show persistent results.
- Add synthetic view/interaction fixtures and decimal-boundary checks. No schema
  or scheduler changes. See [workspace validation](RECONCILIATION_UI.md).

## 1.18.17 — 2026-11-03

- Add the Reconcile shortcut (pt_PT: Reconciliar) to the native bank left menu
  for internal bank and workspace readers, preserving account children and links.

## 1.18.16 — 2026-11-03

- Default the account overview to CO_ accounts, then other bank-feed-connected
  accounts, then remaining accounts, with reference ordering within each group.
  Preserve manual column sorting and stable pagination.

## 1.18.15 — 2026-11-03

- Correct batch learning feature scaling and Random Forest loading. Version new
  samples, retain incompatible legacy evidence, and learn once per current native
  movement from confirmed manual snapshots. Undone/corrected outcomes no longer
  inflate or silently retain obsolete training labels.
- Validate on later observations without duplicate feature leakage; report failed
  predictions, F1, balanced accuracy and a majority-class baseline. Keep financial
  approval rules unchanged.
- Require supplier identity support and abstain on unfamiliar/conflicting evidence.
  Isolate approved header examples by company, reject ambiguous mappings, and
  serialize concurrent template saves. Restrict/private-cache model restoration.
- See [learning design, upgrade behavior and validation](MACHINE_LEARNING.md).

## 1.18.14 — 2026-11-03

- Use native Dolibarr pagination for account lists, imported statements and their
  lines, connection accounts and the installation feed company summary. Retain
  account/view context, page size and complete-result sorting across navigation.

## 1.18.13 — 2026-11-03

- Prefix suggested native-movement descriptions with their linked payment
  references. Revalidate company, movement and invoice-parent ownership without
  changing matching scores.
- Use search inputs for literal statement text filters so native numeric-search
  tooltips do not advertise unsupported text expressions.

## 1.18.12 — 2026-11-03

- Add combined-statement table header filters and native Dolibarr pagination,
  including page size, direct page entry, sorting and search/reset controls.
- Filter the complete owned-account projection before pagination, preserving
  original and calculated balances and the source evidence status.

## 1.18.11 — 2026-11-03

- Show the recorded bank account reference in suggested correspondence panels for
  native movements and linked payments. Bind that account to manual review approval.

## 1.18.10 — 2026-11-03

- Keep review panels stable during background progress; show individual matches
  after sorting finishes and stop polling when ready.
- Add explicit online payment lookup index maintenance for large native payment
  histories. Preserve candidate rules, ownership checks and financial records.

## 1.18.9 — 2026-11-03

- Confirm the current matched pair directly with its reconciliation button. Remove
  the individual review checkboxes; keep signed-pair revalidation and bulk approval.

## 1.18.8 — 2026-11-03

- Open account movements from each account reference. Keep account details on a
  pencil icon beside the reference and remove the separate row actions column.

## 1.18.7 — 2026-11-03

- Add a matched-only reconciliation tab with one proposed pair at a time, account
  filtering and previous/next navigation. Reuse the bounded background scan and
  signed manual confirmation; unmatched and wrong-account-review lines stay pending.

## 1.18.6 — 2026-11-03

- Show only account references in statement account columns and filters.

## 1.18.5 — 2026-11-03

- Remove the visible Calculated label beneath statement balances. Keep the
  calculation and source information in the balance tooltip.

## 1.18.4 — 2026-11-03

- Show calculated running balances when the feed supplies only a current bank
  balance. Work backwards across the complete collected account history using
  exact decimals; sorting and pagination retain each line's balance.
- Label calculated values and preserve supplied balances. Same-day ordering uses
  the imported statement order because the feed supplies no transaction times.
  Reject incomplete collections, changed mappings, conflicts, duplicates and
  missing or inconsistent source links. No persisted balance or ledger changes.

## 1.18.3 — 2026-11-03

- Open all imported statements when arriving from an account without imports,
  keeping the statement filter and displayed account scope consistent.

## 1.18.2 — 2026-11-03

- Limit statement-view account filters to current-company accounts with imported
  statements, including legacy imports. Other operational selectors are unchanged.

## 1.18.1 — 2026-11-03

- Hide provider external transaction identifiers from combined and individual
  statement tables. Preserve bank descriptions, payment references, amounts and
  stored source identities used for duplicate detection.

## 1.18.0 — 2026-11-03

- Add a Bank statement tab combining all imported statement movements in one
  company/account-scoped table, including pending and legacy imports.
- Show operation/value dates, original descriptions and references, debit, credit,
  currency, supplied bank balances, source statements and reconciliation status.
  Sort before pagination; mapped native entries appear once. Missing balances
  remain unknown. No schema, ledger, REST or scheduler changes.

## 1.17.0 — 2026-11-03

- Flag possible invoice payments recorded in another company-owned bank account
  during automatic preview, bulk review and individual reconciliation. Show the
  recorded and statement accounts, payment and existing native movement to verify.
- Keep suspected mistakes pending, exclude them from automatic execution and bulk
  approval, and require a reviewed native correction before ordinary matching resumes.
  Exact signed amount, currency, nearby dates and a complete payment reference are
  required; ambiguous candidates remain visible for review. No schema migration,
  automatic account correction, new payments or scheduler configuration changes.

## 1.16.3 — 2026-11-03

- Shorten the Portuguese bank refresh heading to “Última atualização”.

## 1.16.2 — 2026-11-03

- Show only the bank refresh date and time in the account overview update column.
  Collection details remain on the bank feeds page; synchronization is unchanged.

## 1.16.1 — 2026-11-03

- Show the daily feed bank balance, bank refresh and collection times in the
  account overview beside the separately labelled Dolibarr ledger balance.
- Keep missing balances distinct from zero and expose stale/failed feed states.
  Scope snapshots by current company, workspace, account, currency and IBAN.
- Keep wide account tables scrollable inside the content area.
- No schema, accounting, scheduler or REST contract changes.

## 1.16.0 — 2026-11-02

- Add authenticated, current-company REST reads for accounts, statements, original
  imported lines and audit metadata, supporting KreaMCP without a parallel ledger.
- Preserve decimal amounts, explicit currencies, staging/native ID namespaces,
  link discrepancy states and bounded SQL pagination. Both native bank and
  KreaBank read permissions are required; external users are denied.
- No schema migration, financial writes, feed synchronization or scheduler changes.
  See [REST integration](API.md) for deployment order and regression checks.

## 1.15.6 — 2026-11-02

- Require an explicit active native payment mode for automatic TPA receipts.
  Revalidate dictionary scope and availability before creating the bank line;
  missing or disabled modes fail closed. No schema migration or new scheduler.

## 1.15.5 — 2026-11-02

- Preserve printed terminal identifiers, including leading zeroes, and scope
  duplicate TPA closure checks to their booking day. Bank settlement streams
  can legitimately reuse counters on later dates. Retain native-ledger conflicts,
  source-identity checks and atomic receipt creation. No schema migration.

## 1.15.4 — 2026-11-02

- Add opt-in automatic TPA settlement receipts to the existing company runner.
  Recognize complete FECHO TPA closure identities, reuse safe existing matches,
  and create native card receipts (CB) only without competing ledger/import evidence.
- Preserve company/account restrictions, preview mode and atomic audit/rollback.
  No schema migration or additional scheduler; see [TPA receipts](TPA_RECEIPTS.md).

## 1.15.3 — 2026-11-01

- Pass the native `account` parameter in treasury links and account-filter
  redirects, fixing `ErrorBankAccountNotFound` and the missing page layout.
- No schema, registration or scheduler changes. Replace old `treso.php?id=…`
  bookmarks with `treso.php?account=…`.

## 1.15.2 — 2026-11-01

- Align account-table balance/action headings with their values.
- Add ascending/descending sorting across operational lists, reconciliation cards,
  bulk review, import previews and administration data tables. Preserve filters,
  company/account scope, signed review pairs and bounded background scanning.
- Keep history/audit ordering independent and their recent window fixed across
  pages. No schema or scheduler migration; see [list sorting](LISTS.md).

## 1.15.1 — 2026-11-01

- Show KreaBank amounts, balances, totals and percentages with two decimal places,
  including import previews, reconciliation and quick-entry amounts. Preserve
  localized separators, stored evidence and calculation/matching precision.
- Cap native bank-list displays at two decimals for the current request without
  changing saved Dolibarr settings. No schema migration.

## 1.15.0 — 2026-11-01

- Configure company-owned restricted/main account pairs, including several
  restricted accounts sharing one main account. Enforce the relationship in
  KreaBank reconciliation and native internal transfers.
- Add opt-in automatic two-sided transfer reconciliation to the existing runner.
  Reuse native transfers or materialize both proven statement legs atomically;
  retain strong identity, exact amount, ambiguity, permission and retry guards.
- Pair configuration alone enables no scheduled jobs. No schema migration;
  see [account pairs](ACCOUNT_PAIRS.md) for activation and rollback.

## 1.14.27 — 2026-11-01

- Rename only the account-list submenu; retain the native Bank/Cash heading that
  uses the same route.

## 1.14.26 — 2026-11-01

- Replace the accounts overview filter form with compact all/bank/cash/closed
  view links, highlighting the active type. Operational account filters stay separate.

## 1.14.25 — 2026-11-01

- Rename the native banking List menu entry to Account list.
- Keep new-account creation in the native layout without a workspace header,
  account selector or operational tabs.

- Show only the bank-account filter on operational pages and only the account-type
  filter on the standalone accounts overview. Remove hidden account/type context
  that cannot be changed through those controls.
- Stop carrying account types into operational links and queries; old `kind=closed`
  URLs no longer hide operational data. Preserve current-company account ownership.

## 1.14.24 — 2026-11-01

- Separate account management from the five operational banking tabs. Keep account
  details and tools on their own pages, accessible through the accounts list.
- Use one separate account/type filter panel on movements, statements,
  reconciliation, connections and history; remove the old header selector.
- Apply type filters before counting/pagination, retaining company ownership and
  filter state across navigation, searches and bulk scans. Refresh open bulk-review
  forms after upgrading. No schema, financial-data or scheduler migration.

## 1.14.23 — 2026-11-01

- Keep internal transfers in the native layout without the KreaBank workspace
  header, account selector or tabs. Preserve the native left menu and transfer flow.

## 1.14.22 — 2026-11-01

- Separate account-list filters from banking navigation. Group the owned-account
  selector and account-type dropdown above the table instead of tab-style filters.
- Submit both filters together, preserving their values without an intermediate
  view redirect. Other banking pages retain their account-context selector.

## 1.14.21 — 2026-11-01

- Place the bank-account selector below the banking/company heading, aligned to
  the left above the workspace tabs.

## 1.14.20 — 2026-11-01

- Keep automatic reconciliation accessible only through module configuration;
  remove its operational left-menu shortcut.
- Move selected-account tools into account-options tabs and remove their left-menu
  section. Preserve native bank navigation and company/account ownership checks.

## 1.14.19 — 2026-11-01

- Remove the duplicate standalone banking heading. Place automatic reconciliation
  and the restricted feed shortcut under the existing native Bank/Cash menu.
- Keep the banking entry point, account tools and permissions unchanged.

## 1.14.18 — 2026-11-01

- Use Dolibarr’s supported menu condition syntax for automatic reconciliation
  visibility, retaining administrator, internal-user and write-permission checks.

## 1.14.17 — 2026-11-01

- Remove the floating “More options” dropdown. Keep transfers and cheque deposits
  in their native left-menu entries and add permission-scoped automatic settings.
- Place selected-account tools in the native left menu, validating current-company
  ownership before rendering the links. No financial or scheduler changes.

## 1.14.16 — 2026-11-01

- Restore the native Dolibarr left menu and its standard content layout on all
  banking pages. Keep the simplified banking header and account controls.
- No business-data, permission, schema or scheduler changes.

## 1.14.15 — 2026-11-01

- Keep the accounts overview consistent with its selected account and native
  account type. Restore a compact all/reconciled view switch in Movements.
- Fold longer reconciliation guidance into optional help and refine banking labels.

## 1.14.14 — 2026-11-01

- Use the full banking content width after hiding the native sidebar, and remove
  the redundant native content border/spacing.

## 1.14.13 — 2026-11-01

- Replace layered bank menus with one workspace header, an owned-account selector
  and a clean accounts overview. Hide the native banking sidebar and tabs within
  this workspace; retain account tools in a compact options menu.
- Remove explanatory integration banners and duplicate bulk-review headings.
  Place import within statements and preserve native ledger/lifecycle behavior.
- Scope native list reads to the current owner company and keep financial writes,
  reconciliation identity checks and schedules unchanged. No schema migration.

## 1.14.12 — 2026-11-01

- Leave competing bulk candidates pending instead of selecting the first equal
  amount/date invoice. Preserve explicit review of unique suggestions.
- Revalidate company and bank-account ownership for prepared lines and every
  execution target before native writes; reject foreign payment parents, account
  links, signed-direction and currency conflicts.
- Show the source account/owner and target document reference in bulk review.
  No schema, scheduler or financial-data migration.

## 1.14.11 — 2026-11-01

- Reconcile explicitly reviewed bulk selections through the native service instead
  of skipping them for automatic-confidence rules. Bind approval to the exact
  displayed pairs, reject changed/expired reviews and show the outcome after redirect.
- Count complete payee names found in bank descriptions and explain scores as points.
  Preserve strict unattended matching, company/account boundaries, replay protection,
  transaction rollback and atomic manual audits, including legacy/native ID collisions.
- No schema or scheduler change. Refresh open bulk forms before approving. See
  [bulk review](BULK_REVIEW.md).

## 1.14.10 — 2026-11-01

- Invalidate cached shared bank styles so the integration panel and links render
  consistently on native and KreaBank pages.

## 1.14.9 — 2026-11-01

- Translate reconciliation states in the connected statement view and avoid
  repeating the native matched filter in generated sort/pagination links.

## 1.14.8 — 2026-11-01

- Connect imported statements, native account balances, statement reports and bank
  movements with one read-only view and account-aware links on both workspaces.
- Show staged and legacy imports together; expose missing, mismatched and
  unconfirmed native links instead of presenting them as verified matches.
- Opening or exporting a statement no longer creates native bank movements.
- Add an optional KreaBank reconciliation filter to the native movements list,
  preserving native posting dates and company ownership. No schema, scheduler
  or business-data migration. See [bank integration](BANK_INTEGRATION.md).

## 1.14.7 — 2026-11-01

- Render background status translations as plain text and hide inactive controls
  consistently with native button styles.

## 1.14.6 — 2026-11-01

- Open bulk review immediately and check suggestions in bounded background requests,
  with per-line budget checks and a current-page presentation cache.
- Release the session lock during matching so navigation stays available; retain
  selections, pause while reviewing, and reject stale concurrent results.
- Preserve confirmation-time matching, permissions and safe-match rules. No schema
  change or scheduler configuration change. See [bulk review](BULK_REVIEW.md).

## 1.14.5 — 2026-11-01

- Render the shared native tab bar without an extra content wrapper or duplicate
  container ID. Keep legacy batch account links aligned with the account selector.

## 1.14.4 — 2026-11-01

- Connect native bank account tabs and KreaBank through a shared account context.
- Group the workspace into reconciliation, import, connections and history; keep
  batch review and pending lines inside reconciliation. Clearly label native
  statement numbering and preserve all native account pages.
- Apply account filters to pending lists, batch scans and reconciliation history;
  retain context through forms and pagination. Company audit events remain
  explicitly company-wide. No schema change. See [navigation](NAVIGATION.md).

## 1.14.3 — 2026-11-01

- Normalize the company ID supplied by native scheduled jobs before checking
  reconciliation permissions. Preserve rejection of foreign and global companies.
- Cover native fetched job IDs in the automatic reconciliation regression suite.
  No schema change.

## 1.14.2 — 2026-11-01

- Add an optional isolated Compose worker that selects only the native Fintable
  job, keeps scheduler credentials in memory and stops active jobs gracefully.
- Document read-only collection in secondary installations without enabling
  other cloned scheduled jobs or automatic reconciliation. No schema change.

## 1.14.1 — 2026-11-01

- Parse bank matching dates in a fixed timezone so server timezone differences
  cannot shorten the calendar-day tolerance at midnight.

## 1.14.0 — 2026-11-01

- Add company-scoped automatic matching against existing native bank movements,
  with an explicit account selection, disabled default, previews and native scheduling.
- Revalidate identity, amount, currency, date, ownership and ambiguity under locks;
  retain duplicate, skipped and conflicting source lines for review.
- Persist automatic reconciliation and its audit atomically, without creating
  invoices, payments or new bank movements. See [operations](AUTOMATIC_RECONCILIATION.md).

## 1.13.4 — 2026-11-01

- Distinguish a provider outage from expired bank authorization.
- Show eligible bank accounts by default; keep other bank records available through a view toggle.

## 1.13.3 — 2026-11-01

- Collect finished banks independently while other banks refresh, with bounded waits and per-account status.

## 1.13.2 — 2026-11-01

- Check native bank ownership directly when Account::fetch() omits its entity.
- Decode native encrypted refresh settings while retaining protected token storage.
- Initialize Dolibarr translations in the CLI installer and collector (1.13.1).

## 1.13.0 — 2026-11-01

- Add Fintable API collection, twice-daily timezone-aware native scheduling,
  encrypted credentials and company-scoped balances/status pages.
- Route feed movements through existing statement staging with stable source
  identities, atomic retries, pagination, incremental overlap and correction review.
- Require unique IBAN/currency ownership and reject imports into another entity.
- Keep structured feed amounts out of file-mapping repair heuristics.

Earlier release notes remain in the existing maintainer changelog.
