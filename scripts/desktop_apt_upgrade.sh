#!/bin/bash
#----------------------------------------------------------------
# This script allows to launch an apt update / upgrade on remote servers
#----------------------------------------------------------------


#set -e

source /etc/lsb-release

export RED='\033[0;31m'
export GREEN='\033[0;32m'
export BLUE='\033[0;34m'
export YELLOW='\033[0;33m'


if [ "x$2" == "x" ]; then
   echo "***** Launch the command apt update/upgrade on remote servers *****";
   echo "Execute an apt update and upgrade on remote servers. On deployment server, this switches all instances in maintenancemode and restore access at end of process.";
   echo "Usage:   $0  hostfile  [hostgrouporname]  (reboot)"
   echo "         [hostgrouporname] can be 'master', 'deployment', 'web', 'remotebackup', or list separated with comma like 'master,deployment'"
   echo "         If the target includes both master and deployment servers, they are processed in 2 sequential phases (master first, then deployment)"
   echo "         to avoid a simultaneous reboot that would break the NFS mount of dolibarr_documents on deployment servers."
   echo "         With the 'reboot' option, a server is rebooted only if a reboot is required (file /var/run/reboot-required exists)."
   echo "Example: $0  myhostfile  master,deployment"
   echo "Example: $0  myhostfile  withX.mysellyoursaasdomain.com  reboot"
   exit 1
fi

target=$2
if [ "x$target" == "x" ]; then
	target="master"
fi

# Check if 'reboot' was passed as argument to reboot the servers (only if a reboot is required),
# and if 'askvault' was passed as argument to use --ask-vault-pass instead of -K for become password
reboot=""
askvault=""
for arg in "$@"; do
	if [ "x$arg" == "xreboot" ] || [ "x$arg" == "xreboot=1" ]; then
		reboot="1"
	fi
	if [ "x$arg" == "xaskvault" ] || [ "x$arg" == "xaskvault=1" ]; then
		askvault="1"
	fi
done

export currentpath=$(dirname "$0")

cd $currentpath/ansible

hostfile=$1
inventoryfile="hosts-$hostfile"

# Get the hostnames declared into the group deployment of the inventory file.
# This is used to split the target into 2 phases so that master and deployment servers are never
# processed at the same time (a simultaneous reboot would break the NFS mount on deployment servers).
deploymenthosts=""
if [ -f "$inventoryfile" ]; then
	deploymenthosts=$(awk '/^\[deployment\]$/{section=1;next} /^\[/{section=0} section && NF && $1 !~ /^#/ {print $1}' "$inventoryfile")
fi

# Split the target into phase 1 (master and other servers) and phase 2 (deployment servers)
targetphase1=""
targetphase2=""
IFS=',' read -ra targetarray <<< "$target"
for entry in "${targetarray[@]}"; do
	entry=$(echo "$entry" | sed -e 's/^[[:space:]]*//' -e 's/[[:space:]]*$//')
	if [ -z "$entry" ]; then
		continue
	fi
	if [ "$entry" == "all" ] || [[ "$entry" == *\** ]]; then
		echo "Error: target '$entry' is too global. Please list groups or hostnames explicitly (master, deployment, web, ...) so that master and deployment servers are guaranteed to not be processed at the same time."
		exit 1
	fi
	if [ "$entry" == "deployment" ] || ( [ -n "$deploymenthosts" ] && echo "$deploymenthosts" | grep -qxF "$entry" ); then
		targetphase2="${targetphase2:+$targetphase2,}$entry"
	else
		targetphase1="${targetphase1:+$targetphase1,}$entry"
	fi
done

echo "Execute ansible for host group $hostfile and targets $target"
pwd

echo
echo "This script will switch all instances in maintenance mode and restore them after !"
if [ -n "$targetphase1" ] && [ -n "$targetphase2" ]; then
	echo "WARNING: the target includes both master and deployment servers. They will be processed in 2 sequential phases: master (and other servers) first, then deployment servers."
fi
echo "Press any key to start (or CTRL+C to cancel)..."
read -r answer

#command="ansible-playbook -K launch_apt_upgrade.yml -i hosts-$1 -e 'target="$target"' --limit=*.mydomain.com"

# Run the playbook on a given list of targets
run_playbook() {
	local phasetarget=$1
	local command
	if [ "x$reboot" == "x" ]; then
		command='ansible-playbook -K launch_apt_upgrade.yml -i hosts-'$hostfile' -e "target='$phasetarget'"'
	else
		command='ansible-playbook -K launch_apt_upgrade.yml -i hosts-'$hostfile' -e "target='$phasetarget' reboot='1'"'
	fi
	if [ "x$askvault" == "x1" ]; then
		command=${command/"-K"/"--ask-vault-pass"}
	fi
	echo "$command"
	eval $command
}

if [ -n "$targetphase1" ] && [ -n "$targetphase2" ]; then
	echo "***** Phase 1/2: master and other servers *****"
	run_playbook "$targetphase1"
	ret=$?
	if [ $ret -ne 0 ]; then
		echo "Error during phase 1 (return code $ret). We stop here and do not process the deployment servers."
		exit 1
	fi
	echo "***** Phase 2/2: deployment servers *****"
	run_playbook "$targetphase2"
elif [ -n "$targetphase2" ]; then
	run_playbook "$targetphase2"
else
	run_playbook "$targetphase1"
fi


echo "Finished."
echo "Warning: Check that the web server process is still alive..."
echo
