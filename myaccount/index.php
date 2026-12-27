<?php
/* Copyright (C) 2007-2020	Laurent Destailleur	<eldy@users.sourceforge.net>
 * Copyright (C) 2008-2012	Regis Houssin		<regis.houssin@capnetworks.com>
 * Copyright (C) 2008-2011	Juanjo Menent		<jmenent@2byte.es>
 * Copyright (C) 2014       Teddy Andreotti    	<125155@supinfo.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 *
 * You can add &admin=1 as parameter to get more features
 */

if (! defined('NOIPCHECK')) {		// Do not check IP defined into conf $dolibarr_main_restrict_ip
	define('NOIPCHECK', '1');
}
if (! defined('NOREQUIREMENU')) {	// If there is no need to load and show top and left menu
	define('NOREQUIREMENU', '1');
}
if (! defined("MAIN_LANG_DEFAULT") && empty($_GET['lang'])) {
	define('MAIN_LANG_DEFAULT', 'auto');
}
if (! defined("MAIN_AUTHENTICATION_MODE")) {
	define('MAIN_AUTHENTICATION_MODE', 'sellyoursaas');
}
if (! defined("MAIN_AUTHENTICATION_POST_METHOD")) {
	define('MAIN_AUTHENTICATION_POST_METHOD', '0');
}
if (! defined('NOBROWSERNOTIF')) {
	define('NOBROWSERNOTIF', '1');
}

// Special case for action=undeployconfirmed
if (isset($_GET['action']) && $_GET['action'] == 'undeployconfirmed' && isset($_GET['hash'])) {
	// We are in a case of deletion from a public link protected by a hash value. We can downgrade protection MAIN_SECURITY_CSRF_WITH_TOKEN to 2 instead of 3.
	define('MAIN_SECURITY_CSRF_WITH_TOKEN', '2');	// If we keep 3 or unset (=3 by default with v24+), we have a CSRF error when we click on the link in the email to confirm undeploy. Security is guaranteed by the hash.
}

define('SYSLOG_FILE_ADDIP', 1);
define('SYSLOG_FILE_ADDSUFFIX', 'myaccountindex');


// Load Dolibarr environment
include './mainmyaccount.inc.php';

// SERVER_NAME here is myaccount.mydomain.com (we can exploit only the part mydomain.com)
$tmpdomain = preg_replace('/^https?:\/\//i', '', $_SERVER["SERVER_NAME"]); // Remove http(s)://
$tmpdomain = preg_replace('/\/.*$/i', '', $tmpdomain); // Remove part after domain
$tmpdomain = preg_replace('/^.*\.([^\.]+)\.([^\.]+)$/', '\1.\2', $tmpdomain); // Remove part 'www.abc.' before 'mydomain.com'

// Code to set cookie for first utm_source
// Must be before the main that make a redirect on login if not logged
if (!empty($_GET["utm_source"]) || !empty($_GET["origin"]) || !empty($_GET["partner"])) {
	$cookiename = "utm_source_cookie";
	$cookievalue = empty($_GET["utm_source"]) ? (empty($_GET["origin"]) ? 'partner'.$_GET["partner"] : $_GET["origin"]) : $_GET["utm_source"];
	if (empty($_COOKIE[$cookiename]) && $tmpdomain) {
		$domain = $tmpdomain;
		$cookievalue .= '-'.date("Ymd-His").'-myaccount';
		setcookie($cookiename, empty($cookievalue) ? '' : $cookievalue, empty($cookievalue) ? 0 : (time() + (86400 * 90)), '/', $domain, false, true); // keep cookie 90 days and add tag httponly
	}
}

// Load Dolibarr environment
$res=0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (! $res && ! empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res=@include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
if (! $res && ! empty($_SERVER["DOCUMENT_ROOT"])) {
	$res=@include $_SERVER["DOCUMENT_ROOT"]."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp=empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];$tmp2=realpath(__FILE__); $i=strlen($tmp)-1; $j=strlen($tmp2)-1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i]==$tmp2[$j]) {
	$i--;
	$j--;
}
if (! $res && $i > 0 && file_exists(substr($tmp, 0, ($i+1))."/main.inc.php")) {
	$res=@include substr($tmp, 0, ($i+1))."/main.inc.php";
}
if (! $res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i+1)))."/main.inc.php")) {
	$res=include dirname(substr($tmp, 0, ($i+1)))."/main.inc.php";
}
// Try main.inc.php using relative path
if (! $res && file_exists("../../main.inc.php")) {
	$res=@include "../../main.inc.php";
}
if (! $res && file_exists("../../../main.inc.php")) {
	$res=@include "../../../main.inc.php";
}
if (! $res) {
	die("Include of main fails. Try to create a link from mydolibarr/htdocs/main.inc.php to .../sellyoursaas/myaccount/main.inc.php");
}
/**
 * @var Conf		$conf
 * @var DoliDB		$db
 * @var	Translate 	$langs
 * @var Societe		$mysoc
 * @var User 		$user
 */
require_once DOL_DOCUMENT_ROOT.'/core/lib/date.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formother.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formcompany.class.php';
require_once DOL_DOCUMENT_ROOT.'/compta/facture/class/facture.class.php';
require_once DOL_DOCUMENT_ROOT.'/compta/facture/class/facture-rec.class.php';
require_once DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.facture.class.php';
require_once DOL_DOCUMENT_ROOT.'/contrat/class/contrat.class.php';
require_once DOL_DOCUMENT_ROOT.'/categories/class/categorie.class.php';
require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/CMailFile.class.php';
require_once DOL_DOCUMENT_ROOT.'/ticket/class/ticket.class.php';
//require_once DOL_DOCUMENT_ROOT.'/website/class/website.class.php';
require_once DOL_DOCUMENT_ROOT.'/societe/class/societeaccount.class.php';
require_once DOL_DOCUMENT_ROOT.'/societe/class/companybankaccount.class.php';
require_once DOL_DOCUMENT_ROOT.'/societe/class/companypaymentmode.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/geturl.lib.php';
require_once DOL_DOCUMENT_ROOT.'/stripe/class/stripe.class.php';
dol_include_once('/sellyoursaas/class/packages.class.php');
dol_include_once('/sellyoursaas/class/deploymentserver.class.php');
dol_include_once('/sellyoursaas/lib/sellyoursaas.lib.php');
dol_include_once('/sellyoursaas/class/sellyoursaasutils.class.php');


$welcomecid = GETPOST('welcomecid', 'int');
$mode = GETPOST('mode', 'aZ09');

$action = GETPOST('action', 'aZ09');
$cancel = GETPOST('cancel', 'alphanohtml');
$backtourl = GETPOST('backtourl', 'alpha');
if (empty($mode) && empty($welcomecid)) {
	$mode='dashboard';
}

//$langs=new Translate('', $conf);
//$langs->setDefaultLang(GETPOST('lang', 'aZ09') ? GETPOST('lang', 'aZ09') : 'auto');
$langs->loadLangs(array("main","companies","bills","sellyoursaas@sellyoursaas","other","products","errors",'mails','paypal','paybox','stripe','withdrawals','other','admin','website'));

if ($langs->defaultlang == 'en_US') {
	$langsen = $langs;
} else {
	$langsen=new Translate('', $conf);
	$langsen->setDefaultLang('en_US');
	$langsen->loadLangs(array("main","companies","bills","sellyoursaas@sellyoursaas","other","errors",'mails','paypal','paybox','stripe','withdrawals','other','admin','website'));
}

$langscompany=new Translate('', $conf);
$langscompany->setDefaultLang($mysoc->default_lang == 'auto' ? getLanguageCodeFromCountryCode($mysoc->country_code) : $mysoc->default_lang);
$langscompany->loadLangs(array("main","companies","bills","sellyoursaas@sellyoursaas","other","errors",'mails','paypal','paybox','stripe','withdrawals','other','admin','website'));


$mythirdpartyaccount = new Societe($db);

$service=GETPOST('service', 'int');
$firstrecord=GETPOST('firstrecord', 'int');
$lastrecord=GETPOST('lastrecord', 'int');
$search_instance_name=GETPOST('search_instance_name', 'alphanohtml');
$search_customer_name=GETPOST('search_customer_name', 'alphanohtml');
$search_module_name=GETPOST('search_module_name', 'alphanohtml');
$reasonundeploy=GETPOST('reasonundeploy', 'alpha');
$commentundeploy=GETPOST('commentundeploy', 'alpha');

// Var used to create a new BAN for SEPA payments
$bankname = GETPOST('bankname', 'alphanohtml');
$iban = GETPOST('iban', 'alphanohtml');
$bic = GETPOST('bic', 'alphanohtml');


$MAXINSTANCEVIGNETTE = 4;
$MAXMONTHFORTRIAL = 4;

// Load variable for pagination
$limit = GETPOST('limit', 'int') ? GETPOST('limit', 'int') : ($mode == 'instance' ? $MAXINSTANCEVIGNETTE : 20);
$sortfield = GETPOST('sortfield', 'aZ09comma');
$sortorder = GETPOST('sortorder', 'aZ09');
$page = GETPOSTISSET('pageplusone') ? (GETPOST('pageplusone') - 1) : GETPOST("page", 'int');
if (empty($page) || $page == -1) {
	$page = 0;
}     // If $page is not defined, or '' or -1
$offset = $limit * $page;
$pageprev = $page - 1;
$pagenext = $page + 1;
//if (! $sortfield) $sortfield="p.date_fin";
//if (! $sortorder) $sortorder="DESC";

$propertykey = GETPOST('propertykey', 'int');
$firstrecord = GETPOSTISSET('firstrecord') ? GETPOST('firstrecord', 'int') : ($page * $limit) + 1;
$lastrecord = GETPOSTISSET('lastrecord') ? GETPOST('lastrecord', 'int') : (($page+1)*$limit);
if ($firstrecord < 1) {
	$firstrecord=1;
}
if (GETPOSTISSET('reset')) {
	$search_instance_name = '';
	$search_customer_name = '';
	$search_module_name = '';
}
$fromsocid=GETPOST('fromsocid', 'int');

// Id of connected thirdparty
// The id of the thirdparty must come from the session only, never from the URL (avoid IDOR).
$socid = empty($_SESSION['dol_loginsellyoursaas']) ? 0 : (int) $_SESSION['dol_loginsellyoursaas'];
$idforfetch = $socid;
if ($fromsocid > 0 && $fromsocid != $socid && $socid > 0) {
	// fromsocid is accepted only if it is the thirdparty in session or a customer of the thirdparty in session (reseller)
	$sqlcheck = "SELECT rowid FROM ".MAIN_DB_PREFIX."societe WHERE rowid = ".((int) $fromsocid)." AND parent = ".((int) $socid);
	$resqlcheck = $db->query($sqlcheck);
	if ($resqlcheck && $db->num_rows($resqlcheck) > 0) {
		$idforfetch = $fromsocid;
	} else {
		dol_syslog("ErrorInvalidFromSocidSurelyAHackAttempt fromsocid=".$fromsocid." is not allowed for thirdparty in session id=".$socid, LOG_WARNING);
	}
} elseif ($fromsocid > 0) {
	$idforfetch = $fromsocid == $socid ? $socid : 0;
}
if ($idforfetch > 0) {
	$result = $mythirdpartyaccount->fetch($idforfetch);					// fromid set if creation from reseller dashboard else we use socid
	if ($result <= 0) {
		dol_print_error($db, "Failed to load thirdparty for id=".($idforfetch));
		exit;
	}
}

if ($idforfetch <= 0 || empty($mythirdpartyaccount->status)) {
	$sellyoursaasemail = getDolGlobalString('SELLYOURSAAS_MAIN_EMAIL');
	if (! empty($mythirdpartyaccount->array_options['options_domain_registration_page'])
		&& $mythirdpartyaccount->array_options['options_domain_registration_page'] != getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME')) {
		$newnamekey = 'SELLYOURSAAS_MAIN_EMAIL_FORDOMAIN-'.$mythirdpartyaccount->array_options['options_domain_registration_page'];
		if (getDolGlobalString($newnamekey)) {
			$sellyoursaasemail = getDolGlobalString($newnamekey);
		}
	}

	$_SESSION=array();
	$_SESSION['dol_loginmesg'] = $langs->trans("SorryAccountDeleted", $sellyoursaasemail);
	//header("Location: index.php?username=".urlencode(GETPOST('username','alpha')));
	header("Location: index.php?usernamebis=".urlencode(GETPOST('username', 'alpha')));
	exit;
}

$langcode = 'en';
if ($langs->getDefaultLang(1) == 'es') {
	$langcode = 'es';
}
if ($langs->getDefaultLang(1) == 'fr') {
	$langcode = 'fr';
}

$urlportal= getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME');
if (! empty($mythirdpartyaccount->array_options['options_domain_registration_page'])
	&& $mythirdpartyaccount->array_options['options_domain_registration_page'] != getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME')) {
	$newnamekey = 'SELLYOURSAAS_MAIN_DOMAIN_NAME-'.$mythirdpartyaccount->array_options['options_domain_registration_page'];
	if (getDolGlobalString($newnamekey)) {
		$urlportal = getDolGlobalString($newnamekey);
	}
}

