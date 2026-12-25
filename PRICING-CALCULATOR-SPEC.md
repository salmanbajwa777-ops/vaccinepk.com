# Pricing calculator on /pricing (spec v1)

Status: **LOCKED v1, owner approved the mock 2026-12-25. Built and deployed 2026-12-25.** (https://claude.ai/artifact/W6mepTXZJLTh5RoKeGWmQv).
Mock file: `scratchpad/pricing-calculator-mock.html`.

## 1. Goal

A parent on a phone gets a correct total for the whole family in under a minute, then books. Prices come from the same brand records as the booking form, so there is no second price list.

## 2. Owner decisions (2026-12-25)

| Topic | Decision |
|---|---|
| Visit fee, not travel | 1 person Rs 1,800; 2-4 Rs 2,000; 5-6 Rs 3,000 (same as vaccine.pk) |
| 7 or more people | No fee shown: "we'll confirm by phone" |
| Travel fee | **Per traveller**. Varies, about Rs 2,500 on average. Shown as "about", confirmed by phone |
| Age suggestions | Same as vaccine.pk for now |

Also decided:
- In a mixed group both fees apply: travellers pay the travel fee, everyone else is counted in the visit fee bands.

## 3. The calculator

Sits at the top of `/pricing`, above the existing price list.

### 3.1 People
- Starts with one person, no age chosen. "+ Add another person", up to 10. Remove on each (not on the last one left).
- No names asked. People are "Person 1", "Person 2".
- Age choices: Birth, 6 weeks, 10 weeks, 14 weeks, 9 months, Child over 1 year, Adult, Travel.
- vaccine.pk has one "After 1 year / adult" choice. It is split here so "Book now" knows which booking page to open.

### 3.2 Suggested vaccines
These are the vaccines vaccine.pk ticks by default:

| Age | Suggested |
|---|---|
| Birth | BCG, OPV, Hepatitis B |
| 6 weeks, 10 weeks | DTaP+IPV+Hib+HB (Hexaxim), Rotavirus (Rotarix), Pneumococcal (Prevenar 13) |
| 14 weeks | DTaP+IPV+Hib+HB (Hexaxim), Pneumococcal (Prevenar 13) |
| 9 months | Men-ACYW135 (Nimenrix), Typhoid (Typbar) |
| Child over 1 year, Adult, Travel | None. vaccine.pk pre-ticks Hepatitis A here; not copied, because it isn't a suggestion for every age |

- Stored in one PHP array: age => vaccine ID + preferred brand ID. If the preferred brand is out of stock, use the first brand in stock; if none, "to confirm".
- Text under the list: "Usual vaccines for this age. Remove any already given."
- Changing the age swaps the suggested vaccines and keeps the ones the parent added.

### 3.3 Adding vaccines
- Same search, catalogue and match rules as the booking form (`vaccinepk_finder_catalogue()`). The search code moves to one shared JS file used by both pages.
- Full screen on phones, a dialog on wider screens. Max 10 vaccines per person. Same vaccine again changes its brand.
- If a person has DTaP+IPV+Hib+HB together with DTwP+Hib+HB, Hepatitis B or IPV, show: "The 6-in-1 already covers this. You may be paying twice." It warns and doesn't block.

### 3.4 Total
- Vaccines (sum per person) + fee. Only people with at least one vaccine count towards the fee.
- A vaccine with no price is "to confirm" and the total gets a "+". It is never counted as Rs 0 silently.
- Travel fee shows as "about", so the total reads "about Rs X".
- With 7 or more people the fee line says "We'll confirm by phone" and the total gets a "+".
- Sticky bar at the bottom: people, vaccines, total, button.

### 3.5 Booking
- **One person:** "Book now" opens the booking page for that age with the vaccines filled in, through the existing `vpkBookCarry` sessionStorage hand-off. Birth to Child over 1 year = child page; Adult = adult page; Travel = travel page.
- **Two or more:** "Book on WhatsApp" opens an itemised message, because the booking form takes one patient.
- The booking form's own bar shows vaccines only. Add "+ visit fee Rs 1,800" (travel: "+ about Rs 2,500") so the total doesn't appear to drop.

- **Added in build:** booking asks for the age of anyone who has vaccines but no age, because the age decides the fee and the booking page.

## 4. Fees in one place

`inc/visit-fee.php`: `vaccinepk_visit_fees()` returns the 4 numbers above from a WP option, with these as defaults. Edited at wp-admin > Settings > Visit fees (admins only). Used by the calculator, the booking bar and the MMR page (replaces the two hard-coded 1800s).

## 5. Price list below

- Cards, tabs and pop-up stay. The "Add to quote" checkbox becomes "Add to calculator" and adds to the person last edited.
- The old quote bar goes.
- Brands not in the booking catalogue (no linked vaccine) get no "Add" button.

## 6. Data to fix in wp-admin (owner)

- **Birth has no prices:** BCG, OPV and Hepatitis B have no in-stock brand linked, so a birth quote is only the fee plus "3 to confirm". vaccine.pk uses BCG Rs 1,490, Hepatitis B Rs 267, OPV free.
- **Check stock:** Engerix-B (Paediatric), Fluarix, Vaxigrip, Priorix, Synflorix and RotaTeq show "Available" but aren't bookable.

## 7. Not in this version

Per-city fees, discounts, saving or emailing quotes, multi-patient booking form, 6-month and 9-month MR/MMR suggestions, any change to vaccine.pk.

## 8. Rollout

1. Mock approved, this spec locked.
2. Build, lint on PHP 8.3, test at 390px and 1280px against server-rendered HTML.
3. Check: each age, each fee band (1, 2, 4, 5, 6, 7), travel, mixed group, no-price vaccine, hand-off to all 3 booking pages, WhatsApp text, MMR page still Rs 5,797.
4. Push to `main` when the owner says so. No SQL.
