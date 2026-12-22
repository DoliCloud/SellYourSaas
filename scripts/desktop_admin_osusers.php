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
 *	\brief      Script to run from a remote computer to change the password of an osu* user
 *	            of a SellYourSaas instance: the unix password on the deployment server that
 *	            hosts the instance, and the extrafield password_os of the contract on the master.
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
if (! isset($argv[4])) {	// Check parameters
	print 'Change the password of an osu* user of a SellYourSaas instance.'."\n";
	print 'This script must be ran remotely from an allowed desktop and a user that already has a root access on servers.'."\n";
	print 'It changes the unix password on the deployment server that hosts the instance, then the'."\n";
	print 'extrafield password_os of the contract on the master, so both stays synchronized.'."\n";
	print "\n";
	print "Usage:\n".$script_file." hostfile targethost update osulogin [userpassword=\"newpassword\"]\n";
	print "\n";
	print "  hostfile      is the ansible inventory file prefix (myhosts will use file scripts/ansible/hosts-myhosts)\n";
	print "  targethost    is the hostname of the deployment server that hosts the instance (not a group)\n";
	print "  osulogin      is the unix login of the instance (osuxxx)\n";
	print "  userpassword  is optional. If not provided, a random password is generated and shown.\n";
	print "\n";
	print "Example:\n";
	print "  ".$script_file.' myhosts with1.mysellyoursaasdomain.com update osuabc'."\n";
	print "  ".$script_file.' myhosts with1.mysellyoursaasdomain.com update osuabc userpassword="MyNewPassword"'."\n";
	exit(-1);
}
print '--- start'."\n";



/*
 * Main
 */

$hostfile = isset($argv[1]) ? $argv[1] : '';
$target = isset($argv[2]) ? $argv[2] : '';
$action = isset($argv[3]) ? $argv[3] : '';
$login = isset($argv[4]) ? $argv[4] : '';

// optional params
$userpassword = '';
for ($i = 5; $i <= 6; $i++) {
	$moreparam = empty($argv[$i]) ? '' : $argv[$i];
	if ($moreparam) {
		$arrayparam = explode('=', $moreparam, 2);
		if (count($arrayparam) == 2) {
			if ($arrayparam[0] == 'userpassword') {
				$userpassword = $arrayparam[1];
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
if (! preg_match('/^[a-zA-Z0-9.*-]+$/', $target)) {
	echo "Error: Bad parameter target '".$target."' (must be the hostname of a deployment server, not a group).\n";
	exit(-1);
}
if (! preg_match('/^osu[a-zA-Z0-9_-]+$/', $login)) {
	echo "Error: Bad parameter osulogin '".$login."' (must be an osu* account).\n";
	exit(-1);
}

// If no password provided, generate one
$passwordgenerated = 0;
if (empty($userpassword)) {
	$userpassword = generateRandomPassword(20);
	$passwordgenerated = 1;
	print "No password provided. A random password was generated:\n";
	print "New password for ".$login." : ".$userpassword."\n";
	print "(Note it now: it will not be shown again until the end.)\n";
} else {
	print "Warning: the password given on the command line is visible into your shell history.\n";
	print "Prefer to omit userpassword to get a generated password.\n";
}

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

// Step 1: check on the master that the contract exists and is hosted on the target server
print "\n----- Step 1/3: Check on master the contract of ".$login." (expected host ".$target.") -----\n";
$command = "ansible-playbook -K update_osu_password_master.yml -i hosts-".$hostfile;
$command .= " -e 'target=master osu_user=".$login." mode=check expected_hostname=".$target."'";
$command .= " -e '@".$secretvarsfile."'";
$ret = runPlaybook($command);
if ($ret != 0) {
	print "Error: Check on master failed. Nothing was modified.\n";
	cleanupAndExit($secretvarsfile, $currentdir, 1);
}

// Step 2: change the unix password on the deployment server
print "\n----- Step 2/3: Change the unix password of ".$login." on ".$target." -----\n";
$command = "ansible-playbook -K change_osu_password.yml -i hosts-".$hostfile;
$command .= " -e 'target=".$target." osu_user=".$login."'";
$command .= " -e '@".$secretvarsfile."'";
$ret = runPlaybook($command);
if ($ret != 0) {
	print "Error: Failed to change the unix password on ".$target.". The contract on master was not modified.\n";
	cleanupAndExit($secretvarsfile, $currentdir, 1);
}

// Step 3: update the extrafield password_os of the contract on the master
print "\n----- Step 3/3: Update the extrafield password_os of the contract on master -----\n";
$command = "ansible-playbook -K update_osu_password_master.yml -i hosts-".$hostfile;
$command .= " -e 'target=master osu_user=".$login." mode=confirm expected_hostname=".$target."'";
$command .= " -e '@".$secretvarsfile."'";
$ret = runPlaybook($command);
if ($ret != 0) {
	print "\nError: The unix password WAS changed on ".$target." but the extrafield password_os of the contract WAS NOT updated.\n";
	print "To fix, update manually the extrafield 'Password OS' of the contract of ".$login." with the new password".($passwordgenerated ? ' ('.$userpassword.')' : '').", or rerun this script.\n";
	cleanupAndExit($secretvarsfile, $currentdir, 1);
}

print "\nSuccess: the unix password of ".$login." on ".$target." and the extrafield password_os of its contract are now synchronized.\n";
if ($passwordgenerated) {
	print "Reminder: the new password is ".$userpassword."\n";
}
print "Finished.\n";
cleanupAndExit($secretvarsfile, $currentdir, 0);



/**
 * Run an ansible-playbook command, printing the command and its output.
 *
 * @param	string	$command	Command to run
 * @return	integer				Return code of the command
 */
function runPlaybook($command)
{
	print $command."\n";
	$resarray = array();
	$ret = 0;
	exec($command, $resarray, $ret);
	foreach ($resarray as $line) {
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
 * @return	void
 */
function cleanupAndExit($secretvarsfile, $currentdir, $exitcode)
{
	@unlink($secretvarsfile);
	chdir($currentdir);
	exit($exitcode);
}

/**
 * Generate a random password.
 *
 * @param	integer	$length		Length of password
 * @return	string				Random password
 */
function generateRandomPassword($length)
{
	$chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!%-_=+:,@';
	$password = '';
	$max = strlen($chars) - 1;
	for ($i = 0; $i < $length; $i++) {
		$password .= $chars[random_int(0, $max)];
	}
	return $password;
}
