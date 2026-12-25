# Vaccine check at /vaccine-check (spec v1.1)

Status: **LOCKED v1.1. Mock approved 2026-12-25; the same day the owner decided the app's own vaccine rules apply (section 5.2).** All rules approved by the owner, including the six in section 5.3. Built and tested in a desktop browser 2026-12-25; not live.
Mock: https://claude.ai/artifact/MUtb9N4nkvr8NixZUnCutZ
Date engine: `assets/js/vaccine-check-engine.js`. Test: `node scratchpad/vaccine-check-engine.test.js` (all example children pass).

## 1. Goal

A parent enters a date of birth, answers a few questions from the vaccine card, and sees what is overdue, due now and coming up. Then they book. It replaces the idea behind vaccine.pk/create, where the parent has to decide what is due themselves.

## 2. Decisions

| Topic | Decision |
|---|---|
| Ages and gaps | Minimum age, maximum age and minimum gap come from VacAdmin (owner, 2026-12-25) |
| When each dose is recommended | Doctor 1's schedule, only doses switched on |
| Ages covered | Birth up to the 10th birthday |
| Saving | Nothing saved. No name or phone asked. The WhatsApp message is the parent's record |
| Languages | English only in v1 |
| Special rules for some vaccines | Same as the app, e.g. one MenACWY dose from 1 year with Nimenrix (owner, 2026-12-25) |
| VacAdmin changes | Reach the website by themselves within 12 hours (section 6) |

## 3. Screens

1. **Child.** Date of birth, girl or boy (HPV is for girls, as in the app).
   - Dates on this page use our own full calendar, not the browser's (owner, 2026-12-25): year (12 at a time, Earlier/Later, back 95 years), month, then a month view with weekdays and previous/next arrows. Future dates can't be picked. Last-dose dates run from birth to today.
   - A child of 10 or over gets a message pointing to WhatsApp or an adult visit, and can't start the check.
2. **Doses so far.** One card per vaccine: 0, 1, 2… or Not sure. This replaces "Given / Missed / Due" for every dose, so about 11 questions for a 2-year-old instead of about 25.
   - Only vaccines possible at this age are shown. The highest number offered is the doses whose minimum age has passed.
   - Flu, Typhoid and Vitamin A repeat, so they ask "Had it in the last year / 3 years / 6 months?".
   - Date of the last dose is optional.
   - Chickenpox and Hepatitis A also have "Had chickenpox" / "Had hepatitis A" (added v1.1, app rule).
   - "Had all the EPI vaccines? Tap here" fills in the government doses with the usual EPI dates, shown as estimates the parent can change.
   - "Had none of the rest" fills the remaining cards with 0.
3. **Result.** Overdue, Due now, Coming up (next 12 months), Check the card (Not sure), Ask our doctor, Too old, Later.
   - Buttons: "Book these N vaccines" and "Send this result on WhatsApp".
   - Always shown: "Our doctor confirms every vaccine before it's given", and a note for children born early, with allergies, weak immunity or a past reaction.

## 4. Rules

For the next dose of each vaccine:

