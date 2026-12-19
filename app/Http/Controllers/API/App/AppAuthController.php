<?php

namespace App\Http\Controllers\API\App;

use App\Http\Controllers\Controller;
use App\Models\DayClosure;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Login and profile for the Oppah mobile app (mobile/oppah_app).
 *
 * Users log in with their portal phone number or email + password and get a
 * Sanctum token with the 'app' ability. Every other call goes through
 * EnsureAppUser, which applies the same role and store rules as the portal
 * (Store::currentId, End Day lock). The token can be cancelled from the
 * server at any time (lost phone).
 */
class AppAuthController extends Controller
{
    const ROLES = [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN, User::ROLE_MBAO, User::ROLE_HARDWARE, User::ROLE_DRIVER];

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $this->findUser($data['login']);

        if (!$user || !$user->password || !Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['login' => 'Wrong phone/email or password. / Namba ya simu/barua pepe au nenosiri si sahihi.']);
        }

        // Drivers only use the Trucks module; while it is off they cannot sign in.
        if ($user->role === User::ROLE_DRIVER && !config('modules.trucks_app')) {
            throw ValidationException::withMessages(['login' => 'The Trucks (Magari) module is turned off for now. / Moduli ya Magari imezimwa kwa sasa.']);
        }

        if ($user->status !== 'Active') {
            throw ValidationException::withMessages(['login' => 'Your account is not active. Ask the admin. / Akaunti yako haijawashwa. Muulize msimamizi.']);
        }

        if (!in_array($user->role, self::ROLES, true)) {
            throw ValidationException::withMessages(['login' => 'This app is for Oppah staff only. / Programu hii ni ya wafanyakazi wa Oppah tu.']);
        }

        $token = $user->createToken('app: '.($data['device_name'] ?? 'phone'), ['app'])->plainTextToken;

        return response()->json(['token' => $token] + $this->profile($user));
    }

    public function me(Request $request)
    {
        return response()->json($this->profile($request->user()));
    }

    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        // This phone stops getting push messages for this user.
        \App\Models\AppDevice::where('token_id', $token->id)->delete();
        $token->delete();

        return response()->json(['ok' => true]);
    }

    /** Find a user by email, or by phone in any common form (0712..., 255712..., +255 712 ...). */
    private function findUser(string $login)
    {
        $login = trim($login);

        if (str_contains($login, '@')) {
            return User::where('email', $login)->first();
        }

        $digits = preg_replace('/\D+/', '', $login);
        if (str_starts_with($digits, '255')) {
            $digits = substr($digits, 3);
        }
        $digits = ltrim($digits, '0');

        if (strlen($digits) < 9) {
            return null;
        }

        return User::where('mobile', (int) $digits)->first();
    }

    /** Everything the app needs to draw the home screen for this user. */
    private function profile(User $user)
    {
        $full = $user->hasFullAccess();
        $storeId = Store::currentId($user);
        $store = $storeId ? Store::find($storeId) : null;
        $lock = $user->role === User::ROLE_MBAO ? DayClosure::lockFor($user) : null;

        $stores = $full
            ? Store::where('status', 'Active')->orderBy('id')->get(['id', 'name'])
            : collect($store ? [$store->only(['id', 'name'])] : []);

        // Hardware has its own single store (office_location is the Mbao store).
        if ($user->role === User::ROLE_HARDWARE) {
            $store = \App\Models\StoresTuli::where('company_id', $user->company_id)->where('status', 'Active')->orderBy('id')->first();
            $stores = collect($store ? [$store->only(['id', 'name'])] : []);
        }

        return [
            'user' => [
                'id' => $user->id,
                'name' => trim($user->first_name.' '.$user->last_name),
                'first_name' => $user->first_name,
                'email' => $user->email,
                'mobile' => $user->mobile ? '0'.$user->mobile : null,
                'role' => $user->role,
            ],
            'home' => $this->homeKind($user),
            'tiles' => $this->tiles($user),
            // Modules switched on (config/modules.php); the app hides the others.
            'modules' => array_values(array_filter(['mbao', 'hardware', config('modules.trucks_app') ? 'trucks' : null])),
            'can_switch_store' => $full,
            'store' => $store ? ['id' => $store->id, 'name' => $store->name] : null,
            'stores' => $stores->values(),
            'day' => [
                'closed' => (bool) $lock,
                'opens_at' => $lock ? optional($lock->locked_until)->toIso8601String() : null,
            ],
            'server_time' => now()->toIso8601String(),
        ];
    }

    private function homeKind(User $user)
    {
        return match ($user->role) {
            User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN => 'admin',
            User::ROLE_MBAO => 'mbao',
            User::ROLE_HARDWARE => 'hardware',
            User::ROLE_DRIVER => 'driver',
            default => 'none',
        };
    }

    /** Home screen buttons per role (the app holds the words and icons). */
    private function tiles(User $user)
    {
        $tiles = $this->roleTiles($user);

        // Trucks (Magari) switched off: no truck tiles.
        return config('modules.trucks_app') ? $tiles : array_values(array_diff($tiles, ['trucks', 'trips', 'start_trip', 'trip_expense']));
    }

    private function roleTiles(User $user)
    {
        return match ($user->role) {
            User::ROLE_MBAO => ['sell', 'invoice', 'payment', 'customers', 'expense', 'stock', 'top_products', 'end_day', 'excess'],
            User::ROLE_HARDWARE => ['sell', 'invoice', 'payment', 'customers', 'expense', 'stock', 'profit', 'top_products'],
            User::ROLE_DRIVER => ['trips', 'start_trip', 'trip_expense'],
            User::ROLE_ADMIN => ['today', 'profit', 'top_products', 'stores', 'debts', 'excess', 'approvals', 'reports', 'trucks'],
            User::ROLE_SUPER_ADMIN => ['today', 'profit', 'top_products', 'stores', 'debts', 'excess', 'approvals', 'reports', 'trucks', 'users'],
            default => [],
        };
    }
}
