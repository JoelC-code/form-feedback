<?php

namespace App\Http\Controllers;

use App\Models\UserRating;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class UserRatingController extends Controller
{
    /** Home page: concert registration + reviews. */
    public function index(Request $request): View
    {
        $user = $request->session()->get('sb_user');

        return view('welcome', $this->listData($user) + [
            'sbUser' => $user,
            'mine' => $user ? UserRating::where('user_id', $user['id'])->first() : null,
            'authMode' => session('auth_mode', 'login'),
        ]);
    }

    /** HTML fragment for the list. The page re-fetches this whenever Supabase Realtime fires. */
    public function list(Request $request): View
    {
        return view('list-user-rating', $this->listData($request->session()->get('sb_user')));
    }

    /** Create the user's review, or update it if they already have one. */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->session()->get('sb_user');

        if (! $user) {
            return $this->toReviews()->withErrors(['auth' => ['Please sign in to leave a review.']], 'auth');
        }

        $validator = Validator::make($request->all(), [
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        if ($validator->fails()) {
            return $this->toReviews()
                ->withErrors($validator, 'review')
                ->withInput($request->only('rating', 'body'));
        }

        UserRating::updateOrCreate(
            ['user_id' => $user['id']],
            [
                'author_name' => $user['name'],
                'rating' => (int) $request->input('rating'),
                'body' => trim($request->input('body')),
            ],
        );

        return $this->toReviews()->with('review_status', 'Your review is live.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->session()->get('sb_user');

        if (! $user) {
            return $this->toReviews()->withErrors(['auth' => ['Please sign in first.']], 'auth');
        }

        // Scoped by user_id, so nobody can delete someone else's review.
        UserRating::where('user_id', $user['id'])->delete();

        return $this->toReviews()->with('review_status', 'Your review was deleted.');
    }

    private function listData(?array $user): array
    {
        return [
            'reviews' => UserRating::orderByDesc('created_at')->orderByDesc('id')->limit(50)->get(),
            'count' => UserRating::count(),
            'average' => (float) UserRating::avg('rating'),
            'sbUserId' => $user['id'] ?? null,
        ];
    }

    private function toReviews(): RedirectResponse
    {
        return redirect()->to(route('home') . '#reviews');
    }
}