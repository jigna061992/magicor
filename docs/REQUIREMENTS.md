# Magicor – Requirements Tracker

Source: `Magicor_Simple_Report.pdf` (5 pages). This project is a **non-financial demonstration / simulation only**.
PDF values are recorded as-is; nothing here has been silently changed. Items marked *Unclear* or *Pending* must be
decided by the client before the related simulation module is built.

Last updated: 2026-12-01 (after Module 1).

---

## 1. Confirmed requirements (stated clearly in the PDF)

| # | Area | Requirement | PDF ref |
|---|------|-------------|---------|
| C1 | General | Joining amount 5 USDT (one time). Currency label: USDT. | §1 |
| C2 | General | 15 Magic Circles and 15 Magic Tables; auto upgrade; unlimited recycle. | §1 |
| C3 | General | Six income types: Circle, Magic Table, Value Back Bonus, Direct Referral Incentive, Royalty, Salary. All are "up to", not guaranteed. | §2 |
| C4 | Circle | Each circle has 3 positions: 1st = Magic Table starts, 2nd = 5 USDT back, 3rd = ID recycles. | §3 |
| C5 | Circle | Circle amounts double: 5, 10, 20, 40, 80, 160, 320, 640, 1,280, 2,560, 5,120, 10,240, 20,480, 40,960, 81,920. Total 163,835 (verified: 5 × (2¹⁵ − 1) = 163,835). | §4 |
| C6 | Circle | A higher circle cannot be bought directly; upgrades are automatic only. | §4 |
| C7 | Recycle (5 USDT circle) | Recycles 1–5 table (see §5 of PDF): R1 1st→Held for Circle 2, 2nd→Circle 2 starts, 3rd→R2; R2 Club Fund / Sponsor 1; R3 Your income / Downline 1; R4 Club Fund / Sponsor 2; R5 Your income / Downline 2. 3rd position always starts the next recycle. | §5 |
| C8 | Recycle (5 USDT circle) | R6–R21: even → 1st position Club Fund; odd → 1st position your income; 2nd position → Sponsor 3–10 and Downline 3–10; 3rd → next recycle. | §5 |
| C9 | Recycle (5 USDT circle) | R22 onwards (unlimited): 1st Club Fund, 2nd your income, 3rd next recycle. | §5 |
| C10 | Magic Table | 15 tables, same amounts as circles; 3 equal positions: 1 Club Fund, 2 Activation Fund, 3 Personal income. "Non-working" (no referral needed). | §6 |
| C11 | Club Fund | Common pool shared equally among qualifying members. Shares: VBB 5%, DRI 50%, Royalty 20%, Salary 20%. | §7 |
| C12 | Value Back Bonus | Max 10 USDT per member; all members; starts 10 days after joining; min withdrawal 5 USDT (simulation: display only). | §7 |
| C13 | Direct Referral Incentive | 1 direct → max 25; 5 directs → max 175; 15 directs → max 400; total max 600 USDT. | §7 |
| C14 | Royalty (weekly) | Enter Table 5 (80) → max 2,500; Enter Table 10 (2,560) → max 5,000; total 7,500 USDT. | §7 |
| C15 | Salary (monthly) | ~~Salary 1: 15 directs, 5 of them with 15 directs each. Salary 2: 25 directs, 15 of them with 15 directs each.~~ Replaced by the client's Salary poster, see E11. | §7 |
| C16 | Example | Best case for one 5 USDT ID = 55 (5 + 10 + 40), only if every position fills. | §8 |

### 1b. Confirmed by `Magicor_Flowcharts.pdf` (added 2026-12-01, Module 2)

| # | Requirement | Ref |
|---|-------------|-----|
| F1 | Joining creates the member's own board with 3 empty seats. First board: seat 1 → Magic Table 1 starts, seat 2 → 5 USDT income, seat 3 → Recycle 1 starts and the ID also sits in the sponsor's board. | Flow p.1 |
| F2 | U1 resolved: "Magic Table starts" applies to the **first board**; "Held for Circle 2" applies to **Recycle 1**. | Flow p.1–2 |
| F3 | Recycle 1: 5 (held) + 5 (seat 2) start Circle 2 (10 USDT). | Flow p.2 |
| F4 | Sponsor/Downline boxes are not money: the member's ID sits in that person's board. | Flow p.2 |
| F5 | "Downline" = people who joined after the member worldwide (single leg), not their team. | Flow p.2 |
| F6 | Seats fill from direct members, then spillover left→right, top→bottom (exact rule still pending, see U6). | Flow p.1 |
| F7 | Magic Table is global (no sponsor role); seat 1 Club Fund, seat 2 Activation Fund, seat 3 income; table ends after 3 seats. | Flow p.3 |
| F8 | Circle N's first seat starts Magic Table N. | Flow p.3 |

