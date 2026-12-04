#!/usr/bin/env php
<?php
/* Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
 * SPDX-License-Identifier: GPL-3.0-or-later
 * Pure configurable receipt-rule checks: no ERP bootstrap, credentials or database.
 */
require_once __DIR__ . '/../class/KreaBankAutomaticReceiptRules.class.php';

$checks = 0;
function receiptRuleCheck($condition, $message)
{
	global $checks;
	if (!$condition) { throw new RuntimeException($message); }
	$checks++;
}
function receiptRuleReject($operation, $message)
{
	try { $operation(); }
	catch (InvalidArgumentException $expected) { receiptRuleCheck(true, $message); return; }
	throw new RuntimeException($message);
}

$rules = KreaBankAutomaticReceiptRules::normalize(KreaBankAutomaticReceiptRules::templates());
receiptRuleCheck(count($rules) === 3, 'Explicit editable templates include the three previous recognition formats');
receiptRuleCheck(KreaBankAutomaticReceiptRules::decode('') === array(), 'Absent settings have no hidden recognition fallback');
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('TRF CRED SEPA+ DE UNICRE S.A.', array()) === null, 'Empty settings execute no vendor rule');
receiptRuleCheck(KreaBankAutomaticReceiptRules::decode(KreaBankAutomaticReceiptRules::encode($rules)) === $rules, 'Versioned Unicode configuration round-trips exactly');

foreach (array(
	'FECHO TPA 0001234567 PERIODO N 007'=>'0001234567/007',
	'fecho tpa 01234567 período n 7 SHOP'=>'01234567/7',
	'FECHO TPA 0123456/0001234567/007 SHOP'=>'0123456/0001234567/007',
	'FECHO TPA 0123456/0001234567/007'=>'0123456/0001234567/007',
	'FECHO TPA 1234567 PERIODO N 007'=>'1234567/007',
) as $description=>$identity) {
	$match = KreaBankAutomaticReceiptRules::match($description, $rules);
	receiptRuleCheck($match !== null && $match['kind'] === 'terminal' && $match['identity'] === $identity,
		'Configured terminal captures retain complete printed identities: ' . $description);
	receiptRuleCheck(KreaBankAutomaticReceiptRules::identity($match, '') === $identity, 'Terminal identity does not depend on a guessed bank reference');
}
foreach (array(
	'TPA', 'TPA 1234567890', 'FECHO TPA 1234567890', 'FECHO TPA 123456/1234567',
	'FECHO TPA 1234567 PERIODO N 7X', 'COMISSAO FECHO TPA 1234567 PERIODO N 7',
	'FECHO TPA 1234567 PERIODO N 7 ESTORNO', 'FECHO TPA 1234567 PERIODO N 7 DEVOLUÇÃO',
	'FECHO TPA 1234567 PERIODO N 7 COMISSÃO', 'TRANSFER TPA 1234567 PERIODO N 7',
	'UNICRE', 'TRANSFER UNICRE', 'TRF CRED SEPA+ DE UNICRE S.A. CUSTOMER',
	'TRF CRED SEPA+ DE SAMPLE UNICRE S.A.', 'TRF DEB SEPA+ DE UNICRE S.A.',
	'TRF CRED SEPA+ DE UNICRE S.A. ESTORNO', 'TRF CRED SEPA+ DE UNICRE SA',
) as $description) {
	receiptRuleCheck(KreaBankAutomaticReceiptRules::match($description, $rules) === null, 'Unproven legacy description remains manual');
}
foreach (array('TRF CRED SEPA+ DE UNICRE S.A.', 'trf cred sepa+ de unicre s.a.', " TRF  CRED SEPA+ DE UNICRE S.A. \n") as $description) {
	$match = KreaBankAutomaticReceiptRules::match($description, $rules);
	receiptRuleCheck($match !== null && $match['kind'] === 'provider' && $match['identity'] === '' && $match['rule_id'] === 'unicre',
		'An exact configured provider descriptor still requires provider evidence');
	receiptRuleCheck(KreaBankAutomaticReceiptRules::identity($match, 'provider-reference-001') === 'unicre:' . hash('sha256', 'provider-reference-001'),
		'Legacy provider identity namespace remains stable');
	receiptRuleCheck(KreaBankAutomaticReceiptRules::identity($match, 'short') === '', 'An incomplete provider reference grants no identity');
}

