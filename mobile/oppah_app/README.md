# Oppah app (staff mobile app)

One Flutter app for every Oppah role: Mbao and Hardware cashiers, drivers and
admins. It talks to the portal through `api/app/v1` (Laravel, Sanctum tokens
with the `app` ability), so it follows the same role, store and End Day rules
as the website. Plan: "Oppah Mobile App Plan" doc.

The older `mobile/driver_app` stays in use until the driver screens move in
here (Phase 3).

## What is built (Phase 1 · Foundation)

- Language choice on first start (Kiswahili first, English), changeable in Settings.
- Login with phone number (0712…, 255712…, +255 712 …) or email + password.
- 4-digit PIN after login (easy PINs like 1234 refused), fingerprint / Face ID
  optional. 5 wrong PINs = log in again with the password.
- Auto-lock with the PIN after 5 minutes in the background.
- Home screen per role with big buttons; admins switch store from the green card
  (sent as `X-Store-Id`, ignored by the server for cashiers).
- Buttons whose screens are not built yet say "Coming soon" and open the same
  page of the portal.
- Settings: language, change PIN, fingerprint on/off, log out.

## What is built (Phase 2 · Mbao cashier)

- **Uza sasa** (cash sale): pick products, change qty/price (a lower price is a
  discount), amount received with quick chips, change shown big, receipt
  `QUICK-…` shared to WhatsApp; list of today's cash sales.
- **Ankara mpya** (new invoice): pick or add a customer, items, confirm now
  and/or take part payment now.
- **Pokea malipo**: invoices (unpaid / today / pending / all), total owed,
  confirm a pending invoice, take payment ("Lipa yote"), send to the customer on
  WhatsApp with the PDF link.
- **Wateja**: search, what each customer owes, add customer.
- **Matumizi**: today / yesterday / pick date (7 days back for cashiers),
  expense types, add type, delete own entries.
- **Funga siku**: the same figures as the portal's End Day, bank deposit with
  slip photo (camera or gallery), close the day. After closing, every write
  is refused (HTTP 423) until 06:00, and the app shows it.
- **Stoo**: product list with stock left.
- Every write sends a `uuid`, so a retry on a bad network never saves twice.

## What is built (Hardware cashier)

The same screens as Mbao (`lib/mbao/`), pointed at `app/v1/hardware` when the
user's home is Hardware (`shopApi` in `lib/mbao/shared.dart`):

- **Uza sasa**, **Ankara mpya**, **Pokea malipo**, **Wateja**, **Matumizi**,
  **Stoo**, which work as in Mbao. Receipts are `HW-…`. Hardware invoices have no
  public PDF link, so the PDF button is hidden.
- A payment needs the invoice confirmed first (stock is taken out on confirm).
- No End Day. Instead, **Faida ya siku** (`lib/hardware/profit_screen.dart`)
  shows today / yesterday / this week / this month: sales − cost of goods −
  expenses = net profit, the goods sold with their profit, and a day-by-day list
  (tap a day to see its detail). The numbers are the portal's Daily Profit numbers.

## Top products (Mbao, Hardware, admins)

**Bidhaa bora** (`lib/screens/top_products_screen.dart`): what sells the most
(quantity), what earns the most (sales − buying price) and what is in stock
but did not sell, for today / this week / this month / 3 months. Admins switch
between Mbao and Hardware. API: `app/v1/{mbao|hardware}/top-products`; the
numbers come from `ProfitReportController::topSummary()`, the same code as the
portal's **Top Products** pages (`/v1/top-products`, `/v1/top-products/tuli`).

## Owner view (Phase 4.1 · admins)

Admins are the business owner: a plain Admin sees everything (Mbao every store,
Hardware, Trucks); only Users (Watumiaji) is Super Admin only.

- Home: an owner strip under the welcome card (today's net profit for all
  businesses, sales, debt, alerts count). Tap it for **Leo kwa ufupi**.
- **Leo kwa ufupi** (`lib/admin/overview_screen.dart`, `admin/overview`): all
  businesses together, "Inahitaji wewe" alerts (day not closed, cash not
  banked, invoices unpaid over 30 days, sold out but still selling), each
  module, and each Mbao store today (open/closed, cash, to bank, profit).
