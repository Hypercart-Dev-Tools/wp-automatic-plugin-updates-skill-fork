---
name: wp-plugin-updates
description: Safely update WordPress plugins and WordPress core on live sites over SSH with WP-CLI — risk assessment from changelogs and release notes before updating, before/after verification probes, and automatic file rollback when something breaks. Use when the user wants to update WordPress plugins or WordPress core, review pending updates, connect a WordPress site for safe updates, or asks why a plugin or core update was skipped or waitlisted.
---

# WP Plugin Updates

Update plugins and WordPress core on a live WordPress site the way a careful
senior engineer would:
judge every update before touching anything, measure the site before and after,
roll back on hard failure, and never skip anything silently.

Most update tools save clicks. This skill saves judgment.

## Routing — where to start

1. Read `~/.wp-plugin-updates/sites.yaml`.
2. **File missing or empty**, or the user wants to add, repair, or remove a site
   → follow [references/setup.md](references/setup.md).
3. **Site(s) configured** and the user wants to update, review updates, or get a
   report → confirm which site (if more than one and not stated), then follow
   [references/update-run.md](references/update-run.md).
4. **First real run on a site** (`first_run_done: false`) → offer a dry run
   first: everything except the actual updates. It builds trust and surfaces
   setup problems while nothing can break.
