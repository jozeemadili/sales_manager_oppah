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

## Server side

- `app/Http/Controllers/API/App/AppAuthController.php`: `login`, `me`, `logout`.
- `app/Http/Middleware/EnsureAppUser.php` (`app.user`): app token, active staff
  role, admin store choice.
- Routes in `routes/api.php` under `app/v1`.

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
