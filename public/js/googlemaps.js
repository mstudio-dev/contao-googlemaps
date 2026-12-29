/**
 * Contao Google Maps Bundle (MSTUDiO) – CSP- & DSGVO-konformer Map-Loader
 *
 * Lädt die Google Maps API genau einmal pro Seite und erst nach aktivem Klick
 * (wenn data-gmap-consent="1"). Speichert Zustimmung unter localStorage['gmaps_consent'].
 */
(function () {
    'use strict';

    const STORAGE_KEY = 'gmaps_consent';
    let apiPromise = null;

    function hasConsent() {
        try {
            return localStorage.getItem(STORAGE_KEY) === '1';
        } catch (e) {
            return false;
        }
    }

    function loadGoogleMapsApi(apiKey) {
        if (window.google && window.google.maps) {
            return Promise.resolve();
        }
        if (apiPromise) {
            return apiPromise;
        }
        apiPromise = new Promise(function (resolve, reject) {
            const cbName = '__msGmapsInit_' + Math.random().toString(36).slice(2);
            window[cbName] = function () {
                delete window[cbName];
                resolve();
            };
            const script = document.createElement('script');
            script.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(apiKey) + '&callback=' + cbName;
            script.async = true;
            script.defer = true;
            script.onerror = function () {
                delete window[cbName];
                apiPromise = null;
                reject(new Error('Google Maps API konnte nicht geladen werden.'));
            };
            document.head.appendChild(script);
        });
        return apiPromise;
    }

    function renderMap(container, cfg) {
        const canvas = container.querySelector('.ms-gmap__canvas');
        if (!canvas || !window.google || !window.google.maps) {
            return;
        }

        const mapOptions = {
            zoom: cfg.zoom || 10,
            center: cfg.center || { lat: 0, lng: 0 },
            mapTypeId: google.maps.MapTypeId[cfg.mapType] || google.maps.MapTypeId.ROADMAP,
        };

        if (cfg.zoomType === 'NONE') {
            mapOptions.zoomControl = false;
        } else {
            mapOptions.zoomControl = true;
        }

        const map = new google.maps.Map(canvas, mapOptions);

        if (cfg.mapUrl) {
            map.addListener('click', function () {
                window.location.href = cfg.mapUrl;
            });
        }

        (cfg.elements || []).forEach(function (el) {
            switch (el.type) {
                case 'MARKER': {
                    const opts = {
                        position: { lat: el.lat, lng: el.lng },
                        map: map,
                        title: el.title || '',
                        clickable: !!el.clickable,
                        draggable: !!el.draggable,
                    };
                    if (el.icon) {
                        opts.icon = el.icon;
                    }
                    const marker = new google.maps.Marker(opts);
                    if (el.infoWindow) {
                        const infoWindow = new google.maps.InfoWindow({
                            content: '<div style="max-width:300px;">' + el.infoWindow + '</div>',
                        });
                        marker.addListener('click', function () {
                            infoWindow.open(map, marker);
                        });
                    }
                    break;
                }
                case 'POLYLINE':
                    new google.maps.Polyline({
                        path: el.path || [],
                        map: map,
                        strokeColor: el.strokeColor,
                        strokeWeight: el.strokeWeight,
                        strokeOpacity: el.strokeOpacity,
                        clickable: !!el.clickable,
                    });
                    break;
                case 'POLYGON':
                    new google.maps.Polygon({
                        paths: el.path || [],
                        map: map,
                        strokeColor: el.strokeColor,
                        strokeWeight: el.strokeWeight,
                        strokeOpacity: el.strokeOpacity,
                        fillColor: el.fillColor,
                        fillOpacity: el.fillOpacity,
                        clickable: !!el.clickable,
                    });
                    break;
                case 'CIRCLE':
                    new google.maps.Circle({
                        center: { lat: el.lat, lng: el.lng },
                        radius: el.radius || 0,
                        map: map,
                        strokeColor: el.strokeColor,
                        strokeWeight: el.strokeWeight,
                        strokeOpacity: el.strokeOpacity,
                        fillColor: el.fillColor,
                        fillOpacity: el.fillOpacity,
                        clickable: !!el.clickable,
                    });
                    break;
                case 'RECTANGLE':
                    new google.maps.Rectangle({
                        bounds: el.bounds,
                        map: map,
                        strokeColor: el.strokeColor,
                        strokeWeight: el.strokeWeight,
                        strokeOpacity: el.strokeOpacity,
                        fillColor: el.fillColor,
                        fillOpacity: el.fillOpacity,
                        clickable: !!el.clickable,
                    });
                    break;
                case 'KML':
                    if (el.url) {
                        new google.maps.KmlLayer({
                            url: el.url,
                            map: map,
                        });
                    }
                    break;
            }
        });
    }

    function activate(container) {
        if (container.dataset.gmapLoaded === '1') {
            return;
        }
        let cfg;
        try {
            cfg = JSON.parse(container.dataset.gmapConfig || '{}');
        } catch (e) {
            return;
        }
        if (!cfg.apiKey) {
            return;
        }
        container.dataset.gmapLoaded = '1';

        const overlay = container.querySelector('.ms-gmap__overlay');
        loadGoogleMapsApi(cfg.apiKey).then(function () {
            renderMap(container, cfg);
            if (overlay) {
                overlay.classList.add('ms-gmap__overlay--hidden');
                overlay.addEventListener('transitionend', function () {
                    overlay.remove();
                }, { once: true });
            }
        }).catch(function () {
            container.dataset.gmapLoaded = '0';
        });
    }

    function init() {
        const containers = Array.from(document.querySelectorAll('.ms-gmap[data-gmap-config]'));
        if (!containers.length) {
            return;
        }

        const consentGiven = hasConsent();
        containers.forEach(function (container) {
            const needsConsent = container.dataset.gmapConsent === '1';
            if (!needsConsent || consentGiven) {
                activate(container);
                return;
            }
            const btn = container.querySelector('.ms-gmap__btn');
            if (btn) {
                btn.addEventListener('click', function () {
                    try {
                        localStorage.setItem(STORAGE_KEY, '1');
                    } catch (e) {}
                    containers.forEach(activate);
                });
            }
        });

        document.querySelectorAll('[data-gmaps-revoke]').forEach(function (el) {
            el.addEventListener('click', function (e) {
                e.preventDefault();
                try {
                    localStorage.removeItem(STORAGE_KEY);
                } catch (err) {}
                window.location.reload();
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
