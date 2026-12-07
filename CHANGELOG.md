# Changelog

All notable changes to this project will be documented in this file.

## [1.3.5] - 2026-12-07

### Added
- **The review opens with what is still in progress.** A new first step in the guided Sprint Review lists every item that is neither done nor blocked, with the full item row: mark as done, quick edit and carry over. A row leaves the list as soon as it is done or blocked, and the counter follows.
- **Interactive wrap up in the review.** The last step shows the unfinished items as full item rows instead of a plain table. A chip on the row shows where the work was carried over to: blue with an inbox while it waits on the backlog, green once it is in the sprint. Counters above the list show how many items are not done, carried over and still without a decision, and the row menu carries over or sends back to the backlog right there.
- **Carried-over chips survive a reload.** A carry-over now records which sprint item it continues, so every meeting view shows the chips on the source row, not only the page the carry-over was done on. New column `carried_from_items_id` on the sprint items.
- **Room of the owner on the board card.** A card in a sprint column shows what its owner has left in that sprint after all assigned and proposed work, as one small chip next to the estimate: grey with the free share, amber when nearly full, red with the overflow. The tooltip holds the breakdown, and an owner who is not a member of that sprint gets a warning icon. Same figures as the chip in the list view.
- **Parent project in more places.** The project of a project task now also shows in the review wrap up and the demo list, on the sprint close-out screen, in the requests list, on the fastlane lists and in the dependencies list of the dashboard.

### Changed
- **Backlog board plans ahead.** The board shows planned sprints only. A running sprint no longer has a column, a card proposed for it stays under Unplanned with the sprint name on it. The forecast and the export still report on the running sprint.
- **Propose, ready, assign.** The card menu says "Propose a sprint" instead of "Move to", a complete proposal reads "Ready to assign", and the column button is "Assign all ready". The "Planning" view of the backlog is now called "Forecast".
- **Calmer board cards.** Title first, then owner and capacity. Link, age, history and tags share one quiet line, a missing estimate stands out, and every card has one menu in the same corner. The column head shows what is free first, with assigned and proposed below it.
- **Today on the sprint dashboard.** Right under the view switch: dependencies waiting on you, blocked items, your open items and the next stand-up. Every count jumps to its list, and the stand-up button of a running sprint sits there as the one main action. The count of items done lives in the sprint header only.
- **Checklist tells planned from completed.** The kick-off step is done once the meeting is completed, a scheduled one shows "Planned" with its date. Only the first open step is highlighted, and "Plan items from the backlog" opens the board at the column of that sprint.
- **Sprint tabs in order of use.** Dashboard, Board, Items, Meetings, Fastlane and Requests come first. Team, General, Agility, Audit log, History and the report follow in a quieter style.
- **A carry-over lands on the backlog.** Carrying an item over no longer puts a copy straight into the target sprint. The copy goes to the backlog with the chosen sprint proposed, the owner kept and the carried capacity and credits, and it enters the sprint when the Scrum Master assigns it. The original stays in its sprint as before. This holds for every carry-over: the meeting, the item form, quick edit, the planning line on a ticket and the sprint close-out. A second carry-over of the same linked item re-aims the existing backlog row instead of adding another one.
- **No approval request for a carry-over any more.** Because the Scrum Master assigns the item from the backlog, a carry-over by someone else no longer files a separate request. Requests that were already waiting can still be accepted and then follow the new route.
- **Mark as done on every item list of a meeting.** The green check sits on the rows of the new first step and of the wrap up as well, next to the stand-up, the kick-off and the walkthrough. The retrospective has no item list.

### Security
- **Template of another entity.** Creating a sprint with a posted template id now applies the template only when the session could have picked it: it exists, is active and sits in an entity the user has access to. Otherwise the sprint is created without it and says so. Before, the check only ran on the form's pre-selection.
- **Script in an item name on the backlog board.** The confirmation after moving a card or saving its quick edit showed the item name and the sprint name unescaped, so markup in a name (also one copied from a ticket title) could run as script for whoever moved the card. Both are escaped now.
- **Carry-over respects a pending request.** An item that waits for a Scrum Master decision cannot be carried over by someone else in the meantime, and the capacity that moves with a carry-over no longer turns into a separate capacity request.
- **Project tasks on the backlog board.** With the right "see my projects" only, the board listed every open task of each project in the entity. It now lists the full task list and the progress only for projects GLPI itself shows to that user. Items that are already on the backlog or in a sprint stay visible.
- **Report logo.** The logo of the sprint report is only embedded when the file is an image by extension and by content, and never from the GLPI config or var directory (the pictures directory excepted). Before, any readable file under the GLPI root could end up in the report.

### Fixed
- **Download links in the plugin descriptor** follow the names of the release assets (`v1.3.5-sprintmanager.zip`), for every listed version.

### Upgrade notes
- A review that is in progress during the upgrade moves one step back in the stepper, because of the new first step. Use *Next phase* once.

## [1.3.4] - 2026-12-01

### Added
- **Backlog board.** The backlog opens on a board with *Unplanned* on the left and one column per active or planned sprint. Cards are grouped per project, each project block shows how much of the project is done, planned or still open, and open project tasks that are not on the backlog yet can be added from their card. Dropping a card on a sprint proposes that sprint, the assignment itself stays the Scrum Master's step. The view (*Board*, *List*, *Planning*) is saved per user. New endpoint `ajax/backlogboard.php`.
- **Change several cards at once.** A checkbox on every card, Ctrl-click or Shift-click for a range, and an action bar to propose a sprint, set the owner or the estimate, add a tag, park or block for the whole selection. A selection is dragged as one stack and a whole block is dragged by its head. Every item still goes through the rules of the single edit, and an item that cannot take the change is skipped and named. New endpoint `ajax/backlogbatch.php`.
- **Fill to capacity.** A button per sprint column proposes unplanned items from the top of the team ranking as long as their owner has room in that sprint. It first lists what fits and what is skipped, and it follows the active filter.
- **Planning filter** on the backlog, for the board and the list: without owner, without estimate, blocked, ready to assign, unplanned for too long and proposed for a sprint that is over.
- **Capacity on the board.** Every sprint column shows a bar with the share of the team capacity that is assigned, proposed and free. While cards are dragged over a column it says what the drop does to their owners: what they have left, that they go over, or that they are not a member of that sprint.
- **More on a card**: the days on the backlog, how often the work was in a sprint before, and after a move the card lights up where it landed.
- **Group the board** per project, per owner or per category, saved per user.
- **Left behind after the kick-off.** A backlog item that is still proposed for a sprint that is over (completed, cancelled or past its end date) turns red with *Sprint is over*, on the board and in the list. A proposal that still misses an owner or an estimate gets an amber edge, and an item in a sprint without an estimate is flagged.
- **Backlog forecast** in the *Planning* view, to walk through with a customer: the open, proposed and unplanned work, one block per sprint with how full it is, the capacity per category and the largest items, and the progress per project. A picker narrows everything to one category with its subcategories. New endpoint `ajax/backlogforecast.php`.
- **Credit plan per sprint** on the Credits page, under *Forecast*: per customer what the running and coming sprints claim against what was agreed, with assigned and proposed work apart, what lapses or comes from the wallet, a total column and a total row. It follows the customer filter of the page and carries the *Agreement* button per sprint. New endpoint `ajax/creditplan.php`.
- **Backlog export** as Markdown (for a presentation) or CSV (for Excel) from the backlog title bar. The Markdown holds the project progress, the backlog forecast, the credit plan for who may see credits, and the items per sprint. New page `front/backlog.export.php`.

- **Usual range in the burndown.** Behind the ideal line the burndown shows a band with where the last 10 completed sprints of the same entity stood on the same day, scaled to the scope of this sprint: their average (dotted line) plus and minus one standard deviation. A chip under the chart says whether the sprint is within, behind or ahead of that range, and the tooltip and the table list the range per day. The band appears from three completed sprints with status history, in the dashboard, the meeting view and the printable report.

### Changed
- **Planning view of the backlog** shows figures only. The ranked items live in the *List* view, and the filter bar is hidden in *Planning*.
- **The credits per customer per sprint moved** from a tab of the backlog capacity card to the Credits page (*Credit plan per sprint*). On the Credits page the *Forecast* now sits between the customer table and the history.
- **Backlog filter bar** is one compact row without a frame. The order picker only shows in the *List* view.
- **Mark as done from the meeting** updates the row where it stands (status, badge and button) instead of reloading the meeting.

### Performance
- **Far fewer database queries on every list.** The plugin settings were read from the database again for every row (five queries per backlog item), linked tickets, changes, problems and project tasks were loaded one by one, and the capacity of a member cost two queries each. Settings are now read once per request, the linked items of a sprint or of the backlog are loaded in one query, and the dates and leave of the sprints on a page in two. Measured on a backlog of 600 items: from over 3000 queries to about 100, the backlog board from 1800 to about 70, and a sprint tab with 80 linked items from about 390 to about 60.
- **The right to edit a linked item** (the pencil next to a linked ticket or task) is remembered for five minutes per session, per profile and entity, and asked again as soon as the item changes. Saving still checks the right in GLPI every time.
- **Velocity, audit and overview** load their sprints, log rows and filter values in a few queries instead of a few per sprint or per row.
- **Backlog in the browser.** Folding sections, filtering and ticking cards no longer make the browser restyle the whole page: a large backlog opens roughly 40% faster and selecting a card responds at once.

### Fixed
- A dialog that opens over another dialog (the carry-over split over the quick edit) could end up behind it and lock the page. The newest dialog now always opens on top, backdrop and keyboard focus included.
- Dragging a card from one sprint column to another, or back to *Unplanned*, often did nothing: a release right after moving over another part of a card was not seen as a drop.

## [1.3.3] - 2026-11-10

### Added
- **Creditfall page** under Credits. From the kick-off of a sprint (the moment it is set to active) the plugin snapshots the credits on every item, including those on its dependencies, and logs every time credits leave the sprint afterwards: carried over to another sprint, sent back to the backlog, lowered on the item or removed with the item. Per sprint the page shows the path from the agreement with the customer through the kick-off to what was delivered, the creditfall per customer and per person, the items behind it (with owner, reason, target sprint and whether the item was blocked) and one bar per tracked sprint. Open work is shown as *Still open* while the sprint runs and counts as creditfall once the sprint is completed. Sprints that started before this version have no kick-off snapshot and are not shown. New tables `glpi_plugin_sprint_creditkickoffs` and `glpi_plugin_sprint_creditfalls`, new column `credit_kickoff_date` on sprints.
- **Mark as done from the meeting.** The Scrum Master of the sprint gets a *Mark as done* button on every unfinished item row in the meeting views (stand-up, review walkthrough, fastlane). One click sets the item to Done and refreshes the meeting in place, keeping the item filters and the scroll position. An incomplete Definition of Done or a linked item that is still open asks for confirmation first.
- The reason given with a carry-over (direct or through an approved request) is stored with the creditfall entry.
- **Start and complete a sprint from the header.** The sprint header shows one button for the Scrum Master: *Start sprint* when planned, *Complete sprint* when active. Each opens a dialog that says what will happen (scope baseline and credit kick-off, or frozen credit agreements and the number of unfinished items). The *Next steps* checklist gains *Hold the kick-off* and *Start the sprint*.
- **Close-out screen.** Completing a sprint with unfinished items opens one table with every open item and a choice per item: carry over to a sprint (the next sprint is preselected), back to the backlog, or leave in the sprint. Shortcuts handle all items at once, a reason can be given per item or for all, and one confirmation processes everything and completes the sprint. New endpoint `ajax/closesprint.php`.
- **Start stand-up.** One button on the meetings tab and on the dashboard creates today's stand-up and opens it, or opens the one that already exists. In the add form, title and duration follow the chosen meeting type. The meeting list is split into *Upcoming* and *Past* with the next meeting on top.
- **Reason when rejecting a request.** Rejecting an approval request asks for an optional reason, which the requester sees in *My Sprint actions* and under *Your rejected requests*. Requests are handled without a page reload, and the sprint header shows a chip with the number of pending requests. New column `decision_reason` on requests.
- **Quick reasons for Back to backlog.** The dialog offers chips that fill in the reason. The list is a setting (*Quick reasons for Back to backlog*).
- **Board cards** show the priority as a coloured edge and the customer for users who may see credits.
- **Shared chart layer** (`SprintChart`). Every chart now uses the same round axis steps (0, 200, 400 instead of 160, 320, 480), sprint names on two lines instead of cut off, hover tooltips with all values of a sprint, legends that isolate a series with mouse or keyboard, a *Show as table* view, an empty state, and colours that follow the light and dark theme.