$urlfaq = '';
if (!getDolGlobalString('SELLYOURSAAS_MAIN_FAQ_URL')) {
	if (preg_match('/dolicloud\.com/', getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME'))) {
		$urlfaq='https://www.' . getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME').'/'.$langcode.'/faq';
	} else {
		$urlfaq='https://www.' . getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME').'/faq-'.$langcode.'.php';
		if (! empty($mythirdpartyaccount->array_options['options_domain_registration_page'])
			&& $mythirdpartyaccount->array_options['options_domain_registration_page'] != getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME')) {
			$newnamekey = 'SELLYOURSAAS_MAIN_FAQ_URL-'.$mythirdpartyaccount->array_options['options_domain_registration_page'];
			if (getDolGlobalString($newnamekey)) {
				$urlfaq = getDolGlobalString($newnamekey);
			} else {
				$urlfaq = 'https://www.'.$mythirdpartyaccount->array_options['options_domain_registration_page'].'/faq-'.$langcode.'.php';
			}
		}
	}
} else {
	$urlfaq = getDolGlobalString('SELLYOURSAAS_MAIN_FAQ_URL');
}

$urlstatus = getDolGlobalString('SELLYOURSAAS_STATUS_URL');
if (! empty($mythirdpartyaccount->array_options['options_domain_registration_page'])
	&& $mythirdpartyaccount->array_options['options_domain_registration_page'] != getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME')) {
	$newnamekey = 'SELLYOURSAAS_STATUS_URL_FORDOMAIN-'.$mythirdpartyaccount->array_options['options_domain_registration_page'];
	if (getDolGlobalString($newnamekey)) {
		$urlstatus = getDolGlobalString($newnamekey);
	}
}

$now =dol_now();
$tmp=dol_getdate($now);
$nowmonth = $tmp['mon'];
$nowyear = $tmp['year'];

require_once DOL_DOCUMENT_ROOT.'/contrat/class/contrat.class.php';
$documentstatic=new Contrat($db);
$documentstaticline=new ContratLigne($db);

$listofcontractid = array();
$listofcontractidopen = array();
$sql = 'SELECT c.rowid as rowid, ce.deployment_status';
$sql .= ' FROM '.MAIN_DB_PREFIX.'contrat as c';
$sql .= ' LEFT JOIN '.MAIN_DB_PREFIX.'contrat_extrafields as ce ON ce.fk_object = c.rowid,';
//$sql .= ' '.MAIN_DB_PREFIX.'contratdet as d,';
$sql .= ' '.MAIN_DB_PREFIX.'societe as s';
$sql .= ' WHERE c.fk_soc = s.rowid AND s.rowid = '.((int) $mythirdpartyaccount->id);
//$sql .= ' AND d.fk_contrat = c.rowid';
$sql .= ' AND c.entity = '.((int) $conf->entity);
$sql .= " AND ce.deployment_status IN ('processing', 'done', 'undeployed')";
$resql=$db->query($sql);
if ($resql) {
	$num_rows = $db->num_rows($resql);
	$i = 0;
	while ($i < $num_rows) {
		$obj = $db->fetch_object($resql);
		if ($obj) {
			$contract=new Contrat($db);
			$contract->fetch($obj->rowid);					// This load also lines
			$listofcontractid[$obj->rowid] = $contract;
			if (in_array($obj->deployment_status, array('processing', 'done'))) {
				$listofcontractidopen[$obj->rowid] = $contract;
			}
		}
		$i++;
	}
} else {
	dol_print_error($db);
}

// Define if the thirdparty is a reseller
$mythirdpartyaccount->isareseller = 0;		// @deprecated Use $mythirdpartyaccount->context['isareseller']
$mythirdpartyaccount->context['isareseller'] = 0;
if (getDolGlobalInt('SELLYOURSAAS_DEFAULT_RESELLER_CATEG') > 0) {
	$categorie=new Categorie($db);
	$categorie->fetch(getDolGlobalString('SELLYOURSAAS_DEFAULT_RESELLER_CATEG'));
	if ($categorie->containsObject('supplier', $mythirdpartyaccount->id) > 0) {
		$mythirdpartyaccount->isareseller = 1;
		$mythirdpartyaccount->context['isareseller'] = 1;
	}
}

// Define if the thirdparty is a module provider
$mythirdpartyaccount->context['isamoduleprovider'] = array();
if (getDolGlobalInt('SELLYOURSAAS_ALLOW_MODULE_PROVIDER_PROGRAM') > 0) {
	$sql = "SELECT p.rowid FROM ".MAIN_DB_PREFIX."product as p";
	$sql.= " JOIN ".MAIN_DB_PREFIX."product_fournisseur_price as pfp";
	$sql.= " ON pfp.fk_product = p.rowid";
	$sql.= " WHERE pfp.fk_soc = ".((int) $mythirdpartyaccount->id);

	$resql=$db->query($sql);

	if ($resql) {
		$num_rows = $db->num_rows($resql);
		$i = 0;
		while ($i < $num_rows) {
			$obj = $db->fetch_object($resql);
			if ($obj) {
				$mythirdpartyaccount->context['isamoduleprovider'][$obj->rowid] = $obj->rowid;
			}
			$i++;
		}
	} else {
		dol_print_error($db);
	}
}

$nbtotalofrecords = 0;
$listofcontractidresellerall = array();
$listofcontractidreseller = array();
$listofcustomeridreseller = array();

// Load list of child instances for resellers
// TODO: This may be very slow on large resellers
if ($mythirdpartyaccount->isareseller && in_array($mode, array('dashboard', 'mycustomerbilling', 'mycustomerinstances'))) {
	dol_syslog("Thirdparty is a reseller so we load the list of all child instances/contracts");

	// Full list of ID (no loading of object)
	$sql = 'SELECT DISTINCT c.rowid, c.fk_soc';
	$sql.= ' FROM '.MAIN_DB_PREFIX.'contrat as c';
	$sql.= ' LEFT JOIN '.MAIN_DB_PREFIX.'contrat_extrafields as ce ON ce.fk_object = c.rowid,';
	$sql.= ' '.MAIN_DB_PREFIX.'contratdet as d, '.MAIN_DB_PREFIX.'societe as s';
	$sql.= " WHERE c.fk_soc = s.rowid AND s.parent = ".$mythirdpartyaccount->id;
	$sql.= " AND d.fk_contrat = c.rowid";
	$sql.= " AND c.entity = ".((int) $conf->entity);
	$sql.= " AND ce.deployment_status IN ('processing', 'done', 'undeployed')";
	if ($search_instance_name) {
		$sql.=natural_search(array('c.ref_customer'), $search_instance_name);
	}
	if ($search_customer_name) {
		$sql.=natural_search(array('s.nom','s.email'), $search_customer_name);
	}
	$resql=$db->query($sql);
	$num_rows = $db->num_rows($resql);
	$i = 0;
	while ($i < $num_rows) {
		$obj = $db->fetch_object($resql);
		$nbtotalofrecords++;
		$listofcontractidresellerall[$obj->rowid] = $obj->fk_soc;
		$listofcustomeridreseller[$obj->fk_soc] = 1;
		$i++;
	}

	// List limited
	$sql = 'SELECT c.rowid as rowid, c.fk_soc';
	$sql.= ' FROM '.MAIN_DB_PREFIX.'contrat as c';
	$sql.= ' LEFT JOIN '.MAIN_DB_PREFIX.'contrat_extrafields as ce ON ce.fk_object = c.rowid,';
	$sql.= ' '.MAIN_DB_PREFIX.'contratdet as d, '.MAIN_DB_PREFIX.'societe as s';
	$sql.= " WHERE c.fk_soc = s.rowid AND s.parent = ".$mythirdpartyaccount->id;
	$sql.= " AND d.fk_contrat = c.rowid";
	$sql.= " AND c.entity = ".$conf->entity;
	$sql.= " AND ce.deployment_status IN ('processing', 'done', 'undeployed')";
	if ($search_instance_name) {
		$sql.=" AND c.ref_customer REGEXP '^[^\.]*".$db->escape($search_instance_name)."'";
	}
	if ($search_customer_name) {
		$sql.=natural_search(array('s.nom','s.email'), $search_customer_name);
	}

	if (empty($lastrecord) || $lastrecord > $nbtotalofrecords) {
		$lastrecord = $nbtotalofrecords;
	}
	if ($lastrecord > 0) {
		// We disable this filter because we need all later to calculate the number of suspended instance from lines
		//$sql.= " LIMIT ".($firstrecord?$firstrecord:1).", ".(($lastrecord >= $firstrecord) ? ($lastrecord - $firstrecord + 1) : 5);
	}

	$resql=$db->query($sql);
	if ($resql) {
		$num_rows = $db->num_rows($resql);
		$i = 0;
		while ($i < $num_rows) {
			$obj = $db->fetch_object($resql);
			if ($obj) {
				if (empty($listofcontractidreseller[$obj->rowid])) {
					$contract=new Contrat($db);
					$contract->fetch($obj->rowid);					// This load also lines
					$listofcontractidreseller[$obj->rowid] = $contract;
				}
			}
			$i++;
		}
	} else {
		dol_print_error($db);
	}
}
//var_dump(array_keys($listofcontractidreseller));

$listofcontractidmodulesupplier = array();
// Load list of child instance for module supplier
if (!empty($mythirdpartyaccount->context['isamoduleprovider']) && in_array($mode, array('dashboard', 'mymodulecustomerinstances', 'mymodulecustomerbilling'))) {
	$sql = 'SELECT DISTINCT c.rowid';
	$sql.= ' FROM '.MAIN_DB_PREFIX.'contrat as c';
	$sql.= ' LEFT JOIN '.MAIN_DB_PREFIX.'contratdet as d ON d.fk_contrat = c.rowid';
	$sql.= ', '.MAIN_DB_PREFIX.'product as p';
	$sql.= " WHERE d.fk_product = p.rowid";
	$sql.= " AND d.fk_product IN (".$db->sanitize(implode(",", array_keys($mythirdpartyaccount->context['isamoduleprovider']))).")";
	$sql.= " AND d.statut = 4";

	if ($search_instance_name) {
		$sql.=natural_search(array('c.ref_customer'), $search_instance_name);
	}
	if ($search_module_name) {
		$sql.=natural_search(array('p.ref','p.label'), $search_module_name);
	}

	$resql=$db->query($sql);
	if ($resql) {
		$num_rows = $db->num_rows($resql);
		$i = 0;
		while ($i < $num_rows) {
			$obj = $db->fetch_object($resql);
			if ($obj) {
				if (empty($listofcontractidmodulesupplier[$obj->rowid])) {
					$contract=new Contrat($db);
					$contract->fetch($obj->rowid);					// This load also lines
					$listofcontractidmodulesupplier[$obj->rowid] = $contract;
				}
			}
			$i++;
		}
		if (empty($lastrecord) || $lastrecord > $num_rows) {
			$lastrecord = $num_rows;
		}
	} else {
		dol_print_error($db);
	}
}

// Define environment of payment modes
$servicestatusstripe = 0;
if (isModEnabled('stripe')) {
	$service = 'StripeTest';
	$servicestatusstripe = 0;
	if (getDolGlobalString('STRIPE_LIVE') /* && !GETPOST('forcesandbox', 'alpha') */ && !getDolGlobalString('SELLYOURSAAS_FORCE_STRIPE_TEST') && !sellyoursaasIsSandboxThirdparty($mythirdpartyaccount)) {
		// We use the Live account, except if the name of the thirdparty contains the reserved keyword for sandbox
		$service = 'StripeLive';
		$servicestatusstripe = 1;
	}
}
$servicestatuspaypal = 0;
if (isModEnabled('paypal')) {
	$servicestatuspaypal = 0;
	if (getDolGlobalString('PAYPAL_LIVE') /* && !GETPOST('forcesandbox', 'alpha') */ && !getDolGlobalString('SELLYOURSAAS_FORCE_PAYPAL_TEST')) {
		$servicestatuspaypal = 1;
	}
}

$initialaction = $action;



/*
 * Action
 */

if (empty($welcomecid)) {
	dol_syslog('----- index.php mode='.$mode.' action='.$action.' cancel='.$cancel, LOG_DEBUG, 1);
}

if ($cancel) {
	if ($action == 'sendbecomereseller') {
		$backtourl = 'index.php?mode=dashboard';
	}

	$action = '';
	if ($backtourl) {
		header("Location: ".$backtourl);
		exit;
	}
}

if (preg_match('/logout/', $mode)) {
	$mode = preg_replace('/logout_?/', '', $mode);

	session_destroy();
	$param='';
	if (GETPOSTISSET('username')) {
		$param.='&username='.urlencode(GETPOST('username', 'alpha'));
	}
	if (GETPOSTISSET('password')) {
		$param.='&password='.urlencode(GETPOST('password', 'password'));
	}
	if (GETPOSTISSET('login_hash')) {
		$param.='&login_hash='.urlencode(GETPOST('login_hash', 'alpha'));
	}
	if (GETPOSTISSET('action')) {
		$param.='&action='.urlencode(GETPOST('action', 'alpha'));
	}
	if (GETPOSTISSET('actionlogin')) {
		$param.='&actionlogin='.urlencode(GETPOST('actionlogin', 'alpha'));
	}
	if ($mode) {
		$param.='&mode='.urlencode($mode);
	}
	header("Location: /index.php".($param ? '?'.$param : ''));
	exit;
}

if (getDolGlobalInt("SELLYOURSAAS_RESELLER_ALLOW_CUSTOM_PRICE") && $action == 'updateforcepriceinstance') {
	$errors = 0;
	$result = 1;
	$priceproductid = GETPOST("priceproductid", "alpha");
	$price_instance = price2num(GETPOST("field_price_".$mythirdpartyaccount->id."_".$priceproductid));
	$price_instance_per_user = price2num(GETPOST("field_priceuser_".$mythirdpartyaccount->id."_".$priceproductid));

	$min_instance_price_reduction = getDolGlobalInt("SELLYOURSAAS_RESELLER_MIN_INSTANCE_PRICE_REDUCTION", 0) / 100;

	if (!$errors) {
		$product = new Product($db);
		$tmpprodchild = new Product($db);

		$res = $product->fetch($priceproductid);
		if ($res <= 0) {
			setEventMessages($langs->trans("ProductNotFound"), null, 'errors');
			$errors++;
		}

		if (!$errors) {
			$priceinstance['user'] = null;
			$priceinstance['options']["total"] = 0;
			$priceinstance['fix'] = (float) price2num($product->price);
			$product->sousprods = array();
			$product->get_sousproduits_arbo();
			$tmparraysousproduct = $product->get_arbo_each_prod();
			if (count($tmparraysousproduct) > 0) {
				foreach ($tmparraysousproduct as $key => $value) {
					$tmpprodchild->fetch($value['id']);
					$prodchildprice = (float) price2num($tmpprodchild->price);
					if (preg_match('/user/i', $tmpprodchild->ref) || preg_match('/user/i', $tmpprodchild->array_options['options_resource_label'])) {
						if (!empty($priceinstance['user'])) {
							$priceinstance['user'].= $prodchildprice;
						} else {
							$priceinstance['user'] = $prodchildprice;
						}
					} elseif ($tmpprodchild->array_options['options_app_or_option'] == 'system') {
						// Don't add system services to global price, these are options with calculated quantitie
					} else {
						if ($tmpprodchild->array_options['options_app_or_option'] == 'option') {
							$priceinstance['options']["lines"][$tmpprodchild->id]["posted"] = (float) price2num(GETPOST("field_price_option_".$tmpprodchild->id."_".$mythirdpartyaccount->id."_".$priceproductid));
							$priceinstance['options']["lines"][$tmpprodchild->id]["base"] = $prodchildprice;
							$priceinstance['options']["total"] += $prodchildprice;
						}
						$priceinstance['fix'] += $prodchildprice;
					}
				}
			}
			if ($price_instance === "") {
				setEventMessages($langs->trans("FixPriceMustBeNumeric"), null, 'errors');
				$errors++;
			} else {
				$price_instance = (float) $price_instance;
			}

			if (isset($priceinstance['user'])) {
				if ($price_instance_per_user === "") {
					setEventMessages($langs->trans("PricePerUsersMustBeNumeric"), null, 'errors');
					$errors++;
				} else {
					$price_instance_per_user = (float) $price_instance_per_user;
				}
			}

			if (!$errors) {
				$minfixprice = $priceinstance['fix'] - $priceinstance['options']["total"] - $min_instance_price_reduction * $priceinstance['fix'];
				if (!empty($priceinstance['user'])) {
					$minuserprice = $priceinstance['user'] - $min_instance_price_reduction * $priceinstance['user'];
				}
				if ($price_instance < $minfixprice) {
					setEventMessages($langs->trans("FixPriceMustBeMoreThenMinFixPrice", $minfixprice, $langs->getCurrencySymbol($conf->currency)), null, 'errors');
					$errors++;
				}
				if (isset($priceinstance['user']) && $price_instance_per_user < $minuserprice) {
					setEventMessages($langs->trans("PricePerUsersMustBeMoreThenMinUserPrice", $minuserprice, $langs->getCurrencySymbol($conf->currency)), null, 'errors');
					$errors++;
				}
				if (!$errors) {
					require_once DOL_DOCUMENT_ROOT."/core/lib/admin.lib.php";

					$price_instance = price($price_instance);
					$result = dolibarr_set_const($db, "SELLYOURSAAS_RESELLER_FIX_PRICE_".$mythirdpartyaccount->id."_".$priceproductid, price2num($price_instance), 'chaine', 0, '', $conf->entity);
					if ($result > 0 && isset($priceinstance['user'])) {
						$price_instance_per_user = price($price_instance_per_user);
						$result = dolibarr_set_const($db, "SELLYOURSAAS_RESELLER_PRICE_PER_USER_".$mythirdpartyaccount->id."_".$priceproductid, price2num($price_instance_per_user), 'chaine', 0, '', $conf->entity);
					}
					if (isset($priceinstance['options']["lines"])) {
						$cptoptions = 1;
						foreach ($priceinstance['options']["lines"] as $key => $value) {
							$minoptionprice = $value["base"] - $min_instance_price_reduction * $value["base"];
							if ($value["posted"] < $minoptionprice) {
								setEventMessages($langs->trans("PriceOptionMustBeMoreThenMinOptionPrice", $cptoptions, $minoptionprice, $langs->getCurrencySymbol($conf->currency)), null, 'errors');
								$errors++;
							}
							if (!$errors) {
								$result = dolibarr_set_const($db, "SELLYOURSAAS_RESELLER_PRICE_OPTION_".$key."_".$mythirdpartyaccount->id."_".$priceproductid, price2num($value["posted"]), 'chaine', 0, '', $conf->entity);
								if ($result <= 0) {
									break;
								}
							}
							$cptoptions ++;
						}
					}
				}
			}
		}
	}

	if ($result <= 0 || $errors) {
		$action = "editproperty";
		$propertykey = $priceproductid;
	} else {
		setEventMessages($langs->trans("PricesSuccessfullyUpdated"), null);
	}
}

if (getDolGlobalInt("SELLYOURSAAS_RESELLER_ALLOW_CUSTOM_PRICE") && $action == 'resetpropertyconfirm') {
	if (!empty($propertykey) && !empty($mythirdpartyaccount->id)) {
		require_once DOL_DOCUMENT_ROOT."/core/lib/admin.lib.php";
		$result = dolibarr_del_const($db, "SELLYOURSAAS_RESELLER_FIX_PRICE_".$mythirdpartyaccount->id."_".$propertykey, $conf->entity);
		if ($result > 0) {
			$result = dolibarr_del_const($db, "SELLYOURSAAS_RESELLER_PRICE_PER_USER_".$mythirdpartyaccount->id."_".$propertykey, $conf->entity);
		}
		$product = new Product($db);
		$tmpprodchild = new Product($db);

		$result = $product->fetch($propertykey);
		if ($result <= 0) {
			setEventMessages($langs->trans("ProductNotFound"), null, 'errors');
			$errors++;
		}
		$product->sousprods = array();
		$product->get_sousproduits_arbo();
		$tmparraysousproduct = $product->get_arbo_each_prod();
		if (count($tmparraysousproduct) > 0) {
			foreach ($tmparraysousproduct as $key => $value) {
				$tmpprodchild->fetch($value["id"]);	// To load the product
				if (preg_match('/user/i', $tmpprodchild->ref) || preg_match('/user/i', $tmpprodchild->array_options['options_resource_label'])) {
					// Already deleted
				} else {
					$result = dolibarr_del_const($db, "SELLYOURSAAS_RESELLER_PRICE_OPTION_".$value["id"]."_".$mythirdpartyaccount->id."_".$propertykey, $conf->entity);
				}
				if ($result <= 0) {
					break;
				}
			}
		}
		if ($result > 0) {
			setEventMessages($langs->trans("PricesSuccessfullyCleared"), null);
		} else {
			setEventMessages($langs->trans("ErrorClearingPrice"), null, "errors");
		}
	} else {
		setEventMessages($langs->trans("ErrorClearingPrice"), null, "errors");
	}
}

if ($action == 'updateurl') {	// update URL from the tab "Domain"
	$sellyoursaasemail = getDolGlobalString('SELLYOURSAAS_MAIN_EMAIL');

	if (! empty($mythirdpartyaccount->array_options['options_domain_registration_page'])
		&& $mythirdpartyaccount->array_options['options_domain_registration_page'] != getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME')) {
		$newnamekey = 'SELLYOURSAAS_MAIN_EMAIL_FORDOMAIN-'.$mythirdpartyaccount->array_options['options_domain_registration_page'];
		if (getDolGlobalString($newnamekey)) {
			$sellyoursaasemail = getDolGlobalString($newnamekey);
		}
	}

	// TODO
	setEventMessages($langs->trans("FeatureNotYetAvailable").'.<br>'.$langs->trans("ContactUsByEmail", $sellyoursaasemail), null, 'warnings');
} elseif ($action == 'changeplan') {
	$sellyoursaasemail = getDolGlobalString('SELLYOURSAAS_MAIN_EMAIL');
	if (! empty($mythirdpartyaccount->array_options['options_domain_registration_page'])
		&& $mythirdpartyaccount->array_options['options_domain_registration_page'] != getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME')) {
		$newnamekey = 'SELLYOURSAAS_MAIN_EMAIL_FORDOMAIN-'.$mythirdpartyaccount->array_options['options_domain_registration_page'];
		if (getDolGlobalString($newnamekey)) {
			$sellyoursaasemail = getDolGlobalString($newnamekey);
		}
	}

	// TODO
	setEventMessages($langs->trans("FeatureNotYetAvailable").'.<br>'.$langs->trans("ContactUsByEmail", $sellyoursaasemail), null, 'warnings');
	$action = '';
} elseif ($action == 'validatefreemode') {
	$sellyoursaasemail = getDolGlobalString('SELLYOURSAAS_MAIN_EMAIL');
	if ($mythirdpartyaccount->array_options['options_checkboxnonprofitorga'] == 'nonprofit'
		|| getDolGlobalInt("SELLYOURSAAS_ENABLE_FREE_PAYMENT_MODE")) {
		// Make renewals on contracts of customer
		dol_syslog("--- Make renewals on contracts for thirdparty id=".$mythirdpartyaccount->id, LOG_DEBUG, 0);

		$sellyoursaasutils = new SellYourSaasUtils($db);

		$db->begin();

		$result = $sellyoursaasutils->doRenewalContracts($mythirdpartyaccount->id);		// A refresh is also done if renewal is done
		if ($result != 0) {
			$error++;
			setEventMessages($sellyoursaasutils->error, $sellyoursaasutils->errors, 'errors');
			dol_syslog("Failed to make renewal of contract ".$sellyoursaasutils->error, LOG_ERR);
		}

		// Create a recurring invoice (+real invoice + contract renewal) if there is no recurring invoice yet
		if (! $error) {
			$result = $contract->fetch(GETPOST('contractid', 'int'));
			if ($result > 0 && $contract->socid != $mythirdpartyaccount->id) {
				dol_syslog("ErrorInvalidInstanceSurelyAHackAttempt validatefreemode on contract id=".$contract->id." refused for thirdparty id=".$mythirdpartyaccount->id, LOG_WARNING);
				$result = 0;
			}
			if ($result > 0) {
				$savlistofcontractid = $listofcontractid;

				// Set a list of contract id but with the contract validated only to call the action_create_recinvoice_after_payment_creation
				$listofcontractid = array();
				$listofcontractid[] = $contract;
				$backurl = $_SERVER['PHP_SELF']."?mode=instances#contractid".$contract->id;

				// Create a recurring invoice
				// Conf $conf must be defined
				// string $action must be defined
				// $listofcontractid must be defined

				include dol_buildpath('/sellyoursaas/myaccount/tpl/action_create_recinvoice_after_payment_creation.tpl.php');
			}
		}
	}
} elseif ($action == 'send' && !GETPOST('addfile') && !GETPOST('removedfile')) {
	// Send support ticket
	$error = 0;

	$emailfrom = getDolGlobalString('SELLYOURSAAS_NOREPLY_EMAIL');	// The email that is allowed to send technical emails.
	//$emailfrom = getDolGlobalString('SELLYOURSAAS_MAIN_EMAIL');

	if (! empty($mythirdpartyaccount->array_options['options_domain_registration_page'])
		&& $mythirdpartyaccount->array_options['options_domain_registration_page'] != getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME')) {
		$newnamekey = 'SELLYOURSAAS_NOREPLY_EMAIL_FORDOMAIN-'.$mythirdpartyaccount->array_options['options_domain_registration_page'];
		if (getDolGlobalString($newnamekey)) {
			$sellyoursaasemail = getDolGlobalString($newnamekey);
		}
	}
	//dol_syslog($cmailfile->subject);exit;

	$emailto = GETPOST('to', 'alphanohtml');
	$replyto = GETPOST('from', 'alphanohtml');		// The email of customers to have into the Reply-To of the support email we will receive.
	$topic = GETPOST('subject', 'alphanohtml');
	$content = GETPOST('content', 'restricthtml');
	$groupticket=GETPOST('ticketcategory', 'aZ09');
	$ipaddress = getUserRemoteIP();

	if (empty($replyto)) {
		$error++;
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("MailFrom")), null, 'errors');
	}
	if (empty($topic)) {
		$error++;
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("MailTopic")), null, 'errors');
	}
	if (GETPOSTISSET('ticketcategory') && !GETPOST('ticketcategory', 'aZ09')) {
		$error++;
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("GroupOfTicket")), null, 'errors');
	}
	if (empty($content)) {
		$error++;
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("Description")), null, 'errors');
	}

	if (!$error) {
		$channel = GETPOST('supportchannel', 'alphanohtml');
		$tmparray = explode('_', $channel, 2);
		$priority = 'low';
		if (!empty($tmparray[1])) {
			$priority = $tmparray[0];
			$contractid = $tmparray[1];
		}
		$tmpcontract = null;
		if ($contractid > 0) {
			$tmpcontract = $listofcontractid[$contractid];
		}

		// Set $topic + check thirdparty validity
		if (is_object($tmpcontract)) {
			$topic = '[Ticket '.getDolGlobalString('SELLYOURSAAS_NAME', getDolGlobalString('MAIN_INFO_SOCIETE_NOM')).' - '.$tmpcontract->ref_customer.'] '.$topic;

			$tmpcontract->fetch_thirdparty();	// Note: It should match $mythirdpartyaccount
			if (!is_object($tmpcontract->thirdparty) || $tmpcontract->thirdparty->id != $mythirdpartyaccount->id) {
				// Error, we try to post a ticket using a contract id of another thirdparty
				$action = 'presend';
				$error++;
			}
		} else {
			$topic = '[Ticket '.getDolGlobalString('SELLYOURSAAS_NAME', getDolGlobalString('MAIN_INFO_SOCIETE_NOM')).' - '.$mythirdpartyaccount->name.'] '.$topic;
		}

		// Complete the $content
		$content = dol_concatdesc($content, "<br><br>\n\n");

		// Now we are sure that $content is HTML content.
		if (!empty($mythirdpartyaccount->default_lang)) {
			$content .= '<div lang="'.$mythirdpartyaccount->default_lang.'" class="cartouche">'."\n";
		} else {
			$content .= '<div class="cartouche">'."\n";
		}
		$content .= 'Date: '.dol_print_date($now, 'dayhour')."<br>\n";
		if ($groupticket) {
			$content .= 'Group: '.dol_escape_htmltag($groupticket)."<br>\n";
		}
		$content .= 'Priority: '.$priority."<br>\n";
		if (is_object($tmpcontract)) {
			$content .= 'Instance: <a href="https://'.$tmpcontract->ref_customer.'">'.$tmpcontract->ref_customer."</a><br>\n";
			//$content .= 'Ref contract: <a href="xxx/contrat/card.php?id='.$tmpcontract->ref.">".$tmpcontract->ref."</a><br>\n"; 	// No link to backoffice as the mail is used with answer to.
			$content .= 'Ref contract: '.$tmpcontract->ref."<br>\n";
			$instancemodestatus  = "Trial";
			$modeinstance = sellyoursaasGetModeStatusInstance($tmpcontract, $mythirdpartyaccount);
			if ($modeinstance > 0) {
				if ($modeinstance == 2) {
					$instancemodestatus  = "Validated";
				} else {
					$instancemodestatus  = "Confirmed";
				}
			}
			$content .= "Instance status: ".$instancemodestatus."<br>\n";
		} else {
			$content .= "Instance: None<br>\n";
			$content .= "Ref contract: None<br>\n";
			$content .= "Instance status: None<br>\n";
		}

		// Sender
		$content .= 'User IP: '.$ipaddress."<br>\n";
		if (is_object($tmpcontract) && is_object($tmpcontract->thirdparty)) {
			$content .= 'Organization: '.$tmpcontract->thirdparty->name."<br>\n";
			$content .= 'Email: '.$tmpcontract->thirdparty->email."<br>\n";
			$content .= $tmpcontract->thirdparty->array_options['options_lastname'].' '.$tmpcontract->thirdparty->array_options['options_firstname']."<br>\n";
		} else {
			$content .= 'Organization: '.$mythirdpartyaccount->name."<br>\n";
			$content .= 'Email: '.$mythirdpartyaccount->email."<br>\n";
		}

		// Add the services and support of contract
		if (is_object($tmpcontract)) {
			foreach ($tmpcontract->lines as $key => $val) {
				if ($val->fk_product > 0) {
					$product = new Product($db);
					$product->fetch($val->fk_product);
					$content .= '- '.$langs->trans("Service").' '.$product->ref.' - '.$langs->trans("Qty")." ".$val->qty;
					$content.=' ('.$product->array_options['options_app_or_option'].')';
					if ($product->array_options['options_app_or_option'] == 'app') {
						$content .= ' - Support type = '.$product->array_options['options_typesupport'];
					}
				} else {
					$content .= '- Service '.dol_trunc($val->description, 32);
				}
				$content .= "<br>\n";
				;
			}
		}
		$content .= '</div>';

		$arr_file = array();
		$arr_mime = array();
		$arr_name = array();
		$tickettocreate = new Ticket($db);
		$upload_dir = $conf->sellyoursaas->dir_temp."/support_thirdparty_id_".$mythirdpartyaccount->id.'.tmp';
		$listofpaths = dol_dir_list($upload_dir, 'files', 0, '', '', 'name', SORT_ASC, 0);
		if (count($listofpaths)) {
			foreach ($listofpaths as $key => $val) {
				$arr_file[] = $listofpaths[$key]['fullname'];
				$arr_mime[] = dol_mimetype($listofpaths[$key]['name']);
				$arr_name[] = $listofpaths[$key]['name'];
			}
		}

		$trackid = 'thi'.$mythirdpartyaccount->id;
		if (is_object($tmpcontract)) {
			$trackid = 'con'.$tmpcontract->id;
		}
		if (getDolGlobalInt("SELLYOURSAAS_SUPPORT_TICKET_CREATE")) {
			$ticketpriority = strtoupper($priority);
			if (in_array($ticketpriority, array("MEDIUM"))) {
				$ticketpriority = "NORMAL";
			}
			$tickettocreate->ref = $tickettocreate->getDefaultRef();
			$tickettocreate->subject = $topic;
			$tickettocreate->message = $content;
			$tickettocreate->fk_soc = $mythirdpartyaccount->id;
			$tickettocreate->socid = $mythirdpartyaccount->id;
			$tickettocreate->origin_replyto = $replyto;
			$tickettocreate->origin_email = $replyto;
			$tickettocreate->ip = $ipaddress;
			$tickettocreate->severity_code = $ticketpriority; //To match code format in database
			$tickettocreate->category_code = $groupticket;
			$tickettocreate->type_code = "OTHER"; //TODO: Add type in Form support to add it to ticket
			if (is_object($tmpcontract)) {
				$tickettocreate->fk_contract = $tmpcontract->id;
			}
			$res = $tickettocreate->create($user);
			if ($tickettocreate->id > 0) {
				$trackid = 'tic'.$tickettocreate->id;
			}

			// Add ref of ticket into
			if ($tickettocreate->id > 0) {
				$topic = preg_replace('/^\[([^\]]+)\]/', '[\1] '.$tickettocreate->ref.' - ', $topic);
			}
		}

		// Send email
		$cmailfile = new CMailFile($topic, $emailto, $emailfrom, $content, $arr_file, $arr_mime, $arr_name, '', '', 0, 1, '', '', $trackid, '', 'standard', $replyto);

		$result = $cmailfile->sendfile();

		if ($result) {
			setEventMessages($langs->trans("TicketSent"), null, 'warnings');
			$action = '';
			if (getDolGlobalString("SELLYOURSAAS_DATADOG_ENABLED")) {
				try {
					dol_include_once('/sellyoursaas/core/includes/php-datadogstatsd/src/DogStatsd.php');

					$arrayconfig=array();
					if (getDolGlobalString("SELLYOURSAAS_DATADOG_APIKEY")) {
						$arrayconfig=array('apiKey' => getDolGlobalString("SELLYOURSAAS_DATADOG_APIKEY"), 'app_key' => getDolGlobalString("SELLYOURSAAS_DATADOG_APPKEY"));
					}

					$statsd = new DataDog\DogStatsd($arrayconfig);

					$arraytags=null;
					$statsd->increment('sellyoursaas.ticketsubmission', 1, $arraytags);
				} catch (Exception $e) {
					// Nothing done
				}
			}
			if (getDolGlobalInt("SELLYOURSAAS_SUPPORT_TICKET_CREATE")) {
				if (!empty($tickettocreate->id)) {
					$tickettocreate->email_msgid = $cmailfile->msgid;
					$tickettocreate->update($user);
				}
			}
		} else {
			setEventMessages($langs->trans("FailedToSentTicketPleaseTryLater").' '.$cmailfile->error, $cmailfile->errors, 'errors');
			$action = 'presend';
		}
	} else {
		$action = 'presend';
	}
} elseif ($action == 'sendbecomereseller') {
	$dateapplyreseller = $mythirdpartyaccount->array_options['options_date_apply_for_reseller'];
	if ($dateapplyreseller) {
		accessforbidden("A request was already sent or too many request.", 1, 1, 1);
		exit;
	}

	// Send reseller request
	$sellyoursaasname = getDolGlobalString('SELLYOURSAAS_NAME');
	$sellyoursaasnoreplyemail = getDolGlobalString('SELLYOURSAAS_NOREPLY_EMAIL');

	if (! empty($mythirdpartyaccount->array_options['options_domain_registration_page'])
		&& $mythirdpartyaccount->array_options['options_domain_registration_page'] != getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME')) {
		$newnamekey = 'SELLYOURSAAS_NAME_FORDOMAIN-'.$mythirdpartyaccount->array_options['options_domain_registration_page'];
		if (getDolGlobalString($newnamekey)) {
			$sellyoursaasname = getDolGlobalString($newnamekey);
		}
		$newnamekey = 'SELLYOURSAAS_NOREPLAY_EMAIL_FORDOMAIN-'.$mythirdpartyaccount->array_options['options_domain_registration_page'];
		if (getDolGlobalString($newnamekey)) {
			$sellyoursaasnoreplyemail = getDolGlobalString($newnamekey);
		}
	}

	// Set email to use when applying for reseller program. Use SELLYOURSAAS_RESELLER_EMAIL and if not found backfall on SELLYOURSAAS_MAIN_EMAIL.
	$emailto = getDolGlobalString('SELLYOURSAAS_RESELLER_EMAIL', getDolGlobalString('SELLYOURSAAS_MAIN_EMAIL'));
	if (! empty($mythirdpartyaccount->array_options['options_domain_registration_page'])
		&& $mythirdpartyaccount->array_options['options_domain_registration_page'] != getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME')) {
		$newnamekey = 'SELLYOURSAAS_RESELLER_EMAIL_FORDOMAIN-'.$mythirdpartyaccount->array_options['options_domain_registration_page'];
		if (getDolGlobalString($newnamekey)) {
			$emailto = getDolGlobalString($newnamekey);
		}
	}

	$emailfrom = $sellyoursaasnoreplyemail;
	$replyto = GETPOST('from', 'alpha');
	$topic = '['.$sellyoursaasname.'] - '.GETPOST('subject', 'none').' - '.$mythirdpartyaccount->name;
	$content = GETPOST('content', 'restricthtml');
	$content .= "<br><br>\n";
	$content .= 'Date: '.dol_print_date($now, 'dayhour')."<br>\n";
	$content .= 'ThirdParty ID: '.$mythirdpartyaccount->id."<br>\n";
	$content .= 'Email: '.GETPOST('from', 'alpha')."<br>\n";

	$trackid = 'thi'.$mythirdpartyaccount->id;

	$cmailfile = new CMailFile($topic, $emailto, $emailfrom, $content, array(), array(), array(), '', '', 0, 1, '', '', $trackid, '', 'standard', $replyto);
	if (!getDolGlobalInt("SELLYOURSAAS_APPLY_RESELLER_EMAIL_DISABLED")) {
		$result = $cmailfile->sendfile();
	}

	$mythirdpartyaccount->array_options['options_date_apply_for_reseller'] = dol_now();
	$mythirdpartyaccount->note_private = dol_concatdesc($mythirdpartyaccount->note_private, GETPOST('content', 'restricthtml'));
	$result = $mythirdpartyaccount->update(0, $user);

	if ($result) {
		setEventMessages($langs->trans("TicketSent"), null, 'warnings');
	} else {
		setEventMessages($langs->trans("FailedToSentTicketPleaseTryLater").' '.$cmailfile->error, $cmailfile->errors, 'errors');
	}
	header("Location: ".$_SERVER['PHP_SELF']);
	exit;
} elseif ($action == 'sendcommissionclaim') {
	if (empty($mythirdpartyaccount->isareseller)) {
		accessforbidden("Thirdparty is not a reseller.", 1, 1, 1);
		exit;
	}
	if (getDolGlobalInt('SELLYOURSAAS_PRODUCT_ID_FOR_COMMISSION') <= 0) {
		accessforbidden("Commission claim feature is disabled because the service for commission invoices is not configured.", 1, 1, 1);
		exit;
	}

	$error = 0;

	$amountclaim = price2num(GETPOST('amountclaim', 'alphanohtml'));
	$refsupplier = GETPOST('refsupplier', 'alphanohtml');
	$commentclaim = GETPOST('commentclaim', 'restricthtml');
	$minamounttoclaim = getDolGlobalInt('SELLYOURSAAS_MINAMOUNT_TO_CLAIM', 100);

	// Calculate the total of commissions earned (paid customer invoices)
	$sqlcommission = 'SELECT SUM(fe.commission * f.total_ht / 100) as total';
	$sqlcommission .= ' FROM '.MAIN_DB_PREFIX.'facture as f LEFT JOIN '.MAIN_DB_PREFIX.'facture_extrafields as fe ON fe.fk_object = f.rowid';
	$sqlcommission .= ' WHERE fe.reseller = '.((int) $mythirdpartyaccount->id);
	$sqlcommission .= ' AND f.fk_statut <> '.Facture::STATUS_DRAFT;
	$sqlcommission .= ' AND f.paye = 1';

	$totalamountcommission = 0;
	$resqlcommission = $db->query($sqlcommission);
	if ($resqlcommission) {
		$objcommission = $db->fetch_object($resqlcommission);
		if ($objcommission) {
			$totalamountcommission = price2num($objcommission->total, 'MT');
		}
	} else {
		dol_print_error($db);
		exit;
	}

	// Add commissions of the old system if found into private note
	$commoldsystem = 0;
	if (preg_match('/Commissions old system = ([a-zA-Z0-9\.\,]+)/i', $mythirdpartyaccount->note_private, $reg)) {
		$commoldsystem = price2num($reg[1]);
	}

	// Calculate the total of commissions already claimed with supplier invoices (draft included, to avoid duplicate claims)
	$sqlclaimed = 'SELECT SUM(f.total_ht) as total';
	$sqlclaimed .= ' FROM '.MAIN_DB_PREFIX.'facture_fourn as f';
	$sqlclaimed .= ' WHERE f.fk_soc = '.((int) $mythirdpartyaccount->id);

	$totalamountclaimed = 0;
	$resqlclaimed = $db->query($sqlclaimed);
	if ($resqlclaimed) {
		$objclaimed = $db->fetch_object($resqlclaimed);
		if ($objclaimed) {
			$totalamountclaimed = price2num($objclaimed->total, 'MT');
		}
	} else {
		dol_print_error($db);
		exit;
	}

	$amountavailabletoclaim = price2num($commoldsystem + $totalamountcommission - $totalamountclaimed, 'MT');

	// Only one commission claim request is allowed per quarter and none can be done while a claim is pending (supplier invoice still in draft)
	$tmpdatenow = dol_getdate(dol_now());
	$quarterstartmonth = (int) (floor(($tmpdatenow['mon'] - 1) / 3) * 3) + 1;
	$quarterstart = dol_mktime(0, 0, 0, $quarterstartmonth, 1, $tmpdatenow['year']);

	$sqlcheckclaim = 'SELECT COUNT(f.rowid) as nb';
	$sqlcheckclaim .= ' FROM '.MAIN_DB_PREFIX.'facture_fourn as f';
	$sqlcheckclaim .= ' WHERE f.fk_soc = '.((int) $mythirdpartyaccount->id);
	$sqlcheckclaim .= ' AND (f.fk_statut = '.FactureFournisseur::STATUS_DRAFT;
	$sqlcheckclaim .= " OR f.datef >= '".$db->idate($quarterstart)."')";

	$resqlcheckclaim = $db->query($sqlcheckclaim);
	if ($resqlcheckclaim) {
		$objcheckclaim = $db->fetch_object($resqlcheckclaim);
		if ($objcheckclaim && $objcheckclaim->nb > 0) {
			$error++;
			setEventMessages($langs->trans("CommissionClaimAlreadyDoneThisQuarter"), null, 'errors');
		}
	} else {
		dol_print_error($db);
		exit;
	}

	if (!is_numeric($amountclaim) || $amountclaim <= 0) {
		$error++;
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("AmountToClaim")), null, 'errors');
	} elseif ($amountclaim < $minamounttoclaim) {
		$error++;
		setEventMessages($langs->trans("ErrorCommissionClaimAmountTooLow", price($minamounttoclaim, 0, $langs, 1, -1, -1, $conf->currency)), null, 'errors');
	} elseif ($amountclaim > $amountavailabletoclaim) {
		$error++;
		setEventMessages($langs->trans("ErrorCommissionClaimAmountTooHigh", price($amountavailabletoclaim, 0, $langs, 1, -1, -1, $conf->currency)), null, 'errors');
	}

	if (!$error) {
		$db->begin();

		$supplierinvoice = new FactureFournisseur($db);
		$supplierinvoice->socid = $mythirdpartyaccount->id;
		$supplierinvoice->type = FactureFournisseur::TYPE_STANDARD;
		$supplierinvoice->date = dol_now();
		$supplierinvoice->ref_supplier = $refsupplier;
		$supplierinvoice->label = $langs->trans("RequestCommissionPayment").' - '.$mythirdpartyaccount->name;
		$supplierinvoice->cond_reglement_id = $mythirdpartyaccount->cond_reglement_id;
		$supplierinvoice->mode_reglement_id = $mythirdpartyaccount->mode_reglement_id;
		$supplierinvoice->note_private = $langs->trans("RequestCommissionPayment").' - ThirdParty ID: '.$mythirdpartyaccount->id.($commentclaim ? "\n".$commentclaim : '');
		$supplierinvoice->fk_projet = 0;

		$idinvoice = $supplierinvoice->create($user);
		if ($idinvoice > 0) {
			// Service to use for the commission line (feature enabled only if configured)
			$idproductforcommission = getDolGlobalInt('SELLYOURSAAS_PRODUCT_ID_FOR_COMMISSION');
			if ($idproductforcommission > 0) {
				include_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
				$tmpproduct = new Product($db);
				$resultproduct = $tmpproduct->fetch($idproductforcommission);
				if ($resultproduct <= 0 || $tmpproduct->type != Product::TYPE_SERVICE) {
					$idproductforcommission = 0;
					dol_syslog("SELLYOURSAAS_PRODUCT_ID_FOR_COMMISSION is set to a non existing product id or to a product that is not a service", LOG_WARNING);
				}
			}
			if ($idproductforcommission <= 0) {
				$error++;
				setEventMessages($langs->trans("ErrorCommissionClaimServiceNotConfigured"), null, 'errors');
			} else {
				// Get the default VAT rate for a supplier invoice from this reseller to us
				$tva_tx = get_default_tva($mythirdpartyaccount, $mysoc, $idproductforcommission);
				$descline = $langs->trans("RequestCommissionPayment").' - '.$mythirdpartyaccount->name;
				$resultline = $supplierinvoice->addline($descline, $amountclaim, $tva_tx, 0, 0, 1, $idproductforcommission);
				if ($resultline < 0) {
					$error++;
					setEventMessages($supplierinvoice->error, $supplierinvoice->errors, 'errors');
				}
			}
		} else {
			$error++;
			setEventMessages($langs->trans("ErrorCommissionClaimNotFound"), null, 'errors');
		}

		if (!$error) {
			$db->commit();
		} else {
			$db->rollback();
		}
	}

	if (!$error) {
		setEventMessages($langs->trans("CommissionClaimRequestCreated"), null, 'mesgs');
	}
	header("Location: ".$_SERVER['PHP_SELF']."?mode=mycustomerbilling");
	exit;
} elseif ($action == 'uploadcommissionclaimpdf') {
	if (empty($mythirdpartyaccount->isareseller)) {
		accessforbidden("Thirdparty is not a reseller.", 1, 1, 1);
		exit;
	}
	if (getDolGlobalInt('SELLYOURSAAS_PRODUCT_ID_FOR_COMMISSION') <= 0) {
		accessforbidden("Commission claim feature is disabled because the service for commission invoices is not configured.", 1, 1, 1);
		exit;
	}

	require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

	$idinvoice = GETPOSTINT('invoiceid');

	$supplierinvoice = new FactureFournisseur($db);
	$resultfetch = $supplierinvoice->fetch($idinvoice);
	if ($resultfetch <= 0 || $supplierinvoice->socid != $mythirdpartyaccount->id || $supplierinvoice->status != FactureFournisseur::STATUS_DRAFT) {
		setEventMessages($langs->trans("ErrorCommissionClaimNotPending"), null, 'errors');
	} elseif (empty($_FILES['userfile']['name']) || !preg_match('/\.pdf$/i', $_FILES['userfile']['name'])) {
		setEventMessages($langs->trans("ErrorCommissionClaimPDFRequired"), null, 'errors');
	} else {
		// Upload the PDF into the directory of the draft supplier invoice and register it into the ECM index
		$ref = dol_sanitizeFileName($supplierinvoice->ref);
		$upload_dir = getMultidirOutput($supplierinvoice).'/'.get_exdir($supplierinvoice->id, 2, 0, 0, $supplierinvoice, 'invoice_supplier').$ref;

		$resultupload = dol_add_file_process($upload_dir, 1, 1, 'userfile', '', null, '', 0, $supplierinvoice);
		if ($resultupload > 0) {
			// Validate the supplier invoice. The PDF generated by Dolibarr is not created on validation
			// (validate() of FactureFournisseur never generates the document): the uploaded PDF is the one used.
			$resultvalidate = $supplierinvoice->validate($user);
			if ($resultvalidate > 0) {
				setEventMessages($langs->trans("CommissionClaimPDFValidated"), null, 'mesgs');
				dol_syslog("PDF of commission claim supplier invoice ref=".$supplierinvoice->ref." uploaded and invoice validated for thirdparty id ".$mythirdpartyaccount->id, LOG_INFO);
			} else {
				setEventMessages($supplierinvoice->error, $supplierinvoice->errors, 'errors');
				dol_syslog("Failed to validate commission claim supplier invoice ref=".$supplierinvoice->ref.": ".$supplierinvoice->error, LOG_WARNING);
			}
		}
	}

	header("Location: ".$_SERVER['PHP_SELF']."?mode=mycustomerbilling");
	exit;
} elseif ($action == 'updatemythirdpartyaccount') {
	$error = 0;

	$orgname = GETPOST('orgName', 'alphanohtml');
	$address = GETPOST('address', 'alphanohtml');
	$town = GETPOST('town', 'alphanohtml');
	$zip = GETPOST('zip', 'alphanohtml');
	$state_id = GETPOSTINT('state_id');
	$country_code = GETPOST('country_id', 'aZ09');
	$vatassuj = (GETPOST('vatassuj', 'alphanohtml') == 'on' ? 1 : 0);
	$vatnumber = GETPOST('vatnumber', 'alphanohtml');
	$profid = GETPOST('profid', 'alphanohtml');

	if (empty($orgname)) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("NameOfCompany")), null, 'errors');
		header("Location: ".$_SERVER['PHP_SELF']."?mode=myaccount#updatemythirdpartyaccount");
		exit;
	}
	if (empty($country_code)) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("Country")), null, 'errors');
		header("Location: ".$_SERVER['PHP_SELF']."?mode=myaccount#updatemythirdpartyaccount");
		exit;
	}

	$country_id = dol_getIdFromCode($db, $country_code, 'c_country', 'code', 'rowid');

	$mythirdpartyaccount->oldcopy = dol_clone($mythirdpartyaccount, 0);

	$mythirdpartyaccount->name = $orgname;
	$mythirdpartyaccount->address = $address;
	$mythirdpartyaccount->town = $town;
	$mythirdpartyaccount->zip = $zip;
	$mythirdpartyaccount->state_id = $state_id;
	if ($country_id > 0) {
		$mythirdpartyaccount->country_id = $country_id;
		$mythirdpartyaccount->country_code = $country_code;
	}
	$mythirdpartyaccount->tva_assuj = $vatassuj;
	$mythirdpartyaccount->tva_intra = preg_replace('/\s/', '', $vatnumber);
	$mythirdpartyaccount->idprof1 = $profid;
	if (GETPOSTINT('enable_invoicing_shown') && isModEnabled('einvoicing') && !getDolGlobalString('EINVOICING_DISABLE_SYNC_DOLI_TO_AP') && $mythirdpartyaccount->country_code == 'FR') {
		$mythirdpartyaccount->array_options['options_enable_invoicing'] = (GETPOSTINT('enable_invoicing') ? 1 : 0);
	}

	if ($mythirdpartyaccount->tva_assuj && $mythirdpartyaccount->tva_intra) {
		include_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
		$vatisvalid = isValidVATID($mythirdpartyaccount);
		if (! $vatisvalid) {
			$error++;
			setEventMessages($langs->trans("ErrorBadValueForIntraVAT", $mythirdpartyaccount->tva_intra, $langs->transnoentitiesnoconv('VATIntra'), $mythirdpartyaccount->country_code, $langs->transnoentitiesnoconv('VATIsUsed')), null, 'errors');
			$mode='myaccount';
			//header("Location: ".$_SERVER['PHP_SELF']."?mode=myaccount#updatemythirdpartyaccount");
			//exit;
		}
	}

	if (! $error) {
		$db->begin();	// Start transaction

		$result = $mythirdpartyaccount->update($mythirdpartyaccount->id, $user);

		if ($result > 0) {
			$mythirdpartyaccount->country_code = $country_code;

			setEventMessages($langs->trans("RecordSaved"), null, 'mesgs');
			$db->commit();
		} else {
			$langs->load("errors");
			setEventMessages($langs->trans('ErrorFailedToSaveRecord'), null, 'errors');
			setEventMessages($mythirdpartyaccount->error, $mythirdpartyaccount->errors, 'errors');
			$db->rollback();
		}
	}
} elseif ($action == 'updatemythirdpartylogin') {
	$email = trim(GETPOST('email', 'alphanohtml'));
	$oldemail = trim(GETPOST('oldemail', 'alphanohtml'));
	$emailccinvoice = trim(GETPOST('emailccinvoice', 'alphanohtml'));
	$oldemailccinvoice = trim(GETPOST('oldemailccinvoice', 'alphanohtml'));
	$firstname = trim(dol_string_nospecial(GETPOST('firstName', 'alphanohtml'), '_', '', array('.'), 1));
	$lastname = trim(dol_string_nospecial(GETPOST('lastName', 'alphanohtml'), '_', '', array('.'), 1));
	$phone = trim(GETPOST('phone', 'alphanohtml'));
	$oldphone = trim(GETPOST('oldphone', 'alphanohtml'));

	if (empty($email)) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("Email")), null, 'errors');
		$error++;
	}
	if ($email && ! isValidEmail($email)) {
		setEventMessages($langs->trans("ErrorBadEMail", $email), null, 'errors');
		$error++;
	}
	if (strtolower($oldemail) != strtolower($email)) {		// A request to change email was done.
		// Test if email already exists
		$tmpthirdparty = new Societe($db);
		$tmpthirdparty->fetch(0, '', '', '', '', '', '', '', '', '', $email);
		if ($tmpthirdparty->id > 0) {
			$error++;
			setEventMessages($langs->trans("SorryEmailExistsforAnotherAccount", $email), null, 'errors');
		}
	}
	if (!empty($phone) && !isValidPhone($phone)) {
		setEventMessages($langs->trans("ErrorBadValueForPhone"), null, 'errors');
		$error++;
	}

	if (! $error) {
		$db->begin();	// Start transaction

		$mythirdpartyaccount->oldcopy = dol_clone($mythirdpartyaccount, 0);

		$mythirdpartyaccount->phone = $phone;
		$mythirdpartyaccount->array_options['options_firstname'] = $firstname;
		$mythirdpartyaccount->array_options['options_lastname'] = $lastname;
		$mythirdpartyaccount->array_options['options_optinmessages'] = GETPOST('optinmessages', 'aZ09') == '1' ? 1 : 0;
		$mythirdpartyaccount->array_options['options_emailccinvoice'] = $emailccinvoice;

		$mythirdpartyaccount->array_options['options_email_temp'] = $email;
		// TODO Disable this, and instead then later an email to ask confirmation
		$mythirdpartyaccount->email = $email;

		$result = $mythirdpartyaccount->update($mythirdpartyaccount->id, $user);

		if ($result > 0) {
			setEventMessages($langs->trans("RecordSaved"), null, 'mesgs');

			$db->commit();

			// TODO Send email to ask to confirm email to validate its change

			header("Location: ".$_SERVER['PHP_SELF']."?mode=myaccount#updatemythirdpartylogin");
			exit;
		} else {
			$langs->load("errors");
			setEventMessages($langs->trans('ErrorFailedToSaveRecord'), null, 'errors');
			setEventMessages($mythirdpartyaccount->error, $mythirdpartyaccount->errors, 'errors');
			$db->rollback();
		}
	}
} elseif ($action == 'updatepassword') {
	$password = dol_trunc(trim(GETPOST('password', 'password')), 128, 'right', 'UTF-8', 1);
	$password2 = dol_trunc(trim(GETPOST('password2', 'password')), 128, 'right', 'UTF-8', 1);

	if (empty($password) || empty($password2)) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("Password")), null, 'errors');
		header("Location: ".$_SERVER['PHP_SELF']."?mode=myaccount#updatepassword");
		exit;
	}
	if ($password != $password2) {
		setEventMessages($langs->trans("ErrorPasswordMismatch"), null, 'errors');
		header("Location: ".$_SERVER['PHP_SELF']."?mode=myaccount#updatepassword");
		exit;
	}

	$db->begin();	// Start transaction

	$mythirdpartyaccount->oldcopy = dol_clone($mythirdpartyaccount, 0);

	$mythirdpartyaccount->array_options['options_password'] = $password;
	$mythirdpartyaccount->array_options['flagdelsessionsbefore'] = dol_now() - 5;

	$result = $mythirdpartyaccount->update($mythirdpartyaccount->id, $user);

	if ($result > 0) {
		setEventMessages($langs->trans("PasswordModified"), null, 'mesgs');
		$db->commit();
	} else {
		$langs->load("errors");
		setEventMessages($langs->trans('ErrorFailedToChangePassword'), null, 'errors');
		setEventMessages($mythirdpartyaccount->error, $mythirdpartyaccount->errors, 'errors');
		$db->rollback();
	}
} elseif ($action == 'createpaymentmode') {		// Create credit card stripe or sepa record
	if (GETPOST("submitsepa")) {	// This contains the label of the button
		// Case of SEPA payment mode
		$langs->load("banks");
		include_once DOL_DOCUMENT_ROOT.'/societe/class/companybankaccount.class.php';
		include_once DOL_DOCUMENT_ROOT.'/core/lib/bank.lib.php';

		dol_syslog("Record the SEPA payment mode from myaccount");

		$companybankaccount = new CompanyBankAccount($db);
		$companybankaccount->label = GETPOST('bankname', 'alphanohtml');
		$companybankaccount->bank = GETPOST('bankname', 'alphanohtml');
		$companybankaccount->iban_prefix = GETPOST('iban', 'alphanohtml');
		$companybankaccount->iban = GETPOST('iban', 'alphanohtml');
		$companybankaccount->bic = GETPOST('bic', 'alphanohtml');
		$companybankaccount->socid = $mythirdpartyaccount->id;
		$companybankaccount->datec = dol_now();
		$companybankaccount->frstrecur = 'RCUR';

		if (empty($companybankaccount->label)) {
			setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("BankName")), null, 'errors');
			$action = '';
			$error++;
		}

		// Test if iban is ok
		$testiban = checkIbanForAccount($companybankaccount);
		if (empty($companybankaccount->iban) || !$testiban) {
			setEventMessages($langs->trans("IbanNotValid"), null, 'errors');
			$action = '';
			$error++;
		}
		$testbic = checkSwiftForAccount($companybankaccount);
		if (empty($companybankaccount->bic) || !$testbic) {
			setEventMessages($langs->trans("SwiftNotValid"), null, 'errors');
			$action = '';
			$error++;
		}

		$thirdpartyhadalreadyapaymentmode = sellyoursaasThirdpartyHasPaymentMode($mythirdpartyaccount->id);    // Check if customer has already a payment mode or not

		$db->begin();

		// First update or insert payment mode 'ban'
		if (!$error) {
			dol_syslog("No error on BAN validation, so we create the bank account in database");

			$companybankid = $companybankaccount->create($user);	// Create with main data

			if (empty($companybankaccount->rum)) {
				require_once DOL_DOCUMENT_ROOT.'/compta/prelevement/class/bonprelevement.class.php';
				$prelevement = new BonPrelevement($db);

				$companybankaccount->rum = $prelevement->buildRumNumber($mythirdpartyaccount->code_client, $companybankaccount->datec, $companybankid);
			}

			// Update with all other data, including $companybankaccount->rum
			$resultbankcreate = $companybankaccount->update($user);

			if ($resultbankcreate > 0) {
				$sql = "UPDATE ".MAIN_DB_PREFIX ."societe_rib";
				$sql.= " SET status = '".$db->escape($servicestatusstripe)."'";
				$sql.= " WHERE rowid = " . ((int) $companybankid);
				$sql.= " AND type = 'ban'";
				$resql = $db->query($sql);
				if (! $resql) {
					dol_syslog("Failed to update societe_rib ".$db->lasterror(), LOG_ERR);
					setEventMessages($db->lasterror(), null, 'errors');
					$error++;
				}
				if (!$error) {
					$resultbanksetdefault = $companybankaccount->setAsDefault(0, '');
					if ($resultbanksetdefault > 0) {
						// No message here. An error can occur later.
					} else {
						setEventMessages($companybankaccount->error, $companybankaccount->errors, 'errors');
						$error++;
					}
				}
			} else {
				if ($db->lasterrno() == 'DB_ERROR_RECORD_ALREADY_EXISTS') {
					setEventMessages($langs->trans("ABankWithThisLabelAlreadyExists"), null, 'errors');
				} else {
					setEventMessages($companybankaccount->error, $companybankaccount->errors, 'errors');
				}
				$error++;
			}
		}

		// Then create record of bank on Stripe side
		if (!$error && isModEnabled('stripe')) {
			dol_syslog("Creation record of bank account on Stripe side");

			$companybankaccount->fetch(GETPOSTINT('bankid'));
			$service = 'StripeTest';
			$servicestatus = 0;
			if (getDolGlobalString('STRIPE_LIVE')/* && !GETPOST('forcesandbox', 'alpha') */ && !getDolGlobalString('SELLYOURSAAS_FORCE_STRIPE_TEST') && !sellyoursaasIsSandboxThirdparty($mythirdpartyaccount)) {
				// We use the Live account, except if the name of the thirdparty contains the reserved keyword for sandbox
				$service = 'StripeLive';
				$servicestatus = 1;
			}

			$companypaymentmode = new CompanyPaymentMode($db);
			$companypaymentmode->fetch(null, null, $socid);
			$stripe = new Stripe($db);

			if ($companypaymentmode->type != 'ban') {
				$error++;
				setEventMessages('ThisPaymentModeIsNotSepa', null, 'errors');
			} else {
				$stripe = new Stripe($db);
				$stripeacc = $stripe->getStripeAccount($service);	// Get Stripe OAuth connect account if it exists (no remote access to Stripe here)

				$cu = $stripe->customerStripe($mythirdpartyaccount, $stripeacc, $servicestatus, 1);
				if (!$cu) {
					$error++;
					setEventMessages($stripe->error, $stripe->errors, 'errors');
				}

				if (!$error) {
					// Creation of Stripe SEPA + update of societe_rib
					$card = $stripe->sepaStripe($cu, $companypaymentmode, $stripeacc, $servicestatus, 1);
					if (!$card || $stripe->error) {
						$error++;
						setEventMessages($stripe->error, $stripe->errors, 'errors');
					} else {
						dol_syslog("SEPA IBAN is now linked to the customer Stripe account");
					}
				}
			}
		}

		if (!$error) {
			dol_syslog("Update existing invoices with the new payment mode");

			$id_payment_mode_ban = dol_getIdFromCode($db, 'PRE', 'c_paiement', 'code', 'id', 1);

			// Update all pending recurring invoices of the thirdparty to the payment mode direct debit. Update also the open invoices.
			// Note that it may have no pending invoice yet when contract is in trial mode (running or suspended). For such case, recurring invoice is created at end of this action.
			if ($id_payment_mode_ban > 0) {
				// First update recurring invoices
				$sql = "UPDATE ".MAIN_DB_PREFIX."facture_rec";
				$sql .= " SET fk_mode_reglement = ".((int) $id_payment_mode_ban);
				$sql .= " WHERE fk_soc = ".((int) $mythirdpartyaccount->id);

				$result = $db->query($sql);
				if ($result < 0) {
					$error++;
					setEventMessages($db->lasterror(), null, 'errors');
				}

				// Now update open invoices
				$sql = "UPDATE ".MAIN_DB_PREFIX."facture";
				$sql .= " SET fk_mode_reglement = ".((int) $id_payment_mode_ban);
				$sql .= " WHERE fk_soc = ".((int) $mythirdpartyaccount->id);
				$sql .= " AND fk_statut = ".((int) Facture::STATUS_VALIDATED);

				$result = $db->query($sql);
				if ($result < 0) {
					$error++;
					setEventMessages($db->lasterror(), null, 'errors');
				}
			} else {
				$error++;
				setEventMessages("Failed to get payment mode ID for Direct Debit (code PRE). We can't continue.", null, 'errors');
			}

			dol_syslog("--- A sepa bank was recorded. Now we reset the forced custom stripeaccount (to force use of the default setup)", LOG_DEBUG, 0);

			$sql = 'UPDATE '.MAIN_DB_PREFIX.'societe_extrafields set stripeaccount = NULL WHERE fk_object = '.$mythirdpartyaccount->id;
			$db->query($sql);

			if ($mythirdpartyaccount->client == 2) {
				dol_syslog("--- Set status of thirdparty to prospect+client instead of only prospect", LOG_DEBUG, 0);
				$mythirdpartyaccount->setAsCustomer();
			}

			if (! $error) {
				$labelofevent = 'Payment mode SEPA added by '.getUserRemoteIP();
				$codeofevent = 'AC_ADD_PAYMENT';
				if ($thirdpartyhadalreadyapaymentmode > 0) {
					$labelofevent = 'Payment mode modified by '.getUserRemoteIP().' with a SEPA';
					$codeofevent = 'AC_MOD_PAYMENT';
				}

				include_once DOL_DOCUMENT_ROOT.'/comm/action/class/actioncomm.class.php';
				// Create an event
				$actioncomm = new ActionComm($db);
				$actioncomm->type_code   = 'AC_OTH_AUTO';		// Type of event ('AC_OTH', 'AC_OTH_AUTO', 'AC_XXX'...)
				$actioncomm->code        = $codeofevent;
				$actioncomm->label       = $labelofevent;
				$actioncomm->datep       = $now;
				$actioncomm->datef       = $now;
				$actioncomm->percentage  = -1;   // Not applicable
				$actioncomm->socid       = $mythirdpartyaccount->id;
				$actioncomm->authorid    = $user->id;   // User saving action
				$actioncomm->userownerid = $user->id;	// Owner of action
				$actioncomm->note_private= $labelofevent.' - Company payment mode id created or modified = '.$companypaymentmode->id;
				//$actioncomm->fk_element  = $mythirdpartyaccount->id;
				//$actioncomm->elementtype = 'thirdparty';
				$ret=$actioncomm->create($user);       // User creating action

				if ($ret <= 0) {
					setEventMessages($actioncomm->error, $actioncomm->errors, 'errors');
					$error++;
				}
			}
		}

		// If not error, we show the message
		if (!$error) {
			setEventMessages($langs->trans("BankSaved"), null, 'mesgs');
			//setEventMessages($langs->trans("WeWillContactYouForMandaSepate"), null, 'warnings');
		}

		// Create a recurring invoice (+real invoice + contract renewal if payment try success and not 'ban') if there is no recurring invoice yet
		// Conf $conf must be defined
		// string $action must be defined
		// $listofcontractid must be defined
		// $error must be defined
		// $paymentmode must be defined to 'card' or 'ban'
		// $backurl
		// $thirdpartyhadalreadyapaymentmode
		// $langscompany
		// CompanyPaymentMode $companypaymentmode


		$paymentmode = 'ban';
		include dol_buildpath('/sellyoursaas/myaccount/tpl/action_create_recinvoice_after_payment_creation.tpl.php');
		// This include the $db->commit() or $db->rollback() according to $error and the redirect if everything is ok

		$action='';
		$mode='registerpaymentmode';

		$bankname = '';
		$iban = '';
		$bic = '';
	} else {
		dol_syslog("Record the credit card");

		// Case of Credit or Debit card
		$setupintentid = GETPOST('setupintentid', 'alpha');

		/*$thirdparty_id = $mythirdpartyaccount->id;
		$thirdparty_id = GETPOST('thirdparty_id', 'alpha');
		if ($thirdparty_id != $mythirdpartyaccount->id)
		{
			setEventMessages('Error: The thirdpartyid received ('.$thirdparty_id.') is not the same than the id of logged thirdparty in current session ('.$mythirdpartyaccount->id.')', null, 'errors');
			$action='';
			$mode='registerpaymentmode';
			$error++;
		}*/
		if (empty($setupintentid)) {
			setEventMessages('Error: Failed to get the setupintent id', null, 'errors');
			$action='';
			$mode='registerpaymentmode';
			$error++;
		}

		if (! $error) {
			$thirdpartyhadalreadyapaymentmode = sellyoursaasThirdpartyHasPaymentMode($mythirdpartyaccount->id);    // Check if customer has already a payment mode or not

			require_once DOL_DOCUMENT_ROOT.'/stripe/config.php';
			global $stripearrayofkeysbyenv;
			// Reforce the $stripearrayofkeys because content may change depending on option
			// Also use the Test account if the name of the thirdparty contains the reserved keyword for sandbox
			if (!getDolGlobalString('STRIPE_LIVE') /* || GETPOST('forcesandbox', 'alpha') */ || getDolGlobalString('SELLYOURSAAS_FORCE_STRIPE_TEST') || sellyoursaasIsSandboxThirdparty($mythirdpartyaccount)) {
				$stripearrayofkeys = $stripearrayofkeysbyenv[0];	// Test
			} else {
				$stripearrayofkeys = $stripearrayofkeysbyenv[1];	// Live
			}
			// Force to use the correct API key
			\Stripe\Stripe::setApiKey($stripearrayofkeys['secret_key']);

			$setupintent = \Stripe\SetupIntent::retrieve($setupintentid);
			if (empty($setupintent->payment_method)) {        // Example: $setupintent->payment_method = 'pm_...'
				setEventMessages('Error: The payment_method is empty into the setupintentid', null, 'errors');
				$action='';
				$mode='registerpaymentmode';
				$error++;
			}
		}

		if (! $error) {
			$payment_method = \Stripe\PaymentMethod::retrieve($setupintent->payment_method);

			// Note: Here setupintent->customer is defined but $payment_method->customer is not yet. It will be attached later by ->attach

			// Ajout
			$companypaymentmode = new CompanyPaymentMode($db);

			$companypaymentmode->fk_soc          = $mythirdpartyaccount->id;
			$companypaymentmode->bank            = GETPOST('bank', 'alpha');
			$companypaymentmode->label           = 'Setup intent for '.$payment_method->id;
			$companypaymentmode->number          = '';
			$companypaymentmode->last_four       = $payment_method->card->last4;

			$companypaymentmode->owner_name      = GETPOST('proprio', 'alpha');
			$companypaymentmode->proprio         = $companypaymentmode->owner_name;

			$companypaymentmode->exp_date_month  = $payment_method->card->exp_month;
			$companypaymentmode->exp_date_year   = $payment_method->card->exp_year;
			$companypaymentmode->cvn             = '';
			$companypaymentmode->datec           = $now;
			$companypaymentmode->default_rib     = 1;
			$companypaymentmode->type            = 'card';
			$companypaymentmode->country_code    = $payment_method->card->country;
			$companypaymentmode->comment         = 'Credit card entered from customer dashboard with STRIPE_USE_INTENT_WITH_AUTOMATIC_CONFIRMATION on (using SetupIntent)';
			$companypaymentmode->ipaddress       = getUserRemoteIP();

			$companypaymentmode->stripe_card_ref = $payment_method->id;
			$companypaymentmode->stripe_account  = $setupintent->customer.'@'.$stripearrayofkeys['publishable_key'];
			$companypaymentmode->ext_payment_site= ($servicestatusstripe ? 'StripeLive' : 'StripeTest');
			$companypaymentmode->status          = $servicestatusstripe;

			$companypaymentmode->card_type       = $payment_method->card->brand;
			$companypaymentmode->owner_address   = $payment_method->billing_details->address->line1;
			$companypaymentmode->approved        = ($payment_method->card->checks->cvc_check == 'pass' ? 1 : 0);
			$companypaymentmode->email           = $payment_method->billing_details->email;

			$db->begin();

			if (! $error) {
				$result = $companypaymentmode->create($user);
				if ($result < 0) {
					$error++;
					setEventMessages($companypaymentmode->error, $companypaymentmode->errors, 'errors');
					$action='createcard';     // Force load of create page
				}

				// Set the default payment mode for recurring invoice to Credit card.
				if (!$error) {
					$id_payment_mode_cb = dol_getIdFromCode($db, 'CB', 'c_paiement', 'code', 'id', 1);

					// Update recurring invoice to the payment mode direct debit.
					if ($id_payment_mode_cb > 0) {
						$sql = "UPDATE ".MAIN_DB_PREFIX."facture_rec";
						$sql .= " SET fk_mode_reglement = ".((int) $id_payment_mode_cb);
						$sql .= " WHERE fk_soc = ".((int) $mythirdpartyaccount->id);

						$result = $db->query($sql);
						if ($result < 0) {
							$error++;
							setEventMessages($db->lasterror(), null, 'errors');
						}
					} else {
						$error++;
						setEventMessages("Failed to get payment mode ID for Credit Card (code CB). We can't continue.", null, 'errors');
					}
				}

				if (! $error) {
					$stripe = new Stripe($db);
					$stripeacc = $stripe->getStripeAccount($service);	// Get Stripe OAuth connect account if it exists (no remote access to Stripe here)

					// Get the Stripe customer (should have been created already when creating the setupintent)
					// Note that we should have already the customer in $setupintent->customer
					$cu = $stripe->customerStripe($mythirdpartyaccount, $stripeacc, $servicestatusstripe, 0);
					if (! $cu) {
						$error++;
						setEventMessages($stripe->error, $stripe->errors, 'errors');
					} else {
						dol_syslog('--- Stripe customer retrieved cu = '.$cu->id);

						// Attach payment_method from SetupIntent to customer
						try {
							//$payment_method_obj = \Stripe\PaymentMethod::retrieve($payment_method->id);
							$payment_method_obj = $payment_method;

							if (empty($payment_method_obj->customer)) {
								$arrayforattach = array(
									'customer' => $cu->id,
									//'metadata' => array('dol_version'=>DOL_VERSION, 'dol_entity'=>$conf->entity, 'ipaddress'=>getUserRemoteIP())
								);
								$result = $payment_method_obj->attach($arrayforattach);

								// TODO To set this payment mode as default, you must make
								// $arrayofparam = array('invoice_settings' => array('default_payment_method' => $payment_method_obj->id));
								// $cu->update($arrayofparam);
							} elseif ($payment_method_obj->customer != $cu->id) {
								$error++;
								$errormsg = "The payment method ".$payment_method->id." is already attached to the customer ".$payment_method_obj->customer." that is not ".$cu->id;
								dol_syslog($errormsg, LOG_ERR);
							}
						} catch (Stripe\Error\InvalidRequest $e) {
							//var_dump($e);
							$error++;
							$errormsg = $e->getMessage();
							if ($errormsg != 'The payment method you provided has already been attached to a customer.') {
								dol_syslog('--- FailedToAttachPaymentMethodToCustomer Exception '.$errormsg, LOG_WARNING);
								setEventMessages($langs->trans('FailedToAttachPaymentMethodToCustomer').($errormsg ? '<br>'.$errormsg : ''), null, 'errors');
								$action='';
							}
						} catch (Exception $e) {
							//var_dump($e);
							$error++;
							$errormsg = $e->getMessage();
							dol_syslog('--- FailedToAttachPaymentMethodToCustomer Exception '.$errormsg, LOG_WARNING);
							setEventMessages($langs->trans('FailedToAttachPaymentMethodToCustomer').($errormsg ? '<br>'.$errormsg : ''), null, 'errors');
							$action='';
						}
					}
				}

				if (! $error) {
					$companypaymentmode->setAsDefault($companypaymentmode->id, 1);
					dol_syslog("--- A credit card was recorded. Now we reset the custom stripeaccount (to force use of the default setup)", LOG_DEBUG, 0);

					$sql = 'UPDATE '.MAIN_DB_PREFIX.'societe_extrafields set stripeaccount = NULL WHERE fk_object = '.$mythirdpartyaccount->id;
					$db->query($sql);

					if ($mythirdpartyaccount->client == 2) {
						dol_syslog("--- Set status of thirdparty to prospect+client instead of only prospect", LOG_DEBUG, 0);
						$mythirdpartyaccount->set_as_client();
					}

					if (! $error) {
						$labelofevent = 'Payment mode CARD added by '.getUserRemoteIP();
						$codeofevent = 'AC_ADD_PAYMENT';
						if ($thirdpartyhadalreadyapaymentmode > 0) {
							$labelofevent = 'Payment mode modified by '.getUserRemoteIP().' with a CARD';
							$codeofevent = 'AC_MOD_PAYMENT';
						}

						include_once DOL_DOCUMENT_ROOT.'/comm/action/class/actioncomm.class.php';
						// Create an event
						$actioncomm = new ActionComm($db);
						$actioncomm->type_code   = 'AC_OTH_AUTO';		// Type of event ('AC_OTH', 'AC_OTH_AUTO', 'AC_XXX'...)
						$actioncomm->code        = $codeofevent;
						$actioncomm->label       = $labelofevent;
						$actioncomm->datep       = $now;
						$actioncomm->datef       = $now;
						$actioncomm->percentage  = -1;   // Not applicable
						$actioncomm->socid       = $mythirdpartyaccount->id;
						$actioncomm->authorid    = $user->id;   // User saving action
						$actioncomm->userownerid = $user->id;	// Owner of action
						$actioncomm->note_private= $labelofevent.' - Company payment mode id created or modified = '.$companypaymentmode->id;
						//$actioncomm->fk_element  = $mythirdpartyaccount->id;
						//$actioncomm->elementtype = 'thirdparty';
						$ret=$actioncomm->create($user);       // User creating action
					}
				}
			}

			// We could do a commit / begin here so we are sure the payment is recorded, even if payment later fails,
			// but we prefer to have the payment mode recorded only if the Stripe payment is a success (so the commit is done few lines later).

			$erroronstripecharge = 0;

			// Loop on each pending invoices of the thirdparty and try to pay them with payment = remain amount of invoice.
			// Note that when contract is in trial mode (running or suspended), it may have no pending invoice yet. First invoice will be created later.
			if (! $error) {
				if (sellyoursaasIsSandboxThirdparty($mythirdpartyaccount)) {
					// The name of the thirdparty contains the reserved keyword for sandbox, so we do not take payment
					// of the pending invoices (so no invoice is validated and no payment is recorded), we continue like if payment was done.
					dol_syslog("--- The thirdparty has the reserved keyword for sandbox into its name, so we do not pay the pending invoices, we continue like if payment was done", LOG_DEBUG, 0);
				} else {
					dol_syslog("--- Now we search pending invoices for thirdparty to pay them (Note that it may have no pending invoice yet when contract is in trial mode)", LOG_DEBUG, 0);

					$sellyoursaasutils = new SellYourSaasUtils($db);

					$result = $sellyoursaasutils->doTakePaymentStripeForThirdparty($service, $servicestatusstripe, $mythirdpartyaccount->id, $companypaymentmode, null, 1, 1, 1, 1);	// Include draft invoices
					if ($result != 0) {
						$erroronstripecharge++;
						$error++;
						setEventMessages($sellyoursaasutils->error, $sellyoursaasutils->errors, 'errors');
						dol_syslog("--- Error when taking payment for pending invoices in mode STRIPE_USE_INTENT_WITH_AUTOMATIC_CONFIRMATION ".$sellyoursaasutils->error, LOG_DEBUG, 0);
					} else {
						dol_syslog("--- Success to take payment for pending invoices in mode STRIPE_USE_INTENT_WITH_AUTOMATIC_CONFIRMATION", LOG_DEBUG, 0);
					}

					// If some payment was really done, we force commit to be sure to validate invoices payment done by stripe, whatever is global result of doTakePaymentStripeForThirdparty
					if ($sellyoursaasutils->stripechargedone > 0) {
						dol_syslog("--- Force commit to validate payments recorded after real Stripe charges", LOG_DEBUG, 0);

						$db->commit();

						$db->begin();
					}
				}
			}

			// Make renewals on contracts of customer
			if (! $error) {
				dol_syslog("--- Make renewals on contracts for thirdparty id=".$mythirdpartyaccount->id, LOG_DEBUG, 0);

				$sellyoursaasutils = new SellYourSaasUtils($db);

				$result = $sellyoursaasutils->doRenewalContracts($mythirdpartyaccount->id);		// A refresh is also done if renewal is done
				if ($result != 0) {
					$error++;
					setEventMessages($sellyoursaasutils->error, $sellyoursaasutils->errors, 'errors');
					dol_syslog("Failed to make renewal of contract ".$sellyoursaasutils->error, LOG_ERR);
				}
			}


			// Create a recurring invoice (+real invoice + contract renewal if payment try success and not 'ban') if there is no recurring invoice yet
			// Conf $conf must be defined
			// string $action must be defined
			// $listofcontractid must be defined
			// $error must be defined
			// $paymentmode must be defined to 'card' or 'ban'
			// $backurl
			// $thirdpartyhadalreadyapaymentmode
			// $langscompany
			// $mythirdpartyaccount
			// $now
			// CompanyPaymentMode $companypaymentmode

			$paymentmode = 'card';
			include dol_buildpath('/sellyoursaas/myaccount/tpl/action_create_recinvoice_after_payment_creation.tpl.php');
			// This include the $db->commit() or $db->rollback() and the redirect if everything is ok

			$action='';
			$mode='registerpaymentmode';
		}
	}
} elseif ($action == 'undeploy' || $action == 'undeployconfirmed') {
	$db->begin();

	$contract=new Contrat($db);
	$contract->fetch(GETPOST('contractid', 'int'));					// This load also lines
	$contract->fetch_thirdparty();

	if ($contract->socid != $mythirdpartyaccount->id) {
		setEventMessages($langs->trans("ErrorYouDontOwnTheInstanceYouTryToDelete", $contract->ref_customer), null, 'errors');
		$error++;
	}

	if (! $error && $action == 'undeploy') {
		$urlofinstancetodestroy = preg_replace('/^https:\/\//i', '', trim(GETPOST('urlofinstancetodestroy', 'alpha')));
		if (empty($urlofinstancetodestroy)) {
			setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("NameOfInstanceToDestroy")), null, 'errors');
			$error++;
		} elseif ($urlofinstancetodestroy != $contract->ref_customer) {
			setEventMessages($langs->trans("ErrorNameOfInstanceDoesNotMatch", $urlofinstancetodestroy, $contract->ref_customer), null, 'errors');
			$error++;
		}
	}

	if (! $error) {
		$stringtohash = getDolGlobalString('SELLYOURSAAS_KEYFORHASH').$contract->thirdparty->email.dol_print_date($now, 'dayrfc');

		$hash = dol_hash($stringtohash);
		dol_syslog("Hash generated to allow immediate deletion: ".$hash);

		// Send confirmation email
		if ($action == 'undeploy') {
			$object = $contract;

			if (getDolGlobalInt('SELLYOURSAAS_ASK_DESTROY_REASON') && empty($reasonundeploy)) {
				// If reason was not provided
				//setEventMessages($langs->trans("AReasonForUndeploymentIsRequired"), null, 'errors');
				$errortoshowinconfirm = $langs->trans('AReasonForUndeploymentIsRequired');
				$error++;
				$action = 'confirmundeploy';
			}

			// SAME CODE THAN INTO ACTION_SELLYOURSAAS.CLASS.PHP

			// Disable template invoice
			$object->fetchObjectLinked();

			$freqlabel = array('d'=>$langs->trans('Day'), 'm'=>$langs->trans('Month'), 'y'=>$langs->trans('Year'));
			if (is_array($object->linkedObjects['facturerec']) && count($object->linkedObjects['facturerec']) > 0) {
				// Sort on ascending date
				usort($object->linkedObjects['facturerec'], "sellyoursaasCmpDate");	// function "cmp" to sort on ->date is inside sellyoursaas.lib.php

				//var_dump($object->linkedObjects['facture']);
				//dol_sort_array($object->linkedObjects['facture'], 'date');
				foreach ($object->linkedObjects['facturerec'] as $idinvoice => $invoice) {
					if ($invoice->suspended == FactureRec::STATUS_NOTSUSPENDED) {
						$result = $invoice->setStatut(FactureRec::STATUS_SUSPENDED);
						if ($result <= 0) {
							$error++;
							setEventMessages($invoice->error, $invoice->errors, 'errors');
						}
					}
				}
			}

			$comment = 'Services for '.$contract->ref.' closed after an undeploy request from Customer dashboard. Status of instance when request has been received was '.$contract->array_options['options_deployment_status'];

			if (! $error) {
				$sellyoursaasutils = new SellYourSaasUtils($db);
				$result = $sellyoursaasutils->sellyoursaasRemoteAction('suspend', $contract, 'admin', '', '', 0, $comment);
				if ($result <= 0) {
					$error++;
					setEventMessages($sellyoursaasutils->error, $sellyoursaasutils->errors, 'errors');
				}
			}

			// Insert extrafields of uninstall
			if (!$error) {
				$object->array_options['options_reasonundeploy'] = $reasonundeploy;
				$object->array_options['options_commentundeploy'] = $commentundeploy;
				$result = $object->insertExtraFields();
				if ($result <= 0) {
					$error++;
					setEventMessages($sellyoursaasutils->error, $sellyoursaasutils->errors, 'errors');
				}
			}
			// Finish undeploy

			if (! $error) {
				dol_syslog('--- Unactivate all lines of '.$contract->ref.' - undeploy process from myaccount', LOG_DEBUG, 0);

				$result = $contract->closeAll($user, 1, $comment);	// Triggers disabled by call (suspend were done just before)
				if ($result < 0) {
					$error++;
					setEventMessages($contract->error, $contract->errors, 'errors');
				}
			}

			if (! $error) {
				// Send deployment email
				include_once DOL_DOCUMENT_ROOT.'/core/class/html.formmail.class.php';
				include_once DOL_DOCUMENT_ROOT.'/core/class/CMailFile.class.php';
				$formmail=new FormMail($db);

				$arraydefaultmessage=$formmail->getEMailTemplate($db, 'contract', $user, $langs, 0, 1, 'InstanceUndeployed');	// Templates are init into data.sql

				$substitutionarray=getCommonSubstitutionArray($langs, 0, null, $contract);
				$substitutionarray['__HASH__']=$hash;
				$substitutionarray['__SELLYOURSAAS_ACCOUNT_URL__'] = getDolGlobalString('SELLYOURSAAS_ACCOUNT_URL');
				complete_substitutions_array($substitutionarray, $langs, $contract);

				$subject = make_substitutions($arraydefaultmessage->topic, $substitutionarray, $langs);
				$msg     = make_substitutions($arraydefaultmessage->content, $substitutionarray, $langs);
				$from = getDolGlobalString('SELLYOURSAAS_NOREPLY_EMAIL');
				$to = $contract->thirdparty->email;

				$cmail = new CMailFile($subject, $to, $from, $msg, array(), array(), array(), '', '', 0, 1);
				$result = $cmail->sendfile();
				if (! $result) {
					$error++;
					setEventMessages($cmail->error, $cmail->errors, 'warnings');
				}
			}
		}

		// Force to close services and launch "undeploy"
		if (! $error && $action == 'undeployconfirmed') {
			$hash = GETPOST('hash', 'none');

			dol_syslog("Hash received = ".$hash.' to compare to hash of '.$stringtohash.' = '.dol_hash($stringtohash));

			if (! dol_verifyHash($stringtohash, $hash)) {
				$error++;
				setEventMessages('InvalidLinkImmediateDestructionCanceled', null, 'warnings');
			} else {
				$object = $contract;

				dol_syslog("--- Start undeploy of ".$contract->ref." after a confirmation from email for ".$contract->ref_customer, LOG_DEBUG, 0);

				// SAME CODE THAN INTO ACTION_SELLYOURSAAS.CLASS.PHP

				// Disable template invoice
				$object->fetchObjectLinked();

				$freqlabel = array('d'=>$langs->trans('Day'), 'm'=>$langs->trans('Month'), 'y'=>$langs->trans('Year'));
				if (is_array($object->linkedObjects['facturerec']) && count($object->linkedObjects['facturerec']) > 0) {
					// Sort on ascending date
					usort($object->linkedObjects['facturerec'], "sellyoursaasCmpDate");	// function "cmp" to sort on ->date is inside sellyoursaas.lib.php

					//var_dump($object->linkedObjects['facture']);
					//dol_sort_array($object->linkedObjects['facture'], 'date');
					foreach ($object->linkedObjects['facturerec'] as $idinvoice => $invoice) {
						if ($invoice->suspended == FactureRec::STATUS_NOTSUSPENDED) {
							$result = $invoice->setStatut(FactureRec::STATUS_SUSPENDED);
							if ($result <= 0) {
								$error++;
								setEventMessages($invoice->error, $invoice->errors, 'errors');
							}
						}
					}
				}

				// Do not use the flush here, this will return header and break the redirect later.
				//flush();

				$comment = 'Contract for '.$contract->ref.' is undeployed after a click on the undeploy confirmation request (sent by email from customer dashboard)';

				if (! $error) {
					$sellyoursaasutils = new SellYourSaasUtils($db);
					$result = $sellyoursaasutils->sellyoursaasRemoteAction('undeploy', $contract, 'admin', '', '', 0, $comment, 300);
					if ($result <= 0) {
						$error++;
						setEventMessages($sellyoursaasutils->error, $sellyoursaasutils->errors, 'errors');
					}
				}

				// Finish deploy all

				$comment = 'Services for '.$contract->ref.' closed after a click on the undeploy confirmation request (sent by email from customer dashboard)';

				// Unactivate all lines
				if (! $error) {
					dol_syslog('--- Unactivate all lines of '.$contract->ref.' - undeployconfirmed process from myaccount', LOG_DEBUG, 0);

					$result = $object->closeAll($user, 1, $comment);
					if ($result <= 0) {
						$error++;
						setEventMessages($object->error, $object->errors, 'errors');
					}
				}

				// End of undeployment is now OK / Complete
				if (! $error) {
					$contract->array_options['options_deployment_status'] = 'undeployed';
					$contract->array_options['options_undeployment_date'] = dol_now('tzserver');
					$contract->array_options['options_undeployment_ip'] = $_SERVER['REMOTE_ADDR'];
					$contract->array_options['options_suspendmaintenance_message'] = '';

					$result = $contract->update($user);
					if ($result < 0) {
						$error++;
						setEventMessages($contract->error, $contract->errors, 'errors');
					}
				}
			}
		}
	}

	// Commit or Rollback
	if (! $error) {
		$db->commit();

		if ($action == 'undeployconfirmed') {
			setEventMessages($langs->trans("InstanceWasUndeployedConfirmed"), null, 'warnings');
		} else {
			setEventMessages($langs->trans("InstanceWasUndeployed"), null, 'mesgs');
			setEventMessages($langs->trans("InstanceWasUndeployedToConfirm"), null, 'warnings');

			$tmpcontract = $contract;

			if (getDolGlobalString('SELLYOURSAAS_DATADOG_ENABLED')) {
				try {
					dol_include_once('/sellyoursaas/core/includes/php-datadogstatsd/src/DogStatsd.php');

					$arrayconfig=array();
					if (getDolGlobalString('SELLYOURSAAS_DATADOG_APIKEY')) {
						$arrayconfig=array('apiKey'=>getDolGlobalString('SELLYOURSAAS_DATADOG_APIKEY'), 'app_key' => getDolGlobalString('SELLYOURSAAS_DATADOG_APPKEY'));
					}

					$statsd = new DataDog\DogStatsd($arrayconfig);

					// Add flag for paying instance lost
					$ispaidinstance = sellyoursaasIsPaidInstance($contract);
					if ($ispaidinstance) {
						$langs->load("sellyoursaas@sellyoursaas");

						dol_syslog("Send other metric sellyoursaas.payinginstancelost to datadog".(get_class($tmpcontract) == 'Contrat' ? ' contractid='.$tmpcontract->id.' contractref='.$tmpcontract->ref : ''));
						$arraytags=null;
						$statsd->increment('sellyoursaas.payinginstancelost', 1, $arraytags);

						global $dolibarr_main_url_root;
						$urlwithouturlroot=preg_replace('/'.preg_quote(DOL_URL_ROOT, '/').'$/i', '', trim($dolibarr_main_url_root));
						$urlwithroot=$urlwithouturlroot.DOL_URL_ROOT;		// This is to use external domain name found into config file
						//$urlwithroot=DOL_MAIN_URL_ROOT;					// This is to use same domain name than current

						//$tmpcontract->fetch_thirdparty();
						$mythirdpartyaccount = $tmpcontract->thirdparty;

						$sellyoursaasname = getDolGlobalString('SELLYOURSAAS_NAME');
						if (! empty($mythirdpartyaccount->array_options['options_domain_registration_page'])
							&& $mythirdpartyaccount->array_options['options_domain_registration_page'] != getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME')) {
							$newnamekey = 'SELLYOURSAAS_NAME_FORDOMAIN-'.$mythirdpartyaccount->array_options['options_domain_registration_page'];
							if (getDolGlobalString($newnamekey)) {
								$sellyoursaasname = getDolGlobalString($newnamekey);
							}
						}

						$titleofevent = dol_trunc($sellyoursaasname.' - '.gethostname().' - '.$langs->trans("PayingInstanceLost").': '.$tmpcontract->ref.' - '.$mythirdpartyaccount->name, 90);
						$messageofevent = ' - '.$langs->trans("IPAddress").' '.getUserRemoteIP()."\n";
						$messageofevent.= $langs->trans("PayingInstanceLost").': '.$tmpcontract->ref.' - '.$mythirdpartyaccount->name.' - ['.$langs->trans("SeeOnBackoffice").']('.preg_replace('/https:\/\/myaccount\./', 'https://admin.', $urlwithouturlroot).'/societe/card.php?socid='.$mythirdpartyaccount->id.')'."\n";
						$messageofevent.= 'Lost after suspension of instance + recurring invoice after a destroy request.';

						// See https://docs.datadoghq.com/api/?lang=python#post-an-event
						$statsd->event(
							$titleofevent,
							array(
								'text'       =>  "%%% \n ".$titleofevent.$messageofevent." \n %%%",      // Markdown text
								'alert_type' => 'info',
								'source_type_name' => 'API',
								'host'       => gethostname()
							)
						);
					}
				} catch (Exception $e) {
					// Nothing
				}
			}
		}

		header('Location: '.$_SERVER["PHP_SELF"].'?modes=instances&tab=resources_'.$contract->id);
		exit;
	} else {
		$db->rollback();
	}
} elseif ($action == 'deleteaccount') {
	if (! GETPOST('accounttodestroy', 'alpha')) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("AccountToDelete")), null, 'errors');
	} else {
		if (GETPOST('accounttodestroy', 'alpha') != $mythirdpartyaccount->email) {
			setEventMessages($langs->trans("ErrorEmailMustMatch"), null, 'errors');
		} else {
			// TODO If there is at least 1 invoice, me must keep account
			$keepaccount = 1;

			// If we decided to keep account
			if ($keepaccount) {
				$mythirdpartyaccount->status = 0;
				$mythirdpartyaccount->update(0, $user);
				//setEventMessages($langs->trans("YourAccountHasBeenClosed"), null, 'errors');

				llxHeader($head, $langs->trans("MyAccount"), '', '', 0, 0, '', '', '', 'myaccount');

				print '
					<center>
				';
				print $langs->trans("YourAccountHasBeenClosed");
				print '
					</center>
				';

				// TODO
				// Make a redirect on cancellation survey

				llxFooter();

				exit;
			} else {
				$mythirdpartyaccount->delete(0, $user);
				setEventMessages($langs->trans("YourAccountHasBeenClosed"), null, 'errors');
			}
		}
	}
} elseif ($action == 'deploywebsite' && getDolGlobalString('SELLYOURSAAS_ENABLE_DOLIBARR_WEBSITES') && getDolGlobalInt("SELLYOURSAAS_PRODUCT_ID_FOR_WEBSITE_DEPLOYMENT") > 0) {
	$error = 0;
	$sellyoursaasutils = new SellYourSaasUtils($db);
	$contractid = GETPOST('contractid', 'int');
	$object = $listofcontractid[$contractid];
	$websiteidoption = GETPOST('websiteidoption', 'int');
	$domainnamewebsite = GETPOST('domainnamewebsite', 'alpha');
	if (empty($websiteidoption)) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("Website")), null, 'errors');
		$error++;
	}
	if (empty($domainnamewebsite)) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("Domain")), null, 'errors');
		$error++;
	}
	if (!preg_match('/^(((?!\-))(xn\-\-)?[a-z0-9\-_]{0,61}[a-z0-9]{1,1}\.)*(xn\-\-)?([a-z0-9\-]{1,61}|[a-z0-9\-]{1,30})\.[a-z]{2,}$/', $domainnamewebsite)) {
		setEventMessages($langs->trans("ErrorInvalidField", $langs->transnoentitiesnoconv("Domain")), null, 'errors');
		$error++;
	}
	if (!$error) {
		$otherid = sellyoursaasCheckCustomUrlAlreadyUsed($db, $domainnamewebsite, $contractid);
		if ($otherid != 0) {
			setEventMessages($langs->trans("ErrorCustomUrlAlreadyUsed", $domainnamewebsite), null, 'errors');
			$error++;
		}
	}
	if (!$error) {
		$type_db = $conf->db->type;
		$hostname_db  = $object->array_options['options_hostname_db'];
		$username_db  = $object->array_options['options_username_db'];
		$password_db  = $object->array_options['options_password_db'];
		$database_db  = $object->array_options['options_database_db'];
		$port_db      = (!empty($object->array_options['options_port_db']) ? $object->array_options['options_port_db'] : 3306);
		$prefix_db    = (!empty($object->array_options['options_prefix_db']) ? $object->array_options['options_prefix_db'] : 'llx_');
		$hostname_os  = $object->array_options['options_hostname_os'];
		$username_os  = $object->array_options['options_username_os'];
		$password_os  = $object->array_options['options_password_os'];
		$username_web = $object->thirdparty->email;
		$password_web = $object->thirdparty->array_options['options_password'];

		$tmp = explode('.', $object->ref_customer, 2);
		$object->instance = $tmp[0];

		$object->hostname_db  = $hostname_db;
		$object->username_db  = $username_db;
		$object->password_db  = $password_db;
		$object->database_db  = $database_db;
		$object->port_db      = $port_db;
		$object->prefix_db    = $prefix_db;
		$object->username_os  = $username_os;
		$object->password_os  = $password_os;
		$object->hostname_os  = $hostname_os;
		$object->username_web = $username_web;
		$object->password_web = $password_web;

		$newdb = getDoliDBInstance($type_db, $hostname_db, $username_db, $password_db, $database_db, $port_db);
		$newdb->prefix_db = $prefix_db;
		include_once DOL_DOCUMENT_ROOT."/website/class/website.class.php";
		$website = new Website($newdb);
		$website->fetch($websiteidoption);

		$db->begin();
		$productid = getDolGlobalInt("SELLYOURSAAS_PRODUCT_ID_FOR_WEBSITE_DEPLOYMENT");
		$product = new Product($db);
		$product->fetch($productid);
		$tmparray = sellyoursaasGetExpirationDate($object, 0);
		$duration_value = $tmparray['duration_value'];
		$duration_unit = $tmparray['duration_unit'];
		$date_start = dol_now();
		$date_end = dol_time_plus_duree($now, $duration_value, $duration_unit) - 1;
		$descriptionlines = "WebsiteRef=".$website->ref.", ";
		$descriptionlines .= "WebsiteDomainName=".$domainnamewebsite;
		$foundlinecontract = 0;
		foreach ($object->lines as $key => $line) {
			if ($line->description == $descriptionlines && $line->fk_product == $productid) {
				$foundlinecontract ++;
			}
		}
		if (!$foundlinecontract) {
			$rangnewline = $object->line_max() + 1;

			$idlinecontract = $object->addLine($descriptionlines, $product->price, 1, $product->tva_tx, $product->localtax1_tx, $product->localtax2_tx, $productid, 0, $date_start, $date_end, 'HT', 0, 0, null, 0, array(), null, $rangnewline);
			if ($idlinecontract <= 0) {
				// TODO: Send mail auto to inform admins of error line creation
				$error ++;
			}
			if (!$error) {
				$object->fetch($contractid);
				$result = $object->active_line($user, $idlinecontract, $date_start, '', 'Activation after website deployment');
				if (!$result) {
					// TODO: Send mail auto to inform admins of error activation line
					$error ++;
				}
			}
		}

		if (!$error) {
			$object->fetchObjectLinked();
			$arrayfacturerec = array_values($object->linkedObjects["facturerec"]);
			if (count($arrayfacturerec) != 1) {
				// TODO: Send mail auto to inform admins of multiples faturerec contract
				$error ++;
			} else {
				$facturerec = $arrayfacturerec[0];
				$foundlinefacturerec = 0;
				foreach ($facturerec->lines as $key => $line) {
					if ($line->description == $descriptionlines && $line->fk_product == $productid) {
						$foundlinefacturerec ++;
					}
				}
				if (!$foundlinefacturerec) {
					$result = $facturerec->addLine($descriptionlines, $product->price, 1, $product->tva_tx, $product->localtax1_tx, $product->localtax2_tx, $productid, 0, 'HT', 0, '', 0, 0, -1, 0, '', null, 0, 1, 1);
					if (!$result) {
						// TODO: Send mail auto to inform admins of error line creation facturRec
						$error ++;
					}
				}
			}
		}
		if (!$error) {
			$object->context["options_websitename"] = $website->ref;
			$object->context["options_domainnamewebsite"] = $domainnamewebsite;
			$result = $sellyoursaasutils->sellyoursaasRemoteAction("deploywebsite", $object);
			if ($result <= 0) {
				$error++;
			}
		}
		if ($error) {
			$db->rollback();
			setEventMessages($langs->trans("ErrorDeployWebsite"), null, 'errors');
		} else {
			$db->commit();
			setEventMessages($langs->trans("DeploymentWebsiteDone"), null, 'mesgs');
		}

		header('Location: '.$_SERVER["PHP_SELF"].'?mode=instances&tab=resources_'.$object->id);
		exit();
	}
} elseif ($action == 'deploycustomurl' && getDolGlobalString('SELLYOURSAAS_ENABLE_CUSTOMURL') && getDolGlobalInt("SELLYOURSAAS_PRODUCT_ID_FOR_CUSTOM_URL") > 0) {
	// SELLYOURSAAS_ENABLE_CUSTOMURL is on to mean "allow custom url set by the customer himself"
	// TODO Test and debug
	$error = 0;
	$sellyoursaasutils = new SellYourSaasUtils($db);
	$contractid = GETPOST('contractid', 'int');
	$object = $listofcontractid[$contractid];
	$custom_url = GETPOST('domainname', 'alpha');
	if (empty($custom_url)) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("CustomUrl")), null, 'errors');
		$error++;
	}
	if (!preg_match('/^.*\.(((?!\-))(xn\-\-)?[a-z0-9\-_]{0,61}[a-z0-9]{1,1}\.)*(xn\-\-)?([a-z0-9\-]{1,61}|[a-z0-9\-]{1,30})\.[a-z]{2,}$/', $custom_url)) {
		setEventMessages($langs->trans("ErrorInvalidField", $langs->transnoentitiesnoconv("CustomUrl")), null, 'errors');
		$error++;
	}
	if (!$error) {
		$otherid = sellyoursaasCheckCustomUrlAlreadyUsed($db, $custom_url, $contractid);
		if ($otherid > 0) {
			setEventMessages($langs->trans("ErrorCustomUrlAlreadyUsed", $custom_url), null, 'errors');
			$error++;
		}
	}
	if (!$error && sellyoursaasCheckCustomUrlDns($custom_url, $object->ref_customer) !== 1) {
		setEventMessages($langs->trans("ErrorCustomUrlDnsNotPointingHere", $custom_url, $object->ref_customer), null, 'errors');
		$error++;
	}
	if (!$error) {
		$type_db = $conf->db->type;
		$hostname_db  = $object->array_options['options_hostname_db'];
		$username_db  = $object->array_options['options_username_db'];
		$password_db  = $object->array_options['options_password_db'];
		$database_db  = $object->array_options['options_database_db'];
		$port_db      = (!empty($object->array_options['options_port_db']) ? $object->array_options['options_port_db'] : 3306);
		$prefix_db    = (!empty($object->array_options['options_prefix_db']) ? $object->array_options['options_prefix_db'] : 'llx_');
		$hostname_os  = $object->array_options['options_hostname_os'];
		$username_os  = $object->array_options['options_username_os'];
		$password_os  = $object->array_options['options_password_os'];
		$username_web = $object->thirdparty->email;
		$password_web = $object->thirdparty->array_options['options_password'];

		$tmp = explode('.', $object->ref_customer, 2);
		$object->instance = $tmp[0];

		$object->hostname_db  = $hostname_db;
		$object->username_db  = $username_db;
		$object->password_db  = $password_db;
		$object->database_db  = $database_db;
		$object->port_db      = $port_db;
		$object->prefix_db    = $prefix_db;
		$object->username_os  = $username_os;
		$object->password_os  = $password_os;
		$object->hostname_os  = $hostname_os;
		$object->username_web = $username_web;
		$object->password_web = $password_web;


		$db->begin();

		$productid = getDolGlobalInt("SELLYOURSAAS_PRODUCT_ID_FOR_CUSTOM_URL");
		$product = new Product($db);
		$product->fetch($productid);
		$tmparray = sellyoursaasGetExpirationDate($object, 0);
		$duration_value = $tmparray['duration_value'];
		$duration_unit = $tmparray['duration_unit'];
		$date_start = dol_now();
		$date_end = dol_time_plus_duree($now, $duration_value, $duration_unit) - 1;
		$descriptionlines = "CustomURL = ".$custom_url;
		$foundlinecontract = 0;

		$object->array_options['options_custom_url'] = urlencode($custom_url);
		$object->update($user);

		foreach ($object->lines as $key => $line) {
			if ($line->description == $descriptionlines && $line->fk_product == $productid) {
				$foundlinecontract ++;
			}
		}
		if (!$foundlinecontract) {
			$rangnewline = $object->line_max() + 1;

			$idlinecontract = $object->addLine($descriptionlines, $product->price, 1, $product->tva_tx, $product->localtax1_tx, $product->localtax2_tx, $productid, 0, $date_start, $date_end, 'HT', 0, 0, null, 0, array(), null, $rangnewline);
			if ($idlinecontract <= 0) {
				// TODO: Send mail auto to inform admins of error line creation
				$error ++;
			}
			if (!$error) {
				$object->fetch($contractid);
				$result = $object->active_line($user, $idlinecontract, $date_start, '', 'Activation after website deployment');
				if (!$result) {
					// TODO: Send mail auto to inform admins of error activation line
					$error ++;
				}
			}
		}

		if (!$error) {
			$object->fetchObjectLinked();
			if (!empty($object->linkedObjects["facturerec"])) {
				$arrayfacturerec = array_values($object->linkedObjects["facturerec"]);
				if (count($arrayfacturerec) != 1) {
					// TODO: Send mail auto to inform admins of multiples faturerec contract
					$error ++;
				} else {
					$facturerec = $arrayfacturerec[0];
					$foundlinefacturerec = 0;
					foreach ($facturerec->lines as $key => $line) {
						if ($line->description == $descriptionlines && $line->fk_product == $productid) {
							$foundlinefacturerec ++;
						}
					}
					if (!$foundlinefacturerec) {
						$result = $facturerec->addLine($descriptionlines, $product->price, 1, $product->tva_tx, $product->localtax1_tx, $product->localtax2_tx, $productid, 0, 'HT', 0, '', 0, 0, -1, 0, '', null, 0, 1, 1);
						if (!$result) {
							// TODO: Send mail auto to inform admins of error line creation facturRec
							$error ++;
						}
					}
				}
			}
			// else: no recurring invoice at all for this contract (e.g. a trial) - nothing to add a
			// line to, same as the uninstall side of this option already tolerates.
		}
		if (!$error) {
			//$object->context["options_websitename"] = $website->ref;
			$object->array_options['options_custom_url'] = urlencode($custom_url);
			$result = $sellyoursaasutils->sellyoursaasRemoteAction("rename", $object);	// Why "rename" and not "deploycustomurl" ?
			if ($result <= 0) {
				$error++;
			}
		}
		if ($error) {
			$db->rollback();
			setEventMessages($langs->trans("ErrorAddCustomUrl"), null, 'errors');
		} else {
			$db->commit();
			setEventMessages($langs->trans("AddCustomUrlDone"), null, 'mesgs');
		}

		header('Location: '.$_SERVER["PHP_SELF"].'?mode=instances&tab=resources_'.$object->id);
		exit();
	}
} elseif ($action == 'confirmeditfreeperiod' && getDolGlobalInt("SELLYOURSAAS_MAX_NB_MONTH_FREE_PERIOD_RESELLERS", $MAXMONTHFORTRIAL) > 0) {
	$error = 0;$nothingdone =0;
	$contractid = GETPOSTINT("contractid");
	$freeprioddate = dol_mktime(0, 0, 0, GETPOSTINT("freeperioddatemonth"), GETPOSTINT("freeperioddateday"), GETPOSTINT("freeperioddateyear"));
	$maxnbmonthfreeperiod = getDolGlobalInt("SELLYOURSAAS_MAX_NB_MONTH_FREE_PERIOD_RESELLERS", $MAXMONTHFORTRIAL);
	if ($contractid <= 0) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("Id")), null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}
	if (!$freeprioddate) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("DateEndTrial")), null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}
	if ($mythirdpartyaccount->isareseller != 1 || !array_key_exists($contract->socid, $listofcustomeridreseller) || !array_key_exists(GETPOSTINT("contractid"), $listofcontractidreseller)) {
		setEventMessages($langs->trans("NotEnoughPermissions"), null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}

	$db->begin();

	$tmpcontract = new Contrat($db);
	$res = $tmpcontract->fetch($contractid);
	if ($res <= 0) {
		setEventMessages($tmpcontract->error, null, 'errors');
		$error++;
	}
	if (!$error) {
		$date_contract = $tmpcontract->date_contrat;
		$date_currentendoffreeperiod = $tmpcontract->array_options["options_date_endfreeperiod"];

		if ($date_currentendoffreeperiod != $freeprioddate) {
			if ($date_contract < $freeprioddate) {
				$maxendfreeperiod = dol_time_plus_duree($date_contract, $maxnbmonthfreeperiod, 'm');
				if ($maxendfreeperiod >= $freeprioddate) {
					$tmpcontract->array_options["options_date_endfreeperiod"] = $freeprioddate;
					$res = $tmpcontract->update($user);
					if ($res <= 0) {
						setEventMessages($tmpcontract->error, null, 'errors');
						$error++;
					}
				} else {
					setEventMessages($langs->trans("ErrorDateEndFreePeriodTooLate", dol_print_date($maxendfreeperiod, 'day')), null, 'errors');
					$error++;
				}
			} else {
				setEventMessages($langs->trans("ErrorDateEndFreePeriodTooEarly"), null, 'errors');
				$error++;
			}
		} else {
			$nothingdone = 1;
		}
	}

	if ($error) {
		$db->rollback();
	} else {
		$db->commit();
		if ($nothingdone) {
			setEventMessages($langs->trans("FreePeriodeDateAlreadyThisDate"), null, 'warnings');
		} else {
			setEventMessages($langs->trans("EditFreePeriodDateDone"), null, 'mesgs');
		}
	}

	header("Location: ".$backtourl);
	exit;
} elseif ($action == 'uninstall') {		// Remove a service (option) $productid from $contractid
	$error = 0;
	$sellyoursaasutils = new SellYourSaasUtils($db);
	$deletedlinecontract = 0; $deletedlinefacturerec = 0;
	$contractid = GETPOSTINT("instanceid");
	$productid = GETPOSTINT("productid");
	// The custom URL "option" can be set directly (by support, or from a time before this option
	// existed/was purchased) without ever going through the deploycustomurl flow that creates its
	// contract/facturerec lines below - tolerate having none of those lines for this specific
	// product instead of reporting a failure for something that isn't actually broken.
	$isCustomUrlOption = ($productid > 0 && $productid == getDolGlobalInt("SELLYOURSAAS_PRODUCT_ID_FOR_CUSTOM_URL"));
	if ($contractid <= 0) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("Id")), null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}
	if ($productid <= 0) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("ProductId")), null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}
	$tmpproduct = new Product($db);
	$res = $tmpproduct->fetch($productid);
	if ($res <= 0) {
		setEventMessages($tmpproduct->error, null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}
	if ($tmpproduct->array_options["options_app_or_option"] != "option") {
		setEventMessages($langs->trans("ServiceCannotBeUninstalled"), null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}

	$db->begin();
	$tmpcontract = new Contrat($db);
	$res = $tmpcontract->fetch($contractid);
	if ($res <= 0) {
		setEventMessages($tmpcontract->error, null, 'errors');
		$error++;
	}
	if (!$error && $tmpcontract->socid != $mythirdpartyaccount->id) {
		dol_syslog("ErrorInvalidInstanceSurelyAHackAttempt action ".$action." on contract id=".$contractid." refused for thirdparty id=".$mythirdpartyaccount->id, LOG_WARNING);
		setEventMessages($langs->trans("ErrorForbidden"), null, 'errors');
		$error++;
	}
	$tmplineforremoteaction = null;
	if (!$error) {
		foreach ($tmpcontract->lines as $key => $line) {
			// Remove service line(s) from contract
			if ($line->fk_product == $productid) {
				if (empty($tmplineforremoteaction)) {
					$tmplineforremoteaction = clone $line;	// Keep a copy of the line to target only this product's option for the remote undeploy action below (passing the whole contract would undeploy every installed option)
				}
				$res = $tmpcontract->deleteLine($line->id, $user);
				if ($res <= 0) {
					setEventMessages($tmpcontract->error, null, 'errors');
					$error++;
				} else {
					$deletedlinecontract ++;
				}
			}
		}

		if (!$error) {
			// Remove service line(s) from recurring invoice
			$tmpcontract->fetchObjectLinked();
			if (!empty($tmpcontract->linkedObjects["facturerec"])) {
				$arrayfacturerec = array_values($tmpcontract->linkedObjects["facturerec"]);

				if (count($arrayfacturerec) != 1) {
					// TODO: Send mail auto to inform admins of multiples faturerec contract
					$error ++;
				} else {
					$facturerec = $arrayfacturerec[0];
					foreach ($facturerec->lines as $key => $line) {
						if ($line->fk_product == $productid) {
							$res = $line->delete($user);
							if ($res <= 0) {
								setEventMessages($line->error, null, 'errors');
								$error++;
							} else {
								$deletedlinefacturerec ++;
							}
						}
					}
				}
			} else {
				if (!getDolGlobalInt("SELLYOURSAAS_ENABLE_OPTION_FOR_TRIAL")) {
					// TODO: Send mail auto to inform admins of missing recinvoice
				}
			}
		}
	}

	// Call to remoteaction to undeploy option
	if (!$error) {
		$object = $tmpcontract;

		// All the block under here seems useless
		/*
		$type_db = $conf->db->type;
		$hostname_db  = $object->array_options['options_hostname_db'];
		$username_db  = $object->array_options['options_username_db'];
		$password_db  = $object->array_options['options_password_db'];
		$database_db  = $object->array_options['options_database_db'];
		$port_db      = (!empty($object->array_options['options_port_db']) ? $object->array_options['options_port_db'] : 3306);
		$prefix_db    = (!empty($object->array_options['options_prefix_db']) ? $object->array_options['options_prefix_db'] : 'llx_');
		$hostname_os  = $object->array_options['options_hostname_os'];
		$username_os  = $object->array_options['options_username_os'];
		$password_os  = $object->array_options['options_password_os'];
		$username_web = $object->thirdparty->email;
		$password_web = $object->thirdparty->array_options['options_password'];

		$tmp = explode('.', $object->ref_customer, 2);
		$object->instance = $tmp[0];

		$object->hostname_db  = $hostname_db;
		$object->username_db  = $username_db;
		$object->password_db  = $password_db;
		$object->database_db  = $database_db;
		$object->port_db      = $port_db;
		$object->prefix_db    = $prefix_db;
		$object->username_os  = $username_os;
		$object->password_os  = $password_os;
		$object->hostname_os  = $hostname_os;
		$object->username_web = $username_web;
		$object->password_web = $password_web;
		*/

		if ($productid > 0 && $productid == getDolGlobalInt("SELLYOURSAAS_PRODUCT_ID_FOR_CUSTOM_URL")) {
			// The custom URL "option" has no package/deployment scripts of its own to undeploy:
			// clear the extrafield and re-trigger "rename", which already removes the .custom.conf
			// vhost and its certificate files when the value is empty (see
			// action_suspend_unsuspend.sh mode=rename).
			$object->array_options['options_custom_url'] = '';
			$result = $object->update($user);
			if ($result > 0) {
				$result = $sellyoursaasutils->sellyoursaasRemoteAction("rename", $object);
			}
		} else {
			$result = $sellyoursaasutils->sellyoursaasRemoteAction("undeployoption", $tmplineforremoteaction);
		}
		if ($result <= 0) {
			$error++;
			setEventMessages($sellyoursaasutils->error, $sellyoursaasutils->errors, 'errors');
		}
	}

	if (!$isCustomUrlOption && (!$deletedlinecontract || (!$deletedlinefacturerec && !empty($tmpcontract->linkedObjects["facturerec"])))) {
		$error ++;
		setEventMessages("FailedToUninstallOption", null, 'errors');
	}

	if ($error) {
		$db->rollback();
		setEventMessages($langs->trans("OptionUninstallationError"), null, 'errors');
	} else {
		$db->commit();
		setEventMessages($langs->trans("OptionSuccessfullyUninstalled"), null, 'mesgs');
	}

	header('Location: '.$_SERVER["PHP_SELF"].'?mode=instances&tab=resources_'.$object->id);
	exit();
} elseif ($action == 'install') {
	include_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';

	$error = 0;
	$sellyoursaasutils = new SellYourSaasUtils($db);
	$contractid = GETPOSTINT("instanceid");
	$productid = GETPOSTINT("productid");
	if ($contractid <= 0) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("Id")), null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}
	if ($productid <= 0) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("ProductId")), null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}
	$tmpproduct = new Product($db);
	$res = $tmpproduct->fetch($productid);
	if ($res <= 0) {
		setEventMessages($tmpproduct->error, null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}
	if ($tmpproduct->array_options["options_app_or_option"] != "option") {
		setEventMessages($langs->trans("ServiceCannotBeInstalled"), null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}

	$db->begin();
	$tmpcontract = new Contrat($db);
	$res = $tmpcontract->fetch($contractid);
	if ($res <= 0) {
		setEventMessages($tmpcontract->error, null, 'errors');
		$error++;
	}
	if (!$error && $tmpcontract->socid != $mythirdpartyaccount->id) {
		dol_syslog("ErrorInvalidInstanceSurelyAHackAttempt action ".$action." on contract id=".$contractid." refused for thirdparty id=".$mythirdpartyaccount->id, LOG_WARNING);
		setEventMessages($langs->trans("ErrorForbidden"), null, 'errors');
		$error++;
	}
	if (!$error) {
		$tmparray = sellyoursaasGetExpirationDate($tmpcontract, 0);
		$duration_value = $tmparray['duration_value'];
		$duration_unit = $tmparray['duration_unit'];
		$date_start = dol_now();
		$date_end = dol_time_plus_duree($now, $duration_value, $duration_unit) - 1;

		// Create service line(s) from contract
		$rangnewline = $tmpcontract->line_max() + 1;

		$vat = get_default_tva($mysoc, $mythirdpartyaccount, $tmpproduct->id);
		$localtax1_tx = get_default_localtax($mysoc, $mythirdpartyaccount, 1, 0);
		$localtax2_tx = get_default_localtax($mysoc, $mythirdpartyaccount, 2, 0);

		$idlinecontract = $tmpcontract->addline($tmpproduct->description, $tmpproduct->price, 1, $vat, $localtax1_tx, $localtax2_tx, $productid, 0, $date_start, $date_end, 'HT', 0, 0, null, 0, array(), null, $rangnewline);
		if ($idlinecontract <= 0) {
			setEventMessages($contract->error, null, 'errors');
			$error++;
		}
		if (!$error) {
			$tmpcontract->fetch($contractid);
			$result = $tmpcontract->active_line($user, $idlinecontract, $date_start, '', 'Activation after option deployment');
			if (!$result) {
				// TODO: Send mail auto to inform admins of error activation line
				$error ++;
			}
		}
		if (!$error) {
			// create service line(s) from recurring invoice
			$tmpcontract->fetchObjectLinked();
			if (!empty($tmpcontract->linkedObjects["facturerec"])) {
				$arrayfacturerec = array_values($tmpcontract->linkedObjects["facturerec"]);

				if (count($arrayfacturerec) != 1) {
					// TODO: Send mail auto to inform admins of multiples faturerec contract
					$error ++;
				} else {
					$facturerec = $arrayfacturerec[0];
					$result = $facturerec->addLine($tmpproduct->description, $tmpproduct->price, 1, $vat, $localtax1_tx, $localtax2_tx, $productid, 0, 'HT', 0, '', 0, 0, -1, 0, '', null, 0, 1, 1);
					if (!$result) {
						// TODO: Send mail auto to inform admins of error line creation facturRec
						$error ++;
					}
				}
			} else {
				if (!getDolGlobalInt("SELLYOURSAAS_ENABLE_OPTION_FOR_TRIAL")) {
					// TODO: Send mail auto to inform admins of missing recinvoice
					setEventMessages($langs->trans("SorryOptionsNotAvailableDuringTestPeriod", $langs->transnoentitiesnoconv("MyBilling")), null, 'errors');
					$error++;
				}
			}
		}
	}

	// Call to remoteaction to deploy option
	if (!$error) {
		$tmplineforremoteaction = null;
		foreach ($tmpcontract->lines as $key => $line) {
			if ($line->id == $idlinecontract) {
				$tmplineforremoteaction = $line;	// Target only this newly installed option's line for the remote deploy action below (passing the whole contract would redeploy every installed option)
				break;
			}
		}

		$object = $tmpcontract;

		// All the block under here seems useless
		/*
		$type_db = $conf->db->type;
		$hostname_db  = $object->array_options['options_hostname_db'];
		$username_db  = $object->array_options['options_username_db'];
		$password_db  = $object->array_options['options_password_db'];
		$database_db  = $object->array_options['options_database_db'];
		$port_db      = (!empty($object->array_options['options_port_db']) ? $object->array_options['options_port_db'] : 3306);
		$prefix_db    = (!empty($object->array_options['options_prefix_db']) ? $object->array_options['options_prefix_db'] : 'llx_');
		$hostname_os  = $object->array_options['options_hostname_os'];
		$username_os  = $object->array_options['options_username_os'];
		$password_os  = $object->array_options['options_password_os'];
		$username_web = $object->thirdparty->email;
		$password_web = $object->thirdparty->array_options['options_password'];

		$tmp = explode('.', $object->ref_customer, 2);
		$object->instance = $tmp[0];

		$object->hostname_db  = $hostname_db;
		$object->username_db  = $username_db;
		$object->password_db  = $password_db;
		$object->database_db  = $database_db;
		$object->port_db      = $port_db;
		$object->prefix_db    = $prefix_db;
		$object->username_os  = $username_os;
		$object->password_os  = $password_os;
		$object->hostname_os  = $hostname_os;
		$object->username_web = $username_web;
		$object->password_web = $password_web;
		*/

		//$object->context["options_websitename"] = $website->ref;
		$result = $sellyoursaasutils->sellyoursaasRemoteAction("deployoption", $tmplineforremoteaction);
		if ($result <= 0) {
			$error++;
			setEventMessages($sellyoursaasutils->error, $sellyoursaasutils->errors, 'errors');
		}
	}

	if ($error) {
		$db->rollback();
		setEventMessages($langs->trans("OptionInstallationError"), null, 'errors');
	} else {
		$db->commit();
		setEventMessages($langs->trans("OptionSuccessfullyInstalled"), null, 'mesgs');
	}

	header('Location: '.$_SERVER["PHP_SELF"].'?mode=instances&tab=resources_'.$object->id);
	exit();
} elseif ($action == 'confirmcloseticket') {
	require_once DOL_DOCUMENT_ROOT.'/ticket/class/actions_ticket.class.php';
	$object = new ActionsTicket($db);
	$error = 0;
	$track_id = GETPOST("track_id", "alpha");

	if (empty($track_id)) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("TrackId")), null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}
	$object->fetch(0, '', $track_id);
	if ($object->dao->fk_soc != $mythirdpartyaccount->id) {
		setEventMessages($langs->trans("ErrorForbidden"), null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}
	if ($object->dao->close($user)) {
		setEventMessages($langs->trans('TicketMarkedAsClosed'), null, 'mesgs');

		$url = $_SERVER["PHP_SELF"].'?mode=ticket&action=view&track_id='.$track_id;
		header("Location: ".$url);
		exit;
	} else {
		$action = '';
		setEventMessages($object->error, $object->errors, 'errors');
	}
} elseif ($action == 'confirm_ticketaddmessage' && !GETPOST('ticket_addfile') && !GETPOST('ticket_removedfile')) {
	$error = 0;
	require_once DOL_DOCUMENT_ROOT.'/ticket/class/actions_ticket.class.php';
	$object = new ActionsTicket($db);
	$track_id = GETPOST("track_id");
	$message = GETPOST("message", 'alpha');

	if (empty($track_id)) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("TrackId")), null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}

	$object->fetch(0, '', $track_id);
	if ($object->dao->fk_soc != $mythirdpartyaccount->id) {
		setEventMessages($langs->trans("ErrorForbidden"), null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}

	if (empty($message)) {
		setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("Message")), null, 'errors');
		header("Location: ".$backtourl);
		exit;
	}

	$result = $object->dao->newMessage($user, $action, 0, 1);
	if ($result < 0) {
		$action = '';
		setEventMessages($object->error, $object->errors, 'errors');
	} else {
		$url = $_SERVER["PHP_SELF"].'?mode=ticket&action=view&track_id='.$track_id;
		header("Location: ".$url);
		exit;
	}
}




