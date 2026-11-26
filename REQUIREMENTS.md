# Hide Tracker — Requirements

Web app for a husband-and-wife hide tanning and skull cleaning shop to track hunters' items from drop-off to pickup.

## Users
- Two people, one shared login. No customer portal (for now).
- ~200 items per year or fewer; previously tracked on paper.
- Used on phones in the shop (mobile first, installable PWA). Internet is reliable — no offline mode.

## Data
- **Hunter (customer):** name, phone, email, address, notes.
- **Batch:** one drop-off/order from a hunter. Received date, estimated completion date, notes, payments (deposit + later payments), agreement (future).
- **Item:** one hide or skull, identified by a **pre-printed numbered seal tag** (8-digit, e.g. `00017522`, 1D barcode — exact symbology TBD).
  Type (hide/skull), species, service, game tag / license #, price, est. completion date, photos (drop-off and finished), notes, status + full history.
- Money tracked per batch: total of item prices − payments = balance.

## Statuses (editable in Settings)
- **Hides:** Received → Fleshing → Tanning → Drying/Finishing → Ready for pickup → Picked up
- **Skulls:** Received → Cleaning → Degreasing → Whitening → Ready for pickup → Picked up
- **Sent out** (to another tannery/taxidermist) is a side flag on any item, with return.
- Each status has a stage: *in the shop*, *ready for pickup*, or *picked up*.

## Workflows
1. **Intake:** pick/add hunter → add items (scan tag, type, species, service, game tag, price, photos) → batch dates + deposit.
   Next sequential tag number is suggested.
2. **Scan to update:** scan (camera or typed) → item page → tap next status. Unknown tag → start intake with it.
3. **Board:** active items grouped by status; filter hides/skulls, overdue, sent out; search.
4. **Ready:** batches with items ready, balance due, call/text buttons (pre-filled text), mark picked up.
5. **Hunters:** search, contact info, batch history.

## Notifications
Manual — tap-to-call / tap-to-text from the app. No automated SMS/email.

## Future
- Agreements for hunters to sign (method undecided; likely PDF + finger signature on device). `batches.agreement_path` reserved.
- Printing barcode labels.
- Price list by species/service.

## Stack
Laravel 13 + Livewire 4 + Tailwind 4, MySQL, DreamHost shared hosting (PHP 8.4), PWA. Camera scanning via `barcode-detector` / zxing-wasm (self-hosted .wasm).
