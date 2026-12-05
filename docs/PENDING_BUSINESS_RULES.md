# Pending business rules

Nothing below is guessed in the code. Until a rule is answered, the app records "Placement pending" or "Rule pending",
gives the amount to nobody (it waits in the "Rule pending" demo account) and moves no ID.

Sources: **Report** = Simple Report, **Flow** = Flowcharts, **Brief** = your logic brief of 2026-12-01,
**Poster** = MAGICOR (5 USDT) COMING SOON.pdf (received 2026-12-02; page numbers of that PDF).

## Answered

| # | Answer | Source |
|---|--------|--------|
| PBR-01 | A member enters Circle 1 with the button "5 USDT – JOIN CIRCLE (DEMO)". | Client 2026-12-02 |
| PBR-02 | The root has its own circle board. | Client 2026-12-02 |
| PBR-03 | Recycles 6 to 21, position 2: Sponsor 3, Downline 3, Sponsor 4, Downline 4 … Sponsor 10, Downline 10. | Poster p.10 |
| PBR-04 | Downline 1 = the first member directly under me, Downline 2 = the next member below Downline 1, and so on to 10. This overrides the worldwide single leg of Flow p.2 and Poster p.7, 9, 11. | Client picture 2026-12-02 |
| PBR-05 | No spillover. Every placement names one person's three positions, and the posters say "no matrix, no auto pool". | Poster p.4–12, 26 |
| PBR-06 (main part) | When a circle starts by upgrade, the ID enters the direct sponsor's board of that circle. The posters only say the circle starts. Your brief gives the placement, and without it no Circle 2 position could ever fill. | Brief §4, Poster p.5 |
| PBR-09 | Circle 2 uses the Circle 1 rules with 10 USDT. Circles 3 to 15 follow your written answer Q1. | Poster p.13–21, Client Q1 |
| PBR-13 | Sponsor 1 = my direct sponsor, Sponsor 2 = my sponsor's sponsor (2nd upline). This overrides poster p.6. | Client 2026-12-02, client picture 2026-12-02 |
| PBR-12 | Downline N has not joined yet: the ID and its amount wait, and are placed when that person joins, oldest first. Circle 1 only. | Client recycle brief 2026-12-02 §2 |
| PBR-14 | Recycles 6 to 21 follow the clean 5 USDT order: Sponsor 3, Downline 3 … Sponsor 10, Downline 10. | Client recycle brief 2026-12-02 §1 |
| PBR-17 | A refers B and B refers C: Downline 1 of A is B, Downline 2 of A is C. | Client 2026-12-02 |
| No Sponsor N | The amount goes to the Company Account. Confirmed again; it does not wait. | Client 2026-12-02 |
| PBR-06 (sponsor) | My sponsor has not reached that circle: my ID goes to the next sponsor up who has. If nobody has, the amount goes to the Company Account. | Client 2026-12-03 |
| PBR-07 | Sponsor N or Downline N is inactive: the ID goes to the next active one, further up or further down the same line. No active sponsor: Company Account. No active downline: the ID waits. | Client 2026-12-03 |
| PBR-18 | When position 2 or 3 sends an ID on, it is the circle owner's ID ("आपका प्लेसमेंट"), not the ID that filled the position. The amount goes to the same place either way. | Poster p.4–12, client 2026-12-03: "keep it as in the PDF" |
| PBR-10 | The older demo accounts were removed. Kept: Super Admin, the root and the 23 members from Ravi to Nimi Patel. | Client 2026-12-03 |
| PBR-06 (downline) | Downline N has not reached that circle: the ID goes to the next one down the same line who has. If nobody has, it waits until one of them reaches it. | Client 2026-12-03 |
| PBR-08 | Circle 15, Recycle 1, positions 1 and 2: both amounts are the circle owner's income. Automatic upgrades end with Circle 15; its recycles go on. | Client 2026-12-04 |

## Please decide

### PBR-11 My sponsor has registered but has not joined Circle 1
- **Module:** `MemberJoinService::joinObstacle`
- **Options:** (a) I wait until my sponsor joins (the app does this now); (b) the next sponsor up who has a board; (c) Company Account.

## Needed for the next modules

### PBR-15 Magic Tables (built; please confirm the order)
- **Confirmed (Flow p.3, Poster p.24–25):** 15 global tables. Position 1 goes to the Club Fund, position 2 to the Activation Fund, position 3 is the owner's income, then the table closes. Circle N's first position starts Table N.
- **Built as first come, first served:** your brief §11 says "global automatic placement sequence". When my table opens, my ID takes the next seat of the oldest open table of that level, and my own table goes to the end of the line.
- **Unclear:**
  - Is that order right?
  - The very first ID of each level finds no open table. Its amount waits in "Rule pending". Company Account instead?
  - What does the Activation Fund pay for, and when? For now it only collects.
  - Does an inactive owner still receive position 3? For now the status is not checked.

### PBR-16 Club Fund
- **Confirmed (Poster p.29–33):** Value Back 5%. Direct Referral 10% + 20% + 20% for 1, 5 and 15 directs, up to 25 + 175 + 400. Royalty 10% + 10%, weekly, for reaching **Circle** 5 and **Circle** 10, up to 2,500 and 5,000. Salary 10% + 10%, monthly. Each share is divided equally among those who qualify.
- **Answered (client 2026-12-03):** the posters' shares add up to 95%; the other 5% goes to the Company Account, moved every night at 00:25 India time (client 2026-12-04).
- **Direct Referral Incentive answered and built (client 2026-12-04):** only new Club Fund money is shared, each amount once; what a tier cannot pay goes to the same tier's next pool; a tier once reached is kept; an inactive or deleted member is not paid; the root takes part, the admin does not; maximums are for life; a day is a day in India, shared at 00:05.
- **Value Back Bonus built (Poster p.32, asked for 2026-12-04):** 5%, equal shares, 10 full days after activation, at most 10 for life. Not in the poster, taken over from the Direct Referral Incentive, please confirm: shared every day; what is not paid goes to the next run. The minimum withdrawal of 5 USDT is not built, because the demo has no withdrawals.
- **Royalty answered and built (client 2026-12-04):** the goal is **entering Circle** 5 or 10, as on the poster; the positions may still be empty (answer "1 a", which replaces the earlier choice of the table). A week is Monday to Sunday in India, shared on Monday at 00:15. 10% + 10%, at most 2,500 + 5,000 for life; what is not paid goes to the same royalty's next pool.
- **Salary built (Poster p.33, 2026-12-04).** 10% + 10%; 15 active directs of whom 5 have 15 each, and 25 of whom 15 have 15 each. Shared on the 1st at 00:20 India time for the calendar month before. Not confirmed yet, taken over from the Direct Referral Incentive: once reached it is kept; what is not paid goes to the same salary's next pool.
- **Salary maximum answered (client 2026-12-04):** 7,500 for Salary 1 and 10,000 for Salary 2, 17,500 together. The poster's total of 10,750 is not used.