### Changed
- **Credits page.** The *Current balance* block is gone: the three question cards, the worked example of how a balance is built up and the portfolio tiles. The page now opens with the customer table, renamed *Credits per customer*. In Dutch every *Saldo* label reads *Credits*.
- **History and credit flow cover completed sprints.** The period window counted planned sprints, which pushed the completed ones out of *Credits per sprint*, *Credit flow per customer per sprint* and *Lapsed credits per sprint*. It now runs over completed and running sprints only. Planned sprints stay in the forecast.
- **Credits charts.** The trend shows the value at the end of every line, hollow markers for zero and the legend in the card head. The credit flow trims empty sprints per customer, marks a running sprint and folds more than eight folders or tags into *Other*. The mix view counts lapsed credits in its figure. Choosing a customer in the legend or the customer table sets the page filter.
- **Dashboard charts.** The burndown has a *Today* line, shaded weekends, an ideal line that only falls on working days and a filled area. Velocity shows the fastlane capacity in its own strip instead of on a second hidden scale.
- **Overview.** Four main tiles with a delta and a sparkline, the other figures in a compact neutral row. The second measure of each bar chart sits in its own labelled strip.
- **Backlog flow** is a real chart with values, an axis and a net line.
- **Meeting item tables.** The row actions are *Mark as done*, *Quick edit* and a *More actions* menu with carry-over and back to backlog. The action column stays in view when the table scrolls, and on narrow screens the linked item and *Waiting on* fold under the name. After a carry-over the row keeps a chip with the target sprint. *Mark as done* uses the same Definition of Done dialog as the board. A manual item shows *Back to backlog* greyed out with the reason why.
- **Carry-over asks for a reason** on every path: meeting, quick edit, item form and close-out screen.
- **One look for recurring parts**: status pills, the *waiting for Scrum Master* badge, delete buttons (icon with a confirmation dialog), icons per action, card headers and the forms on the meetings and members tabs. Browser `confirm` and `prompt` pop-ups are replaced by the plugin's own dialogs.
- Credit tiles show their value in the text colour of the theme, with the accent only on the edge and the icon.
- Saving a customer warns when its colour is hard to tell from another customer's or hard to read on a dark background.

### Fixed
- Rows hidden by a filter or by the server could reappear in scrolling tables. The backlog showed *No items* above a category that had items.

### Removed
- Translations and CSS that only the removed credits block used.

## [1.3.2] - 2026-10-27

### Added
- **Maximum capacity per item** (setting, off by default, 10 % when on, any percentage such as 10, 15 or 18). Above it the planner gives a reason in the item form, the backlog edit dialog, the planning line and the quick edit (a dialog asks for it once, with the advice to spread the work over several items). When the item is assigned to a sprint, the Scrum Master gets one review per item above the maximum: approve the reason as it is or lower the capacity inline, on every path (backlog row, bulk kick-off, planning line). Fastlane items are exempt. New column `capacity_justification` on sprint items.
- **Credits past the agreement.** Assigning an item whose credits push its customer past the credits agreed for that sprint (retainer, else the cap) asks the Scrum Master to confirm first, naming the customer, the agreed volume, the planned total and the overrun. Setting *Warn when a customer runs past its credits for the sprint*, on by default.
- **Retrospective dot-voting rules.** Every member gets a fixed number of votes (setting *Votes per member*, default 3, shown as *x of y votes left*), and nobody can vote on their own input.
- **Top themes become actions, the rest returns.** When the facilitator moves past *Cluster & vote* (or ends the retrospective), the three most voted inputs automatically become actions without owner, and the *Decide actions* phase offers an inline owner and due date for them. The remaining input is greyed out and marked *Next retrospective*. The next retrospective of the series lists it under *Unhandled input from the previous retrospective* in the *Collect input* phase, where one click adds it to that retrospective. Input left there disappears after that retrospective. New column `source_improvements_id` on improvements.

### Fixed
- The two columns added after 1.3.1 shipped (`capacity_justification` on sprint items, `source_improvements_id` on improvements) are created by the upgrade to 1.3.2. Instances that installed the 1.3.1 development build after 20 October and never saw an update prompt get them now.

## [1.3.1] - 2026-10-19

### Added
- **Carry over from the item itself.** A *Carry over to sprint* card under the sprint item form, and a *Sprint planning* line with a *Quick edit* on the Sprints tab of a linked Ticket / Change / Problem / Project task, so an item from an older sprint — typically a ticket reopened after its sprint was completed — is picked up in a new sprint without opening an old meeting. The tab shows the item's latest sprint (and says so when that sprint is closed), its status, owner, adhoc flag and tags.
- **Carry-over needs the Scrum Master's approval.** On every path (item form, linked-item quick edit, sprint quick edit, meeting) the Scrum Master of the *target* sprint carries over at once. Anyone else files a *Carry over* request with a reason, which lands in that sprint's Requests tab.
- **Adhoc and tags from the quick edits.** Everyone who may edit an item in a sprint can now tick *Adhoc* in the quick-edit dialogs and on the item form. For anyone but the Scrum Master the change becomes an *Adhoc* approval request. The meeting quick-edit dialog gains the tag picker, and the linked-item quick edit offers both.
- **Cancel your own request.** The requester of a pending approval request can withdraw it from the sprint's Requests tab, from the lock notice on the item form and from the carry-over card.
- **Adhoc and tags on the backlog planning quick edit** of a linked Ticket / Change / Problem / Project task. On the backlog anyone who may edit the item pre-flags adhoc, the flag travels into the sprint.
- **Retrospective follow-up of earlier actions.** Every retrospective opens with the actions agreed in the previous retrospective of the same sprint series (same entity and template, shared team member or Scrum Master), done ones included, plus actions still open from older retrospectives. An action keeps one identity across sprints instead of being copied, shows where it was agreed, its owner, due date, status and last update, and gets a progress note, an evaluation and *did it help?* per retrospective (new table `glpi_plugin_sprint_sprintimprovementfollowups`). Existing copies are linked to their original only when entity, owner, due date and text match unambiguously. The facilitator can pick another previous sprint when several ran in parallel.
- **Meeting notes save visibly**: *Not saved / Saving… / Saved / Save failed — Retry* per note, one save at a time, stale answers ignored, pending notes flushed on phase navigation, a warning before leaving with unsaved text and recovery of unsaved text after a reload.
- **One capacity model everywhere** (team cards, dashboard team and personal tables, backlog member matrix and edit dialog, sprint report and CSV): *Set*, *Not available*, *Available*, *Planned* (regular + fastlane + helping), *Remaining* in percentage points and *Proposed* backlog work shown apart. One warning policy: neutral, *Almost full* below 10 points, *Full*, *N% over capacity*. A low availability alone is never a warning. Capacity can be typed in 0.5 % steps with the presets as suggestions.
- **Board**: column headers say *N items* and *WIP: max N per person* separately, *3 of 8 visible* with filters, warnings name the person and are recalculated after every move, revert or filter. Cards show a saving state and offer a *Change status* menu next to drag and drop. On narrow screens one column at a time.
- **Dashboard**: four key figures with their unit (*Progress weighted by capacity*, *Items done*, *Story points delivered*, *Blocked*), the rest under *More figures*, an explanation of the measures and of missing estimates, *Analysis and trends* on top in the Team view, a *My work* strip and a *Next steps* checklist for a sprint that is not set up yet.
- **Backlog**: *Work queue / Planning* views (remembered per user), *Proposed sprint* instead of *Assign to sprint*, *Planning complete* or *Missing: owner, estimate, proposed sprint* instead of *Ready*, a visible state (backlog, proposed, requested, in sprint), *Save and assign*, a bulk dialog that lists the items and target sprint first, filter chips with *x of y items*, separate empty states, up/down buttons as keyboard alternative to dragging and inline feedback instead of browser pop-ups.
- **One quick-edit dialog** on board, dashboard, items, fastlane and meetings: status, owner, capacity and note first, the rest under *Planning*, *Customer & credits* and *Dependencies*, the context (manual or linked item) on top, a scrollable body with a fixed footer and a warning before discarding changes.
- **Credits page** starts from three questions (*What is freely available?*, *What is reserved?*, *Which customer needs attention?*) with links to the customer, sprint and booking, a customer and period filter for every section, a worked example of how a balance is built up and separate *Current balance*, *History* and *Forecast* sections. The catalogue gets search, an *Active only* switch and collapsible folders.
- **Settings** in groups (Planning & rights, Quality, Backlog, Tags & categories, Credits, Sprint report), each with its own save button and message. **History tab** with a period filter, a result count, pages of 50 and expandable long changes. **Export presets** *Management summary* and *Full sprint report*, and a print layout that repeats table headers and no longer cuts rows.
- **Sprint and template setup** grouped in Basics / Planning / Advanced, a summary of what a template adds, a clear rule for end date versus duration and a preview of the meeting dates a template generates.
- **Overview**: four key tiles first, the rest on demand, filter chips with a result count, distinct empty states, collapse state stored per user and a navigation that folds into one row on small screens.
- **Accessibility and design**: real buttons with `aria-expanded` for every collapsible section, labelled fields and dialogs, focus that returns to the trigger, visible focus rings, readable contrast for every status colour in light and dark themes, sentence-case labels, larger touch targets on phones, respect for *reduce motion*, calmer key-figure tiles and plugin CSS scoped to plugin markup only.
- **Translations**: every runtime message, aria label and confirmation is translatable, one term per concept (*Team / Mijn werk*, *Bord*, *Geparkeerd*, *Wacht op collega*, *Doorschuiven*), and all five languages are complete.

### Removed
- The *My Sprint actions* card on the GLPI home page. Signals stay visible in the sprint's Agility tab.
- Dead code left behind by the rework (unused capacity renderers, the old audit filter and confirm handlers, unused CSS rules and translations).

### Fixed
- **Saving settings, profile rights and Agility actions works again on GLPI 10.** Those handlers re-checked the CSRF token that GLPI 10's `inc/includes.php` had already validated and spent, so every save failed. GLPI validates it on both versions, so the second check is gone.
- The plugin settings (`glpi_configs`, context `plugin:sprint`) are removed on uninstall.
- The last three columns added after 1.3.0 shipped (dependency credits and product, catalogue sort order) are created by the upgrade to 1.3.1 instead of an `ALTER TABLE` on the first request of every install.
- Marketplace descriptor: download links point to the release assets that actually exist (six returned 404), the never-released 1.1.3 is gone and 1.2.1 / 1.0.3 are listed.
- **Names with `&` or `<` display correctly on GLPI 10.** The `htmlescape()` fallback encoded the names GLPI 10 had already stored encoded a second time.
- Saving one settings group no longer resets the switches of another group.
- Collapsing a card on the overview no longer hides its own title.

### Security
- **GLPI's search engine and report export are entity-scoped for plugin tables without their own entity** (sprint items, members, meetings, dependencies, requests, credits ledger, retainers, template children…): a `plugin_sprint_addDefaultWhere` hook limits them to rows whose parent sprint, item, template or customer the session can see. Before, `ajax/search.php` and `front/report.dynamic.php` listed sprint items (names, notes, owners, customers, credits) and credit bookings of every entity.
- The sprint report and CSV export (`front/sprint.export.php`) check read access to the sprint itself, not only the profile right.
- `ajax/getsprintmembers.php` refuses a sprint outside the session's entities.
- The carry-over sprint picker only lists sprints of the session's entities.
- **Stored XSS through names in messages** (GLPI 11): sprint, item and category names that end up in a toast or a message after redirect (carry-over, requests, backlog purge, assignment) are escaped, and request details travel as plain text.
- The sprint switcher in the sprint header and the velocity window (dashboard, report) only list sprints of the session's entities.
- `ajax/backlogcapacity.php` refuses a sprint outside the session's entities.
- **CSV formula injection**: text cells starting with `=`, `+`, `-`, `@`, tab or CR are prefixed with a quote in every section of the CSV export, so a ticket title such as `=HYPERLINK(…)` is shown as text in Excel/LibreOffice.
- Upgrade note: instances upgraded from ≤ 1.2.2 keep the READ grants older versions wrote for every profile. Review the Self-Service profile.

## [1.3.0] - 2026-09-01