/*
 * View
 */

$form = new Form($db);
$formcompany = new FormCompany($db);


if ($welcomecid > 0) {
	// Here $_POST is empty, $GET has just welcomecid=..., $_SESSION['dol_loginsellyoursaas'] is socid =382
	/*var_dump($_POST);
	var_dump($_GET);
	var_dump($_SESSION);
	var_dump($mythirdpartyaccount);*/
	$contract=new Contrat($db);
	$contract->fetch($welcomecid);
	$listofcontractid[$welcomecid] = $contract;
	// Add a protection to avoid to see dashboard of others by changing welcomecid.
	$welcomecidallowed = ($contract->socid == $_SESSION['dol_loginsellyoursaas']);		// Contract is for the logged thirdparty
	if (!$welcomecidallowed && $mythirdpartyaccount->isareseller == 1 && $contract->socid > 0) {
		// Is a reseller and contract is for a company that is a customer of the reseller
		$sqlcheck = "SELECT rowid FROM ".MAIN_DB_PREFIX."societe WHERE rowid = ".((int) $contract->socid)." AND parent = ".((int) $mythirdpartyaccount->id);
		$resqlcheck = $db->query($sqlcheck);
		$welcomecidallowed = ($resqlcheck && $db->num_rows($resqlcheck) > 0);
	}
	if (!$welcomecidallowed) {
		dol_print_error_email('DEPLOY-WELCOMEID'.$welcomecid, 'Bad value for welcomeid. Try to remove the parameter welcomeid from your URL.', null, 'alert alert-error');
		exit;
	}
}
//var_dump($listofcontractid);

