<?php
// views/doar.php
$pageTitle = "M.A.V.I. – Cadastrar Animal para Doação";
require_once __DIR__ . '/../assets/header.php';
?>

<main class="standard-page">
    <div class="auth-wrapper auth-wrapper-form">
        <div class="auth-card doar-card">

            <div class="auth-header">
                <span class="auth-logo">🐾</span>
                <h1>Cadastrar Animal para Doação</h1>
                <p>Ajude um cãozinho ou gatinho a encontrar um novo lar cheio de carinho.</p>
            </div>

            <!-- Indicador de Progresso -->
            <div class="doar-steps">
                <div class="doar-step active" id="step-indicator-1">
                    <span class="doar-step-num">1</span>
                    <span>Identidade</span>
                </div>
                <div class="doar-step-line"></div>
                <div class="doar-step" id="step-indicator-2">
                    <span class="doar-step-num">2</span>
                    <span>Características</span>
                </div>
                <div class="doar-step-line"></div>
                <div class="doar-step" id="step-indicator-3">
                    <span class="doar-step-num">3</span>
                    <span>Foto &amp; Envio</span>
                </div>
            </div>

            <form action="index.php?pagina=doar" method="POST" enctype="multipart/form-data" id="formDoar">

                <!-- ETAPA 1: Identidade -->
                <div class="doar-passo" id="passo-1">
                    <div class="form-group">
                        <label for="nome_animal">Nome do Pet <span class="req">*</span></label>
                        <input type="text" id="nome_animal" name="nome_animal" class="form-control form-control-lg"
                               maxlength="30" placeholder="Ex: Thor, Bolinha, Pipoca..." required autofocus>
                        <small>Máximo de 30 caracteres.</small>
                    </div>

                    <div class="form-group">
                        <label>Espécie <span class="req">*</span></label>
                        <div class="visual-selector" role="group">
                            <label class="visual-option" for="especie-cachorro">
                                <input type="radio" id="especie-cachorro" name="cachorro" value="1" required>
                                <span class="visual-option-inner">
                                    <span class="visual-option-icon">🐕</span>
                                    <span class="visual-option-label">Cachorro</span>
                                </span>
                            </label>
                            <label class="visual-option" for="especie-gato">
                                <input type="radio" id="especie-gato" name="cachorro" value="0" required>
                                <span class="visual-option-inner">
                                    <span class="visual-option-icon">🐈</span>
                                    <span class="visual-option-label">Gato</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Sexo <span class="req">*</span></label>
                        <div class="visual-selector" role="group">
                            <label class="visual-option" for="sexo-femea">
                                <input type="radio" id="sexo-femea" name="sexo" value="F" required>
                                <span class="visual-option-inner">
                                    <span class="visual-option-icon">♀</span>
                                    <span class="visual-option-label">Fêmea</span>
                                </span>
                            </label>
                            <label class="visual-option" for="sexo-macho">
                                <input type="radio" id="sexo-macho" name="sexo" value="M" required>
                                <span class="visual-option-inner">
                                    <span class="visual-option-icon">♂</span>
                                    <span class="visual-option-label">Macho</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <button type="button" class="btn btn-primary btn-block btn-lg" id="btn-passo-1">
                        Próximo — Características →
                    </button>
                </div>

                <!-- ETAPA 2: Características -->
                <div class="doar-passo" id="passo-2" hidden>
                    <div class="form-group">
                        <label>Porte <span class="req">*</span></label>
                        <div class="visual-selector visual-selector-3" role="group">
                            <label class="visual-option" for="porte-pequeno">
                                <input type="radio" id="porte-pequeno" name="porte" value="Pequeno" required>
                                <span class="visual-option-inner">
                                    <span class="visual-option-icon" style="font-size: 20px;">🐩</span>
                                    <span class="visual-option-label">Pequeno</span>
                                    <span class="visual-option-hint">até 10 kg</span>
                                </span>
                            </label>
                            <label class="visual-option" for="porte-medio">
                                <input type="radio" id="porte-medio" name="porte" value="Médio" required>
                                <span class="visual-option-inner">
                                    <span class="visual-option-icon" style="font-size: 26px;">🐕</span>
                                    <span class="visual-option-label">Médio</span>
                                    <span class="visual-option-hint">10–25 kg</span>
                                </span>
                            </label>
                            <label class="visual-option" for="porte-grande">
                                <input type="radio" id="porte-grande" name="porte" value="Grande" required>
                                <span class="visual-option-inner">
                                    <span class="visual-option-icon" style="font-size: 32px;">🦮</span>
                                    <span class="visual-option-label">Grande</span>
                                    <span class="visual-option-hint">acima de 25 kg</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="idade">Idade estimada (em anos) <span class="req">*</span></label>
                        <div class="idade-selector-wrap">
                            <button type="button" class="idade-btn" id="idadeDecr" aria-label="Diminuir">−</button>
                            <input type="number" id="idade" name="idade" min="0" max="25" value="1"
                                   class="form-control idade-input" required readonly>
                            <button type="button" class="idade-btn" id="idadeIncr" aria-label="Aumentar">+</button>
                        </div>
                        <small id="idade-hint" style="text-align:center;display:block;">1 ano</small>
                    </div>

                    <div class="form-group">
                        <label for="observacao">Observações rápidas <span class="req">*</span> <small>(máx. 50 caracteres)</small></label>
                        <input type="text" id="observacao" name="observacao" class="form-control"
                               maxlength="50" placeholder="Ex: Muito dócil, brincalhão e vacinado" required>
                        <div class="char-counter"><span id="char-count">0</span>/50</div>
                    </div>

                    <div style="display:flex;gap:10px;">
                        <button type="button" class="btn btn-secondary" id="btn-voltar-1" style="flex:0 0 auto;">
                            ← Voltar
                        </button>
                        <button type="button" class="btn btn-primary btn-block btn-lg" id="btn-passo-2" style="flex:1;">
                            Próximo — Foto &amp; Envio →
                        </button>
                    </div>
                </div>

                <!-- ETAPA 3: Foto e Publicação -->
                <div class="doar-passo" id="passo-3" hidden>
                    <div class="form-group">
                        <label>Fotos ou vídeos do animal <small>(opcional — pode escolher vários)</small></label>
                        <label for="foto_animal" class="foto-upload-area" id="fotoUploadArea">
                            <div id="fotoUploadPlaceholder">
                                <span style="font-size:40px;">📷</span>
                                <strong>Clique ou arraste fotos ou vídeos aqui</strong>
                                <small>JPG, PNG, WebP, MP4 ou WebM — máx. 20 MB por arquivo</small>
                            </div>
                            <img id="foto-preview" alt="Prévia da foto" style="display:none;width:100%;max-height:280px;object-fit:cover;border-radius:var(--radius-md);">
                        </label>
                        <input type="file" id="foto_animal" name="midias_animal[]" class="foto-upload-input"
                               accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" multiple>
                        <small id="midias-count-hint">Sem mídia? O sistema usará imagens padrão.</small>
                    </div>

                    <!-- Resumo rápido antes de publicar -->
                    <div class="doar-resumo" id="resumoFinal">
                        <span class="section-label">📋 RESUMO DO CADASTRO</span>
                        <div class="resumo-grid">
                            <div><small>Nome</small><strong id="res-nome">—</strong></div>
                            <div><small>Espécie</small><strong id="res-especie">—</strong></div>
                            <div><small>Sexo</small><strong id="res-sexo">—</strong></div>
                            <div><small>Porte</small><strong id="res-porte">—</strong></div>
                            <div><small>Idade</small><strong id="res-idade">—</strong></div>
                        </div>
                    </div>

                    <div style="display:flex;gap:10px;">
                        <button type="button" class="btn btn-secondary" id="btn-voltar-2" style="flex:0 0 auto;">
                            ← Voltar
                        </button>
                        <button type="submit" class="btn btn-primary btn-block btn-lg" style="flex:1;">
                            Publicar Pet para Adoção 🐾
                        </button>
                    </div>
                </div>

            </form>

            <div class="auth-footer">
                <a href="index.php?pagina=animais">← Voltar para o Catálogo de Animais</a>
            </div>

        </div>
    </div>