### Added
- **Required tags** (Settings → SprintManager → *Require a tag on every item*). When enabled, the item form, the quick-edit dialog and the backlog edit dialog refuse to save an item without at least one tag: the dialogs flag it inline before the round trip and the server enforces the same rule. Saves that do not carry the tag field (status drags on the board, the linked-item status sync, templates, carry-over) are left alone, so automation never stalls on it. The rule only applies while the admin tag list has entries.
- **Credits on dependencies.** A dependency now carries its own credits and catalogue product next to its capacity %, for a helper's billable share on an item (a check, a review). They are entered on the Dependencies tab, in the quick-edit dialog (with inline editing of the amount per helper) and in the backlog's *Add dependency* dialog. Picking a product fills in its default and the amount stays editable. The credits are charged to the parent item's customer and follow the parent's sprint and status, so the Credits page, the balances, the forecast and the credit charts count them. The sprint items table shows them as a separate `+n` chip next to the item's own credits, and the CSV export carries them in the dependency section, the credits-per-customer section and the category totals.
- **Credit flow per customer per sprint** on the Credits page, under *Credits per sprint*: pick a customer and see, sprint by sprint, a stacked bar of their credits per top-level catalogue folder (credits entered by hand as their own segment) and, per tag, a 100 %-stacked bar over the backlog categories that tag picked up, with the tag's credits next to it. Open and delivered work in the sprint counts, parked open work does not, and a dependency's credits follow the parent item.
- **Drag-and-drop order in the credit catalogue.** A grip in front of every row lets credit managers reorder folders and products among their siblings. A folder takes its subtree along and the order is saved straight away. It is kept in a `sort_order` column (added on first use by an install that already ran the 1.3.0 migration, like the two dependency columns) and drives the catalogue page and every product picker. Entries never dragged keep name order after the dragged ones. Moving an entry into another folder stays an edit on its form.
- **Customers & credits.** Customers buy credits up front and every sprint item is planned as a capacity % *and* charged to one customer for a number of credits. Customers carry a name, reference code, colour, contact, a low-balance threshold and an active flag. Credits are booked in a per-customer **ledger** (purchase or correction, reference, booking date, optional expiry) rather than a single balance field, so history drives the forecast instead of a running total.
- **Credits page** in the side navigation (Overview, Sprints, Backlog, **Credits**, Templates, Settings): portfolio tiles (granted, used, lapsed, in backlog, bought, drawn from the wallet, left), a balance sheet per customer with a utilisation bar and low-balance / overdrawn flags, the credits per sprint, the lapsed credits per sprint, a forecast against the agreed volume and the recent bookings across every customer.
- **Retainer per customer as dated rules**: each rule says from which sprint start date the customer is granted how many credits per sprint (with an optional cap). A rule runs until the next one starts, so a newer rule always ends the one before it, a rule with 0 credits ends the retainer, and a change agreed for later ("2000 from November") is entered today. Rules are edited inline on the customer form (in force / upcoming / ended), and the balance sheet shows the next change next to the current figure. The cap **flags** an over-committed sprint in the matrix and the forecast — it warns rather than blocking the save, the same steering model as the category limits. A sprint spends its grant first and draws on the bought wallet only beyond it. A grant a completed sprint did not use **lapses** — it does not carry over. The agreement in force is **frozen into the sprint when it completes**, so changing a retainer later never rewrites what a past sprint granted or lapsed.
- **Credit agreement per sprint**: an *Agreement* button in every sprint column of the credits matrix, mirroring the category limits, opens a dialog to raise or lower the granted credits (and the cap) for that one sprint per customer. An empty field follows the customer's standing retainer.
- **Lapsed credits per sprint** on the Credits page: customers × completed sprints showing the granted volume each sprint never claimed, with a used-of-granted bar, per-sprint and per-customer totals — the agreed work that was left on the table.
- **Credit trend chart**: one line per customer in their own colour over the recent sprints, with their agreed volume as a dashed reference line when a legend entry isolates them. A *Mix* toggle switches to the stacked per-sprint view, which now also shows the grant that lapsed unused.
- **Credits view on the backlog prognosis matrix**, next to Categories and Members: credits claimed per customer per upcoming sprint (assigned work plus the backlog items proposed for that sprint) **against the credits agreed for that sprint**, with a fill bar that turns amber past the agreement and red past the cap, plus an *Unplanned* and a *Left* column.
- **Customer + credits on every item surface**: the item form, the quick-edit dialog (dashboard, board, meeting, sprint items), the backlog edit dialog and the planning line on the Sprints tab of a Ticket / Change / Problem / Project Task. The sprint items table and the backlog table gain a *Customer / credits* column, and both fields are searchable.
- **`plugin_sprint_credits` right**, separate from the sprint and item rights, gating the money view: customers, balances, the Credits page, the credits matrix and the credit sections of the export. CREATE additionally allows creating customers and booking credits, UPDATE editing them and setting the per-sprint agreements, PURGE deleting them. Only the super-admin profile gets it on install — every other profile has to be granted it deliberately. The **customer and credit amount on an item** are ordinary item fields: every sprint member who may edit the item fills them in, no credits right required.
- **Credit catalogue**: its own *Catalogue* entry in the side navigation, a tree of **folders** (nested as deep as you like) and products/tasks ("Functional design", "Onboarding workshop") with a default number of credits, managed by the credit managers (name, reference code, default credits, description, active flag, folder, entity-aware) with *New product*, *New folder*, edit and delete right on the page. Deleting a folder moves its contents up one level. Every item surface — the item form, the quick-edit dialog (dashboard, board, meeting), the backlog edit dialog, the planning line on the Sprints tab of a linked item and the add-item row — gets a *Credit product* picker next to the credits field: picking a product fills in its default, the amount stays editable, and *Manual credits* keeps entering them by hand. The product is kept on the item (searchable, a CSV column, the chip's tooltip), travels with a carry-over, and a product deleted from the catalogue leaves the items' credits untouched.
- **Credit managers** (Settings → SprintManager): grant credit access to individual GLPI users on top of the profile right, as *view credits* or *manage credits*, so a named person can steer credits without needing their own profile.
- **CSV export**: *Customer* and *Credits* columns on the item rows (with a credits subtotal), a credits column on the per-category totals, and a new **Credits per customer** section holding what was delivered and what is still open in this sprint (over the exported items, so a category filter narrows those two columns) next to the sprint's agreement, what lapsed and what it drew from the wallet, and the customer's overall figures: granted, used, reserved on the grants, bought, wallet, reserved from the wallet and free. All of it only for profiles holding the credits right.
- **Behaviour tests for the money rules** (`tests/credit_math.php`, part of `composer test`): purchase allocation and lapse per lot, future-dated and negative bookings, reservations against delivery, the agreement resolver (override, explicit zero, empty, dated rules taking over from each other, entity, frozen snapshot) and the per-sprint forecast — plain PHP, no GLPI needed.
- Upgrade note for pre-release databases: the four retainer columns on the customer are carried over into the rules table (the figure as the first rule, an end date as a closing 0-rule) and then dropped.
- **The Scrum Master can overrule the Definition of Done.** An item no longer stays locked in progress because a check cannot or need not be ticked: on the board the DoD dialog gains an *Overrule as Scrum Master* button (ticked checks are kept, the rest skipped), and saving a Review/Done status from the item form or the quick-edit dialog goes through with a warning instead of an error. Every overrule writes the skipped checks into the item history. Everyone else still has to complete the checklist, and the automatic status sync on ticket closure keeps the DoD strict regardless of who closed the ticket.

### Changed
- Saving a new or edited catalogue product or folder returns to the catalogue page instead of staying on the entry's form, which is where the next entry or edit starts. A refused save still stays on the form.
- **Fewer database queries on the busy pages.** The used capacity per member (regular items, fastlane allocations, dependency allocations) is loaded once per sprint in three grouped queries and shared by the team dashboard, the member cards, the personal capacity card, the planning suggestions, the over-capacity signal in the cron, the overview's over-capacity filter and the report exports — the query count no longer grows with the team. The overview walks the status history in `glpi_logs` once for the whole period and aggregates cycle time, blocked days and rework per sprint and in total from the same per-item results, instead of re-reading the log per sprint. The backlog capacity preview loads a sprint's members, proposed items and open dependency allocations once and cuts every owner's preview from that. The planning suggestions count tag familiarity in SQL (one grouped query) rather than loading every item a member ever owned. The live sprint cards fetch their items and next meeting in one query each, and the prognosis matrix asks the database for the horizon (`LIMIT`) instead of slicing in PHP.
- **The prognosis matrix renders the remembered view straight away.** The Categories / Members / Credits choice is mirrored into a cookie, so the server renders that view on page load instead of the categories first and a second request right after.
- The **Forecast** card is retainer-aware: it holds the planned and running sprints against the agreed volume, flags customers who booked less than agreed (those credits will lapse), those who went past it (drawn from the wallet) and those over their cap, and keeps a wallet runway for customers who only buy credits.
- **The CSV export dialog is calmer**: sections and item columns sit side by side in an even two-column grid of small options instead of a wrapping wall of full-size checkboxes, the category list is a scrollable colour-dotted grid, and the section headers carry a compact *all / none* link.
- Carrying an item over to another sprint now takes the **customer** with it. Capacity and credits reset so the remaining work is re-estimated.

### Fixed
- **The wallet is now kept per purchase and per date** (`SprintCreditMath::wallet()`). Every draw a sprint makes past its grant is dated (the sprint's end date, a running sprint draws today) and covered by the lots valid on that day — the lot that expires first goes first, then the oldest booking. Only the part of a lot nobody drew on can lapse, a draw after a lot expired is not covered by it, a purchase dated after today does not count yet (it is listed as *dated ahead*), and a negative booking is a write-off whose own expiry date restores nothing. Before, lapse and draw were netted from global totals, so a fresh purchase could be reduced by credits that had lapsed long before it.
- **Reservations are no longer counted as consumption.** Delivered items spend the grant and then the wallet. Open items in a sprint only *reserve*. The balance sheet shows both: *Used* (delivered against the grants) with what open work reserves of them, and *Left* (the wallet today) with what open work still needs beyond the grants. The forecast, the advice and the low-balance flag judge the wallet *after* those reservations, so an open claim is never charged twice — and a reservation never keeps an unused lot from lapsing.
- **A completed sprint charges only what it delivered.** Open items left in it when it closed are not delivered and reserve nothing. The grant they would have used lapses. Before, open leftovers counted as "used" and could hide a lapse.
- **Retainers respect the sprint's entity.** A customer is only funded in a sprint of its own entity, or of a child entity when the customer is recursive — seeing both is not enough. The credits matrix, the balances, the agreement dialog and the automatic snapshot on sprint completion all apply the same rule, and the snapshot considers every customer valid for the sprint, not only those the closing user happens to see.
- **The credits matrix uses the agreement in force for each sprint** — the recorded override, else the retainer inside its date window — instead of the customer's standing figure, so a saved agreement is what the cell, the bar and the cap warning measure against. The dialog's "standing agreement" and placeholders show what an empty field resolves to *for that sprint*. A cap without a grant still flags an overrun, and a cell's tooltip separates assigned work from what is only proposed from the backlog.
- **The forecast sums sprint by sprint**: what a sprint fills below its agreement *will lapse*, what it fills above it comes *from the wallet*, and one never offsets the other. Two sprints agreed at 10 with 20 and 0 booked now read "10 will lapse, 10 from the wallet — rebalance", not "on plan". The trend chart's dashed reference follows each sprint's actual agreement instead of today's retainer.
- **Parked open items are out of the money.** A parked item that is not done neither reserves nor sits in the pipeline, in the balances, the matrix, the forecast and the CSV alike. Delivered work keeps counting whether it is parked later or not.
- **Quick-edit no longer drops a deactivated customer.** The dashboard, board, meeting and backlog dialogs inject the item's current customer when it is no longer in the active list, and a picker whose selection did not load posts "not sent" rather than "no customer" — only an explicit *-----* detaches.
- **An invalid customer is refused, not silently re-attributed.** Picking a customer outside the session's entities, or moving an item into a sprint the customer is not valid for, is rejected with a message. A carry-over drops the customer only when it is not valid for the target sprint, and says so.
- **Credit bookings carry their own rights.** Booking needs CREATE, editing UPDATE and deleting PURGE on the credits right (a named credit manager holds all three). The *Book credits* form and the delete buttons follow suit, and a hand-crafted POST is refused by the model, not only by the page.
- The credit aggregates (`sprintFunding()`, `balances()`, the per-sprint overrides) refuse outright without the credits right. The automatic snapshot uses an internal path that does not expose figures.
- One item query per request feeds every credit aggregate, the customer list is invalidated after a write, and the unused `$window` parameter of the forecast is gone.

### Security
- The credit aggregates refuse outright without the credits right, so the balances cannot leak through a caller that forgets to check.
- Item aggregates are scoped to the **sprints** the session may see, not only to the visible customers, so a recursive customer no longer mixes in usage from a sibling entity.
- The per-sprint agreement endpoint checks that the customer is valid for **that sprint's entity**, not just reachable by the session.
- Every credit figure is **scoped to the entities the session can see**: the ledger sums, the per-customer and per-sprint usage, the recent-bookings list and the credits matrix only count customers visible in the active entities, so amounts, descriptions and references never cross an entity boundary.
- The credit booking handler validates the **target customer** on add, update and delete, so a hand-crafted POST cannot book against — or wipe a booking from — a customer outside the session's entities.
- A customer id submitted on a sprint item is checked against the visible customers. An unreachable id falls back to unattributed instead of charging a stranger.

### Removed
- Dead weight from the catalogues: the 33 translation entries this release orphaned (the planned/actual strings and the reworded export-dialog copy) are gone from the `.pot` and every `.po`.

- **Planned / actual capacity.** The optional second capacity figure per sprint item is gone, replaced by customer + credits. The `planned_actual_capacity` setting, the planned/actual toggle on the prognosis matrix, the *Actual capacity %* series on the category trend chart, the *Realised capacity* columns in the CSV export and the `capacity_actual` column on `glpi_plugin_sprint_sprintitems` are all removed. **The column is dropped on upgrade: existing actual-capacity figures are not migrated.**

## [1.2.2] - 2026-08-18

### Added
- **Quick edit on the Sprints tab** of every Ticket / Change / Problem / Project Task: once an item is on the backlog the tab shows a compact planning line (owner, planned/actual capacity, target sprint, category, fastlane) with a quick-edit dialog carrying the same fields as the backlog edit dialog — no detour via the backlog page.
- **Planned / actual capacity** (Setup > General config > SprintManager): when enabled, every sprint item gets a second capacity figure. The planned % is estimated up front, the actual % is filled in as the work is done (item form, quick-edit dialog on dashboard/board/meeting, backlog edit dialog). An empty actual figure follows the planned one.
- **Planned / actual toggle** on the backlog capacity-per-category matrix, remembered per user.
- **Category trend chart** on the Overview: one line per backlog category over the completed sprints (category colours), switchable between planned capacity %, actual capacity % (when enabled) and completed-vs-planned %. Click a legend entry to isolate a category, hover to preview — the same interaction as the team-activity chart.

### Changed
- **Availability exceptions** (leave, training, ...) moved from the Agility tab to the **Sprint Members** tab, next to the member capacity settings. Saving lands back on that tab.
- Prognosis matrix: the fastlane reservation per sprint is now the sprint's own **fastlane capacity limit**. The historical average is only used for sprints without a limit.
- Prognosis matrix: the **work supply** per category is capped by the configured category minimum (per sprint, or the defaults) — a category with a reserved minimum can no longer show "68+ sprints" of work.

### Fixed
- Fastlane reservation showed the same historical average (e.g. 38%) on every upcoming sprint regardless of the configured limit.

### Security
- The planning fields sent with "Add to backlog" are only honoured for users allowed to edit the resulting row (CREATE for new rows, the backlog edit rule for existing rows, own-items users create rows for themselves).

### Removed
- Dead code: the never-reachable `showForSprint()` in the Ticket/Change/Problem/ProjectTask link classes, the duplicate inline template-prefill script on the sprint form (js/sprint.js keeps the single copy, now also pre-filling the comment) and unused class imports.

## [1.2.1] - 2026-08-07

### Added
- **Global Definition of Ready / Definition of Done** in the plugin settings (Setup > General config > SprintManager), replacing the per-sprint definitions on the Agility tab.
- **DoR dialog on sprint assignment**: assigning backlog items to a sprint (single or bulk "Assign all ready") opens a Definition of Ready checklist. Every check is mandatory and enforced server-side. Fastlane items are exempt.
- **DoD dialog on In Review / Done**: dragging a board card to In Review or Done opens the Definition of Done checklist (all checks required). The quick-edit dialog carries the same checklist inline with a completion badge (e.g. "4/4 ✓").
- **Guided review & retrospective meetings**: the Sprint Review and Sprint Retrospective pages are full top-to-bottom guided meetings. A sticky control bar (status badge, live phase timer that turns red past the timebox, previous/next/end navigation) drives one card per phase with the content that phase needs. Review (6 phases): sprint goal & period recap, results in numbers (stat cards + burndown and velocity charts), the interactive sprint-items walkthrough (quick edit, carry-over, back-to-backlog, filters, newly-blocked highlighting), a demo running order grouped per owner, stakeholder feedback capture and a wrap-up with a carry-over summary. Retrospective (7 phases): check-in, previous retro actions (carried in from the last sprint, toggled done inline), sprint in numbers incl. previous-sprint velocity, collecting Start/Stop/Continue input (optionally anonymous), cluster & vote with live re-sorting, defining owned actions with due dates, and a closing summary of top themes and agreed actions. The session is persisted — status, current phase, start/end time and per-phase notes with autosave — so a refresh resumes the meeting mid-phase and a completed meeting stays readable as a report. Driving is restricted to the Scrum Master or the meeting facilitator. Every sprint member can contribute input and vote from the meeting itself.
- **Epic picker in quick edit** (Scrum Master only), replacing the removed per-item readiness table.
- **Definition of Done on the full item form**: the sprint item form now carries the DoD checklist, so checks can be ticked outside the quick-edit dialog. A status + DoD change in a single save is validated together.
- **Quick edit for fastlane items everywhere**: the dashboard Fastlane section and the sprint Fastlane tab gained the shared quick-edit dialog (fastlane items previously had no quick edit there, leaving their Definition of Done unreachable).
- **Agility cockpit** with Definition of Ready/Done policies, item acceptance criteria and checklists, configurable soft/hard WIP limits and reusable policy defaults on sprint templates.
- **Linked status mapping** per GLPI object type, including separate solved/closed and reopened outcomes. Definition of Done remains authoritative when automation targets Done.
- **Retrospective improvement tracking** with Start/Stop/Continue/action categories, optional anonymity, voting, owner, due date, completion and automatic carry-forward to the next sprint.
- **Availability exceptions** that calculate effective capacity per working day and feed member dashboards, capacity validation and planning suggestions.
- **Historical forecasting and scenario planning** with an 85%-safe throughput figure, delivery confidence and adjustable scope/availability assumptions.
- **SLA/deadline risks**, smart owner suggestions, and entity-wide epics with progress across multiple sprints.
- **Personal action signals** for approvals, blocked work and dependencies, plus hourly meeting reminders and stale-approval escalation.
- **Saved Kanban views** with owner/tag filters and owner swimlanes.
- **Automated quality checks** through PHP lint, static migration contracts and a PHP 8.1–8.4 GitHub Actions matrix.
- **Overview control centre** with separate live sprint cards, shareable advanced filters, saved filter sets, custom date ranges, comparison mode and compact collapsible cards. New scope stability, flow health, capacity-versus-delivery and dependency-health analyses support direct sprint drill-down.
- **Team pace** card on the Agility tab: per member, completed story points are compared against the elapsed working-day share of the sprint, with an ahead/on-schedule/behind verdict, blocked-work warnings and the members most behind sorted to the top.
- **Fixed weekly leave on sprint templates**: per-member weekday rules (e.g. every Friday 0%) that are materialized into dated availability exceptions for the sprint window when a sprint is created from the template.
- **Fastlane capacity cap on sprint templates**, copied onto sprints created from the template.
- **Projected burndown**: items currently in review are shown as a dashed projection segment with its own legend entry — where the line lands once review moves to done at the next stand-up.
- **Scenario planner baseline**: expected team availability is now pre-computed from member maximum capacity and availability exceptions instead of defaulting to 100%.
- **Capacity-versus-delivery chart**: legend, 100%-load reference line, round axis ticks and a colour-blind-safe teal/red encoding (blocked = filled, healthy = ring).
- **Backlog categories**: admin-defined categories (name + color) managed in the plugin settings. The backlog is grouped into a collapsible section per category with item count and estimated-capacity subtotal. Items can be dragged between sections to recategorize, and the edit dialog gained a category dropdown.
- **Capacity-per-category dashboard** on top of the backlog: pick a planned/active sprint and see the estimated backlog capacity routed to it per category, plus a total against the sprint's team capacity.
- **Per-category capacity limits per sprint**: the Scrum Master sets an optional minimum and maximum (%) per category for each upcoming sprint in a Limits dialog with dual-range sliders (0–1000%). Over-allocation is flagged in red, under-allocation against the minimum in amber.
- **Active / non-active tier**: park long-term or low-priority backlog items in a collapsed "Non-active (long term)" section, outside the active planning sections and capacity totals.
- **Priority rank numbers** in every category section — the higher an item sits (drag order), the sooner it should be picked up.
- **Auto-remove solved items from the backlog** (setting, default on): a backlog item is removed as soon as its linked ticket/change/problem/project task is solved or closed, plus a daily cron sweep for changes made outside the normal flow.
- **Retro input for the whole team**: every sprint member can add Start/Stop/Continue input and vote (one vote per user, toggleable) in the guided retrospective meeting — no longer Scrum-Master-only. Closing items and other agility edits stay with the Scrum Master (the meeting facilitator can also toggle actions done).
- **Prognosis matrix**: the backlog capacity dashboard is a category × upcoming-sprints matrix (up to 4 sprints, plus a "Not yet planned" column), showing allocated capacity against the configured min/max limits and totals against each sprint's team capacity.
- **Work supply per category**: backlog capacity divided by the average delivered capacity per sprint (last 6 completed sprints, with an overall fallback) — "≈ 2.5 sprints of work" at a glance.
- **Backlog inflow vs outflow**: weekly chart (last 12 weeks) of new backlog work versus work assigned to a sprint or resolved, with a category filter. Events are recorded from 1.2.1 onward in a dedicated flow table, so auto-cleaned items keep counting.
- **Aging badges**: unplanned active backlog items older than a configurable threshold (default 21 days, red at twice that) get a badge nudging to schedule or park them.

### Changed
- **WIP limits apply per person**: the In Progress / In Review / Dependency limits now cap each member's items in a column instead of the whole column. Fastlane items no longer count toward or get blocked by WIP limits. The separate "WIP limit per person" field is gone, and the board over-WIP indicator follows the per-person rule.
- **Agility tab is realtime**: voting, status toggles, adding improvement actions and marking sprint action signals as read update in place without reloading the tab. Failed saves now report an error instead of a false "Saved".
- **Sprint action signals auto-resolve**: approval notifications are marked read automatically as soon as their sprint has no pending requests left.
- **Agility tab improvements card is a read-only overview**: adding input, voting and defining actions moved into the guided retrospective meeting. The Scrum Master keeps the done/open toggle on the tab.
- Definition of Done is now also required when moving to In Review (previously only Done).
- Capacity validation and member capacity cards now use dated effective availability.
- Board status transitions enforce configured WIP and Definition of Done policies on the server, including AJAX moves.
- Sprints now retain the template they were created from so overview filtering can use it.
- **Effective capacity (availability exceptions) is now applied consistently everywhere**: team capacity table, personal capacity view, sprint export, backlog free-capacity chip/preview/AJAX endpoint, and the overview workload trend and over-capacity filter.
- Member capacity fields are labelled **"Maximum capacity (%)"** to clarify that temporary reductions belong in availability exceptions.
- **Agility page simplified**: all cards are collapsible (state persisted, action signals start open) with descriptions moved into tooltips. Scenario sliders are read-only for non-Scrum-Masters.
- **Agility saves via AJAX**: all agility forms save without a full page reload. Only the tab content refreshes.
- **Agility cards open by default** (personal collapse preference still persists).

### Removed
- Per-sprint DoR/DoD textareas and the per-item "Readiness & Definition of Done" table on the Agility tab, the DoR/DoD fields on sprint templates and the guided retro on the Agility tab (moved to the meeting pages).
- Dead database columns are dropped on upgrade: `definition_ready`, `definition_done`, `wip_per_person` (sprints and sprint templates) and `acceptance_criteria` (sprint items).

### Internationalisation
- **Brazilian Portuguese (pt_BR)** joins the shipped catalogs and is translated to completion against the full string inventory.
- The guided-meeting strings were added to the `en_GB`, `nl_NL`, `fr_FR` and `es_ES` catalogs and the `sprint.pot` template (deduplicated and completed), and all `.mo` files were recompiled.

### Fixed
- **Responsive graphs**: dashboard Velocity, Burndown and Team Activity SVGs, plus the export chart, no longer stop growing at their internal 820px coordinate width. They now continuously follow the available card width when the browser is resized.
- **CSRF failure on all agility form submissions under GLPI 11** (epics, availability, policies, improvements): the kernel already validates and spends the single-use token for legacy front/ POSTs, so the manual re-check is now version-gated like the other handlers.
- Scenario confidence box no longer overflows its card.
- Yellow badges ("Missing N", request counter) now use dark text and stay readable in dark themes.
- **Agility stat cards on completed sprints**: "Completion confidence" no longer keeps forecasting a finished sprint (it now shows the actual result: delivered vs committed points) and the misleading "Ready items" card is split into "Ready to start (DoR)" for running sprints and "Items completed" for finished ones.

## [1.2.0] - 2026-07-30

### Added
- **SprintManager overview page**: the SprintManager menu now opens a landing page with a side navigation (Overview, Sprints, Backlog, Templates, Settings) instead of the bare search list. The navigation is rendered with GLPI's own Tabler card/list-group markup and wraps the Sprints, Backlog and Templates pages too, so every SprintManager page shares the same shell. The same entries appear as sub-items under the SprintManager menu. The **Overview** section aggregates every completed sprint in the selected period (**Today, This week, This month, 6 months, This year, All time**, filtered on the sprint end date) into ten KPI tiles — completed sprints, completed points, average velocity, predictability, items completed, velocity consistency, average fastlane capacity, adhoc, carry-over and blocked items — each with a **delta against the previous, equally long period**. Below that: a velocity trend chart with a predictability line, a planned-vs-delivered chart including carry-over, a fastlane & adhoc chart with the capacity line, ranked breakdowns per member and per linked item type, and a per-sprint detail table. All charts are inline SVG, so no external assets are needed
- **Flow metrics from the history log**: the overview reconstructs **average cycle time** (first progress → done), **days spent blocked** and the **rework rate** (items that were done and got reopened) from `glpi_logs`, plus **approval-queue throughput** (requests raised, % accepted, average wait between submission and decision)
- **Workload per member**: a card ranking every member by allocated capacity — regular items, fastlane allocations and dependency capacity together — against their availability, with the average and peak load and how many sprints they went over capacity
- **Request submission date**: the approval-request tables (backlog panel and the sprint *Requests* tab) show when each request was submitted, with a relative age underneath ("3 days ago") so requests that have been waiting stand out

### Changed
- **One menu entry**: *Backlog* no longer sits next to *SprintManager* under Assistance. It is reachable from the SprintManager side navigation and as a sub-item of the SprintManager menu, so the plugin occupies a single menu slot
- **Velocity chart window**: the sprint dashboard now plots **this sprint and the six before it** (current -6) instead of the last eight completed sprints globally, so the chart always ends at the sprint you are looking at. The current sprint's label is highlighted and the dashed average line is calculated over the **completed** sprints in the window only, so a sprint still in flight no longer drags the reference down

### Fixed
- **Approval bypass via the sprint item form**: picking a sprint in the item form's *Sprint* dropdown moved the item straight into that sprint, sidestepping the Scrum Master approval queue that the backlog enforces. Assignment is now guarded server-side in `prepareInputForUpdate()`/`prepareInputForAdd()`, so it holds for every write path: a backlog item picked by a non-Scrum-Master creates a pending **assign request** (and keeps the sprint as its proposal) instead of being assigned, moving an item between sprints is rejected with a message, and creating an item directly into a sprint lands it on the backlog with that sprint pre-selected. Fastlane items stay self-service, and server-side carry-over / template application run through a narrow internal bypass so they keep working
- **Fastlane flag was an escape hatch**: fastlane items may be pulled into a sprint by anyone (interrupt work, by design), but nothing stopped the flag from being cleared afterwards — turning a self-assigned item into a regular sprint item without the Scrum Master. Inside a sprint, only that sprint's Scrum Master can change `is_fastlane` now
- **Cross-entity leak on the overview**: the new statistics page aggregated sprints through `find()`, which has no visibility layer, so it summed sprints from every entity. It now applies `getEntitiesRestrictCriteria()` like `Sprint::dropdown()` does. Every downstream query is keyed off that sprint list
- **Approval bypass via the sprint relation tabs**: the *Link a ticket / change / problem / project task* forms on a sprint were open to anyone with the sprint update right, which put work into a sprint without the Scrum Master. The form is now hidden for non-Scrum-Masters and the add is rejected server-side in each relation's `prepareInputForAdd()`

## [1.1.6] - 2026-07-21

### Added
- **Adhoc flag**: Scrum Master-only checkbox on sprint items (quick-edit modals) for work added after kick-off. Flagged rows get a violet highlight + badge on the dashboard, personal view and meetings (new `is_adhoc` column)
- **Backlog capacity preview**: with an owner + proposed sprint set, the row shows a free-capacity chip and the edit modal a live breakdown (total, used in sprint, pending from backlog, free after assigning) via the new `ajax/backlogcapacity.php`
- **Collapsible meeting sections**: Fastlane and Sprint Items Review fold like the dashboard sections, persisted per meeting

### Changed
- **Backlog redesign**: compact read-only rows (owner, sprint, capacity, status icons). All editing moved to a per-row modal — no more inline dropdowns per row. Multiple dependencies can be added in a row from the modal, and "Assign all ready" now only assigns complete items (owner + sprint + capacity)
- **Velocity chart**: third bar per sprint with the adhoc item count
- **Capacity dropdowns start at 0.5%**: the 0% option is gone (existing 0 values are preserved until edited)
- **Compact view switcher**: Global/Personal toggle is now a small segmented control and remembers the last choice

### Fixed
- **Backlog dependency button**: no longer fails silently — clear feedback when no sprint is pre-selected or no toast function exists
- **Dark themes**: light/white bars (section headers, filter bars, table header rows, capacity section, note fields) now follow the active theme via Tabler variables

### Added
- **0.5% capacity granularity**: every capacity field (member capacity, sprint item capacity, fastlane allocations, dependencies, template members and the per-sprint fastlane cap) now accepts half percents. All capacity dropdowns gain a **0.5%** choice and now step per whole percent up to 10% (0.5, 1–10, then per 5 up to 100), the fastlane cap field steps by 0.5, and the six capacity columns were migrated from `INT` to `DECIMAL(5,1)` (existing values are preserved). Totals, capacity bars, overflow warnings/confirmations, the dashboard, the export report and the CSV all render halves as `0.5%` — whole numbers keep rendering without decimals
- **"Waiting on" in the at-risk widget**: items flagged for open dependencies now list the dependency helper(s) with their capacity % next to the owner, so the risk is attributed to whoever the item is actually waiting on instead of the item's owner
- **Resolved dependencies stay visible in Personal view**: the personal Dependencies section no longer drops rows once resolved. A new **Your dependency** column shows a green *Resolved* / red *Open* badge plus a one-click **Resolve** button, and helpers can resolve **their own** dependency without needing the full update right (scoped strictly to their own row)
- **Fastlane owner auto-seed**: assigning a backlog item that is flagged fastlane (and has an owner) to a sprint now automatically adds the owner as the first fastlane member with the item's estimated capacity, so fastlane items no longer land in a sprint without members. Seeding only runs on the sprint-assign / fastlane-flag transition, so a deliberately emptied member list is never refilled by unrelated edits

### Changed
- **Server-side capacity normalisation**: every capacity write path clamps to 0–100 and snaps to 0.5% steps via the new `SprintMember::normalizeCapacity()` helper. `DECIMAL` columns replace the former `UNSIGNED INT` ones (no `UNSIGNED` on the new columns — deprecated since MySQL 8.0.17, the clamp guarantees non-negative values)
- **Backlog capacity → story points** seeding now rounds half percents up (a 0.5% estimate becomes 1 story point)

### Internationalisation
- Updated all capacity format strings (`%d%%` → `%s%%`) and added the new *Your dependency* string across the `en_GB`, `nl_NL`, `fr_FR` and `es_ES` catalogs (and the `sprint.pot` template), and recompiled the `.mo` files

## [1.1.4] - 2026-07-09

### Added
- **Personal view counts dependencies assigned *to* you**: the dashboard's Dependency stat card in Personal view now also counts sprint items where you are the helper on an **open dependency** (assigned by someone else) — previously it only counted items you own that sit in *Dependency* status, so obligations put on you by a colleague were invisible in the stat bar
- **Burndown blocked-share overlay**: blocked story points never burn, so the actual line could never reach the ideal line. The burndown now draws a dashed teal **"Remaining excl. blocked"** line plus a red-shaded band for the blocked share per day, so you can see whether the team is on track for the work it can actually influence. Day tooltips include the blocked point count
- **Per-sprint fastlane capacity cap with overflow**: a new **Fastlane capacity cap (%)** field on the sprint form (0 = no cap, new `fastlane_capacity` column + migration). The dashboard's Fastlane section and the export report show the allocated total against the cap (`X% / Y%`) and flag any excess with a red **"+N% overflow"** badge — display-only, allocations are not blocked
- **Backlog capacity → story points setting**: new plugin setting (Setup > General > SprintManager, default **off**). When enabled, assigning a backlog item with an estimated capacity % to a sprint automatically seeds its story points from that capacity (1% = 1 story point). Applies on every assignment path (single assign, bulk assign, form edit). Items that already carry an explicit story-point estimate are never overwritten
- **Dependencies in the sprint export**: the end-of-sprint report gains a dedicated **Dependencies** section (owner, status, helpers with resolved ones struck through, open capacity total) and the CSV export appends a per-helper dependency block (item, owner, helper, capacity %, resolved, comment, creation date) — both were missing entirely

### Changed
- **Compact, modernised dashboard stat cards**: the oversized pastel stat blocks are replaced by compact horizontal chips — tinted icon square, value + label stack, per-status accent border — styled via CSS classes (theme-aware through Tabler tokens, dark-mode friendly) instead of inline styles. All seven cards now fit a single row on desktop

### Security
- **XSS**: removed the unescaped `$_SERVER['PHP_SELF']` echo (the affected legacy `front/sprint.fromtemplate.php` page has been deleted)
- **Entity restriction on carry-over**: `ajax/carryover.php` and the carry-over branch of `ajax/updateitemquick.php` now verify `Session::haveAccessToEntity()` on the target sprint, matching every other sprint-loading handler, so items can no longer be injected into sprints in inaccessible entities
- **Own-items right scoped in reorder**: `ajax/reorder.php` no longer lets users holding only the *own items* right reorder backlog rows they don't own
- **Open redirect closed**: `front/backlog.form.php` only follows same-site relative `_redirect` targets. Absolute/protocol-relative URLs fall back to the referer
- **Report logo containment**: the export's logo embedding refuses files outside the GLPI install, so a config-supplied absolute path can no longer leak arbitrary server files into the report

### Fixed
- **Profile rights cleanup on uninstall**: `Profile::uninstallRights()` is now actually called on uninstall, so profile rights no longer linger after removing the plugin

### Internationalisation
- Added translations for all 1.1.4 strings to the `en_GB`, `nl_NL`, `fr_FR` and `es_ES` catalogs (and the `sprint.pot` template), and recompiled the `.mo` files

## [1.1.3] - 2026-06-15

### Added
- **Kanban board tab on every sprint**: a new **Board** tab groups the sprint's items into columns (To-do, In Progress, In Review, Dependency, Blocked, Done) with compact cards (owner, story points, capacity, tags, dependency badge, fastlane bolt, linked item). Cards are **drag-and-drop** between columns to change status — native HTML5 DnD (no extra libraries), persisted through `ajax/updatestatus.php`, which keeps the same per-item permission (you can only move your own items unless you have full update rights, an unauthorized move reverts with a toast). Dark-mode-friendly via Tabler theme tokens. New `GlpiPlugin\Sprint\SprintBoard` virtual tab
- **Burndown chart on the dashboard**: an inline-SVG burndown (no Chart.js dependency, matching the activity chart) plots **remaining story points** per day against the **ideal line** across the sprint window. Actual remaining is reconstructed from the audit log (`SprintAudit::getItemStatusAtTimestamp()` — an item counts as remaining until its status is Done at end-of-day). Future days have no data point. Shows helpful empty states when dates or story points are missing
- **Sprint header bar on every tab**: a shared context bar at the top of the Dashboard, Board, Items and Fastlane tabs shows the sprint's status, name, date range, **days remaining**, **goal**, an item-progress bar, and a **sprint switcher** (jump straight to another planned/active sprint, preserving the current tab). `Sprint::renderHeaderBar()`
- **"At risk" dashboard widget**: one collapsible panel listing everything that threatens the sprint — blocked items, items in Review/Done whose linked ticket/change is still open, and items with open cross-member dependencies — each with reason chips (or an "all clear" when empty)
- **Velocity chart on the dashboard**: inline-SVG bar chart of completed story points across recent completed sprints, with an average line, to help forecast capacity
- **Kanban card quick-edit + soft WIP warning**: board cards get a pencil that opens the shared quick-edit modal (status/owner/capacity/etc. without leaving the board), and the "In Progress" column flags a soft WIP warning when it holds more items than the team has members
- **Kick-off bulk assign**: an "Assign all ready (N)" button on the backlog assigns every item that has a pre-selected sprint in one click (only those the user is Scrum Master of), and each row shows a **Ready** badge once owner + capacity + sprint are all set. New `ajax/bulkassign.php`
- **Drag-to-reorder the backlog**: a grip handle per row lets you drag backlog items into a manual order, persisted to `sort_order` (new `ajax/reorder.php`). Un-ordered items keep falling back to priority/date so existing backlogs look unchanged
- **Unfinished-items warning on sprint completion**: marking a sprint **Completed** now posts a warning with the count of unfinished items, reminding the team to carry them over or send them back to the backlog (non-destructive — nothing is moved automatically)
- **Pre-select a sprint on the backlog (Scrum Master assigns)**: backlog rows now persist a *proposed* sprint (new `proposed_sprints_id` column) next to owner and estimated capacity, so during kick-off members can fully prepare an item — owner, capacity, **and** target sprint — themselves. The final move into the sprint is gated: only the **Scrum Master of the selected sprint** (matched on `Sprint.users_id`) or a user with the full `plugin_sprint_item` UPDATE right may press **Assign**. `ajax/assigntosprint.php` (and the no-JS `front/backlog.form.php` fallback) enforce this server-side with a `Config::isCurrentUserScrumMaster()` lookup against the target sprint and clear `proposed_sprints_id` on assignment. The proposed sprint persists through `ajax/updateitemquick.php` like the other inline fields
- **Add dependencies straight from the backlog**: each backlog row gains a "link" button opening a dependency modal whose member list is limited to people **already in the pre-selected sprint** — fetched live for whatever sprint is chosen via the new `ajax/getsprintmembers.php` endpoint. `ajax/dependencyadd.php` now resolves a backlog item's sprint from `proposed_sprints_id`, validates the helper is a member of that sprint, and runs the same capacity-overflow confirmation as the in-sprint flow
- **Highlight in-review/done items whose linked work is still open**: when a sprint item is **In Review** *or* **Done** while its underlying ticket/change/problem isn't closed/solved (or its project task isn't 100% done), the meeting review row gets an amber wash + left accent and a "Linked item open" badge, so reviewers immediately see the underlying work hasn't actually finished — and it stays highlighted until the linked item is really closed. Backed by a new `SprintItem::isLinkedItemClosed()` helper
- **Backlog filters like the in-sprint item list**: the backlog filter bar gains **owner** and **status** filters (alongside the existing name/type/tag), driven by the same shared filter engine, so you can quickly narrow the backlog by who an item is assigned to
- **Manage dependencies inline from Quick Edit**: the Sprint Items quick-edit modal now always lists the item's existing dependencies and lets you change each one's capacity % or remove it on the spot (new `ajax/dependencies.php` list/update/remove endpoint), instead of only being able to add new ones
- **Backlog dependency button hidden for fastlane items**: fastlane items distribute capacity across members via the Fastlane junction rather than single-owner dependencies, so the backlog "add dependency" button no longer appears on them

### Internationalisation
- Added translations for all 1.1.3 strings to the `en_GB`, `nl_NL`, `fr_FR` and `es_ES` catalogs (and the `sprint.pot` template), and recompiled the `.mo` files

### Changed
- **Back to backlog now preserves sprint capacity, with a keep/remove choice**: the action opens a modal where you enter a **required reason** (stamped `[date — user] Back to backlog: …` into the item `note`) and choose what happens to the sprint item: **keep it in the sprint** (default) as a **manual placeholder** — its booked capacity, owner and status stay intact so the sprint's capacity totals remain correct, and only the underlying ticket/change/problem/project-task is **decoupled** and re-created as a fresh backlog row (reused if one already exists) — or **also remove it from the current sprint** (the legacy behaviour: the whole item moves to the backlog). Available from both the **meeting review** and the **Sprint Items** tab, updating the row in place. New shared `SprintItem::backToBacklog()` powers the AJAX endpoint and the form fallback
- **A coupled item now exists exactly once** (no duplicates): a linked ticket/change/problem/project-task lives in **either** the backlog **or** a single sprint, never both. Back-to-backlog skips creating a backlog row when the coupling is already active in another sprint, assigning a backlog item to a sprint purges any leftover backlog copies, and **manual placeholder items can no longer be sent back to the backlog** (the "Back to backlog" button is hidden for them) — they stay in their sprint as pure capacity holders
- **Backlog → sprint assignment is strictly Scrum-Master-only**: only the Scrum Master of the *target* sprint (its `Sprint.users_id` or a sprint member with the `scrum_master` role) may press Assign. The general plugin UPDATE right is no longer sufficient, so members can pre-plan but cannot self-assign
- **Carry over to another sprint is now dynamic (no page reload)**: carrying an item over from the meeting view goes through a new `ajax/carryover.php` endpoint and confirms in place with a toast + a brief green row flash — matching the in-place "Back to backlog" UX — instead of submitting a form and reloading the whole page
- **Natural, finished-aware sprint ordering everywhere**: a single `Sprint::dropdown()` override now sorts sprints by start date → sprint number → natural-case name, so "Sprint 10" correctly follows "Sprint 9" instead of sorting as a string, and hides completed/cancelled sprints from every picker by default (the currently-selected sprint stays visible even if it has since closed). This fixes ordering and finished-sprint visibility in the backlog, the link-to-sprint forms (Ticket/Change/Problem/Project Task), the sprint item/member/meeting forms, and the backlog assign dropdown at once

### Fixed
- **GLPI 11 CSRF 403 on the settings and profile-rights forms**: GLPI 11's HTTP kernel already validates (and consumes the single-use) CSRF token for legacy `front/` POST endpoints, so the plugin's own explicit `Session::checkCSRF()` in `front/config.form.php` and `front/profile.form.php` then failed on the already-spent token (HTTP 403, "CSRF check failed"). The explicit check is now skipped on GLPI ≥ 11 (kernel handles it) and kept on GLPI 10, so saving SprintManager settings / profile rights works again

## [1.1.2] - 2026-06-01

### Changed
- **Capacity is now a soft limit everywhere, with a confirmation prompt instead of a hard block**: regular sprint items used to hard-fail (`Update failed`) when a member's combined load (regular + fastlane + dependency) was already at/over 100% — and because fastlane and dependency allocations were deliberately allowed to overflow, that combined total could lock *every* regular item the member owned from being edited at all. Regular items now follow the same soft-overflow model as fastlane/dependency (`SprintItem::validateCapacity()` passes `allowOverflow=true`), so a save never hard-blocks. Instead, when assigning an owner/capacity (quick-edit modal) or coupling a helper (dependency add) would push that member past their capacity, the AJAX flow shows a native confirm dialog — *"X is already at Y% of Z%. This brings the total to W% (+N% over). Assign anyway?"* — and only commits on confirmation. The prompt fires only when the change actually **increases** that member's load, so editing the name/notes/status of an item owned by an already-overflowed member no longer nags. New non-mutating `SprintMember::overflowInfo()` / `overflowConfirmMessage()` helpers back the gate. Endpoints accept a `confirm_overflow` flag. The no-JS form path and any other caller simply save with the existing `WARNING` message

### Fixed
- **Dependency status badge colour**: items with the `dependency` workflow state now render their status badge in the teal `#20c997` brand colour everywhere, matching the "Dependency" dashboard stat card. Two separate gaps were closed: the main dashboard "Sprint items" table built its badge from an inline `$statusBgColors` map that was missing the `STATUS_DEPENDENCY` entry (so it fell back to grey `#6c757d`), and the active `public/sprint.css` was missing the `--sprint-dependency` variable and the `.sprint-status-dependency` rule altogether — leaving the class-based badges on the Sprint Items tab and the Meeting review tab with no background

### Security
- **Stored-XSS hardening on member names**: every place that echoed `getUserName()` straight into HTML now wraps it in `htmlescape()` (linked-item tabs for Ticket/Change/Problem/Project Task, the Sprint Items / Members / Template Members / Fastlane Members / Standup / Meeting tables, the dashboard capacity tables and `getMemberName()`). A user whose GLPI display name contained markup could previously inject it into any sprint view that listed them as owner/member. Output paths that were already safe (PDF export, audit log, Twig templates, dropdowns and `data-*` attributes all escape at their own render point) were left unchanged
- **CSRF check on the settings form**: `front/config.form.php` now calls `Session::checkCSRF()` before `Config::saveConfig()`. Because the save runs through GLPI's config writer rather than `CommonDBTM`, the implicit token validation never fired. The form already emits the token via `Html::closeForm()`, so legitimate saves are unaffected

## [1.1.1] - 2026-05-28

### Added
- **Highlight newly-blocked items in meeting review**: each meeting compares every sprint item's blocked state against what the *previous* meeting saw, so items that became blocked since last time get a soft red row wash, a left accent bar and a pulsing "Newly blocked" badge — while items already blocked at the previous meeting stay un-highlighted. The baseline is a per-meeting **snapshot**: when a meeting is viewed, the set of currently-blocked items is recorded in a new `glpi_plugin_sprint_meetingblockedsnapshots` table (sentinel row distinguishes "viewed, nothing blocked" from "never viewed"), and the next meeting compares against the previous meeting's recorded set. This carries forward reliably regardless of the meetings' scheduled dates — an item blocked "live" during a standup won't keep re-flagging in later standups once they've seen it. Meetings with no snapshot yet (created before this feature) fall back to reconstructing status from `glpi_logs` at the previous meeting's date via `SprintAudit::getItemStatusAtTimestamp()`. New `SprintMeeting::getPreviousMeeting()` / `recordBlockedSnapshot()` / `getBlockedSnapshot()` helpers
- **Sprint-window audit retention**: audit log retention is now scoped per sprint instead of a global 14-day cutoff, so completed sprints stay fully viewable. `SprintAudit::getRetentionWindowForSprint()` reads each sprint's `date_start` / `date_end`. `collectEntries()` and the team-activity range builder both clamp to that window. The nightly `pruneOldLogs()` cron now only deletes log rows older than the **earliest existing sprint's start date**, so every active/completed/planned sprint keeps its own history. Activity range picker minimum and dashboard messaging follow the sprint window instead of the fixed retention window. The "ended more than X days ago" empty-state branch is gone
- **Dependencies + Fastlane may exceed capacity (with warning)**: `SprintMember::checkCapacityForUser()` gained an `allowOverflow` parameter. Fastlane allocations (`SprintFastlaneMember`) and dependency allocations (`SprintItemDependency`) now pass `allowOverflow=true`, so capacity can go past 100% — but the save still posts a `WARNING`-level message ("X is now over capacity: Y% used of Z% (+N% overflow)"). Regular sprint-item capacity still enforces the limit. The `ajax/dependencyadd.php` endpoint surfaces the warning as a separate `warning` field. The meeting quick-edit modal renders it in a yellow alert next to the success message
- **Capacity bar with overflow visualisation**: new `SprintMember::renderCapacityBar()` helper used by the team-dashboard card, the global team-capacity table and the personal "Your Capacity" panel. When `used > total` the bar scales by `max(total, used)` so all segments fit, draws a striped red overflow band past the 100% mark, and adds a vertical 100% threshold line. The card label switches to a red "X% overflow" with a warning icon
- **Backlog enrichment: owner + estimated capacity per row**: the backlog table gains two new columns ("Owner", "Est. capacity %") with inline edit controls. Owner uses `User::dropdown`. Estimated capacity uses `SprintMember::getCapacityChoices()`. On-change posts via the existing `ajax/updateitemquick.php` (capacity check no-ops for backlog rows since they have no sprint members yet), so teams can pre-plan ownership and effort before items move into a sprint. Values carry over when the item is assigned to a sprint
- **Filter completed/cancelled sprints out of the "Link to a sprint" dropdown**: from a Problem, Project Task, Ticket or Change, the sprint selector now only lists planned/active sprints (uses `'condition' => ['status' => [STATUS_PLANNED, STATUS_ACTIVE]]`), so you can't accidentally pin work to a closed sprint
- **Story points default to 1**: `SprintItem::prepareInputForAdd()` now defaults `story_points` to 1 when not provided. Visible form defaults (sprint item form, quick-edit modal, meeting quick-edit) updated to `1`, the backlog auto-add path updated, and the DB schema `DEFAULT 0` changed to `DEFAULT 1` for fresh installs. Avoids needing to manually bump every new item from 0
- **AJAX back-to-backlog from meeting view**: clicking "Back to backlog" on a meeting item row no longer reloads the page. New `ajax/backtobacklog.php` endpoint mirrors the `back_to_backlog` branch of `front/backlog.form.php` and returns JSON. The meeting JS fades the row out in place. Dependencies are still purged server-side as part of the move
- **AJAX dependency add stays in-place**: `ajax/dependencyadd.php` now returns the full open-deps list on success, and the meeting quick-edit modal re-renders the row's "Waiting on" cell from that payload. The previous `location.reload()` on modal close is gone, so adding multiple dependencies in one ceremony no longer triggers a full page refresh
- **Cross-member dependencies per sprint item**: a new "Dependencies" tab on every SprintItem lets the owner couple a colleague (helper) to the item with their own capacity %, so review-blocked or hand-off work is explicit instead of silently parked. Helpers see open obligations as a separate dashboard category alongside Sprint items and Fastlane. Capacity bars (team + personal) gain a teal `Dependencies` segment summed against each member's sprint budget. Resolved rows still count toward the helper's used capacity — the time has actually been spent, so the bar reflects real spend rather than remaining obligation. The badge counter and "Open capacity" header keep the open-only count for at-a-glance "what's still pending". Soft-resolve via `is_resolved = 1` keeps the row for audit. Separate `Reopen` and `Remove` actions are also available. Resolving (or removing) the **last open dependency** of an item that's currently in `STATUS_DEPENDENCY` auto-flips the item back to `STATUS_IN_PROGRESS`, so the owner doesn't have to remember to change the workflow status manually. Backed by a new `glpi_plugin_sprint_sprintitemdependencies` junction table (UNIQUE on item+user), wired into `SprintMember::checkCapacityForUser` so allocations honour each helper's total sprint capacity (`Used = Regular + Fastlane + Dependencies`). New `STATUS_DEPENDENCY` workflow state for items "waiting on someone", with matching status badge, JS color, CSS variable, and stat card. Add/resolve/reopen events flow into the existing audit log via `$dohistory = true`. SprintAudit picks them up as a new `dependency` area. Dependencies are sprint-scoped and wiped when an item leaves the sprint via back-to-backlog or is purged
- **Inline dependency badge across every item list**: items with one or more open dependencies now render a teal `<i class="fa-link"></i> N` pill next to the name in the Sprint Items tab, dashboard regular + fastlane sections, the Sprint > Fastlane tab, and the PDF export. Hover shows a tooltip with each helper + their %, so reviewers spot blocked items at a glance without opening the item
- **Quick-edit modal: inline dependency add + manage shortcut**: every quick-edit modal (dashboard, Sprint Items tab, meeting kick-off / standup / review) gains a "Dependencies" block with an inline `Sprint member + Capacity + Add helper` form (AJAX, server-side capacity validation via `SprintMember::checkCapacityForUser`) and a "Manage dependencies →" shortcut to the dedicated tab. Add multiple helpers in succession without leaving the modal. On close the page reloads only when something was actually added so the new badges/segments appear. Backed by a new `ajax/dependencyadd.php` endpoint with CSRF + per-user UPDATE-right enforcement
- **"Helping on" list on each member card**: the team-dashboard member card now shows a compact `Helpt op:` list (item name + capacity % + owner) for items the member is a helper on, capped at three with a `+ N more` overflow line. Surfaces cross-member obligations on the same card that already shows that member's regular workload
- **"Waiting on" column in meeting review**: the kick-off / standup / review tables (both fastlane and regular sections) gain a dedicated `Waiting on` column listing each open helper + capacity %, so the daily question "is your dependency done?" has the answer right next to the item
- **Blocked items keep their flag when sent back to the backlog**: the `back_to_backlog` action now inspects the item's status and `is_blocked` flag. If either indicates blocked, the row lands in the backlog with `is_blocked = 1` so the dedicated "Blocked" section catches it for Scrum Master review (previously the item silently dropped into the regular backlog list)

## [1.1.0] - 2026-05-06

### Added
- **Admin-defined tags per sprint item**: a new "Sprint item tags" pool is defined centrally in plugin settings (one per line, comma-separated also accepted, deduplicated). Members assign tags to items from that pool via a checkbox group on the SprintItem form. Only admins extend the list. Tags render as pills next to the item name everywhere items appear (Sprint Items tab, Dashboard tabs, Backlog, Meeting Fastlane + Regular review). A new `.sf-tag` filter dropdown in every filter bar narrows the list to a specific tag. Backed by a new junction table `glpi_plugin_sprint_sprintitemtags` (UNIQUE on item+tag). Single bulk fetch per page keeps it N+1-free
- **Permanent delete for Scrum Master**: a danger-zone card below the General form lets the sprint's Scrum Master purge the sprint and all its items, members, meetings and audit history in one step. Gated server-side on `Config::isCurrentUserScrumMaster()` + `PURGE` right. A CSP-safe delegated `data-sprint-confirm` handler shows a native confirm dialog before submit. Non-Scrum-Master purges return an error message
- **Custom date range on Team activity chart**: From / To date pickers above the chart let users zoom in on any sub-range or pan within the 14-day audit retention window without a full page reload. Backed by a new `ajax/activitychart.php` endpoint that re-renders just the chart fragment in place. Range is passed as URL params and clamped to retention server-side
- **Problem itemtype as first-class linked item**: Problems join Tickets, Changes and Project Tasks as supported sprint item types. New `glpi_plugin_sprint_sprintproblems` link table, `SprintProblem` class with reverse "Sprints" tab on Problems, ITEM_PURGE cleanup hook, type icon (`fa-exclamation-circle`, red), Backlog "Type" filter option, status branch in the linked-item quick-edit modal + AJAX endpoint, and per-type branches in the dashboard / meeting / export type-icon and allowed-types maps

### Changed
- **Carry-over clears owner**: `SprintItem::carryOverTo()` now sets `users_id = 0` on the copy created in the target sprint, so the new sprint planning starts with an unassigned item — preserving the source row's owner only on the source sprint
- **Audit retention scoped to the sprint window**: `SprintAudit::RETENTION_DAYS` is kept only as a fallback bound for sprints with no dates. It's no longer the global cutoff (see the sprint-window retention entry above)

### Fixed
- **Sprint overview status filter**: the `status` rawSearchOption on Sprint was missing `'searchtype' => ['equals', 'notequals']`, so GLPI's Search UI couldn't construct a WHERE clause for it. Filtering the sprint list on status (notably "is not Completed") now works
- **Audit-log tab filter**: the filter bar on the Audit log tab used a custom `.sprint-audit-kind` dropdown + `tr.sprint-audit-row` selector that ran through a separate JS code path which set `display: none` without `!important` — losing to GLPI's `display: table-row` utility classes. Re-aligned the audit markup to the same `.sf-status` / `tr.sprint-filterable-row` / `data-item-name` / `data-item-status` contract every other plugin filter uses, so a single shared `applyFilter()` (with `!important` row hiding) drives all five filter bars
- **PDF export uniform light theme + notifier bell removed**: the export's `@media print` block now overrides Tabler's CSS variables at the root so dark-mode body / text / border colours don't bleed through (CSS can't unload an already-loaded stylesheet), and adds GLPI 10/11 notification-bell selectors to the chrome-hide list. PDFs are visually identical regardless of the user's active theme
- **Fastlane quick-edit corrupting action cell**: in the meeting review tab, after quick-editing a fastlane item the post-save JS replaced any `<a>` in the row whose `href` contained `sprintitem.form.php` with the item name — corrupting the fastlane "Manage members" button (which has the same href). Skip button-styled anchors so only the name link gets retitled

