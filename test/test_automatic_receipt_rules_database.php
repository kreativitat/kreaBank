#!/usr/bin/env php
<?php
/* Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
 * SPDX-License-Identifier: GPL-3.0-or-later
 * ONLY the guarded disposable localhost:33317/kreabank_auto_test fixture.
 */
require __DIR__ . '/test_tpa_receipts_database.php';
$initialChecks = $checks;
$db->query('UPDATE kbauto_kreabank_statement_line SET status=3 WHERE status=0');
$db->query("UPDATE kbauto_c_paiement SET active=1 WHERE code='MB' AND entity=1");
$auto->configure($user,'enabled',array(101),false,true,'MB',false,KreaBankAutomaticReceiptRules::templates());
$rules = array(array('id'=>'acme', 'name'=>'Synthetic settlement', 'enabled'=>true, 'match_type'=>'regex',
	'pattern'=>'^ACME SETTLEMENT ([0-9]{5})/([0-9]{3})(?= |$)', 'exclude_pattern'=>'\\b(?:REFUND|FEE)\\b',
	'identity_mode'=>'captures', 'identity_groups'=>'1,2'));
tpaFixture(880001, '4401.01', 101, 1, 'csv', 'ACME SETTLEMENT 00731/002');
$db->query("DELETE FROM kbauto_const WHERE entity=1 AND name='KREABANK_AUTO_NATIVE_RECEIPT_RULES'");
checkAuto($service->getAutomaticTpaSuggestion(880001,array(101))===null,'Missing saved rules have no hidden descriptor fallback');
dolibarr_set_const($db,'KREABANK_AUTO_NATIVE_RECEIPT_RULES','invalid-json','chaine',0,'',1);
checkAuto($service->getAutomaticTpaSuggestion(880001,array(101))===null,'Malformed saved rules cannot authorize a receipt');
$preview=$auto->process($user,true);
checkAuto($preview['receipt_rules_status']==='invalid_rules' && $preview['failed']===0,'Invalid receipt rules are reported while ordinary matching continues');
$revision=$auto->configurationRevision();
$auto->configure($user,'enabled',array(101),false,true,'MB',false,$rules,$revision);
checkAuto(KreaBankAutomaticReceiptRules::decode($auto->setting('RECEIPT_RULES'))===$rules,'Company rule save reads back the complete canonical configuration');
rejectAuto(static function() use($auto,$user,$rules,$revision) { $auto->configure($user,'off',array(101),false,true,'MB',false,$rules,$revision); },'A stale form cannot overwrite another saved configuration');
checkAuto($auto->setting('MODE')==='enabled','Rejected stale save rolls back all settings');
$match=$service->getAutomaticTpaSuggestion(880001,array(101));
checkAuto($match!==null && $match['rule_id']==='acme' && $match['identity']==='00731/002','Custom non-TPA descriptor supplies exact leading-zero settlement identity');
$reflection=new ReflectionMethod(KreaBankAutoReconcile::class,'priorityRows');$reflection->setAccessible(true);
$priority=$reflection->invoke($auto,array(101),false,true,880000);
checkAuto(count($priority['rows'])===1 && (int)$priority['rows'][0]->rowid===880001,'Configured custom descriptor enters the reserved receipt scan lane');
$beforeBank=countAuto('bank');$beforeAudit=countAuto('kreabank_recon_audit');
$preview=$auto->process($user,true);
checkAuto(countAuto('bank')===$beforeBank && countAuto('kreabank_recon_audit')===$beforeAudit,'Configured preview creates no financial records or audit');
$overlap=$rules;$overlap[]=$rules[0];$overlap[1]['id']='overlap';
$auto->configure($user,'enabled',array(101),false,true,'MB',false,$overlap);
checkAuto($service->getAutomaticTpaSuggestion(880001,array(101))===null,'Overlapping rules never choose an arbitrary winner');
$disabled=$rules;$disabled[0]['enabled']=false;
$auto->configure($user,'enabled',array(101),false,true,'MB',false,$disabled);
checkAuto($service->getAutomaticTpaSuggestion(880001,array(101))===null,'Disabling a rule immediately stops its creation path');
$auto->configure($user,'enabled',array(101),false,true,'MB',false,array());
checkAuto($service->getAutomaticTpaSuggestion(880001,array(101))===null,'Removing every rule never restores built-in defaults');
$auto->configure($user,'enabled',array(101),false,true,'MB',false,$rules);
checkAuto($service->reconcileAutomaticTpaReceipt(880001,array(101)),'Configured receipt uses the existing atomic native execution');
$line=$service->getBulkReviewLine(880001,'staged');
$audit=$db->query('SELECT payload_json FROM kbauto_kreabank_recon_audit WHERE fk_statement_line=880001 ORDER BY rowid DESC LIMIT 1')->fetch_object();
$payload=json_decode($audit->payload_json,true);
checkAuto($payload['settlement_rule']===$rules[0] && $payload['settlement_rule_id']==='acme'
	&& $payload['settlement_rule_hash']===hash('sha256',json_encode($rules[0])),'Execution persists the exact immutable rule snapshot and revision');
