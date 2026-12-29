// js/dashboard.js - Dashboard Logic

const state = {
    date: new Date().toISOString().split('T')[0], // YYYY-MM-DD
    stores: {}, // Will hold status and counts
    autoRefresh: true,
    refreshInterval: 1800, // 30 minutes in seconds
    countdown: 1800,
    timer: null,
    currentFilter: 'all',
    selectMode: false,
    siteMode: false,
    selectedCards: new Set()
};

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    // Theme Toggle Logic
    const themeToggle = document.getElementById('theme-toggle');
    const iconMoon = document.getElementById('theme-icon-moon');
    const iconSun = document.getElementById('theme-icon-sun');
    
    // Check saved theme
    const savedTheme = localStorage.getItem('pos-theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);
    updateThemeIcon(savedTheme);

    themeToggle.addEventListener('click', () => {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'light' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('pos-theme', newTheme);
        updateThemeIcon(newTheme);
    });

    function updateThemeIcon(theme) {
        if (theme === 'dark') {
            iconMoon.style.display = 'none';
            iconSun.style.display = 'block';
        } else {
            iconMoon.style.display = 'block';
            iconSun.style.display = 'none';
        }
    }

    // Set up date picker
    const datePicker = document.getElementById('date-picker');
    datePicker.value = state.date;
    
    // Only update state when date picker changes, but don't fetch yet
    datePicker.addEventListener('change', (e) => {
        state.date = e.target.value;
    });

    // Explicit Apply button with smart shared-cache strategy:
    // - Today (ongoing invoices): show shared cache IMMEDIATELY, then continue live-updating every card
    // - Past dates (completed invoices): load instantly from shared cache if already synced by another user
    //   (only fetching missing stores, unless "Live" checkbox is ticked or specific cards are selected)
    document.getElementById('btn-apply-filter').addEventListener('click', async () => {
        // Guarantee we capture the exact date currently in the picker input
        const datePicker = document.getElementById('date-picker');
        if (datePicker && datePicker.value) {
            state.date = datePicker.value;
        }

        const forceLiveCheckbox = document.getElementById('force-live-toggle');
        const forceLive = forceLiveCheckbox ? forceLiveCheckbox.checked : false;
        const todayStr = new Date().toISOString().split('T')[0];
        const isToday = (state.date === todayStr);

        const applyBtn = document.getElementById('btn-apply-filter');
        const originalText = applyBtn.innerHTML;
        
        applyBtn.innerHTML = '<span class="spinner" style="width:14px;height:14px;border-width:2px;margin-right:6px;"></span> Loading...';
        applyBtn.disabled = true;
        applyBtn.style.pointerEvents = 'none';

        let completionMsg = `✅ Filter complete — all stores updated for ${state.date}`;
        
        try {
            // Case 1: Specific cards selected — always live-refresh just those selected cards
            if (state.selectedCards.size > 0) {
                const codes = Array.from(state.selectedCards);
                showToast(`Filtering ${codes.length} selected store(s)...`, 'success');
                await fetchStatus(true);
                await fetchLiveStores(codes, true);
                completionMsg = `✅ Filter complete for ${codes.length} selected store(s)`;
            } else if (!isToday && !forceLive) {
                // Case 2: Past date (completed invoices) — use shared cache instantly!
                const [, bulkResult] = await Promise.all([
                    fetchStatus(false),
                    fetchBulkCache()
                ]);

                for (const code of Object.keys(state.stores)) {
                    if (state.stores[code]._lastInfo) {
                        updateMatchStatus(code, state.stores[code]._lastInfo);
                    }
                }
                recountSyncTotals();
                if (state.currentFilter !== 'all') {
                    filterStores();
                }

                const missing = bulkResult && bulkResult.missing ? bulkResult.missing : [];
                if (missing.length === 0) {
                    const ageText = formatCacheAge(bulkResult ? bulkResult.age_sec : null);
                    completionMsg = `⚡ Loaded ${state.date} from shared cache${ageText}`;
                } else {
                    showToast(`Loaded cached stores — fetching ${missing.length} remaining store(s)...`, 'success');
                    await fetchLiveStores(missing, true);
                    completionMsg = `✅ Filter complete — ${state.date} saved to shared cache for all users`;
                }
            } else if (isToday && !forceLive) {
                // Case 3: Today (ongoing live invoices) — show shared cache IMMEDIATELY, then update live in place!
                const [, bulkResult] = await Promise.all([
                    fetchStatus(true),
                    fetchBulkCache()
                ]);

                for (const code of Object.keys(state.stores)) {
                    if (state.stores[code]._lastInfo) {
                        updateMatchStatus(code, state.stores[code]._lastInfo);
                    }
                }
                recountSyncTotals();

                const cachedCount = bulkResult && bulkResult.stores ? Object.keys(bulkResult.stores).length : 0;
                if (cachedCount > 0) {
                    showToast(`Showing cached data — refreshing live invoices for ${state.date}...`, 'success');
                }

                // Continue and complete with fresh live data (without blanking out cached numbers!)
                const allCodes = Object.keys(state.stores);
                await fetchLiveStores(allCodes, cachedCount === 0);
                completionMsg = `✅ Live update complete for ${state.date}`;
            } else {
                // Case 4: Force Live checked — full live refresh for all stores
                await fetchAllData(false);
                completionMsg = `✅ Live refresh complete for ${state.date}`;
            }
        } catch (error) {
            console.error("Filter failed:", error);
            showToast("Failed to refresh some stores. Check console for details.", "error");
            completionMsg = null;
        } finally {
            applyBtn.innerHTML = originalText;
            applyBtn.disabled = false;
            applyBtn.style.pointerEvents = 'auto';
            if (completionMsg) {
                showToast(completionMsg, 'success');
            }
        }
    });

    // Refresh Status Only button
    document.getElementById('btn-refresh-status').addEventListener('click', async () => {
        const btn = document.getElementById('btn-refresh-status');
        btn.classList.add('refreshing');
        try {
            await fetchStatus(true);
            showToast('Server status refreshed', 'success');
        } catch (error) {
            showToast('Failed to refresh status', 'error');
        } finally {
            btn.classList.remove('refreshing');
        }
    });

    // Select Mode toggle
    document.getElementById('select-mode-toggle').addEventListener('change', (e) => {
        state.selectMode = e.target.checked;
        const grid = document.querySelector('.store-grid');
        if (state.selectMode) {
            grid.classList.add('select-mode');
            // Turn off Site Mode if it's on
            if (state.siteMode) {
                state.siteMode = false;
                document.getElementById('site-mode-toggle').checked = false;
            }
        } else {
            grid.classList.remove('select-mode');
            // Clear all selections when turning off
            clearAllSelections();
        }
    });

    // Site Mode toggle
    document.getElementById('site-mode-toggle').addEventListener('change', (e) => {
        state.siteMode = e.target.checked;
        if (state.siteMode) {
            // Turn off Select Mode if it's on
            if (state.selectMode) {
                state.selectMode = false;
                document.getElementById('select-mode-toggle').checked = false;
                document.querySelector('.store-grid').classList.remove('select-mode');
                clearAllSelections();
            }
            showToast('Site mode ON — click a card to open its store site', 'success');
        }
    });
    
    // Set up tabs
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            setFilter(e.target.dataset.filter, e.target);
        });
    });
    
    // Set up search bar
    const searchInput = document.getElementById('store-search');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            filterStores();
        });
    }

    // Sync All button — triggers sync for every store currently showing an active Sync Now button
    const syncAllBtn = document.getElementById('btn-sync-all');
    if (syncAllBtn) {
        syncAllBtn.addEventListener('click', triggerSyncAll);
    }
    
    // Auto refresh toggle
    const refreshToggle = document.getElementById('auto-refresh-toggle');
    refreshToggle.addEventListener('change', (e) => {
        state.autoRefresh = e.target.checked;
        if (state.autoRefresh) {
            startTimer();
        } else {
            clearInterval(state.timer);
            document.getElementById('countdown').textContent = '--';
        }
    });

    // Close Modals
    document.getElementById('modal-close').addEventListener('click', closeModal);
    document.getElementById('modal-overlay').addEventListener('click', (e) => {
        if (e.target.id === 'modal-overlay') closeModal();
    });
    document.getElementById('modal-central-close').addEventListener('click', closeCentralModal);
    document.getElementById('modal-central-overlay').addEventListener('click', (e) => {
        if (e.target.id === 'modal-central-overlay') closeCentralModal();
    });

    // Initial Fetch
    fetchAllData(true);
    startTimer();
});