## [1.0.10] - 2026-04-29

### Added
- **Audit-source attribution**: a new side-table `glpi_plugin_sprint_audit_sources` records that a `glpi_logs` row was produced by a meeting context — both the bulk meeting-form save (which fans out into many SprintItem updates via `_sprintitems`) and quick-edits done from the meeting view (which post to `ajax/updateitemquick.php` with the active `meeting_id`). The audit tab shows a "via Meeting <name>" badge next to those rows so ceremony-driven edits are visually distinct from individual ones. Added via idempotent migration — existing sprint data is preserved. Only forward-going meeting changes are tagged

### Fixed
- **Team activity chart no longer skewed by meeting saves**: the chart now deterministically excludes SprintItem log rows attributed to a meeting save (using the new audit-source side-table). Previously a meeting save with N items × multiple fields could inflate one member's activity by hundreds of events, and quick-edits on items during a ceremony were also counted as "individual work". The earlier 1.0.9 hotfix that excluded the SprintMeeting itemtype itself was insufficient because the heavy log fan-out lives on the items, not on the meeting record

## [1.0.9] - 2026-04-29

### Added
- **Backlog visibility on Change and Project Task tabs**: changes and project tasks that live on the backlog (sprint id 0) now show a dedicated "On backlog" section on the Sprints tab — same layout as the existing Ticket implementation: backlog item name, fastlane / blocked flags, and a shortcut to open the backlog page
- **"Unassigned only" filter option**: meeting items review (kick-off, standup, review, retrospective) and the shared sprint-item filter bar gain an "Unassigned only" choice in the Owner dropdown, so during a kick-off the team can focus on items that still need an owner
- **Team activity always visible**: the team-activity chart on the sprint dashboard now always renders its section header. When the chart cannot plot anything, a clear in-place message explains why (no team members, sprint outside the 14-day retention window, sprint not started yet, no audit-log activity yet) — previously the section silently disappeared
- **AJAX quick-assign from backlog**: the per-row "Toewijzen" flow on the backlog no longer triggers a full page reload. Picking a sprint and clicking the assign button posts to a new `ajax/assigntosprint.php` endpoint. On success the row fades out in place and a toast confirms the assignment. CSP-safe (delegated submit handler, no inline JS). The form-based POST stays as a no-JS fallback
- **End-of-sprint export report**: a new **Export report** tab in the sprint rail (registered directly under Audit log) renders a printer-friendly view with the full sprint summary (status mix, story points), workload per member (regular vs fastlane capacity, used vs free), a dedicated **Fastlane** section listing every fastlane item with status, story points, per-user allocations and a per-member fastlane-capacity summary so interrupt work can be reviewed separately, the team activity chart and the full item breakdown. The header tries to embed the right logo by checking, in order, the new **Report logo URL** plugin setting, GLPI's configured central logo, and a logo URL extracted from the active entity's custom CSS (so instances that brand the sidebar via custom CSS instead of `central_logo` still get their own logo on the report). When nothing matches the `<img>` is omitted instead of falling back to GLPI's bundled default. The tab toolbar offers a "Print / Save as PDF" button that hands off to the browser's native print pipeline — no PDF library dependency, output stays consistent with the on-screen view, and `@media print` rules strip GLPI's chrome (header, sidebar, breadcrumbs, the tab navigation strip itself) so the printed page is clean. A standalone `front/sprint.export.php?id=<id>` page is still available for direct links / bookmarks
- **Fastlane allocations visible in meeting review**: fastlane rows in the meeting items review (kick-off, standup, review, retrospective) now list every member that's allocated on the item with their capacity %, plus a per-item total — matching what the dashboard fastlane block shows. The quick-edit modal on a fastlane row hides the single-owner dropdown and shows the same allocation list with a "Manage fastlane members" shortcut to the item's fastlane tab. A row-level fastlane-members button is also rendered alongside the existing actions. Previously the meeting view used the (non-authoritative) `users_id` field and showed "Unassigned" for any item with multiple allocations