### 1c. Client logic brief "B" (received 2026-12-01) – awaiting confirmation

Full review with diagrams: https://claude.ai/artifact/UqY5tkAAgbGH947XXkDeui (private until shared).

- Agrees with Report/Flowcharts on the board model, first-board outcomes, Recycle 1 upgrade, global single-leg downline, position-1 alternation, R22+ and Magic Table seats.
- **Derived (needs confirmation):** recycles 2–21 position 2 alternate Sponsor 1, Downline 1, … Sponsor 10, Downline 10 (R6→S3, R7→D3 … R20→S10, R21→D10). Would resolve R4.
- **Conflicts / open questions Q1–Q11:**
  - Q1: B's "Circle 2" rules equal Circle 1 Recycle 2. **Answered (see 1d).**
  - Q2: ID placement or money for Sponsor/Downline N. **Answered: ID placement, no direct amount (see 1d).**
  - Q3: Sponsor 1 = sponsor's sponsor; short chains. **Answered: Sponsor 1 = direct sponsor; missing level → company account (see 1d).**
  - Q4: Downline N = one person or a group.
  - Q5: spillover never triggers, because full boards reset at once.
  - Q6: ID into the sponsor's Circle 2 on upgrade.
  - Q7: every position 3 also goes to the sponsor. **Answered: after every board.**
  - Q8: chain reactions and the top ID.
  - Q9: Magic Table queue and re-entry.
  - Q10: Circles 2–15 rules. **Answered with Q1.**
  - Q11: automatic engine vs CLAUDE.md, and sponsor code at registration. **Answered: automatic allowed for demo records; referral code required.**

### 1d. Client answers

