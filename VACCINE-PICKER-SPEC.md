# Booking form: vaccine search, typed vaccines, card photo (spec v1)

Status: **approved mock, spec v1 locked 2026-12-24. Built 2026-12-24, local only (not committed or deployed).** Build only what this spec and the mock show.
Mock: https://claude.ai/artifact/XVfeW4xu3uuTz44t5QsDES (mobile-first version, approved 2026-12-24).
Mock file: `scratchpad/booking-search-mock.html` (sample data only).

## 1. Goal

Make the vaccine part of `/book-child-vaccination/`, `/book-adult-vaccination/` and `/book-travel-vaccination/` work for phones (about 80% of clients) and for parents who don't know the official vaccine name.

- One search box finds any vaccine by brand, generic name, short form, EPI card name or a close misspelling.
- Each result lists every brand in stock with its price. The parent picks one brand.
- The parent can add more vaccines, type a vaccine that isn't listed, or tick "Not sure" and upload the old vaccine card.
- Patient type and patient name are required.

## 2. What changes on the page

Template: `templates/template-vaccination-booking.php`. Everything else on the form (city, visit type, address, notes) stays as it is. Time slot and preferred appointment date removed from child, adult and travel (form + emails) on owner request 2026-12-24; handlers still accept them empty (columns are NULL-able). Travel date also removed 2026-12-24. Father / husband name is required on all three types (browser + server, shown in staff emails) on owner request 2026-12-25; on the child form the "Parent Name" field is now "Father's Name" (still saved in `parent_name`).

### 2.1 Patient type (required)

- A row of 3 buttons, **Child / Adult / Travel**, at the top of the form.
- The button for the page's own type is chosen when the page opens: the page slug picks it through `$slug_to_category`.
- **Changed in build (2026-12-24):** switching type **opens that type's own page** (`/book-{type}-vaccination/`) and carries over name, phone, email, chosen vaccines, "Not sure" and card photos (sessionStorage, one use). Reason: the three forms share field names (phone, city, date, address) and the site-wide Home Service script scans the whole form, so one page with three hidden field sets risked breaking the live address and date behaviour. The parent sees the same result plus one page load.
- Name label follows the type: "Child's Name", "Patient's Full Name", "Traveller's Full Name (as per passport/NIC)". Required, as it already is.
- Also fixed in build: adult/travel "Preferred Appointment Date" and "Travel Date" used the birth-date picker, which can't pick future days. They now use the browser's own date picker with today as the minimum.

### 2.2 Vaccine search (replaces the full vaccine list)

- **Data:** the page embeds one JSON catalogue of every published vaccine across all categories:
  `[{id, name, cats:["child",...], aliases:[{text, kind}], brands:[{id, name, maker, price}]}]`
  - `brands`: only brands where `availability` is in stock, which is the same rule as `vaccinepk_render_vaccine_picker` today.
  - `aliases`: from `vaccinepk_alias_rows()`, which is cached for 12 h and already cleared on each alias save.
  - Cache the built catalogue in a transient for 12 h. Clear it on save of any vaccine, brand or alias.
- **Search runs in the browser** with no request per keystroke, so it stays instant on slow mobile data. Matching follows the mock:
  1. exact match on name, alias or brand;
  2. starts-with match;
  3. contains match (3 or more characters);
  4. one-letter misspelling (5 or more characters; at 4, "hexa" matched "Hep A" in testing).

  Letters are compared after `vaccinepk_alias_key` normalising (lowercase, letters and digits only). Show at most 6 vaccines. Vaccines outside the chosen patient type still show, ranked lower, with "usually for adult, travel".
  - Trade-off accepted: these match rules are written once in PHP (site search) and once in JS (form). Both read the same alias rows, so new aliases work in both.
- Each result shows the vaccine name and, when the match wasn't the name itself, a tag saying why (for example "Also called: penta", "Brand: Hexaxim", "Close spelling: varicela"). Under it is one full-width row per brand with maker and price.
- A vaccine with no brand in stock shows one row: "Request this vaccine. No brand in stock, we'll call with the price." This is the same meaning as today's "Request this vaccine" box.
- The last row is always "+ Add '…' as typed. We'll confirm it by phone".
- **Phones (≤700px):** tapping the search box opens it full screen, with "← Back" and the heading "Find a vaccine". The page behind doesn't scroll. Picking a row closes it.
- The mock's "Try: penta, 6 in 1…" row is for the demo only. **Do not build it.**

### 2.3 Chosen vaccines

- A numbered list. Each item shows the vaccine name and a brand dropdown (all brands in stock), or "Requested…" or "typed in". Each item has a Remove button.
- Adding the same vaccine again changes the brand on the existing item. It doesn't add a second one.
- While the list has items, the search box hides and "+ Add another vaccine" shows. That button opens the search again (full screen on phones).

### 2.4 Not sure + card photo

- Checkbox: "Not sure which vaccines are due? Tick this and upload the old card below. We'll tell you what's due."
- Rule: **at least one vaccine, OR "Not sure" ticked with at least one card photo.** The server enforces this too.
- Card photo section, optional unless "Not sure" is ticked, with two big buttons:
  - **Take photo**: `<input type=file accept="image/*" capture="environment">`
  - **From gallery**: `accept="image/jpeg,image/png,image/webp" multiple`
