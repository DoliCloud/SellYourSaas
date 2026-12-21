#!/bin/bash
#
# Launch Tilix with all the terminals (panes) defined in a Tilix session file.
#
# Usage: sessions_tilix.sh [session1.json [session2.json ...]]
#        sessions_tilix.sh --help
#        Without argument, the default sessions are opened, in 3 tabs:
#        sessions_tilix.json (claudes --rc on 8 repositories),
#        sessions_tilix_vibes1.json (tab "Vibe Dolicloud") and sessions_tilix_vibes2.json
#        (tab "Vibe Dolibarr"), vibes on 4 repositories each.
#        Default session files are looked up in the script directory.
#        Each session file is opened as a new tab (session) of the same Tilix window:
#        the window this script is run from when it is run from a Tilix terminal,
#        a new maximized window otherwise.
#

# Print the usage of this script, with tips
print_usage() {
	local docker_path
	docker_path=$(command -v docker 2>/dev/null || echo /usr/bin/docker)
	cat <<EOF
Launch Tilix with all the terminals (panes) defined in Tilix session files.

Usage: $(basename "$0") [session1.json [session2.json ...]]
       $(basename "$0") --help

Without argument, the default sessions are opened, each one in its own tab:
  sessions_tilix.json         claudes --rc on 8 repositories
  sessions_tilix_vibes1.json  tab "Vibe Dolicloud": vibes on 4 of them
  sessions_tilix_vibes2.json  tab "Vibe Dolibarr": vibes on the 4 others
Default session files are looked up in the script directory.
Each session file is opened as a new tab (session) of the same Tilix window: the window
this script is run from when it is run from a Tilix terminal, a new maximized window otherwise.

Options:
  -h, --help   Show this help and exit.

Tips:
  - To create a session file, arrange the terminals of a Tilix tab, then use the menu
    "Save As..." of the session. To run a command automatically in a terminal when the
    session is opened, add to this terminal into the JSON file a line like:
        "overrideCommand": "bash -ic 'mycommand; exec bash'",
    (bash -ic loads ~/.bashrc so aliases work, exec bash keeps the terminal open after the command).

  - When the commands run in the terminals use "sudo docker" (claudes.sh for example), each
    terminal asks for your password (sudo remembers it per terminal). To avoid it, allow
    your user to run docker with sudo without password:
        echo '$USER ALL=(root) NOPASSWD: $docker_path' > /tmp/docker-nopasswd
        visudo -c -f /tmp/docker-nopasswd && sudo install -m 0440 -o root -g root /tmp/docker-nopasswd /etc/sudoers.d/docker-nopasswd
    Check it with: sudo -n docker ps
    Warning: running docker as root is the same as being root, so your user can then become
    root without password (same level of access as the docker group).
    To undo it: sudo rm /etc/sudoers.d/docker-nopasswd
EOF
}

if [[ "${1:-}" == "-h" || "${1:-}" == "--help" ]]; then
	print_usage
	exit 0
fi

SESSIONS=("$@")
if [ ${#SESSIONS[@]} -eq 0 ]; then
	SCRIPT_DIR=$(dirname "$(realpath "$0")")
	SESSIONS=("$SCRIPT_DIR/sessions_tilix.json" "$SCRIPT_DIR/sessions_tilix_vibes1.json" "$SCRIPT_DIR/sessions_tilix_vibes2.json")
fi

if ! command -v tilix >/dev/null 2>&1; then
	echo "Error: tilix is not installed." >&2
	exit 1
fi

ARGS=()
for f in "${SESSIONS[@]}"; do
	if [ ! -r "$f" ]; then
		echo "Error: session file '$f' not found or not readable." >&2
		exit 1
	fi
	f=$(realpath "$f")

	if command -v jq >/dev/null 2>&1; then
		if ! jq -e . "$f" >/dev/null 2>&1; then
			echo "Error: '$f' is not a valid JSON file." >&2
			exit 1
		fi
		# Warn about terminals whose directory no longer exists (Tilix would open them in $HOME)
		while IFS= read -r dir; do
			[ -n "$dir" ] && [ ! -d "$dir" ] && echo "Warning: directory '$dir' (in $f) does not exist." >&2
		done < <(jq -r '.. | objects | select(.type=="Terminal") | .directory // empty' "$f")

		nb=$(jq '[.. | objects | select(.type=="Terminal")] | length' "$f")
		echo "Opening session $f ($nb terminals)"
	fi

	ARGS+=("--session=$f")
done

if [ -n "$TILIX_ID" ]; then
	# Launched from a Tilix terminal: --focus-window makes the running Tilix load the
	# sessions as new tabs of its active window (the one this script is run from),
	# instead of opening a new window (whatever the "new-instance-mode" setting is).
	tilix --focus-window "${ARGS[@]}"
else
	# Not launched from Tilix: open a new maximized Tilix window, detached from the
	# current shell so closing it does not kill Tilix
	nohup tilix --maximize "${ARGS[@]}" >/dev/null 2>&1 &
	disown
fi