### Fixed
- **Duplicate sprint items prevented**: the duplicate-link guard now also runs when only the sprint id is being changed (e.g. assigning a backlog item to a sprint), and a SprintItem move into a real sprint deletes any leftover backlog row for the same Ticket / Change / Project Task. A one-time install/upgrade cleanup deduplicates existing data: same-sprint duplicate rows are collapsed (lowest id wins), and backlog rows for items already in any sprint are removed. Fixes cases where an item could appear twice in the same sprint and stay on the backlog after being linked
- **"Add to backlog" hidden when item is already in a sprint**: the button on a Ticket / Change / Project Task is suppressed (replaced by a hint to use "Carry over to sprint") when the item already lives in any sprint, and the server endpoint refuses the action as a fallback. Backlog and sprint membership are mutually exclusive — looping items between sprints should go through "Carry over to sprint"

## [1.0.8] - 2026-04-28

### Added
- **Backlog — "Is Blocked" flag**: backlog items can now be flagged as blocked via a new "Is Blocked" toggle column in the backlog (mirroring the existing "Is Fastlane" column). Database column `is_blocked` (TINYINT, indexed) added to `glpi_plugin_sprint_sprintitems` via migration. Toggleable inline from the backlog list and from the SprintItem full form. Surfaced in `rawSearchOptions()` so changes appear in the audit log
- **Backlog — dedicated Blocked section**: a separate collapsible section is rendered above the main backlog list showing every blocked item, so the Scrum Master can review and unblock them periodically. Default state is **expanded** for visibility. Collapsed/expanded state is persisted per user in `localStorage`. Section is hidden from the main list to avoid duplication
- **Backlog — Blocked filter**: the filter bar gains a "Blocked" dropdown (All / Only blocked / Hide blocked) so the main list can be scoped at-a-glance for review
- **Ticket / sprint reverse tab — backlog visibility**: tickets that live on the backlog (sprint id 0) now show a dedicated "On backlog" section on the Sprints tab with the backlog item name, fastlane / blocked flags, and a shortcut to open the backlog page. The tab counter now also includes backlog rows, so backlog presence is visible without opening the tab
- **Sprint review — carry-over dropdown**: each item row in the sprint review (meeting form, both fastlane and regular sections) gets a green "carry over" dropdown that lists every other planned/active sprint (sorted by start date, with date range and status). Picking one creates a fresh copy of the item in the target sprint while leaving the source row in the current sprint, so items that didn't finish remain visible in the review and continue in the next sprint as a new planning entry. Status of the new copy resets to "todo", capacity to 0, blocked flag and note are cleared. Name, description, linked GLPI item, owner, priority, story points and fastlane flag are mirrored. Existing duplicate rows in the target sprint are detected and reused instead of cloned. Wired through a new `carry_over_to_sprint` POST action in `backlog.form.php` and a new `SprintItem::carryOverTo()` helper
- **Quick-edit modal — carry-over dropdown everywhere**: the same carry-over picker is rendered inside every quick-edit modal (Dashboard, Sprint Items tab, Meeting fastlane + regular) so reviewers don't have to hunt for the per-row dropdown. Default is "Do not carry over", so a normal save only updates the editable fields. When a target sprint is picked, the AJAX endpoint (`ajax/updateitemquick.php`) updates the source's editable fields and creates the carry-over copy in one round-trip. A toast confirms the carry-over without a page reload

