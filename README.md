<p align="center">
  <img src="pics/SprintManager-Logo.png" alt="SprintManager Logo" width="200">
</p>

<h1 align="center">SprintManager</h1>

<p align="center">
  <strong>Agile/Scrum sprint management, right inside GLPI.</strong><br>
  Link tickets, changes, and project tasks to sprints. Track capacity. Run standups.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/GLPI-10.0%20%7C%2011.0-blue" alt="GLPI 10/11">
  <img src="https://img.shields.io/badge/PHP-8.1+-purple" alt="PHP 8.1+">
  <img src="https://img.shields.io/badge/License-GPLv3-green" alt="GPLv3">
  <a href="https://buymeacoffee.com/therealdvb"><img src="https://img.shields.io/badge/Buy%20me%20a%20coffee-FFDD00?logo=buymeacoffee&logoColor=black" alt="Buy me a coffee"></a>
</p>

<p align="center">
  SprintManager is free and GPLv3. If it saves your team time, you can
  <a href="https://buymeacoffee.com/therealdvb">buy me a coffee</a> ☕
</p>

---

## What it does

SprintManager brings Agile/Scrum sprint management to GLPI. Create sprints, build backlogs by linking existing GLPI items, assign team members with capacity tracking, and run standups with interactive item reviews.

### Features

- **Agility cockpit** - A per-sprint continuous-improvement tab combines soft or enforced per-person WIP limits, status mappings for linked Tickets / Changes / Problems / Project Tasks, SLA/deadline risks, historical confidence forecasting, an interactive scope/availability scenario planner, smart owner suggestions, entity-wide epics, retrospective actions and a **team pace** card that shows per member whether they are ahead, on schedule or behind against the elapsed working-day share of the sprint
- **Definition of Ready & Done gates** - Global DoR/DoD checklists (plugin settings) enforced through dialogs: the Scrum Master confirms every DoR check when assigning backlog items to a sprint (single or bulk), members confirm the DoD checks when moving an item to In Review or Done (board drag or quick edit), and the quick-edit dialog shows DoD completion at a glance
- **Maximum capacity per item, credit guard and retro voting rules** - Optional maximum capacity % per item (10, 15, 18, any value): above it the planner gives a reason, and the Scrum Master approves it or lowers the capacity inline when the item joins the sprint. Assigning an item that pushes its customer past the credits agreed for that sprint asks for confirmation first. In the retrospective every member has a fixed number of votes (default 3) and nobody votes on their own input. The three most voted themes automatically become actions with an inline owner picker, the rest is greyed out and returns once in the next retrospective, where one click adds it to the list
- **Creditfall** - From the kick-off of a sprint (the moment it is set to active) the plugin snapshots the credits on every item and logs each time credits leave the sprint: carried over, back to the backlog, lowered or removed. The Creditfall page under Credits shows per sprint the path from the agreement with the customer through the kick-off to what was delivered, the creditfall per customer and per person, and the items behind it with reason and target sprint. Work still open counts as creditfall once the sprint is completed
- **Start, complete and close out a sprint** - The sprint header carries a *Start sprint* or *Complete sprint* button for the Scrum Master. Completing a sprint with unfinished items opens a close-out screen where every open item is carried over, sent back to the backlog or left in place, with a reason, in one step
- **Stand-up in one click** - *Start stand-up* on the meetings tab and the dashboard creates today's stand-up and opens it
- **Mark as done from the meeting** - The Scrum Master marks an item done straight from the item row in the kick-off, the stand-up and every item list of the review. The row updates in place and the filters stay
- **Review starts with what is still in progress** - The guided Sprint Review opens with every item that is neither done nor blocked, and its wrap up lists the unfinished items with a chip showing where each was carried over to
- **Actionable signals** - Scrum Masters and helpers receive an in-plugin action inbox for approvals, blocked work and dependencies. An hourly GLPI cron task adds meeting reminders and escalates approval requests waiting longer than two days. Signals link directly to the affected object and can be dismissed
- **Retrospective follow-through** - Start / Stop / Continue ideas and concrete actions support optional anonymity, voting, owners, due dates and completion. Every retrospective opens with **Follow-up of earlier actions**: all actions agreed in the previous retrospective of the same sprint series (same entity and template, shared team), done ones included, plus actions still open from older retrospectives. Each action keeps one identity across sprints, shows where it was agreed, its owner, due date and status, and gets a progress note, an evaluation and a *did it help?* per retrospective, so earlier discussions stay readable.
- **Availability-aware capacity** - Dated availability overrides (leave, part-time periods, holidays), managed on the **Sprint Members** tab right next to the member capacity settings, reduce effective member capacity in validation and dashboards instead of treating the whole sprint as one fixed percentage
- **Saved Kanban views** - Owner and tag filters plus optional owner swimlanes persist per user and sprint. Configured WIP limits are shown directly in column counters and can reject excess work server-side
- **Overview control centre** - Active sprint health stays separate from completed-sprint statistics. Advanced filters cover dates, entity, Scrum Master, member, project, template, epic, type, tag, blocked work, overload and predictability. Filters are shareable through the URL or saved locally. Additional charts show scope stability, flow health, capacity versus delivery and dependency health, with sprint drill-down and comparison views