</main>

<script>
(function () {
    // Navegação entre etapas
    const passos = [
        document.getElementById('passo-1'),
        document.getElementById('passo-2'),
        document.getElementById('passo-3')
    ];
    const indicators = [
        document.getElementById('step-indicator-1'),
        document.getElementById('step-indicator-2'),
        document.getElementById('step-indicator-3')
    ];

    function irPara(n) {
        passos.forEach((p, i) => { p.hidden = (i !== n); });
        indicators.forEach((ind, i) => {
            ind.classList.toggle('active', i <= n);
            ind.classList.toggle('done', i < n);
        });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Validação passo 1 → 2
    document.getElementById('btn-passo-1').addEventListener('click', function () {
        const nome = document.getElementById('nome_animal').value.trim();
        const especie = document.querySelector('input[name="cachorro"]:checked');
        const sexo = document.querySelector('input[name="sexo"]:checked');
        if (!nome) { alert('Por favor, informe o nome do pet.'); return; }
        if (!especie) { alert('Por favor, selecione a espécie.'); return; }
        if (!sexo) { alert('Por favor, selecione o sexo.'); return; }
        irPara(1);
    });

    // Validação passo 2 → 3
    document.getElementById('btn-passo-2').addEventListener('click', function () {
        const porte = document.querySelector('input[name="porte"]:checked');
        const obs = document.getElementById('observacao').value.trim();
        if (!porte) { alert('Por favor, selecione o porte.'); return; }
        if (!obs) { alert('Por favor, informe uma observação sobre o pet.'); return; }
        // Atualiza resumo
        const especieEl = document.querySelector('input[name="cachorro"]:checked');
        const sexoEl = document.querySelector('input[name="sexo"]:checked');
        document.getElementById('res-nome').textContent = document.getElementById('nome_animal').value;
        document.getElementById('res-especie').textContent = especieEl ? (especieEl.value === '1' ? '🐕 Cachorro' : '🐈 Gato') : '—';
        document.getElementById('res-sexo').textContent = sexoEl ? (sexoEl.value === 'F' ? '♀ Fêmea' : '♂ Macho') : '—';
        document.getElementById('res-porte').textContent = porte.value;
        document.getElementById('res-idade').textContent = document.getElementById('idade').value + ' ano(s)';
        irPara(2);
    });

    document.getElementById('btn-voltar-1').addEventListener('click', () => irPara(0));
    document.getElementById('btn-voltar-2').addEventListener('click', () => irPara(1));

    // Contador de idade
    const idadeInput = document.getElementById('idade');
    const idadeHint = document.getElementById('idade-hint');
    function atualizarIdade() {
        const v = parseInt(idadeInput.value) || 0;
        idadeHint.textContent = v === 0 ? 'Menos de 1 ano' : v === 1 ? '1 ano' : v + ' anos';
    }
    document.getElementById('idadeDecr').addEventListener('click', function () {
        if (parseInt(idadeInput.value) > 0) { idadeInput.value = parseInt(idadeInput.value) - 1; atualizarIdade(); }
    });
    document.getElementById('idadeIncr').addEventListener('click', function () {
        if (parseInt(idadeInput.value) < 25) { idadeInput.value = parseInt(idadeInput.value) + 1; atualizarIdade(); }
    });
    atualizarIdade();

    // Contador de caracteres
    const obsInput = document.getElementById('observacao');
    const charCount = document.getElementById('char-count');
    obsInput.addEventListener('input', function () {
        charCount.textContent = this.value.length;
    });

    // Preview da foto com área clicável estilizada
    const fotoInput = document.getElementById('foto_animal');
    const fotoPreview = document.getElementById('foto-preview');
    const fotoPlaceholder = document.getElementById('fotoUploadPlaceholder');
    const midiasHint = document.getElementById('midias-count-hint');

    fotoInput.addEventListener('change', function () {
        if (fotoPreview.dataset.url) URL.revokeObjectURL(fotoPreview.dataset.url);
        const files = Array.from(this.files || []);
        const firstImg = files.find(f => f.type.startsWith('image/'));
        if (midiasHint) {
            midiasHint.textContent = files.length > 0
                ? `${files.length} arquivo(s) selecionado(s).`
                : 'Sem mídia? O sistema usará imagens padrão.';
        }
        if (firstImg) {
            fotoPreview.dataset.url = URL.createObjectURL(firstImg);
            fotoPreview.src = fotoPreview.dataset.url;
            fotoPreview.style.display = 'block';
            fotoPlaceholder.style.display = 'none';
        } else {
            fotoPreview.style.display = 'none';
            fotoPlaceholder.style.display = 'flex';
        }
    });

    // Drag-and-drop na área de upload
    const uploadArea = document.getElementById('fotoUploadArea');
    ['dragover', 'dragenter'].forEach(evt => {
        uploadArea.addEventListener(evt, function (e) { e.preventDefault(); this.classList.add('drag-over'); });
    });
    ['dragleave', 'drop'].forEach(evt => {
        uploadArea.addEventListener(evt, function (e) { e.preventDefault(); this.classList.remove('drag-over'); });
    });
    uploadArea.addEventListener('drop', function (e) {
        const dt = e.dataTransfer;
        if (dt.files.length) {
            fotoInput.files = dt.files;
            fotoInput.dispatchEvent(new Event('change'));
        }
    });
})();
</script>

<?php require_once __DIR__ . '/../assets/footer.php'; ?>