$historical=new ReflectionMethod(KreaBankService::class,'automaticTpaHistoricalDescriptor');$historical->setAccessible(true);
$claim=$db->query('SELECT * FROM kbauto_kreabank_statement_line WHERE rowid=880001')->fetch_object();
$auto->configure($user,'enabled',array(101),false,true,'MB',false,array());
checkAuto($historical->invoke($service,$claim,false)['identity']==='00731/002','Historical audit identity survives removal of its live rule');
$changed=$rules;$changed[0]['pattern']='^ACME (?:SETTLEMENT|CREDIT) ([0-9]{5})/([0-9]{3})(?= |$)';
$auto->configure($user,'enabled',array(101),false,true,'MB',false,$changed);
tpaFixture(880002,'4401.01',101,1,'csv','ACME CREDIT 00731/002');
checkAuto($service->getAutomaticTpaSuggestion(880002,array(101))===null,'An edited pattern cannot duplicate an already posted source identity and amount');
tpaFixture(880003,'4403.01',101,1,'csv','ACME CREDIT 00731/004');
$db->beforeBegin=static function() use($auto,$user,$disabled) { $auto->configure($user,'enabled',array(101),false,true,'MB',false,$disabled); };
checkAuto(!$service->reconcileAutomaticTpaReceipt(880003,array(101)),'Execution rechecks a rule disabled after preview');
// Provider descriptions must agree, even when both satisfy an administrator regex.
$provider=KreaBankAutomaticReceiptRules::templates()[2];
$provider['match_type']='regex';$provider['pattern']='^TRF CRED SEPA[+] DE (?:UNICRE|OTHER) S[.]A[.]$';
$auto->configure($user,'enabled',array(101),false,true,'MB',false,array($provider));
unicreFixture(880010,'4410.01');
checkAuto($service->getAutomaticTpaSuggestion(880010,array(101))!==null,'Configurable provider expression retains verified persisted provenance');
$db->query("UPDATE kbauto_kreabank_statement_line SET description='TRF CRED SEPA+ DE OTHER S.A.' WHERE rowid=880010");
checkAuto($service->getAutomaticTpaSuggestion(880010,array(101))===null,'Two descriptions matching one broad rule do not replace exact persisted provider evidence');
// Native settings remain directly company-owned.
$conf->entity=2;$otherAuto=new KreaBankAutoReconcile($db);
checkAuto($otherAuto->setting('RECEIPT_RULES')==='','Another company never inherits receipt rules');
$conf->entity=1;
$bad=clone $user;$bad->allowed=false;
rejectAuto(static function() use($auto,$bad,$rules) { $auto->configure($bad,'enabled',array(101),false,true,'MB',false,$rules); },'Native/module rights are required for rule configuration');
echo 'OK: '.($checks-$initialChecks)." configurable receipt integration checks\n";