| Date | Q | Answer (client's words) | Effect |
|------|---|-------------------------|--------|
| 2026-12-01 | Q1 (+ Q10, U2, U3, R5, P3) | "je circle 1 mate na rules che ej mujab bijabadha circle mate na rules recycle mate apply thase" — the Circle 1 rules apply to every other circle for recycling. | Circles 2–15 use the Circle 1 table with their own amount: first board → Magic Table N / returned amount N / Recycle 1; Recycle 1 → hold N + N = Circle N+1 (e.g. 10 + 10 = 20 → Circle 3); R2–R21 and R22+ as Circle 1. The brief's "Circle 2" rules (B§5) are read as Recycle 2. |

| 2026-12-01 | Q2 (+ C2) | "id sponser na board ma bese to e mujab parinam avse, direct sponser ne rakam nai made" — the ID sits in the sponsor's board and the result follows that position; the direct sponsor gets no amount. | Sponsor N / Downline N positions record no amount. The ID's placement into that board is not yet executed: it depends on Q3 (who Sponsor N is), Q4 (who Downline N is), Q5 (spillover / full board) and Q7. Because of Q1 this also applies to the first-board sponsor placement in every circle. |

| 2026-12-01 | Q3 (+ C3, R2) | "sponser 1 etle e user ne jene refer karyo hoite etle direct sponser and sponser 2 etle e user na sponser no sponser ne koi sponser na hoi to aa platform na account etle company account ma jase e rakam" — Sponsor 1 = direct sponsor (the referrer), Sponsor 2 = sponsor's sponsor; if there is no sponsor at that level, it goes to the platform's company account. | Overrides brief B§5 (which said Sponsor 1 = sponsor's sponsor). Labels show "Sponsor 1 (direct sponsor)", "Sponsor 2 (sponsor's sponsor)", "Sponsor N (N levels up)". Company-account fallback will be built with the sponsor links (Referral module). **To confirm:** for the company account, does the ID sit in the company account's board (like Q2), or is the amount credited directly to the company? |

| 2026-12-01 | Join flow | "admin board nathi bhartu, koi user aa system ma ave che ne ena referal code thi bija user aa system ave che ka to direct metamask ma wallet connect kari ne aa system ma join thay che" + answers: **referral code required** for every join (also with MetaMask); **MetaMask join pays 5 mock USDT on BSC Testnet**; **automatic placement allowed** (CLAUDE.md updated); **Q7: after EVERY board** the ID goes to the direct sponsor. | Admin pages are view-only. Joining (registration with referral code) creates Circle 1 and places the ID automatically; completed boards send the ID to the direct sponsor; Sponsor N seats are placed; missing level → company account. MetaMask + mock-USDT payment = separate Blockchain module (Solidity + Hardhat, BSC Testnet only). |

| 2026-12-01 | Company account | "here company means this platform and its account and this platform give this application to use not sponser any user" + answer: when Sponsor 1/N does not exist, the **amount goes to the platform account**. | The platform is **not a member**: no boards, no referral code, never a sponsor (company user removed, `is_company` dropped). Missing sponsor → circle amount recorded as `platform_credit` (simulation); the ID is not placed. Admin sees the platform total. Answers the earlier "ID or amount for the company account?" question: amount. |

**New question Q13:** if Sponsor N is **inactive**, where does the ID go? Logged as Rule Pending.

**New question Q14 (client is checking):** can someone register **without** a referral code? Client: "koi pan user je 5usdt thi aa platform per register thay che. ahi referl code vagar pan aa system ma register kari sakay ke nai e jani ne kais". Until answered: setting `MAGICOR_REFERRAL_CODE_REQUIRED=true`; the very first member of an empty system can always join without a code (nobody exists to sponsor them). Members without a sponsor send their sponsor amounts to the platform account.

**Applied reading (please confirm):** amounts scale with the circle amount. This is the only reading under which "hold + position 2" equals the next circle amount (10 + 10 = 20).

**New question Q12:** Circle 15 has no Circle 16. What happens to Circle 15 Recycle 1 positions 1–2 (hold / upgrade)? **Answered 2026-12-04:** income of the circle owner; no upgrade after Circle 15.

**Client decisions of 2026-12-05 (circle income, withdrawal, login).** These are new client rules; they are not in the PDF.

| # | Answer (client's words, short) | Effect |
|---|---|---|
| E1 | "circle 3 ni income tyare j start thase jyare e circle owner na 3 direct refer ne e activate hova joye … 15 circle mate 15 direct" | Circle N income is paid only when the board owner has N activated, active direct referrals. Until then the whole income is **held** (`circle_held_incomes`). When the number is reached, every held income of that circle is released exactly once. A circle once qualified stays qualified. Replaces the first answer of the same day ("one direct for all circles"). |
| E2 | "user ni je income bane che emthi 50% club ma jase ne 50% potani income" | Every paid "Your income" position: half to the member, half to the Club Fund (category `circle_club_share`). The returned amount of the first board is not part of this rule (answer 3.2 a). |
| E3 | "e 50% potani income jyare withdraw karse tyare 5% company account ma jase n 10% activation fund ma jase ne 85% potani income" | No deduction when income arrives. A **demo withdrawal** (page `/withdraw`) sends 5% to the Company Account, 10% to the member's own Activation Fund and 85% to the member. SIMULATION ONLY: nothing is sent to a wallet or chain. Only income can be withdrawn, never the starting demo credits. |
| E4 | Answers 3.3 a and 3.4 a | Circle 15, Recycle 1, positions 1 and 2 (no Circle 16): half to the Club Fund, half to the board owner's own Activation Fund, nothing to the member. Circle 15 also needs 15 directs. |
| E5 | "Activation Fund … e koi pan id activate kari sake" | Each member has an own Activation Fund (`activation_wallet` account). Page `/activation-fund`: activate an own new ID or another member's ID that is not active yet, paid from the Activation Fund or the Main Wallet. The amount is the Circle 1 amount from the database. |
| E6 | "Recycle 1 to 21 em j, recycle 22 pachi pdf mujab" | Unchanged: already implemented that way (R22+: club fund, your income, next recycle). |
| E7 | "Databse no je pan data che e em j rakhvano" | The earlier answer 3.5 b (delete old income and rebuild) is **withdrawn**: no data is deleted or rebuilt. New rules apply to income from now on. Only additive migrations. |
| E8 | "Registration: username, fullname, email, password, confirmed password, wallet address metamask … login username n password" | New `users.username` (unique, lower case). Registration also stores the MetaMask address (only saved, not signed). Members log in with username and password; accounts made before usernames existed log in with their email. The admin login is unchanged. The referral code stays required (Q14). |
| E9 | "login n register page scroll na thavu joye" | Both pages fill the screen and do not scroll (checked at 375×667 to 1920×969). |

| E10 | (2026-12-06) "magic table ma koi sponser ke refer … nathi … je pela active hase time mujab e mujab j table ma besse … member ne usdt potana wallet mathi j kapase … demo usdt ocha ade to vadhare lai ne" | A table still opens when the owner's Circle N position 1 fills. Seats: the oldest open table of a level first, filled by members who reached that circle, in **activation order** (`join_sequence`), once per level, never on their own table. The seat amount is taken from the member's demo wallet; if it has less, the missing demo credits are given first. Position 1's own amount (table opening) now waits in Pending (PBR-15: its use is not confirmed). Live data: Root's table = Ravi, Jay, Tina; Ravi's table = Root, Raj, Mira (both completed). |
| E11 | (2026-12-06) Posters "MAGICOR WORLD – Salary" and "– Direct Referral Incentive": "aa image mujab je salary made che ne direct refer income che e … apply … kari ne apo" | **Salary (20% of the Club Fund, monthly, no time limit, not guaranteed):** Diamond Rank, 10%, up to 10,000: Super Star first (15 directs), 25 active directs in total, 10 of the direct team are Super Star (15 active directs each). Crown Rank, 10%, up to 25,000: Diamond first, then 10 active directs who reached Diamond themselves. Replaces the earlier 15/5 and 25/15 rules and the 7,500 / 10,000 caps. **Direct Referral Incentive (50%):** the numbers already matched (1 / 5 / 15 directs, 10 / 20 / 20 %, up to 25 / 175 / 400 = 600); only the rank names Star, Silver Star, Super Star were added. Live data: no salary or incentive record existed, nothing changed. |
| E12 | (2026-12-06) "admin khali joi sake members ni activites ne pan koi chnages na kari sake" | Members are **read only** for the admin: the users list and "View" (member dashboard, funds, placements, recycles, upgrades, reports) stay; activate/deactivate, delete and "Give demo credits" were removed (routes, buttons, policy). Replaces the PDF's "Activate/deactivate demo accounts" admin requirement. A member without demo balance is told that another member can activate the ID from their wallet or Activation Fund (E5). Kept with the admin (client confirmed, answer "a"): Club Fund and incentive distribution runs, Direct Referral settings, Company share. |
| E13 | (2026-12-07) "club fund ma 500usdt avya che pan admin ne 400 usdt nu j destribution karavu che to e amount nakhi ne change kari sake" | Club Fund page (/admin/funds/club): optional "Amount to distribute". Every due share (Value Back, Direct Referral, Royalty, Salary, Company) counts at most this amount of its new Club Fund money and applies its percentage to it; the rest stays in the Club Fund and the next run counts it (not lost, not paid twice). An amount above the new money distributes all of it. The run keeps both numbers (`inflow_amount` counted, new column `available_amount` = what there was); the run page says "Amount set by the admin". Scheduled night runs still count everything that is new. |
| E14 | (2026-12-07) "User dashbord ma … wallet address no ek div Refer link pachi add kari dejo … je users na wallet address nathi to e jem che tem j rakhjo" | Member dashboard: "My Wallet Address" card right after the Referral Link, read only, with copy. Members without an address see "No wallet address saved for this account."; no address is added or changed. |
| E15 | (2026-12-07) "darek user ne potani income kai rite bane che … circle recycles, magic table … dashbord ma batavani che … withdraw na page per … club fund … Activation fund … final income" | No rule changed. Member dashboard: card "How your income is made" (after Income Overview) lists every own circle and recycle (to you, Club Fund by the PDF position rule, Club Fund 50% (E2), Activation Fund (E4)), every own Magic Table (seat 1 Club Fund, seat 2 Activation Fund, seat 3 to you) and the Club Fund incomes. Withdraw page: "Where your income went" from earned to available (Club Fund 50%, Circle 15 Activation Fund, credited, withdrawn with 5% / 10% / 85%, available), the Club Fund total from the own boards and tables, and what the own Activation Fund received. The existing form keeps allowing any amount up to the available one. All figures are read from the demo ledger (IncomeSourceService). |
| E16 | (2026-12-07) "user na sidebar ma ek tab apo Magic table activity … magic table ni niche ek sub menu … je user postion per ave che eni details … club fund ma jay che, activation fund ma jay che ke income bane che" | Member sidebar: Magic Tables is a group with "My Magic Tables" and "Magic Table Activity" (/magic-tables/activity). The page lists every seat on the member's own tables, newest first: date, table, position, member (username, name, ID), amount, where it went (1 Club Fund, 2 Activation Fund, 3 your income) and the amount credited by the ledger; filter by table. Below: the seats the member took on other tables. Read only, no rule changed. |
| E17 | (2026-12-07) "Magicore root e system no first user che to e koi na pan table ma nai besi sake … Root user ne koi na table ma nai baesdavao … income pan magic table na fuction mujab change" | The Root never takes a Magic Table seat; its own tables are filled by the members after it (MagicTableService::nextMember). One-time correction `php artisan magicor:remove-root-seats` (run on live 2026-12-07, backup `magicor_demo_before_root_seats_2026-12-07.sql`): Ravi Patel's Table 1 was Root, Raj, Mira and is now Raj (1, Club Fund), Mira (2, Activation Fund), Karan (3, Ravi's income). Ledger entries were only added: every changed seat payment given back (`magic_table_refund`, not income) and paid again by the new member (Karan got 5 demo credits first). Unchanged: Club Fund, Activation Fund, Ravi's income. Root's wallet +5 (refund). |
| E18 | (2026-12-11) Terms & Conditions 1: "first time withdraw kare tyare 1 direct sponser na hoi to e income hold per rese ne member withdraw nai kari sake". Same day: circle and table income are counted together, 50% Club Fund, then 5% / 10% / 85% of the rest (unchanged); T&C 2 (a new direct after every 50 USDT) "nothing to do" | Until a member's first completed withdrawal, every income (circles, Magic Tables, bonuses) is on hold if the member has no eligible direct (activated, active). Checked in `WithdrawalService::withdraw()` as well as on the page (`WithdrawableIncomeService::firstWithdrawalBlocked()`). After the first withdrawal the rule no longer applies. No database change. T&C 2 not implemented, by the client's answer. |
| E19 | (2026-12-11) Register form: "Email ko optional kar de, phone number jaruri kar de, wallet address bhi optional kar de, ID lagne ke baad profile me ja ke bhara ja sake" | New column `users.phone` (nullable, migration `2026_12_18_000001_add_phone_to_users`, backup `storage/app/backups/magicor_demo_before_phone_2026-12-11.sql`). Register: phone required (10–15 digits, optional +), email and wallet optional. Profile: phone (cannot be removed once saved), email optional, wallet address can be added once (permanent after, as before). Existing members unchanged. Login stays by username. Members without email cannot use "Forgot password". "user name or full name dono me ek rakhna hai": client answer "only username"; the form asks only for a username, saved as the name too. |

