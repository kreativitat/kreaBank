<?php
/* Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
 * SPDX-License-Identifier: GPL-3.0-or-later
 */
$res = @include __DIR__ . '/../../../main.inc.php';
if (!$res) {
	$res = @include __DIR__ . '/../../../../main.inc.php';
}
if (!$res) {
	die('Dolibarr bootstrap unavailable');
}
require_once __DIR__ . '/../lib/kreabank.lib.php';
require_once __DIR__ . '/../class/KreaBankAutoReconcile.class.php';
require_once __DIR__ . '/../lib/kreabank_automation_rules.lib.php';
$langs->loadLangs(array('admin', 'banks', 'kreabank@kreabank'));
if (empty($user->admin) || !empty($user->socid) || !isModEnabled('kreabank') || !isModEnabled('banque')
	|| !$user->hasRight('banque', 'modifier') || !$user->hasRight('kreabank', 'reconciliation', 'write')) {
	accessforbidden();
}
$automation = new KreaBankAutoReconcile($db);
$action = GETPOST('action', 'aZ09');
$preview = null;
$draft = null;
$ruleTest = null;
$submittedRevision = null;
if ($action !== '') {
	if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !kreabankIsTokenValid()) {
		accessforbidden();
	}
	try {
		if ($action === 'save' || $action === 'add_rule' || $action === 'rule_templates' || $action === 'test_rules' || preg_match('/^remove_rule_[0-9]+$/D', $action)) {
			$submittedRevision = GETPOST('revision', 'aZ09', 2);
			$draft = array('mode'=>GETPOST('mode', 'aZ09', 2), 'accounts'=>GETPOST('accounts', 'array', 2),
				'pairs'=>GETPOSTINT('paired_transfers') === 1, 'own'=>GETPOSTINT('own_transfers') === 1,
				'tpa'=>GETPOSTINT('tpa_receipts') === 1, 'payment_mode'=>GETPOST('tpa_payment_mode', 'aZ09', 2),
				'rules'=>kreabankSubmittedReceiptRules());
		}
		if ($action === 'save') {
			$automation->configure($user, $draft['mode'], $draft['accounts'], $draft['pairs'], $draft['tpa'], $draft['payment_mode'], $draft['own'], $draft['rules'], $submittedRevision);
			setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
			header('Location: ' . dol_buildpath('/custom/kreabank/admin/automation.php', 1));
			exit;
		} elseif ($action === 'add_rule') {
			if (count($draft['rules']) >= 30) { throw new InvalidArgumentException('At most 30 receipt rules are allowed.'); }
			$draft['rules'][] = array('id'=>'receipt_' . bin2hex(random_bytes(6)), 'name'=>'', 'enabled'=>false, 'match_type'=>'exact', 'pattern'=>'', 'exclude_pattern'=>'', 'identity_mode'=>'provider', 'identity_groups'=>'');
		} elseif ($action === 'rule_templates') {
			$existing = array_column($draft['rules'], 'id');
			foreach (KreaBankAutomaticReceiptRules::templates() as $rule) {
				if (!in_array($rule['id'], $existing, true)) { $draft['rules'][] = $rule; }
			}
		} elseif (preg_match('/^remove_rule_([0-9]+)$/D', $action, $remove)) {
			unset($draft['rules'][(int) $remove[1]]);
			$draft['rules'] = array_values($draft['rules']);
		} elseif ($action === 'test_rules') {
			$rules = KreaBankAutomaticReceiptRules::normalize($draft['rules']);
			$ruleTest = KreaBankAutomaticReceiptRules::match(GETPOST('receipt_test', 'none', 2, null, null, 1), $rules);
			if ($ruleTest === null) { $ruleTest = false; }
		} elseif ($action === 'preview') {
			$preview = $automation->process($user, true);
		} else { throw new InvalidArgumentException('Unknown settings action.'); }
	} catch (InvalidArgumentException $e) {
		setEventMessages($langs->trans('KreaBankReceiptConfigError') . ' ' . dol_escape_htmltag($e->getMessage()), null, 'errors');
	} catch (Throwable $e) {
		dol_syslog('KreaBank automatic reconciliation setup action failed for company ' . (int) $conf->entity, LOG_ERR);
		setEventMessages($langs->trans('KreaBankAutoError'), null, 'errors');
	}
}
llxHeader('', $langs->trans('KreaBankAutomation'));
print kreabankListAssets();
print '<link rel="stylesheet" href="' . dol_buildpath('/custom/kreabank/css/admin-automation.css', 1) . '?v=' . filemtime(__DIR__ . '/../css/admin-automation.css') . '">';
print load_fiche_titre($langs->trans('KreaBankAutomation'), '', 'bank');
print dol_get_fiche_head(kreabankAdminPrepareHead(), 'automation', $langs->trans('KreaBankSetup'), -1, 'bank');
print '<p>' . $langs->trans('KreaBankAutoPurpose') . '</p>';
print '<p class="opacitymedium">' . $langs->trans('KreaBankAutoScheduleHelp') . '</p>';
try {
	$configuration = $automation->configurationSnapshot();
	$saved = $configuration['values'];
	$rawRules = $saved['KREABANK_AUTO_NATIVE_RECEIPT_RULES'] ?? '';
	$rules = array();
	try { $rules = $rawRules === '' ? KreaBankAutomaticReceiptRules::templates() : KreaBankAutomaticReceiptRules::decode($rawRules); }
	catch (InvalidArgumentException $error) { print '<p class="error">' . $langs->trans('KreaBankReceiptConfigError') . '</p>'; }
	if ($rawRules === '') { print '<p class="warning">' . $langs->trans('KreaBankReceiptRulesSetup') . '</p>'; }
	if ($draft !== null) { $rules = $draft['rules']; print '<p class="opacitymedium">' . $langs->trans('KreaBankReceiptUnsaved') . '</p>'; }
	if ($ruleTest !== null) { print '<p role="status">' . ($ruleTest === false ? $langs->trans('KreaBankReceiptNoMatch') : $langs->trans('KreaBankReceiptTestMatch', dol_escape_htmltag($ruleTest['rule_name']), dol_escape_htmltag($ruleTest['identity'] ?: $langs->trans('KreaBankReceiptProviderRequired')))) . '</p>'; }
	$mode = $draft !== null ? $draft['mode'] : ($saved['KREABANK_AUTO_NATIVE_MODE'] ?? 'off');
	$selected = $draft !== null ? array_map('intval', (array) $draft['accounts']) : array_map('intval', explode(',', ($saved['KREABANK_AUTO_NATIVE_ACCOUNTS'] ?? '')));
	$accounts = $automation->accounts();
	print '<form method="post" action="' . dol_escape_htmltag($_SERVER['PHP_SELF']) . '">';
	print '<button type="submit" name="action" value="save" class="hide" tabindex="-1" aria-hidden="true">' . $langs->trans('Save') . '</button>';
	print '<input type="hidden" name="token" value="' . newToken() . '"><input type="hidden" name="revision" value="' . dol_escape_htmltag($submittedRevision !== null ? $submittedRevision : $configuration['revision']) . '">';
	print '<p><label for="mode">' . $langs->trans('KreaBankAutoMode') . '</label><br>';
	print '<select id="mode" name="mode" class="flat" style="max-width:100%">';
	foreach (array('off' => 'KreaBankAutoOff', 'preview' => 'KreaBankAutoPreviewMode', 'enabled' => 'KreaBankAutoEnabled') as $value => $label) {
		print '<option value="' . $value . '"' . ($mode === $value ? ' selected' : '') . '>' . $langs->trans($label) . '</option>';
	}
	print '</select></p><fieldset class="border"><legend>' . $langs->trans('KreaBankAutoAccounts') . '</legend>';
	if (!$accounts) {
		print '<p>' . $langs->trans('KreaBankAutoNoAccounts') . '</p>';
	}
	foreach ($accounts as $account) {
		$id = (int) $account->rowid;
		print '<div class="marginbottomonly"><input type="checkbox" name="accounts[]" value="' . $id . '" id="account_' . $id . '"'
			. (in_array($id, $selected, true) ? ' checked' : '') . '> <label for="account_' . $id . '">'
			. dol_escape_htmltag($account->ref . ' — ' . $account->label . ' (' . $account->currency_code . ')') . '</label></div>';
	}
	print '</fieldset><p>' . $langs->trans('KreaBankAutoSafetyHelp') . '</p>';
	print '<p><input type="checkbox" id="paired_transfers" name="paired_transfers" value="1"' . (($draft !== null ? $draft['pairs'] : ($saved['KREABANK_AUTO_NATIVE_PAIRS_ENABLED'] ?? '0') === '1') ? ' checked' : '') . '><label for="paired_transfers">' . $langs->trans('KreaBankPairEnable') . '</label></p>';
	print '<p>' . $langs->trans('KreaBankPairAutomaticHelp') . ' ' . $langs->trans('KreaBankPairCompanyCurrency') . ' <a href="' . dol_buildpath('/custom/kreabank/admin/pairs.php', 1) . '">' . $langs->trans('KreaBankAccountPairs') . '</a></p>';
	print '<p><input type="checkbox" id="own_transfers" name="own_transfers" value="1"' . (($draft !== null ? $draft['own'] : ($saved['KREABANK_AUTO_NATIVE_OWN_TRANSFERS_ENABLED'] ?? '0') === '1') ? ' checked' : '') . '><label for="own_transfers">' . $langs->trans('KreaBankOwnTransferEnable') . '</label></p>';
	print '<p>' . $langs->trans('KreaBankOwnTransferHelp') . '</p>';
	print '<p><input type="checkbox" id="tpa_receipts" name="tpa_receipts" value="1"' . (($draft !== null ? $draft['tpa'] : ($saved['KREABANK_AUTO_NATIVE_TPA_ENABLED'] ?? '0') === '1') ? ' checked' : '') . '><label for="tpa_receipts">' . $langs->trans('KreaBankTpaEnable') . '</label></p>';
	print '<p>' . $langs->trans('KreaBankTpaHelp') . '</p>';
	$tpaMode = $draft !== null ? $draft['payment_mode'] : ($saved['KREABANK_AUTO_NATIVE_TPA_PAYMENT_MODE'] ?? '');
	print '<p><label for="tpa_payment_mode">' . $langs->trans('KreaBankTpaPaymentMode') . '</label><br><select class="flat" id="tpa_payment_mode" name="tpa_payment_mode">';
	print '<option value="">' . $langs->trans('Select') . '</option>';
	foreach (KreaBankNativeBankAdapter::activePaymentModes($db) as $code => $label) {
		print '<option value="' . dol_escape_htmltag($code) . '"' . ($tpaMode === $code ? ' selected' : '') . '>' . dol_escape_htmltag($label . ' (' . $code . ')') . '</option>';
	}
	print '</select></p>';

	print kreabankReceiptRulesEditor($rules, $langs);
	print '<div class="center"><button type="submit" name="action" value="save" class="button button-save">' . $langs->trans('Save') . '</button></div></form>';
	print '<form method="post" class="center"><input type="hidden" name="token" value="' . newToken() . '"><input type="hidden" name="action" value="preview">';
	print '<p>' . $langs->trans('KreaBankAutoPreviewHelp') . '</p><button type="submit" class="button">' . $langs->trans('KreaBankAutoPreview') . '</button></form>';
	if ($preview !== null) {
		print '<h2>' . $langs->trans('KreaBankAutoPreview') . '</h2>';
		if ($preview['status'] === 'no_accounts') {
			print '<p>' . $langs->trans('KreaBankAutoSelectAccounts') . '</p>';
		} else {
			print '<p>' . $langs->trans('KreaBankAutoSummary', (int) $preview['scanned'], (int) $preview['eligible'], (int) $preview['failed']) . '</p>';
			foreach ($preview['account_reviews'] as $review) { print kreabankPaymentAccountReviewHtml($review, $langs); }
			print '<div class="div-table-responsive"><table data-kb-sort class="liste centpercent"><tr class="liste_titre"><th scope="col">' . $langs->trans('KreaBankAutoStatementLine')
				. '</th><th scope="col">' . $langs->trans('KreaBankAutoBankMovement') . '</th><th scope="col">' . $langs->trans('KreaBankAutoScore') . '</th><th scope="col">' . $langs->trans('KreaBankReceiptRuleColumn') . '</th></tr>';
			foreach ($preview['matches'] as $match) {
				print '<tr class="oddeven"><td>' . (int) $match['statement_line_id'] . '</td><td>';
				if (!empty($match['tpa_receipt'])) {
					print (int)$match['bank_line_id'] > 0
						? '<a href="' . dol_buildpath('/compta/bank/line.php?rowid=' . (int)$match['bank_line_id'], 1) . '">' . $langs->trans('KreaBankTpaExistingReceipt') . '</a>'
						: $langs->trans('KreaBankTpaNewReceipt');
				} elseif (!empty($match['paired_statement_line_id'])) {
					print $langs->trans('KreaBankPairPreview', (int) $match['paired_statement_line_id']);
				} else {
					print '<a href="' . dol_buildpath('/compta/bank/line.php?rowid=' . (int) $match['bank_line_id'], 1) . '">' . (int) $match['bank_line_id'] . '</a>';
				}
				print '</td><td>' . ($match['score'] === null ? '—' : (int) $match['score']) . '</td><td>' . dol_escape_htmltag($match['receipt_rule_name'] ?? '') . '</td></tr>';
			}
			print '</table></div>';
			if (!$preview['matches']) {
				print '<p>' . $langs->trans('KreaBankNoSecureSuggestions') . '</p>';
			}
		}
	}
} catch (Throwable $e) {
	print '<p class="error">' . $langs->trans('KreaBankAutoError') . '</p>';
}
print dol_get_fiche_end();
llxFooter();
$db->close();