$favicon=getDomainFromURL($_SERVER['SERVER_NAME'], 0);
if (! preg_match('/\.(png|jpg)$/', $favicon)) {
	$favicon.='.png';
}
if (getDolGlobalString('MAIN_FAVICON_URL')) {
	$favicon=getDolGlobalString('MAIN_FAVICON_URL');
}

$arrayofcss = array();
// Javascript code on logon page only to detect user tz, dst_observed, dst_first, dst_second
$arrayofjs=array(
	'/core/js/dst.js'.(empty($conf->dol_use_jmobile) ? '' : '?version='.urlencode(DOL_VERSION))
);


$head = '';
if ($favicon) {
	$hreffavicon = 'img/'.$favicon;
	if (preg_match('/^http/i', $favicon)) {
		$hreffavicon = $favicon;
	}
	$head.='<link rel="icon" href="'.$hreffavicon.'">'."\n";
}
$head.='<!-- Bootstrap core CSS -->
<link href="dist/css/bootstrap.css" type="text/css" rel="stylesheet">
<link href="dist/css/myaccount.css" type="text/css" rel="stylesheet">
<link href="dist/css/stripe.css" type="text/css" rel="stylesheet">';

if (getDolGlobalString('SELLYOURSAAS_EXTCSS')) {
	$customcss=getDolGlobalString('SELLYOURSAAS_EXTCSS');
	$head.='<link href="'.$customcss.'" type="text/css" rel="stylesheet">';
}

