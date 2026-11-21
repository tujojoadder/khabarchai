@php $forced = $forced ?? false; @endphp

{{-- ===== Full-page Location picker modal (admin create page-er hubohu same) ===== --}}
<div id="locationModal" class="location-modal d-none">
    <div class="location-modal-header">
        @unless ($forced)
            <button type="button" id="locationModalClose" class="location-modal-close">
                <i class="fa-solid fa-arrow-left"></i>
            </button>
        @endunless
        <div class="location-modal-titlebox">
            <strong>Select Exact Location</strong>
            <span> <i class="fa-solid fa-location-crosshairs"></i> Current Location Icon ক্লিক করুন</span>
        </div>
        {{-- Label na dile disabled thakbe --}}
        <button type="button" id="locationModalConfirm" class="location-modal-confirm" disabled>
            <i class="fa-solid fa-check"></i> Done
        </button>
    </div>

    <div class="location-map-wrap" style="position:relative;">
        <div id="locationMap" class="location-map"></div>
        <span id="pickLocationAccuracy" class="location-accuracy-note" style="display:none;"></span>
        <button type="button" id="locateMeBtn" class="locate-me-btn">
            <i class="fa-solid fa-location-crosshairs"></i>
        </button>
    </div>

    {{-- Location-er naam (বাসা / অফিস / যেকোনো) — বাধ্যতামূলক --}}
    <div class="location-name-row">
        <i class="fa-solid fa-tag"></i>
        <input type="text" id="locationLabelInput" maxlength="30" autocomplete="off"
            placeholder="লোকেশনের নাম দিন * (যেমন: বাসা, অফিস)">
    </div>

    <div class="location-modal-hint">
        <i class="fa-solid fa-location-crosshairs"></i>
        <span>নির্ভুলতার জন্য: Current Location আইকনে ক্লিক করুন, তারপর Pin ঠিক জায়গায় বসান। নাম ছাড়া Done হবে
            না।</span>
    </div>
</div>