// Custom values, edits and removals must control real matching without source changes.
$custom = $rules[2];
$custom['id'] = 'another_provider'; $custom['name'] = 'Another provider'; $custom['pattern'] = 'ACME CARD SETTLEMENT';
$match = KreaBankAutomaticReceiptRules::match('ACME CARD SETTLEMENT', array($custom));
receiptRuleCheck($match !== null && $match['rule_id'] === 'another_provider', 'Arbitrary configured provider descriptors work');
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('TRF CRED SEPA+ DE UNICRE S.A.', array($custom)) === null, 'Editing a rule removes its former descriptor');
$previousHash = $match['rule_hash'];
$custom['pattern'] = 'CHANGED SETTLEMENT';
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('ACME CARD SETTLEMENT', array($custom)) === null, 'An edited rule has immediate effect');
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('CHANGED SETTLEMENT', array($custom))['rule_hash'] !== $previousHash, 'Review facts bind the exact normalized rule');
$custom['enabled'] = false;
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('CHANGED SETTLEMENT', array($custom)) === null, 'Disabled rules grant no new receipt identity');
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('CHANGED SETTLEMENT', array($custom), true) !== null, 'Disabled historical rules remain available to duplicate checks');
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('CHANGED SETTLEMENT', array()) === null, 'Deleting all rules never restores defaults');
$custom['enabled'] = true;
$other = $custom; $other['id'] = 'overlapping_provider';
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('CHANGED SETTLEMENT', array($custom, $other)) === null, 'Overlapping enabled rules cannot choose an arbitrary winner');
receiptRuleCheck(KreaBankAutomaticReceiptRules::conflicted('CHANGED SETTLEMENT', array($custom, $other)), 'An overlapping native field is distinguishable from ordinary nonmatching text');
receiptRuleCheck(!KreaBankAutomaticReceiptRules::conflicted('Unrelated movement', array($custom)), 'Ordinary nonmatching fields are not marked as contradictory');
receiptRuleCheck(!KreaBankAutomaticReceiptRules::conflicted('CHANGED SETTLEMENT', array($custom)), 'A unique valid rule has no conflict');
receiptRuleCheck(!KreaBankAutomaticReceiptRules::conflicted('REFUND', $rules), 'Excluded evidence uses the separate exclusion signal');

// Exclusions are local to the descriptor rule; an unrelated rule has no veto.
$unrelated = $custom; $unrelated['id'] = 'unrelated_provider';
$unrelated['pattern'] = 'UNRELATED SETTLEMENT'; $unrelated['exclude_pattern'] = 'CHANGED';
$match = KreaBankAutomaticReceiptRules::match('CHANGED SETTLEMENT', array($unrelated, $custom));
receiptRuleCheck($match !== null && $match['rule_id'] === $custom['id'], 'A nonmatching rule exclusion does not suppress another provider');
receiptRuleCheck(!KreaBankAutomaticReceiptRules::conflicted('CHANGED SETTLEMENT', array($unrelated, $custom)), 'An unrelated exclusion is not a recognition conflict');
$excludedTarget = $custom; $excludedTarget['exclude_pattern'] = 'CHANGED';
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('CHANGED SETTLEMENT', array($excludedTarget)) === null, 'A matching rule still applies its own exclusion');
receiptRuleCheck(!KreaBankAutomaticReceiptRules::conflicted('CHANGED SETTLEMENT', array($excludedTarget)), 'A unique excluded match uses the ordinary exclusion signal');
receiptRuleCheck(KreaBankAutomaticReceiptRules::excluded('CHANGED SETTLEMENT', array($excludedTarget), true), 'Explicit target-rule exclusions remain available across native fields');
$excludedOverlap = $excludedTarget; $excludedOverlap['id'] = 'excluded_overlap';
receiptRuleCheck(KreaBankAutomaticReceiptRules::conflicted('CHANGED SETTLEMENT', array($excludedOverlap, $custom)), 'An excluded matching rule cannot hide an overlapping nonexcluded rule');
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('CHANGED SETTLEMENT', array($custom, $excludedOverlap)) === null, 'Excluded overlaps fail closed regardless of rule order');

$terminal = $rules[0];
$terminal['id'] = 'custom_terminal'; $terminal['name'] = 'Custom terminal';
$terminal['pattern'] = '^ACME CLOSE ([A-Z0-9]{3,8}) BATCH ([0-9]{2,6})(?= |$)';
$match = KreaBankAutomaticReceiptRules::match('ACME CLOSE A007 BATCH 00012 Store', array($terminal));
receiptRuleCheck($match !== null && $match['identity'] === 'A007/00012', 'An editable capture expression supports another terminal format');
$terminal['identity_groups'] = ' 2, 1 ';
$match = KreaBankAutomaticReceiptRules::match('ACME CLOSE A007 BATCH 00012 Store', array($terminal));
receiptRuleCheck($match !== null && $match['identity'] === '00012/A007', 'Configured capture order controls the complete identity');
receiptRuleCheck(KreaBankAutomaticReceiptRules::normalize(array($terminal))[0]['identity_groups'] === '2,1', 'Capture group formatting is canonical');

