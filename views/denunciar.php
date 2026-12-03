<?php
// views/denunciar.php
$pageTitle = "M.A.V.I. – Denunciar Maus-Tratos";
$pageDescription = "Registre denúncias de maus-tratos e animais abandonados na rua com localização exata para atendimento das ONGs parceiras.";
require_once __DIR__ . '/../assets/header.php';

$tipoAtivo = ($dadosForm['tipo_denuncia'] ?? '') === 'animal_abandonado' ? 'animal_abandonado' : 'dono_abusivo';
$situacoesMarcadas = (array)($dadosForm['situacoes'] ?? []);
$ongsJson = json_encode($ongs ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>

<main class="denuncia-page">
    <section class="ongs-hero">
        <div class="ongs-hero-inner">
            <div>
                <span class="ongs-eyebrow">PROTEÇÃO ANIMAL • CANAL DE DENÚNCIA</span>
                <h1>Denunciar Maus-Tratos &amp; Abandono</h1>
                <p>Registre casos de tutores abusivos ou animais abandonados na rua com localização exata para que as ONGs parceiras possam agir rapidamente.</p>
            </div>
            <div class="ongs-hero-stat denuncia-emergencia-box">
                <span>🚨</span>
                <strong>190</strong>
                <small>Risco imediato / flagrante? Ligue para a Polícia Militar</small>
            </div>
        </div>
    </section>

    <div class="standard-page denuncia-container">
        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['tipo'] ?? 'info') ?>" role="status">
                <span><?= htmlspecialchars($flash['texto'] ?? '') ?></span>
                <button type="button" class="btn-link" onclick="this.parentElement.remove()" aria-label="Fechar">&times;</button>
            </div>
        <?php endif; ?>

        <div class="auth-card denuncia-card">
            <form action="index.php?pagina=denunciar&acao=registrar" method="POST" id="formDenuncia">
                <input type="hidden" name="csrf_denuncia" value="<?= htmlspecialchars((string)($_SESSION['csrf_denuncia'] ?? '')) ?>">
                <input type="hidden" name="tipo_denuncia" id="tipoDenunciaInput" value="<?= htmlspecialchars($tipoAtivo) ?>">

                <!-- 1. TIPO DE OCORRÊNCIA -->
                <div class="form-group">
                    <label>1. Qual situação você deseja denunciar? <span class="req">*</span></label>
                    <div class="auth-type-switch denuncia-type-switch" role="tablist">
                        <button type="button"
                                class="auth-type-btn <?= $tipoAtivo === 'dono_abusivo' ? 'active' : '' ?>"
                                id="btnTipoAbusivo"
                                role="tab"
                                onclick="selecionarTipoDenuncia('dono_abusivo')">
                            ⚠️ Dono / Tutor Abusivo
                        </button>
                        <button type="button"
                                class="auth-type-btn <?= $tipoAtivo === 'animal_abandonado' ? 'active' : '' ?>"
                                id="btnTipoAbandono"
                                role="tab"
                                onclick="selecionarTipoDenuncia('animal_abandonado')">
                            🐕 Animal Abandonado na Rua
                        </button>
                    </div>
                </div>

                <!-- 2. OPÇÕES DE MAUS-TRATOS: DONOS ABUSIVOS -->
                <div class="form-group denuncia-opcoes-bloco" id="blocoOpcoesAbuso" <?= $tipoAtivo !== 'dono_abusivo' ? 'hidden' : '' ?>>
                    <label>2. Situações observadas (Dono / Tutor Abusivo) <small>(marque todas que se aplicam)</small></label>
                    <div class="denuncia-checklist-grid">
                        <?php foreach (($opcoes['dono_abusivo'] ?? []) as $chave => $texto): ?>
                            <label class="denuncia-check-card">
                                <input type="checkbox"
                                       name="situacoes[]"
                                       value="<?= htmlspecialchars($chave) ?>"
                                       <?= $tipoAtivo !== 'dono_abusivo' ? 'disabled' : '' ?>
                                       <?= ($tipoAtivo === 'dono_abusivo' && in_array($chave, $situacoesMarcadas, true)) ? 'checked' : '' ?>>
                                <span><?= htmlspecialchars($texto) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 2. OPÇÕES DE MAUS-TRATOS: ANIMAIS ABANDONADOS -->
                <div class="form-group denuncia-opcoes-bloco" id="blocoOpcoesAbandono" <?= $tipoAtivo !== 'animal_abandonado' ? 'hidden' : '' ?>>
                    <label>2. Situações observadas (Animal Abandonado na Rua) <small>(marque todas que se aplicam)</small></label>
                    <div class="denuncia-checklist-grid">
                        <?php foreach (($opcoes['animal_abandonado'] ?? []) as $chave => $texto): ?>
                            <label class="denuncia-check-card">
                                <input type="checkbox"
                                       name="situacoes[]"
                                       value="<?= htmlspecialchars($chave) ?>"
                                       <?= $tipoAtivo !== 'animal_abandonado' ? 'disabled' : '' ?>
                                       <?= ($tipoAtivo === 'animal_abandonado' && in_array($chave, $situacoesMarcadas, true)) ? 'checked' : '' ?>>
                                <span><?= htmlspecialchars($texto) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 3. LOCALIZAÇÃO DA OCORRÊNCIA (COMUM A AMBAS AS OPÇÕES) -->
                <div class="recommendation-preferences denuncia-local-box">
                    <div class="recommendation-preferences-head">
                        <span>📍</span>
                        <div style="flex:1;">
                            <strong>3. Localização exata da ocorrência</strong>
                            <small>Essencial para que as ONGs identifiquem o endereço correto do abuso ou abandono.</small>
                        </div>
                        <button type="button" id="btnGpsDenuncia" class="location-btn">
                            <i class="fa-solid fa-crosshairs" aria-hidden="true"></i> Usar GPS
                        </button>
                    </div>

                    <div class="geo-permission-bar" id="geoBannerDenuncia" hidden>
                        <div class="geo-permission-text">
                            <span>🛰️</span>
                            <span>Permita o acesso à sua localização para preencher automaticamente o endereço e o ponto no mapa.</span>
                        </div>
                        <div class="geo-permission-actions">
                            <button type="button" class="btn btn-sm btn-primary" id="btnPermitirGeoDenuncia">Permitir localização</button>
                            <button type="button" class="btn btn-sm btn-link" id="btnRecusarGeoDenuncia">Manual</button>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="enderecoDenuncia">Endereço, Rua, Número e Bairro <span class="req">*</span></label>
                            <input type="text" id="enderecoDenuncia" name="endereco" class="form-control"
                                   maxlength="255" placeholder="Ex: Rua das Flores, 120 - Centro"
                                   value="<?= htmlspecialchars((string)($dadosForm['endereco'] ?? '')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="cidadeUfDenuncia">Cidade / UF <span class="req">*</span></label>
                            <input type="text" id="cidadeUfDenuncia" name="cidade_uf" class="form-control"
                                   maxlength="100" placeholder="Ex: São Paulo / SP"
                                   value="<?= htmlspecialchars((string)($dadosForm['cidade_uf'] ?? '')) ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="pontoRefDenuncia">Ponto de referência (opcional)</label>
                        <input type="text" id="pontoRefDenuncia" name="ponto_referencia" class="form-control"
                               maxlength="255" placeholder="Ex: Próximo à praça central, portão azul, terreno ao lado da escola..."
                               value="<?= htmlspecialchars((string)($dadosForm['ponto_referencia'] ?? '')) ?>">
                    </div>

                    <div id="mapa-denuncia" class="mapa-denuncia" aria-label="Mapa para marcar a localização da denúncia"></div>
                    <div class="denuncia-coords-bar">
                        <small id="statusCoordsDenuncia">Clique no mapa ou use o GPS para marcar o ponto exato (opcional, recomendado).</small>
                        <input type="hidden" name="latitude" id="latDenuncia" value="<?= htmlspecialchars((string)($dadosForm['latitude'] ?? '')) ?>">
                        <input type="hidden" name="longitude" id="lngDenuncia" value="<?= htmlspecialchars((string)($dadosForm['longitude'] ?? '')) ?>">
                    </div>
                </div>

                <!-- 4. DETALHES, URGÊNCIA E ONG -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="id_ong_denuncia">4. ONG para encaminhamento</label>
                        <select id="id_ong_denuncia" name="id_ong" class="form-control">
                            <option value="0">Selecionar automaticamente (mais próxima / Matriz)</option>
                            <?php foreach (($ongs ?? []) as $ong): ?>
                                <option value="<?= (int)$ong['id_ong'] ?>" <?= ((int)($dadosForm['id_ong'] ?? 0) === (int)$ong['id_ong']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string)$ong['nome_ong']) ?><?= !empty($ong['localizacao']) ? ' — ' . htmlspecialchars((string)$ong['localizacao']) : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small id="ongSugeridaHint">Se você marcar a localização no mapa, sugerimos a ONG mais próxima automaticamente.</small>
                    </div>
                    <div class="form-group">
                        <label for="urgenciaDenuncia">Nível de urgência</label>
                        <select id="urgenciaDenuncia" name="urgencia" class="form-control">
                            <option value="emergencia" <?= ($dadosForm['urgencia'] ?? '') === 'emergencia' ? 'selected' : '' ?>>🔴 Emergência (risco imediato / ferido)</option>
                            <option value="alta" <?= ($dadosForm['urgencia'] ?? 'alta') === 'alta' ? 'selected' : '' ?>>🟠 Alta (agressão / privação severa)</option>
                            <option value="media" <?= ($dadosForm['urgencia'] ?? '') === 'media' ? 'selected' : '' ?>>🟡 Média (abandono / negligência contínua)</option>
                            <option value="baixa" <?= ($dadosForm['urgencia'] ?? '') === 'baixa' ? 'selected' : '' ?>>🟢 Baixa (orientação / monitoramento)</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="especieDenuncia">Espécie do(s) animal(is)</label>
                        <select id="especieDenuncia" name="especie_animal" class="form-control">
                            <?php foreach (['Cachorro', 'Gato', 'Cachorros e Gatos', 'Outro animal doméstico'] as $esp): ?>
                                <option value="<?= $esp ?>" <?= ($dadosForm['especie_animal'] ?? 'Cachorro') === $esp ? 'selected' : '' ?>><?= $esp ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="qtdDenuncia">Quantidade aproximada de animais</label>
                        <input type="number" id="qtdDenuncia" name="quantidade_animais" class="form-control" min="1" max="99"
                               value="<?= (int)($dadosForm['quantidade_animais'] ?? 1) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="descricaoDenuncia">Descrição detalhada da situação <span class="req">*</span></label>
                    <textarea id="descricaoDenuncia" name="descricao" class="form-control" rows="4" maxlength="2000"
                              placeholder="Descreva o estado do animal, horários em que o abuso ou abandono ocorre, características do local ou informações que ajudem no resgate..." required><?= htmlspecialchars((string)($dadosForm['descricao'] ?? '')) ?></textarea>
                </div>

                <!-- 5. IDENTIFICAÇÃO OPCIONAL -->
                <div class="recommendation-preferences">
                    <label class="aviso-canal-label">
                        <input type="checkbox" name="anonima" id="checkAnonima" value="1"
                               <?= !empty($dadosForm['anonima']) ? 'checked' : '' ?>
                               onchange="document.getElementById('contatoDenunciaWrap').hidden = this.checked">
                        <span>Quero enviar esta denúncia de forma <strong>anônima</strong></span>
                    </label>
                    <div id="contatoDenunciaWrap" class="aviso-canal-fields" <?= !empty($dadosForm['anonima']) ? 'hidden' : '' ?>>
                        <label for="contatoDenuncia">Seu telefone ou e-mail para retorno da ONG (opcional)</label>
                        <input type="text" id="contatoDenuncia" name="contato_denunciante" class="form-control"
                               maxlength="120" placeholder="(11) 99999-9999 ou seu@email.com"
                               value="<?= htmlspecialchars((string)($dadosForm['contato_denunciante'] ?? ($usuarioLogado['email'] ?? ''))) ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    🚨 Enviar Denúncia às ONGs
                </button>
            </form>
        </div>
    </div>