$head.="
<script>
var select2arrayoflanguage = {
	matches: function (matches) { return matches + '" .dol_escape_js($langs->transnoentitiesnoconv("Select2ResultFoundUseArrows"))."'; },
	noResults: function () { return '". dol_escape_js($langs->transnoentitiesnoconv("Select2NotFound")). "'; },
	inputTooShort: function (input) {
		var n = input.minimum;
		/*console.log(input);
		console.log(input.minimum);*/
		if (n > 1) return '". dol_escape_js($langs->transnoentitiesnoconv("Select2Enter")). "' + n + '". dol_escape_js($langs->transnoentitiesnoconv("Select2MoreCharacters")) ."';
			else return '". dol_escape_js($langs->transnoentitiesnoconv("Select2Enter")) ."' + n + '". dol_escape_js($langs->transnoentitiesnoconv("Select2MoreCharacter")) . "';
		},
	loadMore: function (pageNumber) { return '".dol_escape_js($langs->transnoentitiesnoconv("Select2LoadingMoreResults"))."'; },
	searching: function () { return '". dol_escape_js($langs->transnoentitiesnoconv("Select2SearchInProgress"))."'; }
};
</script>
";



llxHeader($head, $langs->trans("MyAccount"), '', '', 0, 0, $arrayofjs, $arrayofcss, '', 'myaccount');