// Native display prefixes and contradictory fields are evidence, not permission to guess.
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('Receipt / FECHO TPA 0012345678 PERIODO N 7', $rules, true, true)['identity'] === '0012345678/7',
	'A native display prefix does not obscure the configured terminal identity');
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('Receipt / NOTFECHO TPA 0012345678 PERIODO N 7', $rules, true, true) === null,
	'Native matching does not recognize a descriptor embedded inside another word');
$repeated = 'Receipt / FECHO TPA 0012345678 PERIODO N 7 / FECHO TPA 0012345678 PERIODO N 8';
receiptRuleCheck(KreaBankAutomaticReceiptRules::conflicted($repeated, $rules, true, true), 'Multiple identities in one native field remain ambiguous');
receiptRuleCheck(KreaBankAutomaticReceiptRules::match($repeated, $rules, true, true) === null, 'The first native match cannot hide a later conflicting identity');
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('Receipt / TRF CRED SEPA+ DE UNICRE S.A.', $rules, true, true)['kind'] === 'provider',
	'A complete configured provider descriptor can follow a native display prefix');
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('NOTTRF CRED SEPA+ DE UNICRE S.A.', $rules, true, true) === null,
	'Native provider descriptors retain their word boundary');
receiptRuleCheck(KreaBankAutomaticReceiptRules::excluded('REFUND', $rules, true), 'A contradictory separate native field can veto reuse');
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('Receipt / FECHO TPA 0012345678 PERIODO N 7 REFUND', $rules, true, true) === null,
	'A native prefix cannot hide a configured exclusion');
$custom['exclude_pattern'] = '\\bREJECTED\\b';
receiptRuleCheck(KreaBankAutomaticReceiptRules::excluded('REJECTED', array($custom)), 'Exclusion vocabulary is configurable');
receiptRuleCheck(!KreaBankAutomaticReceiptRules::excluded('REFUND', array($custom)), 'Removed exclusion vocabulary has no hidden runtime fallback');

// Deliberately malformed settings must be rejected before persistence or execution.
foreach (array(
	array('id'=>'UPPERCASE'), array('name'=>''), array('name'=>array('bad')),
	array('enabled'=>'yes'), array('match_type'=>'contains'), array('identity_mode'=>'guess'),
	array('pattern'=>''), array('pattern'=>str_repeat('A', 1001)), array('pattern'=>"invalid\x1fdelimiter"),
	array('pattern'=>"invalid\xffutf8"), array('exclude_pattern'=>'('), array('identity_groups'=>'1'),
) as $change) {
	$bad = array_replace($rules[2], $change);
	receiptRuleReject(static function () use ($bad) { KreaBankAutomaticReceiptRules::normalize(array($bad)); }, 'Malformed provider rule is rejected');
}
foreach (array(
	array('pattern'=>'ACME ([0-9]+)'), array('pattern'=>'^('), array('pattern'=>'^.*'),
	array('pattern'=>'^(*ACCEPT)'), array('pattern'=>'^(?R)'), array('pattern'=>'^(?C1)A'),
	array('pattern'=>'^(?|A([0-9]+)|B([0-9]+))'), array('pattern'=>'^(?i)A([0-9]+)'),
	array('pattern'=>'^A\\K([0-9]+)'), array('identity_groups'=>'1,1'), array('identity_groups'=>'3'),
	array('identity_groups'=>'0'), array('identity_groups'=>'1,2,3,4,5,6,7,8,9,10,11'),
	array('identity_groups'=>array(1,2)),
) as $change) {
	$bad = array_replace($rules[0], $change);
	receiptRuleReject(static function () use ($bad) { KreaBankAutomaticReceiptRules::normalize(array($bad)); }, 'Malformed capture rule is rejected');
}
$missing = $rules[0]; unset($missing['exclude_pattern']);
receiptRuleReject(static function () use ($missing) { KreaBankAutomaticReceiptRules::normalize(array($missing)); }, 'Missing fields are never silently defaulted');
$unknown = $rules[0]; $unknown['arbitrary_execution'] = true;
receiptRuleReject(static function () use ($unknown) { KreaBankAutomaticReceiptRules::normalize(array($unknown)); }, 'Unknown rule fields are rejected');
receiptRuleReject(static function () use ($rules) { KreaBankAutomaticReceiptRules::normalize(array($rules[0], $rules[0])); }, 'Duplicate stable keys are rejected');
receiptRuleReject(static function () use ($rules) { KreaBankAutomaticReceiptRules::normalize(array('wrong'=>$rules[0])); }, 'Object-shaped rule collections are rejected');
receiptRuleReject(static function () use ($rules) { KreaBankAutomaticReceiptRules::normalize(array_fill(0, 31, $rules[0])); }, 'Rule count is bounded');
foreach (array('null', '[]', '{}', '{', '{"version":2,"rules":[]}', '{"version":"1","rules":[]}',
	'{"version":1,"rules":{}}', '{"version":1,"rules":[[]]}', '{"version":1,"rules":[],"unknown":1}') as $json) {
	receiptRuleReject(static function () use ($json) { KreaBankAutomaticReceiptRules::decode($json); }, 'Malformed or unknown configuration JSON is rejected');
}