## [1.0.7] - 2026-04-22

### Added
- **"Not done" status filter**: shared filter bar on Dashboard (global + personal), Sprint Items tab and Meeting tab (fastlane + regular) gains a "Not done" option in the Status dropdown — shows everything *except* items with status `done`, so reviewers can focus on outstanding work in one click
- **Collapsible dashboard sections**: the Fastlane block and the Sprint Items block on the sprint dashboard can now be collapsed or expanded individually via a clickable header (chevron + icon + title + item count). Default state is expanded. Collapsed/expanded state is persisted per sprint + view (global vs personal) in `localStorage`, so reopening the dashboard respects your preference
- **Quick-edit linked item**: a small ✎ button now appears next to the linked Ticket / Change / Project Task name on every sprint view (Dashboard global + personal, Sprint Items tab, Meeting fastlane + regular). Opens a modal to update the source item without leaving SprintManager:
  - **Ticket**: status
  - **Change**: status
  - **Project Task**: status (ProjectState) + percent done
  Rights are delegated to GLPI's own ACL via `$item->canUpdateItem()` — the button is hidden when the current user isn't allowed to update the source item. Writes go through `$item->update()` so GLPI's history, notifications, and business rules fire normally. New AJAX endpoint: `ajax/updatelinkedquick.php` (CSRF-protected, itemtype whitelist)
