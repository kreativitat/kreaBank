<?php
/* Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Carry native, already-filtered list parameters through ordinary deletion.
 *
 * @param string $nativeParam Native list query, including sanitized extra-field filters
 * @param int $page Zero-based list page
 * @param string $sortfield Native validated sort fields
 * @param string $sortorder Native validated sort directions
 * @param int $rowId Movement selected for confirmation
 * @return string Local native confirmation URL, without execution or CSRF parameters
 */
function kreabankMovementDeleteUrl($nativeParam, $page, $sortfield, $sortorder, $rowId)
{
	$native = array();
	parse_str(ltrim($nativeParam, '&'), $native);
	$allowed = array(
		'id', 'ref', 'search_ref', 'search_description', 'search_type', 'search_thirdparty',
		'search_debit', 'search_credit', 'search_account', 'search_accountancy_code',
		'search_num_releve', 'search_conciliated', 'search_fk_bordereau', 'search_bid',
		'search_start_dtmonth', 'search_start_dtday', 'search_start_dtyear',
		'search_end_dtmonth', 'search_end_dtday', 'search_end_dtyear',
		'search_start_dvmonth', 'search_start_dvday', 'search_start_dvyear',
		'search_end_dvmonth', 'search_end_dvday', 'search_end_dvyear',
		'req_nb', 'thirdparty', 'limit', 'optioncss', 'contextpage', 'account_context', 'kreabank_matched',
	);
	$query = array();
	foreach ($native as $key => $value) {
		$isExtraField = preg_match('/^search_options_[a-zA-Z0-9_]+$/D', $key);
		if ((in_array($key, $allowed, true) && is_scalar($value)) || $isExtraField) {
			$query[$key] = $value;
		}
	}
	$query['page'] = max(0, (int) $page);
	$query['sortfield'] = $sortfield;
	$query['sortorder'] = $sortorder;
	$query['rowid'] = (int) $rowId;
	return dol_buildpath('/compta/bank/bankentries_list.php', 1) . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}
