#!/usr/bin/php
<?php
/* Copyright (C) 2026 Laurent Destailleur  <eldy@users.sourceforge.net>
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
 */

/**
 *	\file       sellyoursaas/scripts/desktop_admin_osusers.php
 *	\ingroup    sellyoursaas
 *	\brief      Script to run from a remote computer to change the password of the osu* user
 *	            of a SellYourSaas instance, from the instance name: the contract is read on the
 *	            master to get the osu* login (username_os) and the deployment server domain that
 *	            hosts the instance, then the unix password is changed on that server and the
 *	            extrafield password_os of the contract is updated on the master.
 */

if (!defined('NOSESSION')) {
	define('NOSESSION', '1');
}
if (!defined('NOREQUIREDB')) {
	define('NOREQUIREDB', '1');
}				// Do not create database handler $db

$sapi_type = php_sapi_name();
$script_file = basename(__FILE__);
$path=dirname($_SERVER['PHP_SELF']).'/';

// Test if batch mode
if (substr($sapi_type, 0, 3) == 'cgi') {
	echo "Error: You are using PHP for CGI. To execute ".$script_file." from command line, you must use PHP for CLI mode.\n";
	exit(-1);
}

// Global variables
$version='1.0';
$error=0;


// -------------------- START OF YOUR CODE HERE --------------------
@set_time_limit(0);							// No timeout for this script

$date = new DateTime();
print "***** ".$script_file." (".$version.") - ".$date->format('Ymd-H:i:s')." *****\n";
if (! isset($argv[3])) {	// Check parameters
	print 'Change the password of the osu* user of a SellYourSaas instance, from the instance name.'."\n";
	print 'This script must be ran remotely from an allowed desktop and a user that already has a root access on servers.'."\n";
	print 'The contract of the instance is read on the master to get the osu* login (username_os) and the'."\n";
	print 'deployment server domain that hosts the instance. Then the unix password is changed on that server'."\n";
	print 'and the extrafield password_os of the contract is updated on the master, so both stays synchronized.'."\n";
	print "\n";
	print "Usage:\n".$script_file." hostfile instance update userpassword=\"newpassword\" [target=\"server\"]\n";
	print "\n";
	print "  hostfile      is the ansible inventory file prefix (myhosts will use file scripts/ansible/hosts-myhosts)\n";
	print "  instance      is the full name of the instance (ref_customer of the contract, e.g. myinstance.with1.example.com)\n";
	print "  userpassword  is the new password (mandatory)\n";
	print "  target        is optional. Force the ansible target (server hostname) instead of the deployment\n";
	print "                server domain deducted from the contract\n";
	print "\n";
	print "Example:\n";
	print "  ".$script_file.' myhosts myinstance.with1.example.com update userpassword="MyNewPassword"'."\n";
	exit(-1);
}
print '--- start'."\n";



/*
 * Main
 */

$hostfile = isset($argv[1]) ? $argv[1] : '';
$instance = isset($argv[2]) ? $argv[2] : '';
$action = isset($argv[3]) ? $argv[3] : '';

// named params (key=value)
$userpassword = '';
$targetserver = '';
for ($i = 4; $i <= 6; $i++) {
	$moreparam = empty($argv[$i]) ? '' : $argv[$i];
	if ($moreparam) {
		$arrayparam = explode('=', $moreparam, 2);
		if (count($arrayparam) == 2) {
			if ($arrayparam[0] == 'userpassword') {
				$userpassword = $arrayparam[1];
			}
			if ($arrayparam[0] == 'target') {
				$targetserver = $arrayparam[1];
			}
		}
	}
}