- **Team activity chart**: new section on the global dashboard (placed directly under the stats tiles) showing an inline SVG line chart with one line per sprint member. X-axis = days (sprint window, clamped to the 14-day audit-log retention), Y-axis = count of audit-log events per member per day. Data comes exclusively from real field / relation mutations in `glpi_logs` — view events aren't logged and therefore don't count. Members with zero activity are omitted. Most-active legend-first. Hover dots show `name — date: count`. Collapsible, state persisted in `localStorage`

### Changed
- **Dashboard "Linked item" column now renders via `SprintItem::getLinkedItemDisplay()`** for the regular items table as well (previously built inline). This ensures the ✎ quick-edit button and the ProjectTask parent-project suffix appear consistently on the dashboard, sprint items tab, meeting review and fastlane blocks

## [1.0.6] - 2026-04-17

### Added
- **Plugin settings page**: Setup > General > SprintManager, the wrench icon in the Plugins list, or the SprintManager menu → **Settings** — toggle "Only Scrum Master can edit capacity on sprint items". When enabled, only the sprint's Scrum Master may change the capacity % on regular sprint items. **Fastlane capacity stays editable for every sprint member** (allocated via the Fastlane Members junction). Enforced server-side in `SprintItem::prepareInputForUpdate`, `ajax/updateitemquick.php`, and surfaced in the quick-edit modal (capacity select disabled for non-SMs)
- **Scrum Master reassignment lock**: once a sprint has an assigned Scrum Master, only that user can reassign the role. Attempted changes by other members are reverted with an error message, and the sprint form renders the field read-only for non-SMs
- **Quick-edit button everywhere**: Dashboard (global + personal), Sprint Items tab, and Meeting tab (fastlane + regular) all expose the same pencil button. Opens a modal to edit name, status, priority, owner, story points, capacity (%) and note in one place. Saves via AJAX. Row cells refresh in place without a page reload (every changed cell updates: name, status badge, priority, owner, story points, capacity)
- **Shared filter + sort bar** on Dashboard (global + personal), Sprint Items tab, Meeting tab (fastlane + regular) and Audit log: text search + Status dropdown + Owner dropdown + Reset. Selecting a value auto-applies the filter — no separate Apply click needed. Clickable column headers toggle asc/desc sort
- **Sprint Members tab — team dashboard**: per-member cards on top showing sprint progress % (done / total items, including fastlane items the member is allocated on), stacked capacity usage bar (regular + fastlane segments), fastlane-item count badge, and status distribution pills. A simplified table below handles role / capacity / actions edits
- **Audit log tab** on each sprint: chronological view aggregating every change to the sprint, its items, members, meetings, and fastlane allocations. Shows timestamp, color-coded area badge, affected item with link, action verb ("Modified: Capacity (%)", "Created", "Purged", …), old → new diff, and the acting GLPI user. Uses GLPI's native `glpi_logs` table — no new tables written. SprintItem gains a full `rawSearchOptions()` map so every tracked field (status, priority, story_points, capacity, users_id, note, is_fastlane, itemtype) resolves to a proper field label in the log
- **14-day audit retention**: entries older than 14 days are hidden from the audit view and purged by a nightly GLPI cron (`SprintAudit::AuditCleanup`, registered at install), plus an opportunistic prune on every audit-tab open. Prevents unbounded growth of `glpi_logs`
- **"Configure" wrench icon** in the Plugins list via `$PLUGIN_HOOKS['config_page']` — clicks jump straight to the settings page