- **Faida ya siku** for admins (`lib/hardware/profit_screen.dart` with
  `admin: true`, `admin/profit`): Zote / Mbao / Hardware / Magari chips, Mbao
  store picker. Trucks profit = trip income − route costs − trip expenses.
- **Bidhaa bora** for admins (`admin/top-products`): Mbao (one or all stores)
  or Hardware.

## Maduka and Madeni (Phase 4.2, 4.3 · admins)

- **Maduka** (`lib/admin/stores_screen.dart`, `admin/stores/today`,
  `admin/stores/{id}`): each Mbao store today (sales, cash, to bank, profit,
  debt, stock value, cashiers, open/closed). A store shows its End Day
  figures, deposits with slip photos (`admin/slips/{id}`, sent with the login
  token), **Fungua siku tena** (asks first, `admin/stores/{id}/reopen`) and
  **Fanya kazi hapa**: the cashier screens for that store (the app switches
  the admin's store first, like the store switcher on the home card).
- **Madeni** (`lib/admin/debts_screen.dart`, `admin/debts`,
  `admin/debts/{mbao|hardware}/{customer}`): who owes what across Mbao and
  Hardware, oldest debt first, with an age bar (0–30, 31–60, 61–90, 90+ days).
  A debt is a Confirmed or Partial_Paid invoice with money left, the same rule
  as the owner overview. A customer shows their unpaid invoices, Call, and
  **Tuma deni kwa WhatsApp** (a statement message; Mbao adds the signed
  statement PDF link, the same one as the QR on printed reminders).

## Ripoti (Phase 4.6 · admins)

`lib/admin/reports_screen.dart`, `admin/reports?type=&module=&store=&from=&to=`.
Tabs: **Mauzo** (cash vs invoice sales, cost, gross profit, per store, per
day), **Ankara** (invoices by status: count, amount, paid, owing), **Matumizi**
(expenses by type with share) and **Stoo** (stock value at buying and selling
price, running low ≤ 10, out of stock). Mbao: one store or all; Hardware.
Today / week / month / last month, or any dates (calendar button, max 1
year). **Excel** and **PDF** open the full report in the phone's browser
through a signed link that works for 30 minutes (`/r/{type}`, no login).
The app lists the first 200 rows; Excel/PDF have all of them.

## Idhinisha (Phase 4.4 · admins)

`lib/admin/approvals_screen.dart`, `admin/approvals` and
`POST admin/approvals/{edit|transfer}/{id}/{approve|reject}`. Lists Mbao
product edits (status `edited`: old → new name, prices, stock) and stock
transfers (status `edited_transfer`: from → to, quantity) made in the portal.
**Idhinisha** puts the product back on sale (the portal's rule). **Kataa**
undoes the change: an edit goes back to the figures saved before it, a
transfer sends the stock back and removes the new product. The overview shows
an alert while anything waits.

## Magari (Phase 4.5 · admins)

`lib/admin/trucks_screen.dart`, `admin/trucks?from=&to=`, `admin/trucks/map`
and `admin/trucks/trips/{id}`. Tabs: **Magari** (each truck: on a trip /
parked / **no signal** when an app-tracked open trip has sent nothing for 30
minutes, driver with Call, last place and speed, trips and net profit in the
period), **Safari** (trips with income and net; tap for going/return fees,
route plans, expenses and the trip's map) and **Ramani** (OpenStreetMap via
`flutter_map`: one line per trip, a truck marker at each truck's newest
point, filter by truck). Profit uses the portal formula (trip fees − route
plans − trip expenses); locations are the portal Trips Map data
(`trip_locations`).

## Arifa / notifications (every role)

The bell on the home screen opens **Arifa**: every notification the user got,
newest first, with a red count of unread ones. The bell-plus button sends a
test message. Owners (admins) get:

| Event | When |
|---|---|
| Day closed | a store did End Day (sales, cash still to bank) |
| Day not closed | a store sold today and has no End Day by `PUSH_NOT_CLOSED_AT` (20:00) |
| Bank deposit | any new deposit (Mbao or trucks) |
| Big expense | an expense of `PUSH_BIG_EXPENSE` (TSh 100,000) or more, any module |
| Waiting for approval | a product edit or stock transfer in the portal |
| Daily summary | after `PUSH_SUMMARY_AT` (21:00): sales, expenses, net, alerts |

Server: `php artisan oppah:notify` (run every minute by the scheduler) reads
the tables, so it sees entries from the portal and the app. Each event has a
dedupe key, so nothing is sent twice. The list works without Firebase; push to
the phone starts once `FCM_CREDENTIALS` points at the service account file.

App side (lib/push.dart): Android push turns on when
`android/app/google-services.json` (from the Firebase console, package
`tz.co.oppah.oppah_app`) is in the build; without it the app builds and runs,
with the Arifa list only. iOS needs APNs set up in Firebase first.

Messages go to the Android channel `oppah_alerts` ("Arifa za Oppah"), made by
the app with high importance so they pop over the screen like WhatsApp, also
while the app is open (shown with flutter_local_notifications). The server's
`Fcm::ANDROID_CHANNEL` must match. A channel's importance cannot be changed
after it is made: for a different behaviour use a new channel id. Some phones
(Tecno, Infinix, Xiaomi, Samsung) still hide pop-ups for new apps: Settings >
Apps > Oppah > Notifications > Arifa za Oppah > turn on "Pop on screen" /
"Floating notifications".

## Server side

- `app/Http/Controllers/API/App/AppAuthController.php`: `login`, `me`, `logout`.
- `app/Http/Middleware/EnsureAppUser.php` (`app.user`): app token, active staff
  role, admin store choice.
- Routes in `routes/api.php` under `app/v1`.
- Phase 2: `app/Http/Controllers/API/App/MbaoController.php` (routes under
  `app/v1/mbao`), `app/Services/MbaoSales.php` (cash sale, invoice, confirm,
  pay) and `app/Services/MbaoDay.php` (End Day figures, reusing
  `Reports\Summary` so app and portal always agree).
- Hardware: `app/Http/Controllers/API/App/HardwareController.php` (routes under
  `app/v1/hardware`), `app/Services/HardwareSales.php` and
  `app/Services/HardwareProfit.php` (extends `TuliProfitReportController`).
- Owner (Phase 4.1): `app/Http/Controllers/API/App/AdminController.php`
  (routes under `app/v1/admin`, admins only), `app/Services/OwnerOverview.php`
  (overview, stores today, alerts) and `app/Services/TruckProfit.php`.
  `ProfitReportController::forStores()` gives Mbao profit for several stores.
- Maduka / Madeni (4.2, 4.3): same `AdminController`, plus
  `OwnerOverview::storesFull/storeDetail/reopenDay` and `app/Services/OwnerDebts.php`.
- Ripoti (4.6): `app/Services/OwnerReports.php` (sales and expenses reuse
  `ProfitReportController::salesSplit/expenseRows`, so they match Daily
  Profit), `app/Http/Controllers/OwnerReportExportController.php` (signed
  route `owner-report-export`), `app/Exports/OwnerReportExport.php` (xlsx) and
  `resources/views/admin/reports/owner-report-pdf.blade.php`.
- Magari (4.5): `app/Services/OwnerTrucks.php` (reuses `TruckProfit::tripsIn/report`
  and `TripLocation::silentTrips`).
- Idhinisha (4.4): `app/Services/OwnerApprovals.php` (transfers are matched to
  the product they created by store, name, quantity and time, because the
  portal does not store that id).

## Run it

```bash
flutter pub get
flutter run                                              # against the live portal
flutter run --dart-define=API_BASE=http://127.0.0.1:8124 # iPhone simulator + local php -S
flutter run --dart-define=API_BASE=http://10.0.2.2:8124  # Android emulator + local php -S
flutter build apk --release                              # Android install file
```

Words shown to users live in `lib/i18n.dart` (Swahili and English side by side).
Home buttons per role come from the server (`tiles` in `AppAuthController`);
their icons and colours are in `lib/tiles.dart`.
