<?php
/* Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/** Validated company configuration; example rules are never an execution fallback. */
final class KreaBankAutomaticReceiptRules
{
	const SETTING = 'KREABANK_AUTO_NATIVE_RECEIPT_RULES';
	const MAX_RULES = 30;
	const MAX_DESCRIPTION_BYTES = 2000;
	const MAX_CONFIGURATION_BYTES = 60000;

	/**
	 * Editable starting data for an explicit setup save, never implicit live rules.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function templates()
	{
		$exclusion = '\\b(?:ESTORNO|DEVOLU[CÇ][AÃ]O|COMISS[AÃ]O|CANCELAMENTO|REFUND|CHARGEBACK)\\b';
		return array(
			array('id'=>'tpa_period', 'name'=>'FECHO TPA — terminal / period', 'enabled'=>true,
				'match_type'=>'regex', 'pattern'=>'^FECHO TPA ([0-9]{5,12}) PER[IÍ]ODO N[.º°]? ?([0-9]{1,6})(?= |$)',
				'exclude_pattern'=>$exclusion, 'identity_mode'=>'captures', 'identity_groups'=>'1,2'),
			array('id'=>'tpa_batch', 'name'=>'FECHO TPA — merchant / terminal / batch', 'enabled'=>true,
				'match_type'=>'regex', 'pattern'=>'^FECHO TPA ([0-9]{5,12})/([0-9]{5,12})/([0-9]{1,6})(?= |$)',
				'exclude_pattern'=>$exclusion, 'identity_mode'=>'captures', 'identity_groups'=>'1,2,3'),
			array('id'=>'unicre', 'name'=>'UNICRE', 'enabled'=>true,
				'match_type'=>'exact', 'pattern'=>'TRF CRED SEPA+ DE UNICRE S.A.',
				'exclude_pattern'=>$exclusion, 'identity_mode'=>'provider', 'identity_groups'=>''),
		);
	}

	/**
	 * Reject incomplete or unknown configuration instead of silently changing it.
	 *
	 * @param array<int,array<string,mixed>> $rules Submitted rules
	 * @return array<int,array<string,mixed>> Canonical rules
	 */
	public static function normalize(array $rules)
	{
		if (count($rules) > self::MAX_RULES || ($rules && array_keys($rules) !== range(0, count($rules) - 1))) {
			throw new InvalidArgumentException('Receipt rules must be a list of at most ' . self::MAX_RULES . ' rules');
		}
		$fields = array('id', 'name', 'enabled', 'match_type', 'pattern', 'exclude_pattern', 'identity_mode', 'identity_groups');
		$result = array(); $ids = array();
		foreach ($rules as $rule) {
			if (!is_array($rule) || count($rule) !== count($fields) || array_diff($fields, array_keys($rule))) {
				throw new InvalidArgumentException('Each receipt rule must contain all supported fields');
			}
			foreach (array('id', 'name', 'match_type', 'pattern', 'exclude_pattern', 'identity_mode', 'identity_groups') as $field) {
				if (!is_string($rule[$field])) { throw new InvalidArgumentException('Receipt rule fields must be text'); }
			}
			$id = $rule['id'];
			if (!preg_match('/^[a-z][a-z0-9_-]{0,47}$/D', $id) || isset($ids[$id])) {
				throw new InvalidArgumentException('Receipt rule identifiers must be unique lowercase keys');
			}
			$ids[$id] = true;
			$name = trim($rule['name']);
			if ($name === '' || strlen($name) > 160 || !self::validText($name)) {
				throw new InvalidArgumentException('Receipt rule names must contain at most 160 UTF-8 bytes');
			}
			if (!is_bool($rule['enabled']) && !in_array($rule['enabled'], array(0, 1, '0', '1'), true)) {
				throw new InvalidArgumentException('Receipt rule enabled state must be a boolean');
			}
			if (!in_array($rule['match_type'], array('exact', 'regex'), true)
				|| !in_array($rule['identity_mode'], array('provider', 'captures'), true)) {
				throw new InvalidArgumentException('Unsupported receipt matching or identity mode');
			}
			$pattern = trim($rule['pattern']); $excluded = trim($rule['exclude_pattern']);
			if ($pattern === '' || strlen($pattern) > 1000 || !self::validText($pattern)
				|| strlen($excluded) > 1000 || !self::validText($excluded)) {
				throw new InvalidArgumentException('Receipt patterns must contain at most 1000 UTF-8 bytes');
			}
			$captures = 0;
			if ($rule['match_type'] === 'regex') {
				if (substr($pattern, 0, 1) !== '^' && substr($pattern, 0, 2) !== '\\A') {
					throw new InvalidArgumentException('Receipt regular expressions must start with ^ or \\A');
				}
				$captures = self::validateRegex($pattern);
				if (self::evaluate(self::compiled($pattern), '', $unused) !== 0) {
					throw new InvalidArgumentException('Receipt patterns must not match an empty description');
				}
			} else {
				$pattern = self::text($pattern);
			}
			if ($excluded !== '') { self::validateRegex($excluded); }
			$groups = trim($rule['identity_groups']);
			if ($rule['identity_mode'] === 'provider') {
				if ($groups !== '') { throw new InvalidArgumentException('Provider receipt rules cannot use capture groups'); }
			} else {
				if ($rule['match_type'] !== 'regex' || !preg_match('/^[1-9][0-9]?(?:\\s*,\\s*[1-9][0-9]?){0,9}$/D', $groups)) {
					throw new InvalidArgumentException('Terminal identity requires a regular expression and capture group numbers');
				}
				$numbers = array_map('intval', preg_split('/\\s*,\\s*/', $groups));
				if (count($numbers) !== count(array_unique($numbers)) || max($numbers) > $captures) {
					throw new InvalidArgumentException('Receipt identity refers to a missing or repeated capture group');
				}
				$groups = implode(',', $numbers);
			}
			$result[] = array('id'=>$id, 'name'=>$name, 'enabled'=>(bool) $rule['enabled'],
				'match_type'=>$rule['match_type'], 'pattern'=>$pattern, 'exclude_pattern'=>$excluded,
				'identity_mode'=>$rule['identity_mode'], 'identity_groups'=>$groups);
		}
		return $result;
	}