**Note on live data (2026-12-05):** for a short time the code took 5% / 10% when income arrived (the first reading of E3). Three such pairs (0.63 to the Company Account, 1.25 to Activation Funds) are in the live ledger. They were left as they are (E7); they show as "Withdrawal: Company 5%" / "Activation Fund 10%". A correcting entry can be added on request.

## 2. Unclear requirements

| # | Topic | Question |
|---|-------|----------|
| U1 | Circle position 1 | **Resolved by F2.** |
| U2 | Circle position 2 | **Resolved by client answer Q1:** each circle returns its own amount. |
| U3 | Recycle rules for circles 2–15 | **Resolved by client answer Q1:** same rules as Circle 1 (Circle 15 upgrade: Q12). |
| U4 | Sponsor N / Downline N | Downline meaning confirmed by F5. Still open: is "Sponsor N" upline level N, and is "Downline N" the Nth person who joined after the member? |
| U5 | R6–R21 2nd position mapping | 16 recycles and 16 targets (Sponsor 3–10, Downline 3–10). Order is not stated (alternating like R2–R5? all sponsors first?). |
| U6 | Placement | Direction given by F6. Still open (the flowchart itself says to confirm): exact spillover order, and where a recycled ID sits when the sponsor's board is full. |
| U7 | Magic Table filling | Global + ends after 3 seats (F7). Still open: order in which IDs fill global tables (first-come-first-served?). |
| U8 | Auto upgrade trigger | Exact trigger for moving to Circle N+1 (R1 2nd position "Circle 2 starts") for higher circles. |
| U9 | Club Fund distribution | Frequency, qualification rules per bucket, and how the "shared equally" pool relates to the fixed DRI amounts (25/175/400). |
| U10 | Royalty | Weekly amount, number of weeks, and whether "Table 5 / Table 10" means Magic Table or Circle. |
| U11 | Salary amounts | Resolved by E11: Diamond up to 10,000, Crown up to 25,000, no time limit, shared equally among the achievers of each rank. |
| U12 | Activation Fund | How the fund "activates new IDs" (whose ID, when, how much). |
| U13 | Value Back Bonus | Payment schedule (daily/weekly?) after the 10-day wait. |
| U14 | End state | What happens after Circle 15 / Table 15 complete. |
| U15 | DRI tiers | Are 25/175/400 cumulative milestones or separate payments for 1, 5 and 15 directs? (Totals sum to 600.) |

