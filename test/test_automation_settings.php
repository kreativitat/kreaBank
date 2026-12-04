#!/usr/bin/env php
<?php
/* Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
 * SPDX-License-Identifier: GPL-3.0-or-later
 * Actual controller, synthetic read-only dependencies; no installation bootstrap.
 */
require __DIR__.'/test_admin_render.php';
$rules=KreaBankAutomaticReceiptRules::templates();
$rows=$rules;
foreach ($rows as &$row) { $row['enabled']='1'; }
unset($row);
$post=array('token'=>'synthetic-csrf-token','action'=>'test_rules','revision'=>str_repeat('a',64),
	'mode'=>'preview','accounts'=>array('101'),'tpa_receipts'=>'1','tpa_payment_mode'=>'CB',
	'receipt_rules'=>$rows,'receipt_test'=>'TRF CRED SEPA+ DE UNICRE S.A.');
$html=renderAdminFixture('automation',$post);
if (strpos($html,'KreaBankReceiptTestMatch')===false || strpos($html,'value="preview" selected')===false
	|| strpos($html,'value="'.str_repeat('a',64).'"')===false || $GLOBALS['adminFixtureMessages']) {
	throw new RuntimeException('Pure rule test must preserve unsaved settings and displayed revision');
}
$post['action']='add_rule';$html=renderAdminFixture('automation',$post);
if (substr_count($html,'class="kb-receipt-rule ')!==4 || strpos($html,'name="receipt_rules[3][pattern]"')===false) {
	throw new RuntimeException('Add rule must retain the existing form and append an editable row: '.substr_count($html,'class="kb-receipt-rule ').' '.json_encode($GLOBALS['adminFixtureMessages']));
}
$post['action']='remove_rule_2';$html=renderAdminFixture('automation',$post);
if (substr_count($html,'class="kb-receipt-rule ')!==2 || strpos($html,'value="unicre"')!==false) {
	throw new RuntimeException('Remove rule must update only the unsaved draft');
}
$post['action']='test_rules';$post['receipt_rules'][0]['pattern']='^(INVALID';
$html=renderAdminFixture('automation',$post);
if (!$GLOBALS['adminFixtureMessages'] || strpos($html,'value="^(INVALID"')===false) {
	throw new RuntimeException('Invalid patterns must show an error and retain the reviewed inputs');
}
$post['receipt_rules']=$rows;$post['receipt_rules'][0]['name']='Name <script>alert(1)</script>';
$html=renderAdminFixture('automation',$post);
if (strpos($html,'<script>alert(1)</script>')!==false || strpos($html,'&lt;script&gt;')===false) {
	throw new RuntimeException('Rule text must be escaped in the actual settings view');
}
$post['token']='wrong-token';
try { renderAdminFixture('automation',$post); throw new LogicException('Missing CSRF rejection'); }
catch (RuntimeException $error) { if ($error->getMessage()!=='Unexpected admin authorization rejection') { throw $error; } }
$user->admin=0;
try { renderAdminFixture('automation'); throw new LogicException('Missing administrator rejection'); }
catch (RuntimeException $error) { if ($error->getMessage()!=='Unexpected admin authorization rejection') { throw $error; } }
echo "OK: 7 automatic-rule controller, draft, escaping and permission checks (read-only)\n";