// Timer for auto-refresh
function startTimer() {
    clearInterval(state.timer);
    state.countdown = state.refreshInterval;
    updateCountdownDisplay();
    
    state.timer = setInterval(() => {
        if (!state.autoRefresh) return;
        
        state.countdown--;
        updateCountdownDisplay();
        
        if (state.countdown <= 0) {
            fetchAllData(true); // useCache = true
            state.countdown = state.refreshInterval;
        }
    }, 1000);
}

function updateCountdownDisplay() {
    const minutes = Math.floor(state.countdown / 60);
    const seconds = state.countdown % 60;
    const formatted = minutes > 0 ? `${minutes}m ${seconds}s` : `${seconds}s`;
    document.getElementById('countdown').textContent = formatted;
}

// Concurrency-limited worker pool so 8 users don't flood Apache/XAMPP with 68x8 simultaneous requests
async function runWithConcurrency(items, concurrency, workerFn) {
    let index = 0;
    const workers = [];
    const limit = Math.min(concurrency, items.length);
    for (let i = 0; i < limit; i++) {
        workers.push((async () => {
            while (index < items.length) {
                const current = items[index++];
                await workerFn(current);
            }
        })());
    }
    await Promise.all(workers);
}

function hideLoadingOverlay() {
    const overlay = document.getElementById('loading-overlay');
    if (overlay && overlay.style.display !== 'none') {
        overlay.style.opacity = '0';
        overlay.style.transform = 'translateY(20px)';
        setTimeout(() => {
            overlay.style.visibility = 'hidden';
            overlay.style.display = 'none';
        }, 300);
    }
}