// Native const.value is TEXT: measure the escaped stored JSON, not UTF-8 input bytes.
$largeRules = array();
for ($index = 0; $index < 21; $index++) {
	$large = $rules[2]; $large['id'] = 'unicode_' . $index; $large['name'] = 'Unicode example';
	$large['pattern'] = str_repeat('é', 500); $large['exclude_pattern'] = '';
	$largeRules[] = $large;
}
receiptRuleCheck(strlen(KreaBankAutomaticReceiptRules::encode(array_slice($largeRules, 0, 18))) < 60000, 'A complete multibyte configuration within native storage bounds can be encoded');
receiptRuleReject(static function () use ($largeRules) { KreaBankAutomaticReceiptRules::encode($largeRules); }, 'Serialized multibyte configuration cannot exceed native TEXT storage');
$largeJson = json_encode(array('version'=>1, 'rules'=>$largeRules));
receiptRuleCheck(strlen($largeJson) > 60000, 'Oversize fixture exceeds the encoded byte limit');
receiptRuleReject(static function () use ($largeJson) { KreaBankAutomaticReceiptRules::decode($largeJson); }, 'Oversized persisted configuration fails closed');

// Preserve bounds even when an administrator supplies a backtracking expression.
$expensive = $rules[0]; $expensive['pattern'] = '^([ab]+)+$'; $expensive['identity_groups'] = '1'; $expensive['exclude_pattern'] = '';
receiptRuleCheck(KreaBankAutomaticReceiptRules::match(str_repeat('a', 1999) . 'c', array($expensive)) === null, 'PCRE work limits fail closed');
receiptRuleCheck(KreaBankAutomaticReceiptRules::conflicted(str_repeat('a', 1999) . 'c', array($expensive)), 'PCRE resource failure is reported as conflicting evidence');
$unrelated['exclude_pattern'] = '^([ab]+)+$';
$longProvider = $custom; $longProvider['pattern'] = str_repeat('a', 999) . 'c';
$match = KreaBankAutomaticReceiptRules::match($longProvider['pattern'], array($unrelated, $longProvider));
receiptRuleCheck($match !== null && $match['rule_id'] === $longProvider['id'], 'A nonmatching rule does not evaluate an unrelated expensive exclusion');
$longProvider['exclude_pattern'] = '^([ab]+)+$';
receiptRuleCheck(KreaBankAutomaticReceiptRules::conflicted($longProvider['pattern'], array($longProvider)), 'A matching rule fails closed when its own exclusion exhausts PCRE work');
receiptRuleCheck(KreaBankAutomaticReceiptRules::match(str_repeat('x', 2001), $rules) === null, 'Oversized bank descriptions fail closed');
receiptRuleCheck(KreaBankAutomaticReceiptRules::conflicted(str_repeat('x', 2001), $rules), 'Oversized subjects veto otherwise clean native fields');
receiptRuleCheck(KreaBankAutomaticReceiptRules::match("FECHO TPA\0 0012345678 PERIODO N 7", $rules) === null, 'Control-byte bank text fails closed');
receiptRuleCheck(KreaBankAutomaticReceiptRules::conflicted("FECHO TPA\0 0012345678 PERIODO N 7", $rules), 'Invalid subjects report a conflict');
receiptRuleCheck(KreaBankAutomaticReceiptRules::excluded("invalid\xff", $rules, true), 'Invalid UTF-8 cannot evade contradictory-evidence checks');
$optional = $rules[0]; $optional['pattern'] = '^ACME ([0-9]+)? RECEIPT'; $optional['identity_groups'] = '1';
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('ACME RECEIPT', array($optional)) === null, 'Unmatched optional captures cannot create partial identities');
$slash = $rules[0]; $slash['pattern'] = '^ACME ([0-9/]+) RECEIPT'; $slash['identity_groups'] = '1';
receiptRuleCheck(KreaBankAutomaticReceiptRules::match('ACME 12/34 RECEIPT', array($slash)) === null, 'Capture separators cannot create ambiguous composite identities');

echo 'OK: ' . $checks . " configurable automatic receipt rule checks (pure, no database)\n";