// Check parameters (also protects the shell commands built below against injection)
if ($action != 'update') {
	echo "Error: Bad parameter action '".$action."'. Only 'update' (change password) is supported.\n";
	exit(-1);
}
if (! preg_match('/^[a-zA-Z0-9_-]+$/', $hostfile)) {
	echo "Error: Bad parameter hostfile '".$hostfile."'.\n";
	exit(-1);
}
if (! preg_match('/^[a-zA-Z0-9._-]+$/', $instance)) {
	echo "Error: Bad parameter instance '".$instance."' (must be the full name of the instance, e.g. myinstance.with1.example.com).\n";
	exit(-1);
}
if (empty($userpassword)) {
	echo "Error: The parameter userpassword=\"newpassword\" is mandatory.\n";
	exit(-1);
}
if ($targetserver !== '' && ! preg_match('/^[a-zA-Z0-9.*-]+$/', $targetserver)) {
	echo "Error: Bad parameter target '".$targetserver."'.\n";
	exit(-1);
}
print "Warning: the password given on the command line is visible into your shell history.\n";

// Pass the secret to ansible with a temporary vars file (mode 600) instead of the command line,
// so the password is not visible into the shell history nor into the process list
$secretvarsfile = tempnam(sys_get_temp_dir(), 'osupass');
if ($secretvarsfile === false) {
	echo "Error: Failed to create a temporary file.\n";
	exit(-1);
}
chmod($secretvarsfile, 0600);
file_put_contents($secretvarsfile, "osu_password: '".str_replace("'", "''", $userpassword)."'\n");

$currentdir = getcwd();

echo "Go into directory $path./ansible\n";

chdir($path.'/ansible');

// Step 1: read on the master the contract of the instance, to get the osu* login and the deployment server
print "\n----- Step 1/3: Read on master the contract of instance ".$instance." -----\n";
$command = "ansible-playbook -K change_contract.yml -i hosts-".$hostfile;
$command .= " -e 'target=master instance=".$instance." field=password_os mode=check'";
$command .= " -e '@".$secretvarsfile."'";
$output = array();
$ret = runPlaybook($command, $output);
if ($ret != 0) {
	print "Error: Check on master failed. Nothing was modified.\n";
	cleanupAndExit($secretvarsfile, $currentdir, 1);
}

// Extract the osu* login, the instance hostname and the deployment server from the output of the master script
$usernameos = '';
$hostnameos = '';
$deploymentserver = '';
foreach ($output as $line) {
	if (preg_match('/USERNAME_OS=([a-zA-Z0-9_-]+)/', $line, $reg)) {
		$usernameos = $reg[1];
	}
	if (preg_match('/HOSTNAME_OS=([a-zA-Z0-9.-]+)/', $line, $reg)) {
		$hostnameos = $reg[1];
	}
	if (preg_match('/DEPLOYMENT_SERVER=([a-zA-Z0-9.-]+)/', $line, $reg)) {
		$deploymentserver = $reg[1];
	}
}
if (empty($usernameos) || empty($hostnameos)) {
	print "Error: Could not get the osu* login and the instance hostname from the master output. Nothing was modified.\n";
	cleanupAndExit($secretvarsfile, $currentdir, 1);
}
if (! preg_match('/^osu[a-zA-Z0-9_-]+$/', $usernameos) || ! preg_match('/^[a-zA-Z0-9.-]+$/', $hostnameos)) {
	print "Error: Bad values got from master (username_os='".$usernameos."', hostname_os='".$hostnameos."'). Nothing was modified.\n";
	cleanupAndExit($secretvarsfile, $currentdir, 1);
}

// Resolve the ansible target: the server that hosts the instance
$targetprovided = ($targetserver !== '');
if (! $targetprovided) {
	$targetserver = $deploymentserver;
}
if ($targetserver === '') {
	print "Error: Could not deduce the deployment server from the contract. Nothing was modified.\n";
	print "Rerun with the parameter target=\"serverhostname\" to force the target server.\n";
	cleanupAndExit($secretvarsfile, $currentdir, 1);
}
if (! $targetprovided) {
	// The deducted target must be a host of the inventory (a manual target can be a pattern, so it is not checked)
	$inventoryhosts = getInventoryHosts('hosts-'.$hostfile);
	if (count($inventoryhosts) && ! in_array($targetserver, $inventoryhosts)) {
		print "Error: The deducted deployment server '".$targetserver."' was not found into the inventory hosts-".$hostfile.". Nothing was modified.\n";
		print "Rerun with the parameter target=\"serverhostname\" to force the target server.\n";
		cleanupAndExit($secretvarsfile, $currentdir, 1);
	}
}
print "Instance ".$instance." uses osu* login ".$usernameos." on server ".$targetserver." (instance hostname ".$hostnameos.").\n";