// Fetch Data
async function fetchAllData(useCache) {
    if (useCache) {
        // Fast path: 1 status call (shared 20s cache or 1.5s parallel probe) + 1 bulk cache call simultaneously
        const [, bulkResult] = await Promise.all([
            fetchStatus(false),
            fetchBulkCache()
        ]);

        // Re-apply sync button states now that both online status and cached match status are ready
        for (const code of Object.keys(state.stores)) {
            if (state.stores[code]._lastInfo) {
                updateMatchStatus(code, state.stores[code]._lastInfo);
            }
        }
        recountSyncTotals();
        hideLoadingOverlay();

        // Only fetch live for stores that had no cached row for this date
        const missing = bulkResult && bulkResult.missing ? bulkResult.missing : [];
        if (missing.length > 0) {
            await fetchLiveStores(missing);
        }
        return;
    }

    // Live Apply Filter path: fresh parallel ping first, then fetch each store + its central counts together
    await fetchStatus(true);
    const allCodes = Object.keys(state.stores);
    await fetchLiveStores(allCodes);
    hideLoadingOverlay();
}

async function fetchStatus(forceFresh = false) {
    try {
        const url = forceFresh ? `api/server_status.php?fresh=1&_t=${Date.now()}` : `api/server_status.php`;
        const response = await fetch(url);
        const data = await response.json();
        
        let onlineCount = 0;
        let offlineCount = 0;
        
        for (const [code, info] of Object.entries(data)) {
            if (!state.stores[code]) state.stores[code] = {};
            state.stores[code].online = info.online;
            
            if (info.online) onlineCount++;
            else offlineCount++;
            
            updateCardStatus(code);
        }
        
        document.getElementById('val-online').textContent = onlineCount;
        document.getElementById('val-offline').textContent = offlineCount;
        
    } catch (e) {
        console.error('Error fetching server status:', e);
    }
}

async function fetchBulkCache() {
    try {
        const response = await fetch(`api/bulk_cache.php?date=${state.date}&_t=${Date.now()}`);
        const data = await response.json();
        if (data && data.stores) {
            for (const [code, info] of Object.entries(data.stores)) {
                applyStoreData(code, info);
            }
        }
        return data;
    } catch (e) {
        console.error('Error fetching bulk cache:', e);
        return { stores: {}, missing: Object.keys(state.stores) };
    }
}

async function fetchCentralCounts(force = false) {
    try {
        const forceParam = force ? '&force=1' : '';
        const response = await fetch(`api/central_counts.php?date=${state.date}${forceParam}&_t=${Date.now()}`);
        const data = await response.json();
        return (data && !data.error && data.counts) ? data.counts : null;
    } catch (e) {
        console.error('Error fetching bulk central counts:', e);
        return null;
    }
}

async function fetchAndApplyCentralCounts(storeCodes, force = false) {
    const centralMap = await fetchCentralCounts(force);
    if (!centralMap) return;

    storeCodes.forEach(code => {
        const cInfo = centralMap[code];
        if (!cInfo) return;
        if (!state.stores[code]) state.stores[code] = {};
        const prev = state.stores[code]._lastInfo || {
            count: state.stores[code].count ?? null,
            store_alerts: state.stores[code].store_alerts ?? null,
            count_manager: state.stores[code].count_manager ?? null
        };
        applyStoreData(code, {
            ...prev,
            central_count: cInfo.central_count,
            central_alerts: cInfo.central_alerts,
            central_manager: cInfo.central_manager
        });
    });

    if (state.currentFilter !== 'all') {
        filterStores();
    }
}