## 3. Conflicting calculations / poster errors (from PDF §9)

| # | Conflict | Status |
|---|----------|--------|
| X1 | Club Fund shown as 100%, but 5 + 50 + 20 + 20 = **95%**. 5% unallocated. | Pending client decision (P5) |
| X2 | Salary total shown as 10,750 USDT, but the parts are 7,500 and 10,000. | Resolved by E11: the new poster gives 10,000 + 25,000 = 35,000. |
| X3 | Magic Table posters show wrong numbers for Tables 7, 8, 13 (positions must be equal). | Use equal positions per C10 |
| X4 | 10 USDT recycle chart: Recycle 19 shown twice, Recycle 15 missing. | Use sequential numbering |
| X5 | Spelling: "Velue Back", "Roylty". | Use "Value Back", "Royalty" in UI |
| X6 | Poster says "No matrix, no auto pool", but the plan uses automatic placement. | Noted; does not affect simulation |
| X7 | §8 example counts the Circle 1 2nd-position refund (5) as income in the 55 total. | Display as "returned amount" separately; confirm |

## 4. Pending decisions (needed before Day 2 modules)

| # | Decision | Blocks |
|---|----------|--------|
| P1 | Placement algorithm for the simulation (U6, U7). | Circle & Magic Table simulation |
| P2 | Meaning of Sponsor N / Downline N and R6–R21 order (U4, U5). | Recycle simulation |
| P3 | ~~Recycle rules for circles 2–15~~ — **decided** (client answer Q1). Circle 15: answered 2026-12-04 (Q12). | — |
| P4 | Club Fund distribution rules (U9, U15, U13). | Demo fund calculation |
| P5 | Where the missing 5% of the Club Fund goes (X1). | Demo fund calculation |
| P6 | Royalty and Salary amounts / schedules (U10, U11, X2). | Bonus calculation display |