@push('styles')
    <style>
        .location-modal {
            position: fixed;
            inset: 0;
            z-index: 2000;
            background: #fff;
            display: flex;
            flex-direction: column;
        }

        .location-modal.d-none {
            display: none !important;
        }

        .location-modal-header {
            display: flex;
            align-items: center;
            gap: .8rem;
            padding: .8rem 1rem;
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
        }

        .location-modal-close {
            border: 0;
            background: transparent;
            font-size: 1.1rem;
            color: #222;
            padding: .3rem .5rem;
        }

        .location-modal-titlebox {
            flex: 1;
            display: flex;
            flex-direction: column;
            line-height: 1.35;
        }

        .location-modal-titlebox strong {
            font-size: 1rem;
        }

        .location-modal-titlebox span {
            font-size: .74rem;
            color: #6b7280;
        }

        .location-modal-confirm {
            border: 0;
            cursor: pointer;
            background: var(--color-primary, #A6362C);
            color: #fff;
            font-weight: 700;
            font-size: .9rem;
            padding: .55rem 1.2rem;
            border-radius: 999px;
            transition: opacity .15s ease;
        }

        .location-modal-confirm:disabled {
            opacity: .45;
            cursor: not-allowed;
        }

        .location-map-wrap {
            position: relative;
            flex: 1;
        }

        .location-map {
            position: absolute;
            inset: 0;
        }

        /* বড় Current Location button */
        .locate-me-btn {
            position: absolute;
            right: 16px;
            bottom: 28px;
            z-index: 5;
            width: 58px;
            height: 58px;
            border-radius: 50%;
            border: 0;
            background: #fff;
            color: var(--color-primary, #A6362C);
            box-shadow: 0 4px 16px rgba(0, 0, 0, .28);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
        }

        .locate-me-btn i {
            font-size: 1.7rem;
        }

        .locate-me-btn.is-searching {
            width: auto;
            border-radius: 30px;
            padding: 0 16px;
        }

        .locate-me-btn.is-searching i {
            font-size: 1rem;
        }

        .location-accuracy-note {
            position: absolute;
            left: 14px;
            right: 90px;
            bottom: 34px;
            z-index: 5;
            background: rgba(255, 255, 255, .95);
            border-radius: 10px;
            padding: 8px 12px;
            font-size: .76rem;
            color: #374151;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .15);
        }

        /* Name box */
        .location-name-row {
            display: flex;
            align-items: center;
            gap: .7rem;
            padding: .7rem 1rem;
            background: #fff;
            border-top: 1px solid #e5e7eb;
        }

        .location-name-row i {
            color: var(--color-primary, #A6362C);
        }

        .location-name-row input {
            flex: 1;
            border: 1.5px solid #e5e7eb;
            border-radius: 10px;
            padding: .6rem .85rem;
            font-size: .92rem;
            outline: none;
        }

        .location-name-row input:focus {
            border-color: var(--color-primary, #A6362C);
        }

        .location-modal-hint {
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: .6rem 1rem calc(.6rem + env(safe-area-inset-bottom));
            font-size: .78rem;
            color: #6b7280;
            background: #fff;
        }

        .location-modal-hint i {
            color: var(--color-primary, #A6362C);
        }
    </style>
@endpush

@push('scripts')
    <script>
        (function() {
            const FORCED = {{ $forced ? 'true' : 'false' }};
            const STORE_URL = "{{ route('user.locations.store') }}";

            const BD_CENTER = {
                lat: 23.6850,
                lng: 90.3563
            };

            const modal = document.getElementById('locationModal');
            const mapEl = document.getElementById('locationMap');
            const accuracyNote = document.getElementById('pickLocationAccuracy');
            const confirmBtn = document.getElementById('locationModalConfirm');
            const nameInput = document.getElementById('locationLabelInput');

            let map = null;
            let marker = null;
            let accuracyCircle = null;
            let tempLatLng = null;
            let mapsLoadPromise = null;
            let editingId = null; // null = notun location, id thakle update
            let saving = false;

            // Label faka hole Done disabled, label thakle enabled
            function updateConfirmState() {
                confirmBtn.disabled = saving || nameInput.value.trim() === '';
            }

            nameInput.addEventListener('input', updateConfirmState);

            function loadGoogleMaps() {
                if (mapsLoadPromise) return mapsLoadPromise;
                mapsLoadPromise = new Promise((resolve, reject) => {
                    if (window.google && window.google.maps) return resolve();
                    window.__initUserLocationMap = resolve;
                    const script = document.createElement('script');
                    script.src =
                        'https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&callback=__initUserLocationMap&loading=async&language=bn';
                    script.async = true;
                    script.onerror = reject;
                    document.head.appendChild(script);
                });
                return mapsLoadPromise;
            }

            function clearAccuracyCircle() {
                if (accuracyCircle) {
                    accuracyCircle.setMap(null);
                    accuracyCircle = null;
                }
                accuracyNote.style.display = 'none';
            }

            function drawAccuracyCircle(latLng, radiusMeters) {
                clearAccuracyCircle();
                accuracyCircle = new google.maps.Circle({
                    map,
                    center: latLng,
                    radius: radiusMeters,
                    strokeColor: '#1f7a4d',
                    strokeOpacity: 0.5,
                    strokeWeight: 1,
                    fillColor: '#1f7a4d',
                    fillOpacity: 0.12,
                });
                accuracyNote.textContent =
                    `আনুমানিক নির্ভুলতা ±${Math.round(radiusMeters)} মিটার — Pin ড্র্যাগ করে সঠিক জায়গায় বসান`;
                accuracyNote.style.display = 'block';
            }

            function placeMarker(latLng) {
                tempLatLng = latLng;
                if (marker) {
                    marker.setPosition(latLng);
                } else {
                    marker = new google.maps.Marker({
                        position: latLng,
                        map: map,
                        draggable: true
                    });
                    marker.addListener('dragend', () => {
                        tempLatLng = marker.getPosition();
                        clearAccuracyCircle(); // manual placement supersedes GPS accuracy
                    });
                }
            }

            function resetPin() {
                if (marker) {
                    marker.setMap(null);
                    marker = null;
                }
                tempLatLng = null;
                clearAccuracyCircle();
            }

            async function ensureMap() {
                await loadGoogleMaps();
                if (map) return;

                map = new google.maps.Map(mapEl, {
                    center: BD_CENTER,
                    zoom: 7,
                    streetViewControl: false,
                    mapTypeControl: false,
                    fullscreenControl: false,
                    gestureHandling: 'greedy',
                });

                // Click korle recenter + zoom in, jate porer click/drag onek precise hoy
                map.addListener('click', (e) => {
                    clearAccuracyCircle();
                    placeMarker(e.latLng);
                    map.panTo(e.latLng);
                    if (map.getZoom() < 16) map.setZoom(17);
                });
            }

            /**
             * loc = {id, label, lat, lng}  -> existing location update
             * loc = undefined              -> notun location
             */
            async function openPicker(loc) {
                editingId = loc && loc.id ? loc.id : null;
                nameInput.value = loc && loc.label ? loc.label : '';
                saving = false;
                updateConfirmState();

                modal.classList.remove('d-none');
                await ensureMap();
                google.maps.event.trigger(map, 'resize');
                resetPin();

                if (loc && !isNaN(loc.lat) && !isNaN(loc.lng)) {
                    const pos = new google.maps.LatLng(loc.lat, loc.lng);
                    map.setCenter(pos);
                    map.setZoom(18);
                    placeMarker(pos);
                } else {
                    map.setCenter(BD_CENTER);
                    map.setZoom(7);
                }
            }

            // ---- Close ----
            const closeBtn = document.getElementById('locationModalClose');
            if (closeBtn) closeBtn.addEventListener('click', () => modal.classList.add('d-none'));

            // ---- Done: server-e save (address = nearest District, Division) ----
            confirmBtn.addEventListener('click', function() {
                const label = nameInput.value.trim();

                if (!label) {
                    nameInput.focus();
                    return;
                }

                if (!tempLatLng) {
                    Swal.fire('লোকেশন সিলেক্ট করুন',
                        'ম্যাপে ট্যাপ করে অথবা Current Location আইকনে ক্লিক করে Pin বসান।', 'warning');
                    return;
                }

                const lat = typeof tempLatLng.lat === 'function' ? tempLatLng.lat() : tempLatLng.lat;
                const lng = typeof tempLatLng.lng === 'function' ? tempLatLng.lng() : tempLatLng.lng;

                saving = true;
                updateConfirmState();

                $.ajax({
                    url: STORE_URL,
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        id: editingId,
                        label: label,
                        latitude: lat,
                        longitude: lng
                    },
                    success: function(res) {
                        window.location.href = res.redirect;
                    },
                    error: function(xhr) {
                        let msg = 'আবার চেষ্টা করুন।';

                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            // Laravel validation error-er prothom message
                            msg = Object.values(xhr.responseJSON.errors)[0][0];
                            Swal.fire('সেভ করা যায়নি', msg, 'error');
                        } else if (xhr.status === 0) {
                            Swal.fire('নেটওয়ার্ক সমস্যা', msg, 'error');
                        } else {
                            Swal.fire('সেভ করা যায়নি', msg, 'error');
                        }
                    },
                    complete: function(xhr) {
                        // Success hole page redirect hoye jabe, tai shudhu error-er somoy button abar chalu hobe
                        if (xhr.status !== 200) {
                            saving = false;
                            updateConfirmState();
                        }
                    }
                });
            });

            // ---- Current Location button ("খোঁজা হচ্ছে" state) ----
            document.getElementById('locateMeBtn').addEventListener('click', function() {
                const btn = this;

                if (!navigator.geolocation) {
                    Swal.fire('দুঃখিত', 'আপনার ব্রাউজার Location সাপোর্ট করে না।', 'error');
                    return;
                }

                const originalHtml = btn.innerHTML;
                btn.disabled = true;
                btn.classList.add('is-searching');
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> ' +
                    '<span style="font-size:.75rem;">খোঁজা হচ্ছে</span>';

                function restoreBtn() {
                    btn.disabled = false;
                    btn.classList.remove('is-searching');
                    btn.innerHTML = originalHtml;
                }

                function onSuccess(pos) {
                    restoreBtn();
                    const latLng = new google.maps.LatLng(pos.coords.latitude, pos.coords.longitude);
                    map.setCenter(latLng);
                    map.setZoom(18);
                    placeMarker(latLng);
                    if (pos.coords.accuracy) {
                        drawAccuracyCircle(latLng, pos.coords.accuracy);
                    }
                }

                function onError() {
                    // High accuracy fail korle ekbar low-accuracy (WiFi/cell) fallback
                    navigator.geolocation.getCurrentPosition(onSuccess, (err2) => {
                        restoreBtn();
                        let msg = 'আপনার Location খুঁজে পাওয়া যায়নি। আবার চেষ্টা করুন।';
                        if (err2.code === 1) {
                            msg =
                                'Location Access Deny করা আছে। ব্রাউজার/ফোনের সেটিংস থেকে Location Allow করুন।';
                        } else if (err2.code === 2) {
                            msg = 'GPS/Location বন্ধ আছে। ফোনের Location সার্ভিস ON করুন।';
                        } else if (err2.code === 3) {
                            msg =
                                'Location খুঁজে পেতে দেরি হচ্ছে। খোলা জায়গায় গিয়ে আবার চেষ্টা করুন, অথবা ম্যাপে ট্যাপ করে Pin বসান।';
                        }
                        Swal.fire('Location পাওয়া যায়নি', msg, 'warning');
                    }, {
                        enableHighAccuracy: false,
                        timeout: 10000,
                        maximumAge: 60000
                    });
                }

                navigator.geolocation.getCurrentPosition(onSuccess, onError, {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0
                });
            });

            // Public API
            window.LocationPicker = {
                open: openPicker
            };

            // Forced mode (setup page): page load-e-i notun location-er map khule jabe
            if (FORCED) document.addEventListener('DOMContentLoaded', () => openPicker());
        })();
    </script>
@endpush