function applyStoreData(code, info) {
    if (!info) return;
    if (!state.stores[code]) state.stores[code] = {};

    const prev = state.stores[code]._lastInfo || {};
    const merged = {
        ...prev,
        ...info,
        // Preserve already-fetched central counts if this update only carries store counts (null central)
        central_count: info.central_count !== null && info.central_count !== undefined
            ? info.central_count
            : (prev.central_count ?? null),
        central_alerts: info.central_alerts !== null && info.central_alerts !== undefined
            ? info.central_alerts
            : (prev.central_alerts ?? null),
        central_manager: info.central_manager !== null && info.central_manager !== undefined
            ? info.central_manager
            : (prev.central_manager ?? null)
    };

    state.stores[code].count = merged.count;
    state.stores[code].central_count = merged.central_count;
    state.stores[code].store_alerts = merged.store_alerts;
    state.stores[code].central_alerts = merged.central_alerts;
    state.stores[code].count_manager = merged.count_manager;
    state.stores[code].central_manager = merged.central_manager;
    state.stores[code]._lastInfo = merged;

    const countEl = document.getElementById(`count-${code}`);
    if (countEl) {
        const localText = merged.count !== null && merged.count !== undefined ? merged.count : '-';
        const centralText = merged.central_count !== null && merged.central_count !== undefined ? merged.central_count : '...';
        countEl.innerHTML = `<span class="inv-local">${localText}</span><span class="inv-divider">/</span><span class="inv-central">${centralText}</span>`;
        countEl.classList.remove('skeleton');
    }

    const alertsEl = document.getElementById(`alerts-${code}`);
    if (alertsEl) {
        const localAlert = merged.store_alerts !== null && merged.store_alerts !== undefined ? merged.store_alerts : '-';
        const centralAlert = merged.central_alerts !== null && merged.central_alerts !== undefined ? merged.central_alerts : '...';
        alertsEl.innerHTML = `<span class="alert-store">${localAlert}</span><span class="inv-divider">/</span><span class="alert-central">${centralAlert}</span>`;
        alertsEl.classList.remove('skeleton');
    }

    const handoverEl = document.getElementById(`handover-${code}`);
    if (handoverEl) {
        const storeManager = merged.count_manager !== null && merged.count_manager !== undefined ? merged.count_manager : '-';
        const centralManager = merged.central_manager !== null && merged.central_manager !== undefined ? merged.central_manager : '...';
        handoverEl.innerHTML = `<span class="inv-local">${storeManager}</span><span class="inv-divider">/</span><span class="inv-central">${centralManager}</span>`;
        handoverEl.classList.remove('skeleton');
    }

    // Update departmental sync times
    updateMiniSyncTime(code, 'inv', merged.last_entry);
    updateMiniSyncTime(code, 'alert', merged.last_alert);
    updateMiniSyncTime(code, 'mgr', merged.last_manager);

    // Update sync status if included
    if (merged.last_sync !== undefined) {
        state.stores[code].lastSync = merged.last_sync;
        state.stores[code].isBehind = merged.is_behind;
        state.stores[code].daysBehind = merged.days_behind;
        state.stores[code].isAhead = merged.is_ahead;
        updateCardStatus(code);
    }

    // Update Match Status & Sync button only once central counts have arrived
    if (merged.central_count !== null && merged.central_count !== undefined) {
        updateMatchStatus(code, merged);
    }
}

function recountSyncTotals() {
    let currentCount = 0;
    let behindCount = 0;
    let aheadCount = 0;

    for (const code of Object.keys(state.stores)) {
        const s = state.stores[code];
        if (s.lastSync !== undefined) {
            if (s.isAhead) aheadCount++;
            else if (s.isBehind) behindCount++;
            else currentCount++;
        }
    }

    document.getElementById('val-synced').textContent = currentCount;
    document.getElementById('val-behind').textContent = behindCount;
    document.getElementById('val-ahead').textContent = aheadCount;
}

async function fetchStoreWithRetry(url, maxRetries = 2) {
    let lastError;
    for (let attempt = 0; attempt <= maxRetries; attempt++) {
        try {
            const response = await fetch(url);
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            return await response.json();
        } catch (err) {
            lastError = err;
            if (attempt < maxRetries) {
                const delayMs = attempt === 0 ? 600 : 1500;
                await new Promise(resolve => setTimeout(resolve, delayMs));
            }
        }
    }
    throw lastError;
}

function formatCacheAge(ageSec) {
    if (ageSec === null || ageSec === undefined || isNaN(ageSec)) return '';
    if (ageSec < 60) return ` (updated ${ageSec}s ago)`;
    const mins = Math.floor(ageSec / 60);
    if (mins < 60) return ` (updated ${mins}m ago)`;
    const hrs = Math.floor(mins / 60);
    return ` (updated ${hrs}h ago)`;
}

