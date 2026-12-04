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