	/** @param array<int,array<string,mixed>> $rules Rules to persist @return string Versioned configuration */
	public static function encode(array $rules)
	{
		$json = json_encode(array('version'=>1, 'rules'=>self::normalize($rules)));
		if (!is_string($json) || strlen($json) > self::MAX_CONFIGURATION_BYTES) {
			throw new InvalidArgumentException('Receipt rule configuration exceeds the 60000-byte storage limit');
		}
		return $json;
	}

	/** @param string $json Persisted configuration @return array<int,array<string,mixed>> */
	public static function decode($json)
	{
		if (!is_string($json) || strlen($json) > self::MAX_CONFIGURATION_BYTES) { throw new InvalidArgumentException('Invalid or oversized receipt rule configuration'); }
		if (trim($json) === '') { return array(); }
		$document = json_decode($json);
		if (!$document instanceof stdClass || json_last_error() !== JSON_ERROR_NONE) {
			throw new InvalidArgumentException('Invalid receipt rule JSON');
		}
		$root = get_object_vars($document);
		if (count($root) !== 2 || !isset($root['version']) || $root['version'] !== 1 || !isset($root['rules']) || !is_array($root['rules'])) {
			throw new InvalidArgumentException('Unsupported receipt rule configuration version or structure');
		}
		$rules = array();
		foreach ($root['rules'] as $rule) {
			if (!$rule instanceof stdClass) { throw new InvalidArgumentException('Receipt rule JSON entries must be objects'); }
			$rules[] = get_object_vars($rule);
		}
		return self::normalize($rules);
	}

	/**
	 * Native callers use this separately for contradictions in nonmatching fields.
	 * Any applicable exclusion vetoes recognition, including PCRE resource failures.
	 *
	 * @param mixed $description Bank text
	 * @param array<int,array<string,mixed>> $rules Configured rules
	 * @param bool $includeDisabled Include disabled rules when checking existing evidence
	 * @return bool
	 */
	public static function excluded($description, array $rules, $includeDisabled = false)
	{
		$text = self::text($description);
		if ($text === null) { return true; }
		return self::exclusionState($text, self::normalize($rules), $includeDisabled) !== 0;
	}

	/**
	 * A unique enabled descriptor is required; exclusions belong to that rule.
	 * Malformed or ambiguous evidence stays manual, including excluded overlaps.
	 *
	 * @param mixed $description Bank text
	 * @param array<int,array<string,mixed>> $rules Configured rules
	 * @param bool $includeDisabled Include disabled rules for existing evidence only
	 * @param bool $native Allow a native display prefix before the descriptor
	 * @return array<string,mixed>|null
	 */
	public static function match($description, array $rules, $includeDisabled = false, $native = false)
	{
		$result = self::inspect($description, self::normalize($rules), $includeDisabled, $native);
		return $result['match'];
	}

