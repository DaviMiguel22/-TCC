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

                <?php if (!empty($flash)): ?>
                    <div class="alert alert-<?= htmlspecialchars($flash['tipo'] ?? 'info') ?>" role="status">
                        <span><?= htmlspecialchars($flash['texto'] ?? '') ?></span>
                        <button type="button" class="btn-link" onclick="this.parentElement.remove()" aria-label="Fechar mensagem">&times;</button>
                    </div>
                <?php endif; ?>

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
                        <label for="raca_animal">Raça <small>(opcional — preencha se você souber)</small></label>
                        <input type="text" id="raca_animal" name="raca_animal" class="form-control"
                               maxlength="60" list="listaRacasSugeridas"
                               placeholder="Ex: SRD (Vira-lata), Labrador, Siamês... ou deixe em branco">
                        <datalist id="listaRacasSugeridas">
                            <option value="SRD (Vira-lata)">
                            <option value="Labrador">
                            <option value="Golden Retriever">
                            <option value="Poodle">
                            <option value="Shih Tzu">
                            <option value="Pinscher">
                            <option value="Dachshund">
                            <option value="Buldogue">
                            <option value="Pastor Alemão">
                            <option value="Siamês">
                            <option value="Persa">
                            <option value="Angorá">
                            <option value="Maine Coon">
                        </datalist>
                        <div class="raca-quick-options">
                            <label class="raca-nao-sei-label">
                                <input type="checkbox" id="racaNaoSeiCheck">
                                <span>Não sei informar a raça</span>
                            </label>
                            <small id="raca-hint">Se não souber, basta marcar a opção ou deixar em branco.</small>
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
                        <label for="foto_perfil">1. Foto de Perfil do Animal <small>(capa principal, opcional)</small></label>
                        <label for="foto_perfil" class="foto-upload-area" id="fotoUploadArea">
                            <div id="fotoUploadPlaceholder">
                                <span style="font-size:38px;">📷</span>
                                <strong>Escolha a foto de perfil principal</strong>
                                <small>JPG, PNG ou WebP — máx. 20 MB</small>
                            </div>
                            <img id="foto-preview" alt="Prévia da foto de perfil" style="display:none;width:100%;max-height:260px;object-fit:cover;border-radius:var(--radius-md);">
                        </label>
                        <input type="file" id="foto_perfil" name="foto_perfil" class="foto-upload-input"
                               accept="image/jpeg,image/png,image/webp">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                            <small id="perfil-hint">Sem foto de perfil? O sistema usa a imagem padrão e preserva o perfil.</small>
                            <button type="button" class="btn-link" id="btnLimparPerfil" hidden>Remover</button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="midias_extras">2. Mais fotos ou vídeos do animal <small>(galeria — opcional, não substitui a foto de perfil)</small></label>
                        <label for="midias_extras" class="foto-upload-area foto-upload-extras" id="extrasUploadArea">
                            <div id="extrasUploadPlaceholder">
                                <span style="font-size:34px;">🎞️</span>
                                <strong>Adicionar várias fotos ou vídeos à galeria</strong>
                                <small>JPG, PNG, WebP, MP4 ou WebM — máx. 20 MB por arquivo</small>
                            </div>
                        </label>
                        <input type="file" id="midias_extras" name="midias_extras[]" class="foto-upload-input"
                               accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" multiple>
                        <small id="midias-count-hint">Você pode clicar novamente ou arrastar mais arquivos para acumular fotos e vídeos sem alterar a foto de perfil.</small>
                        <div id="extrasPreviewGrid" class="extras-preview-grid" hidden></div>
                    </div>

                    <!-- Resumo rápido antes de publicar -->
                    <div class="doar-resumo" id="resumoFinal">
                        <span class="section-label">📋 RESUMO DO CADASTRO</span>
                        <div class="resumo-grid">
                            <div><small>Nome</small><strong id="res-nome">—</strong></div>
                            <div><small>Espécie</small><strong id="res-especie">—</strong></div>
                            <div><small>Raça</small><strong id="res-raca">Não informada</strong></div>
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
        const racaEl = document.getElementById('raca_animal');
        const naoSeiRaca = document.getElementById('racaNaoSeiCheck');
        if (!porte) { alert('Por favor, selecione o porte.'); return; }
        if (!obs) { alert('Por favor, informe uma observação sobre o pet.'); return; }
        // Atualiza resumo
        const especieEl = document.querySelector('input[name="cachorro"]:checked');
        const sexoEl = document.querySelector('input[name="sexo"]:checked');
        const racaValor = (racaEl && !(naoSeiRaca && naoSeiRaca.checked)) ? racaEl.value.trim() : '';
        document.getElementById('res-nome').textContent = document.getElementById('nome_animal').value;
        document.getElementById('res-especie').textContent = especieEl ? (especieEl.value === '1' ? '🐕 Cachorro' : '🐈 Gato') : '—';
        document.getElementById('res-raca').textContent = racaValor !== '' ? racaValor : 'Não informada';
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

    // Controle "Não sei informar a raça"
    const racaInput = document.getElementById('raca_animal');
    const racaNaoSei = document.getElementById('racaNaoSeiCheck');
    const racaHint = document.getElementById('raca-hint');
    if (racaInput && racaNaoSei) {
        racaNaoSei.addEventListener('change', function () {
            if (this.checked) {
                racaInput.value = '';
                racaInput.readOnly = true;
                racaInput.placeholder = 'Raça não informada';
                if (racaHint) racaHint.textContent = 'Tudo bem! O cadastro seguirá sem raça definida.';
            } else {
                racaInput.readOnly = false;
                racaInput.placeholder = 'Ex: SRD (Vira-lata), Labrador, Siamês... ou deixe em branco';
                if (racaHint) racaHint.textContent = 'Se não souber, basta marcar a opção ou deixar em branco.';
                racaInput.focus();
            }
        });
        racaInput.addEventListener('input', function () {
            if (this.value.trim() !== '' && racaNaoSei.checked) {
                racaNaoSei.checked = false;
                racaInput.readOnly = false;
            }
        });
    }

    // Contador de caracteres
    const obsInput = document.getElementById('observacao');
    const charCount = document.getElementById('char-count');
    obsInput.addEventListener('input', function () {
        charCount.textContent = this.value.length;
    });

    // 1. Preview da foto de perfil principal
    const fotoInput = document.getElementById('foto_perfil');
    const fotoPreview = document.getElementById('foto-preview');
    const fotoPlaceholder = document.getElementById('fotoUploadPlaceholder');
    const perfilHint = document.getElementById('perfil-hint');
    const btnLimparPerfil = document.getElementById('btnLimparPerfil');

    function atualizarPreviewPerfil() {
        if (fotoPreview.dataset.url) {
            URL.revokeObjectURL(fotoPreview.dataset.url);
            delete fotoPreview.dataset.url;
        }
        const file = (fotoInput.files && fotoInput.files[0]) || null;
        if (file && file.type.startsWith('image/')) {
            fotoPreview.dataset.url = URL.createObjectURL(file);
            fotoPreview.src = fotoPreview.dataset.url;
            fotoPreview.style.display = 'block';
            fotoPlaceholder.style.display = 'none';
            if (perfilHint) perfilHint.textContent = 'Foto de perfil selecionada: ' + file.name;
            if (btnLimparPerfil) btnLimparPerfil.hidden = false;
        } else {
            fotoPreview.style.display = 'none';
            fotoPlaceholder.style.display = 'flex';
            if (perfilHint) perfilHint.textContent = 'Sem foto de perfil? O sistema usa a imagem padrão e preserva o perfil.';
            if (btnLimparPerfil) btnLimparPerfil.hidden = true;
        }
    }

    fotoInput.addEventListener('change', atualizarPreviewPerfil);
    if (btnLimparPerfil) {
        btnLimparPerfil.addEventListener('click', function () {
            fotoInput.value = '';
            atualizarPreviewPerfil();
        });
    }

    // Drag-and-drop na área da foto de perfil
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
            const singleDt = new DataTransfer();
            singleDt.items.add(dt.files[0]);
            fotoInput.files = singleDt.files;
            fotoInput.dispatchEvent(new Event('change'));
        }
    });

    // 2. Galeria múltipla de fotos e vídeos extras (acumula sem substituir a foto de perfil)
    const extrasInput = document.getElementById('midias_extras');
    const extrasArea = document.getElementById('extrasUploadArea');
    const extrasGrid = document.getElementById('extrasPreviewGrid');
    const midiasHint = document.getElementById('midias-count-hint');
    const dtExtras = new DataTransfer();

    function renderizarExtras() {
        extrasGrid.querySelectorAll('img[data-obj-url]').forEach(img => URL.revokeObjectURL(img.dataset.objUrl));
        extrasGrid.innerHTML = '';

        const arquivos = Array.from(dtExtras.files);
        extrasGrid.hidden = arquivos.length === 0;
        if (midiasHint) {
            midiasHint.textContent = arquivos.length > 0
                ? `${arquivos.length} arquivo(s) adicionado(s) à galeria (a foto de perfil não será substituída).`
                : 'Você pode clicar novamente ou arrastar mais arquivos para acumular fotos e vídeos sem alterar a foto de perfil.';
        }

        arquivos.forEach((file, idx) => {
            const card = document.createElement('div');
            card.className = 'extras-preview-item';

            if (file.type.startsWith('image/')) {
                const url = URL.createObjectURL(file);
                const img = document.createElement('img');
                img.src = url;
                img.dataset.objUrl = url;
                img.alt = file.name;
                card.appendChild(img);
            } else {
                const badge = document.createElement('div');
                badge.className = 'extras-video-thumb';
                badge.innerHTML = '<i class="fa-solid fa-film" aria-hidden="true"></i><span>Vídeo</span>';
                card.appendChild(badge);
            }

            const nomeEl = document.createElement('small');
            nomeEl.textContent = file.name;
            card.appendChild(nomeEl);

            const rmBtn = document.createElement('button');
            rmBtn.type = 'button';
            rmBtn.className = 'extras-remove-btn';
            rmBtn.setAttribute('aria-label', 'Remover arquivo');
            rmBtn.textContent = '×';
            rmBtn.addEventListener('click', () => {
                const novoDt = new DataTransfer();
                Array.from(dtExtras.files).forEach((f, i) => {
                    if (i !== idx) novoDt.items.add(f);
                });
                dtExtras.items.clear();
                Array.from(novoDt.files).forEach(f => dtExtras.items.add(f));
                extrasInput.files = dtExtras.files;
                renderizarExtras();
            });
            card.appendChild(rmBtn);
            extrasGrid.appendChild(card);
        });
    }

    function adicionarArquivosExtras(lista) {
        Array.from(lista || []).forEach(file => {
            const jaExiste = Array.from(dtExtras.files).some(f => f.name === file.name && f.size === file.size);
            if (!jaExiste) {
                dtExtras.items.add(file);
            }
        });
        extrasInput.files = dtExtras.files;
        renderizarExtras();
    }

    extrasInput.addEventListener('change', function () {
        adicionarArquivosExtras(this.files);
    });

    ['dragover', 'dragenter'].forEach(evt => {
        extrasArea.addEventListener(evt, function (e) { e.preventDefault(); this.classList.add('drag-over'); });
    });
    ['dragleave', 'drop'].forEach(evt => {
        extrasArea.addEventListener(evt, function (e) { e.preventDefault(); this.classList.remove('drag-over'); });
    });
    extrasArea.addEventListener('drop', function (e) {
        if (e.dataTransfer && e.dataTransfer.files.length) {
            adicionarArquivosExtras(e.dataTransfer.files);
        }
    });
})();
</script>

<?php require_once __DIR__ . '/../assets/footer.php'; ?>
