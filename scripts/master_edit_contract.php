#!/usr/bin/php
<?php
/* Copyright (C) 2026 Laurent Destailleur	<eldy@users.sourceforge.net>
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
 * or see http://www.gnu.org/
 *
 * Check or update an extrafield (password_os or password_db) of the contract of an instance,
 * from the instance name (ref_customer). The osu* login (username_os) and the
 * server hosting the instance (hostname_os) are read from the contract.
 * This script is ran on the master server, launched by the ansible playbook
 * change_contract.yml itself launched by desktop_admin_osusers.php
 */

/**
 *	\file       sellyoursaas/scripts/master_edit_contract.php
 *	\ingroup    sellyoursaas
 *	\brief      Script to check or update an extrafield (password_os or password_db) of the contract of an instance
 */

if (!defined('NOREQUIREDB')) {
	define('NOREQUIREDB', '1');
}					// Do not create database handler $db
if (!defined('NOSESSION')) {
	define('NOSESSION', '1');
}
if (!defined('NOREQUIREVIRTUALURL')) {
	define('NOREQUIREVIRTUALURL', '1');
}

$sapi_type = php_sapi_name();
$script_file = basename(__FILE__);
$path = dirname(__FILE__).'/';

// Test if batch mode
if (substr($sapi_type, 0, 3) == 'cgi') {
	echo "Error: You are using PHP for CGI. To execute ".$script_file." from command line, you must use PHP for CLI mode.\n";
	exit;
}

// Global variables
$version='1.0';
$error=0;

$instance=isset($argv[1]) ? $argv[1] : '';
$field=isset($argv[2]) ? $argv[2] : '';
$mode=isset($argv[3]) ? $argv[3] : '';

// Protection: only these extrafields can be edited by this script
$allowedfields = array('password_os', 'password_db');

// Include Dolibarr environment
@set_time_limit(0);							// No timeout for this script
define('EVEN_IF_ONLY_LOGIN_ALLOWED', 1);		// Set this define to 0 if you want to lock your script when dolibarr setup is "locked to admin user only".

// Read /etc/sellyoursaas.conf file just for $dolibarrdir
$dolibarrdir='';
$fp = @fopen('/etc/sellyoursaas.conf', 'r');
// Add each line to an array
if ($fp) {
	$array = explode("\n", fread($fp, filesize('/etc/sellyoursaas.conf')));
	foreach ($array as $val) {
		$tmpline=explode("=", $val);
		if ($tmpline[0] == 'dolibarrdir') {
			$dolibarrdir = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $tmpline[1]);
		}
	}
}
if (empty($dolibarrdir)) {
	print "Failed to find 'dolibarrdir' entry into /etc/sellyoursaas.conf file\n";
	exit(-1);
}

// Load Dolibarr environment
$res=0;
// Try master.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp=empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];$tmp2=realpath(__FILE__); $i=strlen($tmp)-1; $j=strlen($tmp2)-1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i]==$tmp2[$j]) {
	$i--;
	$j--;
}
if (! $res && $i > 0 && file_exists(substr($tmp, 0, ($i+1))."/master.inc.php")) {
	$res=@include substr($tmp, 0, ($i+1))."/master.inc.php";
}
if (! $res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i+1)))."/master.inc.php")) {
	$res=@include dirname(substr($tmp, 0, ($i+1)))."/master.inc.php";
}
if (! $res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i+1)))."/master.inc.php")) {
	$res=@include dirname(substr($tmp, 0, ($i+1)))."/master.inc.php";
}
// Try master.inc.php using relative path
if (! $res && file_exists("../master.inc.php")) {
	$res=@include "../master.inc.php";
}
if (! $res && file_exists("../../master.inc.php")) {
	$res=@include "../../master.inc.php";
}
if (! $res && file_exists("../../../master.inc.php")) {
	$res=@include "../../../master.inc.php";
}
if (! $res && file_exists("../../../../master.inc.php")) {
	$res=@include "../../../../master.inc.php";
}
if (! $res && file_exists(__DIR__."/../../master.inc.php")) {
	$res=@include __DIR__."/../../master.inc.php";
}
if (! $res && file_exists(__DIR__."/../../../master.inc.php")) {
	$res=@include __DIR__."/../../../master.inc.php";
}
if (! $res && file_exists($dolibarrdir."/htdocs/master.inc.php")) {
	$res=@include $dolibarrdir."/htdocs/master.inc.php";
}
if (! $res) {
	print("Include of master fails\n");
	exit(-1);
}

