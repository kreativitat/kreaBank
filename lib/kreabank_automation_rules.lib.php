<?php
/* Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
 * SPDX-License-Identifier: GPL-3.0-or-later
 */
require_once __DIR__ . '/../class/KreaBankAutomaticReceiptRules.class.php';

/** Read complete submitted rule rows; the engine validates them before any save or test. */
function kreabankSubmittedReceiptRules()
{
	$rows = GETPOST('receipt_rules', 'array', 2, null, null, 1);
	if ($rows === '') { return array(); }
	if (!is_array($rows) || count($rows) > 30) { throw new InvalidArgumentException('At most 30 receipt rules are allowed.'); }
	$rules = array();
	foreach ($rows as $row) {
		if (!is_array($row)) { throw new InvalidArgumentException('Invalid receipt rule row.'); }
		$row['enabled'] = isset($row['enabled']) && $row['enabled'] === '1';
		$rules[] = $row;
	}
	return $rules;
}

/** Native configuration form fields, shared by the real controller and its synthetic rendering checks. */
function kreabankReceiptRulesEditor(array $rules, $langs)
{
	$html = '<h2>' . $langs->trans('KreaBankReceiptRules') . '</h2><p>' . $langs->trans('KreaBankReceiptRulesHelp') . '</p>';
	if (!$rules) { $html .= '<p class="opacitymedium">' . $langs->trans('KreaBankReceiptRulesEmpty') . '</p>'; }
	foreach ($rules as $index => $rule) {
		$prefix = 'receipt_rules[' . (int) $index . ']';
		$id = 'receipt_rule_' . (int) $index;
		$html .= '<details class="kb-receipt-rule marginbottomonly"' . (empty($rule['name']) ? ' open' : '') . '><summary>'
			. dol_escape_htmltag($rule['name'] ?: $langs->trans('KreaBankReceiptRuleNew')) . ' — '
			. $langs->trans(!empty($rule['enabled']) ? 'KreaBankReceiptRuleEnabled' : 'KreaBankReceiptRuleDisabled') . '</summary>';
		$html .= '<input type="hidden" name="' . $prefix . '[id]" value="' . dol_escape_htmltag($rule['id'] ?? '') . '">';
		$html .= '<div class="div-table-responsive"><table class="border centpercent"><tbody>';
		$html .= '<tr><td class="titlefield"><label for="' . $id . '_name">' . $langs->trans('Name') . '</label></td><td><input class="flat minwidth200" id="' . $id . '_name" name="' . $prefix . '[name]" value="' . dol_escape_htmltag($rule['name'] ?? '') . '" maxlength="120" style="max-width:100%"></td></tr>';
		$html .= '<tr><td><label for="' . $id . '_enabled">' . $langs->trans('KreaBankReceiptRuleEnabled') . '</label></td><td><input type="checkbox" id="' . $id . '_enabled" name="' . $prefix . '[enabled]" value="1"' . (!empty($rule['enabled']) ? ' checked' : '') . '></td></tr>';
		foreach (array('match_type'=>array('KreaBankReceiptMatchType', array('exact'=>'KreaBankReceiptExact','regex'=>'KreaBankReceiptRegex')),
			'identity_mode'=>array('KreaBankReceiptIdentityMode', array('provider'=>'KreaBankReceiptProviderIdentity','captures'=>'KreaBankReceiptCaptureIdentity'))) as $field => $definition) {
			$html .= '<tr><td><label for="' . $id . '_' . $field . '">' . $langs->trans($definition[0]) . '</label></td><td><select class="flat" style="max-width:100%" id="' . $id . '_' . $field . '" name="' . $prefix . '[' . $field . ']">';
			foreach ($definition[1] as $value => $key) {
				$html .= '<option value="' . $value . '"' . (($rule[$field] ?? '') === $value ? ' selected' : '') . '>' . $langs->trans($key) . '</option>';
			}
			$html .= '</select></td></tr>';
		}
		foreach (array('pattern'=>'KreaBankReceiptPattern','exclude_pattern'=>'KreaBankReceiptExclude','identity_groups'=>'KreaBankReceiptGroups') as $field => $key) {
			$html .= '<tr><td><label for="' . $id . '_' . $field . '">' . $langs->trans($key) . '</label></td><td><input type="text" class="flat centpercent" style="box-sizing:border-box;min-width:0" id="' . $id . '_' . $field . '" name="' . $prefix . '[' . $field . ']" value="' . dol_escape_htmltag($rule[$field] ?? '') . '" maxlength="' . ($field === 'identity_groups' ? '40' : '1000') . '" spellcheck="false" autocomplete="off"></td></tr>';
		}
		$html .= '</tbody></table></div><p class="opacitymedium">' . $langs->trans('KreaBankReceiptPatternHelp') . '</p>';
		$html .= '<p><button class="button small" type="submit" name="action" value="remove_rule_' . (int) $index . '" formnovalidate>' . $langs->trans('Remove') . '</button></p></details>';
	}
	$html .= '<p><button class="button" type="submit" name="action" value="add_rule" formnovalidate>' . $langs->trans('KreaBankReceiptAdd') . '</button> '
		. '<button class="button" type="submit" name="action" value="rule_templates" formnovalidate>' . $langs->trans('KreaBankReceiptTemplates') . '</button></p>';
	$html .= '<p><label for="receipt_test">' . $langs->trans('KreaBankReceiptTestDescription') . '</label><br><input type="text" class="flat centpercent" style="box-sizing:border-box" id="receipt_test" name="receipt_test" maxlength="2000" value="' . dol_escape_htmltag(GETPOST('receipt_test', 'none', 2, null, null, 1)) . '"></p>';
	$html .= '<p><button class="button" type="submit" name="action" value="test_rules" formnovalidate>' . $langs->trans('KreaBankReceiptTest') . '</button> <span class="opacitymedium">' . $langs->trans('KreaBankReceiptTestHelp') . '</span></p>';
	return $html;
}

/** Escape the complete plain-text result once, preserving native translated accents and literal rule evidence. */
function kreabankReceiptRuleTestResult($match, $langs)
{
	if ($match === false) { return $langs->trans('KreaBankReceiptNoMatch'); }
	$identity = $match['identity'] !== '' ? $match['identity'] : $langs->transnoentities('KreaBankReceiptProviderRequired');
	return dol_escape_htmltag($langs->transnoentities('KreaBankReceiptTestMatch', $match['rule_name'], $identity));
}