- Up to 3 photos, with a preview and a remove button on each.
- **Shrink in the browser before upload:** draw on a canvas with the long side at 1600px and save as JPEG quality 0.8 (about 300 KB). If the browser can't (old WebView), send the original if it's under 5 MB, else show "Photo too large".

### 2.5 Bottom bar

- Sticky at the bottom of the form on every screen size. It shows "N vaccines · M to confirm" and an estimated total "Rs X" ("+" when some are to confirm), plus the **Book now** button.
- The total is only a guide: the sum of chosen brand prices, without the home-visit fee. The server never stores this number.
- On this template only, hide the floating WhatsApp button (`.floating-whatsapp`, `footer.php`) and the back-to-top button below 700px. Both sit where the bar goes.

### 2.6 Phone details

- Inputs are 16px or larger (stops iOS zooming in). Tap targets are 44px or larger.
- Phone field: `inputmode="tel" autocomplete="tel"`. Name field: `autocomplete="name"`.
- On a failed submit, scroll to the first missing field and show the message under it, as the mock does.

## 3. What is sent

The form posts `multipart/form-data` (it already did, through FormData), so the photos go with it.

| Field | Value |
|---|---|
| `vac[]` | one per chosen item: `v:{vaccine_id}:b:{brand_id}`, `v:{vaccine_id}:req` (no brand in stock) or `t:{typed text}` |
| `not_sure` | `1` when ticked |
| `card[]` | 0–3 image files |

The old `{field}[]` + `{field}_other_text` fields go away. `vaccinepk_booking_selected_vaccines_text()` is replaced by `vaccinepk_booking_vaccines_from_post()`, which:

- rebuilds each item from the IDs on the server. It **never trusts names or prices from the browser**. An unknown ID, or a brand not belonging to that vaccine, is dropped.
- writes the same text format the bookings and emails use today, `Vaccine - Brand`, joined by `, `. A requested item becomes `Vaccine - requested` and a typed one becomes `Typed: xyz` (max 100 chars each, max 10 items).
- adds `Not sure - check card` when `not_sure=1`.
- logs each typed text to `wp_search_misses` through `vaccinepk_log_search_miss()`, so missing aliases show up in the admin Search page.

All three handlers (`vaccinepk_submit_child_booking_ajax`, `_adult_`, `_travel_`) use it.

## 4. Card photos on the server

- **Storage:** `wp-content/uploads/vaccine-cards/YYYY/MM/` with a random 32-character file name (`wp_generate_password(32,false)` + extension). Never use the parent's file name.
- The folder gets an `.htaccess` with `Require all denied` plus an empty `index.php`. **After deploy, check that a card URL returns 403 from outside.** If the host ignores `.htaccess`, stop and move storage outside `public_html`.
- **Checks:** max 3 files, max 5 MB each. The real type must be JPEG, PNG or WebP, checked with `wp_check_filetype_and_ext` + `getimagesize`. The upload is rejected with a clear message otherwise.
- **Table** (new, lowercase name):

```sql
CREATE TABLE IF NOT EXISTS `wp_booking_cards` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_type` ENUM('child','adult','travel') NOT NULL,
  `booking_id`   BIGINT UNSIGNED NOT NULL,
  `file_path`    VARCHAR(255) NOT NULL,
  `file_size`    INT UNSIGNED NOT NULL,
  `created_at`   DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `booking` (`booking_type`, `booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

  File: `sql/2026-12-24-booking-cards.sql`. No change to the three booking tables. If the table is missing, the form still books, without photos, and doesn't fail.
- **Viewing:** an `admin_post_vaccinepk_card` handler streams one photo for users with `manage_options`. It never links straight to the file.
- **Emails:** the admin and city-staff emails get "Card photos: N" with a link to the viewer for each photo, **and the photos attached** (staff are not WP users). The parent's email says "Card photos received: N" with no attachments.
- Order: insert the booking row first, then save files and card rows. If a file fails to save, the booking stays and the email says "1 photo failed to upload".

## 5. Not in this version

- Quick buttons for common vaccines under the search box (suggested, not approved).
- Shortening the rest of the form (visit, date, time slot).
- Per-city prices or stock.
- Showing card photos in the VacDoc or admin apps.
- Flu booking form (`submit_flu_booking`) is unchanged.

## 6. Rollout

1. ~~Run `sql/2026-12-24-booking-cards.sql`~~ **Done 2026-12-24** by Claude via WP-CLI (owner OK'd). `wp_booking_cards` exists, 0 rows.
2. Deploy theme (`functions.php`, `templates/template-vaccination-booking.php`, `inc/` if split out).
3. Check from outside: a direct card file URL returns 403.
4. Test on a real Android phone over mobile data:
   - each of the three pages;
   - a search by alias, brand, misspelling and typed text;
   - "Not sure" + camera photo;
   - two vaccines + gallery photos;
   - switching patient type mid-form.

   Confirm the booking row, the card rows and the admin, staff and parent emails. Delete the test bookings afterwards.

## 7. Open questions

None. Decided 2026-12-24: card photos **are attached** to the admin and city-staff emails (owner approved).