// Test if dashboard is allowed or not
if (getDolGlobalString('SELLYOURSAAS_DASHBOARD_OFF')) {
	print '<center><div class="warning"><br><br><br>';
	print $langs->trans("DashboardServiceIsTemporarlyOffline");
	print '<br>';
	print $langs->trans("PleaseGoBackInFewHours");
	print '<br><br><br></div></center>';

	llxFooter();
	exit;
}

?>

<div id="waitMask" style="display:none;">
<font size="3em" style="color:#888; font-weight: bold;"><?php echo $langs->trans("InstallingInstance") ?><br><?php echo $langs->trans("PleaseWait") ?><br></font>
	<img id="waitMaskImg" width="100px" src="<?php echo "ajax-loader.gif"; ?>" alt="Loading" />
</div>

<?php

$logoval = getDolGlobalString('SELLYOURSAAS_LOGO_MINI');
$logoblackval = getDolGlobalString('SELLYOURSAAS_LOGO_MINI_BLACK');
if (is_object($mythirdpartyaccount) && $mythirdpartyaccount->array_options['options_domain_registration_page']) {
	$domainforkey = strtoupper($mythirdpartyaccount->array_options['options_domain_registration_page']);
	$domainforkey = preg_replace('/\./', '_', $domainforkey);

	$constname = 'SELLYOURSAAS_LOGO_MINI_'.$domainforkey;
	$constnameblack = 'SELLYOURSAAS_LOGO_MINI_BLACK_'.$domainforkey;
	if (getDolGlobalString($constname)) {
		$logoval=getDolGlobalString($constname);
	}
	if (getDolGlobalString($constnameblack)) {
		$logoblackval=getDolGlobalString($constnameblack);
	}
}

$linklogo = DOL_URL_ROOT.'/viewimage.php?modulepart=mycompany&file='.urlencode('logos/thumbs/'.$logoval);
$linklogoblack = DOL_URL_ROOT.'/viewimage.php?modulepart=mycompany&file='.urlencode('logos/thumbs/'.$logoblackval);


print '
    <nav class="navbar navbar-toggleable-md navbar-inverse bg-inverse">

	  <!-- Search + Menu -->

	  <form class="navbar-toggle navbar-toggler-right form-inline my-md-0" action="'.$_SERVER["PHP_SELF"].'">
            <input type="hidden" name="token" value="'.newToken().'">
			<input type="hidden" name="mode" value="'.dol_escape_htmltag($mode).'">
			<!--
				          <input class="form-control mr-sm-2" style="max-width: 100px;" type="text" placeholder="'.$langs->trans("Search").'">
				          <button class="btn-transparent nav-link" type="submit"><i class="fa fa-search"></i></button>
			-->
	      <button class="inline-block navbar-toggler" type="button" data-toggle="collapse" data-target="#navbars" aria-controls="navbars" aria-expanded="false" aria-label="Toggle navigation">
	        <span class="navbar-toggler-icon"></span>
	      </button>
	  </form>

	  <!-- Logo -->
      <span class="navbar-brand"><a href="https://'.$urlportal.'" target="_blank" rel="noopener"><img src="'.$linklogoblack.'" height="34px"></a></span>

	  <!-- Menu -->
      <div class="collapse navbar-collapse" id="navbars">
        <ul class="navbar-nav mr-auto">
          <li class="nav-item'.($mode == 'dashboard' ? ' active' : '').'">
            <a class="nav-link" href="'.$_SERVER["PHP_SELF"].'?mode=dashboard"><i class="fa fa-tachometer"></i> '.$langs->trans("Dashboard").'</a>
          </li>
';

if ($mythirdpartyaccount->client > 0) {
	print '
          <li class="nav-item'.($mode == 'instances' ? ' active' : '').'">
            <a class="nav-link" href="'.$_SERVER["PHP_SELF"].'?mode=instances"><i class="fa fa-server"></i> '.$langs->trans("MyInstances").'</a>
          </li>';

	$freemodeinstance = ((empty($mythirdpartyaccount->array_options['options_checkboxnonprofitorga']) || $mythirdpartyaccount->array_options['options_checkboxnonprofitorga'] == 'nonprofit') && getDolGlobalInt("SELLYOURSAAS_ENABLE_FREE_PAYMENT_MODE"));
	if (!$freemodeinstance) {
		print '
	          <li class="nav-item'.($mode == 'billing' ? ' active' : '').'">
	            <a class="nav-link" href="'.$_SERVER["PHP_SELF"].'?mode=billing"><i class="fa fa-usd"></i> '.$langs->trans("MyBilling").'</a>
	          </li>';
	}
}

if ($mythirdpartyaccount->isareseller) {
	print '
	<li class="nav-item'.(($mode == 'mycustomerinstances' || $mode == 'mycustomerbilling') ? ' active' : '').' dropdown">
        <a class="nav-link dropdown-toggle" data-toggle="dropdown" href="#"><i class="fa fa-suitcase"></i> '.$langs->trans("ResellerArea").'</a>
        <ul class="dropdown-menu">';
	// My reseller tools
	print '<li><a class="dropdown-item" href="'.$_SERVER["PHP_SELF"].'?mode=myresellertools"><i class="fa fa-tools pictofixedwidth"></i> '.$langs->trans("MyResellerTools").'</a></li>';
	// Divider
	print '<li class="dropdown-divider"></li>';
	// My customers instance
	print '<li><a class="dropdown-item" href="'.$_SERVER["PHP_SELF"].'?mode=mycustomerinstances"><i class="fa fa-server pictofixedwidth"></i> '.$langs->trans("MyCustomersInstances").'</a></li>';
	// Divider
	print '<li class="dropdown-divider"></li>';
	// My customers invoices
	print '<li><a class="dropdown-item" href="'.$_SERVER["PHP_SELF"].'?mode=mycustomerbilling"><i class="fa fa-usd pictofixedwidth"></i> '.$langs->trans("MyCustomersBilling").'</a></li>';
	print '
		</ul>
	</li>
	';
}