/**
 * @var DoliDB $db
 * @var Conf $conf
 * @var User $user
 * @var Translate $langs
 * @var HookManager $hookmanager
 */
// $user has been created but empty.
// Opened $db handler to database will be closed at end of file.

dol_include_once("/sellyoursaas/core/lib/sellyoursaas.lib.php");


// Read /etc/sellyoursaas.conf file
$databasehost='localhost';
$databaseport='3306';
$database='';
$databaseuser='sellyoursaas';
$databasepass='';
$master_unique_id = '';
$fp = @fopen('/etc/sellyoursaas.conf', 'r');
// Add each line to an array
if ($fp) {
	$array = explode("\n", fread($fp, filesize('/etc/sellyoursaas.conf')));
	foreach ($array as $val) {
		$tmpline=explode("=", $val);
		if ($tmpline[0] == 'databasehost') {
			$databasehost = $tmpline[1];
		}
		if ($tmpline[0] == 'databaseport') {
			$databaseport = $tmpline[1];
		}
		if ($tmpline[0] == 'database') {
			$database = $tmpline[1];
		}
		if ($tmpline[0] == 'databaseuser') {
			$databaseuser = $tmpline[1];
		}
		if ($tmpline[0] == 'databasepass') {
			$databasepass = $tmpline[1];
		}
		if ($tmpline[0] == 'master_unique_id') {
			$master_unique_id = dol_string_nospecial($tmpline[1]);
		}
	}
} else {
	print "Failed to open /etc/sellyoursaas.conf file\n";
	exit;
}



/*
 *	Main
 */

$dbmaster=getDoliDBInstance('mysqli', $databasehost, $databaseuser, $databasepass, $database, $databaseport);
if ($dbmaster->error) {
	dol_print_error($dbmaster, "host=".$databasehost.", port=".$databaseport.", user=".$databaseuser.", databasename=".$database.", ".$dbmaster->error);
	exit;
}
if ($dbmaster) {
	$conf->setValues($dbmaster);
}
if (empty($db)) {
	$db=$dbmaster;
}

if (empty($instance) || empty($field) || empty($mode) || ! in_array($mode, array('check', 'confirm'))) {
	print "Check or update an extrafield of the contract of an instance.\n";
	print "Usage: $script_file instance field (check|confirm)\n";
	print "\n";
	print "  instance   Full name of the instance (ref_customer of the contract, e.g. myinstance.with1.example.com).\n";
	print "             The osu* login (username_os) and the server (hostname_os) are read from the contract.\n";
	print "  field      Name of the extrafield to edit. Only these fields are allowed: ".implode(', ', $allowedfields)."\n";
	print "  check      Only check that the contract exists and print its username_os, hostname_os and\n";
	print "             deployment server domain (lines USERNAME_OS=..., HOSTNAME_OS=... and DEPLOYMENT_SERVER=...\n";
	print "             are output for the caller to parse).\n";
	print "  confirm    Update the extrafield with the new value read from stdin\n";
	print "\n";
	print "Example: $script_file myinstance.with1.example.com password_os check\n";
	print "Example: echo 'newpassword' | $script_file myinstance.with1.example.com password_os confirm\n";
	print "\n";
	print "Return code: 0 if success, <>0 if error\n";
	print "\n";
	exit(-1);
}

