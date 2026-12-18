import { createClient } from '@supabase/supabase-js';

const root = document.querySelector('.reviews');
const list = document.getElementById('review-list');
const account = document.getElementById('review-account');
const dot = document.getElementById('live-dot');
const text = document.getElementById('live-text');
let tabChannel;

if (root && list && account) {
    init();
}

async function init() {
    const { supabaseUrl, supabaseKey, listUrl, accountUrl } = root.dataset;

    if (!supabaseUrl || !supabaseKey || !listUrl || !accountUrl) {
        console.warn('[reviews] Missing Supabase configuration or review endpoint on .reviews');
        setStatus(false, 'Live updates are unavailable.');
        return;
    }

    const supabase = createClient(supabaseUrl, supabaseKey);
    const tabId = await getTabId();

    const currentUrl = new URL(window.location.href);
    if (currentUrl.searchParams.has('tab_id')) {
        currentUrl.searchParams.delete('tab_id');
        window.history.replaceState(window.history.state, '', currentUrl);
    }

    let debounceTimer;
    let loading = false;
    let queued = false;
    let hasConnected = false;

    syncFormTabIds();
    if (root.dataset.tabId !== tabId) {
        refreshAccount();
    }
    refresh();

    async function refresh() {
        // If a refresh is already running, remember to run once more when it ends.
        if (loading) {
            queued = true;
            return;
        }

        loading = true;

        try {
            const response = await fetch(listUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-Tab-Id': tabId,
                },
                credentials: 'same-origin',
            });

            if (response.ok) {
                list.innerHTML = await response.text();
            } else {
                throw new Error(`Review list request failed with status ${response.status}`);
            }
        } catch (error) {
            console.error('[reviews] Could not refresh the review list.', error);
        } finally {
            loading = false;

            if (queued) {
                queued = false;
                refresh();
            }
        }
    }

    async function refreshAccount() {
        try {
            const response = await fetch(accountUrl, {
                headers: { 'X-Tab-Id': tabId },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`Account request failed with status ${response.status}`);
            }

            account.innerHTML = await response.text();
            syncFormTabIds();
        } catch (error) {
            console.error('[reviews] Could not refresh the account panel.', error);
        }
    }

    function syncFormTabIds() {
        root.querySelectorAll('form[action*="/auth/"], form[action*="/reviews"]').forEach((form) => {
            let field = form.querySelector('input[name="tab_id"]');

            if (!field) {
                field = document.createElement('input');
                field.type = 'hidden';
                field.name = 'tab_id';
                form.append(field);
            }

            field.value = tabId;
        });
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
        tabChannel?.close();
    });
}

async function getTabId() {
    const storageKey = 'reviews-tab-id';
    let tabId = sessionStorage.getItem(storageKey);

    if (!tabId) {
        tabId = crypto.randomUUID();
        sessionStorage.setItem(storageKey, tabId);
    }

    if (typeof BroadcastChannel === 'undefined') {
        return tabId;
    }

    const claimId = crypto.randomUUID();
    let collision = false;
    tabChannel = new BroadcastChannel('reviews-tab-auth');
    tabChannel.addEventListener('message', (event) => {
        if (event.data.type === 'claim' && event.data.tabId === tabId && event.data.claimId !== claimId) {
            tabChannel.postMessage({ type: 'collision', claimId: event.data.claimId });
        }

        if (event.data.type === 'collision' && event.data.claimId === claimId) {
            collision = true;
        }
    });
    tabChannel.postMessage({ type: 'claim', tabId, claimId });

    await new Promise((resolve) => setTimeout(resolve, 100));

    if (collision) {
        tabId = crypto.randomUUID();
        sessionStorage.setItem(storageKey, tabId);
        tabChannel.postMessage({ type: 'claim', tabId, claimId });
    }

    return tabId;
}

function setStatus(live, message) {
    if (dot) dot.classList.toggle('is-live', live);
    if (text) text.textContent = message;
}