if (count($mythirdpartyaccount->context['isamoduleprovider']) > 0) {
	print '
	<li class="nav-item'.(($mode == 'mymodulecustomerinstances' || $mode == 'mymodulecustomerbilling') ? ' active' : '').' dropdown">
        <a class="nav-link dropdown-toggle" data-toggle="dropdown" href="#"><i class="fa fa-suitcase"></i> '.$langs->trans("ModuleProviderArea").'</a>
        <ul class="dropdown-menu">';
	// My module provider tools
	print '<li><a class="dropdown-item" href="'.$_SERVER["PHP_SELF"].'?mode=mymoduleprovidertools"><i class="fa fa-tools pictofixedwidth"></i> '.$langs->trans("MyModuleProviderTools").'</a></li>';
	// Divider
	print '<li class="dropdown-divider"></li>';
	// Module provider stats
	print '<li><a class="dropdown-item" href="'.$_SERVER["PHP_SELF"].'?mode=mymodulecustomerinstances"><i class="fa fa-server pictofixedwidth"></i> '.$langs->trans("MyModuleCustomersInstances").'</a></li>';
	// Divider
	print '<li class="dropdown-divider"></li>';
	// Customers ofmy module area
	print '<li><a class="dropdown-item" href="'.$_SERVER["PHP_SELF"].'?mode=mymodulecustomerbilling"><i class="fa fa-usd pictofixedwidth"></i> '.$langs->trans("MyModuleCustomersBilling").'</a></li>';
	print '
		</ul>
	</li>
	';
}

// Support
print '<li class="nav-item'.(($mode == 'support' || $mode == 'faq') ? ' active' : '').' dropdown">
            <a class="nav-link dropdown-toggle" data-toggle="dropdown" href="#"><i class="fa fa-gear"></i> '.$langs->trans("Support").'</a>
            <ul class="dropdown-menu">';
	// FAQ
	print '<li><a class="dropdown-item" href="'.$urlfaq.'" target="_newfaq"><i class="fa fa-question pictofixedwidth"></i> '.$langs->trans("FAQs").'</a></li>';
	// Divider
	print '<li class="dropdown-divider"></li>';
	// Support
	print '<li><a class="dropdown-item" href="'.$_SERVER["PHP_SELF"].'?mode=support"><i class="fa fa-hands-helping pictofixedwidth"></i> '.$langs->trans("ContactUs").'</a></li>';
	print '
            </ul>
</li>';

// My account
print '
          <li class="nav-item'.($mode == 'myaccount' ? ' active' : '').' dropdown">
             <a class="nav-link dropdown-toggle" data-toggle="dropdown" href="#socid='.$mythirdpartyaccount->id.'"><i class="fa fa-user"></i> '.$langs->trans("MyAccount").'</a>
             <ul class="dropdown-menu">
                 <li><a class="dropdown-item" href="'.$_SERVER["PHP_SELF"].'?mode=myaccount"><i class="fa fa-user pictofixedwidth"></i> '.$langs->trans("MyAccount").' <span class="small">('.$mythirdpartyaccount->email.')</span></a></li>';
		// Reseler request
if (! $mythirdpartyaccount->isareseller) {
	$allowresellerprogram = getDolGlobalString('SELLYOURSAAS_ALLOW_RESELLER_PROGRAM');
	if (! empty($mythirdpartyaccount->array_options['options_domain_registration_page'])
		&& $mythirdpartyaccount->array_options['options_domain_registration_page'] != getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME')) {
		$newnamekey = 'SELLYOURSAAS_ALLOW_RESELLER_PROGRAM-'.$mythirdpartyaccount->array_options['options_domain_registration_page'];
		if (isset($conf->global->$newnamekey)) {
			$allowresellerprogram = getDolGlobalString($newnamekey);
		}
	}

	// Check if there is at least one package with status resale ok
	if ($allowresellerprogram) {
		print '<li class="dropdown-divider"></li>';
		print '<li><a class="dropdown-item" href="'.$_SERVER["PHP_SELF"].'?mode=becomereseller"><i class="fa fa-briefcase pictofixedwidth"></i> '.$langs->trans("BecomeReseller").'</a></li>';
	}
}
		print '
			<li class="dropdown-divider"></li>
			<li><a class="dropdown-item" href="'.$_SERVER["PHP_SELF"].'?mode=logout"><i class="fa fa-sign-out pictofixedwidth"></i> '.$langs->trans("Logout").'</a></li>
             </ul>
           </li>

        </ul>


      </div>
    </nav>
';


print '
    <div class="container">
		<br>
';


//var_dump($_SESSION["dol_loginsellyoursaas"]);
//var_dump($user);


// Special case - when coming from a specific contract id $welcomid
if ($welcomecid > 0) {
	$contract = $listofcontractid[$welcomecid];
	$contract->fetch_thirdparty();

	print '
      <div class="jumbotron">
        <div class="col-sm-8 mx-auto">


		<!-- BEGIN PAGE HEAD -->
		<div class="page-head">
		<!-- BEGIN PAGE TITLE -->
		<div class="page-title">
		<h1>'.$langs->trans("Welcome").'</h1>
		</div>
		<!-- END PAGE TITLE -->
		</div>
		<!-- END PAGE HEAD -->


		<!-- BEGIN PORTLET -->
		<div class="portletnoborder light">

		<div class="portlet-header">
		<div class="caption">
		<span class="caption-subject font-green-sharp bold uppercase">'.$langs->trans("InstallationComplete").'</span>
		</div>
		</div>';

	if (in_array($contract->thirdparty->country_code, array('aaa', 'bbb'))) {
		print '
		<div class="portlet-body">
		<p>
		'.$langs->trans("YourCredentialToAccessYourInstanceHasBeenSentByEmail").'
		</p>

		</div>';
	} else {
		$productref = $contract->array_options['options_plan'];
		$productlabel = $productref;

		$tmpproduct = new Product($db);
		$resfetch = $tmpproduct->fetch(0, $productref);
		if ($resfetch > 0) {
			$productlabel = $tmpproduct->label;
		}

		print '<!-- message installation finished -->
		<div class="portlet-body">
		<p>
		'.$langs->trans("YouCanAccessYourInstance", $productlabel).'&nbsp:
		</p>
		<p class="well">
		'.$langs->trans("URL").' : <a href="https://'.$contract->ref_customer.'" target="_blank" rel="noopener">https://'.$contract->ref_customer.'</a>';

		print '<br> '.$langs->trans("Username").' : '.($_SESSION['initialapplogin'] ? '<strong>'.$_SESSION['initialapplogin'].'</strong>' : 'NA').'
		<br> '.$langs->trans("Password").' : ';
		if (!empty($_SESSION['initialapppassword'])) {
			print '<strong id="initialpasswordinstance" data-pass="hidden">'.str_repeat("*", strlen($_SESSION['initialapppassword'])).'</strong>';
			print '&nbsp; &nbsp;';
			print '<i id="initialpasswordinstanceshow" class="fa fa-eye initialpasswordinstancebutton"></i>';
			print '<i id="initialpasswordinstancehide" class="fa fa-eye-slash initialpasswordinstancebutton" style="display:none"></i>';
		} else {
			print 'NA';
		}
		print '
		</p>

		<br>

		<p>
		<a class="btn btn-primary wordbreak" target="_blank" rel="noopener" href="https://'.$contract->ref_customer.'?username='.urlencode($_SESSION['initialapplogin']).'">'.$langs->trans("TakeMeTo", $productlabel).' <span class="fa fa-external-link-alt"></span></a>
		</p>
		<script>
		jQuery(document).ready(function() {
			$(".initialpasswordinstancebutton").on("click", function(){
				if($("#initialpasswordinstance").attr("data-pass") == "hidden") {
					console.log("We show the password");
					$("#initialpasswordinstanceshow").hide();
					$("#initialpasswordinstancehide").show();
					$("#initialpasswordinstance").html("'.$_SESSION['initialapppassword'].'");
					$("#initialpasswordinstance").attr("data-pass","show");
				} else {
					console.log("We hide the password");
					$("#initialpasswordinstanceshow").show();
					$("#initialpasswordinstancehide").hide();
					$("#initialpasswordinstance").html("'.str_repeat("*", strlen($_SESSION['initialapppassword'])).'");
					$("#initialpasswordinstance").attr("data-pass","hidden");
				}
			})
		})
		</script>
		</div>';
	}

	print '
		</div> <!-- END PORTLET -->

        </div>
      </div>
	';
}

$showannouncefordomain = array();
// Detect global announce
if (getDolGlobalString('SELLYOURSAAS_ANNOUNCE_ON') && getDolGlobalString('SELLYOURSAAS_ANNOUNCE')) {
	$showannouncefordomain['_global_'] = 'SELLYOURSAAS_ANNOUNCE';
}
// Detect local announce (per server)
$deploymentserver = new Deploymentserver($db);
foreach ($listofcontractidopen as $tmpcontract) {
	$tmpdomainname = getDomainFromURL($tmpcontract->ref_customer, 2);

	$deploymentserver->fetch(null, $tmpdomainname);
	if (!empty($deploymentserver->servercustomerannouncestatus) && !empty($deploymentserver->servercustomerannounce)) {
		if (empty($conf->cache['message_for_domaine'])) {
			$conf->cache['message_for_domaine'] = array();
		}

		if (empty($conf->cache['message_for_domaine'][$tmpdomainname])) {
			print '<!-- show announce for this deployment server-->'."\n";
			print '<div class="note note-warning">';
			print '<b>'.dol_print_date($deploymentserver->date_modification, 'dayhour').'</b>';
			if ($tmpdomainname != '_global_') {
				print ' - '.$langs->trans("InfoForDomain").' <b>*.'.$tmpdomainname.'</b>';
			}
			print ' : ';
			print '<h4 class="block">';
			$reg=array();
			if (preg_match('/^\((.*)\)$/', $deploymentserver->servercustomerannounce, $reg)) {
				print $langs->trans($reg[1]);
			} else {
				print dolPrintHTML($deploymentserver->servercustomerannounce);
			}
			print '</h4>';
			print '</div>';
		}
		// Add a flag into cache to avoid to show message twice for same domain
		$conf->cache['message_for_domaine'][$tmpdomainname] = 1;
	} elseif (getDolGlobalString('SELLYOURSAAS_ANNOUNCE_ON_'.$tmpdomainname)) {
		$showannouncefordomain[$tmpdomainname] = 'SELLYOURSAAS_ANNOUNCE_'.$tmpdomainname;
	}
}
// If a message to show into setup has been found (for global message or for a given server)
if (!empty($showannouncefordomain)) {
	foreach ($showannouncefordomain as $tmpdomainame => $tmpkey) {
		$sql = "SELECT name, value, tms from ".MAIN_DB_PREFIX."const where name = '".$db->escape($tmpkey)."'";
		$resql=$db->query($sql);
		if ($resql) {
			$obj = $db->fetch_object($resql);
			if ($obj) {
				$datemessage = $db->jdate($obj->tms);

				print '<div class="note note-warning">';
				print '<b>'.dol_print_date($datemessage, 'dayhour').'</b>';
				if ($tmpdomainame != '_global_') {
					print ' - '.$langs->trans("Domain").' <b>'.$tmpdomainame.'</b>';
				}
				print ' : ';
				print '<h4 class="block">';
				$reg=array();
				if (preg_match('/^\((.*)\)$/', $obj->value, $reg)) {
					print $langs->trans($reg[1]);
				} else {
					print $obj->value;
				}
				print '</h4>';
				print '</div>';
			}
			$db->free($resql);
		} else {
			dol_print_error($db);
		}
	}
}

// List of available plans/products (available for customers and resellers)
$arrayofplans=array();
$arrayofplanscode=array();
$sqlproducts = 'SELECT p.rowid, p.ref, p.label, p.price, p.price_ttc, p.duration, pe.availabelforresellers';
$sqlproducts.= ' FROM '.MAIN_DB_PREFIX.'product as p, '.MAIN_DB_PREFIX.'product_extrafields as pe';
$sqlproducts.= ' WHERE p.tosell = 1 AND p.entity = '.((int) $conf->entity);
$sqlproducts.= " AND pe.fk_object = p.rowid AND pe.app_or_option = 'app'";
$sqlproducts.= " AND p.ref NOT LIKE '%DolibarrV1%'";
$sqlproducts.= " AND pe.availabelforresellers = 1";		// despite the name, this is for both customers and resellers
//$sqlproducts.= " AND (p.rowid = ".$planid." OR 1 = 1)";
$sqlproducts.= " ORDER BY pe.position ASC";

$resqlproducts = $db->query($sqlproducts);
if ($resqlproducts) {
	$num = $db->num_rows($resqlproducts);

	$tmpprod = new Product($db);
	$tmpprodchild = new Product($db);
	$i=0;
	$maxcptoptions = 0;
	while ($i < $num) {
		$obj = $db->fetch_object($resqlproducts);
		if ($obj) {
			$tmpprod->fetch($obj->rowid);

			// Check that package is qualified
			/*
			if ($tmpprod->array_options['options_package'] > 0)
			{
				$tmppackage = new Packages($db);
				$tmppackage->fetch($tmpprod->array_options['options_package']);

				if ($tmppackage->restrict_domains)
				{

				}
			}
			*/

			$tmpprod->sousprods = array();
			$tmpprod->get_sousproduits_arbo();
			$tmparray = $tmpprod->get_arbo_each_prod();

			$label = $obj->label;

			$priceinstance=array();
			$priceinstance_ttc=array();

			$priceinstance['fix'] = $obj->price;
			$priceinstance_ttc['fix'] = $obj->price_ttc;
			$priceinstance['user'] = 0;
			$priceinstance_ttc['user'] = 0;
			$priceinstance['options'] = 0;
			$priceinstance_ttc['options'] = 0;
			$cptoptions = 0;

			if (count($tmparray) > 0) {
				foreach ($tmparray as $key => $value) {
					$tmpprodchild->fetch($value['id']);
					if (preg_match('/user/i', $tmpprodchild->ref) || preg_match('/user/i', $tmpprodchild->array_options['options_resource_label'])) {
						$priceinstance['user'] .= $tmpprodchild->price;
						$priceinstance_ttc['user'] .= $tmpprodchild->price_ttc;
					} elseif ($tmpprodchild->array_options['options_app_or_option'] == 'system') {
						// Don't add system services to global price, these are options with calculated quantities
					} else {
						if ($tmpprodchild->array_options['options_app_or_option'] == 'option') {
							$priceinstance['options'] += $tmpprodchild->price;
							$priceinstance_ttc['options'] += $tmpprodchild->price_ttc;
							$arrayofplansmodifyprice[$obj->rowid]["options"][$tmpprodchild->id]["price"] = price2num($tmpprodchild->price, 'MT');
							$cptoptions++;
						}
						$priceinstance['fix'] += $tmpprodchild->price;
						$priceinstance_ttc['fix'] += $tmpprodchild->price_ttc;
					}
				}
			}
			$maxcptoptions = max($maxcptoptions, $cptoptions);
			$pricetoshow = price2num($priceinstance['fix'], 'MT');
			if (empty($pricetoshow)) {
				$pricetoshow = 0;
			}
			$arrayofplans[$obj->rowid]=$label.' ('.price($pricetoshow, 1, $langs, 1, 0, -1, $conf->currency);
			$arrayofplansmodifyprice[$obj->rowid]["label"] = $label;
			$arrayofplansmodifyprice[$obj->rowid]["price"] = price2num($priceinstance['fix'] - $priceinstance['options'], 'MT');
			if ($tmpprod->duration) {
				$arrayofplans[$obj->rowid].=' / '.($tmpprod->duration == '1m' ? $langs->trans("Month") : '');
			}
			if ($priceinstance['user']) {
				$arrayofplans[$obj->rowid].=' + '.price(price2num($priceinstance['user'], 'MT'), 1, $langs, 1, 0, -1, $conf->currency).'/'.$langs->trans("User");
				$arrayofplansmodifyprice[$obj->rowid]["priceuser"] = price2num($priceinstance['user'], 'MT');
				if ($tmpprod->duration) {
					$arrayofplans[$obj->rowid].=' / '.($tmpprod->duration == '1m' ? $langs->trans("Month") : '');
				}
			}
			$arrayofplans[$obj->rowid].=')';
			$arrayofplanscode[$obj->rowid] = $obj->ref;
		}
		$i++;
	}
} else {
	dol_print_error($db);
}


// Show reseller section
if ($mythirdpartyaccount->isareseller && in_array($mode, array('dashboard', 'myresellertools'))) {
	print '
		<!-- Info reseller -->
		<div class="note note-info">
		<h4 class="block"><span class="fa fa-briefcase"></span> '.$langs->trans("YouAreAReseller").'.</h4>
		';

	if (in_array($mode, array('myresellertools'))) {
		print '<span class="opacitymedium">'.$langs->trans("YourURLToCreateNewInstance").':</span><br>';

		$sellyoursaasaccounturl = getDolGlobalString('SELLYOURSAAS_ACCOUNT_URL');
		$sellyoursaasaccounturl = preg_replace('/'.preg_quote(getDomainFromURL(getDolGlobalString('SELLYOURSAAS_ACCOUNT_URL'), 1), '/').'/', getDomainFromURL($_SERVER["SERVER_NAME"], 1), $sellyoursaasaccounturl);

		$urlforpartner = $sellyoursaasaccounturl.'/register.php?partner='.$mythirdpartyaccount->id.'&partnerkey='.md5($mythirdpartyaccount->name_alias);
		print '<input type="text" class="quatrevingtpercent" id="urlforpartner" name="urlforpartner" value="'.$urlforpartner.'" spellcheck="false">';
		print ajax_autoselect("urlforpartner");

		print '<script type="text/javascript" language="javascript">
		jQuery(document).ready(function() {
			jQuery("#spanmorereselleroptions").click(function() {
				console.log("Click on spanmorereselleroptions");
				jQuery("#divmorereselleroptions").toggle();
			});
	        jQuery("#divmorereselleroptions").toggle();
		});
			</script>';

		print '<br><a class="small" id="spanmorereselleroptions" href="#" style="color: #888">'.$langs->trans("OtherOptionsAndParameters").'... <span class="fa fa-angle-down"></span></a><br>';
		print '<div id="divmorereselleroptions" style="display: hidden" class="small">';
		if (is_array($arrayofplans) && count($arrayofplans) > 1) {
			print '&plan=XXX : ';
			print '<span class="opacitymedium">'.$langs->trans("ToForcePlan").', '.$langs->trans("whereXXXcanbe").' '.join(', ', $arrayofplanscode).'</span><br>';
		}
		print '&extcss=mycssurl : <span class="opacitymedium">'.$langs->trans("YouCanUseCSSParameter").'. '.$langs->trans("AnExampleIsAvailableWith").' &extcss='.$sellyoursaasaccounturl.'/dist/css/alt-myaccount-example.css</span><br>';
		print '&disablecustomeremail=1 : <span class="opacitymedium">'.$langs->trans("ToDisableEmailThatConfirmsRegistration").'</span>';

		print '</div>';

		if (getDolGlobalInt("SELLYOURSAAS_RESELLER_ALLOW_CUSTOM_PRICE")) {
			print '<br>';
			print '<span class="opacitymedium small">'.$langs->trans("ForcePricesOfInstances").'</span>';
			print '<form action="'.$_SERVER["PHP_SELF"].'" name="modifyresellerprices" method="POST" >';
			print '<input type="hidden" name="action" value="updateforcepriceinstance">';
			print '<input type="hidden" name="token" value="'.newToken().'">';
			print '<div class="div-table-responsive">';
			print '<table class="noborder small centpercent background-white padding">';
			print '<tr class="liste_titre"><th>';
			print $langs->trans("Label");
			print '</th>';
			print '<th>';
			print $langs->trans("FixPrice");
			print ' ('.$langs->trans("HT").')';
			print '</th>';
			print '<th>';
			print $langs->trans("PricePerUsers");
			print ' ('.$langs->trans("HT").')';
			print '</th>';
			/*
			for ($i=0; $i < $maxcptoptions; $i++) {
				print '<th>';
				print $langs->trans("OptionForcePrice", $i+1);
				print '</th>';
			}*/
			print '<th>';
			print '</th>';
			print '</tr>';

			// Ajout Options price change
			foreach ($arrayofplansmodifyprice as $key => $value) {
				print '<tr class="field_'.$key.' oddeven">';
				print '<td class="maxwidth150 tdoverflowmax200" title="'.dol_escape_htmltag($value['label']).'">';
				print $value["label"];
				print '</td> ';
				if ($action == 'editproperty' && $key == $propertykey) {
					print '<input type="hidden" name="priceproductid" value="'.$key.'">';
					print '<input type="hidden" name="mode" value="'.$mode.'">';
					print '<td>';
					print '<input class="flat field_price maxwidth50" type="text" id="field_price_'.$mythirdpartyaccount->id."_".$key.'" name="field_price_'.$mythirdpartyaccount->id."_".$key.'" value="'.(price(getDolGlobalString("SELLYOURSAAS_RESELLER_FIX_PRICE_".$mythirdpartyaccount->id."_".$key) ?: $value["price"]).'"><span>').$langs->getCurrencySymbol($conf->currency).'<span>';
					print '</td>';
					print '<td>';
					if (isset($value["priceuser"])) {
						print '<input class="flat field_price maxwidth50" type="text" id="field_priceuser_'.$mythirdpartyaccount->id."_".$key.'" name="field_priceuser_'.$mythirdpartyaccount->id."_".$key.'"value="'.(price(getDolGlobalString("SELLYOURSAAS_RESELLER_PRICE_PER_USER_".$mythirdpartyaccount->id."_".$key) ?: $value["priceuser"]).'"><span>').$langs->getCurrencySymbol($conf->currency).'</span>';
					}
					print '</td>';
					/*if (isset($value["options"])) {
						foreach ($value["options"] as $id => $data) {
							print '<td>';
							print '<input class="flat field_price maxwidth50" type="text" id="field_price_option_'.$id.'_'.$mythirdpartyaccount->id."_".$key.'" name="field_price_option_'.$id.'_'.$mythirdpartyaccount->id."_".$key.'"value="'.(price(getDolGlobalString("SELLYOURSAAS_RESELLER_PRICE_OPTION_".$id."_".$mythirdpartyaccount->id."_".$key) ?: $data["price"]).'"><span>').$langs->getCurrencySymbol($conf->currency).'</span>';
							print '</td>';
						}
					} else {
						for ($i=0; $i < $maxcptoptions; $i++) {
							print '<td></td>';
						}
					}*/
					print '<td class="center maxwidth100">';
					print '<input class="button smallpaddingimp btn green-haze btn-circle" type="submit" name="edit" value="'.$langs->trans("Save").'" style="margin: 2px;">';
					print '<input class="button button-cancel smallpaddingimp btn green-haze btn-circle" type="submit" name="cancel" value="'.$langs->trans("Cancel").'">';
					print '</td>';
				} else {
					print '<td>';
					print '<span>';
					print dol_escape_htmltag(price(getDolGlobalString("SELLYOURSAAS_RESELLER_FIX_PRICE_".$mythirdpartyaccount->id."_".$key) ?: $value["price"])).$langs->getCurrencySymbol($conf->currency).'&nbsp;';
					print '</span>';
					print '</td>';
					print '<td>';
					if (isset($value["priceuser"])) {
						print dol_escape_htmltag(price(getDolGlobalString("SELLYOURSAAS_RESELLER_PRICE_PER_USER_".$mythirdpartyaccount->id."_".$key) ?: $value["priceuser"])).$langs->getCurrencySymbol($conf->currency);
					}
					print '</td>';
					/*if (isset($value["options"])) {
						foreach ($value["options"] as $id => $data) {
							print '<td>';
							print dol_escape_htmltag(price(getDolGlobalString("SELLYOURSAAS_RESELLER_PRICE_OPTION_".$id."_".$mythirdpartyaccount->id."_".$key) ?: $data["price"])).$langs->getCurrencySymbol($conf->currency);
							print '</td>';
						}
					} else {
						for ($i=0; $i < $maxcptoptions; $i++) {
							print '<td></td>';
						}
					}*/
					print '<td class="center">';
					print '<a class="editfielda reposition marginleftonly marginrighttonly paddingright paddingleft" href="'.$_SERVER["PHP_SELF"].'?action=editproperty&token='.newToken().'&mode='.$mode.'&propertykey='.urlencode($key).'">'.img_edit().'</a>';
					print '<a class="resetfielda reposition marginleftonly marginrighttonly paddingright paddingleft" href="'.$_SERVER["PHP_SELF"].'?action=resetproperty&token='.newToken().'&mode='.$mode.'&propertykey='.urlencode($key).'" title="'.dol_escape_htmltag($langs->trans("ResetToRecommendedValue")).'">'.img_picto('', 'eraser', 'class="paddingrightonly" style="color: #444;"').'</a>';
					print '</td>';
				}
				print '</tr>';
			}
			print '</table></div>';

			print '</form>';
		}

		print '<br>';
		$urformycustomerinstances = '<strong>'.$langs->transnoentitiesnoconv("MyCustomersBilling").'</strong>';
		print str_replace('{s1}', $urformycustomerinstances, $langs->trans("YourCommissionsAppearsInMenu", $mythirdpartyaccount->array_options['options_commission'], '{s1}'));
	} else {
		print '<span class="opacitymedium">'.$langs->trans("GoToYourResellerMenuTogetInformation", $langs->transnoentitiesnoconv("ResellerArea")).'.</span><br>';
	}

	print '
		</div>
	';

	if ($action == 'resetproperty') {
		$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?mode='.$mode.'&propertykey='.$propertykey, $langs->trans('ResetForcedPrice'), $langs->trans('ConfirmResetForcedPrice'), 'resetpropertyconfirm', '', 0, 1);
		print $formconfirm;
	}
}


