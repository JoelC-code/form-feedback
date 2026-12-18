{{-- resources/views/reviews/_list.blade.php --}}
{{-- Rendered on first load AND re-fetched by the page whenever Supabase Realtime reports a change. --}}
<div class="rv-summary">
    <span class="rv-score">{{ $count ? number_format($average, 1) : '–' }}</span>
    <div>
        @php($rounded = (int) round($average))
        <span class="rv-stars" role="img" aria-label="Average rating {{ number_format($average, 1) }} out of 5">
            {{ str_repeat('★', $rounded) }}{{ str_repeat('☆', 5 - $rounded) }}
        </span>
        <small>{{ $count }} {{ Str::plural('review', $count) }}</small>
    </div>
</div>

@forelse ($reviews as $review)
    <article class="rv-item @if ($sbUserId && $sbUserId === $review->user_id) rv-item--mine @endif">
        <header class="rv-item-head">
            <strong>{{ $review->author_name }}</strong>
            @if ($sbUserId && $sbUserId === $review->user_id)
                <span class="rv-badge">You</span>
            @endif
            <time datetime="{{ $review->created_at->toIso8601String() }}">{{ $review->created_at->format('j M Y, H:i') }}</time>
        </header>
        <span class="rv-stars" role="img" aria-label="{{ $review->rating }} out of 5 stars">
            {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
        </span>
        <p class="rv-text">{{ $review->body }}</p>
    </article>
@empty
    <p class="rv-empty">No reviews yet. Be the first to share how the night felt.</p>
@endforelse
