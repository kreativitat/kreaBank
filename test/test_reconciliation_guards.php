#!/usr/bin/env php
<?php
/* Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

$rootDir = dirname(__DIR__);
$serviceFile = $rootDir.'/class/KreaBankService.class.php';
$nativeFile = $rootDir.'/class/KreaBankNativeBankAdapter.class.php';
$bulkFile = $rootDir.'/bulkmatch.php';
$reconcileFile = $rootDir.'/line_workspace.inc.php';
$pendingFile = $rootDir.'/pending.php';
$historyFile = $rootDir.'/history.php';
$importFile = $rootDir.'/import.php';
$setupFile = $rootDir.'/admin/setup.php';
$moduleFile = $rootDir.'/core/modules/modKreaBank.class.php';
$parserFile = $rootDir.'/class/KreaBankParser.class.php';
$runtimeFile = $rootDir.'/test/test_reconciliation_runtime.php';
$quickFlowRuntimeFile = $rootDir.'/test/test_reconciliation_quickflows_runtime.php';

$readFile = static function ($path) {
	$content = @file_get_contents($path);
	if (!is_string($content) || $content === '') {
		throw new RuntimeException('Unable to read '.$path);
	}

	return $content;
};

$extractFunctionBody = static function ($source, $functionName) {
	$needle = 'function '.$functionName.'(';
	$start = strpos($source, $needle);
	if ($start === false) {
		return '';
	}
	$braceStart = strpos($source, '{', $start);
	if ($braceStart === false) {
		return '';
	}

	$depth = 0;
	$length = strlen($source);
	for ($i = $braceStart; $i < $length; $i++) {
		$char = $source[$i];
		if ($char === '{') {
			$depth++;
		} elseif ($char === '}') {
			$depth--;
			if ($depth === 0) {
				return substr($source, $braceStart + 1, $i - $braceStart - 1);
			}
		}
	}

	return '';
};

$assertContains = static function ($haystack, $needle, $label, &$errors) {
	if (strpos($haystack, $needle) === false) {
		$errors[] = $label.' (missing: '.$needle.')';
	}
};

try {
	$serviceSource = $readFile($serviceFile);
	$nativeSource = $readFile($nativeFile);
	$bulkSource = $readFile($bulkFile);
	$manualReviewSource = $readFile($rootDir . '/lib/kreabank_manual_review.lib.php');
	$reviewViewSource = $readFile($rootDir . '/lib/kreabank_review_view.lib.php');
	$bulkScanSource = $readFile($rootDir.'/lib/kreabank_bulk.lib.php');
	$reconcileSource = $readFile($reconcileFile);
	$pendingSource = $readFile($pendingFile);
	$historySource = $readFile($historyFile);
	$importSource = $readFile($importFile);
	$setupSource = $readFile($setupFile);
	$moduleSource = $readFile($moduleFile);
	$parserSource = $readFile($parserFile);
} catch (Throwable $e) {
	fwrite(STDERR, $e->getMessage().PHP_EOL);
	exit(1);
}

$errors = array();

$undoBody = $extractFunctionBody($serviceSource, 'undoReconciliation');
if ($undoBody === '') {
	$errors[] = 'Unable to parse undoReconciliation body';
} else {
	$assertContains($undoBody, 'if (!$this->db->begin()) {', 'undo should validate DB transaction start', $errors);
	$assertContains($undoBody, 'if (!$this->db->commit())', 'undo should validate DB commit', $errors);
	$assertContains($undoBody, '$this->db->rollback();', 'undo should rollback on failure', $errors);
	$assertContains($undoBody, 'if (!$this->native->markStatementLinePending($lineId, $source))', 'undo should validate staged line reset', $errors);
}

$reconcileBody = $extractFunctionBody($serviceSource, 'reconcileLine');
if ($reconcileBody === '') {
	$errors[] = 'Unable to parse reconcileLine body';
} else {
	$assertContains($reconcileBody, '$selectedNativeBankLink = $this->findSelectedNativeBankLink($links);', 'reconcile should pre-detect selected native bank candidates', $errors);
	$assertContains($reconcileBody, '$selectedLinkedPaymentBankLink = $this->findSelectedLinkedPaymentBankLink($links);', 'reconcile should pre-detect linked payment native bank candidates', $errors);
	$assertContains($reconcileBody, '$this->resolveExistingNativeBankLineForReconciliation(', 'reconcile should reuse an existing native bank line instead of cloning it', $errors);
	$assertContains($reconcileBody, '$this->resolveLinkedPaymentNativeBankLineForReconciliation(', 'reconcile should reuse the native bank line already attached to linked payments', $errors);
	$assertContains($reconcileBody, "if (\$docType === 'native_bank') {", 'reconcile should short-circuit native-bank links after target resolution', $errors);
	$assertContains($reconcileBody, "\$rawDocType === 'payment_linked' || \$rawDocType === 'payment_supplier_linked'", 'reconcile should short-circuit linked payment aliases after target resolution', $errors);
}

$pendingBody = $extractFunctionBody($nativeSource, 'markStatementLinePending');
if ($pendingBody === '') {
	$errors[] = 'Unable to parse markStatementLinePending body';
} else {
	$assertContains($pendingBody, '!$this->hasManagedNativeLine($nativeLineId)', 'pending reset should detect externally managed native bank lines', $errors);
	$assertContains($pendingBody, 'fk_native_bank_line = NULL', 'pending reset should clear external native bank bindings', $errors);
}

$deleteImportedLockBody = $extractFunctionBody($nativeSource, 'deleteImportedStatement');
$assertContains($deleteImportedLockBody, "' FOR UPDATE'", 'statement deletion should lock its owner account before checking reconciled lines', $errors);
$assertContains($deleteImportedLockBody, '$this->deleteImportedStatementLocked($bankAccountId, $statementRef, $allowReconciled)', 'statement deletion should check and delete inside one locked transaction', $errors);
$deleteImportedBody = $extractFunctionBody($nativeSource, 'deleteImportedStatementLocked');
$assertContains($deleteImportedBody, '$sqlLines .= \' FOR UPDATE\';', 'statement deletion should lock the lines it counts as reconciled', $errors);
if ($deleteImportedBody === '') {
	$errors[] = 'Unable to parse deleteImportedStatement body';
} else {
	$assertContains($deleteImportedBody, '$this->hasManagedNativeLine($nativeLineId)', 'statement deletion should only delete KreaBank-managed native lines', $errors);
	$assertContains($deleteImportedBody, 'if (!$this->db->begin()) {', 'statement deletion should start an explicit DB transaction', $errors);
	$assertContains($deleteImportedBody, '$this->db->commit();', 'statement deletion should commit DB transaction on success', $errors);
	$assertContains($deleteImportedBody, '$this->db->rollback();', 'statement deletion should rollback DB transaction on failure', $errors);
}

$deleteLegacyImportedBody = $extractFunctionBody($nativeSource, 'deleteLegacyImportedStatement');
if ($deleteLegacyImportedBody === '') {
	$errors[] = 'Unable to parse deleteLegacyImportedStatement body';
} else {
	$assertContains($deleteLegacyImportedBody, 'if (!$this->db->begin()) {', 'legacy statement deletion should start an explicit DB transaction', $errors);
	$assertContains($deleteLegacyImportedBody, '$this->db->commit();', 'legacy statement deletion should commit DB transaction on success', $errors);
	$assertContains($deleteLegacyImportedBody, '$this->db->rollback();', 'legacy statement deletion should rollback DB transaction on failure', $errors);
}

$markReconciledBody = $extractFunctionBody($nativeSource, 'markStatementLineReconciled');
if ($markReconciledBody === '') {
	$errors[] = 'Unable to parse markStatementLineReconciled body';
} else {
	$assertContains($markReconciledBody, '$metaExpected = ($metaLineId > 0 && $this->hasManagedNativeLine($metaLineId));', 'markStatementLineReconciled should require the import metadata in the selected namespace', $errors);
	$assertContains($markReconciledBody, 'if ($metaExpected && !$metaUpdated)', 'markStatementLineReconciled should fail when required meta update is missing', $errors);
	$assertContains($markReconciledBody, 'if ($hasStagedRow && !$stagingUpdated)', 'markStatementLineReconciled should fail when required staging update is missing', $errors);
}

$pendingListBody = $extractFunctionBody($nativeSource, 'getPendingLines');
if ($pendingListBody === '') {
	$errors[] = 'Unable to parse getPendingLines body';
} else {
	$assertContains($pendingListBody, '$stagedRows = $this->getPendingLinesFromStaging(', 'pending lines should load staged imports before native/meta legacy rows', $errors);
	$assertContains($pendingListBody, 'return $stagedRows;', 'pending lines should expose staged imports without requiring native bank rows', $errors);
}

$statementRefExistsBody = $extractFunctionBody($nativeSource, 'statementRefExists');
if ($statementRefExistsBody === '') {
	$errors[] = 'Unable to parse statementRefExists body';
} else {
	$assertContains($statementRefExistsBody, "' AND ba.entity = ' . ((int) \$this->entity);", 'statementRefExists native fallback should enforce entity scope', $errors);
}

$tableHasColumnBody = $extractFunctionBody($nativeSource, 'tableHasColumn');
if ($tableHasColumnBody === '') {
	$errors[] = 'Unable to parse tableHasColumn body';
} else {
	$assertContains($tableHasColumnBody, '$tableQuoted = $this->quoteSchemaIdentifier($table);', 'tableHasColumn should sanitize and quote table identifier', $errors);
}

$ensureTableColumnBody = $extractFunctionBody($nativeSource, 'ensureTableColumn');
if ($ensureTableColumnBody === '') {
	$errors[] = 'Unable to parse ensureTableColumn body';
} else {
	$assertContains($ensureTableColumnBody, '$columnQuoted = $this->quoteSchemaIdentifier($column);', 'ensureTableColumn should quote validated column identifier', $errors);
	$assertContains($ensureTableColumnBody, '$this->isSafeColumnDefinition($definition)', 'ensureTableColumn should validate DDL definition tokens', $errors);
}

$stagedRowToLineArrayBody = $extractFunctionBody($nativeSource, 'stagedRowToLineArray');
if ($stagedRowToLineArrayBody === '') {
	$errors[] = 'Unable to parse stagedRowToLineArray body';
} else {
	if (strpos($stagedRowToLineArrayBody, 'if ($isReconciled && $allocated <= 0.00001)') !== false) {
		$errors[] = 'stagedRowToLineArray should not force allocated amount to full absolute amount at read time';
	}
	$assertContains($stagedRowToLineArrayBody, '$this->repairBalanceMappedAsAmount($line)', 'staged rows should repair balance-as-amount mapping failures before reconciliation', $errors);
}

$legacyNativeRowToLineArrayBody = $extractFunctionBody($nativeSource, 'legacyNativeRowToLineArray');
if ($legacyNativeRowToLineArrayBody === '') {
	$errors[] = 'Unable to parse legacyNativeRowToLineArray body';
} else {
	$assertContains($legacyNativeRowToLineArrayBody, '$this->repairBalanceMappedAsAmount($line)', 'legacy native rows should repair balance-as-amount mapping failures before candidate matching', $errors);
	$assertContains($legacyNativeRowToLineArrayBody, '$line[\'allocated_amount\'] = 0.0;', 'legacy native rows should clear stale over-allocation after repaired amount changes', $errors);
}

$buildIdempotencyHashBody = $extractFunctionBody($nativeSource, 'buildIdempotencyHash');
if ($buildIdempotencyHashBody === '') {
	$errors[] = 'Unable to parse buildIdempotencyHash body';
} else {
	$assertContains($buildIdempotencyHashBody, '$bankReference = kreabankNormalizeText(', 'buildIdempotencyHash should include normalized bank reference', $errors);
	$assertContains($buildIdempotencyHashBody, '$operationType = kreabankNormalizeText(', 'buildIdempotencyHash should include normalized operation type', $errors);
}

$importLinesBody = $extractFunctionBody($nativeSource, 'importLines');
if ($importLinesBody === '') {
	$errors[] = 'Unable to parse importLines body';
} else {
	$assertContains($importLinesBody, '$legacyDuplicateHash = $this->buildLegacyIdempotencyHash($bankAccountId, $normalized);', 'importLines should keep legacy duplicate-hash compatibility checks after hash payload expansion', $errors);
	$assertContains($importLinesBody, '$this->insertStatementLineRow(', 'importLines should stage imported statement lines instead of creating native bank entries', $errors);
	if (strpos($importLinesBody, '->addline(') !== false) {
		$errors[] = 'importLines should not create Dolibarr native bank entries before reconciliation';
	}
}

$repairBalanceMappedBody = $extractFunctionBody($nativeSource, 'repairBalanceMappedAsAmount');
if ($repairBalanceMappedBody === '') {
	$errors[] = 'Unable to parse repairBalanceMappedAsAmount body';
} else {
	$assertContains($repairBalanceMappedBody, '$line[\'running_balance\'] = $amount;', 'balance-as-amount repair should preserve original balance-like value', $errors);
	$assertContains($repairBalanceMappedBody, '$line[\'amount\'] = ($direction < 0 ? -$referenceAbs : $referenceAbs);', 'balance-as-amount repair should restore signed movement amount from numeric reference', $errors);
}

$assertContains($nativeSource, 'protected function hasAnyNativeMetaImportedLines()', 'native adapter should expose helper for native-meta fallback gating', $errors);
$assertContains($nativeSource, 'protected function buildLegacyIdempotencyHash(', 'native adapter should keep legacy idempotency hash builder for compatibility checks', $errors);
$assertContains($nativeSource, 'protected function getRecentReconciledLinesFromStaging(', 'native adapter should expose legacy reconciled-history fallback loader', $errors);
$assertContains($nativeSource, 'protected function extractDecimalAmountLikeReference(', 'native adapter should detect decimal movement amounts accidentally mapped into references', $errors);
$assertContains($nativeSource, 'protected function isDecimalAmountTokenForValue(', 'native adapter should clear numeric-only reference fields consumed as repaired amount', $errors);

$recentReconciledBody = $extractFunctionBody($nativeSource, 'getRecentReconciledLines');
if ($recentReconciledBody === '') {
	$errors[] = 'Unable to parse getRecentReconciledLines body';
} else {
	$assertContains($recentReconciledBody, 'if ($this->hasAnyNativeMetaImportedLines()) {', 'recent reconciled history should gate legacy fallback when native/meta imports exist', $errors);
	$assertContains($recentReconciledBody, 'return $this->getRecentReconciledLinesFromStaging((int) $limit, (int) $offset);', 'recent reconciled history should fallback to legacy staged reconciled rows when native history is empty', $errors);
}

$assertContains($serviceSource, 'public function getSuggestionsForLines(', 'service should expose batch suggestions API', $errors);
$assertContains($serviceSource, 'public function getSafeSuggestion(', 'service should expose the shared automatic-match safety contract', $errors);
$assertContains($serviceSource, 'protected function loadBatchMlSamples()', 'service should keep DB-backed batch ML sample loader', $errors);
$assertContains($serviceSource, 'protected function findSelectedNativeBankLink(', 'service should expose native-bank reuse helper', $errors);
$assertContains($serviceSource, 'protected function findSelectedLinkedPaymentBankLink(', 'service should expose linked-payment native-bank reuse helper', $errors);
$assertContains($serviceSource, 'protected function resolveExistingNativeBankLineForReconciliation(', 'service should validate selected native bank lines without cloning them', $errors);
$assertContains($serviceSource, 'protected function resolveLinkedPaymentNativeBankLineForReconciliation(', 'service should resolve linked payment fk_bank without creating staged native rows', $errors);
$assertContains($serviceSource, 'protected function getSupplierMlHashBinCount()', 'service should expose supplier ML hash-bin configuration helper', $errors);
$assertContains($serviceSource, 'return 64;', 'service should use 64 hashed bins for supplier ML text features', $errors);
$assertContains($serviceSource, 'flock($handle, LOCK_EX) ? fwrite($handle, $payloadJson)', 'service should write batch ML cache through the exclusively created private temp handle with lock', $errors);
$assertContains($serviceSource, 'if (!rename($tmpPath, $path))', 'service should atomically replace batch ML cache file after temp write', $errors);
$assertContains($serviceSource, "\$nativeLinkedPaymentIds = array(", 'service should track native-linked payment ids for dedupe', $errors);
$assertContains($serviceSource, '$appendDocuments($this->getOpenNativeBankDocuments(0, $limit, $anchorDate, $intervalDays, $excludeNativeLineId, (int) $bankAccountId, 0, (bool) $includeCustomerTransfers));', 'service should search native bank rows without direction filter when staged import direction is unreliable', $errors);
$assertContains($serviceSource, "if (\$docType === 'payment_linked' && isset(\$nativeLinkedPaymentIds['payment'][\$docId]))", 'service should suppress linked customer payment duplicates when native candidate already exists', $errors);
$assertContains($serviceSource, "if (\$docType === 'payment_supplier_linked' && isset(\$nativeLinkedPaymentIds['payment_supplier'][\$docId]))", 'service should suppress linked supplier payment duplicates when native candidate already exists', $errors);
$assertContains($serviceSource, 'public function predictSupplierForLine(', 'service should expose supplier ML prediction API', $errors);
$assertContains($serviceSource, 'protected function ensureBatchMlSampleTable(', 'service should provide DB-backed batch ML sample table', $errors);
$assertContains($serviceSource, 'public function getBatchMlValidationReport(', 'service should expose batch ML validation metrics API', $errors);
$assertContains($serviceSource, 'public function getAuditRetentionDiagnostics(', 'service should expose audit retention diagnostics API', $errors);
$assertContains($serviceSource, 'public function purgeAuditRowsOlderThanRetention(', 'service should expose audit retention purge API', $errors);
$assertContains($serviceSource, "'minimum_gap_pct' => 15", 'supplier ML should expose minimum confidence gap guard', $errors);
$assertContains($serviceSource, 'low_confidence_gap', 'supplier ML should distinguish low-gap predictions from low-confidence predictions', $errors);
if (strpos($serviceSource, 'function createQuickSupplierInvoiceAndReconcile(') !== false) { $errors[] = 'Removed supplier invoice creation must not remain callable'; }
$openInvoiceBody = $extractFunctionBody($serviceSource, 'getOpenInvoiceDocuments');
if ($openInvoiceBody === '') {
	$errors[] = 'Unable to parse getOpenInvoiceDocuments body';
} else {
	$assertContains($openInvoiceBody, 'paiement_facture as pf WHERE pf.fk_facture = f.rowid', 'customer invoice candidates should subtract existing payments from open balance', $errors);
	$assertContains($openInvoiceBody, 'paiementfourn_facturefourn as pff WHERE pff.fk_facturefourn = f.rowid', 'supplier invoice candidates should subtract existing payments from open balance', $errors);
	$assertContains($openInvoiceBody, 'societe_remise_except as rc', 'invoice candidates should subtract applied deposits and credit notes', $errors);
	$assertContains($openInvoiceBody, 'WHERE rc.entity = ', 'applied deposit and credit-note lookups should enforce explicit entity scope', $errors);
	$assertContains($openInvoiceBody, "' AND f.type <> 2'", 'supplier credit notes remain excluded', $errors);
	$assertContains($openInvoiceBody, "'customer_credit_note'", 'customer refunds require a dedicated reverse document type', $errors);
	$assertContains($openInvoiceBody, '$customerRefundSql', 'customer refund candidates use a separate eligibility predicate', $errors);
	if (substr_count($openInvoiceBody, "' AND f.fk_statut = 1 AND f.paye = 0'") < 2) {
		$errors[] = 'customer and supplier invoice candidates should include only validated unpaid invoices';
	}
}
$customerPaymentBody = $extractFunctionBody($serviceSource, 'createCustomerPaymentForBankLine');
if ($customerPaymentBody === '') {
	$errors[] = 'Unable to parse createCustomerPaymentForBankLine body';
} else {
	$assertContains($customerPaymentBody, "\$this->lockInvoiceForPayment('facture',", 'customer invoice payment should lock the invoice row before validation', $errors);
	$assertContains($customerPaymentBody, '$invoice->status !== Facture::STATUS_VALIDATED', 'customer invoice payment should reject non-validated invoice states', $errors);
	$assertContains($customerPaymentBody, '$this->assertInvoiceAllocationWithinRemaining(', 'customer invoice payment should validate the current remaining balance', $errors);
	$assertContains($customerPaymentBody, '$payment->create($this->user, 1, $invoice->thirdparty)', 'customer payment should use Dolibarr native paid-invoice lifecycle handling', $errors);
}
$supplierPaymentBody = $extractFunctionBody($serviceSource, 'createSupplierPaymentForBankLine');
if ($supplierPaymentBody === '') {
	$errors[] = 'Unable to parse createSupplierPaymentForBankLine body';
} else {
	$assertContains($supplierPaymentBody, "\$this->lockInvoiceForPayment('facture_fourn',", 'supplier invoice payment should lock the invoice row before validation', $errors);
	$assertContains($supplierPaymentBody, '$invoice->status !== FactureFournisseur::STATUS_VALIDATED', 'supplier invoice payment should reject non-validated invoice states', $errors);
	$assertContains($supplierPaymentBody, '$this->assertInvoiceAllocationWithinRemaining(', 'supplier invoice payment should validate the current remaining balance', $errors);
	$assertContains($supplierPaymentBody, '$payment->create($this->user, 1, $invoice->thirdparty)', 'supplier payment should use Dolibarr native paid-invoice lifecycle handling', $errors);
}
$invoiceAllocationBody = $extractFunctionBody($serviceSource, 'assertInvoiceAllocationWithinRemaining');
if ($invoiceAllocationBody === '') {
	$errors[] = 'Unable to parse assertInvoiceAllocationWithinRemaining body';
} else {
	$assertContains($invoiceAllocationBody, '$invoice->getRemainToPay(0)', 'invoice payment validation should use Dolibarr native remaining balance calculation', $errors);
	$assertContains($invoiceAllocationBody, 'allocation exceeds the current remaining balance', 'invoice payment validation should reject stale over-allocation', $errors);
}
if (strpos($serviceSource, 'ensureSupplierInvoicePaidAfterPayment') !== false) {
	$errors[] = 'service should not force supplier invoices to paid after partial payments';
}
$assertContains($nativeSource, 'public function getLineLinksBatch(', 'native adapter should expose batch links API', $errors);
$assertContains($nativeSource, 'protected function hasManagedNativeLine(', 'native adapter should distinguish imported native lines from reused external ones', $errors);
$assertContains($nativeSource, "'operation_date' => 'l.operation_date'", 'native adapter pending sort allowlist should expose logical operation_date key', $errors);
$assertContains($historySource, '$historyReader->links(', 'history should use namespaced batch link retrieval', $errors);
$assertContains($importSource, 'KREABANK_IMPORT_WIZARD_TTL', 'import wizard should support stale session TTL', $errors);
$assertContains($importSource, "glob(\$wizardImportTempDir . '/wiz_*')", 'import wizard should garbage-collect stale temp files', $errors);
$assertContains($importSource, 'setEventMessages($langs->trans(\'ErrorFieldRequired\', $langs->trans(\'BankAccount\')), null, \'warnings\');', 'import analysis should warn but not abort when bank account is missing', $errors);
if (strpos($importSource, "if (\$bankAccountId <= 0) {\n\t\t\tthrow new Exception(\$langs->trans('ErrorFieldRequired', \$langs->trans('BankAccount')));") !== false) {
	$errors[] = 'import analysis should not abort before parsing when bank account is missing';
}
$assertContains($pendingSource, "if (empty(\$sortfield)) {\n\t\$sortfield = 'operation_date';", 'pending page should default sortfield to logical operation_date key', $errors);
$assertContains($pendingSource, "if (\$sortorder !== 'ASC' && \$sortorder !== 'DESC') {\n\t\$sortorder = 'ASC';", 'pending page should validate sortorder locally', $errors);
$assertContains($pendingSource, "GETPOST('button_removefilter_x', 'alpha')", 'pending page should detect Dolibarr clear-filter button _x variant', $errors);
$assertContains($pendingSource, '$operationDateTs = ($operationDateRaw !== \'\' ? strtotime($operationDateRaw) : false);', 'pending page should guard operation date timestamp parsing', $errors);
$assertContains($pendingSource, "(\$operationDateTs !== false && \$operationDateTs > 0) ? dol_print_date(\$operationDateTs, 'day') : '<span class=\"opacitymedium\">-</span>'", 'pending page should render fallback dash when date is invalid', $errors);
$assertContains($historySource, '$enforcePostActionWithToken();', 'history undo action should enforce POST + CSRF token per action', $errors);
$assertContains($historySource, '$historyPoolLimit = 5000;', 'history should keep a bounded fixed reconciliation window across sorted pages', $errors);
$assertContains($historySource, '$auditPoolLimit = 5000;', 'history should keep a bounded fixed audit window across sorted pages', $errors);
foreach (array('preparedRecentRows', 'preparedAuditRows') as $rowsVariable) {
	$sortPosition = strpos($historySource, '$' . $rowsVariable . ' = kreabankListOrderRows(');
	$slicePosition = strpos($historySource, 'array_slice($' . $rowsVariable . ',');
	if ($sortPosition === false || $slicePosition === false || $sortPosition >= $slicePosition) {
		$errors[] = 'History and audit must sort their complete bounded result before pagination: ' . $rowsVariable;
	}
}
$assertContains($historySource, '$recent = $historyReader->recent($historyPoolLimit, 0, $navigationAccountId);', 'history should fetch account-scoped reconciliations using bounded pool limit', $errors);
$assertContains($historySource, '$auditRows = $historyReader->audits($auditPoolLimit);', 'history should fetch audit rows using bounded pool limit', $errors);
$assertContains($historySource, 'kreabankHistoryDocumentUrl(', 'history should validate absolute document URL host before rendering links', $errors);
$assertContains($historySource, '$auditDateLabel = ($auditDateTs !== false && $auditDateTs > 0) ? dol_print_date($auditDateTs, \'dayhour\') : \'<span class="opacitymedium">-</span>\';', 'history should guard invalid audit timestamps before rendering date', $errors);
if (strpos($historySource, 'while (true)') !== false && strpos($historySource, 'getRecentReconciliations($historyFetchChunk, $recentOffset)') !== false) {
	$errors[] = 'history should not scan the full reconciliation dataset with unbounded chunk loops';
}
if (strpos($historySource, "'operator' => 'contains'") !== false) {
	$errors[] = 'history integer line filter should not fallback to substring contains matching';
}
if (strpos($historySource, 'dol_print_date(strtotime((string) $audit[\'datec\']), \'dayhour\')') !== false) {
	$errors[] = 'history should not render audit dates via unchecked strtotime inline';
}
if (strpos($historySource, 'pretty_json') !== false) {
	$errors[] = 'history audit payload processing should not keep unused pretty_json computation path';
}
$assertContains($setupSource, "KREABANK_SUPPLIER_ML_MIN_CONFIDENCE', '70'", 'setup should seed supplier ML confidence default at 70%', $errors);
$assertContains($setupSource, 'KREABANK_BATCH_ML_CLASSIFIER', 'setup should expose batch classifier selection', $errors);
$assertContains($setupSource, 'KREABANK_AUDIT_RETENTION_DAYS', 'setup should expose audit retention setting', $errors);
$assertContains($moduleSource, "KREABANK_SUPPLIER_ML_MIN_CONFIDENCE', 'integer', '70'", 'module descriptor should publish supplier ML confidence default at 70%', $errors);
$assertContains($moduleSource, "KREABANK_BATCH_ML_CLASSIFIER', 'chaine', 'knn'", 'module descriptor should define batch classifier constant', $errors);
$assertContains($moduleSource, "KREABANK_AUDIT_RETENTION_DAYS', 'integer', '365'", 'module descriptor should define audit retention constant', $errors);
$assertContains($moduleSource, "KREABANK_BULKMATCH_MIN_SCORE', 'integer', '100'", 'module descriptor should define bulkmatch minimum score constant', $errors);
$assertContains($moduleSource, "KREABANK_BULKMATCH_AUTO_RELOAD_MAX', 'integer', '30'", 'module descriptor should define bulkmatch auto-refresh limit constant', $errors);
$assertContains($bulkSource, 'KREABANK_BULKMATCH_SCAN_CHUNK_SIZE', 'bulkmatch should honor chunk-size setup', $errors);
$assertContains($bulkSource, 'KREABANK_BULKMATCH_SCAN_REQUEST_BUDGET_MS', 'bulkmatch should honor per-request scan budget', $errors);
$assertContains($bulkSource, 'KREABANK_BULKMATCH_MIN_SCORE', 'bulkmatch should honor minimum score threshold setup', $errors);
$assertContains($bulkSource, 'KREABANK_BULKMATCH_AUTO_RELOAD_MAX', 'bulkmatch should honor maximum auto-refresh attempts setup', $errors);
$assertContains($bulkSource, '$enforcePostActionWithToken();', 'bulkmatch confirm action should enforce POST + CSRF token per action', $errors);
$assertContains($bulkScanSource, "'line_id' => (int) (!empty(\$line['rowid']) ? \$line['rowid'] : 0)", 'bulkmatch scan cache should persist compact line id instead of full line payload', $errors);
$assertContains($bulkScanSource, "'doc_type' => (string) (!empty(\$suggestion['doc_type']) ? \$suggestion['doc_type'] : '')", 'bulkmatch scan cache should persist compact document type in cache', $errors);
$assertContains($bulkScanSource, "'doc_id' => (int) (!empty(\$suggestion['doc_id']) ? \$suggestion['doc_id'] : 0)", 'bulkmatch scan cache should persist compact document id in cache', $errors);
$assertContains($bulkScanSource, "'score' => (int) (!empty(\$suggestion['score']) ? \$suggestion['score'] : 0)", 'bulkmatch scan cache should persist compact score in cache', $errors);
$assertContains($bulkSource, 'kreabankBulkReviewIsValid(', 'manual bulk confirmation must authenticate the exact displayed pair and explicit approval', $errors);
$assertContains($bulkSource, 'KreaBankBulkMatchReviewChanged', 'bulkmatch must report changed or expired reviewed pairs instead of silently skipping them', $errors);
$assertContains($manualReviewSource, '$safeSuggestion = $service->getSafeSuggestion($orderedSuggestions, $bulkMatchMinScore);', 'manual review should use the shared identity, amount, and score-gap safety contract', $errors);
if (strpos($bulkSource . $manualReviewSource, "'is_bulk_safe' => (\$matchScore >= \$bulkMatchMinScore)") !== false) {
	$errors[] = 'bulkmatch should not classify amount-and-date-only suggestions as safe by score alone';
}
$assertContains($bulkSource, 'reload_count', 'bulkmatch should track bounded auto-refresh attempts in scan state', $errors);
$assertContains($reviewViewSource, '$formatDisplayDate = static function ($value)', 'bulkmatch should centralize guarded date rendering helper', $errors);
$assertContains($reviewViewSource, 'if ($ts === false || $ts <= 0)', 'bulkmatch should guard strtotime failures before rendering dates', $errors);
$assertContains($reviewViewSource, "isModEnabled('degema')", 'bulkmatch should guard external degema link rendering by module availability', $errors);
$assertContains($bulkSource, 'fingerprint', 'bulkmatch should track pending queue fingerprint for cache invalidation', $errors);
$assertContains($parserSource, 'readFileContentSafe(', 'parser should use safe file reads with diagnostics', $errors);
$callHelperBody = $extractFunctionBody($parserSource, 'callHelper');
if ($callHelperBody === '') {
	$errors[] = 'Unable to parse callHelper body';
} else {
	$assertContains($callHelperBody, '$allowed = $this->getStrategyHelperAllowlist();', 'callHelper should resolve helper allowlist through extensible accessor', $errors);
}
$assertContains($parserSource, 'public function registerStrategyHelper(', 'parser should expose helper allowlist extension method', $errors);
$assertContains($parserSource, 'protected function getStrategyHelperAllowlist()', 'parser should expose merged strategy helper allowlist accessor', $errors);

$analyzeBody = $extractFunctionBody($parserSource, 'analyze');
if ($analyzeBody === '') {
	$errors[] = 'Unable to parse analyze body';
} else {
	$assertContains($analyzeBody, 'KreaBank parser analyze forced mapping fallback parse failed:', 'analyze should log forced-mapping fallback parse failures', $errors);
	$assertContains($analyzeBody, 'KreaBank parser analyze automatic parse fallback failed:', 'analyze should log automatic fallback parse failures', $errors);
}

$detectFormatBody = $extractFunctionBody($parserSource, 'detectFormat');
if ($detectFormatBody === '') {
	$errors[] = 'Unable to parse detectFormat body';
} else {
	$assertContains($detectFormatBody, "return 'csv';", 'detectFormat should use explicit csv fallback return', $errors);
	if (strpos($detectFormatBody, "return (\$ext === 'csv' ? 'csv' : 'csv');") !== false) {
		$errors[] = 'detectFormat should not keep dead csv ternary fallback';
	}
}

$parseDateBody = $extractFunctionBody($parserSource, 'parseDate');
if ($parseDateBody === '') {
	$errors[] = 'Unable to parse parseDate body';
} else {
	$assertContains($parseDateBody, 'if ($ymdValid && $dmyValid)', 'parseDate should handle ambiguous 8-digit date tokens explicitly', $errors);
	$assertContains($parseDateBody, '$preferYmd = ($firstFourDigits >= 1970 && $firstFourDigits <= ($currentYear + 5));', 'parseDate should use plausible-year threshold when resolving ambiguous 8-digit dates', $errors);
	$assertContains($parseDateBody, 'ambiguous 8-digit date token', 'parseDate should emit ambiguity diagnostics for ambiguous compact dates', $errors);
}
$resolveThreePartBankDateBody = $extractFunctionBody($parserSource, 'resolveThreePartBankDate');
if ($resolveThreePartBankDateBody === '') {
	$errors[] = 'Unable to parse resolveThreePartBankDate body';
} else {
	$assertContains($resolveThreePartBankDateBody, '$ddmmyyyyCandidate = $this->validateBankDateParts($c, $b, $a);', 'resolveThreePartBankDate should evaluate DD/MM/YYYY candidate explicitly for ambiguous tokens', $errors);
	$assertContains($resolveThreePartBankDateBody, '$mmddyyyyCandidate = $this->validateBankDateParts($c, $a, $b);', 'resolveThreePartBankDate should evaluate MM/DD/YYYY candidate explicitly for ambiguous tokens', $errors);
	$assertContains($resolveThreePartBankDateBody, '$contextMonth = $this->inferBankDateMonth(null, $context);', 'resolveThreePartBankDate should use context month when both day/month tokens are <=12', $errors);
}

$parseLocalizedNumberBody = $extractFunctionBody($parserSource, 'parseLocalizedNumber');
if ($parseLocalizedNumberBody === '') {
	$errors[] = 'Unable to parse parseLocalizedNumber body';
} else {
	$assertContains($parseLocalizedNumberBody, '$hasLeadingMinus = (substr($value, 0, 1) === \'-\');', 'parseLocalizedNumber should normalize leading minus in a single sign pass', $errors);
	$assertContains($parseLocalizedNumberBody, '$hasTrailingMinus = (substr($value, -1) === \'-\');', 'parseLocalizedNumber should normalize trailing minus in a single sign pass', $errors);
	$assertContains($parseLocalizedNumberBody, 'if (strpos($value, \'-\') !== false)', 'parseLocalizedNumber should reject malformed internal minus placement', $errors);
}

$buildExpandedFieldAliasesBody = $extractFunctionBody($parserSource, 'buildExpandedFieldAliases');
if ($buildExpandedFieldAliasesBody === '') {
	$errors[] = 'Unable to parse buildExpandedFieldAliases body';
} else {
	$assertContains($buildExpandedFieldAliasesBody, '$subAliasOwner = array();', 'buildExpandedFieldAliases should track global sub-alias ownership', $errors);
	$assertContains($buildExpandedFieldAliasesBody, 'if (strlen($part) < 6 || isset($seen[$part]))', 'buildExpandedFieldAliases should ignore short generic sub-alias tokens', $errors);
	$assertContains($buildExpandedFieldAliasesBody, 'if (!isset($subAliasOwner[$subAlias]) || (string) $subAliasOwner[$subAlias] !== (string) $fieldKey)', 'buildExpandedFieldAliases should reject cross-field sub-alias collisions', $errors);
}

$readXlsxSharedStringsBody = $extractFunctionBody($parserSource, 'readXlsxSharedStrings');
if ($readXlsxSharedStringsBody === '') {
	$errors[] = 'Unable to parse readXlsxSharedStrings body';
} else {
	$assertContains($readXlsxSharedStringsBody, '$this->removeTempFile($sharedXmlTemp, \'xlsx_shared_strings\');', 'readXlsxSharedStrings should use logged temp-file cleanup', $errors);
	if (strpos($readXlsxSharedStringsBody, '@unlink($sharedXmlTemp)') !== false) {
		$errors[] = 'readXlsxSharedStrings should not suppress shared-string temp cleanup with @unlink';
	}
}

$loadXlsxRowsByZipBody = $extractFunctionBody($parserSource, 'loadXlsxRowsByZip');
if ($loadXlsxRowsByZipBody === '') {
	$errors[] = 'Unable to parse loadXlsxRowsByZip body';
} else {
	$assertContains($loadXlsxRowsByZipBody, '$this->removeTempFile($sheetXmlTemp, \'xlsx_sheet_xml\');', 'loadXlsxRowsByZip should use logged temp-file cleanup', $errors);
	if (strpos($loadXlsxRowsByZipBody, '@unlink($sheetXmlTemp)') !== false) {
		$errors[] = 'loadXlsxRowsByZip should not suppress sheet temp cleanup with @unlink';
	}
}

$decodeTextToUtf8Body = $extractFunctionBody($parserSource, 'decodeTextToUtf8');
if ($decodeTextToUtf8Body === '') {
	$errors[] = 'Unable to parse decodeTextToUtf8 body';
} else {
	$assertContains($decodeTextToUtf8Body, '$nullDensity = ($len > 0 ? ((float) ($evenNulls + $oddNulls) / (float) $len) : 0.0);', 'decodeTextToUtf8 should compute null-byte density before UTF-16 heuristic conversion', $errors);
	$assertContains($decodeTextToUtf8Body, 'if ($len >= 16 && $nullDensity >= 0.20 && ($evenNulls > 0 || $oddNulls > 0))', 'decodeTextToUtf8 should require minimum null-byte density before UTF-16 heuristic conversion', $errors);
}
$expandBankDateYearBody = $extractFunctionBody($parserSource, 'expandBankDateYear');
if ($expandBankDateYearBody === '') {
	$errors[] = 'Unable to parse expandBankDateYear body';
} else {
	$assertContains($expandBankDateYearBody, 'static $cachedCurrentYear = null;', 'expandBankDateYear should cache current year per request', $errors);
}
$detectCsvDelimiterBody = $extractFunctionBody($parserSource, 'detectCsvDelimiter');
if ($detectCsvDelimiterBody === '') {
	$errors[] = 'Unable to parse detectCsvDelimiter body';
} else {
	$assertContains($detectCsvDelimiterBody, '$maxSampleLines = 10;', 'detectCsvDelimiter should sample multiple non-empty lines', $errors);
	$assertContains($detectCsvDelimiterBody, 'while (count($sampleLines) < $maxSampleLines && ($line = fgets($handle)) !== false)', 'detectCsvDelimiter should iterate over multiple lines instead of reading only the first line', $errors);
	$assertContains($detectCsvDelimiterBody, '$fieldCountFrequencies = array();', 'detectCsvDelimiter should score delimiter consistency across sampled lines', $errors);
	$assertContains($detectCsvDelimiterBody, '$score = ($maxConsistentLines * 100) + ($linesWithDelimiter * 10) + $totalCount;', 'detectCsvDelimiter should combine consistency and presence when selecting delimiter', $errors);
}
$loadDelimitedRowsBody = $extractFunctionBody($parserSource, 'loadDelimitedRows');
if ($loadDelimitedRowsBody === '') {
	$errors[] = 'Unable to parse loadDelimitedRows body';
} else {
	$assertContains($loadDelimitedRowsBody, "\$this->readFileContentSafe(\$filePath, 0, 'load_delimited_rows')", 'loadDelimitedRows should use safe parser file reader', $errors);
	if (strpos($loadDelimitedRowsBody, 'file_get_contents(') !== false) {
		$errors[] = 'loadDelimitedRows should not call file_get_contents directly';
	}
}
$loadXlsRowsAsHtmlTableBody = $extractFunctionBody($parserSource, 'loadXlsRowsAsHtmlTable');
if ($loadXlsRowsAsHtmlTableBody === '') {
	$errors[] = 'Unable to parse loadXlsRowsAsHtmlTable body';
} else {
	$assertContains($loadXlsRowsAsHtmlTableBody, "\$this->readFileContentSafe(\$filePath, 0, 'load_xls_html')", 'loadXlsRowsAsHtmlTable should use safe parser file reader', $errors);
	if (strpos($loadXlsRowsAsHtmlTableBody, 'file_get_contents(') !== false) {
		$errors[] = 'loadXlsRowsAsHtmlTable should not call file_get_contents directly';
	}
}
$loadExcelRowsByCommandConversionBody = $extractFunctionBody($parserSource, 'loadExcelRowsByCommandConversion');
if ($loadExcelRowsByCommandConversionBody === '') {
	$errors[] = 'Unable to parse loadExcelRowsByCommandConversion body';
} else {
	$assertContains($loadExcelRowsByCommandConversionBody, 'basename((string) pathinfo((string) $filePath, PATHINFO_FILENAME))', 'loadExcelRowsByCommandConversion should derive candidate name from sanitized basename only', $errors);
	$assertContains($loadExcelRowsByCommandConversionBody, '$outDirRealPath = realpath($outDir);', 'loadExcelRowsByCommandConversion should resolve outdir realpath before candidate use', $errors);
	$assertContains($loadExcelRowsByCommandConversionBody, '$candidateDir = realpath(dirname($candidate));', 'loadExcelRowsByCommandConversion should resolve candidate directory realpath', $errors);
	$assertContains($loadExcelRowsByCommandConversionBody, '$candidateInsideOutDir = (', 'loadExcelRowsByCommandConversion should enforce candidate-outdir containment guard', $errors);
	if (strpos($loadExcelRowsByCommandConversionBody, '@unlink($candidate)') !== false) {
		$errors[] = 'loadExcelRowsByCommandConversion should not suppress candidate cleanup failures with @unlink';
	}
}
if (strpos($parserSource, '@file_get_contents') !== false) {
	$errors[] = 'parser should not suppress file reads with @file_get_contents';
}
if (strpos($serviceSource, 'getBatchMlSamplesStorePath(') !== false) {
	$errors[] = 'service should not keep legacy JSON ML sample path helper';
}
if (strpos($serviceSource, 'loadBatchMlSamplesFromLegacyStore(') !== false) {
	$errors[] = 'service should not keep legacy JSON ML sample loader';
}
if (strpos($serviceSource, 'migrateLegacyBatchMlSamplesToDb(') !== false) {
	$errors[] = 'service should not keep legacy JSON-to-DB migration path';
}
if (strpos($serviceSource, '@unlink(') !== false) {
	$errors[] = 'service should not suppress cache unlink failures with @unlink';
}
if (strpos($serviceSource, 'array_fill(0, 16, 0.0)') !== false) {
	$errors[] = 'service should not keep the old 16-bin supplier ML hash vector';
}
if (strpos($reconcileSource, 'data-krea-supplier-modal-open') !== false) { $errors[] = 'Removed supplier creation must not have a workspace button'; }
$assertContains($reconcileSource, '$safeSuggestion = $service->getSafeSuggestion($suggestions, $safeScore);', 'manual reconciliation should use the shared automatic-match safety contract', $errors);
$assertContains($reconcileSource, '$shouldCheck = !empty($autoSelectDocKeys[$docKey]);', 'manual reconciliation should preselect only explicitly safe or batch-selected documents', $errors);

$bulkBatchCalls = substr_count($bulkSource . $manualReviewSource, 'getSuggestionsForLines(');
if ($bulkBatchCalls < 2) {
	$errors[] = 'bulkmatch should call getSuggestionsForLines in confirm and scan flows';
}

if (is_readable($runtimeFile)) {
	require_once $runtimeFile;
	if (function_exists('kreabankRunRuntimeReconciliationAssertions')) {
		$runtimeErrors = kreabankRunRuntimeReconciliationAssertions($rootDir);
		foreach ((array) $runtimeErrors as $runtimeError) {
			$errors[] = 'runtime: '.(string) $runtimeError;
		}
	} else {
		$errors[] = 'runtime assertions function not available';
	}
} else {
	$errors[] = 'runtime assertions file missing';
}

if (is_readable($quickFlowRuntimeFile)) {
	require_once $quickFlowRuntimeFile;
	if (function_exists('kreabankRunQuickFlowRuntimeAssertions')) {
		$quickFlowRuntimeErrors = kreabankRunQuickFlowRuntimeAssertions($rootDir);
		foreach ((array) $quickFlowRuntimeErrors as $quickFlowRuntimeError) {
			$errors[] = 'quick-runtime: '.(string) $quickFlowRuntimeError;
		}
	} else {
		$errors[] = 'quick-flow runtime assertions function not available';
	}
} else {
	$errors[] = 'quick-flow runtime assertions file missing';
}

if (!empty($errors)) {
	fwrite(STDERR, "Reconciliation guard checks failed:".PHP_EOL);
	foreach ($errors as $error) {
		fwrite(STDERR, ' - '.$error.PHP_EOL);
	}
	exit(1);
}

echo "OK: reconciliation guard checks".PHP_EOL;
exit(0);