	/**
	 * Distinguish ambiguous/broken evidence from an ordinary nonmatching field.
	 *
	 * @param mixed $description Bank text
	 * @param array<int,array<string,mixed>> $rules Configured rules
	 * @param bool $includeDisabled Include historical disabled rules
	 * @param bool $native Allow native display prefixes
	 * @return bool
	 */
	public static function conflicted($description, array $rules, $includeDisabled = false, $native = false)
	{
		$result = self::inspect($description, self::normalize($rules), $includeDisabled, $native);
		return $result['conflicted'];
	}

	/** @param mixed $description Bank text @param array<int,array<string,mixed>> $rules Canonical rules @param bool $includeDisabled Include historical rules @param bool $native Native text @return array{match:?array,conflicted:bool} */
	private static function inspect($description, array $rules, $includeDisabled, $native)
	{
		$none = array('match'=>null, 'conflicted'=>false);
		$conflict = array('match'=>null, 'conflicted'=>true);
		$text = self::text($description);
		if ($text === null) { return $conflict; }
		if ($text === '') { return $none; }
		$result = null; $matchingRules = 0;
		foreach ($rules as $rule) {
			if (!$rule['enabled'] && !$includeDisabled) { continue; }
			if ($rule['match_type'] === 'exact') {
				$pattern = ($native ? '(?<![\\p{L}\\p{N}_])' : '\\A') . preg_quote($rule['pattern'], chr(31)) . '\\z';
			} else {
				$pattern = $rule['pattern'];
				if ($native) {
					$pattern = substr($pattern, substr($pattern, 0, 2) === '\\A' ? 2 : 1);
					$pattern = '(?<![\\p{L}\\p{N}_])(?:' . $pattern . ')';
				} else { $pattern = '\\A(?:' . $pattern . ')'; }
			}
			$matched = self::evaluateMatch(self::compiled($pattern), $text, $captures, $native);
			if ($matched < 0) { return $conflict; }
			if (!$matched) { continue; }
			if (++$matchingRules > 1) { return $conflict; }
			$exclusion = self::exclusionState($text, array($rule), true);
			if ($exclusion < 0) { return $conflict; }
			if ($exclusion > 0) { continue; }
			$identity = '';
			if ($rule['identity_mode'] === 'captures') {
				$parts = array();
				foreach (explode(',', $rule['identity_groups']) as $number) {
					$value = $captures[(int) $number] ?? null;
					if (!is_string($value) || $value === '' || strlen($value) > 100 || strpos($value, '/') !== false) { return $conflict; }
					$parts[] = $value;
				}
				$identity = implode('/', $parts);
				if (strlen($identity) > 190) { return $conflict; }
			}
			$result = array('kind'=>$rule['identity_mode'] === 'captures' ? 'terminal' : 'provider', 'identity'=>$identity,
				'rule_id'=>$rule['id'], 'rule_name'=>$rule['name'], 'rule_hash'=>hash('sha256', json_encode($rule)), 'rule'=>$rule);
		}
		return array('match'=>$result, 'conflicted'=>false);
	}

	/** @param string $text Normalized text @param array<int,array<string,mixed>> $rules Canonical rules @param bool $includeDisabled Historical evidence @return int -1 error, 0 clear, 1 excluded */
	private static function exclusionState($text, array $rules, $includeDisabled)
	{
		foreach ($rules as $rule) {
			if ((!$rule['enabled'] && !$includeDisabled) || $rule['exclude_pattern'] === '') { continue; }
			$result = self::evaluate(self::compiled($rule['exclude_pattern']), $text, $unused);
			if ($result < 0) { return -1; }
			if ($result > 0) { return 1; }
		}
		return 0;
	}

