<?php

namespace App\Http\Controllers;

use App\Service\SupabaseAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

class SupabaseAuthController extends Controller
{
    public function __construct(private SupabaseAuth $supabase) {}

    public function register(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'max:72'],
            'tab_id' => ['required', 'uuid'],
        ]);

        if ($validator->fails()) {
            return $this->failed($validator->errors()->all(), 'register', $request);
        }

        $tabId = $request->string('tab_id')->toString();

        try {
            $user = $this->supabase->signUp(
                trim($request->input('name')),
                strtolower(trim($request->input('email'))),
                $request->input('password'),
            );
        } catch (RuntimeException $e) {
            return $this->failed([$e->getMessage()], 'register', $request);
        }

        return $this->signedIn($request, $tabId, $user, 'Welcome, '.$user['name'].'! You can leave your review now.');
    }

    public function login(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'tab_id' => ['required', 'uuid'],
        ]);

        if ($validator->fails()) {
            return $this->failed($validator->errors()->all(), 'login', $request);
        }

        $tabId = $request->string('tab_id')->toString();

        try {
            $user = $this->supabase->signIn(
                strtolower(trim($request->input('email'))),
                $request->input('password'),
            );
        } catch (RuntimeException $e) {
            return $this->failed([$e->getMessage()], 'login', $request);
        }

        return $this->signedIn($request, $tabId, $user, 'Signed in as '.$user['name'].'.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'tab_id' => ['required', 'uuid'],
        ]);

        if ($validator->fails()) {
            return $this->toReviews()
                ->withErrors(['auth' => ['This screen session is invalid. Refresh and try again.']], 'auth');
        }

        $tabId = $request->string('tab_id')->toString();
        $request->session()->forget('sb_users.'.$tabId);

        return $this->toReviews($tabId)->with('review_status', 'You have been signed out.');
    }

    private function signedIn(Request $request, string $tabId, array $user, string $message): RedirectResponse
    {
        // New session id after authentication to prevent session fixation.
        $request->session()->regenerate();
        $request->session()->put('sb_users.'.$tabId, $user);

        return $this->toReviews($tabId)->with('review_status', $message);
    }

    private function failed(array $messages, string $mode, Request $request): RedirectResponse
    {
        $tabId = $request->input('tab_id');
        $tabId = is_string($tabId) && Str::isUuid($tabId) ? $tabId : null;

        return $this->toReviews($tabId)
            ->withErrors(['auth' => $messages], 'auth')
            ->with('auth_mode', $mode)
            ->with('auth_email', $request->input('email'))
            ->with('auth_name', $request->input('name'));
    }

    private function toReviews(?string $tabId = null): RedirectResponse
    {
        $url = $tabId ? route('home', ['tab_id' => $tabId]) : route('home');

        return redirect()->to($url.'#reviews');
    }
}
