import { createClient } from 'https://esm.sh/@supabase/supabase-js@2';

const root = document.querySelector('.reviews');
const list = document.getElementById('review-list');
const dot = document.getElementById('live-dot');
const text = document.getElementById('live-text');

if (root && list) {
    init();
}

function init() {
    const { supabaseUrl, supabaseKey, listUrl } = root.dataset;

    if (!supabaseUrl || !supabaseKey || !listUrl) {
        console.warn('[reviews] Missing data-supabase-url, data-supabase-key or data-list-url on .reviews');
        setStatus(false, 'Live updates are unavailable.');
        return;
    }

    const supabase = createClient(supabaseUrl, supabaseKey);

    let debounceTimer;
    let loading = false;
    let queued = false;
    let hasConnected = false;

    async function refresh() {
        // If a refresh is already running, remember to run once more when it ends.
        if (loading) {
            queued = true;
            return;
        }

        loading = true;

        try {
            const response = await fetch(listUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (response.ok) {
                list.innerHTML = await response.text();
            }
        } catch (error) {
            // Network hiccup: the next event (or reconnect) will try again.
        } finally {
            loading = false;

            if (queued) {
                queued = false;
                refresh();
            }
        }
    }

    function scheduleRefresh() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(refresh, 150);
    }

    const channel = supabase
        .channel('reviews-feed')
        .on('postgres_changes', { event: '*', schema: 'public', table: 'user_ratings' }, scheduleRefresh)
        .subscribe((status) => {
            const live = status === 'SUBSCRIBED';

            setStatus(live, live
                ? 'Live: new reviews appear automatically.'
                : 'Reconnecting to live updates…');

            // After a dropped connection, catch up on anything we missed while offline.
            if (live && hasConnected) {
                scheduleRefresh();
            }

            if (live) {
                hasConnected = true;
            }
        });

    // Close the websocket cleanly when the page is left.
    window.addEventListener('pagehide', () => {
        supabase.removeChannel(channel);
    });
}

function setStatus(live, message) {
    if (dot) dot.classList.toggle('is-live', live);
    if (text) text.textContent = message;
}