async function fetchLiveStores(storeCodes, showSkeletons = true) {
    // Optionally show skeletons on target stores (skipped when updating live over visible cached data)
    if (showSkeletons) {
        storeCodes.forEach(code => {
            const el = document.getElementById(`count-${code}`);
            if (el) el.classList.add('skeleton');
        });
    }

    // Controlled concurrency (5 workers) keeps Server 20/17 stable under ~8 users and auto-retries transient drops
    await runWithConcurrency(storeCodes, 5, async (code) => {
        try {
            const offlineParam = (state.stores[code] && state.stores[code].online === false) ? '&skip_store=1' : '';
            const url = `api/store_invoice_count.php?store_code=${code}&date=${state.date}${offlineParam}&_t=${Date.now()}`;
            const data = await fetchStoreWithRetry(url, 2);
            const info = data[code];
            if (info) {
                applyStoreData(code, info);
            } else {
                const countEl = document.getElementById(`count-${code}`);
                if (countEl) countEl.classList.remove('skeleton');
            }
        } catch (e) {
            console.error(`Failed to fetch store ${code} after retries:`, e);
            const countEl = document.getElementById(`count-${code}`);
            if (countEl) countEl.classList.remove('skeleton');
        }
    });

    recountSyncTotals();
    if (state.currentFilter !== 'all') {
        filterStores();
    }
}

// Update UI
function updateCardStatus(code) {
    const card = document.getElementById(`card-${code}`);
    const dot = document.getElementById(`dot-${code}`);
    const statusText = document.getElementById(`status-text-${code}`);
    const syncTime = document.getElementById(`sync-time-${code}`);
    const syncBtn = document.getElementById(`btn-sync-${code}`);
    
    if (!card || !state.stores[code]) return;
    
    const s = state.stores[code];
    
    // Update Online/Offline
    if (s.online !== undefined) {
        dot.className = `dot ${s.online ? 'online' : 'offline'}`;
        statusText.textContent = s.online ? 'Online' : 'Offline';
        if (!s.online) {
            card.classList.add('status-offline');
            syncBtn.disabled = true;
            syncBtn.innerHTML = 'Offline';
        } else {
            card.classList.remove('status-offline');
        }
    }
    
    // Update Sync Status (visual indicators only — button is controlled by updateMatchStatus)
    if (s.lastSync !== undefined) {
        card.classList.remove('status-current', 'status-behind-1', 'status-behind-2');
        
        syncTime.textContent = s.lastSync ? s.lastSync : 'Never';
        
        if (!s.isBehind) {
            if (s.isAhead) {
                card.classList.add('status-behind-1');
                syncTime.style.color = 'var(--warning)';
            } else {
                card.classList.add('status-current');
                syncTime.style.color = 'var(--success)';
            }
        } else {
            if (s.daysBehind === 1) {
                card.classList.add('status-behind-1');
                syncTime.style.color = 'var(--warning)';
            } else {
                card.classList.add('status-behind-2');
                syncTime.style.color = 'var(--danger)';
            }
        }
        // Note: Sync button state is now set by updateMatchStatus()
    }
}

function setFilter(filterType, element) {
    state.currentFilter = filterType;
    
    // Remove active class from all tabs and cards
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.summary-card').forEach(b => b.classList.remove('active-filter'));
    
    if (element) {
        if (element.classList.contains('tab-btn')) {
            element.classList.add('active');
        } else {
            element.classList.add('active-filter');
            // If it's the "Total Stores" card, also light up "All Stores" tab
            if (filterType === 'all') {
                document.querySelector('.tab-btn[data-filter="all"]').classList.add('active');
            }
        }
    }
    
    filterStores();
}

function filterStores() {
    const filter = state.currentFilter;
    const cards = document.querySelectorAll('.store-card');
    const searchInput = document.getElementById('store-search');
    const searchTerm = searchInput ? searchInput.value.toLowerCase().trim() : '';
    
    cards.forEach(card => {
        let show = false;
        const code = card.id.replace('card-', '');
        const storeState = state.stores[code] || {};
        
        // 1. Check Category/Status Filter
        if (filter === 'all') {
            show = true;
        } else if (filter === 'status-online') {
            show = storeState.online === true;
        } else if (filter === 'status-offline') {
            show = storeState.online === false;
        } else if (filter === 'sync-current') {
            show = storeState.isBehind === false && !storeState.isAhead;
        } else if (filter === 'sync-ahead') {
            show = storeState.isAhead === true;
        } else if (filter === 'sync-behind') {
            show = storeState.isBehind === true;
        } else if (filter === 'status-matched') {
            show = storeState.isMatched === true;
        } else if (filter === 'status-not-matched') {
            show = storeState.isMatched === false;
        } else {
            // It's a region filter
            show = card.dataset.region === filter;
        }
        
        // 2. Check Search Filter (uses pre-cached code + name + IP)
        if (show && searchTerm) {
            const searchable = card.dataset.search || card.textContent.toLowerCase();
            if (!searchable.includes(searchTerm)) {
                show = false;
            }
        }
        
        card.style.display = show ? 'flex' : 'none';
    });
}

