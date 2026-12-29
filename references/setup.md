# Setup — connecting a site

Goal: a working entry in `~/.wp-plugin-updates/sites.yaml` plus a verified,
read-only baseline of the site. Nothing in this flow modifies the site.

Work conversationally, one site at a time. The user may know nothing about
SSH — that is normal and fine. Your job is to get them there step by step,
not to assume knowledge.

## 1. Gather the basics

Ask (in one short message) for:

- The site URL.
- Who hosts it (Kinsta, SiteGround, Cloudways, WP Engine, cPanel-based, …).
  If they don't know: the invoice or welcome email from their hosting company
  says; so does `curl -sI <url> | grep -iE 'server|x-powered|via|x-kinsta|x-cache'`.
- Whether they already use SSH for this site ("do you type `ssh something`
  in a terminal for this site, or use an app like Termius?").

## 1b. Does the site itself ask for a password?

Staging copies often do, before WordPress is reached:

```bash
curl -q -s -o /dev/null -D - --max-time 30 <url> | grep -iE '^HTTP|^www-authenticate|^location'
```

- No `HTTP` line at all → the site was not reached: this says nothing about a
  password. Check the address and the connection, then repeat.
- A redirect to another address of the same site (`https`, `www`) → repeat with
  that address first.
- An answer without `401` → skip the rest of this step; the site needs no `site_login`.
- `401` with `www-authenticate: Basic` → make the login file below.
- `401` with anything else, or a redirect to a login page of another service →
  not supported. Stop and say so: every page measurement would see the login
  page. Do not suggest removing the protection. A staging copy often holds real
  customer data.

**The login file.** It stays on this computer. The user makes it in their **own
terminal**, not through you: they must not type the login into this conversation.
Give them this block with `<host>` (the address without `https://`, a port or a
path) and `<sitename>` filled in:

```bash
( set +x; umask 077; F=~/.wp-plugin-updates/<sitename>.netrc.new; mkdir -p ~/.wp-plugin-updates
printf 'User name: '; IFS= read -r U; printf 'Password (not shown): '; IFS= read -rs P; echo
for V in "$U" "$P"; do case "$V" in ''|'#'*|*[[:space:]\"\\]*) echo "NOT SAVED: empty, starts with #, or contains a space, a quote or a backslash"; exit;; esac; done
printf 'machine %s login %s password %s\n' '<host>' "$U" "$P" > "$F" && chmod 600 "$F" && echo SAVED )
```

`NOT SAVED` → typed wrong, or the file cannot hold that password: then have a new
one set at the host.

**On WP Engine you can fill the file from the portal**, when the user asks for
it, also to prepare browser testing. The rules of [browser.md](browser.md) apply,
and the password never becomes visible to you:

1. Open the environment → Advanced → Utilities → **Password protection**, and
   confirm the environment's domain. Read whether the switch is on, and the user
   name. Off → the site needs no login file.
2. Never touch the switch or **Show**. No screenshot of this page, and do not
   read the password field, with a script neither.
3. Say that the clipboard will be emptied, used and emptied again. On a yes, first
   put a dummy word on it and read it back: an agent's command sandbox can cut off
   the clipboard without an error; then run these commands outside it. Now empty
   it (`pbcopy </dev/null`; on Linux `wl-copy --clear`), then click **Copy
   password** once. If the click fails, the clipboard stays empty and nothing else can be taken for the password.
4. Run the block above yourself, with this in place of its second line (on Linux
   `wl-paste` and `wl-copy --clear`):

```bash
U='<user name>'; P=$(pbpaste); pbcopy </dev/null
```

5. No `SAVED`, or the test below fails → the user makes the file by hand.

While this protection is on, WP Engine keeps no page cache for the site. Results
from such a staging copy say nothing about caching.

From here on `<LOGIN>`, in every command of this skill, stands for

```
--proto '=https' --netrc-file ~/.wp-plugin-updates/<sitename>.netrc
```

on a site with `site_login`, and for nothing at all on any other site. It sends
the login to that one host only and never over plain `http`, so `url` must start
with `https://`. Use it for **every** request to the site's own pages, also when
a command does not show it, and for no other address. Never add `-v`, `--trace`
or `-L` to such a request: the first two print the login. Never copy the file to
the server.

After `SAVED`, test the new file, and only then put it in place of an older one:

```bash
cd ~/.wp-plugin-updates && C=$(curl -q -s -o /dev/null --max-time 30 -w '%{http_code}' --proto '=https' --netrc-file <sitename>.netrc.new <url>); echo "$C"
[ "$C" = 200 ] && mv -f <sitename>.netrc.new <sitename>.netrc || rm -f <sitename>.netrc.new
```

Only `200` proves the login. `401` → the file is missing, names a different host,
or holds a wrong user name or password: the user makes it again. `000` → no
connection, or `url` is not `https`. Anything else, a `403` included → not
proven: find out why before you go on. Step 6d depends on a working login too.
With `200`, write `site_login` to the entry in step 8. Every computer that
updates this site needs its own file. When the site is removed from the config,
or the password changes, the user deletes the file or makes it again.

## 2. Establish SSH access

Try the cheapest path first:

**a. Existing alias.** If they name one, test it:

```bash
ssh -o BatchMode=yes -o ConnectTimeout=10 <alias> 'echo CONNECTED'
```

Also check `~/.ssh/config` for likely entries (`grep -iE '^Host ' ~/.ssh/config`).

**b. Credentials but no alias.** If they have user/host/port (from their
hosting panel — see [troubleshooting.md](troubleshooting.md) for where each
host hides them), set up key auth:

1. Check for an existing key: `ls ~/.ssh/id_*.pub`. Only if none exists,
   generate one — never overwrite: `ssh-keygen -t ed25519 -N "" -f ~/.ssh/id_ed25519`.
2. Get the public key into the host: most panels have an "SSH keys" screen to
   paste `~/.ssh/id_ed25519.pub` into; otherwise `ssh-copy-id` if password
   login works.
3. Append an alias block to `~/.ssh/config` (create the file with mode 600 if
   missing), using the site's short name:

```
Host <sitename>
    HostName <ssh host>
    User <ssh user>
    Port <port>
    IdentityFile ~/.ssh/id_ed25519
```

4. Test as in (a). On failure, go to troubleshooting.md — do not loop blindly.

**c. No SSH at all.** Walk them through their hosting panel using the
host-specific pointers in troubleshooting.md. Most managed WordPress hosts
have SSH; users often simply never opened that panel page. If the host truly
offers no SSH, stop honestly: this site cannot be connected yet — point them
to the README's "My host has no SSH" answer.

## 3. Find the WordPress root

```bash
ssh <alias> 'find ~ -maxdepth 4 -name wp-load.php -not -path "*/wp-content/*" 2>/dev/null'
```

`wp-load.php` sits in the WordPress root (unlike `wp-config.php`, which may
live one level up). One result → that directory is `wproot`. Multiple results
(staging copies, backups) → show them with their URLs (`wp option get home`)
and let the user pick. Confirm:

```bash
ssh <alias> 'cd <wproot> && php -r "echo PHP_VERSION;" && ls wp-content/plugins | head -3'
ssh <alias> 'cd <wproot> && wp option get home 2>/dev/null'
```

The second line must be the URL from step 1. A different address is a staging
copy or the wrong install: resolve it here, before anything is written. (No
WP-CLI yet? Do this check right after step 4.)

## 4. Verify WP-CLI

```bash
ssh <alias> 'cd <wproot> && wp core version 2>/dev/null || echo NO_WPCLI'
```

If `NO_WPCLI`, install it in the user's home (no root needed):

```bash
ssh <alias> 'curl -sO https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar && mkdir -p ~/bin && mv wp-cli.phar ~/bin/wp && chmod +x ~/bin/wp && ~/bin/wp --version'
```

If `~/bin` is not on the non-interactive PATH, store `wp: ~/bin/wp` in the
site config and use that everywhere. Re-test with the stored command.

## 5. Find the PHP error log

First ask WordPress where PHP errors go:

```bash
ssh <alias> 'cd <wproot> && wp config get WP_DEBUG_LOG 2>/dev/null; ls -la wp-content/debug.log 2>/dev/null'
```

`WP_DEBUG_LOG` true (or a path) ⇒ that file is `logpath`; the host's error
log then only carries nginx-level lines and would leave P2 blind. Otherwise
try, in order: the host's documented location (troubleshooting.md), then:

```bash
ssh <alias> 'for f in ~/logs/error.log ~/logs/*error*.log <wproot>/wp-content/debug.log; do [ -f "$f" ] && echo "$f"; done 2>/dev/null'
```

Verify it actually receives PHP messages (`tail -3` should show recognisable
PHP/nginx lines, possibly old — that's fine). No log found → omit `logpath`
from the config and tell the user plainly: probe P2 (new PHP errors) will be
unavailable for this site, which weakens verification. Record it; don't hide it.

## 6. Choose the workdir

Must be **outside the webroot** (snapshots must never be
web-reachable, and host malware scanners quarantine stray zips in webroots).
There is one exception, WP Engine, below.

**a. Look for existing records first.** A colleague may have connected this
site before. Their waitlist and history are this site's memory; a second,
empty workdir would forget it.

```bash
ssh <alias> 'find ~/ <wproot>/_wpeprivate/ -maxdepth 3 \( -name history.jsonl -o -name waitlist.json -o -name plugin-routes.json \) 2>/dev/null | while read -r f; do d=$(dirname "$f"); echo "$d site=$(cat "$d/site" 2>/dev/null || echo unknown)"; done | sort -u'
```

Also ask whether someone else runs updates for this site and where they keep
the records. The `site` file says which install a workdir belongs to. Compare
addresses without the scheme and the trailing slash:

| `site` | What to do |
|---|---|
| this install | use that workdir |
| another address | ask: the same install under a new address, or a different site? **Same**, confirmed → keep the workdir with everything in it and rewrite `site`. **Different** → leave it alone entirely and choose a directory with this site's host in its name (`~/private/plugin-updates-<host>`) |
| `unknown` (older records) | show the `site` values in its `history.jsonl` and ask |

**b. Pick the location.** Default `~/private/plugin-updates`; if `~/private`
fails, another home-level directory (`~/plugin-updates`).

**WP Engine: `<wproot>/_wpeprivate/plugin-updates`**, with the `<wproot>`
whose address was checked in step 3 and nothing else. There it is the
environment's own directory, `~/sites/<environment>`; if it is not, stop. On
that host
everything outside the site root, the home directory included, is discarded
when the SSH session ends. `_wpeprivate` stays and is documented as not
reachable from the web. Every environment has its own, so records of a
different site in there mean the wrong environment: stop. The host's backups
do not include this directory.

No other location inside the webroot is acceptable, on any host.

Whatever directory you chose, or were given: check how it is written, where it
really is, and what is in it, before writing anything.

```bash
case '<workdir>' in *[[:space:]]*|*//*|*/./*|*/../*|*/.|*/..|*/) echo "WORKDIR UNSAFE";; '~/'?*|/?*) echo "WORKDIR OK";; *) echo "WORKDIR UNSAFE";; esac
ssh <alias> 'bash -s' <<'SH'
W=<workdir>; P=$W
while [ ! -e "$P" ] && [ ! -L "$P" ]; do P=$(dirname "$P"); done
A=$(cd "$P" 2>/dev/null && pwd -P); R=$(cd <wproot> 2>/dev/null && pwd -P); T=$R
[ -n "$A" ] && [ -n "$R" ] || { echo "LOCATION UNKNOWN"; exit; }
[ -f "$R/../index.php" ] && T=$(cd "$R/.." && pwd -P)
case "$A${W#"$P"}" in "$R/_wpeprivate/plugin-updates") echo "LOCATION WPE-PRIVATE";; "$T"|"$T"/*) echo "LOCATION IN SITE";; *) echo "LOCATION OK";; esac
SH
ssh <alias> "echo site=\$(cat <workdir>/site 2>/dev/null); ls -lA <workdir> 2>/dev/null"
```

`WORKDIR UNSAFE` → stop and write the path out first: from `~/` or `/`, with
no space, `//`, `.`, `..` or slash at the end. A relative path means one place at
login and another one after `cd <wproot>`. Save it in the config in that form.

The second command follows links, also in the folders above, and compares the
real place with the real place of the site. Only `LOCATION OK` passes, and on
WP Engine only `LOCATION WPE-PRIVATE`. `LOCATION IN SITE` → a folder on the way
leads into the website (`~/private` can be such a link); choose another
directory. `LOCATION UNKNOWN` → stop.

Known limit, left as it is on purpose: when WordPress sits in a subfolder of a
website whose start page is not an `index.php`, or more than one folder down,
the command does not know where the website begins. On such a site, make sure
yourself that no folder on the way to the workdir is a link into the website.

No such directory, or an empty one → free to use. Anything in it, even a
single file → it belongs to someone: decide with the table in **a** first.

**c. Prove that files survive.** Two separate connections, on every host:

```bash
T=$(date +%s)$RANDOM
ssh -o ControlPath=none <alias> "umask 077; W=<workdir>; [ ! -L \"\${W%/}\" ] && mkdir -p <workdir> && chmod 700 <workdir> && echo $T > <workdir>/storage-check && echo WRITTEN"
ssh -o ControlPath=none <alias> "cat <workdir>/storage-check 2>/dev/null || echo LOST; rm -f <workdir>/storage-check"
```

The second connection must print the same number. `LOST`, or anything else:
this directory cannot hold a snapshot. No `WRITTEN` → skip the second command:
the directory cannot be written, or it is a link to another place; choose the
real directory.

**d. Prove that `_wpeprivate` is private** (only when the workdir is there).
The test uses its own directory with one readable file, never the workdir:

```bash
N=check$RANDOM$RANDOM; T=token$(date +%s)$RANDOM; B=$(mktemp)
ssh <alias> "cd <wproot>/_wpeprivate && mkdir $N && chmod 755 $N && echo $T > $N/probe.txt && chmod 644 $N/probe.txt && echo WRITTEN"
CODE=$(curl -q -s <LOGIN> --max-time 30 -o "$B" -w '%{http_code}' "https://<host>/_wpeprivate/$N/probe.txt") || CODE="incomplete $CODE"
grep -q "$T" "$B"; case "$?:$CODE" in 0:*) echo EXPOSED;; 1:403|1:404) echo PRIVATE;; *) echo "UNPROVEN $CODE";; esac
ssh <alias> "cd <wproot>/_wpeprivate && rm -f $N/probe.txt && rmdir $N"; rm -f "$B"
```

`<host>` is the address in `url` without `https://` and without a path; a port
stays. `<LOGIN>` as in step 1b: behind a site password the test must look at
what someone with that password sees.

Only `WRITTEN` followed by `PRIVATE` passes. `UNPROVEN` (a redirect, a login
prompt, a server error, a broken-off or missing answer) is not a pass: find out why, then repeat.

**e. Name the owner:**

```bash
ssh <alias> 'cd <wproot> && wp option get home 2>/dev/null > <workdir>/site && cat <workdir>/site'
```

If no location passes, **stop**: this hosting setup is not supported yet. Ask
the user to open a GitHub issue with the host's name rather than improvising
a webroot location.

## 7. Read-only baseline check

```bash
ssh <alias> 'cd <wproot> && wp core version && wp plugin list --format=count 2>/dev/null && wp option get home && df -h . | tail -1'
ssh <alias> 'cd <wproot> && wp plugin list --status=active --field=name 2>/dev/null | grep -iE "woocommerce|polylang|wpml|translatepress|weglot"'
```

Record: WordPress version and package language (`wp core version --extra`),
whether a core update is offered (`wp core check-update`), the core
auto-update setting (`wp option get auto_update_core_major`), plugin count,
free disk space, whether WooCommerce is active, which translation plugin
(if any) with its languages
(`wp pll languages` / `wp option get WPML` vary — just note the plugin and ask
the user which languages the site serves). Flag now, not during a run:

- Free disk < 5 GB → warn; runs need room for snapshots.
- `wp option get home` still matches the URL from step 1 (checked in step 3).

## 7b. The site's update campaign

Ask: *"In which private GitHub repository do you track work for this site? All
update rounds are then followed in one issue there, so that anyone on the team
can pick them up."* It is optional.

- **No, or no such repository** → nothing is written, and updates work without
  it. Do not create a repository unasked.
- **Yes** → run the preflight of [priority-plan.md](priority-plan.md) step 0
  (signed in, private, audience confirmed). Passed → write `github.repo` and
  the confirmed audience to the entry. Then look for the campaign with
  [campaign.md](campaign.md) steps 1, 2 and 4. An existing one is used, also
  when a colleague opened it. Only when there is none, ask to create it. From
  here on the site has exactly one active campaign.

## 8. Save and confirm

Create `~/.wp-plugin-updates/` if needed and write the entry per the format in
SKILL.md (`first_run_done: false`, `maxrisk: 6` and `core_updates: true` by
default). With existing records from 6a, propose `first_run_done` from the
history instead (only `dryrun` lines → `false`) and let the user confirm it. Show the user what
was saved, then offer the next step:

> "Site connected. Want me to do a **dry run** now? It walks the entire update
> process — risk scores, plan, measurements — but changes nothing."
