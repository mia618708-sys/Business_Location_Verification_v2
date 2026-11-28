// Palu Business Location Recovery - Smooth In-Page Scraper Engine v4.0 (BPS Official Light Design System)
(function() {
    console.log('[Palu In-Page Scraper v4.0] Initialized with claim-lock distributed scraping support.');

    const DEFAULT_SERVER_URL = 'https://bps-verif-location.pinnhost.my.id' !== '__' + 'API_SERVER_URL' + '__' 
        ? 'https://bps-verif-location.pinnhost.my.id' 
        : 'https://bps-verif-location.pinnhost.my.id';

    const STORAGE_KEY = 'palu_scraper_server_url';
    const TOKEN_KEY = 'palu_scraper_token';
    const WORKER_ID_KEY = 'palu_worker_id';
    const APPEND_PALU_KEY = 'palu_scraper_append_palu';
    const MANUAL_AMBIGUITY_KEY = 'palu_scraper_manual_ambiguity';
    const EXTENSION_VERSION = '2.4.1';
    const workerPresence = globalThis.PaluWorkerPresence || Object.freeze({
        shouldSendHeartbeat: ({ queueLength, isRunning, isPaused }) => queueLength > 0 || isRunning || isPaused,
        resolveState: ({ isRunning, isPaused }) => isPaused ? 'paused' : (isRunning ? 'running' : 'ready'),
    });

    async function getOrCreateWorkerId() {
        const stored = await chrome.storage.local.get(WORKER_ID_KEY);
        if (stored[WORKER_ID_KEY]) return stored[WORKER_ID_KEY];
        // Generate a permanent worker UUID for this browser/extension install
        const id = 'worker_' + ([...Array(12)].map(() => Math.floor(Math.random() * 16).toString(16)).join(''));
        await chrome.storage.local.set({ [WORKER_ID_KEY]: id });
        return id;
    }

    async function getServerUrl() {
        const stored = await chrome.storage.local.get(STORAGE_KEY);
        const saved = stored[STORAGE_KEY];
        if (saved && saved.trim()) {
            return saved.trim().replace(/\/+$/, '');
        }
        return DEFAULT_SERVER_URL.replace(/\/+$/, '');
    }

    async function setServerUrl(url) {
        const clean = (url || DEFAULT_SERVER_URL).trim().replace(/\/+$/, '');
        await chrome.storage.local.set({ [STORAGE_KEY]: clean });
        return clean;
    }

    async function authorizedHeaders(extra = {}) {
        const stored = await chrome.storage.local.get(TOKEN_KEY);
        const token = stored[TOKEN_KEY];
        if (!token) throw new Error('EXTENSION_NOT_PAIRED');
        return { ...extra, Accept: 'application/json', Authorization: `Bearer ${token}` };
    }

    let queue = [];
    let currentIndex = 0;
    let isRunning = false;
    let isPaused = false;
    let isWaitingForConnection = false;
    let delaySeconds = 3;
    let scrapeMode = 'all'; // 'all' | 'pending' | 'not_found'
    let appendPaluToQuery = true;
    let manualAmbiguityMode = false;
    const deferredAmbiguousBusinessIds = new Set();
    let stats = { success: 0, failed: 0, total: 0 };
    const CONNECTION_RETRY_DELAY_MS = 5000;
    const REQUEST_TIMEOUT_MS = 15000;

    // Smart query cleaner for Google Maps search box
    function cleanPlaceQuery(rawName, appendPalu = true) {
        if (!rawName) return '';

        let name = rawName;

        // 1. If contains slash with company name, take primary place part
        if (name.includes('/')) {
            const parts = name.split('/');
            name = parts[0].trim();
        }

        // 2. Remove legal forms that confuse Google Maps search (PT, CV, UD, Tbk, etc.)
        name = name.replace(/(^|[\s,]+)(?:PT|CV|UD|Tbk|FA|Yayasan|Koperasi)\.?(?=\s|,|$)/gi, '$1');

        // 3. Remove extraneous symbols
        name = name.replace(/[^\w\s\.\-]/gi, ' ').replace(/\s+/g, ' ').trim();

        // 4. If query is too short or generic, append Palu
        if (appendPalu && !/\b(?:palu|sulteng)\b/i.test(name)) {
            name = `${name} Palu`;
        }

        return name;
    }

    function normalizeBusinessName(value) {
        return String(value || '')
            .normalize('NFKD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .replace(/(^|[\s,]+)(?:pt|cv|ud|tbk|fa|yayasan|koperasi)\.?(?=\s|,|$)/gi, '$1')
            .replace(/\b(?:kota\s+)?palu\b/gi, ' ')
            .replace(/[^a-z0-9]+/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function selectUniqueStrongResult(targetName, candidates) {
        const normalizedTarget = normalizeBusinessName(targetName);
        if (!normalizedTarget) {
            return null;
        }

        const exactMatches = candidates.filter((candidate) => (
            normalizeBusinessName(candidate?.title) === normalizedTarget
        ));

        return exactMatches.length === 1 ? exactMatches[0] : null;
    }

    function resolveAmbiguousHandling(isManualModeEnabled) {
        return isManualModeEnabled ? 'PAUSE_FOR_MANUAL' : 'SKIP_UNATTENDED';
    }

    function extractPreciseCoordinatesFromGoogleMapsUrl(rawUrl = window.location.href) {
        if (!rawUrl || typeof rawUrl !== 'string') {
            return null;
        }

        // Matches !3d<lat>!4d<lng>
        const placeMatch = rawUrl.match(/!3d(-?\d+(?:\.\d+)?)(?:!1m\d+)*!4d(-?\d+(?:\.\d+)?)/);
        if (!placeMatch || !placeMatch[1] || !placeMatch[2]) {
            return null;
        }

        const latitude = Number(placeMatch[1]);
        const longitude = Number(placeMatch[2]);
        if (!Number.isFinite(latitude) || !Number.isFinite(longitude) || latitude < -90 || latitude > 90 || longitude < -180 || longitude > 180) {
            return null;
        }

        return { latitude, longitude };
    }

    function classifyObservationSnapshot(snapshot) {
        if (!snapshot?.transitioned || snapshot.isDirections) {
            return 'RETRYABLE_STALE';
        }

        if (snapshot.title && snapshot.coordinates) {
            return 'DIRECT_PLACE';
        }

        if (snapshot.hasResultFeed) {
            return 'AMBIGUOUS_RESULTS';
        }

        return 'RETRYABLE_STALE';
    }

    function readVisibleResultCandidates() {
        return [...document.querySelectorAll('a[href*="/maps/place/"]')]
            .filter((anchor) => anchor.offsetParent !== null)
            .map((anchor) => ({
                anchor,
                title: (anchor.getAttribute('aria-label') || anchor.textContent || '').trim(),
            }))
            .filter((candidate) => candidate.title);
    }

    function readObservationSnapshot(previousUrl) {
        const titleEl = document.querySelector('h1.DUwDvf') || document.querySelector('.header-title-title');
        const title = titleEl?.innerText?.trim() || '';
        const candidates = readVisibleResultCandidates();

        return {
            isDirections: isDirectionsMode(),
            hasResultFeed: candidates.length > 0 || Boolean(document.querySelector('[role="feed"]')),
            title,
            coordinates: extractPreciseCoordinatesFromGoogleMapsUrl(window.location.href),
            transitioned: window.location.href !== previousUrl,
            candidates,
        };
    }

    async function waitForStableDirectPlace(previousUrl, targetName) {
        const timeoutMs = 10000;
        const intervalMs = 300;
        let elapsedMs = 0;
        let lastSignature = '';
        let stableSamples = 0;
        let openedMatchingResult = false;

        while (elapsedMs < timeoutMs) {
            await sleep(intervalMs);
            elapsedMs += intervalMs;

            const snapshot = readObservationSnapshot(previousUrl);
            const state = classifyObservationSnapshot(snapshot);

            if (state === 'DIRECT_PLACE') {
                const signature = `${snapshot.title}|${snapshot.coordinates.latitude}|${snapshot.coordinates.longitude}`;
                stableSamples = signature === lastSignature ? stableSamples + 1 : 1;
                lastSignature = signature;

                if (stableSamples >= 3) {
                    return snapshot;
                }

                continue;
            }

            stableSamples = 0;
            lastSignature = '';

            if (state === 'AMBIGUOUS_RESULTS') {
                const matchingResult = selectUniqueStrongResult(targetName, snapshot.candidates);
                if (matchingResult && !openedMatchingResult) {
                    openedMatchingResult = true;
                    addLog(`✓ Hasil tepat dan unik ditemukan: “${matchingResult.title}”. Membuka titik usaha...`, '#306900');
                    matchingResult.anchor.click();
                    continue;
                }

                if (!matchingResult && elapsedMs >= 2500) {
                    const ambiguousError = new Error('Hasil Google Maps ambigu; tidak ada satu kandidat dengan nama yang cocok tepat dan unik.');
                    ambiguousError.ambiguous = true;
                    throw ambiguousError;
                }
            }
        }

        const noCoordError = new Error('Google Maps tidak menghasilkan satu titik usaha yang stabil.');
        noCoordError.noCoord = true;
        throw noCoordError;
    }

    function formatTime() {
        const d = new Date();
        return `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}:${String(d.getSeconds()).padStart(2, '0')}`;
    }

    // Inject Redesigned Floating Control Box on Google Maps (Official BPS Unified Light Palette)
    async function injectFloatingUI() {
        if (document.getElementById('palu-scraper-box')) return;

        const storedQueryPreference = await chrome.storage.local.get(APPEND_PALU_KEY);
        appendPaluToQuery = storedQueryPreference[APPEND_PALU_KEY] !== false;
        const storedManualPreference = await chrome.storage.local.get(MANUAL_AMBIGUITY_KEY);
        manualAmbiguityMode = storedManualPreference[MANUAL_AMBIGUITY_KEY] === true;

        // Inject custom CSS fonts & animation
        const style = document.createElement('style');
        style.id = 'palu-scraper-styles';
        style.innerHTML = `
            @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap');
            
            @keyframes paluPulse {
                0%, 100% { opacity: 1; transform: scale(1); }
                50% { opacity: 0.4; transform: scale(0.85); }
            }
            @keyframes paluStripes {
                from { background-position: 1rem 0; }
                to { background-position: 0 0; }
            }
            .palu-stripes {
                background-image: linear-gradient(45deg, rgba(255, 255, 255, 0.3) 25%, transparent 25%, transparent 50%, rgba(255, 255, 255, 0.3) 50%, rgba(255, 255, 255, 0.3) 75%, transparent 75%, transparent);
                background-size: 1rem 1rem;
                animation: paluStripes 1s linear infinite;
            }
            .palu-scrollbar::-webkit-scrollbar {
                width: 5px;
            }
            .palu-scrollbar::-webkit-scrollbar-track {
                background: #F1F9FD;
            }
            .palu-scrollbar::-webkit-scrollbar-thumb {
                background: #BDD0DB;
                border-radius: 4px;
            }
            .palu-scrollbar::-webkit-scrollbar-thumb:hover {
                background: #8EA2AD;
            }
            .palu-tooltip-container {
                position: relative;
                display: inline-flex;
                align-items: center;
                cursor: pointer;
            }
            .palu-custom-tooltip {
                visibility: hidden;
                opacity: 0;
                position: absolute;
                bottom: calc(100% + 8px);
                left: 50%;
                transform: translateX(-50%) translateY(4px);
                width: 230px;
                background: #001E2F;
                color: #FFFFFF;
                padding: 9px 11px;
                border-radius: 9px;
                font-size: 10px;
                line-height: 1.45;
                box-shadow: 0 12px 28px -4px rgba(0, 30, 47, 0.38), 0 0 0 1px rgba(255, 255, 255, 0.12);
                z-index: 1000;
                pointer-events: none;
                transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s;
                text-align: left;
                font-weight: 400;
            }
            .palu-custom-tooltip::after {
                content: '';
                position: absolute;
                top: 100%;
                left: 50%;
                transform: translateX(-50%);
                border-width: 5px;
                border-style: solid;
                border-color: #001E2F transparent transparent transparent;
            }
            .palu-tooltip-container:hover .palu-custom-tooltip {
                visibility: visible;
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
            .palu-custom-select {
                position: relative;
                user-select: none;
            }
            .palu-select-trigger {
                width: 100%;
                background: #F1F9FD;
                color: #001E2F;
                border: 1px solid #DDE8ED;
                padding: 4.5px 7px;
                border-radius: 7px;
                font-size: 10px;
                font-weight: 700;
                font-family: inherit;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 4px;
                cursor: pointer;
                outline: none;
                transition: all 0.15s ease;
                box-shadow: 0 1px 2px rgba(0, 30, 47, 0.03);
                box-sizing: border-box;
            }
            .palu-select-trigger:hover {
                background: #E5F3FA;
                border-color: #BDD0DB;
            }
            .palu-custom-select.active .palu-select-trigger {
                background: #E5F3FA;
                border-color: #006194;
                color: #006194;
                box-shadow: 0 0 0 2px rgba(0, 97, 148, 0.15);
            }
            .palu-select-arrow {
                transition: transform 0.2s ease;
                flex-shrink: 0;
            }
            .palu-custom-select.active .palu-select-arrow {
                transform: rotate(180deg);
                stroke: #006194;
            }
            .palu-select-menu {
                display: none;
                position: absolute;
                top: calc(100% + 4px);
                left: 0;
                width: 100%;
                min-width: 100%;
                background: #FFFFFF;
                border: 1px solid #DDE8ED;
                border-radius: 9px;
                box-shadow: 0 12px 28px -4px rgba(0, 30, 47, 0.22), 0 0 0 1px rgba(221, 232, 237, 0.85);
                padding: 3px;
                z-index: 10000;
                max-height: 160px;
                overflow-y: auto;
                box-sizing: border-box;
            }
            .palu-custom-select.active .palu-select-menu {
                display: block;
                animation: paluMenuFade 0.12s ease-out;
            }
            @keyframes paluMenuFade {
                from { opacity: 0; transform: translateY(3px); }
                to { opacity: 1; transform: translateY(0); }
            }
            .palu-select-option {
                padding: 4.5px 7px;
                border-radius: 6px;
                font-size: 9.5px;
                font-weight: 600;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 5px;
                color: #001E2F;
                transition: all 0.12s ease;
                white-space: nowrap;
            }
            .palu-select-option:hover {
                background: #F1F9FD;
                color: #006194;
            }
            .palu-select-option.selected {
                background: #DDF2FC;
                color: #006194;
                font-weight: 700;
            }
        `;
        document.head.appendChild(style);

        const box = document.createElement('div');
        box.id = 'palu-scraper-box';
        box.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999999;
            background: #FFFFFF;
            color: #001E2F;
            border-radius: 16px;
            box-shadow: 0 20px 45px -12px rgba(0, 30, 47, 0.22), 0 0 0 1px rgba(221, 232, 237, 0.9);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            font-size: 12px;
            width: 360px;
            overflow: hidden;
            border: 1px solid #DDE8ED;
        `;

        box.innerHTML = `
            <!-- Header Section (BPS Official Style) -->
            <div style="background: #F1F9FD; padding: 12px 14px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #DDE8ED;">
                <div style="display: flex; align-items: center; gap: 9px;">
                    <div style="width: 28px; height: 28px; background: linear-gradient(135deg, #006194, #007EBE); border-radius: 8px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 6px rgba(0, 97, 148, 0.25); color: #FFFFFF;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <circle cx="12" cy="12" r="6"></circle>
                            <circle cx="12" cy="12" r="2"></circle>
                        </svg>
                    </div>
                    <div>
                        <div style="font-weight: 800; color: #001E2F; font-size: 13px; letter-spacing: -0.01em;">BPS Palu Scraper</div>
                        <div style="font-size: 9.5px; color: #607887; margin-top: -1px;">Spatial Engine · Extension v${EXTENSION_VERSION}</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <button id="palu-btn-refresh-queue" title="Sinkronkan antrean dengan Server" style="background: #FFFFFF; border: 1px solid #DDE8ED; color: #006194; cursor: pointer; border-radius: 7px; padding: 3px 8px; font-size: 10px; font-weight: 700; display: flex; align-items: center; gap: 4px; box-shadow: 0 1px 2px rgba(0, 30, 47, 0.04); transition: all 0.2s;">
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
                        Sync
                    </button>
                    <div id="palu-status-badge" style="background: #F1F9FD; border: 1px solid #DDE8ED; color: #607887; font-size: 9.5px; font-weight: 700; padding: 2.5px 8px; border-radius: 9999px; display: flex; align-items: center; gap: 4px; letter-spacing: 0.03em;">
                        <span id="palu-status-dot" style="width: 6px; height: 6px; border-radius: 50%; background: #607887;"></span>
                        <span id="palu-status-text">STANDBY</span>
                    </div>
                </div>
            </div>

            <!-- Server API Bar -->
            <div style="background: #F7FBFD; padding: 6px 10px; margin: 10px 12px 0 12px; border-radius: 8px; border: 1px solid #DDE8ED; display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                <div style="display: flex; align-items: center; gap: 5px; flex: 1; overflow: hidden;">
                    <span style="font-size: 9.5px; color: #607887; font-weight: 700; white-space: nowrap;">API:</span>
                    <input id="palu-server-url-input" type="text" value="${DEFAULT_SERVER_URL}" style="background: transparent; border: none; color: #006194; font-size: 10.5px; font-family: 'JetBrains Mono', monospace; font-weight: 600; flex: 1; outline: none; width: 100%;" title="URL Server Backend Laravel">
                </div>
                <button id="palu-btn-save-server" title="Simpan URL Server" style="background: #006194; color: #ffffff; border: none; border-radius: 6px; padding: 2.5px 8px; font-size: 9.5px; font-weight: 700; cursor: pointer; white-space: nowrap;">
                    Simpan
                </button>
            </div>

            <!-- Body Container -->
            <div style="padding: 10px 12px 12px 12px; display: flex; flex-direction: column; gap: 10px;">
                
                <!-- Target Usaha Card -->
                <div style="background: #F1F9FD; padding: 10px 12px; border-radius: 10px; border: 1px solid #DDE8ED;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 3px;">
                        <span style="font-size: 9px; font-weight: 700; color: #607887; text-transform: uppercase; letter-spacing: 0.05em;">TARGET SAAT INI</span>
                        <span id="palu-current-id" style="font-size: 10px; color: #006194; background: #DDF2FC; border: 1px solid #93CCFF; padding: 1px 6px; border-radius: 5px; font-family: 'JetBrains Mono', monospace; font-weight: 700;">-</span>
                    </div>
                    <div id="palu-current-original-name" style="color: #001E2F; font-weight: 800; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        Memuat data usaha...
                    </div>
                    <div style="margin-top: 5px; padding-top: 5px; border-top: 1px dashed #DDE8ED; display: flex; align-items: center; gap: 5px;">
                        <span style="font-size: 9.5px; color: #607887; font-weight: 600;">Query:</span>
                        <span id="palu-current-query" style="color: #006194; font-family: 'JetBrains Mono', monospace; font-size: 10.5px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            -
                        </span>
                    </div>
                </div>

                <!-- Progress Section -->
                <div style="background: #FFFFFF; padding: 10px 12px; border-radius: 10px; border: 1px solid #DDE8ED; box-shadow: 0 1px 3px rgba(0, 30, 47, 0.02);">
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 10.5px; color: #526A78; margin-bottom: 6px;">
                        <span id="palu-progress-label" style="font-weight: 700;">Proses Ekstraksi</span>
                        <span id="palu-queue-count" style="color: #006194; font-weight: 800; font-family: 'JetBrains Mono', monospace;">0 / 0</span>
                    </div>

                    <!-- Progress Bar Track -->
                    <div style="width: 100%; height: 7px; background: #E2ECF0; border-radius: 9999px; overflow: hidden; position: relative;">
                        <div id="palu-progress-bar" class="palu-stripes" style="width: 0%; height: 100%; background: linear-gradient(90deg, #006194, #0093DD); border-radius: 9999px; transition: width 0.3s ease;"></div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 10px; color: #607887; margin-top: 7px; font-weight: 500;">
                        <span>Sukses: <strong id="palu-stat-success" style="color: #306900; font-weight: 700;">0</strong></span>
                        
                        <!-- Custom Compact Popover for Error -->
                        <div class="palu-tooltip-container">
                            <span style="border-bottom: 1px dashed #BA1A1A; color: #BA1A1A; font-weight: 600; display: inline-flex; align-items: center; gap: 3px;">
                                Error: <strong id="palu-stat-failed" style="color: #BA1A1A; font-weight: 700;">0</strong>
                                <svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="opacity: 0.8;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                            </span>
                            <div class="palu-custom-tooltip">
                                <div style="font-weight: 700; color: #FFB4AB; display: flex; align-items: center; gap: 4px; margin-bottom: 3px; font-size: 10.5px;">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                    Error Ekstraksi Teknis
                                </div>
                                <div style="color: #DDE8ED; font-size: 9.5px; line-height: 1.4;">
                                    Koordinat tidak terbaca saat pencarian. Data <strong>tetap PENDING</strong> di server &amp; otomatis diulang pada batch berikutnya.
                                </div>
                            </div>
                        </div>

                        <span>Progres: <strong id="palu-stat-percent" style="color: #001E2F; font-weight: 800; font-family: 'JetBrains Mono', monospace;">0%</strong></span>
                    </div>
                </div>

                <!-- Controls Toolbar (Custom BPS Dropdowns) -->
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-top: 2px;">
                    <!-- Row 1: Mode + Delay -->
                    <div style="display: flex; align-items: center; gap: 5px; width: 100%;">
                        <span style="font-size: 10px; color: #607887; font-weight: 700;">Mode:</span>
                        <div class="palu-custom-select" id="palu-mode-dropdown" style="flex: 1;">
                            <button type="button" class="palu-select-trigger">
                                <span class="palu-select-label">ALL</span>
                                <svg class="palu-select-arrow" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#607887" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </button>
                            <div class="palu-select-menu palu-scrollbar"></div>
                        </div>

                        <span style="font-size: 10px; color: #607887; font-weight: 700; margin-left: 2px;">Delay:</span>
                        <div class="palu-custom-select" id="palu-delay-dropdown" style="width: 58px;">
                            <button type="button" class="palu-select-trigger">
                                <span class="palu-select-label">3s</span>
                                <svg class="palu-select-arrow" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#607887" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </button>
                            <div class="palu-select-menu palu-scrollbar"></div>
                        </div>
                    </div>
                </div>

                <label for="palu-append-palu-checkbox" style="background: #F7FBFD; border: 1px solid #DDE8ED; border-radius: 7px; padding: 6px 9px; display: flex; align-items: center; gap: 7px; cursor: pointer; color: #314955; font-size: 9.5px; font-weight: 650;">
                    <input id="palu-append-palu-checkbox" type="checkbox" style="margin: 0; width: 13px; height: 13px; accent-color: #006194; cursor: pointer;">
                    <span>Tambahkan <strong>“Palu”</strong> di belakang query</span>
                </label>

                <label for="palu-manual-ambiguity-checkbox" style="background: #FFF8EE; border: 1px solid #F4D5A8; border-radius: 7px; padding: 6px 9px; display: flex; align-items: center; gap: 7px; cursor: pointer; color: #6B4100; font-size: 9.5px; font-weight: 650;">
                    <input id="palu-manual-ambiguity-checkbox" type="checkbox" style="margin: 0; width: 13px; height: 13px; accent-color: #ED8A1C; cursor: pointer;">
                    <span><strong>Mode Manual</strong> untuk hasil ambigu</span>
                </label>

                <!-- Worker ID Badge -->
                <div style="background: #F7FBFD; border: 1px solid #DDE8ED; border-radius: 7px; padding: 4px 9px; display: flex; align-items: center; gap: 5px;" title="ID unik perangkat/browser ini. PC lain dengan ID berbeda akan mengerjakan batch yang berbeda secara otomatis.">
                    <svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="#607887" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    <span style="font-size: 9px; color: #607887; font-weight: 600;">Worker:</span>
                    <span id="palu-worker-id" style="font-family: 'JetBrains Mono', monospace; font-size: 9px; color: #006194; font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">memuat...</span>
                </div>

                <!-- Start / Pause / Stop Buttons -->
                <div style="display: flex; align-items: center; gap: 8px;">

                    <div id="palu-controls-idle" style="display: flex; flex: 1;">
                        <button id="palu-btn-start-auto" style="
                            width: 100%;
                            background: linear-gradient(135deg, #006194, #007EBE);
                            color: #ffffff;
                            border: none;
                            padding: 8px 12px;
                            border-radius: 8px;
                            font-weight: 700;
                            cursor: pointer;
                            font-size: 11.5px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            gap: 5px;
                            box-shadow: 0 3px 8px rgba(0, 97, 148, 0.25);
                            transition: all 0.2s;
                        ">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                            Mulai Scraping
                        </button>
                    </div>

                    <div id="palu-controls-running" style="display: none; gap: 6px; flex: 1;">
                        <button id="palu-btn-pause" style="
                            flex: 1;
                            background: #ED8A1C;
                            color: #ffffff;
                            border: none;
                            padding: 7px;
                            border-radius: 8px;
                            font-weight: 700;
                            cursor: pointer;
                            font-size: 10.5px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            gap: 4px;
                            box-shadow: 0 2px 6px rgba(237, 138, 28, 0.25);
                        ">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16"></rect><rect x="14" y="4" width="4" height="16"></rect></svg>
                            Jeda
                        </button>
                        <button id="palu-btn-stop" style="
                            flex: 1;
                            background: #BA1A1A;
                            color: #ffffff;
                            border: none;
                            padding: 7px;
                            border-radius: 8px;
                            font-weight: 700;
                            cursor: pointer;
                            font-size: 10.5px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            gap: 4px;
                            box-shadow: 0 2px 6px rgba(186, 26, 26, 0.25);
                        ">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><rect x="4" y="4" width="16" height="16"></rect></svg>
                            Stop
                        </button>
                    </div>
                </div>

                <!-- Single Extract Manual Action -->

                <button id="palu-btn-manual-capture" style="
                    width: 100%;
                    background: #FFFFFF;
                    color: #526A78;
                    border: 1px solid #DDE8ED;
                    padding: 6px 10px;
                    border-radius: 8px;
                    font-weight: 600;
                    cursor: pointer;
                    font-size: 10.5px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    gap: 5px;
                    transition: all 0.2s;
                ">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" style="color: #ED8A1C;"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                    Ekstrak & Kirim Tempat yang Sedang Terbuka Ini
                </button>
            </div>

            <!-- Mini Console Log (Design System - Light Modern Seamless Palette) -->
            <div class="palu-scrollbar" style="
                background: #F7FBFD;
                height: 84px;
                padding: 8px 12px;
                overflow-y: auto;
                border-top: 1px solid #DDE8ED;
                font-family: 'JetBrains Mono', monospace;
                font-size: 10px;
                line-height: 1.5;
            ">
                <div id="palu-live-log-container" style="display: flex; flex-direction: column; gap: 3px;">
                    <div style="color: #526A78;">
                        <span style="color: #8EA2AD; font-weight: 600;">[${formatTime()}]</span> Menghubungkan ke API...
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(box);

        // Helper to setup custom BPS styled dropdowns
        function setupCustomSelect(containerId, options, initialValue, onSelect) {
            const container = document.getElementById(containerId);
            if (!container) return;
            const trigger = container.querySelector('.palu-select-trigger');
            const labelEl = container.querySelector('.palu-select-label');
            const menu = container.querySelector('.palu-select-menu');
            let currentValue = initialValue;

            function renderOptions() {
                menu.innerHTML = '';
                options.forEach(opt => {
                    const item = document.createElement('div');
                    const isSelected = String(opt.value) === String(currentValue);
                    item.className = 'palu-select-option' + (isSelected ? ' selected' : '');
                    item.innerHTML = `
                        <span>${opt.label}</span>
                        ${isSelected ? '<svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="#006194" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>' : ''}
                    `;
                    item.addEventListener('click', (e) => {
                        e.stopPropagation();
                        currentValue = opt.value;
                        labelEl.innerText = opt.label;
                        container.classList.remove('active');
                        renderOptions();
                        onSelect(opt.value, opt);
                    });
                    menu.appendChild(item);
                });
            }

            const initialOpt = options.find(o => String(o.value) === String(initialValue)) || options[0];
            if (initialOpt) labelEl.innerText = initialOpt.label;
            renderOptions();

            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                const wasActive = container.classList.contains('active');
                document.querySelectorAll('.palu-custom-select.active').forEach(el => el.classList.remove('active'));
                if (!wasActive) container.classList.add('active');
            });
        }

        // Close custom selects when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.palu-custom-select')) {
                document.querySelectorAll('.palu-custom-select.active').forEach(el => el.classList.remove('active'));
            }
        });

        // Setup Custom Mode Dropdown
        const modeOptions = [
            { value: 'all', label: 'ALL' },
            { value: 'pending', label: 'PENDING' },
            { value: 'no_coord_x1', label: 'No Coord ×1' },
            { value: 'no_coord_x2', label: 'No Coord ×2' },
            { value: 'no_coord_any', label: 'No Coord (ALL)' },
            { value: 'not_found', label: 'NOT_FOUND' },
        ];
        setupCustomSelect('palu-mode-dropdown', modeOptions, scrapeMode, (val, opt) => {
            scrapeMode = val || 'all';
            addLog(`Mode diubah ke: ${opt.label}. Klik Sync untuk memuat batch baru.`, '#8E4E00');
        });

        // Setup Custom Delay Dropdown
        const delayOptions = [
            { value: 1, label: '1s' },
            { value: 2, label: '2s' },
            { value: 3, label: '3s' },
            { value: 5, label: '5s' },
        ];
        setupCustomSelect('palu-delay-dropdown', delayOptions, delaySeconds, (val) => {
            delaySeconds = parseInt(val, 10) || 3;
            addLog(`Delay diubah ke: ${val}s.`, '#006194');
        });

        const appendPaluCheckbox = document.getElementById('palu-append-palu-checkbox');
        if (appendPaluCheckbox) {
            appendPaluCheckbox.checked = appendPaluToQuery;
            appendPaluCheckbox.addEventListener('change', async () => {
                appendPaluToQuery = appendPaluCheckbox.checked;
                try {
                    await chrome.storage.local.set({ [APPEND_PALU_KEY]: appendPaluToQuery });
                } catch (error) {
                    setStatusBadge('RELOAD TAB', '#FFDAD6', '#FFB4AB', '#BA1A1A');
                    addLog('⚠️ Extension baru saja diperbarui. Refresh tab Google Maps satu kali agar context aktif kembali.', '#BA1A1A');
                    return;
                }
                updateUI();
                addLog(
                    appendPaluToQuery
                        ? '✓ Kata “Palu” akan ditambahkan ke query.'
                        : 'ℹ️ Query akan memakai nama usaha apa adanya.',
                    appendPaluToQuery ? '#306900' : '#006194'
                );
            });
        }

        const manualAmbiguityCheckbox = document.getElementById('palu-manual-ambiguity-checkbox');
        if (manualAmbiguityCheckbox) {
            manualAmbiguityCheckbox.checked = manualAmbiguityMode;
            manualAmbiguityCheckbox.addEventListener('change', async () => {
                manualAmbiguityMode = manualAmbiguityCheckbox.checked;
                try {
                    await chrome.storage.local.set({ [MANUAL_AMBIGUITY_KEY]: manualAmbiguityMode });
                } catch (error) {
                    setStatusBadge('RELOAD TAB', '#FFDAD6', '#FFB4AB', '#BA1A1A');
                    addLog('⚠️ Extension baru saja diperbarui. Refresh tab Google Maps satu kali agar context aktif kembali.', '#BA1A1A');
                    return;
                }
                addLog(
                    manualAmbiguityMode
                        ? '👤 Mode Manual ON — hasil ambigu akan dijeda untuk dipilih.'
                        : '🤖 Mode Manual OFF — hasil ambigu akan dilewati otomatis.',
                    manualAmbiguityMode ? '#8E4E00' : '#006194'
                );
            });
        }

        // Bind buttons
        document.getElementById('palu-btn-start-auto').addEventListener('click', startInPageScraping);
        document.getElementById('palu-btn-pause').addEventListener('click', togglePause);
        document.getElementById('palu-btn-stop').addEventListener('click', stopScraping);
        document.getElementById('palu-btn-manual-capture').addEventListener('click', captureSingleManual);
        document.getElementById('palu-btn-refresh-queue').addEventListener('click', () => {
            deferredAmbiguousBusinessIds.clear();
            fetchQueueFromApi();
        });

        const saveServerBtn = document.getElementById('palu-btn-save-server');
        const serverInput = document.getElementById('palu-server-url-input');
        if (saveServerBtn && serverInput) {
            serverInput.value = await getServerUrl();
            saveServerBtn.addEventListener('click', async () => {
                const newUrl = await setServerUrl(serverInput.value);
                serverInput.value = newUrl;
                addLog(`✓ Server URL disimpan: ${newUrl}`, '#306900');
                fetchQueueFromApi();
            });
            serverInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    saveServerBtn.click();
                }
            });
        }

        fetchQueueFromApi();
    }

    function addLog(msg, color = '#001E2F') {
        const container = document.getElementById('palu-live-log-container');
        if (container) {
            const row = document.createElement('div');
            row.style.color = color;
            row.innerHTML = `<span style="color: #8EA2AD; font-weight: 600;">[${formatTime()}]</span> ${msg}`;
            container.appendChild(row);

            const scrollable = container.parentElement;
            if (scrollable) {
                scrollable.scrollTop = scrollable.scrollHeight;
            }
        }
        console.log('[Palu Scraper]', msg);
    }

    function classifyScraperFailure(error, isOnline = navigator.onLine !== false) {
        const status = Number(error?.status || 0);
        const errorName = String(error?.name || '');
        const message = String(error?.message || '');
        const hasNetworkMessage = /failed to fetch|networkerror|network request failed|load failed|request timed out|timeout/i.test(message);

        if (!isOnline || error?.retryable === true || errorName === 'AbortError' || status === 429 || status >= 500 || hasNetworkMessage) {
            return 'retry';
        }

        return 'fail';
    }

    async function fetchJson(url, options = {}, timeoutMs = REQUEST_TIMEOUT_MS) {
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), timeoutMs);

        try {
            const response = await fetch(url, {
                ...options,
                headers: await authorizedHeaders(options.headers || {}),
                signal: controller.signal,
            });
            let json = null;

            try {
                json = await response.json();
            } catch (parseError) {
                const error = new Error(`Respons API tidak valid (HTTP ${response.status}).`);
                error.status = response.status;
                error.retryable = response.status >= 500;
                throw error;
            }

            if (!response.ok) {
                const error = new Error(json?.message || `API mengembalikan HTTP ${response.status}.`);
                error.status = response.status;
                if (response.status === 401 || response.status === 403) {
                    isRunning = false;
                    isPaused = true;
                    setStatusBadge('PAIRING', '#FDE8CD', '#F9C98F', '#8E4E00');
                    addLog('Extension perlu dihubungkan ulang melalui menu Scraper Bridge.', '#8E4E00');
                    if (response.status === 401) await chrome.storage.local.remove(TOKEN_KEY);
                }
                throw error;
            }

            return json;
        } finally {
            clearTimeout(timeoutId);
        }
    }

    function setConnectionWaitingUI() {
        const progressLabel = document.getElementById('palu-progress-label');
        if (progressLabel) progressLabel.innerText = 'Koneksi terputus — menunggu...';
        setStatusBadge('WAITING NET', '#FDE8CD', '#F9C98F', '#8E4E00');
    }

    function setConnectionRecoveredUI() {
        const progressLabel = document.getElementById('palu-progress-label');
        if (progressLabel) progressLabel.innerText = 'Proses Ekstraksi';
        setStatusBadge('RUNNING', '#DDF2FC', '#93CCFF', '#006194');
    }

    async function waitForApiConnection(serverUrl, businessId) {
        isWaitingForConnection = true;
        setConnectionWaitingUI();
        addLog(`📡 Koneksi terputus. Item #${businessId} dijeda otomatis dan tidak dihitung gagal.`, '#8E4E00');

        const workerId = await getOrCreateWorkerId();
        let attempts = 0;
        while (isRunning) {
            if (isPaused) {
                await sleep(600);
                continue;
            }

            attempts++;
            try {
                const json = await fetchJson(`${serverUrl}/api/v1/search-assistant/my-batch?worker_id=${encodeURIComponent(workerId)}`, {}, 8000);
                if (json.success && Array.isArray(json.data?.items)) {
                    const isStillPending = json.data.items.some(item => Number(item.business_id) === Number(businessId));

                    isWaitingForConnection = false;
                    setConnectionRecoveredUI();
                    addLog('✓ Koneksi API pulih. Scraper melanjutkan otomatis.', '#306900');

                    return { alreadyStored: !isStillPending };
                }
            } catch (error) {
                if (attempts === 1 || attempts % 6 === 0) {
                    addLog(`⏳ API belum terjangkau. Coba lagi otomatis dalam ${CONNECTION_RETRY_DELAY_MS / 1000} detik...`, '#8E4E00');
                }
            }

            await sleep(CONNECTION_RETRY_DELAY_MS);
        }

        isWaitingForConnection = false;
        return null;
    }

    async function fetchQueueFromApi() {
        const serverUrl = await getServerUrl();
        const workerId = await getOrCreateWorkerId();

        // Update worker ID display in widget
        const workerEl = document.getElementById('palu-worker-id');
        if (workerEl) workerEl.innerText = workerId;

        addLog(`Sinkronisasi dengan ${serverUrl} (Mode: ${scrapeMode.toUpperCase()})...`, '#006194');

        try {
            const url = `${serverUrl}/api/v1/search-assistant/queue?limit=2000&mode=${scrapeMode}&worker_id=${encodeURIComponent(workerId)}&claim=true`;
            const json = await fetchJson(url);

            if (json.success && json.data?.items) {
                queue = json.data.items.filter((item) => !deferredAmbiguousBusinessIds.has(Number(item.business_id)));
                currentIndex = 0;
                stats = { success: 0, failed: 0, total: queue.length };
                updateUI();

                const deferredCount = json.data.items.length - queue.length;
                if (deferredCount > 0) {
                    addLog(`↷ ${deferredCount} item ambigu dilewati untuk sisa sesi otomatis ini.`, '#8E4E00');
                }

                const activeWorkers = json.data.active_workers || 1;
                const totalDb = json.data.total_unmapped_database
                    ? ` (dari total ${Number(json.data.total_unmapped_database).toLocaleString('id-ID')} usaha belum terpetakan)`
                    : '';

                if (queue.length > 0) {
                    document.getElementById('palu-current-id').innerText = `ID: BPS-${queue[0].business_id}`;
                    document.getElementById('palu-current-original-name').innerText = queue[0].name;
                    document.getElementById('palu-current-query').innerText = cleanPlaceQuery(queue[0].name, appendPaluToQuery);

                    const modeTotal = json.data.total_mode_available ?? json.data.total_unmapped_database ?? 0;
                    const modeTotalStr = modeTotal
                        ? ` (dari ${Number(modeTotal).toLocaleString('id-ID')} tersedia di mode ini)`
                        : '';
                    addLog(`✓ Batch ${queue.length} antrean diklaim & dimuat${modeTotalStr}.`, '#306900');
                    if (activeWorkers > 1) {
                        addLog(`👥 ${activeWorkers} worker aktif bersamaan — setiap PC scraping bagian berbeda ✓`, '#306900');
                    }
                    setStatusBadge('READY', '#E5F5D9', '#BDE49F', '#306900');
                    startRemoteCommandPolling();
                } else {
                    stopRemoteCommandPolling();
                    document.getElementById('palu-current-id').innerText = '-';

                    const modeLabels = {
                        all: 'Semua usaha telah memiliki koordinat',
                        pending: 'Tidak ada data PENDING (belum pernah discraping)',
                        no_coord_x1: 'Tidak ada data No Coord ×1',
                        no_coord_x2: 'Tidak ada data No Coord ×2',
                        no_coord_any: 'Tidak ada data No Coord sama sekali',
                        not_found: 'Tidak ada data NOT_FOUND',
                    };
                    const emptyMsg = modeLabels[scrapeMode] || 'Tidak ada data untuk mode ini';
                    document.getElementById('palu-current-original-name').innerText = emptyMsg;
                    document.getElementById('palu-current-query').innerText = 'Antrean Kosong';

                    const isAllDone = scrapeMode === 'all';
                    addLog(
                        isAllDone
                            ? '✓ Terhubung. Semua data usaha telah berlokasi di database.'
                            : `ℹ️ 0 antrean — ${emptyMsg}.`,
                        isAllDone ? '#306900' : '#8E4E00'
                    );
                    setStatusBadge(isAllDone ? 'STANDBY' : 'READY', '#F1F9FD', '#DDE8ED', '#607887');
                }
                return true;
            } else {
                addLog(`⚠️ Respon gagal: ${json.message || 'Error'}`, '#BA1A1A');
            }
        } catch (e) {
            addLog(`✕ Gagal koneksi ke ${serverUrl}. Periksa koneksi/URL!`, '#BA1A1A');
            setStatusBadge('OFFLINE', '#FFDAD6', '#FFB4AB', '#BA1A1A');
        }

        return false;
    }

    function updateUI() {
        const queueCountEl = document.getElementById('palu-queue-count');
        const statSuccessEl = document.getElementById('palu-stat-success');
        const statFailedEl = document.getElementById('palu-stat-failed');
        const statPercentEl = document.getElementById('palu-stat-percent');
        const progressBarEl = document.getElementById('palu-progress-bar');
        const currentIdEl = document.getElementById('palu-current-id');
        const currentNameEl = document.getElementById('palu-current-original-name');
        const currentQueryEl = document.getElementById('palu-current-query');

        if (queueCountEl) queueCountEl.innerText = `${currentIndex} / ${queue.length} Data`;
        if (statSuccessEl) statSuccessEl.innerText = stats.success;
        if (statFailedEl) statFailedEl.innerText = stats.failed;

        const percent = queue.length > 0 ? Math.round((currentIndex / queue.length) * 100) : 0;
        if (statPercentEl) statPercentEl.innerText = `${percent}%`;
        if (progressBarEl) progressBarEl.style.width = `${percent}%`;

        if (queue[currentIndex]) {
            if (currentIdEl) currentIdEl.innerText = `ID: BPS-${queue[currentIndex].business_id}`;
            if (currentNameEl) currentNameEl.innerText = queue[currentIndex].name;
            if (currentQueryEl) currentQueryEl.innerText = cleanPlaceQuery(queue[currentIndex].name, appendPaluToQuery);
        }
    }

    // =========================================================
    // DIRECTIONS MODE DETECTION & AUTO-ESCAPE HELPERS
    // =========================================================

    function isDirectionsMode() {
        // URL-based detection: /dir/ or /maps/dir/
        if (/\/dir\//.test(window.location.href)) return true;
        if (/\/maps\/dir\//.test(window.location.href)) return true;
        // DOM-based detection: directions input fields present
        if (document.querySelector('input[aria-label*="Rute"]')) return true;
        if (document.querySelector('input[aria-label*="Route"]')) return true;
        if (document.querySelector('input[aria-label*="Direction"]')) return true;
        if (document.querySelector('.directions-travel-mode-icon')) return true;
        if (document.querySelector('[data-fieldid="directions-travel-mode"]')) return true;
        // Directions toolbar (mode selectors like bicycle, car, etc.) is visible
        const dirPanel = document.querySelector('.m6QErb[role="dialog"]') || document.querySelector('.vmWMNd');
        if (dirPanel) return true;
        return false;
    }

    async function escapeDirectionsMode(attempt = 1) {
        if (!isDirectionsMode()) return; // Already fine

        addLog(`⚠️ Terdeteksi mode Rute/Directions (percobaan ${attempt}). Menutup otomatis...`, '#8E4E00');

        // Strategy 1: Click the X close button on directions panel
        const closeSelectors = [
            'button[aria-label="Tutup petunjuk arah"]',
            'button[aria-label="Close directions"]',
            'button.VfPpkd-icon-LgbsSe[aria-label]',  // generic icon button near directions header
            'button[jsaction*="closeDirections"]',
            '.VfPpkd-Bz112c-LgbsSe[aria-label*="Tutup"]',
            '.VfPpkd-Bz112c-LgbsSe[aria-label*="Close"]',
        ];
        for (const sel of closeSelectors) {
            const btn = document.querySelector(sel);
            if (btn) {
                btn.click();
                await sleep(1000);
                if (!isDirectionsMode()) {
                    addLog('✓ Mode Rute berhasil ditutup via tombol X.', '#306900');
                    return;
                }
            }
        }

        // Strategy 2: Navigate to base Google Maps URL preserving current city center
        if (isDirectionsMode()) {
            addLog('🔄 Menavigasi ulang ke mode pencarian normal...', '#8E4E00');
            window.history.pushState({}, '', 'https://www.google.com/maps/@-0.8872676,119.8802971,14z');
            // Dispatch popstate so Google Maps re-initialises
            window.dispatchEvent(new PopStateEvent('popstate'));
            await sleep(2000);
        }

        // Strategy 3: Hard navigate to root maps if still stuck
        if (isDirectionsMode() && attempt <= 1) {
            addLog('🔄 Masih di mode Rute. Reload halaman Google Maps...', '#8E4E00');
            window.location.href = 'https://www.google.com/maps/';
            await sleep(5000);
        }
    }

    // =========================================================
    // IN-PAGE LIVE SCRAPER LOOP (NO PAGE RELOADS)
    // =========================================================

    async function startInPageScraping() {
        if (queue.length === 0) {
            const isConnected = await fetchQueueFromApi();
            if (!isConnected) {
                addLog('Scraping belum dimulai karena API belum dapat dijangkau.', '#8E4E00');
                return;
            }
            if (queue.length === 0) {
                alert('Semua usaha sudah memiliki titik koordinat di database!');
                return;
            }
        }

        const serverUrl = await getServerUrl();
        isRunning = true;
        isPaused = false;
        setRunningUI(true);
        startRemoteCommandPolling();

        addLog(`🚀 Memulai scraping in-page ${queue.length} data...`, '#006194');

        while (isRunning && currentIndex < queue.length) {
            if (isPaused) {
                await sleep(600);
                continue;
            }

            const item = queue[currentIndex];
            const searchQuery = cleanPlaceQuery(item.name, appendPaluToQuery);

            updateUI();
            addLog(`🔍 [${currentIndex + 1}/${queue.length}] Mengetik: "${searchQuery}"`, '#006194');

            let shouldAdvance = true;

            try {
                // 1. Type query directly into Google Maps search box and keep the
                // previous URL so a stale place page can never be accepted.
                const previousUrl = window.location.href;
                await typeAndSearchOnGoogleMaps(searchQuery);
                await waitForStableDirectPlace(previousUrl, item.name);

                // 2. Extract only real Google Maps place details.
                const extracted = await extractPlaceFromDOM();
                const workerId = await getOrCreateWorkerId();

                // 3. Send the active claim and observation provenance to Laravel.
                const json = await fetchJson(`${serverUrl}/api/v1/search-assistant/ingest`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        business_id: item.business_id,
                        worker_id: workerId,
                        attempt_id: item.attempt_id,
                        extension_version: EXTENSION_VERSION,
                        observation_state: 'DIRECT_PLACE',
                        query: searchQuery,
                        results: [extracted]
                    })
                });

                if (json.success) {
                    stats.success++;
                    addLog(`✓ Berhasil: "${extracted.title}" (${extracted.latitude}, ${extracted.longitude})`, '#306900');
                } else {
                    stats.failed++;
                    addLog(`✕ Ditolak server: ${json.message}`, '#BA1A1A');
                }
            } catch (err) {
                const failureAction = classifyScraperFailure(err);

                if (failureAction === 'retry') {
                    const recovery = await waitForApiConnection(serverUrl, item.business_id);
                    if (recovery?.alreadyStored) {
                        stats.success++;
                        addLog(`✓ Item #${item.business_id} sudah tersimpan sebelumnya. Melanjutkan ke item berikutnya.`, '#306900');
                    } else {
                        shouldAdvance = false;
                        addLog(`↻ Mengulang item #${item.business_id} setelah koneksi pulih...`, '#8E4E00');
                    }
                } else if (err.ambiguous) {
                    const ambiguityHandling = resolveAmbiguousHandling(manualAmbiguityMode);
                    if (ambiguityHandling === 'PAUSE_FOR_MANUAL') {
                        stats.failed++;
                        shouldAdvance = false;
                        isPaused = true;
                        setStatusBadge('AMBIGU', '#FDE8CD', '#F9C98F', '#8E4E00');
                        const pauseButton = document.getElementById('palu-btn-pause');
                        if (pauseButton) {
                            pauseButton.innerHTML = `<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg> Lanjut`;
                            pauseButton.style.background = '#306900';
                        }
                        addLog(`⚠️ Ambigu — item #${item.business_id} dijeda untuk pemilihan manual dan tidak dihitung No Coord.`, '#8E4E00');
                    } else {
                        deferredAmbiguousBusinessIds.add(Number(item.business_id));
                        addLog(`↷ Ambigu — item #${item.business_id} Dilewati otomatis dan tidak dihitung No Coord.`, '#8E4E00');

                        try {
                            const workerId = await getOrCreateWorkerId();
                            await fetchJson(`${serverUrl}/api/v1/search-assistant/release-lock`, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ worker_id: workerId, business_ids: [item.business_id] }),
                            });
                        } catch (releaseError) {
                            addLog(`⚠️ Klaim item #${item.business_id} akan dilepas otomatis saat kedaluwarsa.`, '#8E4E00');
                        }
                    }
                } else if (err.noCoord) {
                    // Coordinate pin not found — report to server and track attempt counter
                    stats.failed++;
                    try {
                        const workerId = await getOrCreateWorkerId();
                        const noCoordRes = await fetchJson(`${serverUrl}/api/v1/search-assistant/report-no-coord`, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                worker_id: workerId,
                                business_id: item.business_id,
                                attempt_id: item.attempt_id,
                                extension_version: EXTENSION_VERSION,
                            }),
                        });
                        const d = noCoordRes?.data;
                        if (d?.threshold_reached) {
                            addLog(`✕ No Coord (x${d.attempts}/${d.threshold}) — Usaha #${item.business_id} dilabeli NOT_FOUND permanen.`, '#BA1A1A');
                        } else {
                            addLog(`⚠️ No Coord (x${d?.attempts ?? '?'}) — item #${item.business_id} masih bisa diulang dari filter No Coord.`, '#8E4E00');
                        }
                    } catch (reportErr) {
                        // If reporting fails log error message
                        addLog(`✕ Gagal lapor No Coord ke server: ${reportErr?.message || err.message}`, '#BA1A1A');
                    }
                } else {
                    stats.failed++;
                    addLog(`✕ Gagal: ${err.message || 'Tidak ditemukan'}`, '#BA1A1A');
                }
            }

            if (shouldAdvance) {
                currentIndex++;
            }
            updateUI();

            // Inter-request delay
            if (isRunning && !isPaused && shouldAdvance) {
                await sleep(delaySeconds * 1000);
            }
        }

        if (currentIndex >= queue.length) {
            addLog(`🎉 Batch selesai! ${stats.success} berhasil, ${stats.failed} gagal. Memuat batch baru...`, '#306900');
            stopScraping();
            await fetchQueueFromApi();
        }
    }

    async function typeAndSearchOnGoogleMaps(text) {
        // Guard: escape directions/route mode first
        if (isDirectionsMode()) {
            await escapeDirectionsMode(1);
            await sleep(1500);
            if (isDirectionsMode()) {
                const err = new Error('Google Maps masih dalam mode Rute/Directions. Scraping dijeda agar item tidak dianggap NOT_FOUND.');
                err.retryable = true;
                throw err;
            }
        }

        let searchInput = document.querySelector('#searchboxinput')
            || document.querySelector('input.searchboxinput')
            || document.querySelector('input[name="q"]');

        if (!searchInput) {
            await sleep(1500);
            searchInput = document.querySelector('#searchboxinput')
                || document.querySelector('input.searchboxinput')
                || document.querySelector('input[name="q"]');
        }

        if (!searchInput) {
            const err = new Error('Input searchbox Google Maps tidak ditemukan.');
            err.retryable = true;
            throw err;
        }

        // Clear and type using execCommand — most reliable approach for Google Maps
        searchInput.value = '';
        searchInput.focus();
        document.execCommand('insertText', false, text);
        searchInput.dispatchEvent(new Event('input', { bubbles: true }));
        searchInput.dispatchEvent(new Event('change', { bubbles: true }));
        await sleep(100);

        const searchButton = document.querySelector('#searchbox-searchbutton')
            || document.querySelector('button[aria-label="Telusuri"]')
            || document.querySelector('button[aria-label="Search"]');
        if (searchButton) {
            searchButton.click();
        } else {
            searchInput.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', keyCode: 13, bubbles: true }));
        }
    }

    /**
     * Extract place details from the current Google Maps page.
     *
     * DESIGN PRINCIPLE (per user requirement):
     *   - If Google Maps navigated DIRECTLY to a single place (URL has !3d coords) → extract ✓
     *   - If Google Maps shows a LIST of results (no !3d in URL) → throw noCoord.
     *     The operator must manually verify which result is correct.
     *
     * We do NOT auto-click the first list item. Doing so has caused wrong coordinates
     * to be saved for entirely unrelated businesses (e.g. "Xiaomi" saved for "YETMI FASHION").
     */
    async function extractPlaceFromDOM() {
        const url = window.location.href;

        // Directions mode guard
        if (isDirectionsMode()) {
            const err = new Error('Koordinat tidak diambil karena Google Maps dalam mode Rute/Directions. Item akan diulang.');
            err.retryable = true;
            throw err;
        }

        // Only proceed if Google Maps opened a DIRECT single-place result
        const coordinates = extractPreciseCoordinatesFromGoogleMapsUrl(url);
        if (!coordinates) {
            // A list of results appeared — do NOT click anything automatically
            const retryableError = new Error('Google Maps belum membuka satu titik lokasi usaha yang presisi.');
            retryableError.retryable = true;
            throw retryableError;
        }

        const titleEl = document.querySelector('h1.DUwDvf') || document.querySelector('.header-title-title');
        const addressEl = document.querySelector('[data-item-id="address"] .Io6YTe') || document.querySelector('.CsEnBe');
        const categoryEl = document.querySelector('button.DkEaL') || document.querySelector('.fontBodyMedium');

        const title = titleEl?.innerText?.trim() || '';
        if (!title) {
            const retryableError = new Error('Judul tempat asli dari Google Maps belum tersedia; query tidak dipakai sebagai pengganti.');
            retryableError.retryable = true;
            throw retryableError;
        }

        const address = addressEl?.innerText?.trim() || null;
        const category = categoryEl?.innerText?.trim() || null;

        return {
            title,
            address,
            latitude: coordinates.latitude,
            longitude: coordinates.longitude,
            url,
            category,
            external_id: `gmaps_${coordinates.latitude}_${coordinates.longitude}`,
            title_source: 'GOOGLE_MAPS_DOM',
            observation_state: 'DIRECT_PLACE',
        };
    }


    async function captureSingleManual() {
        const currentBiz = queue[currentIndex] || queue[0];
        const serverUrl = await getServerUrl();

        try {
            if (!currentBiz?.business_id) {
                throw new Error('Tidak ada item aktif. Klik Sync sebelum ekstraksi manual.');
            }

            const data = await extractPlaceFromDOM();
            const workerId = await getOrCreateWorkerId();
            addLog(`⚡ Ekstraksi manual "${data.title}"...`, '#006194');
            const json = await fetchJson(`${serverUrl}/api/v1/search-assistant/ingest`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    business_id: currentBiz.business_id,
                    worker_id: workerId,
                    attempt_id: currentBiz.attempt_id,
                    extension_version: EXTENSION_VERSION,
                    observation_state: 'DIRECT_PLACE',
                    query: data.title,
                    results: [data]
                })
            });
            if (json.success) {
                addLog(`✓ Disimpan ke Web! Skor: ${json?.data?.business?.location_confidence || 'OK'}`, '#306900');
                if (isRunning && queue[currentIndex]?.business_id === currentBiz.business_id) {
                    stats.success++;
                    currentIndex++;
                    isPaused = false;
                    const pauseButton = document.getElementById('palu-btn-pause');
                    if (pauseButton) {
                        pauseButton.innerHTML = `<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16"></rect><rect x="14" y="4" width="4" height="16"></rect></svg> Jeda`;
                        pauseButton.style.background = '#ED8A1C';
                    }
                    setStatusBadge('RUNNING', '#DDF2FC', '#93CCFF', '#006194');
                    updateUI();
                    addLog('▶ Pilihan manual tersimpan. Scraping otomatis dilanjutkan.', '#306900');
                }
            } else {
                addLog(`✕ Gagal: ${json.message}`, '#BA1A1A');
            }
        } catch (error) {
            addLog(`✕ ${error.message || `Koneksi gagal ke ${serverUrl}`}`, '#BA1A1A');
        }
    }

    function togglePause() {
        isPaused = !isPaused;
        const btn = document.getElementById('palu-btn-pause');
        if (isPaused) {
            btn.innerHTML = `<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg> Lanjut`;
            btn.style.background = '#306900';
            setStatusBadge('PAUSED', '#FDE8CD', '#F9C98F', '#8E4E00');
            addLog('⏸ Scraping dijeda.', '#8E4E00');
        } else {
            btn.innerHTML = `<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16"></rect><rect x="14" y="4" width="4" height="16"></rect></svg> Jeda`;
            btn.style.background = '#ED8A1C';
            if (isWaitingForConnection) {
                setConnectionWaitingUI();
                addLog('▶ Jeda manual dilepas. Melanjutkan pengecekan koneksi...', '#8E4E00');
            } else {
                setStatusBadge('RUNNING', '#DDF2FC', '#93CCFF', '#006194');
                addLog('▶ Melanjutkan proses...', '#306900');
            }
        }
    }

    async function stopScraping() {
        isRunning = false;
        isPaused = false;
        isWaitingForConnection = false;
        stopRemoteCommandPolling();
        setRunningUI(false);
        setStatusBadge('STOPPED', '#FFDAD6', '#FFB4AB', '#BA1A1A');
        addLog('⏹ Scraping dihentikan. Melepas klaim antrean...', '#BA1A1A');

        // Release lock for all unprocessed items in this batch so other workers can claim them
        try {
            const serverUrl = await getServerUrl();
            const workerId = await getOrCreateWorkerId();
            const remainingIds = queue.slice(currentIndex).map(item => item.business_id);

            if (remainingIds.length > 0) {
                await fetchJson(`${serverUrl}/api/v1/search-assistant/release-lock`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ worker_id: workerId, business_ids: remainingIds }),
                });
                addLog(`✓ ${remainingIds.length} item yang belum diproses sudah dilepas dan bisa diambil worker lain.`, '#306900');
            }
        } catch (e) {
            addLog('⚠️ Gagal melepas klaim — lock akan expire otomatis dalam 30 menit.', '#8E4E00');
        }
    }

    // =========================================================
    // REMOTE COMMAND POLLING & EXECUTION (FROM ADMIN PANEL)
    // =========================================================

    let commandPollTimer = null;
    let commandPollFailures = 0;
    let commandPollDisconnected = false;

    function startRemoteCommandPolling() {
        if (commandPollTimer) return;

        const pollRemoteCommand = async () => {
            if (!workerPresence.shouldSendHeartbeat({ queueLength: queue.length, isRunning, isPaused })) return;

            try {
                const serverUrl = await getServerUrl();
                const workerId = await getOrCreateWorkerId();
                const currentState = workerPresence.resolveState({ isRunning, isPaused });
                const res = await fetchJson(`${serverUrl}/api/v1/search-assistant/poll-command?worker_id=${encodeURIComponent(workerId)}&state=${currentState}`, {}, 4000);

                if (commandPollDisconnected) {
                    addLog('✓ Heartbeat Worker Monitor kembali terhubung ke server.', '#306900');
                }
                commandPollFailures = 0;
                commandPollDisconnected = false;

                if (res?.success && res?.data?.command) {
                    const cmd = res.data.command;
                    console.log('[Palu Scraper] Remote command received:', cmd);
                    await executeRemoteCommand(cmd);
                }
            } catch (err) {
                if (/extension context invalidated/i.test(String(err?.message || err))) {
                    stopRemoteCommandPolling();
                    setStatusBadge('RELOAD TAB', '#FFDAD6', '#FFB4AB', '#BA1A1A');
                    addLog('⚠️ Extension diperbarui saat tab ini terbuka. Refresh tab Google Maps untuk mengaktifkan versi baru.', '#BA1A1A');
                    return;
                }

                commandPollFailures += 1;
                if (commandPollFailures >= 3 && !commandPollDisconnected) {
                    commandPollDisconnected = true;
                    addLog('⚠️ Heartbeat Worker Monitor terputus. Worker akan terlihat offline sampai koneksi server pulih.', '#8E4E00');
                }
            }
        };

        void pollRemoteCommand();
        commandPollTimer = setInterval(() => void pollRemoteCommand(), 3500);
    }

    function stopRemoteCommandPolling() {
        if (commandPollTimer) {
            clearInterval(commandPollTimer);
            commandPollTimer = null;
        }
        commandPollFailures = 0;
        commandPollDisconnected = false;
    }

    async function executeRemoteCommand(cmd) {
        switch (cmd) {
            case 'pause':
                if (isRunning && !isPaused) {
                    togglePause();
                    addLog('📡 Perintah Admin: ⏸ Scraping DIJEDA dari Web Dashboard.', '#8E4E00');
                }
                break;
            case 'resume':
                if (isRunning && isPaused) {
                    togglePause();
                    addLog('📡 Perintah Admin: ▶ Scraping DILANJUTKAN dari Web Dashboard.', '#306900');
                }
                break;
            case 'stop':
                if (isRunning || isPaused || queue.length > 0) {
                    await stopScraping();
                    addLog('📡 Perintah Admin: ⏹ Scraping DIHENTIKAN dari Web Dashboard.', '#BA1A1A');
                }
                break;
            case 'cut':
                if (isRunning || isPaused || queue.length > 0) {
                    isRunning = false;
                    isPaused = false;
                    isWaitingForConnection = false;
                    stopRemoteCommandPolling();
                    setRunningUI(false);
                    setStatusBadge('STANDBY', '#F1F9FD', '#DDE8ED', '#607887');
                    queue = [];
                    currentIndex = 0;
                    stats = { success: 0, failed: 0, total: 0 };
                    updateUI();
                    addLog('📡 Perintah Admin: ✂️ Antrean DICABUT & DILEPAS dari Web Dashboard.', '#BA1A1A');
                }
                break;
        }
    }

    function setRunningUI(running) {
        document.getElementById('palu-controls-idle').style.display = running ? 'none' : 'flex';
        document.getElementById('palu-controls-running').style.display = running ? 'flex' : 'none';
        if (running) {
            setStatusBadge('RUNNING', '#DDF2FC', '#93CCFF', '#006194');
        } else {
            setStatusBadge('STANDBY', '#F1F9FD', '#DDE8ED', '#607887');
        }
    }

    function setStatusBadge(text, bg, border, color) {
        const badge = document.getElementById('palu-status-badge');
        const dot = document.getElementById('palu-status-dot');
        const label = document.getElementById('palu-status-text');
        if (badge && dot && label) {
            badge.style.background = bg;
            badge.style.borderColor = border;
            badge.style.color = color;
            dot.style.background = color;
            if (text === 'RUNNING') {
                dot.style.animation = 'paluPulse 1.5s infinite';
            } else {
                dot.style.animation = 'none';
            }
            label.innerText = text;
        }
    }

    function sleep(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }

    setTimeout(injectFloatingUI, 1000);
})();
