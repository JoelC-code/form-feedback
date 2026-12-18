@php
    $authErrors = $errors->getBag('auth');
    $reviewErrors = $errors->getBag('review');
@endphp

@if (session('review_status'))
    <p class="rv-status" role="status">{{ session('review_status') }}</p>
@endif

@if ($sbUser)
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