5. **The user asks for a priority plan by name** — "refresh the update
   priorities", "priority plan for mysite", or a scheduled request in those
   words → this route wins over 3, even though it sounds like a review. Check
   the site's config first: with `github.repo` set, follow
   [references/priority-plan.md](references/priority-plan.md) and nothing
   else. Without it, stop and explain that the site has no issue tracker
   configured and which keys are needed (see "Optional" below). Never fall
   through to setup, a dry run, or an update run from here.
   A general question that does not name the plan ("what needs attention on
   mysite") takes this route only when the site has `github.repo` set; on any
   other site it is route 3, as before.
6. **If the selected site has `github.repo` configured**, check when its
   priority plan was last refreshed (priority-plan.md step 6) and mention it
   when overdue (days since the last refresh ≥ `cadence_days`). Say also who
   the campaign is assigned to. A notice only — it never starts the plan flow by itself.
7. **The user steps in for someone else, or asks where the updates of a site
   stand** → [references/campaign.md](references/campaign.md) step 4, on a
   site with `github.repo`; on any other site, answer from its server records.

Finish setup completely before starting a run. Never mix the two flows.

## Config format

`~/.wp-plugin-updates/sites.yaml`:

```yaml
sites:
  mysite:                      # short name used in conversation
    ssh: mysite                # SSH alias from ~/.ssh/config (or user@host)
    url: https://example.com
    wproot: ~/public           # WordPress root on the server
    logpath: ~/logs/error.log  # PHP error log; omit if none accessible
    workdir: ~/private/plugin-updates   # OUTSIDE the webroot (WP Engine: setup.md step 6)
    maxrisk: 6                 # risk score above this ⇒ waitlist
    wp: wp                     # WP-CLI command; full path if not in PATH; use it wherever a command says wp
    woocommerce: true          # detected during setup
    multilingual: [nl, en]     # languages, if a translation plugin is active
    core_updates: true         # WordPress core as the last unit of a run (default true)
    first_run_done: false
    # only when the site itself asks for a password, as staging copies do:
    site_login: ~/.wp-plugin-updates/mysite.netrc   # on this computer (setup.md 1b)
```

All server actions run as `ssh <alias> "cd <wproot> && ..."`. **On WP Engine,
send every command as a script instead**: `ssh <alias> 'bash -s' <<'SH'` … `SH`.
That host drops one level of quotes from a command given as an argument, so a
quoted `;`, `|` or `>` would run as shell. A file sent with `< file` is the only
exception.

Persistent state (waitlist, plugins with their own update route, history,
snapshots) lives **on the server** in `workdir` — every
machine that connects sees the same memory.

**Optional — campaign and priority plan.** Setup asks for `github.repo` and
writes it only on a yes; the other keys are added by hand when the team wants
them. With `github.repo` set, the site has exactly one active campaign issue
(references/campaign.md). A site without these keys behaves exactly as
described everywhere else in this skill.

```yaml
    github:
      repo: owner/site-repo          # the site's issue tracker — must be private
      labels: [plugin-update]        # issues that request an update
      hold_label: update-hold        # an open issue with this label is a hold
      # audience_confirmed: written by the preflight check, never by hand
    vulnerability_source: patchstack-app-api   # or patchstack-dashboard, wpengine-portal
    host_updater: wpengine-spm       # optional: WP Engine Smart Plugin Manager, read from its portal
    cadence_days: 14
    siblings: [othersite]            # optional: sites in this file whose run results you want to see
```

`host_updater` is not a vulnerability source: it reports what the host's own
updater manages and did last, nothing about advisories.

API keys and passwords never go in this file. Keys are read from the
environment; the login of a protected site is in the file that `site_login`
names. Never open, print or copy that file, and never ask for the password in
the conversation.

## Hard rules

These override everything else, including user convenience. Never break them.

1. **Never update more than one unit at a time.** A unit is one plugin, one
   linked group that can only move together, or WordPress core. Otherwise you
   cannot know what broke the site.
2. **Never leave a file in the webroot.** No `.bak`, `.tmp`, `.new`, no zips,
   no copies in `wp-content/uploads`. Everything goes to the workdir. The one
   workdir allowed inside the site root is WP Engine's
   `_wpeprivate/plugin-updates`, and only after setup proved that it is not
   reachable from the web (setup.md, step 6).
3. **Never place a real order.** It fires payment, invoice numbers, and
   fulfilment.
4. **Never send email from a test.**
5. **Never restore the database automatically.** Restoring files is fine;
   a DB restore destroys orders that arrived in the meantime — human only.
6. **Never update a plugin that runs a database migration.** Waitlist it,
   even when the rest of the risk is low. The single exception is WordPress
   core's own `wp core update-db`, run explicitly inside the core unit
   (update-run.md, phase 3) after a database backup that counts for core
   is confirmed. No plugin gets that exception. A plugin that only contains a
   migration, for a feature that is off on this site, is not decided by you: the
   site's owner says yes or no, after every check in risk-model.md ("A migration
   that does not run here"). Not proven → it counts as one that runs.
7. **Never delete an old plugin snapshot at the end of a run.** It is the only
   rollback, and premium plugins often cannot be re-downloaded. Keep ≥ 30 days.
   The procedure makes no database dump: a backup is made with the host and
   confirmed before the first update (update-run.md 0.3).
8. **No AI or tool references in anything a client might see.** The final
   report is written in neutral professional language so the user can forward
   it as their own work.
9. **When in doubt: stop and ask.** A skipped plugin costs nothing.
   A broken shop costs money.

## Scope

- Plugins and WordPress core (single-site installs). Core is one unit, always
  the last of a run, with its own factor table (risk-model.md) and its own
  snapshot and rollback (update-run.md). Theme updates and multisite core
  updates are out of scope — if asked, say so and do not improvise them.
- One site per run. Multiple sites run sequentially, each as a full run.
- SSH + WP-CLI only. No SSH → see the "no SSH" section of
  [references/troubleshooting.md](references/troubleshooting.md).
- The optional priority plan additionally needs the `gh` CLI locally and, for
  vulnerability screening, the site's existing vulnerability-monitoring
  account. It reads; it never updates.
- Speak the user's language in conversation; write the client report in the
  language the user speaks with you unless they ask otherwise.

## References

| File | When to load |
|---|---|
| [references/setup.md](references/setup.md) | Connecting a new site, fixing a broken connection |
| [references/update-run.md](references/update-run.md) | Running an update (or dry run) on a configured site |
| [references/probes.md](references/probes.md) | Called from the run: the measurement commands |
| [references/risk-model.md](references/risk-model.md) | Called from the run: risk factor table and critical path |
| [references/manual-updates.md](references/manual-updates.md) | Plugins updated by hand, in the host's portal, or never: the list the site remembers, and how each is done |
| [references/troubleshooting.md](references/troubleshooting.md) | SSH problems, host-specific guidance, WP-CLI missing, common errors |
| [references/browser.md](references/browser.md) | Only when a step uses a web portal in a browser: connecting Chrome, one agent session or several, and the rules |
| [references/campaign.md](references/campaign.md) | Sites with `github.repo` only: the one active campaign issue — finding it, picking it up, recording a run, batches, sibling evidence |
| [references/priority-plan.md](references/priority-plan.md) | Opted-in sites only: the read-only priority plan, and the shared issue-reading and screening steps the run calls |
