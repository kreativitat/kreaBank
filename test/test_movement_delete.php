#!/usr/bin/env php
<?php
/* Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
 * SPDX-License-Identifier: GPL-3.0-or-later
 */
// Real native request parsing, confirmation and delete controller; no ERP bootstrap or database.
define('DOL_DOCUMENT_ROOT', getenv('KREABANK_DOLIBARR_ROOT') ?: dirname(__DIR__, 3));
define('DOL_URL_ROOT', '/erp');
require_once DOL_DOCUMENT_ROOT . '/core/lib/functions.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/translate.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/html.form.class.php';
require_once __DIR__ . '/../class/actions_kreabank.class.php';
require_once __DIR__ . '/../lib/kreabank_movement_list.lib.php';

class MovementDeleteUser
{
	public $rights = array('banque.lire', 'banque.modifier', 'kreabank.reconciliation.read');
	public function hasRight(...$path) { return in_array(implode('.', $path), $this->rights, true); }
}
class AccountLine
{
	public static $deleted = array();
	public $id;
	public function __construct($db) {}
	public function fetch($id) { $this->id = $id; return 1; }
	public function delete($user) { self::$deleted[] = $this->id; return 1; }
}
function checkMovementDelete($ok, $message)
{
	global $checks;
	$checks++;
	if (!$ok) { throw new RuntimeException($message); }
}
$checks = 0;
$db = null;
$conf = (object) array('entity' => 7, 'global' => new stdClass(), 'currency' => 'EUR', 'liste_limit' => 25,
	'browser' => (object) array('layout' => 'classic'), 'use_javascript_ajax' => 1, 'tzuserinputkey' => 'UTC',
	'file' => (object) array('dol_document_root' => array('main' => DOL_DOCUMENT_ROOT), 'dol_url_root' => array('main' => DOL_URL_ROOT)));
$user = new MovementDeleteUser();
$langs = new Translate(DOL_DOCUMENT_ROOT, $conf);
$langs->setDefaultLang('en_US');
$langs->loadLangs(array('main', 'banks'));
$form = new Form($db);
$_SESSION = array('newtoken' => 'synthetic-movement-delete-token');
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['PHP_SELF'] = '/erp/compta/bank/bankentries_list.php';
$_POST = array();
$source = file_get_contents(DOL_DOCUMENT_ROOT . '/compta/bank/bankentries_list.php');
$readStart = strpos($source, '$id = GETPOSTINT(');
$readEnd = strpos($source, '$offset = $limit * $page;', $readStart) + strlen('$offset = $limit * $page;');
$paramStart = strpos($source, '$param = ' . "'';");
$paramEnd = strpos($source, '$totalarray =', $paramStart);
$deleteStart = strpos($source, "if (\$action == 'confirm_delete' &&");
$deleteEnd = strpos($source, '/*', $deleteStart);
checkMovementDelete($readStart !== false && $paramStart !== false && $deleteStart !== false, 'Installed native controller sections exist');

$filters = array('search_description' => "Synthetic O'Brien & café", 'search_ref' => '42', 'search_type' => 'VIR',
	'search_account' => '0', 'search_accountancy_code' => '512', 'search_conciliated' => '0',
	'search_thirdparty' => 'Synthetic customer', 'search_debit' => '<=123.45', 'search_credit' => '> 0',
	'search_num_releve' => '202611', 'search_fk_bordereau' => '3', 'search_bid' => '4', 'req_nb' => 'CHQ-12',
	'search_start_dtday' => '1', 'search_start_dtmonth' => '11', 'search_start_dtyear' => '2026',
	'search_end_dvday' => '23', 'search_end_dvmonth' => '11', 'search_end_dvyear' => '2026',
	'limit' => '10', 'page' => '2', 'sortfield' => 'b.datev,b.rowid', 'sortorder' => 'DESC,ASC');
$_GET = $filters + array('action' => 'delete', 'rowid' => '901', 'token' => 'old-token');
eval(substr($source, $readStart, $readEnd - $readStart));
$hook = new ActionsKreaBank($db);
$object = (object) array('id' => 0);
$hook->doActions(array(), $object, $action, null);
checkMovementDelete($action === '' && AccountLine::$deleted === array(), 'Delete opens a confirmation without executing or replacing native deletion');
eval(substr($source, $paramStart, $paramEnd - $paramStart));
$hook->printFieldListWhere(array(), $object, $action, null);
$param .= '&search_options_note=' . urlencode('Synthetic <&> note') . '&search_options_tags[]=one&search_options_tags[]=two';
$beforeFooterPage = $page;
$hook->printCommonFooter(array(), $object, $action, null);
$html = $hook->resprints;
checkMovementDelete($page === $beforeFooterPage, 'Footer does not mutate the native numeric page');
checkMovementDelete(substr_count($html, 'id="dialog-confirm"') === 1, 'Exactly one native confirmation is rendered');
preg_match("/var pageyes = '([^']+)'/", $html, $match);
checkMovementDelete(!empty($match[1]), 'Real native AJAX confirmation supplies its execution URL');
$yesUrl = $match[1];
parse_str(parse_url($yesUrl, PHP_URL_QUERY), $confirmed);
foreach ($filters as $name => $value) {
	if ($name === 'search_account') { continue; }
	checkMovementDelete(isset($confirmed[$name]) && $confirmed[$name] === $value, 'Retain native filter/order/page: ' . $name . ' expected ' . $value . ' got ' . ($confirmed[$name] ?? 'MISSING'));
}
checkMovementDelete($confirmed['rowid'] === '901' && $confirmed['action'] === 'confirm_delete' && $confirmed['confirm'] === 'yes', 'Native action and exact movement remain explicit');
checkMovementDelete($confirmed['search_options_note'] === 'Synthetic <&> note' && $confirmed['search_options_tags'] === array('one', 'two'), 'Sanitized scalar and multiselect extra-field filters survive');
checkMovementDelete(!isset($confirmed['token']) && strpos($html, 'token=synthetic-movement-delete-token') !== false, 'Native dialog issues its own CSRF token');
checkMovementDelete(strpos($html, 'var pageno="";') !== false, 'Native AJAX cancellation only closes the dialog');