Until decided, simulation modules will only show values stated in §1 and label anything else **"Rule pending"**.

---

## Module log

| Module | Status | Notes |
|--------|--------|-------|
| 0. Setup | Done | Laravel 12, MySQL `magicor_demo`, Blade, Tailwind, plain JS, Breeze auth. |
| 1. Roles, access & dashboards | Done | Super Admin / Normal User, active status, admin user management, sidebar layout. No PDF business rules used. |
| 23. Circle income rules, withdrawal, Activation Fund, username login (2026-12-05) | Done, demo credits only | Decisions E1–E9 above. `CircleEligibilityService` (N directs, hold, release once, 50/50, Circle 15 rule), `CircleIncomeReportService`, `WithdrawalService` (5% / 10% / 85% with BCMath), `MemberJoinService::activateFor`. Tables `circle_referral_eligibilities`, `circle_held_incomes`, `withdrawals`, column `users.username`. Pages: member Withdraw, Activation Fund, dashboard Main Wallet / Activation Fund / Club Fund / Circle Eligibility; admin Circle Eligibility and Activation Fund with filters. Placement and recycle rules unchanged. 258 tests pass. |
| 22. Club Fund complete (2026-12-04) | Done, demo credits only | `ClubFundService`: the five shares together (paid, kept, last run), "Distribute everything due" on `/admin/funds/club`, all four member incomes on `/funds/club`. One "Club Fund" group in the menu. 246 tests pass. Left open by the client: PBR-11, PBR-15. |
| 21. Company share and royalty goal (2026-12-04) | Done, demo credits only | 5% of new Club Fund money moves to the Company Account every night: `CompanyShareService`, `company_share_runs`, command `company-share:move`, button on `/admin/company`. Royalty: entering Circle 5 or 10 is enough. 241 tests pass. |
| 20. Salary (2026-12-04) | Done, demo credits only | Tables `salary_qualifications`, `salary_runs`, `salary_payouts`. `SalaryService`, command `salary:distribute`, scheduled on the 1st at 00:20 India time. Admin `/admin/salary`, member `/salary`. Shared with Royalty: `GoalDistribution`, `GoalIncomeController`. All six incomes exist now. 238 tests pass. |
| 19. Royalty (2026-12-04) | Done, demo credits only | Tables `royalty_runs`, `royalty_payouts`. `RoyaltyService`, command `royalty:distribute`, scheduled Mondays at 00:15 India time. Admin `/admin/royalty`, member `/royalty`. 232 tests pass. |
| 18. Value Back Bonus (2026-12-04) | Done, demo credits only | Tables `value_back_bonus_runs`, `_payouts`. `ValueBackBonusService`, command `value-back:distribute`, scheduled daily at 00:10 India time. Admin `/admin/value-back`, member `/value-back`. Shared part of both incomes: `ClubFundDistribution`. 225 tests pass. |
| 17. Direct Referral Incentive (2026-12-04) | Done, demo credits only | Tables `direct_referral_incentive_settings`, `_runs`, `_payouts`, `_progress`. `DirectReferralIncentiveService`, command `referral-incentive:distribute`, scheduled daily at 00:05 India time. Admin `/admin/referral-incentive` (runs, report, settings, manual run), member `/referral-incentive`. One transaction per run, BCMath, no double payment (unique keys, checked with four runs at once). 217 tests pass. |
| 16. User management (2026-12-03) | Done | Users table with View (opens the member's dashboard, read only) and Delete (inactive users only); all columns on phones by sideways scrolling. Delete sets `users.deleted_at`: hidden and locked out, history stays. 200 tests pass. |
| 15. Separate background and card colours (2026-12-03) | Done | Since 2026-12-04 all signed-in pages, admin and members, use the client's red logo: crimson to violet background, dark maroon cards, gold ring (`resources/css/logo-theme.css`, body class `logo-theme`). CSS, Tailwind palette and classes only. |
| 14. Circle master: placement events and reports (2026-12-03) | Done; PBR-08 answered 2026-12-04 | `circle_placement_events` (one row per ID sent to another board), `CircleRecycleRuleService` (renamed from the rule resolver), `CirclePlacementReportService`. Admin: `/admin/reports` (overview, placement audit, waiting, upgrades), read-only member dashboard, search by user ID. Member: `/placements`, `/upgrades`, one recycle at a time on the circle page. Repaired: `circle_memberships.started_at` changed on every update. Data: 35 users removed, the joins of the 24 kept members replayed in their original order and time; backup `magicor_demo_before_member_cleanup.sql`. Seeding creates only the admin and the root (`MAGICOR_DEMO_USER_COUNT=0`). 197 tests pass. |
| 13. Phone layout (2026-12-03) | Done; two buttons wait | Below 768px: `x-mobile-header`, `x-bottom-nav`; the dashboard uses the same cards on phones and desktop (`x-welcome-card`, `x-wallet-card`, `x-referral-card`, compact `x-stat-card`, `x-dash-card`); two circles or tables per row (`x-orb-card`, tap for details). The wallet card shows the client's animation (`public/images/magicor-wallet.webp`, made from their GIF). The admin has the same phone header, tab bar and dashboard cards since 2026-12-03. Views, CSS and JavaScript only. "Deposit" and "Withdraw" only show "Not available yet": no such action exists. No Connect Wallet button: MetaMask was removed in item 10. |
| 12. Moving wand background (2026-12-03) | Done | `x-magic-background` once in `layouts/app.blade.php`, so on every signed-in page: gold wand (`public/images/magicor-wand.svg`, drawn for this project), gold and violet dust on one canvas. `resources/css/magic-background.css`, `resources/js/magic-background.js`. Still with reduced motion, stops in hidden tabs. |
| 11. Magical dark UI (2026-12-03) | Done | Navy, purple and gold theme on every page, round circle boards (`x-circle-orb`), new dashboard and home page. Opening animation: `resources/js/intro.js` (GSAP) and `wand.js` (Three.js, loaded only while it plays), once per browser session, with Skip and Replay; off for reduced motion, an SVG version without a graphics chip. Views and read-only dashboard data only; no rule or database change. |
| 10. Email login and demo activation (2026-12-03) | Done | MetaMask login removed. Register with name, email, password and referral code; log in with email and password. New accounts are Pending Activation and start with 5 demo credits (`MAGICOR_DEMO_START_CREDITS`); activation takes them from the demo balance and enters Circle 1 once. `users.activation_status`, `users.activated_at`. Former wallet members got a login with `php artisan magicor:give-email-logins`. `users.wallet_address` and `wallet_nonces` stay in the database, unused. An inactive sponsor or downline is skipped for the next active one on the line. 188 tests pass. |
| 9. Sponsor and Downline line (2026-12-02) | Done | Client picture: Downline N now follows the member's own first line, not the worldwide join order (replaces F5). Line shown on the Referrals screens. Placements made before this change stay as they were. |
| 8. Circle 1 recycles and Fund Flow (2026-12-02) | Done | Rules in `config/magicor_recycle.php`; `waiting_placements` and `circle_positions.from_position_id`; `RecycleOverviewService`, `FundFlowService` (read only). Member: `/recycles`, `/funds`, `/funds/club`. Admin: `/admin/funds`, `/admin/funds/club`, CSV export, and the same three screens per user. Blade only, no API (client 2026-12-02). Demo to Recycle 24 in its own database: `php artisan magicor:recycle-demo --serve`. 183 tests pass. |
| 7. Magic Tables and logo theme (2026-12-02) | Done; order to confirm (PBR-15) | Tables `magic_tables`, `magic_table_positions`; `MagicTableService`; member and admin screens; `php artisan magicor:start-magic-tables` opened the 9 tables that were due. Theme: purple and gold from the client's logo (`brand` and `gold` in `tailwind.config.js`), which replaces the earlier blue and white. 173 tests pass. |
| 6. Poster rules applied (2026-12-02) | Done | From `MAGICOR (5 USDT) COMING SOON.pdf`: recycles 6–21 position 2 (p.10), Downline N = Nth person who joined after the member (p.7–11), no spillover. From the client's brief §4: an upgrade places the ID on the direct sponsor's board of the new circle. Two waiting upgrades released with `php artisan magicor:release-upgrades` (the one-time backfill command was removed). Checked with 600 random joins: the ledger balances. 167 tests pass. Sections 1–4 above are older; `PENDING_BUSINESS_RULES.md` is the current list. |
| 5. 5 USDT circle demo with ledger (2026-12-02) | Done except open rules | Join button, root board, Company Account, Demo Wallet. Tables `demo_accounts`, `demo_ledger_entries` (append-only; balances are summed, never stored). `CircleDistributionService` records where each amount goes; unconfirmed rules go to the "Rule pending" account. Check: the circulation account is zero after every join. Older demo activity was recorded once with a backfill command. 165 tests pass. |
| 4. Referral hierarchy, circle services & screens (2026-12-02) | Done except open rules | Open questions are now kept in `docs/PENDING_BUSINESS_RULES.md` (PBR-01 to PBR-10). Services: `RootUserService`, `ReferralService`, `CircleBoardService`, `CircleRecycleService`, `CircleUpgradeService`, `CircleHistoryService` (split out of `CircleSimulationService`; rules unchanged). Screens: circle details, recycle history, activity, referral tree (member + admin). Fixed: simultaneous joins deadlocked on MySQL; joins now queue behind one lock, proven with 8 parallel processes. 153 tests pass. |
| 3. Wallet login, root member, mandatory referral (2026-12-02) | Done | **Q14 answered: nobody registers without a valid code; only the root member has no sponsor.** MetaMask sign-in (EIP-4361, BSC Testnet only, no transaction), `RootUserSeeder`, permanent sponsor links, member dashboard. Email login moved to `/admin/login` (admin + older demo accounts). **Registration no longer joins circles** (phase brief: no placement); `MemberJoinService` stays for a later step. Open: when a registered member enters Circle 1 (Q15); whether the older demo accounts without a sponsor should be linked to the root (Q16). 141 tests pass. |
| 2.2 Referral join & automatic placement | Done | Referral code at registration (`?ref=` links; required except first member, setting for Q14), sponsor link, global join order, automatic placement engine (`CirclePlacementService`), platform account credits when no sponsor, admin view-only, position source shown. 117 tests pass. Pending: Downline N (Q4), sponsor's Circle N+1 board on upgrade (Q6), inactive sponsor (Q13), code optional? (Q14). Q8 resolved by the platform-account answer. |
| 2.1a Circle module audit (2026-12-01) | Done | 104 tests pass (17 new audit tests). Fixed: B1 event text over 255 chars rejected by MySQL (Sponsor 2 message), B2 inactive member accepted as seat filler, B3 duplicate-click error page. Verified on MySQL with a rolled-back run (Circle 1 → R22, Circle 2 → Circle 3). |
| 2.1 Circle Management & Positions | Done | Livewire. Tables `circles`, `circle_memberships`, `circle_positions`, `circle_events`. Rules in `App\Services\Circle\CircleRecycleRuleService` (each with a source ref). Rule Pending: Circle 1 R6–R21 position 2 (R4); Circles 2–15 position 2 (U2) and all recycles (R5); sponsor/downline seat placement (U4, U6). Seats are filled by explicit admin simulation steps because the placement rule is pending. |
