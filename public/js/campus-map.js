// Campus Map - Leaflet ile sağlam popup hizası
(function(){
  const BUILD_VERSION = new Date().toISOString();
  console.log('[CampusMap] Build version:', BUILD_VERSION);

  // Malatya - İnönü Üniversitesi Merkez Kampüs çevresi
  const MAP_CENTER = [38.3349, 38.4410];
  const MAP_ZOOM = 16;
  const TILE_URL = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
  const TILE_ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

  let map, openPopup = null, markers = [];
  let calibrateMode = false; // popup offset kalibrasyonu
  const offsets = {}; // id => [x,y]
  let activeId = null;
  let dragState = null; // { startMouse:{x,y}, startOffset:[x,y], popup, cleanup }
  const positions = {}; // id => [lat,lng]

  function slugify(s){
    return String(s || '')
      .toLowerCase()
      .normalize('NFD').replace(/\p{Diacritic}+/gu,'')
      .replace(/[^a-z0-9]+/g,'-')
      .replace(/^-+|-+$/g,'');
  }

  function updateCalInfo(){
    if (!activeId) return;
    const cur = offsets[activeId] || [0,-8];
    const info = document.getElementById('calInfo');
    if (info) info.textContent = `x:${cur[0]}, y:${cur[1]}`;
  }

  function attachPopupDrag(popup, markerId){
    try {
      const root = popup.getElement ? popup.getElement() : popup._container;
      if (!root) return;
      const el = root.querySelector('.leaflet-popup-content-wrapper') || root;
      el.classList.add('cal-draggable');
      const onDown = (ev) => {
        if (!calibrateMode || activeId !== markerId) return;
        ev.preventDefault();
        ev.stopPropagation();
        dragState = {
          startMouse: { x: ev.clientX, y: ev.clientY },
          startOffset: offsets[markerId] || [0,-8],
          popup
        };
        if (map?.dragging) map.dragging.disable();
        window.addEventListener('mousemove', onMove);
        window.addEventListener('mouseup', onUp, { once: true });
      };
      const onMove = (ev) => {
        if (!dragState) return;
        const dx = Math.round(ev.clientX - dragState.startMouse.x);
        const dy = Math.round(ev.clientY - dragState.startMouse.y);
        const next = [dragState.startOffset[0] + dx, dragState.startOffset[1] + dy];
        offsets[markerId] = next;
        const p = dragState.popup;
        if (p && p._source) {
          p.options.offset = next;
          p.setLatLng(p._source.getLatLng());
          p.update();
        }
        updateCalInfo();
      };
      const onUp = () => {
        if (map?.dragging) map.dragging.enable();
        window.removeEventListener('mousemove', onMove);
        dragState = null;
      };
      // avoid double binding
      el.removeEventListener('mousedown', el.__calDown ?? (()=>{}));
      el.__calDown = onDown;
      el.addEventListener('mousedown', onDown);
    } catch(_) {}
  }

  function buildUI() {
    // Top bar
    const top = document.createElement('div');
    top.className = 'campus-topbar';
    const ver = BUILD_VERSION.substring(11,19);
  top.innerHTML = `
      <div class="title">İnönü Üniversitesi Kampüs Haritası – v${ver}</div>
      <div class="actions">
        <span class="ver-badge" title="Build">${ver}</span>
    <a href="export_buildings.php" class="lang-chip" title="Veriyi indir">İndir</a>
    <span class="lang-chip">TR</span>
      </div>`;
    document.body.appendChild(top);

    // Left search panel
    const left = document.createElement('div');
    left.className = 'campus-leftpanel';
    left.innerHTML = `
      <a href="dashboard.php" class="left-home-btn" title="Ana Sayfa"><i class="fas fa-home"></i><span>Ana Sayfa</span></a>
      <div class="search-box">
        <input id="searchInput" type="text" placeholder="Ara" />
        <button id="searchBtn" aria-label="Ara"><i class="fas fa-search"></i></button>
      </div>
      <ul id="resultList" class="result-list"></ul>
    `;
    document.body.appendChild(left);

    // Floating controls
    const floats = document.createElement('div');
    floats.className = 'campus-fab-group';
    floats.innerHTML = `
      <button id="geoBtn" class="fab" title="Konumum"><i class="fas fa-location-arrow"></i></button>
      <button id="resetBtn" class="fab" title="Haritayı Ortala"><i class="fas fa-crosshairs"></i></button>
    `;
    document.body.appendChild(floats);
  }

  function patchPopupPositioning(targetMap) {
    // Global monkey-patch yerine, popup açıldığında latlng'i marker'a kilitleyelim.
    // Leaflet transform matematiğini bozmayalım.
    // Bu fonksiyon sadece semantik bir yer tutucu olarak kaldı.
    return; 
  }

  function createMap() {
    map = L.map('map', { center: MAP_CENTER, zoom: MAP_ZOOM, zoomControl: true, preferCanvas: true });
    L.tileLayer(TILE_URL, { attribution: TILE_ATTR, maxZoom: 19 }).addTo(map);
    // Popup hizası yaması
    patchPopupPositioning(map);

    // İlk yüklemede boyutu garanti et
    setTimeout(() => map.invalidateSize(), 120);

    const Icon = L.Icon.extend({
      options: {
        iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
        iconRetinaUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
        shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
        iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [0, -36], shadowSize: [41, 41]
      }
    });
    const defaultIcon = new Icon();

  // Üretim: başlangıçta test popup gösterimi kaldırıldı

    // Kullanıcı tıklayınca koordinat göster
    map.on('click', (e) => {
      L.popup({ offset: [0,-8] })
        .setLatLng(e.latlng)
        .setContent(`Lat: ${e.latlng.lat.toFixed(6)}<br/>Lng: ${e.latlng.lng.toFixed(6)}`)
        .openOn(map);
    });

  // Load data (cache-bust)
    fetch('data/campus-buildings.json?v=' + Date.now(), { cache: 'no-store' })
      .then(r => r.json())
      .then(list => {
        // Markerları ekle
        markers = list.map(b => {
          const id = b.id || slugify(b.name);
          b.id = id; // stabilize id
          if (id) offsets[id] = Array.isArray(b.offset) ? b.offset : (typeof b.offset === 'object' ? [b.offset[0], b.offset[1]] : (b.offset || [0,-8]));
          positions[id] = [b.lat, b.lng];
          const marker = L.marker([b.lat, b.lng], { icon: defaultIcon, draggable: true }).addTo(map);
          // Başlangıçta dragging kapalı kalsın
          if (marker.dragging) marker.dragging.disable();
          const off = offsets[id] || [0,-8];
      marker.bindPopup(`<strong>${b.name}</strong>`, { offset: off, maxWidth: 320, autoPan: true, keepInView: true });
          marker.on('popupopen', (e) => {
            openPopup = e.popup; openPopup.setLatLng(marker.getLatLng());
            if (calibrateMode) { activeId = id; updateCalInfo(); }
            attachPopupDrag(e.popup, id);
          });
          marker.on('click', () => { if (calibrateMode) { activeId = id; updateCalInfo(); const pos = marker.getLatLng(); const posInfo = document.getElementById('posInfo'); if(posInfo) posInfo.textContent = `lat: ${pos.lat.toFixed(6)}, lng: ${pos.lng.toFixed(6)}`; } });
          // Marker drag for position calibration
          marker.on('dragstart', () => { if (map?.dragging) map.dragging.disable(); });
          marker.on('drag', () => {
            const p = marker.getLatLng();
            positions[id] = [p.lat, p.lng];
            const posInfo = document.getElementById('posInfo');
            if (posInfo) posInfo.textContent = `lat: ${p.lat.toFixed(6)}, lng: ${p.lng.toFixed(6)}`;
            if (marker.getPopup()) { marker.getPopup().setLatLng(p); marker.getPopup().update(); }
          });
          marker.on('dragend', () => { if (map?.dragging) map.dragging.enable(); });
          marker.__meta = b;
          return marker;
        });

        // Tüm binalara göre odakla
        const bounds = L.latLngBounds(list.map(b => [b.lat, b.lng]));
        if (bounds.isValid()) {
          map.fitBounds(bounds, { padding: [60, 60], maxZoom: 17 });
        }

        // Rektörlüğü öne çıkar (varsa)
        const rector = markers.find(m => m.__meta?.id === 'rektorluk');
        if (rector) {
          setTimeout(() => { map.setView(rector.getLatLng(), 17); rector.openPopup(); }, 450);
        }

  // Üretim: test marker yok

        wireSearch(list);
      })
      .catch(err => console.error('Bina verisi yüklenemedi', err));

    // Keep popup aligned on zoom/move
    map.on('zoom move', () => { if (openPopup && openPopup._source) openPopup.setLatLng(openPopup._source.getLatLng()); });

    // Crosshair görünürlüğü
    map.getContainer().classList.add('map-crosshair');

    // Sidebar toggle -> invalidate size
    const sidebar = document.getElementById('sidebar');
    if (sidebar) {
      const mo = new MutationObserver(() => {
        setTimeout(() => { map.invalidateSize(); if (openPopup && openPopup._source) openPopup.setLatLng(openPopup._source.getLatLng()); }, 360);
      });
      mo.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
    }

    // Window resize
    window.addEventListener('resize', () => { map.invalidateSize(); if (openPopup && openPopup._source) openPopup.setLatLng(openPopup._source.getLatLng()); });

    // Floating controls
    document.getElementById('resetBtn')?.addEventListener('click', () => { map.setView(MAP_CENTER, 16); });
    document.getElementById('geoBtn')?.addEventListener('click', () => {
      if (!navigator.geolocation) return;
      navigator.geolocation.getCurrentPosition(pos => {
        const p = [pos.coords.latitude, pos.coords.longitude];
        map.setView(p, 17);
        L.circleMarker(p, { radius: 6, color: '#1976d2' }).addTo(map);
      });
    });
  // Kalibrasyon butonu kaldırıldı.

  // Klavye kalibrasyonu kaldırıldı.
  }

  function wireSearch(list) {
    const input = document.getElementById('searchInput');
    const ul = document.getElementById('resultList');
  const render = (items) => {
      ul.innerHTML = '';
      items.slice(0, 20).forEach(it => {
    if (!it.id) it.id = slugify(it.name);
        const li = document.createElement('li');
        li.textContent = it.name;
        li.addEventListener('click', () => {
          const m = markers.find(mm => mm.__meta?.id === it.id);
          if (m) { map.setView(m.getLatLng(), 18); m.openPopup(); if (calibrateMode) { activeId = it.id; updateCalInfo(); } }
        });
        ul.appendChild(li);
      });
    };
    const doFilter = () => {
      const q = (input.value || '').toLowerCase();
      const filtered = !q ? list : list.filter(b => b.name.toLowerCase().includes(q));
      render(filtered);
    };
    document.getElementById('searchBtn')?.addEventListener('click', doFilter);
    input?.addEventListener('input', doFilter);
    render(list);
  }

  // Bootstrap
  window.addEventListener('DOMContentLoaded', () => {
    buildUI();
    if (typeof L === 'undefined') { console.error('Leaflet yüklenemedi'); return; }
    createMap();
  });
})();
