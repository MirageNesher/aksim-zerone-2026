<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\LoginRequest;
use App\Http\Requests\Storefront\RegisterRequest;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 15;

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request, CartService $cartService): RedirectResponse
    {
        $guestSessionId = (string) $request->session()->get('_cart_session_id', $request->session()->getId());
        $email = mb_strtolower(trim((string) $request->input('email')));
        $throttleKey = 'login:' . $email . '|' . $request->ip();

        $user = User::where('email', $email)->first();

        if ($user && $user->locked_until && $user->locked_until->isFuture()) {
            $minutes = max(1, (int) ceil(now()->diffInSeconds($user->locked_until) / 60));

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => "Аккаунт временно заблокирован. Попробуйте через {$minutes} мин."]);
        }

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($throttleKey) / 60));

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => "Слишком много попыток входа. Попробуйте через {$minutes} мин."]);
        }

        if ($user && ! $user->is_active) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Ваш аккаунт деактивирован.']);
        }

        $credentials = [
            'email' => $email,
            'password' => (string) $request->input('password'),
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_MINUTES * 60);

            if ($user) {
                $attempts = $user->failed_login_attempts + 1;
                $updates = ['failed_login_attempts' => $attempts];
                if ($attempts >= self::MAX_LOGIN_ATTEMPTS) {
                    $updates['locked_until'] = now()->addMinutes(self::LOCKOUT_MINUTES);
                }
                $user->update($updates);
            }

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Неверный email или пароль.']);
        }

        RateLimiter::clear($throttleKey);

        /** @var User $authUser */
        $authUser = Auth::user();
        $authUser->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ]);

        $request->session()->regenerate();
        $cartService->mergeGuestCartIntoUser($authUser, $guestSessionId);

        return redirect()->intended(route('profile.index'))->with('status', 'Вы успешно вошли в систему.');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request, CartService $cartService): RedirectResponse
    {
        $guestSessionId = (string) $request->session()->get('_cart_session_id', $request->session()->getId());

        $user = User::create([
            'name' => (string) $request->input('name'),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'phone' => $request->input('phone'),
            'password' => (string) $request->input('password'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $cartService->mergeGuestCartIntoUser($user, $guestSessionId);

        return redirect()->route('profile.index')->with('status', 'Регистрация успешно завершена!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Вы вышли из аккаунта.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        return back()->with('status', 'Если указанный email зарегистрирован, мы отправили инструкцию по восстановлению пароля.');
    }
}
