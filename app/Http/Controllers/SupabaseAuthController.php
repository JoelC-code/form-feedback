<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use App\Service\SupabaseAuth;

class SupabaseAuthController extends Controller
{
    public function __construct(private SupabaseAuth $supabase)
    {
    }

    public function register(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'max:72'],
        ]);

        if ($validator->fails()) {
            return $this->failed($validator->errors()->all(), 'register', $request);
        }

        try {
            $user = $this->supabase->signUp(
                trim($request->input('name')),
                strtolower(trim($request->input('email'))),
                $request->input('password'),
            );
        } catch (RuntimeException $e) {
            return $this->failed([$e->getMessage()], 'register', $request);
        }

        return $this->signedIn($request, $user, 'Welcome, ' . $user['name'] . '! You can leave your review now.');
    }

    public function login(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return $this->failed($validator->errors()->all(), 'login', $request);
        }

        try {
            $user = $this->supabase->signIn(
                strtolower(trim($request->input('email'))),
                $request->input('password'),
            );
        } catch (RuntimeException $e) {
            return $this->failed([$e->getMessage()], 'login', $request);
        }

        return $this->signedIn($request, $user, 'Signed in as ' . $user['name'] . '.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->toReviews()->with('review_status', 'You have been signed out.');
    }

    private function signedIn(Request $request, array $user, string $message): RedirectResponse
    {
        // New session id after authentication to prevent session fixation.
        $request->session()->regenerate();
        $request->session()->put('sb_user', $user);

        return $this->toReviews()->with('review_status', $message);
    }

    private function failed(array $messages, string $mode, Request $request): RedirectResponse
    {
        return $this->toReviews()
            ->withErrors(['auth' => $messages], 'auth')
            ->with('auth_mode', $mode)
            ->with('auth_email', $request->input('email'))
            ->with('auth_name', $request->input('name'));
    }

    private function toReviews(): RedirectResponse
    {
        return redirect()->to(route('home') . '#reviews');
    }
}