if (0 == posix_getuid() && !getDolGlobalString('SELLYOURSAAS_SCRIPT_BYPASS_ROOT_RESTRICTION')) {
	echo "Script must not be ran with root (but with the 'admin' sellyoursaas account).\n";
	exit(-1);
}

if (! preg_match('/^[a-zA-Z0-9._-]+$/', $instance)) {
	print "Error: Bad instance name '".$instance."'.\n";
	exit(-1);
}

// Protection: refuse any extrafield not into the whitelist (the field name is used as SQL column name)
if (! in_array($field, $allowedfields)) {
	print "Error: Bad extrafield '".$field."'. Only these fields can be edited: ".implode(', ', $allowedfields).".\n";
	exit(-1);
}

// Search the contract with this ref_customer (instance name)
$sqlsearchcontract = "SELECT c.rowid, c.ref_customer, ce.username_os, ce.hostname_os, ce.deployment_host";
$sqlsearchcontract .= " FROM ".$dbmaster->prefix()."contrat as c";
$sqlsearchcontract .= ", ".$dbmaster->prefix()."contrat_extrafields as ce";
$sqlsearchcontract .= " WHERE ce.fk_object = c.rowid";
$sqlsearchcontract .= " AND c.ref_customer = '".$dbmaster->escape($instance)."'";

$resqlsearchcontract = $dbmaster->query($sqlsearchcontract);
if (! $resqlsearchcontract) {
	print "Error SQL: ".$dbmaster->lasterror()."\n";
	exit(-2);
}
$numcontract = $dbmaster->num_rows($resqlsearchcontract);
if ($numcontract == 0) {
	print "Error: No contract found with ref_customer='".$instance."'. Are you on the correct SellYourSaas master server ?\n";
	exit(-3);
}
if ($numcontract > 1) {
	print "Error: Several contracts found with ref_customer='".$instance."'. Nothing done.\n";
	exit(-4);
}
$objcontract = $dbmaster->fetch_object($resqlsearchcontract);
$contractid = (int) $objcontract->rowid;
$refcustomer = $objcontract->ref_customer;
$usernameos = $objcontract->username_os;
$hostnameos = $objcontract->hostname_os;
$deploymenthost = $objcontract->deployment_host;
if (! empty($deploymenthost)) {
	dol_include_once('/sellyoursaas/class/sellyoursaasutils.class.php');
	$sellyoursaasutils = new SellYourSaasUtils($dbmaster);
	$tmpfordeploymenthost = explode('.', (string) $refcustomer, 2);
	$domainnameforvalidation = (empty($tmpfordeploymenthost[1]) ? '' : $tmpfordeploymenthost[1]);
	$validateddeploymenthost = $sellyoursaasutils->getValidatedDeploymentHost($deploymenthost, $domainnameforvalidation);
	if (empty($validateddeploymenthost) || $validateddeploymenthost === 'none') {
		print "Error: invalid deployment host for contract id=".$contractid.". Nothing done.\n";
		exit(-5);
	}
	$deploymenthost = $validateddeploymenthost;
}

if (empty($usernameos) || empty($hostnameos)) {
	print "Error: The contract ".$refcustomer." has no username_os or no hostname_os registered. Nothing done.\n";
	exit(-5);
}
if (! preg_match('/^osu[a-zA-Z0-9_-]+$/', $usernameos)) {
	print "Error: The username_os '".$usernameos."' of contract ".$refcustomer." is not a valid osu* account. Nothing done.\n";
	exit(-5);
}

print "Contract found: ref_customer=".$refcustomer." (rowid=".$contractid."), username_os=".$usernameos.", hostname_os=".$hostnameos."\n";

