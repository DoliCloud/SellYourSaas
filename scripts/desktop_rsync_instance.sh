#!/bin/bash
#---------------------------------------------------------
# Script to run remotely the master_rsync_instance.php, to update an instance on a remote
# deployment server with the last version of the sources available on the master server.
#
# /pathto/desktop_rsync_instance.sh hostfile [hostgrouporname] sourcedir instance mode
#---------------------------------------------------------

source /etc/lsb-release

export RED='\033[0;31m'
export GREEN='\033[0;32m'
export BLUE='\033[0;34m'
export YELLOW='\033[0;33m'


if [ "x$3" == "x" ]; then
   echo "Usage:   $0  hostfile  [hostgrouporname]  sourcedir  instance  mode"
   echo "         [hostgrouporname] must be 'master' (default), no other value is accepted"
   echo "         [sourcedir] is the path, on the master server, of the directory with the sources to synchronize"
   echo "                     (it must contains a README.md file, e.g. /home/admin/wwwroot/dolibarr_documents/sellyoursaas/git/repodir)"
   echo "         [instance] is the instance to update (e.g. abc.mydomain.com)"
   echo "         [mode] is the mode of the rsync: test|confirm|confirmunlock|diff|diffadd|diffchange|testclean|confirmclean|confirmwithtestdir"
   echo "Example: $0  myhostfile  master  /home/admin/wwwroot/dolibarr_documents/sellyoursaas/git/mypackage  abc.mydomain.com  test"
   echo "Example: $0  myhostfile  master  /home/admin/wwwroot/dolibarr_documents/sellyoursaas/git/mypackage  abc.mydomain.com  confirm"
   echo "Example: $0  myhostfile  master  /home/admin/wwwroot/dolibarr_documents/sellyoursaas/git/mypackage  abc.mydomain.com  confirmunlock"
   exit 1
fi

target=$2
if [ "x$target" == "x" ]; then
	target="master"
fi
if [ "x$target" != "xmaster" ]; then
	echo -e "${RED}Error: the target must be 'master' (value '$target' is not allowed).\033[0m" 1>&2
	exit 1
fi

sourcedir=$3
instance=$4
mode=$5

# Check if 'askvault' was passed as argument to use --ask-vault-pass instead of -K for become password
askvault=""
for arg in "$@"; do
	if [ "x$arg" == "xaskvault" ] || [ "x$arg" == "xaskvault=1" ]; then
		askvault="1"
	fi
done

export currentpath=$(dirname "$0")

cd $currentpath/ansible

echo "Execute ansible for host group=$1 and targets=$target, sourcedir=$sourcedir, instance=$instance, mode=$mode"
pwd

command='ansible-playbook -K launch_master_rsync_instance.yml -i hosts-'$1' -e "target='$target' sourcedir='$sourcedir' instance='$instance' mode='$mode'"'
if [ "x$askvault" == "x1" ]; then
	command=${command/"-K"/"--ask-vault-pass"}
fi
echo "$command"
eval $command

echo "Finished."