// Trigger sync for a single store (reusable by both individual card button and Sync All)
async function syncSingleStore(code) {
    const btn = document.getElementById(`btn-sync-${code}`);
    if (btn) {
        btn.classList.add('syncing');
        btn.disabled = true;
    }

    try {
        const res = await fetch('api/trigger_sync.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ store_code: code })
        });
        const data = await res.json();
        if (btn) btn.classList.remove('syncing');

        if (data.success) {
            await refreshSingleStore(code);
            return { success: true, data };
        } else {
            if (btn) btn.disabled = false;
            return { success: false, error: data.error || data.message || 'Sync failed' };
        }
    } catch (err) {
        if (btn) {
            btn.classList.remove('syncing');
            btn.disabled = false;
        }
        return { success: false, error: 'Network error during sync' };
    }
}

// Actions
function triggerSync(event, code, name) {
    event.stopPropagation(); // Prevent opening modal

    syncSingleStore(code).then(result => {
        if (result.success) {
            showToast(`Sync triggered successfully for ${name}`, 'success');
        } else {
            showToast(`Sync failed for ${name}: ${result.error}`, 'error');
        }
    });
}

// Sync All — triggers sync on every card that currently has an enabled Sync Now button
async function triggerSyncAll() {
    const syncAllBtn = document.getElementById('btn-sync-all');
    const labelEl = syncAllBtn ? syncAllBtn.querySelector('.btn-sync-all-text') : null;

    // Collect every store whose card currently has an active (enabled) Sync Now button
    const targets = [];
    document.querySelectorAll('.store-card').forEach(card => {
        const code = card.id.replace('card-', '');
        const btn = document.getElementById(`btn-sync-${code}`);
        if (btn && !btn.disabled && !btn.classList.contains('syncing')) {
            targets.push(code);
        }
    });

    if (targets.length === 0) {
        showToast('No stores currently need syncing (all online stores are matched)', 'success');
        return;
    }

    if (syncAllBtn) {
        syncAllBtn.disabled = true;
        syncAllBtn.classList.add('syncing');
    }

    let completed = 0;
    let succeeded = 0;
    let failed = 0;
    const total = targets.length;

    if (labelEl) labelEl.textContent = `Syncing 0/${total}...`;
    showToast(`Syncing ${total} store(s)...`, 'success');

    // Run 4 store syncs in parallel so Server 17 / stores stay stable
    await runWithConcurrency(targets, 4, async (code) => {
        const result = await syncSingleStore(code);
        if (result.success) succeeded++;
        else failed++;
        completed++;
        if (labelEl) labelEl.textContent = `Syncing ${completed}/${total}...`;
    });

    if (syncAllBtn) {
        syncAllBtn.disabled = false;
        syncAllBtn.classList.remove('syncing');
    }
    if (labelEl) labelEl.textContent = 'Sync All';

    if (failed === 0) {
        showToast(`✅ Sync All complete: ${succeeded}/${total} store(s) synced`, 'success');
    } else {
        showToast(`Sync All finished: ${succeeded} succeeded, ${failed} failed`, 'error');
    }
}

// Refresh data for a single store card after sync (1 combined request)
async function refreshSingleStore(code) {
    try {
        const countRes = await fetch(`api/store_invoice_count.php?store_code=${code}&date=${state.date}&_t=${Date.now()}`);
        const countData = await countRes.json();
        const info = countData[code];
        
        if (info) {
            applyStoreData(code, info);
            recountSyncTotals();
        }
    } catch (e) {
        console.error(`Error refreshing store ${code}:`, e);
        const btn = document.getElementById(`btn-sync-${code}`);
        if (btn) btn.disabled = false;
    }
}

function handleCardClick(event, code, name) {
    if (event.target.closest('button')) return; // Ignore sync button clicks
    if (event.target.closest('.card-select-checkbox')) return; // Ignore checkbox clicks
    
    // In site mode, open the store's web interface via auto-login proxy
    if (state.siteMode) {
        const card = document.getElementById(`card-${code}`);
        const ip = card ? card.dataset.ip : null;
        if (ip) {
            window.open(`http://${ip}/INV/login.php`, '_blank');
        } else {
            showToast(`No IP found for store ${code}`, 'error');
        }
        return;
    }
    
    // In select mode, clicking the card toggles selection
    if (state.selectMode) {
        toggleCardSelect(code);
        return;
    }
    
    const card = event.currentTarget;
    const rect = card.getBoundingClientRect();
    const x = event.clientX - rect.left;
    
    // Left half opens Central DB (Left Panel), Right half opens Store DB (Right Panel)
    if (x < rect.width / 2) {
        openCentralDetail(code, name);
    } else {
        openStoreDetail(code, name);
    }
}