- **Sprint management** - Create sprints with configurable duration, goals, status, and sprint numbers
- **Overview page** - The SprintManager menu opens on a landing page with a side navigation (Overview, Sprints, Backlog, Credits, Templates, Settings) that wraps every SprintManager page, using GLPI's own Tabler card/list-group styling. The **Overview** section aggregates every completed sprint in the selected period (*Today, This week, This month, 6 months, This year, All time* — filtered on the sprint end date) into KPI tiles: completed sprints, completed points, average velocity, predictability, items completed, velocity consistency, average fastlane capacity, adhoc, carry-over and blocked items — each with a **delta against the previous, equally long period**. Four more tiles come out of the history log and the approval queue: **average cycle time**, **days spent blocked**, **rework rate** (done items that were reopened) and the **average approval wait** with the accepted-request share. Below the tiles: a velocity trend with predictability line, planned-vs-delivered including carry-over, a fastlane & adhoc chart, ranked breakdowns per member and per linked item type, a **workload-per-member card** (regular + fastlane + dependency capacity against availability, with average load, peak load and the number of sprints over capacity) and a per-sprint detail table (all charts inline SVG). Backlog, Templates and Settings live in the same side navigation, so SprintManager occupies a single entry under Assistance
- **Sprint backlog (per sprint)** - Add manual items or link existing GLPI Tickets, Changes, **Problems**, and Project Tasks via searchable AJAX dropdowns
- **Global Backlog page** - Dedicated page for items waiting to be assigned to a sprint, with 1-click "Add to backlog" buttons on every Ticket / Change / Problem / Project Task, a compact **planning line + quick-edit dialog** on that same Sprints tab once the item is on the backlog (owner, capacity, target sprint, category, customer + credits) and a filter bar. Rows are **compact and read-only** (owner, proposed sprint, estimated capacity, type/fastlane/blocked icons). A per-row **edit modal** handles name, owner, capacity, sprint and flags in one place, with a **live capacity preview**: total, used-in-sprint, pending-from-backlog and what stays free for the chosen owner in the chosen sprint. The same free-capacity **chip** shows on the row. Cross-member dependencies can be added straight from the backlog (members of the pre-selected sprint only). Rows show a **Ready** badge once owner + capacity + sprint are set, the Scrum Master can **Assign all ready** in one click, and items can be **dragged into a manual order** (persisted)
- **Backlog board** - The backlog opens on a board with *Unplanned* on the left and one column per active or planned sprint, grouped per project, owner or category. Dropping a card proposes a sprint, the assignment stays with the Scrum Master. Select several cards to propose a sprint, set owner or estimate, tag, park or block in one go, drag a selection or a whole block, or let **Fill to capacity** propose unplanned work for a sprint. Every column shows the team capacity that is assigned, proposed and free, and a card that is still proposed for a sprint that is over turns red
- **Backlog forecast** - The *Forecast* view is a dashboard to walk through with a customer: open, proposed and unplanned work, one block per sprint with its capacity per category and largest items, and the progress per project, for everything or for one category. The backlog exports to Markdown and CSV
- **Backlog categories & capacity steering** - Admin-defined categories (name + color, Settings → SprintManager) group the backlog into collapsible sections with item counts, capacity subtotals and per-section **priority rank numbers** (top = pick up first). Drag items between sections to recategorize. A **capacity-per-category dashboard** on top of the backlog shows, per selected sprint, how much estimated capacity is routed to each category — against an optional **per-category cap (%)** the Scrum Master sets inline, with a red overflow badge. A **Parked** tier parks long-term/low-priority items outside the active planning and totals
- **Prognosis matrix & work supply** - The backlog dashboard shows categories × the next (up to 4) sprints with per-cell capacity vs cap, a "Not yet planned" column, totals against each sprint's team capacity (with the sprint's own **fastlane capacity limit** reserved up front), and a **work supply** column (backlog capacity ÷ average delivered capacity per sprint, never less than the configured category minimum) telling you how many sprints of work each category holds
- **Customers & credits** - Every sprint item is planned as a capacity % **and** charged to one customer for a number of credits. Customers are funded two ways, and both are visible side by side: a **retainer** grants a fixed number of credits every sprint (e.g. 3000), and a per-customer **ledger** holds the credits bought up front (purchase or correction, reference, booking and expiry date)
- **How a sprint is funded** - Delivered work spends the sprint's retainer grant first and only draws on the bought wallet beyond it. Open work in a sprint only *reserves* (of the grant first, then of the wallet), and backlog work is a *pipeline* that is not committed yet. A grant a *completed* sprint never used **lapses** — it does not carry over — and the agreement in force (grant and cap) is frozen into that sprint when it completes, so raising the retainer later never rewrites history. Open items left in a completed sprint are not charged, they are carried over or sent back. A customer is only funded in a sprint of its own entity (or a child entity when the customer is recursive), items in a cancelled sprint are not charged, and a parked open item is out of the money until it is unparked
- **How the wallet is kept** - Per purchase and per date: every draw a sprint makes past its grant is dated on that sprint's end date (a running sprint draws today) and covered by the lots valid on that day — the lot expiring first goes first, then the oldest booking. Only the part of a lot nobody drew on lapses, a draw after a lot expired is not covered by it, a purchase dated after today is shown as *dated ahead* and not counted yet, and a negative booking is a write-off whose own expiry date restores nothing. *Left* is the wallet today. *Free* is that wallet after what open work already reserves, and it is what the forecast, the advice and the low-balance flag judge
- **Retainer & credit agreements** - The retainer is a list of dated rules on the customer: from that sprint start date, this many credits per sprint and an optional cap, until the next rule starts. A newer rule always ends the one before it, a rule with 0 credits ends the retainer, and a change agreed for later is entered today and shown as *upcoming*. The cap **flags** an over-committed sprint in the matrix and the forecast (it warns, it does not block the save — the same steering model as the category limits). Per sprint that agreement can be raised or lowered per customer from an *Agreement* button in the credit plan on the Credits page, exactly like the category limits, so a future sprint can be given more room
- **Credits page** - Next to Overview / Sprints / Backlog: portfolio tiles (granted, used, lapsed, in backlog, bought, drawn from the wallet, left), a balance sheet per customer with a utilisation bar and low-balance / overdrawn flags, a **trend chart** with one line per customer (their agreed volume appears as a dashed line when you isolate them) plus a *Mix* view per sprint, a **lapsed credits per sprint** table showing the agreed work left on the table, a forecast against the agreed volume, and the recent bookings. A **credit plan per sprint** shows per customer what the running and coming sprints claim against what was agreed, with assigned and proposed work apart and the totals over the horizon
- **Credit catalogue** - Credit managers keep a catalogue of products and tasks with a default number of credits, arranged in nested folders (*Catalogue* in the side navigation, with add / edit / delete on the page). On any item an engineer picks the customer and a product, and the default credits are filled in. The amount stays editable and *Manual credits* is always available. The product stays on the item for reporting (search, CSV column). Credit managers **drag rows to reorder** the catalogue (a folder takes its subtree along, the order drives every product picker), and saving an entry returns to the catalogue
- **Credit flow per customer per sprint** - On the Credits page, pick a customer and see sprint by sprint where their credits went: a stacked bar per top-level catalogue folder (manual credits as their own segment) and, per tag, a 100 %-stacked bar over the backlog categories that tag picked up. Dependency credits follow the parent item
- **Required tags** - A plugin setting makes at least one tag mandatory on every item: the item form, the quick-edit dialog and the backlog edit dialog refuse to save without one (flagged inline, enforced server-side). Saves that do not carry the tag field (board drags, status sync, templates, carry-over) are left alone
- **Credit permissions** - The money view — the Credits page, customers, balances, the credits matrix and the credit sections of the export — sits behind a separate `plugin_sprint_credits` right (READ to see, CREATE to add customers and book credits, UPDATE to edit them and set per-sprint agreements, PURGE to delete), grantable per profile **or** to individual users as named **credit managers** in the settings (view, or manage which holds all four). Picking a customer and a credit amount **on a sprint item** needs neither: that follows the ordinary item rights, so every sprint member can fill it in while planning
- **Category trend chart** - Overview line chart per backlog category over the completed sprints (capacity % or completed-vs-planned % per category per sprint, category colours, click a legend entry to isolate a line)
- **Inflow vs outflow chart** - Weekly view of new backlog work versus work assigned or resolved (per category), backed by a flow-event table so auto-cleaned items keep counting
- **Aging badges** - Unplanned active backlog items older than a configurable threshold get an amber (and later red) badge nudging to schedule or park them
- **Auto-clean solved backlog items** - Optional setting (default on): a backlog item is removed as soon as its linked ticket/change/problem/project task is solved or closed. A daily cron sweep catches changes made outside the normal update flow
- **Team retrospectives & guided meetings** - Every sprint member can add Start/Stop/Continue input and vote (one vote per user, toggleable) before and during the retrospective. Sprint Review and Sprint Retrospective meetings include a **timeboxed guided agenda stepper** (phase timer included) on the meeting page itself. Agility actions (vote, toggle, add, mark signal read) update in place without a reload
- **Sprint item tags** - Admin-defined tag pool (Settings → SprintManager → Sprint item tags). Members assign multiple tags from that pool to any sprint item via a checkbox group on the item form. Tags render as pills next to the item name everywhere (Sprint Items, Dashboards, Backlog, Meeting review) and a `.sf-tag` dropdown in every filter bar lets the team filter on a single tag. Backed by a junction table so tags survive item edits and are deduplicated case-insensitively
- **Fastlane** - Mark backlog items as fastlane via an inline toggle. When assigned to a sprint, fastlane items appear in a dedicated **Fastlane** tab on the sprint where multiple sprint members can be linked to the same item, each with their own assigned capacity. The item's owner is **auto-added as the first fastlane member** on assignment so fastlane items never land memberless. Fastlane allocations are validated against the member's remaining sprint capacity and surfaced as a separate "Fastlane" category on the dashboard, so the team can steer how much sprint effort goes to fastlane work. Each sprint can set an optional **fastlane capacity cap (%)**: the dashboard and export show the allocated total against the cap and flag any **overflow** with a red badge
- **Cross-member dependencies** - Every sprint item has a **Dependencies** tab where the owner can couple one or more colleagues (helpers) to the item with their own capacity %, so review-blocked or hand-off work is explicit instead of silently parked. A new **STATUS_DEPENDENCY** workflow state marks items "waiting on someone". Resolving (or removing) the last open dependency on such an item auto-flips it back to *In Progress*. Helpers see their open obligations as a separate **Dependencies** category alongside Sprint items and Fastlane: the capacity bars (team + personal) get a teal **Dependencies** segment, the dashboard adds a stat card, every item list (Sprint Items, Dashboard regular + fastlane, Fastlane tab, PDF export) renders a teal `link N` pill next to items with open dependencies, and helpers get a compact "Helpt op" list on their member card. The meeting kick-off / standup / review tables gain a **Waiting on** column listing each open helper + capacity %. Dependencies can also be added inline from any Quick edit modal without leaving it. The end-of-sprint export includes a dedicated **Dependencies** section (PDF) and a per-helper dependency block (CSV). In the ***My work* view**, the dependency stat card also counts items where *you* are the open helper — not just items you own — and the Dependencies section keeps **resolved** rows visible with a green *Resolved* / red *Open* badge and a one-click **Resolve** button for your own dependency. A dependency can also carry **its own credits and catalogue product** for the helper's billable share, charged to the parent item's customer and counted on the Credits page, in the balances, the charts and the CSV export
- **Team members** - Assign members with roles (Scrum Master, Product Owner, Developer, Tester, Designer, DevOps, Analyst) and capacity percentages (in **0.5% steps**, so tiny support slots are expressible). The *Sprintleden* tab opens with a **team dashboard** on top — per-member cards showing sprint progress % (done / total items including fastlane), a stacked capacity bar (regular + fastlane), a fastlane-items badge, and status distribution pills — followed by a compact settings table underneath for role + capacity edits
- **Capacity tracking** - Set capacity per sprint item with a granular dropdown (1-5% then 5% steps up to 100%). Dashboard shows per-member usage with visual overload detection and a Regular + Fastlane + Dependencies breakdown. **Fastlane and dependency allocations may overflow past 100%** (regular items still enforced) — the capacity bar scales to fit, shows a striped red overflow band past the 100% marker line, and the save returns a yellow warning instead of an error. Use it to capture real interrupt load that exceeds nominal capacity
- **Scrum Master controls** - Optional plugin setting (Setup > General > SprintManager, or the wrench icon on the Plugins list, or SprintManager menu → Settings) to restrict **capacity editing on regular sprint items to the Scrum Master** while leaving fastlane capacity editable for every sprint member. Scrum Master reassignment is always locked to the current Scrum Master: only they can hand the role off. **Assigning an item to a sprint is Scrum-Master-only on every write path** (backlog, item form, and the sprint's Ticket / Change / Problem / Project Task tabs): a non-Scrum-Master picking a sprint on the item form creates a pending assign request instead, and the relation tabs' link form is hidden and rejected server-side — so the approval queue cannot be bypassed. A second optional setting converts a backlog item's **estimated capacity % into story points (1% = 1 SP)** the moment it is assigned to a sprint (explicit estimates are never overwritten)
- **Dashboard** - Stats cards (total items, done, in progress, **in review**, blocked, story points), progress bar with matching legend, **team activity line chart** with **From / To date pickers** clamped to the **sprint's start/end window** so any sub-range can be inspected (zoomed) without a page reload — backed by an AJAX fragment refresh, items overview, dedicated Fastlane items section, and team capacity visualization (Regular + Fastlane + Dependencies stacked, with overflow indicator) with Global and *My work* view toggle. Fastlane and Sprint Items sections are **collapsible** — your expand/collapse preference persists per sprint + view. The dashboard also shows a **burndown chart** (remaining story points per day vs. the ideal line, with a dashed *remaining excl. blocked* line and a red-shaded blocked share so stuck points don't hide real progress), a **velocity chart** (this sprint and the six before it, with an average line over the completed sprints in that window), and an **"At risk" widget** that gathers blocked items, in-review/done items whose linked ticket is still open, and items with open dependencies (listing the **helpers the item waits on**, not just the owner) — all inline SVG, reconstructed from the audit history
- **Sprint header bar** - Every sprint tab (Dashboard, Board, Items, Fastlane) opens with a context bar: status, name, date range, days remaining, goal, an item-progress bar, and a **sprint switcher** to jump straight to another planned/active sprint
- **Kanban board** - A **Board** tab on every sprint groups items into columns (To-do, Scheduled, In Progress, In Review, Dependency, Blocked, Done). Drag a card to another column to change its status (saved instantly). Cards show owner, story points, capacity, tags, dependency and fastlane indicators. Respects per-item permissions — you can only move your own items unless you have full update rights
- **Filter + sort on every table** - Shared filter bar on Dashboard (global + personal), Sprint Items tab, Meeting tab (fastlane + regular) and Audit log: free-text search, status dropdown (including a "**Not done**" shortcut that hides completed items), owner dropdown. Filters auto-apply on selection (no Apply click needed) and a **Reset** button clears everything. Clickable column headers toggle asc/desc sort
- **Meeting management** - Schedule kickoffs, standups, reviews, and retrospectives with a required facilitator
- **Standup review** - Review all sprint items inline with read-only status / owner / note cells split into a **Fastlane** section above the regular **Sprint Items Review** — both **collapsible**, with the preference persisted per meeting. Each item shows its type icon and linked item with project name
- **Adhoc flag** - Mark a sprint item as **Adhoc** (work that entered the sprint after kick-off) from every quick edit, the item form or the backlog. Inside a sprint the Scrum Master applies it, anyone else's change becomes an approval request. Flagged items get a violet highlight + badge on the dashboard, *My work* view and meetings
- **Newly-blocked highlight** - Each meeting compares every item's blocked state against what the **previous meeting** saw. Items that became *blocked* since then get a red row highlight + a "Newly blocked" badge, so the Scrum Master immediately spots fresh blockers. Items already blocked last time stay un-highlighted and don't keep re-flagging in later meetings. The baseline is a per-meeting snapshot recorded when a meeting is viewed (with an audit-log fallback for meetings created before the feature), so it carries forward reliably regardless of scheduled meeting dates
- **Quick edit everywhere** - Per-row pencil button on Dashboard (global + personal), Sprint Items tab, and Meeting tab opens a modal to edit name, status, priority, owner, story points (non-fastlane only), capacity and note in one place. Saves via AJAX. Row cells refresh in place without a page reload
- **Quick edit the *linked* item too** - A small ✎ next to the linked Ticket / Change / Problem / Project Task name opens a modal to update the **source** item without leaving SprintManager: status on Tickets, Changes and Problems, status + percent-done on Project Tasks. Rights follow GLPI's native ACL (`canUpdateItem`) and writes go through `$item->update()` so history, notifications, and business rules fire as usual
- **Audit log** - Dedicated tab per sprint aggregating every change to the sprint, its items, members, meetings, and fastlane allocations. Timestamp, color-coded area badge, affected item, action verb, old → new diff, and acting user. Filter bar with area dropdown. Item changes that came from a meeting save (form bulk-update or quick-edit during a ceremony) get a **"via Meeting <name>"** badge so you can tell ceremony-driven edits apart from individual ones, and those rows are excluded from the team-activity chart so kick-offs / refinements don't skew per-member counts. **Sprint-window retention**: each sprint keeps its own audit history for the full `date_start` → `date_end` range, so completed sprints stay fully viewable. The nightly cleanup cron only purges rows older than the earliest existing sprint's start date
- **Back to backlog** - Send work back to the backlog via the undo button on each sprint item. You enter a **reason** (stamped into the item note), and for items linked to a Ticket/Change/Problem/Project Task the **sprint item stays in the sprint as a manual placeholder** so its booked capacity keeps adding up — only the underlying item is decoupled and re-created as a fresh backlog row. Manual items (no link) move to the backlog wholesale and keep their blocked flag for the dedicated **Blocked** section. From the meeting view the action is AJAX-driven and updates the row in place without a page reload
- **In-review/done safety highlight** - When a sprint item is **In Review** or **Done** while its underlying ticket/change/problem is still open (or its project task isn't 100% done), the meeting review row is highlighted amber with a "Linked item open" badge and stays highlighted until the linked item is really closed, so reviewers spot work that isn't actually finished
- **Carry over to another sprint** - Carry an item over from the meeting view, the item form or the sprint close-out. The original stays put and a copy lands on the backlog with the chosen sprint proposed, the owner and the carried capacity, so items only enter a sprint when the Scrum Master assigns them. The action confirms in place (toast, row flash and a chip on the row) with no page reload
- **Duplicate-link protection** - Tickets, Changes, Problems and Project Tasks can only be linked to a given sprint once. Attempting to link the same item twice — whether from the Sprint side, the reverse *Sprints* tab on the item, or a direct SprintItem edit — returns a real error message instead of silently creating a duplicate
- **Unified reverse Sprints tab** - The *Sprints* tab on Tickets / Changes / Problems / Project Tasks now reflects reality regardless of how the link was created (SprintItem form, backlog assign, or reverse-tab add), with a working unlink button
- **Permanent delete (Scrum Master only)** - A red Danger zone below the General sprint form lets the Scrum Master purge a sprint and all its items, members, meetings and audit history in one click. Gated server-side and confirmed via a CSP-safe native confirm dialog. Non-Scrum-Master submissions are rejected
- **Persistent notes** - Notes per sprint item carry over between meetings for continuity
- **Smart linked-item display** - Linked Project Tasks show the parent project name in parentheses so tasks with identical names across projects can be told apart
- **Mobile-friendly** - Backlog, dashboard, items and meeting tabs all reflow for phone-sized viewports: tables become horizontally scrollable instead of cropping, the Backlog filter bar collapses cleanly, and stat cards / Kanban columns adapt to the available width

#### Sprint Templates

- **Pre-defined team and backlog** - Define default members and backlog items to quickly bootstrap new sprints
- **Meeting schedule** - Configure recurring ceremonies with flexible scheduling:
  - **First day of sprint** - e.g., Sprint Kickoff (90 min)
  - **Recurring interval** - e.g., Standup every 2 days (15 min)
  - **Day before end / Last day** - e.g., Sprint Review (45 min), Retrospective (45 min)
- **Skip weekends** - Meetings that fall on a Saturday or Sunday are automatically moved to the nearest weekday: end-of-sprint ceremonies (review, retrospective, day-before-end) snap **backwards** to the Friday inside the sprint, while recurring standups snap forward to the next working day. Recurring standups that would land on the same day as a fixed ceremony are skipped, and every generated meeting is hard-clamped to the sprint window so nothing is ever scheduled before the start or after the end
- **Optional ceremonies** - Mark meetings as optional (e.g., Retrospective)
- **Save as Template** - Convert any existing sprint (with members, items, and meetings) into a reusable template
- **Create from template** - Select a template when creating a new sprint. Members, items, and meetings are auto-generated based on sprint dates

#### Role-Based Access Control (RBAC)

- **Sprint management** right - Create/edit/delete sprints, templates, members, and meetings
- **Sprint items** right - Manage backlog items with standard CRUD permissions
- **Own items only** right - Users can create items and edit/delete only items assigned to them
- Granular per-row permission checks in sprint item lists

#### GLPI Integration

- Full rights management with profile-based permissions
- Entity support and recursive rights
- History tracking on all entities
- Reverse tabs on Tickets, Changes, and Project Tasks

### Supported languages

| Language | Code |
|----------|------|
| English | `en_GB` |
| Nederlands | `nl_NL` |
| Français | `fr_FR` |
| Español | `es_ES` |

---

## Requirements

| Requirement | Version |
|-------------|---------|
| GLPI | 10.0+ / 11.0+ |
| PHP | 8.1+ |

---

## Installation

1. Download the latest release
2. Extract and rename the folder to `sprint`
3. Place it in your GLPI `plugins/` directory
4. Go to **Setup > Plugins** and click **Install**, then **Enable**
5. Go to **Administration > Profiles**, select a profile — sprint rights are automatically granted to Super-Admin

### Upgrading

Place the new files over the existing plugin folder and go to **Setup > Plugins** to run any database migrations.

---

## Usage

### Creating a sprint

1. Navigate to **Assistance > SprintManager**
2. Click **Add** to create a new sprint
3. Optionally select a **template** to pre-populate members, items, and meetings
4. Set the sprint name, duration, dates, goal, and scrum master (required)
5. If a template is selected, meetings are automatically generated based on sprint dates

### Setting up a template

1. Go to **Assistance > SprintManager > Templates**
2. Create a new template with name, duration, and goal
3. Add **Members** - define default team composition with roles and capacity
4. Add **Items** - define default backlog items with priority and story points
5. Add **Meetings** - configure the ceremony schedule:
   - Sprint Kickoff on first day (e.g., 90 min)
   - Standup every 2 days with skip weekends enabled (e.g., 15 min)
   - Sprint Review on day before end (e.g., 45 min)
   - Retrospective on last day, optional (e.g., 45 min)

Alternatively, open an existing sprint and click **Save as Template** to create a template from a sprint that's already configured.

### Managing the backlog of a sprint

1. Open a sprint and go to the **Sprint Items** tab
2. Select a type: **Manual item**, **Ticket**, **Change**, or **Project Task**
3. For Tickets/Changes: a searchable GLPI dropdown appears to select existing items
4. For Project Tasks: first select a Project, then pick a task from that project
5. Set owner, status, priority, story points, and capacity percentage

### Working with the global Backlog

The **Backlog** is a holding area for work that should land in *some* sprint, but hasn't been planned into one yet.

1. On any Ticket, Change, Problem or Project Task, open the **Sprints** tab and click **Add to backlog**. The tab then shows a compact planning line with a **Quick edit** button to set owner, capacity, target sprint, category and fastlane flag without leaving the item. Duplicate adds for the same linked item are skipped automatically.
2. Open **Assistance > Backlog** to see everything in the queue.
3. Use the filter bar at the top to narrow the list:
   - **Search by name** — free-text match on the item name
   - **Type** — Ticket, Change, Project task, Manual, or All
   - **Sort** — Priority, Name, Newest first, Oldest first
   - The active filters live in the URL, so the page is shareable and bookmarkable
4. Rows are compact and read-only: owner, proposed sprint (with a **capacity chip** showing what stays free for that owner in that sprint), estimated capacity, and status icons. Click the **pencil** to edit everything in a modal — name, owner, capacity, sprint, fastlane and blocked flags — with a **live capacity preview** for the chosen owner + sprint. Only the **Scrum Master of the chosen sprint** (or a full updater) can click **Assign**.
5. Use the **link** button on a row (or in the edit modal) to add a **dependency** on a colleague — only members of the pre-selected sprint can be chosen.

### Working with Fastlane items

Fastlane items represent unplanned, urgent work that should be tracked alongside the regular sprint backlog without inflating it.

1. In the global **Backlog**, click the **Is Fastlane** toggle on any item to flag it.
2. Assign the item to a sprint as usual — it now appears in that sprint's **Fastlane** tab (mirroring the Sprint Items tab) instead of being mixed in with regular items.
3. Open a fastlane item and switch to the **Fastlane Members** tab.
4. Add one or more sprint members to the item, each with their own capacity %. The capacity picker is granular (1-5% then 5% steps up to 100%) so you can express very small allocations.
5. Each fastlane allocation counts against the member's total sprint capacity together with their regular item capacity, and is validated so a member cannot be overbooked.
6. The **Dashboard** lists all fastlane items in their own section above the regular sprint items table (below the stats/progress bar), and the Team Capacity table shows a separate **Fastlane** column plus the sprint-level fastlane total — at a glance you can see how much of the sprint is going to fastlane work.

### Running a standup

1. Go to the **Meetings** tab and create a new meeting (facilitator is required)
2. Open the meeting — all sprint items appear in the **Sprint Items Review** table
3. Update status and owner per item using the inline dropdowns
4. Add notes (e.g., "Martijn will call the customer")
5. Check the **Treated** checkbox to mark items as discussed (row greys out)
6. Click **Save** — all changes are persisted in one action

### Monitoring capacity

The **Dashboard** tab shows:
- Four key figures with their unit spelled out: *Progress weighted by capacity* (the main measure), *Items done*, *Story points delivered* and *Blocked*, with the other counts under *More figures* and *How is progress measured?* explaining the difference
- **Analysis and trends** (burndown with the usual range of the last 10 sprints, velocity, team activity) right under the key figures in the *Team* view, collapsible and remembered
- A **My work** strip, the at-risk list, fastlane and dependency sections and the sprint items
- A **Team Capacity** table built on one capacity model used everywhere (team cards, dashboard, backlog, export): *Set* − *not available* = *Available*, *Planned* = regular + fastlane + helping, *Remaining* = available − planned in percentage points, with *Almost full* (less than 10 points left), *Full* and *N% over capacity* as the only warnings. Backlog proposals are shown apart as *Remaining after proposals*
- Toggle between **Team** (all items, full team capacity) and **My work** (only your items, your capacity)

### Carrying an item over and approval requests

- **From the item itself**: the sprint item form has a *Carry over to sprint* card, and the *Sprints* tab of a linked Ticket / Change / Problem / Project task shows a *Sprint planning* line with a *Quick edit* (adhoc, tags, carry-over) once the item sits in a sprint, including a closed one, e.g. a ticket reopened after its sprint was completed. A fresh copy lands in the target sprint, the original stays put.
- **Scrum Master approval**: the Scrum Master of the target sprint carries over at once. Anyone else files a *Carry over* request with a reason. The same holds for adhoc changes inside a sprint, next to the existing assign, capacity and category requests. Requests are always shown as *Requested — waiting for Scrum Master*, never as applied.
- **Cancel your own request** from the sprint's *Requests* tab, the lock notice on the item or the carry-over card.

---

## Project structure

```
sprint/
├── setup.php                   # Plugin registration and hooks
├── hook.php                    # Database install/uninstall/migrations
├── sprint.xml                  # Plugin marketplace metadata
├── composer.json               # PSR-4 autoloading
├── src/
│   ├── Sprint.php                # Main sprint entity
│   ├── SprintItem.php            # Backlog items with GLPI item linking + RBAC + tags
│   ├── SprintItemDependency.php  # Cross-member dependency junction with capacity
│   ├── SprintFastlane.php        # Sprint tab listing fastlane items
│   ├── SprintFastlaneMember.php  # Fastlane item <-> member junction with capacity
│   ├── Backlog.php               # Global backlog page (category sections, capacity dashboard, assign-to-sprint)
│   ├── SprintCategory.php        # Backlog categories + per-sprint capacity caps
│   ├── SprintCreditMath.php      # Pure credit rules: agreement, sprint split, wallet, forecast (no GLPI)
│   ├── SprintCustomer.php        # Customers that buy credits, gathers rows, applies entity scope
│   ├── SprintRetainer.php        # Dated retainer rules per customer, edited inline on the customer form
│   ├── SprintCreditProduct.php   # Credit catalogue: products/tasks with default credits, picker on every item surface
│   ├── SprintCreditFlow.php      # Credit flow per customer per sprint: catalogue folders and tags × categories
│   ├── SprintCredit.php          # Per-customer credit ledger (purchases, corrections)
│   ├── SprintCredits.php         # Credits page: credits per customer, per-sprint history, forecast
│   ├── SprintCreditFall.php      # Creditfall page: kick-off snapshot, fall log, per customer / person / item
│   ├── SprintChart.php           # Shared chart helpers: scales, axis labels, legend, tooltips, empty state
│   ├── SprintUi.php              # Shared card header
│   ├── SprintIcon.php            # One icon per action
│   ├── SprintCloseout.php        # Close-out screen for completing a sprint
│   ├── SprintMember.php          # Team members with roles and capacity
│   ├── SprintMeeting.php         # Meetings with inline item review
│   ├── SprintDashboard.php       # Dashboard with stats, capacity, and team activity chart
│   ├── SprintOverview.php        # Landing page: side nav + cross-sprint statistics per period
│   ├── SprintAudit.php           # Audit log tab + sprint-window retention cleanup
│   ├── SprintExport.php          # End-of-sprint export report (print / save as PDF)
│   ├── SprintTemplate.php        # Sprint templates (save as / create from)
│   ├── SprintTemplateMember.php  # Template default members
│   ├── SprintTemplateItem.php    # Template default items
│   ├── SprintTemplateMeeting.php # Template meeting schedule
│   ├── SprintTicket.php          # Sprint <-> Ticket relation (reverse tab)
│   ├── SprintChange.php          # Sprint <-> Change relation (reverse tab)
│   ├── SprintProblem.php         # Sprint <-> Problem relation (reverse tab)
│   ├── SprintProjectTask.php     # Sprint <-> ProjectTask relation (reverse tab)
│   ├── Config.php                # Plugin settings page (Scrum Master controls, report logo, tags, credit managers)
│   └── Profile.php               # RBAC rights management
├── front/                      # GLPI front controllers
├── ajax/                       # AJAX endpoints
├── templates/                  # Twig templates (GLPI 11)
├── css/sprint.css              # Plugin styles
├── js/sprint.js                # Client-side logic
├── locales/                    # Translation files (.po/.mo)
├── pics/                       # Plugin logo
├── CHANGELOG.md
├── LICENSE
└── README.md
```

---

## License

This project is licensed under the GNU General Public License v3.0 - see the [LICENSE](LICENSE) file for details.

Copyright © 2026 DVBNL