// Step 2: change the unix password on the server that hosts the instance
print "\n----- Step 2/3: Change the unix password of ".$usernameos." on ".$targetserver." -----\n";
$command = "ansible-playbook -K change_osu_password.yml -i hosts-".$hostfile;
$command .= " -e 'target=".$targetserver." osu_user=".$usernameos."'";
$command .= " -e '@".$secretvarsfile."'";
$ret = runPlaybook($command, $output);
if ($ret != 0) {
	print "Error: Failed to change the unix password on ".$targetserver.". The contract on master was not modified.\n";
	cleanupAndExit($secretvarsfile, $currentdir, 1);
}

// Step 3: update the extrafield password_os of the contract on the master
print "\n----- Step 3/3: Update the extrafield password_os of the contract on master -----\n";
$command = "ansible-playbook -K change_contract.yml -i hosts-".$hostfile;
$command .= " -e 'target=master instance=".$instance." field=password_os mode=confirm'";
$command .= " -e '@".$secretvarsfile."'";
$ret = runPlaybook($command, $output);
if ($ret != 0) {
	print "\nError: The unix password WAS changed on ".$targetserver." but the extrafield password_os of the contract WAS NOT updated.\n";
	print "To fix, update manually the extrafield 'Password OS' of the contract of ".$instance." with the new password, or rerun this script.\n";
	cleanupAndExit($secretvarsfile, $currentdir, 1);
}

print "\nSuccess: the unix password of ".$usernameos." on ".$targetserver." and the extrafield password_os of the contract of ".$instance." are now synchronized.\n";
print "Finished.\n";
cleanupAndExit($secretvarsfile, $currentdir, 0);



/**
 * Run an ansible-playbook command, printing the command and its output.
 *
 * @param	string				$command	Command to run
 * @param	array<int,string>	$output		Returned output lines of the command
 *	@return		integer						Return code of the command
 */
function runPlaybook($command, &$output)
{
	print $command."\n";
	$output = array();
	$ret = 0;
	exec($command, $output, $ret);
	foreach ($output as $line) {
		print $line."\n";
	}
	return $ret;
}

/**
 * Remove the temporary secret file, go back to initial directory and exit.
 *
 * @param	string	$secretvarsfile	Path of the temporary vars file to remove
 * @param	string	$currentdir		Directory to go back to
 * @param	integer	$exitcode		Exit code
 *	@return		void
 */
function cleanupAndExit($secretvarsfile, $currentdir, $exitcode)
{
	@unlink($secretvarsfile);
	chdir($currentdir);
	exit($exitcode);
}

/**
 * Return the list of hostnames declared into an ansible inventory file.
 *
 * @param	string	$inventoryfile	Path of the inventory file (relative to the current directory)
 *	@return		array<int,string>		List of hostnames
 */
function getInventoryHosts($inventoryfile)
{
	$hosts = array();
	$lines = @file($inventoryfile);
	if (is_array($lines)) {
		$invarssection = false;
		foreach ($lines as $line) {
			$line = trim($line);
			if ($line === '' || $line[0] == '#' || $line[0] == ';') {
				continue;
			}
			if ($line[0] == '[') {
				// Section header: skip variables sections like [all:vars]
				$invarssection = (strpos($line, ':vars') !== false);
				continue;
			}
			if ($invarssection) {
				continue;
			}
			$tmp = preg_split('/\s+/', $line);
			if (! empty($tmp[0])) {
				$hosts[] = $tmp[0];
			}
		}
	}
	return $hosts;
}
