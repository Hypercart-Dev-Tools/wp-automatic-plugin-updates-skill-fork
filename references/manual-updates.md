# Plugins that do not update by themselves

Some plugins never go through the normal update command, whatever the licence
says: commercial plugins whose own updater fails, plugins changed for this
site, plugins the host updates. The site remembers which ones, so that nobody
has to find out again in the next campaign.

Load this file when `<workdir>/plugin-routes.json` exists, when an update has
no usable download (update-run.md 1.1), or when the user wants to update a
plugin by hand or through the host's portal.

---

## 1. The list

`<workdir>/plugin-routes.json`, one entry per plugin, by folder name:

```json
{
  "example-bookings-pro": {
    "route": "manual",
    "reason": "manual update needed",
    "detail": "licence active, download from wp-admin fails too",
    "source": "vendor account, Downloads",
    "since": "2026-12-28",
    "last": {"date": "2026-12-28", "from": "4.1.0", "to": "4.2.1"},
    "review": "2027-06-28"
  }
}
```

| `route` | Meaning |
|---|---|
| `manual` | A person gets the new version from the vendor. Step 4. |
| `portal` | Updated in the host's portal. Step 3. |
| `never` | Not updated at all: customized or forked for this site. Only a developer replaces it. |

A plugin that is not on the list takes the normal route. No passwords, licence
keys or download links in this file; `source` says where a person finds the
download.

**It is not the waitlist.** The waitlist is about one version, and an entry goes
away when that version lands. This list is about the plugin: it stays from run
to run and from campaign to campaign, until the user takes the plugin off it.
Closing or replacing a campaign changes nothing here.

**Change it only on the user's yes**, entry by entry, also during a dry run.
Write a new file next to it, check with `jq .` that it is valid JSON, and move it
into place. Read it so that "not there" and "cannot be read" stay different:

```bash
ssh <alias> 'bash -s' <<'SH'
F=<workdir>/plugin-routes.json
[ -e "$F" ] || { echo ABSENT; exit; }
jq . "$F" 2>/dev/null || echo UNREADABLE
SH
```

`UNREADABLE`, or no answer → stop and ask; never start a new file over it, and
leave the table in the campaign as it is. No `jq` on the server → read it with
`cat` and check it on this computer.

**A lost file** (a new server, a restored site): rebuild it from the "Updated
by hand" table of the site's newest campaign, the closed ones included
(campaign.md step 2), and have the user confirm it. **A staging copy has its own
file.** When the user says two entries in the config are the same site, offer to
copy the list, and say what is copied.

---

## 2. Who belongs on it

Look in every run, before the plan, at **all** installed plugins (the list of
update-run.md 1.1), not only those with an update. Propose; the user decides.

- **Propose `never`**: the name, title, version or folder contains `custom`,
  `fork`, `modified` or `do not update`. The word can be harmless ("Customizer"):
  show what you found. **Until the user has answered, such a plugin is not updated.**
- **Ask once per site** whether plugins were changed that still have their
  original name; nothing on the server shows that. Note the answer in the site's
  entry (`# customized plugins confirmed: <date>`), and ask again when someone
  new does the round.
- **Propose `manual`**: an update is offered but has no usable download, or the
  update failed at the download, **and** the user says the licence is active
  and covers this site. Without that answer it is a licence question for the
  waitlist, not a manual plugin.
- **Propose `manual`** also when the history shows two runs with
  `update_failed` for the same plugin.
- Not when the site could not check for updates at all: then nothing is known
  about any plugin.

In the run:

- `never` → excluded, like a hold: listed in the plan, no waitlist entry, and its
  whole linked group stays out (1.5). A known vulnerability on it goes at the top
  of the plan: it needs a developer, not an update. An offer, a download or a
  passed date changes nothing. It leaves the list only when the user says that a
  developer has dealt with the changes.
- `manual` and `portal` → researched and scored like the others. They are
  units, with the same order, exclusions and hard rules. Only "install"
  (update-run.md phase 3, step 2) works differently. Their `review` date has
  passed, or a normal download is offered now → say so, and ask whether to try the
  normal route once. If it works, take the plugin off the list.
- In a dry run nothing is installed, uploaded or clicked, by you or by the user.

An offered version can be unknown for a `manual` plugin. Then ask the user to
look in the vendor's account, and use the version and changelog found there. "No
update offered" never means "up to date" for a plugin on this list.

---

## 3. In the host's portal

Some hosts can update a plugin from their own portal. On **WP Engine**: the
environment → **Plugins and themes** → tick the plugin → **Update**. The list has
commercial plugins too, when WP Engine knows of a newer version.

Use it when the site itself cannot download an update that the portal offers, or
because the user prefers it. It is not a way around this procedure:

- **It shows less than it seems.** "Up to date" only means that the portal knows of
  no newer version; customized plugins say it too. A plugin can be marked
  "Security risk" with no version offered.
- **Its own check is thin.** According to WP Engine, its automatic rollback, where it
  is offered, reacts only to an error page on the homepage and needs its own
  backup. It does not see a broken checkout.
- **It installs the newest version**, not the one you researched. Look at the
  offered version right before, and stop when it moved.
- A site that blocks outside connections can have the same problem here.

So it is only another way to install, in place of step 2 of update-run.md phase 3:
baseline and snapshot first, then **one plugin**, then on with 2b.

**Wait until the portal says it is finished.** The update runs on the host's side
and can still be busy when the server shows the old version. Go on only when the
portal reports the end **and** the version on the server (P3) stays the same in two
readings a minute apart. Reported finished with the old version → 2b, category A.
Not clear whether it is finished → **stop the run**: no rollback, no next unit, no
second click. The user finds out in the portal first.