	/** @param array<string,mixed> $descriptor Matched rule @param mixed $bankReference Verified source reference @return string */
	public static function identity(array $descriptor, $bankReference)
	{
		if (($descriptor['kind'] ?? '') === 'terminal') { return (string) ($descriptor['identity'] ?? ''); }
		if (($descriptor['kind'] ?? '') !== 'provider' || !isset($descriptor['rule_id'])
			|| !is_string($descriptor['rule_id']) || !preg_match('/^[a-z][a-z0-9_-]{0,47}$/D', $descriptor['rule_id'])
			|| !is_string($bankReference) || strlen($bankReference) < 8 || strlen($bankReference) > 190
			|| !self::validText($bankReference) || preg_match('/\\s/u', $bankReference)) { return ''; }
		return $descriptor['rule_id'] . ':' . hash('sha256', $bankReference);
	}

	/** @param mixed $text Input @return string|null Bounded normalized bank text */
	private static function text($text)
	{
		if (!is_string($text) || strlen($text) > self::MAX_DESCRIPTION_BYTES || !preg_match('//u', $text)
			|| preg_match('/[\\x00-\\x08\\x0B\\x0C\\x0E-\\x1F\\x7F]/', $text)) { return null; }
		return trim(preg_replace('/\\s+/u', ' ', $text));
	}

	/** @param string $text Configuration text @return bool */
	private static function validText($text)
	{
		return preg_match('//u', $text) === 1 && !preg_match('/[\\x00-\\x1F\\x7F]/', $text);
	}

	/** @param string $pattern Undelimited regex @return string Resource-bounded compiled expression */
	private static function compiled($pattern)
	{
		// A forbidden control-byte delimiter needs no user-pattern rewriting or escaping.
		return chr(31) . '(*LIMIT_MATCH=100000)(*LIMIT_DEPTH=500)(?:' . $pattern . ')' . chr(31) . 'iuD';
	}

	/** @param string $pattern Compiled regex @param string $text Subject @param array<int,string|null>|null $matches Captures @return int -1 on error */
	private static function evaluate($pattern, $text, &$matches)
	{
		$matches = array();
		$result = @preg_match($pattern, $text, $matches, PREG_UNMATCHED_AS_NULL);
		return $result === false ? -1 : $result;
	}

	/** @param string $pattern Compiled regex @param string $text Subject @param array<int,string|null>|null $matches Captures @param bool $native Detect repeated native identities @return int -1 error, -2 ambiguous, 0 none, 1 unique */
	private static function evaluateMatch($pattern, $text, &$matches, $native)
	{
		if (!$native) { return self::evaluate($pattern, $text, $matches); }
		$all = array();
		$result = @preg_match_all($pattern, $text, $all, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
		$matches = $result === 1 ? $all[0] : array();
		if ($result === false) { return -1; }
		return $result > 1 ? -2 : $result;
	}

	/**
	 * Allow regular captures/lookarounds, excluding recursion, executable callouts,
	 * pattern control verbs and branch-reset numbering from administrator patterns.
	 *
	 * @param string $pattern Undelimited regular expression
	 * @return int Number of ordinary capture groups
	 */
	private static function validateRegex($pattern)
	{
		$captures = 0; $inClass = false; $quoted = false;
		for ($index = 0, $length = strlen($pattern); $index < $length; $index++) {
			$char = $pattern[$index];
			if ($char === '\\') {
				$next = $pattern[$index + 1] ?? '';
				if ($next === 'Q' && !$inClass) { $quoted = true; }
				if ($next === 'E' && $quoted) { $quoted = false; }
				if ($next === 'K' && !$quoted && !$inClass) { throw new InvalidArgumentException('Receipt patterns cannot reset the match boundary'); }
				$index++; continue;
			}
			if ($quoted) { continue; }
			if ($char === '[') { $inClass = true; continue; }
			if ($char === ']' && $inClass) { $inClass = false; continue; }
			if ($inClass || $char !== '(') { continue; }
			$next = $pattern[$index + 1] ?? '';
			if ($next === '*') { throw new InvalidArgumentException('Receipt patterns cannot contain PCRE control verbs'); }
			if ($next === '?') {
				$syntax = substr($pattern, $index, 4);
				if (!in_array(substr($syntax, 0, 3), array('(?:', '(?=', '(?!'), true)
					&& !in_array($syntax, array('(?<=', '(?<!'), true)) {
					throw new InvalidArgumentException('Receipt patterns support ordinary captures and lookarounds only');
				}
			} else { $captures++; }
		}
		if ($captures > 30 || self::evaluate(self::compiled($pattern), '', $unused) < 0) {
			throw new InvalidArgumentException('Invalid or excessively complex receipt regular expression');
		}
		return $captures;
	}
}