// Resolve the domain of the deployment server that hosts the instance
$deploymentserverdomain = '';
if (! empty($deploymenthost)) {
	// deployment_host is the ip of the deployment server: find the server object to get its domain (ref)
	$sqlsearchserver = "SELECT ref FROM ".$dbmaster->prefix()."sellyoursaas_deploymentserver";
	$sqlsearchserver .= " WHERE ipaddress = '".$dbmaster->escape($deploymenthost)."'";
	$sqlsearchserver .= " OR ref = '".$dbmaster->escape($deploymenthost)."'";
	$sqlsearchserver .= " LIMIT 1";
	$resqlsearchserver = $dbmaster->query($sqlsearchserver);
	if ($resqlsearchserver) {
		$objserver = $dbmaster->fetch_object($resqlsearchserver);
		if ($objserver) {
			$deploymentserverdomain = $objserver->ref;
		}
	} else {
		dol_syslog("Failed to search the deployment server with ipaddress '".$deploymenthost."' : ".$dbmaster->lasterror(), LOG_WARNING);
	}
}
if (empty($deploymentserverdomain)) {
	// Fallback: the domain of the deployment server is the parent domain of the instance name
	// (same convention as into sellyoursaasutils.class.php with explode('.', ref_customer, 2))
	$tmpexplode = explode('.', $refcustomer, 2);
	if (! empty($tmpexplode[1])) {
		$deploymentserverdomain = $tmpexplode[1];
	}
}

// Lines output in a parseable format for the caller (desktop_admin_osusers.php)
print "USERNAME_OS=".$usernameos."\n";
print "HOSTNAME_OS=".$hostnameos."\n";
print "DEPLOYMENT_SERVER=".$deploymentserverdomain."\n";

if ($mode == 'check') {
	print "Check OK.\n";
	exit(0);
}

// Mode is 'confirm': read the new password from stdin (this is what the ansible playbook does)
$newpassword = '';
$stdincontent = stream_get_contents(STDIN);
if ($stdincontent !== false) {
	$newpassword = rtrim($stdincontent, "\r\n");
}
if (empty($newpassword)) {
	print "Error: The new password is empty. It must be sent on stdin (this is what the ansible playbook does).\n";
	exit(-6);
}

$sqlupdatepassword = "UPDATE ".$dbmaster->prefix()."contrat_extrafields";
$sqlupdatepassword .= " SET ".$field." = '".$dbmaster->escape($newpassword)."'";
$sqlupdatepassword .= " WHERE fk_object = ".$contractid;

$resqlupdatepassword = $dbmaster->query($sqlupdatepassword);
if (! $resqlupdatepassword) {
	print "Error SQL on update: ".$dbmaster->lasterror()."\n";
	exit(-7);
}

dol_syslog("Extrafield ".$field." changed for instance ".$refcustomer." (osu user ".$usernameos.", contract rowid=".$contractid.")", LOG_INFO);
print "Extrafield ".$field." updated on contract ".$refcustomer." (rowid=".$contractid.").\n";

// Check that the new password allows to open a ssh session on the instance server (warning only, no failure)
if ($field != 'password_os') {
	print "Note: SSH check skipped (only relevant for the field password_os).\n";
} elseif (function_exists('ssh2_connect') && ! empty($hostnameos)) {
	$serverport = getDolGlobalInt('SELLYOURSAAS_SSH_SERVER_PORT', 22);
	$connection = @ssh2_connect($hostnameos, $serverport);
	if ($connection) {
		$resauth = @ssh2_auth_password($connection, $usernameos, $newpassword);
		if ($resauth) {
			print "SSH check OK: authentication with the new password succeeded on ".$hostnameos.".\n";
		} else {
			print "WARNING: SSH authentication with the new password FAILED on ".$hostnameos.".\n";
			print "The unix password may not have been changed on that server. Check and fix manually.\n";
		}
	} else {
		print "WARNING: Could not connect to ".$hostnameos." on port ".$serverport." to check the new password.\n";
	}
} else {
	print "Note: ssh2 extension not available, SSH check of the new password skipped.\n";
}

exit(0);