function openCentralDetail(code, name) {
    const modal = document.getElementById('modal-central-overlay');
    document.getElementById('modal-central-store-name').textContent = `${code} - ${name} (Central Server 17)`;
    modal.classList.add('active');
    
    const tbody = document.getElementById('central-invoice-table-body');
    const totalCount = document.getElementById('central-total-count');
    const notGen = document.getElementById('central-not-gen');
    const testGen = document.getElementById('central-test-gen');
    const handover = document.getElementById('central-handover');
    const missing = document.getElementById('central-missing');
    
    tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Loading...</td></tr>';
    totalCount.textContent = '...';
    notGen.textContent = '...';
    testGen.textContent = '...';
    handover.textContent = '...';
    missing.textContent = '...';
    
    // Fetch Central Data (ERP)
    fetch(`api/central_detail.php?store_code=${code}&date=${state.date}`)
        .then(res => res.json())
        .then(centralData => {
            if (centralData.error) {
                throw new Error(centralData.error);
            }
            
            const erpCount = centralData.total_count || 0;
            const handoverCount = centralData.handover || 0;
            
            totalCount.textContent = erpCount;
            handover.textContent = handoverCount;
            
            // Now fetch Test Bill metrics from the STORE directly (as a live proxy)
            fetch(`api/store_invoice_count.php?store_code=${code}&date=${state.date}`)
                .then(res => res.json())
                .then(storeData => {
                    const storeInfo = storeData[code] || {};
                    const storeCount = storeInfo.count || 0;
                    
                    testGen.textContent = storeCount;
                    
                    // Calculation logic:
                    // Not Gen = ERP - Store
                    const diffNotGen = erpCount - storeCount;
                    notGen.textContent = diffNotGen > 0 ? diffNotGen : 0;
                    
                    // Missing = Store - Handover
                    const diffMissing = storeCount - handoverCount;
                    missing.textContent = diffMissing > 0 ? diffMissing : 0;
                })
                .catch(() => {
                    testGen.textContent = 'Error';
                    notGen.textContent = 'Error';
                    missing.textContent = 'Error';
                });

            if (centralData.invoices && centralData.invoices.length > 0) {
                tbody.innerHTML = centralData.invoices.map(inv => `
                    <tr>
                        <td>${inv.invno}</td>
                        <td>${parseFloat(inv.amt).toFixed(2)}</td>
                        <td>${inv.invdate}</td>
                        <td>${inv.invtime || inv.entry_time}</td>
                        <td>${inv.tillno}</td>
                        <td>${inv.cashier}</td>
                    </tr>
                `).join('');
            } else {
                tbody.innerHTML = '<tr><td colspan="6" class="empty-state">No invoices found for this date on Central.</td></tr>';
            }
        })
        .catch(err => {
            tbody.innerHTML = `<tr><td colspan="6" class="empty-state">Error loading details: ${err.message || 'Unknown error'}</td></tr>`;
            totalCount.textContent = 'Error';
            handover.textContent = 'Error';
        });
}

function openStoreDetail(code, name) {
    const modal = document.getElementById('modal-overlay');
    document.getElementById('modal-store-name').textContent = `${code} - ${name} (${state.date})`;
    modal.classList.add('active');
    
    const tbody = document.getElementById('invoice-table-body');
    const logBody = document.getElementById('log-table-body');
    const testGen = document.getElementById('store-test-gen');
    const handover = document.getElementById('store-handover');
    const alerts = document.getElementById('store-alerts');
    const amt = document.getElementById('store-amt');
    
    tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Loading...</td></tr>';
    logBody.innerHTML = '<tr><td colspan="4" class="empty-state">Loading...</td></tr>';
    testGen.textContent = '...';
    handover.textContent = '...';
    alerts.textContent = '...';
    amt.textContent = '...';
    
    // Fetch ONLY Store details (Strict separation)
    fetch(`api/store_detail.php?store_code=${code}&date=${state.date}`)
        .then(res => res.json())
        .then(data => {
            const countInv = data.count_invoices || 0;
            const countMan = data.count_manager || 0;
            const countAlerts = data.count_alerts || 0;
            const totalAmt = data.total_amt ? parseFloat(data.total_amt).toFixed(2) : '0.00';
            
            testGen.textContent = countInv;
            handover.textContent = countMan;
            alerts.textContent = countAlerts;
            amt.textContent = totalAmt;
            
            // Render Invoices
            if (data.invoices && data.invoices.length > 0) {
                tbody.innerHTML = data.invoices.map(inv => `
                    <tr>
                        <td>${inv.invno}</td>
                        <td>${parseFloat(inv.amt).toFixed(2)}</td>
                        <td>${inv.invdate}</td>
                        <td>${inv.entry_time}</td>
                        <td>${inv.tillno}</td>
                        <td>${inv.cashier}</td>
                    </tr>
                `).join('');
            } else {
                tbody.innerHTML = '<tr><td colspan="6" class="empty-state">No invoices found for this date.</td></tr>';
            }
            
            // Render Logs
            if (data.sync_log && data.sync_log.length > 0) {
                logBody.innerHTML = data.sync_log.map(log => {
                    const statusClass = log.status === 'success' ? 'value-success' : (log.status === 'failed' ? 'value-danger' : 'value-warning');
                    return `
                        <tr>
                            <td>${log.started_at}</td>
                            <td>${log.completed_at || '-'}</td>
                            <td class="${statusClass}">${log.status}</td>
                            <td>${log.records_synced}</td>
                        </tr>
                    `;
                }).join('');
            } else {
                logBody.innerHTML = '<tr><td colspan="4" class="empty-state">No manual sync history.</td></tr>';
            }
        })
        .catch(err => {
            tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Error loading details.</td></tr>';
            logBody.innerHTML = '<tr><td colspan="4" class="empty-state">Error loading history.</td></tr>';
        });
}

