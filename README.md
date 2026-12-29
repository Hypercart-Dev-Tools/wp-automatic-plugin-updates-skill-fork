# WP Plugin Updates — an agent skill

Safely update WordPress plugins and WordPress core from the AI coding agent
you already use —
Claude Code, Cowork, Cursor, Codex, or anything that supports agent skills.

No SaaS. No plugin to install on your site. No account. Just a skill that
teaches your agent to update plugins the way a careful senior engineer would:
**judge every update before touching anything, measure the site before and
after, roll back when something breaks, and never skip anything silently.**

(One optional feature — the priority plan, below — uses your own GitHub
repository and, if you also set that up, your existing
vulnerability-monitoring account. It is off unless you switch it on for a
site.)

> **This is a fork.** The skill was created by [EpicWP](https://github.com/epicwp)
> (Robbert Vermeulen);
> the original lives at
> [epicwp/wp-automatic-plugin-updates-skill](https://github.com/epicwp/wp-automatic-plugin-updates-skill).
> This fork is maintained by
> [Hypercart Dev Tools](https://github.com/Hypercart-Dev-Tools) and adds the
> optional priority plan — see [What this fork adds](#what-this-fork-adds).
> The update procedure itself, and the account in "Why this exists" of how it
> came about and where it has run, are the original author's.

## Why this exists

This skill wasn't designed as a product. It grew out of maintaining real
production WooCommerce shops — the kind where a broken checkout costs real
money by the hour. Like most people responsible for sites like that, we kept
postponing plugin updates. Not out of laziness: out of a justified fear that
update #14 of 16 would take the checkout down.

The existing answers all fall short in the same way:

- **Auto-updates are blind.** WordPress core's built-in rollback checks the
  homepage only — a checkout, a payment gateway, or an invoice generator can
  die silently while the homepage smiles back. Host-level auto-updaters are
  a second system fighting whoever else touches the site.
- **Changelogs understate.** A real example: a form plugin's changelog said
  "Fix: Security improvements." What it fixed was an unauthenticated path
  traversal, CVSS 7.5. The one-line changelog is where vendors hide the news.
- **Update dashboards save clicks, not judgment.** They'll bulk-update fifty
  plugins in one click, but they don't read the changelog, don't know that
  your theme hooks into that plugin, don't notice that the target version
  shipped four hours ago and nobody has field-tested it yet.

So the real work — reading sixteen changelogs, checking version jumps,
spotting database migrations, remembering which plugin failed last time —
stays manual. And nobody sustains that discipline by hand. It's exactly the
kind of work a language-model agent is better at than a human: it reads
*every* changelog, *every* time, scores risk from countable facts instead of
gut feeling, digs into CVE databases when the wording smells wrong, and never
gets bored on plugin fifteen.

But judgment alone isn't enough — you also have to check whether the update
actually worked. So this skill measures: HTTP status on the pages that
matter, new PHP errors by signature, active plugins, payment gateways,
shipping zones, product prices, checkout fields — before *and* after every
single plugin. A snapshot is taken first, and on a hard failure the files are
rolled back and the measurements re-verified. Whatever can't be updated
safely is *waitlisted with its reasons* — never silently skipped.

The procedure behind this skill has run on live production WooCommerce shops:
runs of sixteen, fifteen, four and two units (the last one including a
WordPress 6.9 → 7.1 core update) — and it caught things a human wouldn't
have: four target versions shifted *during* the run window, one "up to date"
success message that actually meant "your license expired, nothing was
installed", and one update whose 500s were the host's opcache window rather
than the plugin.

Tools that update your plugins save you clicks. This saves you the thinking.

## What it does

1. **Connect** — a guided, conversational setup per site: SSH access (the
   skill helps you find and configure it, even if you've never used SSH),
   WP-CLI check, error log, a safe working directory outside the webroot
   (on WP Engine, the host's private directory, after a check that it cannot
   be opened from the web).
2. **Judge** — fresh update list, changelog research (local first, CVE
   databases when needed), and a risk score per plugin built from named,
   countable factors. High risk, database migrations, and dead licenses go
   to a waitlist — with reasons and a date to look again. (A plugin whose update cannot be downloaded
   is waitlisted without changelog research: it could not be installed
   anyway.)
3. **Ask** — you get the plan: order, scores, factors, waitlist. Nothing
   is updated until you approve. No update ever runs unattended, by design.
4. **Measure** — a frozen set of probes runs twice as a baseline: page
   statuses, PHP error signatures, plugin states, and on WooCommerce shops
   also products, payment gateways, shipping zones, and checkout fields.
   A block-based checkout cannot be measured this way; the report then asks a
   person to look at it.
5. **Update** — one plugin at a time (plugins that must move together form
   one group, measured after its last member): snapshot, update (pinned to the exact
   researched version where possible), cache flush, re-measure, compare.
   Hard failure → automatic file rollback, re-verified against the baseline.
   WordPress core, when a release is offered, is the last unit of the run
   under the same discipline: snapshot of the core files, pinned download
   from wordpress.org in the package language the site already runs,
   explicit database upgrade,
   re-measure, file rollback on hard failure.
6. **Report** — what changed, what was skipped and why, what a human should
   still check. Written in neutral professional language you can forward to
   a client as-is.

Not every plugin updates by itself. Commercial plugins whose updater fails,
plugins changed for your site, and plugins you update in your host's portal are
kept on a list. It is carried from campaign to campaign, with a procedure for the
person who does them by hand (SFTP included). See
[references/manual-updates.md](references/manual-updates.md).

Between runs, the site remembers: waitlist, that list, history, and snapshots live on
your server, so every machine (and every agent) you connect from sees the
same state.

### Optional: a priority plan every two weeks

For sites where you switch it on, the skill also keeps one active issue in the
site's own private GitHub repository, its update campaign: what the last run
did, what is left for a person, what someone has asked to be updated, what is
on hold, and — if you also connect a vulnerability-monitoring account — which
installed plugins, themes or core carry a critical, known-exploited or
high-severity vulnerability (including ones with no update offered). Next to each
component's worst flaw it shows whether the update can touch the checkout, and each
batch gets one sentence that weighs the two. Your team's issues are the record of requests and holds; the
server keeps the record of what was done. The plan makes no change to
WordPress — it writes that one issue and its comments, and notes in your
local site config who you approved to read it — so it is the one part you
may schedule. Update runs then
respect the holds your team has filed. See
[references/priority-plan.md](references/priority-plan.md).

## Changed for every site

This fork changes five things for every site: records that survive on WP
Engine, a date on which a waitlisted update is looked at again, a check for
block-based checkouts, a database backup made with your host and confirmed
before anything is updated, instead of a dump written to the server, and a page
that only shows a password prompt no longer counts as measured.
Apart from these five, a site that does not opt in to the features below works
like the original.

## Staging sites behind a password

A staging copy that asks for a user name and password can be connected too. You
type the login once, in your own terminal, into a file on your own computer. The
agent uses that file to load the site's pages; it does not ask for the password
in the conversation, and the login goes to that one site only. On WP Engine it
can also copy the password from the portal into that file without showing it. Everyone who
updates the site makes their own file. Only the usual browser prompt is
supported ("basic authentication"), not a login page of another service.

Many staging copies also block all outside connections, so that they do not talk to
payment or marketing services. WordPress then cannot find or download updates. After
your yes, one small file opens only the update servers, and only for the agent's own
commands: [templates/allow-update-hosts.php](templates/allow-update-hosts.php). The
website itself stays blocked.

## What this fork adds

This part is only for sites that opt in, with a `github` block in the site's
entry in your config (see [SKILL.md](SKILL.md)). Vulnerability screening is a
second, separate setting. For a site that has opted in, this fork adds:

- **One active campaign issue per site.** Setup asks once whether the site has a
  private GitHub repository to track updates in; answer no and nothing is
  switched on. All update rounds of a site are followed in one open issue in
  its own repository, recognised by the site's address, whoever opened it. The
  skill looks for it before anything else and asks before it creates, closes or
  reopens one; if the campaign has gone quiet for two rounds, it asks whether
  to close it and start fresh.
- **Anyone can pick up the round.** The issue says where things stand, what
  the last run did and what is left for a person, and is assigned to whoever
  is on it. A colleague with access to the server and the repository
  continues from there. After each real run you approve, its result is posted
  as a comment, unless you decline that.
- **What happened on your other sites, for your eyes only.** Name sibling
  sites in the config, and the plan tells you how the same version went there.
  It changes no score, and nothing about another site is ever written into
  this one's issue or report.
- **A priority plan** — the review described above, kept in that issue and
  refreshed on a cadence you set (14 days by default). When you select an
  opted-in site, the skill mentions it if the plan is overdue; it never starts
  one by itself.
- **Requests and holds from your issue tracker.** An *open* issue counts
  when it carries the request label or the hold label and its body has a
  line of its own naming an installed component: `plugin: <slug>`,
  `theme: <slug>` or `core: wordpress`. Naming a plugin in a sentence is not
  enough. If an issue has both labels, it is a hold. Closing the issue ends
  the hold or request.
- **Holds are applied in every update run.** On an opted-in site, each run
  reads the issues live, so it needs GitHub to be reachable and stops if it
  is not. A held plugin is left out of the run, together with any plugin
  that has to move with it; it is reported as held and is not added to the
  waitlist. A hold issue without a usable component line
  stops the run: you add the line, remove the hold label, or tell the agent
  which component the hold covers. A request without one is only listed.
- **Vulnerability screening, if you set a source.** Installed plugins,
  themes and core are checked against the monitoring account the site is
  already connected to — Patchstack's App API with a read-only key, or its
  dashboard in a browser you are signed in to. On WP Engine the portal's own
  "Plugins and themes" page works too. Reading in a browser needs you at the
  computer, so not in a scheduled refresh. The WP Engine page does not cover
  WordPress core. It runs with each plan refresh and
  again at the start of each update run. Among the updates that
  are free to move, one that fixes a critical or known-exploited finding
  goes first, then those that fix a high-severity finding or were requested, then
  routine ones. The existing
  rules still come first: core is last, plugins that belong together move
  together, and an update that is held or still blocked on the waitlist stays
  out. Every update still
  needs your approval. Themes are screened and reported, not updated.
  Without a source, the plan says screening is not configured.
- **The host's own updater, if you name one.** For a site on WP Engine with
  Smart Plugin Manager, the agent can read its page in a browser you are
  signed in to: whether it is active or paused, when it runs next, which
  plugins it manages, and what failed or was rolled back in its last round.
  The plan shows this, and flags a hold or waitlist entry on a plugin the
  host would update anyway. An update run still stops while the host's
  updater is active, until you pause it yourself. It carries no
  vulnerability data, so it does not replace screening, and the agent only
  reads Smart Plugin Manager, never changes anything in it. So far only its list of
  sites was read on a live account, not its update reports.
- **Careful publishing.** The plan is only written to a repository that is
  private and whose list of people with access you have confirmed. If either
  cannot be checked, nothing is published.

The issue tracker and the server each keep their own record — requests and
holds in the tracker, run history and the waitlist on the server — and
neither overwrites the other. Where they disagree, the plan says so.

This part is new and has not yet had the production mileage described above.
The API is asked three separate questions — which findings are critical, which
are known to be exploited, and which are high. The first time it is used on a
monitoring account, compare each of the three counts with what the provider's dashboard
shows for the same site. Until a count has matched, the plan marks that part
of its coverage as unknown.

## What you need

- An agent that supports skills: Claude Code, Cowork, Cursor, Codex CLI, or
  any tool that reads `SKILL.md` / `AGENTS.md`.
- SSH access to your site. Most hosts have it, even if you've never used it —
  the skill walks you through finding it for Kinsta, SiteGround, Cloudways,
  WP Engine, cPanel/Plesk hosts, and more.
- WP-CLI on the server (the skill installs it in your home directory if missing).
- Your own agent subscription/API usage — the skill is free; the tokens are yours.
- Only for the optional priority plan: the GitHub CLI (`gh`) signed in on
  your machine and a private GitHub repository for the site. Vulnerability
  screening is optional on top of that, and needs a Patchstack account that
  already monitors the site, or a site hosted on WP Engine.
- Only when you want the agent to read or click in a portal you are signed in to
  (WP Engine, Patchstack): Chrome with the Claude or the ChatGPT extension. The
  agent works in its own tab of the Chrome you use every day; you sign in
  yourself. Other agents can use Chrome's remote control. See
  [references/browser.md](references/browser.md).

## Install

These commands install this fork. For the original skill without the
priority plan, clone
[epicwp/wp-automatic-plugin-updates-skill](https://github.com/epicwp/wp-automatic-plugin-updates-skill)
instead.

**Claude Code** (personal skill, available in every project):

```bash
git clone https://github.com/Hypercart-Dev-Tools/wp-automatic-plugin-updates-skill-fork.git ~/.claude/skills/wp-plugin-updates
```

**Codex CLI:**

```bash
git clone https://github.com/Hypercart-Dev-Tools/wp-automatic-plugin-updates-skill-fork.git ~/.codex/skills/wp-plugin-updates
```

**Cursor:**

```bash
git clone https://github.com/Hypercart-Dev-Tools/wp-automatic-plugin-updates-skill-fork.git ~/.cursor/skills/wp-plugin-updates
```

**Cowork:** download this repo as a ZIP (green "Code" button → Download ZIP),
then in Cowork: Customize → **+** → Skills → upload the ZIP. Note: Cowork
runs in its own sandbox — if the SSH connection test fails there, use Claude
Code instead.

**Any other agent** (workspace mode — no skill support needed):

```bash
git clone https://github.com/Hypercart-Dev-Tools/wp-automatic-plugin-updates-skill-fork.git
cd wp-automatic-plugin-updates-skill-fork
# start your agent here — AGENTS.md/CLAUDE.md route it to the skill
```

## First use

Start your agent and say something like:

> "Connect my WordPress site for safe plugin updates."

The setup is a conversation, not a form. Afterwards:

> "Update the plugins on mysite."

The first run on a site is offered as a **dry run**: the full process — risk
scores, plan, baseline measurements — without updating anything. (It does
keep its notes and measurements in the working directory on the server.) Do that
once; it builds trust and catches setup issues while nothing can break.

## Safety model

The skill operates under hard rules the agent may never break, including:

- Never more than **one plugin at a time** (or one linked group that must
  move together) — otherwise you can't know what broke the site.
- **Nothing is ever left where the web can reach it** — snapshots
  live outside the webroot, or on WP Engine in its private directory.
- **Never a real order, never test email** — nothing that fires payments,
  invoices, or messages to customers.
- **The database is never restored automatically.** Files yes; a DB restore
  destroys orders that arrived in the meantime and always requires a human.
- Plugins that run **database migrations are never auto-updated** — waitlisted.
  The only migration the skill ever runs is WordPress core's own database
  upgrade, inside the core unit, once a recent backup is confirmed (on a live
  site: one made that day for the run).
- Snapshots are kept **at least 30 days** — premium plugins often can't be
  re-downloaded.
- **No database dump is written to your server.** A backup is made with
  your host before a real run, and nothing is updated until it is confirmed. On
  WP Engine the agent can click it for you, in a browser you are signed in to,
  after you say yes.
- **When in doubt, it stops and asks.** A skipped plugin costs nothing;
  a broken shop costs money.

A note on privacy: every command on your server runs over *your* SSH
connection from *your* machine. There is no third-party service in between.
Your agent also loads your site's pages to measure them and looks up
changelogs and vulnerability reports on the public web. Whatever your agent
reads (plugin lists, changelogs, probe output) is processed by your own
agent's model provider, under your existing agreement with them.

The optional priority plan is the exception, and only on sites where you
enable it: it publishes the site's component names and versions, with what
is requested and held, and the results of the runs you approve, to the private
GitHub repository you name. It refuses
to publish to a repository that is not private, and asks you to confirm who
has access first. Only if you have also configured screening does it read
vulnerability data from the monitoring account the site is already connected
to (through that provider's API with a read-only key — the lookup sends the
site's hostname and the provider's ID for the site — or by reading its
dashboard, or WP Engine's portal, in a browser you are signed in to) and
publish those findings in the same issue.

## What it deliberately does not do

- **Theme updates** — out of scope for now; on the roadmap.
- **Multisite core updates** — out of scope; treat multisite as unsupported.
- **Unattended updates** — the plan-approval gate is the product, not a
  limitation. (The optional priority plan can be scheduled; it changes
  nothing in WordPress.)
- **Database rollbacks** — by design (see safety model).
- **Sites without SSH** — not yet. Open an issue naming your host; if enough
  people are stuck on the same one, that shapes what gets built next.

## FAQ

**Is this safe to run on production?**
It was built *on* production, for production. Judgment gate before, frozen
measurements before/after, snapshot + verified rollback, and hard stop
conditions. Start with the dry run and read the plan it shows you. And keep
your regular backups running — this complements them, it doesn't replace them.

**Does it handle premium plugins?**
Yes. It detects the update channel per plugin, knows vendor channels can't be
version-pinned (and re-verifies the target right before updating), flags dead
licenses as commercial actions instead of retrying them forever, and keeps
vendor snapshots — often your only copy of that version.

**Why does it need SSH? My host has a one-click updater.**
The one-click updater is exactly the "clicks, not judgment" problem this
exists to solve. SSH + WP-CLI is what makes snapshots, targeted rollbacks,
error-log reading, and server-side measurement possible.

**Can I use it for client sites?**
Yes — that's its natural habitat. The final report is written in neutral
professional language, so you can forward it under your own name.

**Multisite?**
Untested. Treat it as unsupported for now.

**What does a run cost?**
The skill is free (MIT). A run uses your own agent's tokens — changelog
research on a site with 15–25 pending updates is the bulk of it.

## Contributing

The risk model and the probe set get better through field reports. If a run
missed a risk factor, needed a probe that didn't exist, or hit a host where
setup failed — [open an issue](https://github.com/Hypercart-Dev-Tools/wp-automatic-plugin-updates-skill-fork/issues).
PRs welcome, especially host-specific setup guidance and new probes.

Reports about the priority plan belong here. If what you found is in the
original skill and not specific to this fork, the
[original project](https://github.com/epicwp/wp-automatic-plugin-updates-skill/issues)
benefits from hearing it too.

## License

MIT — see [LICENSE](LICENSE). Built by [EpicWP](https://github.com/epicwp)
from a battle-tested internal procedure; the copyright notice in LICENSE is
theirs and stays. The priority plan was added in this fork by
[Hypercart Dev Tools](https://github.com/Hypercart-Dev-Tools) under the same
license.

**Disclaimer:** you run this on your own sites at your own risk. It is
designed to be careful, but no update process is risk-free. Keep backups.