### Changed
- **Meeting tab — Status / Owner / Note are now read-only** in the review tables. All edits go through Quick Edit. Note renders as a wider, scrollable text block. The quick-edit modal's note textarea is now 8 rows / 180 px min-height
- **Meeting tab — Treated column removed**: the "treated" checkbox and row-greying behavior are gone. Back-to-backlog stays available at all times
- **Sprint Items list — full-edit link removed**: the pen-to-square button has been retired. Use Quick Edit for small changes. Click the item name to open the full form
- **Fastlane tab — Quick edit removed**: fastlane items edit via the full form (the Fastlane Members tab controls allocation)
- **Fastlane items — no story points field**: story points on fastlane items don't count toward sprint velocity, so the input is hidden on the full form and in the quick-edit modal. `Sprint::getSprintStats()` no longer counts fastlane points toward total / done
- **Plugin menu** exposes a "Settings" option so the config page is reachable without hunting through Setup > General
- **Filter rendering** toggles a dedicated `.sprint-row-hidden` class (CSS `display: none !important`) and also sets inline `display: none`, overriding GLPI row-helper classes like `tab_bg_1` that otherwise force the row visible. Target-table lookup always walks the DOM from the filter bar's own subtree — immune to GLPI leaving stale duplicate tab HTML in the DOM after tab switches
- **Filter event wiring** uses three redundant layers (capture-phase document listeners + jQuery bubbling delegation + per-bar `addEventListener` via a `MutationObserver`), so the filter responds regardless of how a given tab is rendered or when content is injected via AJAX
- **Live refresh after Quick Edit** now updates every changed cell in place (name, status badge + color, priority, owner, story points, capacity). No browser reload needed. Data attributes stay in sync for subsequent filter / sort operations
- **Audit DB access** uses GLPI's DB criteria array (`SELECT`/`FROM`/`WHERE`/`ORDER`/`LIMIT`) instead of a raw SQL string, as required by GLPI 11. Acting user is parsed from `glpi_logs.user_name` (format `"name (id)"`) and resolved through `getUserName()` so renames reflect automatically

## [1.0.5] - 2026-04-13

### Added
- **Meeting view — full-item Quick edit modal**: each sprint item row now has a pencil button that opens a Bootstrap modal to edit name, status, priority, owner, story points, capacity (%) and note in one place, save via AJAX, and stay on the meeting page. Capacity and right checks run exactly like a normal edit, and any validation errors (e.g. overallocation) are surfaced inline in the modal
- **Meeting view — sortable columns**: clicking the "Treated", "Status" or "Owner" column headers in the meeting review table sorts the rows asc/desc, independently for the Fastlane and Regular sections
- **Sprint dashboard — "In Review" stats card**: a new purple card between *In Progress* and *Blocked* shows the number of items currently in review, and the progress bar legend now includes the In Review percentage computed from the actual count
- **Sprint Members tab — per-member status distribution**: the team members listing replaces the old *Linked Items* and *Comment* columns with a compact version of the dashboard stats bar — count pills per status (Done / In Progress / In Review / Blocked / To Do) plus a stacked mini progress bar — so you can see everyone's current sprint load at a glance

### Changed
- **Reverse *Sprints* tab on Tickets / Changes / Project Tasks** is now backed by `SprintItem` directly instead of the legacy `SprintTicket` / `SprintChange` / `SprintProjectTask` relation tables. Items added via the Sprint → Sprint Items form are now visible (previously only items added via the reverse tab showed up). Unlinking from the reverse tab purges the `SprintItem` row and cascades to any legacy relation row

### Fixed
- **Duplicate linked items**: the same Ticket / Change / Project Task can no longer be linked to a sprint twice. A real error message is shown (instead of silently creating a second row) whether the duplicate is attempted via the Sprint side, the reverse tab on the linked item, direct SprintItem edits, or the SprintItem update path. Manual items are unaffected
- **Meeting save — note loss when ticking Treated**: adding a note and ticking the "Treated" checkbox in the same save previously dropped the note because `prepareInputForUpdate()` skipped any item row flagged as treated. The backend now always persists submitted values. The treated checkbox is purely a UX lock
- **Quick edit modal — CSRF 403 on save**: GLPI 11 CSRF tokens are single-use, so reusing the meeting form's hidden token produced a 403 once it had already been consumed elsewhere on the page. The modal now fetches a fresh token from a new `ajax/csrftoken.php` helper endpoint before every save

## [1.0.4] - 2026-04-10

### Added
- **Meeting view — Type column**: sprint items in the meeting review table now show a type icon (Ticket, Change, Project task, Manual) matching the dashboard display
- **Meeting view — Linked item project name**: linked Project Tasks in the meeting review now include the parent project name in parentheses (via `getLinkedItemDisplay()`), consistent with the dashboard and sprint items tab
- **Meeting view — Fastlane / Regular split**: the meeting sprint items review is now split into two sections — a dedicated Fastlane block (orange header with bolt icon) above the regular Sprint Items Review — matching the dashboard layout
- **Back to backlog button**: sprint items in the meeting view and sprint items tab now have a "Back to backlog" button (undo icon) that moves the item back to the backlog with a confirmation dialog, useful during sprint kick-offs when items are reconsidered. Moving back also clears the fastlane flag
- **Dashboard — Fastlane above regular items**: the Fastlane section on the sprint dashboard is now rendered between the stats/progress bar and the regular items table (previously it was below the regular items)
- New translations for "Back to backlog", "Move this item back to the backlog?", and "Item moved back to backlog" in all supported languages (en, nl, fr, es)

### Fixed
- **Meeting save redirect**: clicking "Save" on a meeting no longer redirects to an empty form (`id=0`). It now explicitly redirects back to the meeting detail page
- **Meeting back-to-backlog nested form**: the backlog button inside the meeting form was rendered as a nested `<form>` (invalid HTML), causing the browser to submit the parent meeting form instead. Replaced with a JavaScript-driven approach that dynamically creates and submits a standalone form outside the parent

## [1.0.3] - 2026-04-09

### Added
- **Fastlane**: backlog items can now be flagged as fastlane via a new "Is Fastlane" toggle column in the backlog. When assigned to a sprint, fastlane items appear in a dedicated **Fastlane** tab on the sprint (mirroring the Sprint Items tab) instead of being mixed in with regular sprint items
- **Multiple member assignment per fastlane item**: opening a fastlane entry shows a "Fastlane Members" tab where multiple sprint members can be linked, each with their own assigned capacity %. Capacity is validated against the member's remaining sprint capacity (regular + fastlane combined)
- **Dashboard – Fastlane section**: between the regular sprint items table and the team capacity table, the dashboard now lists all fastlane items with status, members and total capacity, so the team can immediately see how much sprint effort is going to fastlane work
- **Dashboard – Fastlane category**: Team Capacity and Your Capacity tables now break used capacity down into Regular and Fastlane columns and show the sprint-level fastlane total in the section header. The capacity bar is stacked (regular = red, fastlane = orange) for an at-a-glance view
- **Granular capacity dropdown**: capacity selectors throughout the plugin (sprint members, sprint items, fastlane allocations, sprint template members) now expose values 1, 2, 3, 4, 5 then 10, 15, 20, …, 100 % so very small allocations can be expressed
- **Mobile responsive layout**: every plugin table is automatically wrapped in a horizontally scrollable container, the Backlog filter bar collapses cleanly on small screens, and stat cards / Kanban columns / inline forms reflow for phone-sized viewports. A targeted CSS override neutralises the GLPI 11 Tabler theme rule that was unstacking table cells vertically on narrow widths, so plugin pages keep their semantic table layout instead of cropping
- New translations for the Fastlane feature in all supported languages (en, nl, fr, es)

### Changed
- **Template meeting scheduling — end-of-sprint snap direction**: with `skip_weekends` enabled, ceremonies scheduled as `last_day` or `day_before_end` now snap *backwards* to Friday when the calculated date lands on a weekend. Previously they snapped forward to Monday — which for a Mon→Sun sprint meant the review/retrospective ended up on the kickoff day of the *next* sprint
- **Template meeting scheduling — standup vs ceremony collision**: recurring (`interval`) meetings are now silently dropped when they would land on the same calendar day as a fixed ceremony (kickoff / review / retrospective / day_before_end). No more redundant standup on the day you're already running the retrospective
- **Template meeting scheduling — sprint-window guarantee**: `SprintTemplateMeeting::calculateMeetingDates()` now post-filters every produced date against `[date_start, date_end]`. Any schedule strategy (existing or future) that drifts outside the sprint window is dropped centrally, so no generated meeting can ever fall before the sprint starts or after it ends

### Fixed
- **Backlog menu highlight**: clicking *Backlog* in the helpdesk menu group no longer leaves *SprintManager* visually selected. `front/backlog.php` was passing `GlpiPlugin\Sprint\Sprint` as the active menu key to `Html::header()` instead of `GlpiPlugin\Sprint\Backlog`

### Database
- Added `is_fastlane` column to `glpi_plugin_sprint_sprintitems`
- New table `glpi_plugin_sprint_sprintfastlanemembers` (junction linking fastlane sprint items to sprint members with assigned capacity)

## [1.0.2] - 2026-04-08

### Added
- **Sprint Backlog**: a dedicated page accessible from the Assistance menu, listing all Sprint Items that are not yet assigned to a sprint (`plugin_sprint_sprints_id = 0`)
- **1-click "Add to backlog"** button on the Sprints tab of every Ticket, Change, and Project Task — instantly creates a backlog item with a deduplication check so the same linked item cannot end up in the backlog twice
- **Inline "Assign to sprint" dropdown** per backlog row: pick a Planned/Active sprint and click Assign to move the item out of the backlog and into that sprint in one action
- **Backlog filter bar**: free-text search on the item name, type filter (All / Ticket / Change / Project task / Manual), and sort options (Priority, Name, Newest first, Oldest first). Filter state is captured in the URL so the page is shareable and bookmarkable
- **Parent project name** is now appended in parentheses next to linked Project Tasks throughout the plugin (sprint item lists, dashboard, backlog) so tasks with identical names across projects can be told apart
- New translations for the Backlog feature and filter bar in all supported languages (en, nl, fr, es)

### Changed
- Sprint template form: removed the manually-declared `is_active` and `comment` fields from the Twig template — they were duplicates of the fields auto-rendered by GLPI's `generic_show_form.html.twig` parent template, and the duplicate POST input was overwriting the user's value with an empty string on save
- Sprint template -> sprint creation: the template's `comment` (description) is now copied to the new sprint, both via the JavaScript pre-fill in the sprint form and as a fallback inside `SprintTemplate::applyToSprint()` when the sprint's own field is still empty

### Fixed
- Status badges in the Sprint Dashboard items table were rendered with white text but no inline background — when GLPI's theme stylesheets reset the plugin's CSS custom properties, the badges became invisible (white-on-white). Both the inline styles and the `sprint.css` rules now use explicit hex fallbacks alongside `var(...)` and `!important` so badges stay readable in any theme context

## [1.0.1] - 2026-04-07

### Added
- Personal View on the sprint dashboard: toggle between a global team overview and a personal view showing only items assigned to you, with filtered stats, progress bar, and personal capacity display
- Linking a Ticket, Change, or Project Task to a sprint via the reverse tab now automatically creates a corresponding Sprint Item so it appears on the dashboard and in sprint statistics
- Unlinking removes the corresponding Sprint Item automatically
- New translations for Global View, Personal View, Your Capacity, and No items assigned to you in all supported languages (en, nl, fr, es)

### Fixed
- Fixed CSRF token failure on Project Task AJAX dropdown by replacing single-use CSRF check with session login check on the read-only `getprojecttasks.php` endpoint
- Fixed relative include paths to use `dirname(__DIR__, 3)` for Symfony routing compatibility in GLPI 11
- Fixed `Session::checkCSRFToken()` calls replaced with correct `Session::checkCSRF($_POST)`
- Fixed profile rights form posting to dedicated plugin handler instead of GLPI's built-in `profile.form.php` which silently ignored custom rights fields
- Fixed element name for form submit to GLPI

## [1.0.0] - 2026-04-03

### Initial Release

#### Sprint Management
- Create sprints with configurable duration, goals, status, and sprint numbers
- Scrum Master field required, searches all GLPI users
- Sprint backlog with story points, priority, status, and capacity per item
- Link existing GLPI Tickets, Changes, and Project Tasks via searchable AJAX dropdowns
- Project Task cascading dropdown (select project first, then task)
- Dashboard with stats cards, progress bar, items overview, and team capacity visualization
- After creating a sprint, user is redirected to the new sprint

#### Team Members
- Assign members with roles (Scrum Master, Product Owner, Developer, Tester, Designer, DevOps, Analyst)
- Capacity percentages per member with visual overload detection and validation

#### Meetings
- Schedule kickoffs, standups, reviews, and retrospectives with required facilitator
- Interactive standup review: update item status, owner, and notes during meetings
- Treated checkbox to mark discussed items (greyed out and locked)
- Persistent notes per sprint item across meetings

#### Sprint Templates
- Pre-define team members, backlog items, and meeting schedules
- Meeting schedule types: first day, last day, day before end, recurring interval
- Skip weekends option: meetings on Saturday/Sunday automatically move to Monday
- Optional flag per ceremony
- Save as Template: convert any existing sprint into a reusable template with smart meeting pattern detection
- Create from template: select a template when creating a sprint. Members, items, and meetings are auto-generated

#### Role-Based Access Control (RBAC)
- Sprint management right: create/edit/delete sprints, templates, members, and meetings
- Sprint items right: manage backlog items with standard CRUD permissions
- Manage own items only right: users can create items and edit/delete only items assigned to them
- Granular per-row permission checks in sprint item lists
- Profile tab with grouped layout and clear section dividers per right category

#### GLPI Integration
- Full rights management with profile-based permissions
- Entity support and recursive rights
- History tracking on all entities
- Reverse tabs on Tickets, Changes, and Project Tasks
- Static assets in `public/` for GLPI 11, fallback to `css/`/`js/` for GLPI 10
- Twig templates for GLPI 11 with PHP fallback for GLPI 10

#### Multi-language Support
- English (en_GB)
- Nederlands (nl_NL)
- Français (fr_FR)
- Español (es_ES)