function closeModal() {
    document.getElementById('modal-overlay').classList.remove('active');
}

function closeCentralModal() {
    document.getElementById('modal-central-overlay').classList.remove('active');
}

// Toast System
function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    
    const icon = type === 'success' ? 
        '<svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>' : 
        '<svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
        
    toast.innerHTML = `
        ${icon}
        <div>${message}</div>
    `;
    
    container.appendChild(toast);
    

    // Trigger animation
    setTimeout(() => toast.classList.add('show'), 10);
    
    // Remove after 5 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}
function updateMiniSyncTime(code, type, fullTime) {
    const el = document.getElementById(`sync-time-${type}-${code}`);
    if (!el) return;
    
    if (!fullTime || fullTime === '0000-00-00 00:00:00' || fullTime === 'null') {
        el.textContent = '';
        return;
    }
    
    // Display the full datetime string
    el.textContent = fullTime;
    el.style.display = 'block';
}

function updateMatchStatus(code, info) {
    const el = document.getElementById(`match-status-${code}`);
    if (!el) return;

    // Strict comparison
    const invoicesMatch = (info.count !== null && info.count === info.central_count);
    const alertsMatch = (info.store_alerts !== null && info.store_alerts === info.central_alerts);
    const handoverMatch = (info.count_manager !== null && info.count_manager === info.central_manager);

    const isMatched = (invoicesMatch && alertsMatch && handoverMatch);
    
    // Save to state for filtering
    if (state.stores[code]) {
        state.stores[code].isMatched = isMatched;
    }

    if (isMatched) {
        el.textContent = 'Matched';
        el.className = 'match-status status-matched';
    } else {
        el.textContent = 'Not Matching';
        el.className = 'match-status status-mismatch';
    }

    // Feature 4: Conditional Sync Button — driven by match status
    const syncBtn = document.getElementById(`btn-sync-${code}`);
    const s = state.stores[code];
    if (syncBtn && s) {
        if (!s.online) {
            // Offline always shows disabled
            syncBtn.disabled = true;
            syncBtn.innerHTML = 'Offline';
        } else if (isMatched) {
            // Matched + Online = no sync needed
            syncBtn.disabled = true;
            syncBtn.innerHTML = 'Up to date';
        } else {
            // Not Matching + Online = show Sync Now
            syncBtn.disabled = false;
            syncBtn.innerHTML = `
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                Sync Now
                <div class="spinner"></div>
            `;
        }
    }
}

// Card Selection Functions
function toggleCardSelect(code) {
    const card = document.getElementById(`card-${code}`);
    const chk = document.getElementById(`chk-${code}`);
    if (!card || !chk) return;

    if (state.selectedCards.has(code)) {
        state.selectedCards.delete(code);
        card.classList.remove('selected');
        chk.checked = false;
    } else {
        state.selectedCards.add(code);
        card.classList.add('selected');
        chk.checked = true;
    }
    updateSelectedCount();
}

function clearAllSelections() {
    state.selectedCards.forEach(code => {
        const card = document.getElementById(`card-${code}`);
        const chk = document.getElementById(`chk-${code}`);
        if (card) card.classList.remove('selected');
        if (chk) chk.checked = false;
    });
    state.selectedCards.clear();
    updateSelectedCount();
}

function updateSelectedCount() {
    const countEl = document.getElementById('selected-count');
    if (!countEl) return;
    if (state.selectedCards.size > 0) {
        countEl.style.display = 'inline-block';
        countEl.textContent = `${state.selectedCards.size} selected`;
    } else {
        countEl.style.display = 'none';
    }
}
