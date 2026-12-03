<?php
// views/ongs.php
$pageTitle = "M.A.V.I. – ONGs Parceiras";
$pageDescription = "Encontre ONGs e abrigos parceiros da M.A.V.I. perto de você no mapa interativo.";
require_once __DIR__ . '/../assets/header.php';

$ongsJson = json_encode($ongs ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$totalOngs = count($ongs ?? []);
?>

<main class="ongs-page">
    <!-- HERO DA PÁGINA DE ONGS -->
    <section class="ongs-hero">
        <div class="ongs-hero-inner">
            <div>
                <span class="ongs-eyebrow">M.A.V.I. • REDE DE PROTEÇÃO ANIMAL</span>
                <h1>Encontre uma ONG perto de você</h1>
                <p>Conheça as organizações e abrigos parceiros cadastrados no M.A.V.I. e conecte-se a uma rede de acolhimento e proteção na sua região.</p>
            </div>
            <div class="ongs-hero-stat">
                <span>🏛️</span>
                <strong><?= $totalOngs ?></strong>
                <small>ONG<?= $totalOngs == 1 ? '' : 's' ?> cadastrada<?= $totalOngs == 1 ? '' : 's' ?></small>
            </div>
        </div>
    </section>

    <div class="ongs-container">
        <!-- BARRA DE FERRAMENTAS E BUSCA -->
        <div class="ongs-toolbar">
            <div class="ongs-title">
                <span class="ongs-title-icon">📍</span>
                <div>
                    <h2>ONGs Parceiras Cadastradas</h2>
                    <p>Instituições comprometidas com a causa animal e integradas à nossa plataforma.</p>
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <div class="ongs-search-wrap">
                    <span>🔍</span>
                    <input id="busca-ong" type="search" placeholder="Pesquisar por nome ou cidade..." autocomplete="off" aria-label="Pesquisar ONGs">
                </div>
                <a href="index.php?pagina=denunciar" class="btn btn-sm btn-outline-danger">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Denunciar Maus-Tratos
                </a>
            </div>
        </div>

        <!-- CARD DO MAPA -->
        <div class="map-card" id="mapa-secao">
            <div class="map-card-header">
                <div>
                    <span class="map-kicker">MAPA INTERATIVO</span>
                    <h3>Localização dos Abrigos Parceiros</h3>
                </div>
                <button type="button" id="btn-localizacao" class="location-btn">
                    <i class="fa-solid fa-crosshairs" aria-hidden="true"></i> Usar Minha Localização
                </button>
            </div>
            <div class="geo-permission-bar" id="geoBannerOngs" hidden>
                <div class="geo-permission-text">
                    <span>📍</span>
                    <span>Deseja permitir sua localização para centralizar o mapa nas ONGs próximas a você?</span>
                </div>
                <div class="geo-permission-actions">
                    <button type="button" class="btn btn-sm btn-primary" id="btnPermitirGeoOngs">Permitir</button>
                    <button type="button" class="btn btn-sm btn-link" id="btnRecusarGeoOngs">Agora não</button>
                </div>
            </div>
            <small id="statusGeoOngs" class="geo-status-note" style="margin-bottom:10px;"></small>
            <div id="mapa-ongs" class="mapa-ongs" aria-label="Mapa com as ONGs cadastradas"></div>
            <div class="map-legend">
                <span><i class="legend-dot ong-dot"></i> ONG cadastrada</span>
                <span><i class="legend-dot user-dot"></i> Sua localização atual</span>
            </div>
        </div>

        <!-- LISTA DE ONGS -->
        <div class="ongs-list-header">
            <div>
                <span class="map-kicker">LISTA DE PARCEIROS</span>
                <h2>Conheça as Instituições</h2>
            </div>
            <span id="contador-ongs" class="result-count"><?= $totalOngs ?> resultado<?= $totalOngs == 1 ? '' : 's' ?></span>
        </div>

        <div id="lista-ongs" class="ongs-grid"></div>

        <div id="ongs-vazia" class="ongs-empty" hidden>
            <div>🔎</div>
            <h3>Nenhuma ONG encontrada</h3>
            <p>Tente buscar por outro termo, nome da instituição ou cidade vizinha.</p>
        </div>
    </div>
</main>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/geolocalizacao.js"></script>
<script>
const ongs = <?= $ongsJson ?: '[]' ?>;
const mapa = L.map('mapa-ongs', { scrollWheelZoom: true, zoomControl: true }).setView([-23.55052, -46.633308], 7);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(mapa);

const lista = document.getElementById('lista-ongs');
const vazio = document.getElementById('ongs-vazia');
const busca = document.getElementById('busca-ong');
const contador = document.getElementById('contador-ongs');
const marcadores = new Map();
const bounds = [];
let marcadorUsuario = null;

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>'"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));
}