- **Earliest date** = the later of (birth + minimum age) and (last dose + minimum gap).
- **Due date** = the later of the earliest date and (birth + Doctor 1's age).
- **Coming up**: due date is after today. **Due now**: due date is today or up to 28 days ago. **Overdue**: more than 28 days ago.
- Flu, Typhoid and Vitamin A never show as overdue, only due.
- **Too old**: birth + maximum age has passed. Doses that can't fit before the maximum age are not offered.
- Later doses are worked out as if the due ones were given today.
- If a dose was given but its date isn't known, the gap can't be checked and later dates say "about".
- Ages are decoded exactly as `calculateDate()` in `ScheduleController.cs` does (406 = 6 months, 3001 = 1 year, 3101 = 1 year 2 weeks).
- No 4-day grace. The website gives the full gap.

## 5. Catch-up table

### 5.1 Live values from VacAdmin and Doctor 1's schedule, read 2026-12-25

"None" means VacAdmin has no maximum age, so nothing stops the dose being suggested at any age.

| Vaccine | Dose | Minimum age | Maximum age | Gap after last dose | Doctor 1 gives at |
|---|---|---|---|---|---|
| BCG | 1 | Birth | None | | Birth |
| OPV | 0 | Birth | None | | Birth |
| Hepatitis B | Birth | Birth | None | | Birth |
| 6-in-1 (OPV/IPV+HBV+DPT+Hib) | 1 | 6 weeks | None | | 6 weeks |
| | 2 | 10 weeks | None | 4 weeks | 14 weeks |
| | 3 | 14 weeks | None | 4 weeks | 18 weeks |
| | 4 | 1 year | None | 6 months | 18 months |
| DTaP | 5 | 5 years | None | **Blank** | 5 years |
| Pneumococcal | 1 | 6 weeks | None | | 10 weeks |
| | 2 | 10 weeks | None | 4 weeks | 14 weeks |
| | 3 | 14 weeks | None | 4 weeks | 18 weeks |
| | 4 | 1 year | None | 6 months | 13 months |
| Rotavirus | 1 | 6 weeks | **15 weeks 6 days** | | 6 weeks |
| | 2 | 10 weeks | **8 months** | 4 weeks | 10 weeks |
| Flu | Repeats | 6 months | None | 1 year | 6 months |
| Vitamin A | Repeats | 6 months | **5 years** | 6 months | 6 months |
| MR | 1 | 6 months | None | | 9 months |
| Typhoid | Repeats | 9 months | None | 3 years | 9 months |
| Meningococcal ACWY | 1 | 6 weeks | None | | 9 months |
| | 2 | 18 weeks | None | 3 months | 1 year |
| Chickenpox | 1 | 1 year | None | | 1 year |
| | 2 | 13 months | None | 1 month | 3 years |
| Cholera | 1 | 1 year | None | | 1 year |
| | 2 | 1 year 2 weeks | None | 2 weeks | 13 months |
| Hepatitis A | 1 | 1 year | None | | 13 months |
| | 2 | 18 months | None | 6 months | 19 months |
| MMR | 1 | 1 year | None | | 15 months |
| | 2 | 13 months | None | 4 weeks | 3 years |
| Tdap | 1 | 7 years | None | | 7 years (website: see 5.2) |
| HPV (girls) | 1 | 9 years | None | | 9 years |

Switched off for Doctor 1, so not suggested: MR 2, MMR 3 and 4, Chickenpox 3, Rotavirus 3, HPV 2 and 3, Men B, Men C, standalone IPV, Measles, PPSV/PCV, and others. Exception: Tdap 2 and 3, used only by rule C below.

### 5.2 Rules copied from the app (decided)

These are in the VaccineAPI code, not in VacAdmin's screens, so the website needs its own copy. If one changes in the API, change it here too.

| Vaccine | Rule | Where in the API |
|---|---|---|
| Meningococcal ACWY | First dose from 1 year with Nimenrix, or from 2 years with Menactra: 1 dose only. Younger: 2 doses. The website books Nimenrix, so never given + 1 year or over = 1 dose | `ScheduleController.Update`, MenACWY brand rule |
| Meningococcal ACWY, 1 dose already given | Given at 2 years or over: complete. Given before 1 year: dose 2 is due. In between, or date not known: "Check the card", because it depends on the brand | Same rule |
| Pneumococcal, never given | Under 6 months: 3 + booster. 6 to 11 months: 2 + booster. 12 to 23 months: 2 doses, 8 weeks apart. 2 years and over: 1 dose, no upper age | `InsertEpiClinicTopUps` |
| Pneumococcal, 3 EPI doses given | 1 booster | `InsertEpiClinicTopUps` |
| 6-in-1 and Tdap | 6-in-1 booster under 7 years. From 7 years, Tdap instead | `InsertEpiClinicTopUps` |
| Tdap date | **5 years after the last DTaP-type dose, and not before 7 years.** DTaP at 5 means Tdap at 10. If that last date isn't known, the usual age is used and the date says "about" | **Owner, 2026-12-25.** Different from the app, which plans Tdap at 7 |
| 6-in-1, 5-in-1 and DTaP | All count towards the same DTaP course | "Contains DTaP" tick in VacAdmin |
| Chickenpox, Hepatitis A | Had the disease: skip every dose | Disease entry in `ScheduleController` |
| Vitamin A | Never from 5 years | `ScheduleController`, dose 131 |
| HPV | Girls only | `ChildController`, registration |
| Any brand | Brand minimum age also applies: Nimenrix 6 weeks, Menactra 9 months, MR 6 months, Euvichol-Plus 1 year | Brand minimum age in VacAdmin |

Following the app also answers the earlier questions:
- Children over 5 with no pneumococcal: 1 dose.
- Late 6-in-1 doses: Hexaxim, which has no maximum age in VacAdmin.
- First-ever flu: 1 dose.
- DTaP 5 is still given when 6-in-1 dose 4 was late, after age 4 (owner's reply 2026-12-25, read as "yes, still needed"; to confirm).

### 5.3 Gaps: the app has no rule (owner approved all six, 2026-12-25)

| | Situation | The app alone would say | Website does | Answer |
|---|---|---|---|---|
| 1 | Pneumococcal: 1 or 2 doses given, child now over 1 year | All the remaining doses, more than a child who never started | One last dose, 8 weeks after the last. None if the last was after 2 years, or 2 were given and the last was after 14 months | Yes |
| 2 | 7 years or over, fewer than 3 DTaP-type doses ever | 1 Tdap | Tdap for each missing dose up to 3, 4 weeks apart | Yes |
| 3 | No MR by 1 year | MR overdue, and MMR at 15 months | Skip MR, MMR due now | Yes |
| 4 | No BCG by 1 year | BCG overdue at any age | "Ask our doctor" | Yes |
| 5 | Birth OPV or Hepatitis B missed, 6 weeks or over | Overdue at any age | Not mentioned, the 6-in-1 covers both | Yes |
| 6 | MR, MMR and Chickenpox close together | No check (VacAdmin marks them Live but nothing uses it) | Same day, or 28 days apart when the date is known | Yes |

DTaP 5 has no gap in VacAdmin, so dose 4 and dose 5 could fall on the same day. The website uses 6 months until a gap is set there. Setting it to 6 months in VacAdmin would fix the apps too.

### 5.4 Don't fix this by typing maximum ages into VacAdmin

`ScheduleController.cs` uses the same maximum age when a dose is given: PAs are blocked and doctors get a warning. Adding a maximum age there changes the apps for every doctor. The rules in 5.2 and 5.3 are copied into the website only. A maximum age already in VacAdmin always applies as well.

### 5.5 "All EPI vaccines done"

From `InsertEpiHistoryDoses()`: BCG, OPV 0 and Hepatitis B at birth; 6-in-1/Penta and Pneumococcal at 6, 10 and 14 weeks; Rotavirus at 6 and 10 weeks (born from 20 Nov 2017); MR at 9 months; Typhoid at 9 months (born from 1 Apr 2020). Only doses whose age has passed are filled in.

## 6. Getting the values

- WordPress reads `https://myapi.vaccinationcentre.com/api/DoctorSchedule/1` on the server every 12 hours (WP-Cron). When a value changes, it clears the page cache. It carries dose ages, gaps and on/off together. The parent's browser never calls the API.
- Keep only dose ID, minimum age, maximum age, gap, order, Doctor 1's age and on/off. That response also holds the doctor's email, phone and PMDC number, which must not reach the page.
- Doses are matched by ID, not name.
- If the API is down, or a dose we need is missing, off or has an unknown age code, keep the last good copy. After a day of failures, email the site admin, then weekly. If there is no copy, use `inc/vaccine-check-doses.json` (the table in 5.1).
- HPV or Tdap switched off is accepted: that vaccine drops off the page.
- A change in VacAdmin or Doctor 1's schedule changes the public website within 12 hours.

## 7. Booking

Uses the existing `vpkBookCarry` hand-off to `/book-child-vaccination/`.

| Vaccine | Website vaccine | Brand |
|---|---|---|
| 6-in-1 | 117 | 335 Hexaxim |
| Rotavirus | 57 | 165 Rotarix |
| Pneumococcal | 58 | 159 Prevenar 13 |
| Meningococcal ACWY | 121 | 271 Nimenrix |
| Typhoid | 55 | 169 Typbar |
| Chickenpox | 237 | 180 Vaxapox |
| Cholera | 296 | 273 Euvichol-Plus |
| Hepatitis A | 123 | 177 Havrix 720 |
| MMR | 238 | 151 MMR |
| Tdap | 298 | 272 Boostrix |
| Flu | 120 | 330 Anflu |
| BCG, OPV, Hepatitis B | 53, 56, 54 | None in stock: "we'll call with the price" |
| MR, HPV, Vitamin A, DTaP booster | Not on the website | Sent as typed text, confirmed by phone |

- If the brand is out of stock, use the first brand in stock, as the calculator does.
- The hand-off also needs to carry date of birth and gender. The booking page has to be changed to read them.
- Booking takes 10 vaccines. If more are due, send the 10 with the oldest due dates and say so.

### Booking emails (owner, 2026-12-25)

- Admin and city staff: full result plus the parent's answers. If the date of birth or gender on the booking form differs from the check, a red warning is added.
- Parent: overdue, due now, coming up and what the doctor will check. Left out if the date of birth or gender differs.
- A check without a booking sends nothing.
- The browser sends only codes, numbers and dates. The server checks them and writes the wording, so the form can't be used to email someone else's text. The result is not saved in the database.

## 8. Build

- New: `templates/template-vaccine-check.php`, `inc/vaccine-check.php` (values and refresh), `inc/vaccine-check-doses.json` (fallback values), `assets/js/vaccine-check-engine.js` (rules and dates), `assets/js/vaccine-check.js` (screens). PHP and plain JavaScript, no SQL.
- Changed: `functions.php` (loads the new file), booking template (date of birth, gender, check result), `inc/booking-vaccine-finder.php` (one line of text).
- Links from the home page, `/book-child-vaccination/` and `/mmr-vaccine/`.
- Text on the page must not say "as recommended by WHO": this schedule adds private vaccines beyond WHO's routine list.

## 9. Not in this version

Saved results or links, card photo on this page, PDF, reminders, adults, travel, children over 10, planning vaccines across visits, Urdu, any change to vaccine.pk or the apps.

## 10. Rollout

1. Mock approved and spec locked 2026-12-25. Rules approved 2026-12-25.
2. Build, turn the test children into the release test and add any the doctor asks for.
3. Compare 5 real schedules in the app with the website's result.
4. Deploy hidden from Google and without links (`VACCINEPK_CHECK_HIDDEN` in `inc/vaccine-check.php`), test on a phone, then set it to false and add the links.