// Show module provider section
if (!empty($mythirdpartyaccount->context['isamoduleprovider']) && in_array($mode, array('mymoduleprovidertools'))) {
	print '
		<!-- Info module provider -->
		<div class="note note-info">
		<h4 class="block"><span class="fa fa-briefcase"></span> '.$langs->trans("YouAreAModuleProvider").'.</h4>
		';
	print '<span class="opacitymedium">'.$langs->trans("YouAreTheProviderOfTheFollowingModules").':</span><br>';
	foreach ($mythirdpartyaccount->context['isamoduleprovider'] as $id => $val) {
		$tmpproduct = new Product($db);
		$tmpproduct->fetch($id);
		print '- '.$tmpproduct->ref.($tmpproduct->label != $tmpproduct->ref ? ' '.$tmpproduct->label : '').' &nbsp; - &nbsp; <span class="small opacitymedium">'.$langs->trans("SellingPriceHT").'</span> = '.price($tmpproduct->price, 0, '', 1, -1, -1, $conf->currency).' / '.$langs->trans("month").'<br>';
	}
	print '</div>';
}

// Fill array of company payment modes
$arrayofcompanypaymentmode = array();
$sql = 'SELECT rowid, default_rib FROM '.MAIN_DB_PREFIX."societe_rib";
$sql.= " WHERE type in ('ban', 'card', 'paypal')";
$sql.= " AND fk_soc = ".((int) $mythirdpartyaccount->id);
$sql.= " AND (type = 'ban' OR (type = 'card' AND status = ".((int) $servicestatusstripe).") OR (type = 'paypal' AND status = ".((int) $servicestatuspaypal)."))";
$sql.= " ORDER BY default_rib DESC, tms DESC";

$resql = $db->query($sql);
if ($resql) {
	$num_rows = $db->num_rows($resql);
	if ($num_rows) {
		$i=0;
		while ($i < $num_rows) {
			$obj = $db->fetch_object($resql);
			if ($obj) {
				if ($obj->default_rib != 1) {
					continue;
				}	// Keep the default payment mode only

				$companypaymentmodetemp = new CompanyPaymentMode($db);
				$companypaymentmodetemp->fetch($obj->rowid);

				$arrayofcompanypaymentmode[] = $companypaymentmodetemp;
			}
			$i++;
		}
	}
}
$atleastonepaymentmode = (count($arrayofcompanypaymentmode) > 0 ? 1 : 0);
$nbpaymentmodeok = count($arrayofcompanypaymentmode);


// Fill var to count nb of customer instances
$nbofinstances = 0;
$nbofinstancesinprogress = 0;
$nbofinstancesdone = 0;
$nbofinstancessuspended = 0;
foreach ($listofcontractid as $contractid => $contract) {
	if ($contract->array_options['options_deployment_status'] == 'undeployed') {
		continue;
	}
	if ($contract->array_options['options_deployment_status'] == 'processing') {
		$nbofinstances++;
		$nbofinstancesinprogress++;
		continue;
	}

	$suspended = 0;
	foreach ($contract->lines as $keyline => $line) {
		if ($line->statut == ContratLigne::STATUS_CLOSED && $contract->array_options['options_deployment_status'] != 'undeployed') {
			$suspended = 1;
			break;
		}
	}

	$nbofinstances++;
	if ($suspended) {
		$nbofinstancessuspended++;
	} else {
		if (!preg_match('/^http/i', $contract->array_options['options_suspendmaintenance_message'])) {
			$nbofinstancesdone++;
		}
	}
}

$nboftickets = $langs->trans("SoonAvailable");


// Analyse list of child instances for resellers
$nbofinstancesreseller = 0;
$nbofinstancesinprogressreseller = 0;
$nbofinstancesdonereseller = 0;
$nbofinstancessuspendedreseller = 0;
if ($mythirdpartyaccount->isareseller && count($listofcontractidreseller)) {
	// Fill var to count nb of instances
	foreach ($listofcontractidreseller as $contractid => $contract) {
		if ($contract->array_options['options_deployment_status'] == 'undeployed') {
			continue;
		}
		if ($contract->array_options['options_deployment_status'] == 'processing') {
			$nbofinstancesreseller++;
			$nbofinstancesinprogressreseller++;
			continue;
		}

		$suspended = 0;
		foreach ($contract->lines as $keyline => $line) {
			if ($line->statut == ContratLigne::STATUS_CLOSED && $contract->array_options['options_deployment_status'] != 'undeployed') {
				$suspended = 1;
				break;
			}
		}

		$nbofinstancesreseller++;
		if ($suspended) {
			$nbofinstancessuspendedreseller++;
		} else {
			if (!preg_match('/^http/i', $contract->array_options['options_suspendmaintenance_message'])) {
				$nbofinstancesdonereseller++;
			}
		}
	}
}

// Analyse list of child instances for module providers
$nbofinstancesmodules = 0;
$nbofinstancesinprogressmodules = 0;
$nbofinstancesdonemodules = 0;
$nbofinstancessuspendedmodules = 0;
if (!empty($mythirdpartyaccount->context['isamoduleprovider']) && count($listofcontractidmodulesupplier)) {
	// Fill var to count nb of instances
	foreach ($listofcontractidmodulesupplier as $contractid => $contract) {
		if ($contract->array_options['options_deployment_status'] == 'undeployed') {
			continue;
		}
		if ($contract->array_options['options_deployment_status'] == 'processing') {
			$nbofinstancesmodules++;
			$nbofinstancesinprogressmodules++;
			continue;
		}

		$suspended = 0;
		foreach ($contract->lines as $keyline => $line) {
			if ($line->statut == ContratLigne::STATUS_CLOSED && $contract->array_options['options_deployment_status'] != 'undeployed') {
				$suspended = 1;
				break;
			}
		}

		$nbofinstancesmodules++;
		if ($suspended) {
			$nbofinstancessuspendedmodules++;
		} else {
			if (!preg_match('/^http/i', $contract->array_options['options_suspendmaintenance_message'])) {
				$nbofinstancesdonemodules++;
			}
		}
	}
}


$atleastonecontractwithtrialended = 0;
$atleastonepaymentinerroronopeninvoice = 0;
$atleastoneinvoicedisputed = 0;


// Show warnings
if (empty($welcomecid)
	&& !in_array($mode, array('myresellertools', 'mycustomerinstances', 'mycustomerbilling', 'mymoduleprovidertools', 'mymodulecustomerinstances', 'mymodulecustomerbilling'))
	&& !in_array($action, array('instanceverification', 'autoupgrade'))) {
	// Show warnings on invoice dispute
	$sql = 'SELECT f.rowid, f.ref, f.datef, f.datec, f.date_lim_reglement as date_due, f.dispute_status';
	$sql .= ' FROM '.MAIN_DB_PREFIX.'facture as f, '.MAIN_DB_PREFIX.'facture_extrafields as fe';
	$sql .= ' WHERE fe.fk_object = f.rowid AND f.fk_soc = '.((int) $mythirdpartyaccount->id);
	$sql .= ' AND dispute_status = 1';	// dispute open
	$sql .= ' ORDER BY f.datef';
	$sql .= ' LIMIT 100';

	$resql = $db->query($sql);
	if ($resql) {
		$num_rows = $db->num_rows($resql);
		$i=0;
		if ($num_rows) {
			$atleastoneinvoicedisputed++;
			$listofreftoshow = '';

			while ($obj = $db->fetch_object($resql)) {
				$listofreftoshow .= ($listofreftoshow ? ', ' : $listofreftoshow).$obj->ref.' ('.dol_print_date($db->jdate($obj->datec), 'day', 'gmt').')';
			}

			if ($listofreftoshow) {
				print '
					<!-- Warnings disputed -->
					<div class="note note-warning note-disputed">
					<h4 class="block">'.$langs->trans("InvoicePaymentDisputedMessage", $listofreftoshow).'</h4>
					</div>
				';
			}
		}
	} else {
		dol_print_error($db);
	}


	$companypaymentmode = new CompanyPaymentMode($db);
	$result = $companypaymentmode->fetch(0, null, $mythirdpartyaccount->id);

	foreach ($listofcontractid as $contractid => $contract) {
		if (in_array($mode, array('mycustomerinstances', 'mycustomerbilling'))) {
			continue;
		}
		if (in_array($mode, array('mymodulecustomerinstances', 'mymodulecustomerbilling'))) {
			continue;
		}
		if ($contract->array_options['options_deployment_status'] == 'undeployed') {
			continue;
		}

		$delaybeforeendoftrial = 0;
		$isAPayingContract = sellyoursaasIsPaidInstance($contract);		// At least one template or final invoice
		$isASuspendedContract = sellyoursaasIsSuspended($contract);		// Is suspended or not ?
		$tmparray = sellyoursaasGetExpirationDate($contract, 1);
		$expirationdate = $tmparray['expirationdate'];					// End of date of service

		$messageforinstance=array();

		if (! $isAPayingContract && $contract->array_options['options_date_endfreeperiod'] > 0) {
			$dateendfreeperiod = $contract->array_options['options_date_endfreeperiod'];
			if (! is_numeric($dateendfreeperiod)) {
				$dateendfreeperiod = dol_stringtotime($dateendfreeperiod);
			}
			$delaybeforeendoftrial = ($dateendfreeperiod - $now);
			$delayindays = round($delaybeforeendoftrial / 3600 / 24);

			if (empty($atleastonepaymentmode)) {
				if ($delaybeforeendoftrial > 0) {
					// Trial not yet expired
					if (! $isASuspendedContract) {
						// XDaysBeforeEndOfTrial
						print '
							<!-- XDaysBeforeEndOfTrial -->
							<div class="note note-warning">
							<h4 class="block">'.str_replace('{s1}', '<span class="wordbreak">'.$contract->ref_customer.'</span>', $langs->trans("XDaysBeforeEndOfTrial", abs($delayindays), '{s1}')).' !';
						if (getDolGlobalInt('SELLYOURSAAS_ENABLE_FREE_PAYMENT_MODE')) {
							print '<br><span class="small">'.$langs->trans("XDaysBeforeEndOfTrialNoteForFreeMode").'</span>';
						}
						print '</h4>';
						if ($mode != 'registerpaymentmode') {
							print '<p class="pforbutton">';
							if ($contract->total_ht > 0) {
								// Links to add a payment and to switch to the instance
								print '<a href="'.$_SERVER["PHP_SELF"].'?mode=registerpaymentmode&backtourl='.urlencode($_SERVER["PHP_SELF"].'?mode='.$mode).'" class="btn btn-warning wordbreak marginrightonly">';
								print $langs->trans("AddAPaymentMode");
								print '</a>';
							} elseif (getDolGlobalInt('SELLYOURSAAS_ENABLE_FREE_PAYMENT_MODE')) {
								$daybeforeendoftrial = getDolGlobalInt('SELLYOURSAAS_NBDAYS_BEFORE_TRIAL_END_FOR_SOFT_ALERT');
								if ($delaybeforeendoftrial <= (($daybeforeendoftrial + 1) * 3600 * 24)) {	// We add 1 to be sure that link is visible before we send the soft email remind
									// Link to validate definitely instance
									print '<a href="'.$_SERVER["PHP_SELF"].'?mode=instances&action=validatefreemode&token='.newToken().'&contractid='.$contract->id.'#contractid'.$contract->id.'" class="btn btn-warning wordbreak marginrightonly">';
									print $langs->trans("ConfirmInstanceValidationToAvoidSuspensionAfterTrial");
									print '</a>';
								} else {
									print '<!-- Button to validate definitely instance will appears '.$daybeforeendoftrial.' days before end of trial -->';
								}
							}
							print '<a class="btn btn-primary wordbreak" target="_blank" rel="noopener" href="https://'.$contract->ref_customer.'">'.$langs->trans("TakeMeToApp").' <span class="fa fa-external-link-alt"></span></a>';
							print '</p>';
						}
						print '
							</div>
						';
					} else {
						// TrialInstanceWasSuspended
						print '
							<!-- TrialInstanceWasSuspended -->
							<div class="note note-warning">
							<h4 class="block">'.str_replace('{s1}', '<span class="wordbreak">'.$contract->ref_customer.'</span>', $langs->trans("TrialInstanceWasSuspended", '{s1}')).' !</h4>';
						if ($mode != 'registerpaymentmode') {
							$s = '';
							if ($contract->total_ht > 0) {
								$s .= '<a href="'.$_SERVER["PHP_SELF"].'?mode=registerpaymentmode&backtourl='.urlencode($_SERVER["PHP_SELF"].'?mode='.$mode).'" class="btn btn-warning wordbreak marginrightonly">';
								$s .= $langs->trans("AddAPaymentModeToRestoreInstance");
								$s .= '</a>';
							} elseif (getDolGlobalInt('SELLYOURSAAS_ENABLE_FREE_PAYMENT_MODE') && $delaybeforeendoftrial < 7) {
								// Link to validate definitely instance
								$s .= '<a href="'.$_SERVER["PHP_SELF"].'?mode=instances&action=validatefreemode&token='.newToken().'&contractid='.$contract->id.'#contractid'.$contract->id.'" class="btn btn-warning wordbreak marginrightonly">';
								$s .= $langs->trans("ConfirmInstanceValidationToRestoreInstance");
								$s .= '</a>';
							}
							//$s .= '<a class="btn btn-primary wordbreak" target="_blank" rel="noopener" href="https://'.$contract->ref_customer.'">'.$langs->trans("TakeMeToApp").' <span class="fa fa-external-link-alt"></span></a>';
							if ($s) {
								print '<p class="pforbutton">';
								print $s;
								print '</p>';
							}
						}
						print '
							</div>
						';
					}
				} else {
					// Trial expired
					$atleastonecontractwithtrialended++;

					$messageforinstance[$contract->ref_customer] = 1;

					// XDaysAfterEndOfTrial
					print '
						<!-- XDaysAfterEndOfTrial -->
						<div class="note note-warning">
						<h4 class="block">'.str_replace('{s1}', '<span class="wordbreak">'.$contract->ref_customer.'</span>', $langs->trans("XDaysAfterEndOfTrial", '{s1}', abs($delayindays))).' !</h4>';
					if ($mode != 'registerpaymentmode') {
						$s = '';
						if ($contract->total_ht > 0) {
							$s .= '<a href="'.$_SERVER["PHP_SELF"].'?mode=registerpaymentmode&backtourl='.urlencode($_SERVER["PHP_SELF"].'?mode='.$mode).'" class="btn btn-warning wordbreak marginrightonly">';
							if (! $isASuspendedContract) {
								$s .= $langs->trans("AddAPaymentMode");
							} else {
								$s .= $langs->trans("AddAPaymentModeToRestoreInstance");
							}
							$s .= '</a>';
						} elseif (getDolGlobalInt('SELLYOURSAAS_ENABLE_FREE_PAYMENT_MODE') && $delaybeforeendoftrial < 7) {
							// Link to validate definitely instance
							$s .= '<a href="'.$_SERVER["PHP_SELF"].'?mode=instances&action=validatefreemode&token='.newToken().'&contractid='.$contract->id.'#contractid'.$contract->id.'" class="btn btn-warning wordbreak marginrightonly">';
							if (! $isASuspendedContract) {
								$s .= $langs->trans("ConfirmInstanceValidationToAvoidSuspensionAfterTrial");
							} else {
								$s .= $langs->trans("ConfirmInstanceValidationToRestoreInstance");
							}
							$s .= '</a>';
						}
						if (! $isASuspendedContract) {
							$s .= '<a class="btn btn-primary wordbreak" target="_blank" rel="noopener" href="https://'.$contract->ref_customer.'">'.$langs->trans("TakeMeToApp").' <span class="fa fa-external-link-alt"></span></a>';
						}
						if ($s) {
							print '<p class="pforbutton">';
							print $s;
							print '</p>';
						}
					}
					print '
						</div>
					';
				}
			} else {
				// If there is at least one payment mode for customer
				if (!preg_match('/^http/i', $contract->array_options['options_suspendmaintenance_message'])) {
					// If not a redirect instance
					if ($delaybeforeendoftrial > 0) {
						// Trial not yet expired
						if ($contract->array_options['options_deployment_status'] != 'processing') {
							//$firstline = reset($contract->lines);
							if ($contract->total_ht > 0) {
								print '
									<!-- XDaysBeforeEndOfTrialPaymentModeSet -->
									<div class="note note-info">
									<h4 class="block">'.$langs->trans("XDaysBeforeEndOfTrialPaymentModeSet", abs($delayindays), $contract->ref_customer).'</h4>
									</div>
								';
							} else {
								// If amount is 0 in contract, explain that instance will be destroyed at end of trial
								print '
									<!-- XDaysBeforeEndOfTrialForAlwaysFreeInstance -->
									<div class="note note-info">
									<h4 class="block">'.$langs->trans("XDaysBeforeEndOfTrialForAlwaysFreeInstance", abs($delayindays), $contract->ref_customer).'</h4>
									</div>
								';
							}
						}
					} else {
						// Trial expired
						$atleastonecontractwithtrialended++;
						if ($contract->total_ht > 0) {
							print '
								<!-- XDaysAfterEndOfTrialPaymentModeSet -->
								<div class="note note-info">
								<h4 class="block">'.$langs->trans("XDaysAfterEndOfTrialPaymentModeSet", $contract->ref_customer, abs($delayindays)).'</h4>
								</div>
							';
						} else {
							print '
								<!-- XDaysAfterEndOfTrialForAlwaysFreeInstance -->
								<div class="note note-info">
								<h4 class="block">'.$langs->trans("XDaysAfterEndOfTrialForAlwaysFreeInstance", $contract->ref_customer, abs($delayindays)).'</h4>
								</div>
							';
						}
					}
				}
			}
		}

		if ($isASuspendedContract) {
			if (empty($messageforinstance[$contract->ref_customer])		// If warning for 'expired trial' not already shown
				&& $delaybeforeendoftrial <= 0) {							// If trial has expired
				if (empty($contract->array_options['options_suspendmaintenance_message']) || !preg_match('/^http/i', $contract->array_options['options_suspendmaintenance_message'])) {
					$delayafterexpiration = ($now - $expirationdate);
					$delayindays = round($delayafterexpiration / 3600 / 24);
					$delaybeforeundeployment = max(0, ($atleastonepaymentmode ? getDolGlobalInt('SELLYOURSAAS_NBDAYS_AFTER_EXPIRATION_BEFORE_PAID_UNDEPLOYMENT') : getDolGlobalInt('SELLYOURSAAS_NBDAYS_AFTER_EXPIRATION_BEFORE_TRIAL_UNDEPLOYMENT')) - $delayindays);

					print '<!-- XDaysAfterEndOfPeriodInstanceSuspended '.$delayindays.' -->'."\n";
					print '<div class="note note-warning">'."\n";
					print '		<h4 class="block">'."\n";
					if ($delayindays >= 0) {
						if (getDolGlobalInt('SELLYOURSAAS_ENABLE_FREE_PAYMENT_MODE')) {
							print $langs->trans("XDaysAfterEndOfPeriodInstanceSuspendedFree", $contract->ref_customer, abs($delayindays), $delaybeforeundeployment);
						} else {
							print $langs->trans("XDaysAfterEndOfPeriodInstanceSuspended", $contract->ref_customer, abs($delayindays), $delaybeforeundeployment);
						}
					} else {
						if (getDolGlobalInt('SELLYOURSAAS_ENABLE_FREE_PAYMENT_MODE')) {
							print $langs->trans("BeforeEndOfPeriodInstanceSuspendedFree", $contract->ref_customer, $delaybeforeundeployment);
						} else {
							print $langs->trans("BeforeEndOfPeriodInstanceSuspended", $contract->ref_customer, $delaybeforeundeployment);
						}
					}
					if (getDolGlobalInt('SELLYOURSAAS_ENABLE_FREE_PAYMENT_MODE')) {
						// TODO LMR Add link to renew its free instance (same link than the one received by email at end of trial)...
					} else {
						if (empty($atleastonepaymentmode)) {
							print '<p class="pforbutton margintop nomarginbottom">';
							print '<a class="paddingtop" href="'.$_SERVER["PHP_SELF"].'?mode=registerpaymentmode&backtourl='.urlencode($_SERVER["PHP_SELF"].'?mode='.$mode).'">'.$langs->trans("AddAPaymentModeToRestoreInstance").'</a>';
							print '</p>';
						} elseif (GETPOST('mode', 'alpha') != 'registerpaymentmode') {
							print '<p class="pforbutton margintop nomarginbottom">';
							print $langs->trans("IfInstanceWaSuspendedBecauseOrPaymentErrors").' : <a href="'.$_SERVER["PHP_SELF"].'?mode=registerpaymentmode&backtourl='.urlencode($_SERVER["PHP_SELF"].'?mode='.$mode).'">'.$langs->trans("FixPaymentModeToRestoreInstance").'</a>';
							print '</p>';
						}
					}
					print '     </h4>'."\n";
					print '</div>'."\n";
				}
			}
		} elseif ($isAPayingContract && $expirationdate > 0) {
			$delaybeforeexpiration = ($expirationdate - $now);
			$delayindays = round($delaybeforeexpiration / 3600 / 24);

			if ($delayindays < 0) {	// Expired
				$hasOpenInvoice = sellyoursaasHasOpenInvoices($contract);
				if (! $hasOpenInvoice) {	// If there is open invoices, having end date not renewed is normal, so we do not show warning.
					print '
							<!-- XDaysAfterEndOfPeriodPaymentModeSet -->
							<div class="note note-warning">
							<h4 class="block">';
					print $langs->trans("XDaysAfterEndOfPeriodPaymentModeSet", $contract->ref_customer, abs($delayindays));
					if (getDolGlobalInt('SELLYOURSAAS_ENABLE_FREE_PAYMENT_MODE')) {
						print $langs->trans("XDaysAfterEndOfPeriodPaymentModeSet2Free");
					} else {
						print $langs->trans("XDaysAfterEndOfPeriodPaymentModeSet2");
					}
					print '</h4>
							</div>
						';
				}
			}
		}
	}

	// Test if there is a payment error, if yes, ask to fix payment data
	$sql = 'SELECT f.rowid, ee.id as eid, ee.code, ee.label, ee.extraparams FROM '.MAIN_DB_PREFIX.'facture as f';
	$sql.= ' INNER JOIN '.MAIN_DB_PREFIX."actioncomm as ee ON ee.fk_element = f.rowid AND ee.elementtype = 'invoice'";
	$sql.= " AND (ee.code LIKE 'AC_PAYMENT_%_KO' OR ee.label = 'Cancellation of payment by the bank')";		// See also into sellyoursaasIsPaymentKo
	$sql.= ' WHERE f.fk_soc = '.((int) $mythirdpartyaccount->id).' AND f.paye = 0';
	$sql.= ' ORDER BY ee.datep DESC';

	$resql = $db->query($sql);
	if ($resql) {
		$num_rows = $db->num_rows($resql);
		$i=0;
		if ($num_rows) {
			$atleastonepaymentinerroronopeninvoice++;

			$obj = $db->fetch_object($resql);
			$labelerror = $obj->extraparams;
			if (empty($labelerror)) {
				$labelerror = (empty($obj->label) ? $langs->transnoentities("UnknownError") : $obj->label).' - '.$langs->transnoentities("Event").' '.$obj->eid;
			}

			// There is at least one payment error
			if ($obj->label == 'Cancellation of payment by the bank') {
				print '
						<div class="note note-warning note-cancelbythebank">
						<h4 class="block">'.$langs->trans("SomeOfYourPaymentFailed", $langs->transnoentitiesnoconv('PaymentChargedButReversedByBank')).'</h4>
						</div>
					';
			} elseif (preg_match('/PAYMENT_ERROR_INSUFICIENT_FUNDS/i', $obj->extraparams)) {
				print '
						<div class="note note-warning note-insuficientfunds">
						<h4 class="block">'.$langs->trans("SomeOfYourPaymentFailedINSUFICIENT_FUNDS", $labelerror).'</h4>
						</div>
					';
			} else {
				print '
						<div class="note note-warning note-someofyourpaymentfailed">
						<h4 class="block">'.$langs->trans("SomeOfYourPaymentFailed", $labelerror).'</h4>
						</div>
					';
			}
		}
	} else {
		dol_print_error($db);
	}
}


// Include mode with php template
if (! empty($mode)) {
	$fullpath = dol_buildpath("/sellyoursaas/myaccount/tpl/".$mode.".tpl.php");
	if (file_exists($fullpath)) {
		include $fullpath;
	}
}


print '
	</div>


	<!-- Bootstrap core JavaScript for menu popup
	================================================== -->
	<!-- Placed at the end of the document so the pages load faster -->
	<script src="dist/js/popper.min.js"></script>
	<script src="dist/js/bootstrap.min.js"></script>
	<script src="dist/js/flowJs/flow.js"></script>

';


llxFooter();

$db->close();