function renderOngs(filtro = '') {
    lista.innerHTML = '';
    const termo = filtro.trim().toLowerCase();
    let encontrados = 0;

    ongs.forEach(ong => {
        const lat = Number(ong.latitude);
        const lng = Number(ong.longitude);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

        const textoBusca = `${ong.nome_ong ?? ''} ${ong.localizacao ?? ''}`.toLowerCase();
        const corresponde = !termo || textoBusca.includes(termo);
        const marker = marcadores.get(String(ong.id_ong));

        if (!corresponde) {
            if (marker) marker.setOpacity(0);
            return;
        }

        if (marker) marker.setOpacity(1);
        encontrados++;

        const card = document.createElement('article');
        card.className = 'ong-card';
        card.innerHTML = `
            <div class="ong-card-top">
                <div class="ong-avatar">🏛️</div>
                <span class="ong-status"><i></i> Ativa</span>
            </div>
            <h3>${escapeHtml(ong.nome_ong)}</h3>
            <p class="ong-address"><span>📍</span>${escapeHtml(ong.localizacao || 'Localização não informada')}</p>
            <p class="ong-phone"><span>☎</span>${escapeHtml(ong.telefone || 'Telefone não informado')}</p>
            <div class="ong-card-actions">
                <button type="button" class="btn-map" data-id="${escapeHtml(ong.id_ong)}">Ver no mapa</button>
                <a class="btn-route" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=${lat},${lng}">Como chegar ↗</a>
            </div>`;
        lista.appendChild(card);

        card.querySelector('.btn-map').addEventListener('click', () => {
            mapa.flyTo([lat, lng], 16, { duration: .8 });
            marker?.openPopup();
            document.getElementById('mapa-secao')?.scrollIntoView({ behavior: 'smooth' });
        });
    });

    contador.textContent = `${encontrados} resultado${encontrados === 1 ? '' : 's'}`;
    vazio.hidden = encontrados !== 0;
}

ongs.forEach(ong => {
    const lat = Number(ong.latitude);
    const lng = Number(ong.longitude);
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

    bounds.push([lat, lng]);
    const marker = L.marker([lat, lng]).addTo(mapa);
    marker.bindPopup(`
        <div class="map-popup">
            <strong>${escapeHtml(ong.nome_ong)}</strong>
            <span>📍 ${escapeHtml(ong.localizacao || 'Localização não informada')}</span>
            <span>☎ ${escapeHtml(ong.telefone || 'Telefone não informado')}</span>
            <a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=${lat},${lng}">Abrir no Google Maps ↗</a>
        </div>`);
    marcadores.set(String(ong.id_ong), marker);
});

if (bounds.length) mapa.fitBounds(bounds, { padding: [45, 45] });
renderOngs();

busca.addEventListener('input', () => renderOngs(busca.value));

function marcarLocalizacaoUsuario(lat, lng) {
    const user = [lat, lng];
    if (marcadorUsuario) marcadorUsuario.remove();
    marcadorUsuario = L.circleMarker(user, {
        radius: 9,
        color: '#d9651e',
        weight: 3,
        fillColor: '#ffffff',
        fillOpacity: 1
    }).addTo(mapa).bindPopup('📍 Você está aqui').openPopup();
    mapa.flyTo(user, 13, { duration: .8 });
}

if (window.MaviGeo) {
    const geoCtrl = MaviGeo.iniciarLocalizacaoAutomatica({
        bannerEl: document.getElementById('geoBannerOngs'),
        statusEl: document.getElementById('statusGeoOngs'),
        btnPermitirEl: document.getElementById('btnPermitirGeoOngs'),
        btnRecusarEl: document.getElementById('btnRecusarGeoOngs'),
        solicitarAoCarregar: true,
        aoObterCoordenadas: (lat, lng) => marcarLocalizacaoUsuario(lat, lng)
    });
    document.getElementById('btn-localizacao').addEventListener('click', () => {
        geoCtrl.then(ctrl => ctrl && ctrl.capturar(true));
    });
}
</script>

<?php require_once __DIR__ . '/../assets/footer.php'; ?>