</main>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/geolocalizacao.js"></script>
<script>
const ongsDenuncia = <?= $ongsJson ?: '[]' ?>;

function selecionarTipoDenuncia(tipo) {
    const inputTipo = document.getElementById('tipoDenunciaInput');
    const btnAbusivo = document.getElementById('btnTipoAbusivo');
    const btnAbandono = document.getElementById('btnTipoAbandono');
    const blocoAbuso = document.getElementById('blocoOpcoesAbuso');
    const blocoAbandono = document.getElementById('blocoOpcoesAbandono');

    inputTipo.value = tipo;
    const ehAbandono = tipo === 'animal_abandonado';

    btnAbusivo.classList.toggle('active', !ehAbandono);
    btnAbandono.classList.toggle('active', ehAbandono);

    blocoAbuso.hidden = ehAbandono;
    blocoAbandono.hidden = !ehAbandono;

    blocoAbuso.querySelectorAll('input[type="checkbox"]').forEach(cb => { cb.disabled = ehAbandono; });
    blocoAbandono.querySelectorAll('input[type="checkbox"]').forEach(cb => { cb.disabled = !ehAbandono; });
}

(function () {
    const latInput = document.getElementById('latDenuncia');
    const lngInput = document.getElementById('lngDenuncia');
    const statusCoords = document.getElementById('statusCoordsDenuncia');
    const ongSelect = document.getElementById('id_ong_denuncia');
    const ongHint = document.getElementById('ongSugeridaHint');

    const initLat = parseFloat(latInput.value) || -23.55052;
    const initLng = parseFloat(lngInput.value) || -46.633308;
    const mapa = L.map('mapa-denuncia', { scrollWheelZoom: true }).setView([initLat, initLng], latInput.value ? 15 : 6);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(mapa);

    let marcador = null;
    if (latInput.value && lngInput.value) {
        marcador = L.marker([initLat, initLng], { draggable: true }).addTo(mapa);
        marcador.on('dragend', () => {
            const p = marcador.getLatLng();
            definirCoordenadas(p.lat, p.lng);
        });
    }

    function calcularDistanciaKm(lat1, lng1, lat2, lng2) {
        const R = 6371;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLng = (lng2 - lng1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) ** 2 +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLng / 2) ** 2;
        return R * 2 * Math.asin(Math.min(1, Math.sqrt(a)));
    }

    function sugerirOngMaisProxima(lat, lng) {
        let melhor = null;
        let menorKm = Infinity;
        ongsDenuncia.forEach(ong => {
            const oLat = Number(ong.latitude);
            const oLng = Number(ong.longitude);
            if (!Number.isFinite(oLat) || !Number.isFinite(oLng)) return;
            const d = calcularDistanciaKm(lat, lng, oLat, oLng);
            if (d < menorKm) {
                menorKm = d;
                melhor = ong;
            }
        });
        if (melhor && ongSelect) {
            ongSelect.value = String(melhor.id_ong);
            if (ongHint) {
                ongHint.textContent = `ONG mais próxima sugerida: ${melhor.nome_ong} (~${menorKm.toFixed(1)} km).`;
            }
        }
    }

    function definirCoordenadas(lat, lng) {
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
        if (statusCoords) {
            statusCoords.textContent = `📍 Ponto marcado no mapa: ${lat.toFixed(5)}, ${lng.toFixed(5)}`;
        }
        if (!marcador) {
            marcador = L.marker([lat, lng], { draggable: true }).addTo(mapa);
            marcador.on('dragend', () => {
                const p = marcador.getLatLng();
                definirCoordenadas(p.lat, p.lng);
            });
        } else {
            marcador.setLatLng([lat, lng]);
        }
        sugerirOngMaisProxima(lat, lng);
    }

    mapa.on('click', (e) => {
        definirCoordenadas(e.latlng.lat, e.latlng.lng);
        if (window.MaviGeo) {
            MaviGeo.geocodificarReverso(e.latlng.lat, e.latlng.lng).then((geo) => {
                if (!geo) return;
                const endInput = document.getElementById('enderecoDenuncia');
                const cidInput = document.getElementById('cidadeUfDenuncia');
                if (endInput && !endInput.value.trim() && geo.endereco) endInput.value = geo.endereco;
                if (cidInput && !cidInput.value.trim() && geo.cidadeUf) cidInput.value = geo.cidadeUf;
            });
        }
    });

    if (window.MaviGeo) {
        const geoCtrl = MaviGeo.iniciarLocalizacaoAutomatica({
            bannerEl: document.getElementById('geoBannerDenuncia'),
            statusEl: statusCoords,
            btnPermitirEl: document.getElementById('btnPermitirGeoDenuncia'),
            btnRecusarEl: document.getElementById('btnRecusarGeoDenuncia'),
            solicitarAoCarregar: !(latInput.value && lngInput.value),
            aoObterCoordenadas: (lat, lng) => {
                definirCoordenadas(lat, lng);
                mapa.flyTo([lat, lng], 16, { duration: 0.8 });
            },
            aoObterEndereco: (geo, sobrescrever) => {
                const endInput = document.getElementById('enderecoDenuncia');
                const cidInput = document.getElementById('cidadeUfDenuncia');
                if (endInput && (sobrescrever || !endInput.value.trim()) && geo.endereco) {
                    endInput.value = geo.endereco;
                }
                if (cidInput && (sobrescrever || !cidInput.value.trim()) && geo.cidadeUf) {
                    cidInput.value = geo.cidadeUf;
                }
            }
        });
        document.getElementById('btnGpsDenuncia').addEventListener('click', () => {
            geoCtrl.then(ctrl => ctrl && ctrl.capturar(true));
        });
    }
})();
</script>

<?php require_once __DIR__ . '/../assets/footer.php'; ?>
