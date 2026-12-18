#!/usr/bin/env php
<?php
/* Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
 * SPDX-License-Identifier: GPL-3.0-or-later
 * Installed native translator only; no bootstrap, credentials or database.
 */
define('DOL_DOCUMENT_ROOT', getenv('KREABANK_DOLIBARR_ROOT') ?: dirname(__DIR__,3));
define('DOL_URL_ROOT','');
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/translate.class.php';
require_once __DIR__.'/../lib/kreabank_automation_rules.lib.php';
$conf=(object)array('global'=>new stdClass(),'file'=>(object)array('dol_document_root'=>array('main'=>DOL_DOCUMENT_ROOT)));
$checks=0;
foreach(array('en_US','pt_PT') as $locale) {
 $langs=new Translate(DOL_DOCUMENT_ROOT,$conf);$langs->defaultlang=$locale;$langs->dir=array(dirname(__DIR__),DOL_DOCUMENT_ROOT);
 foreach(array('main','banks','kreabank') as $file)$langs->load($file,2,0,$locale,1);
 $name='Ação — <script>unsafe()</script> &amp; "quoted"';
 foreach(array('', '0012345678/007') as $identity) {
  $html=kreabankReceiptRuleTestResult(array('rule_name'=>$name,'identity'=>$identity),$langs);
  $plain=html_entity_decode($html,ENT_QUOTES|ENT_HTML5,'UTF-8');
  $expected=$langs->transnoentities('KreaBankReceiptTestMatch',$name,$identity ?: $langs->transnoentities('KreaBankReceiptProviderRequired'));
  if($plain!==$expected || strpos($html,'<script>')!==false || strpos($html,'&amp;eacute;')!==false || strpos($html,'&amp;mdash;')!==false)throw new RuntimeException('Native rule test result encoding failed in '.$locale);
  $checks++;
 }
 $langs->tab_translate['Enabled']='Validated';
 function_exists('GETPOST') || throw new RuntimeException('Native request helper unavailable');
 $html=kreabankReceiptRulesEditor(KreaBankAutomaticReceiptRules::templates(),$langs);
 if(strpos($html,'Validated')!==false || strpos($html,$langs->trans('KreaBankReceiptRuleEnabled'))===false)throw new RuntimeException('Rule status depends on native document translation');
 $checks++;
}
echo 'OK: '.$checks." native automatic-rule translation/escaping checks\n";