**The user clicks.** You click only when they ask for it in this run, for this
plugin, with the browser route and rules of [browser.md](browser.md): the
environment's domain equals the site's `url`, exactly one row is ticked, its name
and version are the researched ones, and **Update** is clicked once. Never
**Uninstall**, **Deactivate**, **Bulk updates** or Smart Plugin Manager's
**Activate**; those stand next to it. A dialog with choices → read them to the user
and let them choose. Unsure whether the click worked → read the version on the
server (P3); never click again blind.

If the host's own updater manages the plugin, step 3c of
[priority-plan.md](priority-plan.md) applies, not this one.

Not tried yet: what appears after ticking a plugin, and whether every commercial
update really installs from there. On first use, take one low-risk plugin on
staging and have the user watch.

---

## 4. By hand

**The person brings the file, the run does the rest.** That keeps the copy of
the old version, the measurement and the way back.

1. **The person** downloads the ZIP from the vendor's own account or site.
   Never from another source, and never a file someone passed on without
   saying where it came from.
2. **They hand it over** in one of two ways. Never into the plugins folder,
   never into `wp-content/uploads`.
   - They tell you where it is on this computer, and you send it:
     `ssh <alias> "cat > <workdir>/<RUNID>/<slug>.zip" < '<file>'`
   - Or they upload it with **SFTP** to `<workdir>/<RUNID>/`, renamed to
     `<slug>.zip`. On WP Engine that is under `_wpeprivate`. The host's panel
     has the SFTP login; you do not need it and do not ask for it.
3. **Check it** before any plugin is touched; for a linked group, every ZIP
   before the first install. `<main file>` is the `file` of the installed plugin in
   the list of 1.1, without the folder.

```bash
shasum -a 256 '<file>'      # on this computer; Linux: sha256sum
ssh <alias> 'bash -s' <<'SH'
set -e
cd <workdir>/<RUNID>
sha256sum <slug>.zip
unzip -tq <slug>.zip
echo "folders: $(unzip -Z1 <slug>.zip | cut -d/ -f1 | sort -u | tr '\n' ' ')"
unzip -p <slug>.zip '<slug>/<main file>' | head -c 8192 | grep -iE '^[ */#@]*(Plugin Name|Version):'
echo CHECKED
SH
```

   Only with `CHECKED`: the same checksum (when it came from this computer), one
   folder with exactly the name of the installed one, the right plugin name, and
   exactly the version you researched. A ZIP inside a ZIP, or another folder name
   → stop; a vendor's download often packs the real plugin one level deeper,
   and the person unpacks that one.
4. In the loop, in its turn, in place of step 2 of update-run.md phase 3:

```bash
ssh <alias> 'bash -s' <<'SH'
cd <wproot> && wp plugin install <workdir>/<RUNID>/<slug>.zip --force
SH
```

   `--force` replaces the installed version; an active plugin stays active.
   Go on with 2b.

**For both routes**, 2b to 6 stay as they are, a group is measured after its last
member, and the history lines are written when the group is done, with
`"via":"manual"` or `"via":"portal"`. Only after an `ok`: update `last` in the list.
Delete the ZIP at the end of the unit; the snapshot of the old version stays.

### A person does all of it alone, with SFTP

Only when no run is possible. Nothing measures this update and nobody rolls it
back, so first **all** of these must be true; one unknown → do not do it:

- The plugin is active, not `never`, not held in the tracker, not on the waitlist, not
  WooCommerce itself, and belongs to no linked group (update-run.md 1.5).
- Its changelog was read up to the new version, and no database change is in it.
- There is a backup that counts (update-run.md 0.3). On a live site, last night's
  only counts when the site's owner agrees, knowing that later orders are not in it.
- The site's owner said yes to this plugin and this version.

Then give the person this list, with the names filled in:

1. One plugin at a time, at a quiet moment.
2. Unpack the ZIP on your own computer. Check the folder name and the version.
3. **Download the plugin's present folder first**, and keep it: that is the way
   back.
4. Upload the new folder under another name outside the website's folders
   (WP Engine: in `_wpeprivate`), not over the old one. Copying over it leaves old
   files behind.
5. Rename: the old folder out of `plugins` to that same place, the new one into
   `plugins` under the old name. The plugin is missing for a moment.
6. Clear the caches. Is the plugin still active? Look at the homepage, a product,
   the cart and the checkout, without ordering. Something is wrong → put the old
   folder back.
7. No copy, ZIP or old folder stays in the website's folders.
8. Say which plugin, from which version to which, and when.

Afterwards, read the installed version yourself and write the history line with
`"via":"hand"` and `"probes":[]`:

- The new version is there → `"result":"flagged"`: installed, not measured. Update
  `last`, and tell the user that a person still has to test it.
- The old version is back → `"result":"rolled_back"`. `last` stays as it was.
- Another version → write nothing yet; show it to the user.

**A plugin that changes the database** (hard rule 6) is not made safe by
updating it by hand. This procedure does not do it. A person who decides to do it
needs a backup from right before, and a test on staging first.

Not tried on a real site yet: on first use, have the user watch.

---

## 5. In the campaign

On a site with `github.repo`, the campaign shows the list under "Updated by
hand", so that whoever takes over sees it. The server file is the record, the
table is a copy: a refresh writes it again from the file, and a new campaign
starts with it. Without `github.repo`, show it with the plan.

```markdown
## Updated by hand

| Component | Installed → offered | How | Why | Last done |
|---|---|---|---|---|
| example-bookings-pro (plugin) | 4.2.1 → unknown | by a person, from the vendor's account | manual update needed | 2026-12-28 |
| example-tracker (plugin) | 2.0.5 → — | never | changed for this site | — |
```

Only the fixed reasons of campaign.md step 5; `detail` stays on the server.