// Exercise native confirmation parsing and controller execution with a synthetic bank object.
$_GET = $confirmed;
eval(substr($source, $readStart, $readEnd - $readStart));
$executionHook = new ActionsKreaBank($db);
$executionHook->doActions(array(), $object, $action, null);
eval(substr($source, $deleteStart, $deleteEnd - $deleteStart));
checkMovementDelete(AccountLine::$deleted === array(901) && $search_description === $filters['search_description'] && (string) $search_conciliated === '0', 'Native deletion retains parsed list filters on the resulting page');

$unsafe = '&id=45&search_conciliated=0&account_context=45&kreabank_matched=2&action=delete&confirm=yes&token=old&backtopage=https%3A%2F%2Fevil.invalid&rowid=999&massaction=delete&toselect[]=99';
$safeUrl = kreabankMovementDeleteUrl($unsafe, -2, 'b.rowid', 'ASC', 901);
parse_str(parse_url($safeUrl, PHP_URL_QUERY), $safe);
checkMovementDelete(strpos($safeUrl, '/erp/compta/bank/bankentries_list.php?') === 0 && $safe['rowid'] === '901' && $safe['page'] === '0', 'Return target is local and bound to the displayed movement');
checkMovementDelete($safe['id'] === '45' && $safe['account_context'] === '45' && $safe['kreabank_matched'] === '2' && $safe['search_conciliated'] === '0', 'Fixed workspace account and zero status persist');
checkMovementDelete(!array_intersect(array('action', 'confirm', 'token', 'backtopage', 'massaction', 'toselect'), array_keys($safe)), 'List state cannot carry execution, CSRF, redirect or selection parameters');

$conf->use_javascript_ajax = 0;
$hook->printCommonFooter(array(), $object, $action, null);
$noJs = $hook->resprints;
$dom = new DOMDocument();
@$dom->loadHTML($noJs);
$formNode = $dom->getElementsByTagName('form')->item(0);
checkMovementDelete($formNode && strpos($formNode->getAttribute('action'), 'search_description=') !== false && strpos($formNode->getAttribute('action'), 'page=2') !== false, 'Native non-AJAX confirmation retains the same filter URL');
parse_str(parse_url($formNode->getAttribute('action'), PHP_URL_QUERY), $noJsQuery);
checkMovementDelete(!isset($noJsQuery['action'], $noJsQuery['confirm']) && $noJsQuery['rowid'] === '901', 'Non-AJAX URL leaves confirmation exclusively to native form controls');
$_GET = $noJsQuery;
$_POST = array('action' => 'confirm_delete', 'confirm' => 'no', 'token' => 'synthetic-movement-delete-token');
$_SERVER['REQUEST_METHOD'] = 'POST';
eval(substr($source, $readStart, $readEnd - $readStart));
eval(substr($source, $deleteStart, $deleteEnd - $deleteStart));
checkMovementDelete(AccountLine::$deleted === array(901) && $search_description === $filters['search_description'] && $page === 2, 'Native non-AJAX Cancel POST retains filters and page without deleting');
$_POST = array();
$_SERVER['REQUEST_METHOD'] = 'GET';

foreach (array(array('confirm_delete', 'no', true), array('confirm_delete', 'yes', false), array('delete', '', false), array('confirm_deleteonreconcile', 'yes', true)) as $case) {
	list($action, $confirm, $modifier) = $case;
	$user->rights = array('banque.lire', 'kreabank.reconciliation.read');
	if ($modifier) { $user->rights[] = 'banque.modifier'; }
	$_GET = array('action' => $action, 'confirm' => $confirm, 'rowid' => '902');
	$guardHook = new ActionsKreaBank($db);
	$originalAction = $action;
	$guardHook->doActions(array(), $object, $action, null);
	checkMovementDelete($action === $originalAction, 'Unrelated, cancelled and unauthorized actions remain native');
	eval(substr($source, $deleteStart, $deleteEnd - $deleteStart));
	checkMovementDelete(AccountLine::$deleted === array(901), 'Cancel and missing native write permission cannot delete');
}
print "OK: $checks native movement deletion/filter checks\n";
