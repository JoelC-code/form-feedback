<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>21 Pilots | Concert registration</title>

        <style>
            {!! file_get_contents(resource_path('views/concert.css')) !!}
            {!! file_get_contents(resource_path('views/user-rating.css')) !!}
        </style>
    </head>
    <body>
        <main class="page-shell">
            <section class="event-intro" aria-labelledby="event-title">
                <div class="intro-topline">
                    <span class="eyebrow">Live event registration</span>
                    <span class="event-number">01 / 01</span>
                </div>

                <div class="intro-content">
                    <p class="event-kicker">The Clancy World Tour</p>
                    <h1 id="event-title">21<br><span>Pilots</span></h1>
                    <p class="event-description">
                        Get ready for an unforgettable night of music, lights, and stories.
                        Reserve your place at the next 21 Pilots experience.
                    </p>
                </div>

                <div class="event-details">
                    <div class="detail">
                        <span class="detail-label">Date</span>
                        <strong>Friday, 24 May 2025</strong>
                    </div>
                    <div class="detail">
                        <span class="detail-label">Venue</span>
                        <strong>Impact Arena, Bangkok</strong>
                    </div>
                    <div class="detail">
                        <span class="detail-label">Doors open</span>
                        <strong>18:00 onwards</strong>
                    </div>
                </div>

                <div class="intro-mark" aria-hidden="true">Ø</div>
            </section>

            <section class="registration-panel" aria-labelledby="registration-title">
                @if (session('success'))
                    <p role="status">{{ session('success') }}</p>
                @endif

                @if ($errors->any())
                    <div role="alert">
                        <p>Please correct the following errors:</p>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="panel-heading">
                    <span class="panel-step">01</span>
                    <div>
                        <p class="section-label">Your invitation</p>
                        <h2 id="registration-title">Register for the show</h2>
                    </div>
                </div>

                <form class="registration-form" action="{{ route('registrations.store') }}" method="post">
                    @csrf
                    <div class="form-row">
                        <div class="field">
                            <label for="first-name">First name</label>
                            <input id="first-name" name="first_name" type="text" value="{{ old('first_name') }}" placeholder="Tyler" required>
                        </div>
                        <div class="field">
                            <label for="last-name">Last name</label>
                            <input id="last-name" name="last_name" type="text" value="{{ old('last_name') }}" placeholder="Joseph" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="email">Email address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" required>
                    </div>

                    <div class="field">
                        <label for="phone">Phone number <span>(optional)</span></label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="+66 81 234 5678">
                    </div>

                    <fieldset class="ticket-options">
                        <legend>Choose your ticket</legend>
                        <label class="ticket-option">
                            <input type="radio" name="ticket" value="general-admission" @checked(old('ticket', 'general-admission') === 'general-admission')>
                            <span class="ticket-copy">
                                <strong>General admission</strong>
                                <small>Standing area · ฿2,500</small>
                            </span>
                            <span class="radio-mark"></span>
                        </label>
                        <label class="ticket-option">
                            <input type="radio" name="ticket" value="premium" @checked(old('ticket') === 'premium')>
                            <span class="ticket-copy">
                                <strong>Premium experience</strong>
                                <small>Priority entry · ฿4,900</small>
                            </span>
                            <span class="radio-mark"></span>
                        </label>
                    </fieldset>

                    <div class="form-footer">
                        <button type="submit">
                            <span>Complete registration</span>
                            <span class="button-arrow" aria-hidden="true">↗</span>
                        </button>
                    </div>
                </form>

                <p class="fine-print">By registering, you agree to our event terms and privacy policy.</p>
            </section>
        </main>

        {{-- ============================ Reviews ============================ --}}
        @php
            // Named error bags keep login/review errors out of the registration form's $errors box above.
            $authErrors = $errors->getBag('auth');
            $reviewErrors = $errors->getBag('review');
        @endphp

        <section class="reviews" 
            id="reviews" 
            aria-labelledby="reviews-title" 
            data-supabase-url="{{ config('services.supabase.url') }}"
            data-supabase-key="{{ config('services.supabase.publishable_key') }}"
            data-list-url="{{ route('reviews.list') }}">
            <header class="rv-head">
                <div>
                    <p class="rv-eyebrow">Audience stories</p>
                    <h2 class="rv-title" id="reviews-title">Rate the show</h2>
                    <p class="rv-sub">
                        Leave a rating and a few words for the other fans.
                        Sign in with just an email, no verification needed.
                    </p>
                </div>
                <span class="rv-spark" aria-hidden="true">✦</span>
            </header>

            <div class="rv-grid">
                <aside class="rv-card rv-card--account" aria-label="Your account and review">
                    @if (session('review_status'))
                        <p class="rv-status" role="status">{{ session('review_status') }}</p>
                    @endif

                    @if ($sbUser)
                        {{-- ---------- Signed in: rating form ---------- --}}
                        <div class="rv-user">
                            <span class="rv-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($sbUser['name'], 0, 1)) }}</span>
                            <div class="rv-user-meta">
                                <strong>{{ $sbUser['name'] }}</strong>
                                <small>{{ $sbUser['email'] }}</small>
                            </div>
                            <form action="{{ route('auth.logout') }}" method="post">
                                @csrf
                                <button type="submit" class="rv-link">Sign out</button>
                            </form>
                        </div>

                        <h3 class="rv-card-title">{{ $mine ? 'Edit your review' : 'Rate this show' }}</h3>

                        @if ($reviewErrors->any())
                            <div class="rv-alert" role="alert">
                                <ul>
                                    @foreach ($reviewErrors->all() as $message)
                                        <li>{{ $message }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form class="rv-form" action="{{ route('reviews.store') }}" method="post">
                            @csrf

                            <fieldset class="rv-rating">
                                <legend>Your rating</legend>
                                <div class="rv-stars-input">
                                    @for ($i = 5; $i >= 1; $i--)
                                        <input type="radio" id="rating-{{ $i }}" name="rating" value="{{ $i }}" @checked((int) old('rating', $mine?->rating) === $i) required>
                                        <label for="rating-{{ $i }}" title="{{ $i }} {{ Str::plural('star', $i) }}"><span class="rv-sr">{{ $i }} out of 5</span>★</label>
                                    @endfor
                                </div>
                            </fieldset>

                            <div class="rv-field">
                                <label for="review-body">Your comment</label>
                                <textarea class="rv-textarea" id="review-body" name="body" maxlength="500" placeholder="What made the night special?" required>{{ old('body', $mine?->body) }}</textarea>
                            </div>

                            <div class="rv-actions">
                                <button type="submit" class="rv-btn">{{ $mine ? 'Update review' : 'Post review' }}</button>
                                @if ($mine)
                                    <button type="submit" form="delete-review" class="rv-link rv-link--danger">Delete</button>
                                @endif
                            </div>
                        </form>

                        @if ($mine)
                            <form id="delete-review" action="{{ route('reviews.destroy') }}" method="post" onsubmit="return confirm('Delete your review?')">
                                @csrf
                                @method('DELETE')
                            </form>
                        @endif
                    @else
                        {{-- ---------- Guest: sign in / register ---------- --}}
                        <h3 class="rv-card-title">Want to join in?</h3>
                        <p class="rv-lede">Sign in or create an account to write, edit and delete your own review.</p>

                        <div class="rv-tabs" role="tablist" aria-label="Account">
                            <button type="button" class="rv-tab" role="tab" data-auth-tab="login" aria-selected="{{ $authMode === 'login' ? 'true' : 'false' }}">Sign in</button>
                            <button type="button" class="rv-tab" role="tab" data-auth-tab="register" aria-selected="{{ $authMode === 'register' ? 'true' : 'false' }}">Register</button>
                        </div>

                        @if ($authErrors->any())
                            <div class="rv-alert" role="alert">
                                <ul>
                                    @foreach ($authErrors->all() as $message)
                                        <li>{{ $message }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form class="rv-form" data-auth-panel="login" action="{{ route('auth.login') }}" method="post" @if ($authMode !== 'login') hidden @endif>
                            @csrf
                            <div class="rv-field">
                                <label for="login-email">Email</label>
                                <input class="rv-input" id="login-email" name="email" type="email" value="{{ $authMode === 'login' ? session('auth_email') : '' }}" placeholder="name@email.com" autocomplete="email" required>
                            </div>
                            <div class="rv-field">
                                <label for="login-password">Password</label>
                                <input class="rv-input" id="login-password" name="password" type="password" placeholder="At least 6 characters" autocomplete="current-password" minlength="6" required>
                            </div>
                            <button type="submit" class="rv-btn">Sign in</button>
                        </form>

                        <form class="rv-form" data-auth-panel="register" action="{{ route('auth.register') }}" method="post" @if ($authMode !== 'register') hidden @endif>
                            @csrf
                            <div class="rv-field">
                                <label for="register-name">Display name</label>
                                <input class="rv-input" id="register-name" name="name" type="text" value="{{ $authMode === 'register' ? session('auth_name') : '' }}" placeholder="Shown next to your review" maxlength="60" autocomplete="nickname" required>
                            </div>
                            <div class="rv-field">
                                <label for="register-email">Email</label>
                                <input class="rv-input" id="register-email" name="email" type="email" value="{{ $authMode === 'register' ? session('auth_email') : '' }}" placeholder="name@email.com" autocomplete="email" required>
                            </div>
                            <div class="rv-field">
                                <label for="register-password">Password</label>
                                <input class="rv-input" id="register-password" name="password" type="password" placeholder="At least 6 characters" autocomplete="new-password" minlength="6" required>
                            </div>
                            <button type="submit" class="rv-btn">Create account</button>
                        </form>
                    @endif
                </aside>

                <div class="rv-card rv-card--feed">
                    <p class="rv-live">
                        <span class="rv-dot" id="live-dot"></span>
                        <span id="live-text">Connecting to live updates…</span>
                    </p>
                    <div id="review-list">
                        @include('list-user-rating')
                    </div>
                </div>
            </div>
        </section>

        <script>
            // Sign in / Register tabs
            document.querySelectorAll('[data-auth-tab]').forEach((tab) => {
                tab.addEventListener('click', () => {
                    const mode = tab.dataset.authTab;
                    document.querySelectorAll('[data-auth-tab]').forEach((t) => {
                        t.setAttribute('aria-selected', String(t === tab));
                    });
                    document.querySelectorAll('[data-auth-panel]').forEach((panel) => {
                        panel.hidden = panel.dataset.authPanel !== mode;
                    });
                });
            });
        </script>

        <script type="module" src="{{ asset('js/user-rating.js') }}"></script>
    </body>
</html>