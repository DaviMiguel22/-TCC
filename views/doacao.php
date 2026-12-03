<?php
// views/doacao.php
$pageTitle = "M.A.V.I. – Apoiar e Doar";
$pageDescription = "Apoie as ONGs parceiras da M.A.V.I. com doações rápidas via PIX, ração, vacinas e cuidados veterinários.";
require_once __DIR__ . '/../assets/header.php';

$ongsLista = !empty($ongs) ? $ongs : [[
    'id_ong' => 1,
    'nome_ong' => 'M.A.V.I. Matriz',
    'localizacao' => 'São Paulo - SP',
    'email' => 'contato@apoiopet.org'
]];
$temUsuarioLogado = !empty($usuarioLogado['nome']);
?>

<main class="standard-page">
    <div class="auth-wrapper auth-wrapper-form">
        <div class="auth-card donation-card-fast">

            <div class="auth-header">
                <span class="auth-logo">❤️</span>
                <h1>Doação Rápida</h1>
                <p>Escolha a ONG, toque em uma opção de apoio e confirme em segundos.</p>
            </div>

            <?php if (!empty($flash)): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['tipo'] ?? 'info') ?>" style="margin-bottom: 18px;">
                    <span><?= htmlspecialchars($flash['texto'] ?? '') ?></span>
                </div>
            <?php endif; ?>

            <form action="index.php?pagina=doacao" method="POST" id="formDoacaoRapida">

                <div class="form-group">
                    <label for="id_ong">1. ONG beneficiada</label>
                    <select id="id_ong" name="id_ong" class="form-control" required onchange="atualizarChavePix()">
                        <?php foreach ($ongsLista as $ong): ?>
                            <option
                                value="<?= htmlspecialchars((string)$ong['id_ong']) ?>"
                                data-pix="<?= htmlspecialchars($ong['email'] ?? 'contato@apoiopet.org') ?>">
                                <?= htmlspecialchars(!empty($ong['nome_ong']) ? $ong['nome_ong'] : 'ONG #' . $ong['id_ong']) ?><?= !empty($ong['localizacao']) ? ' — ' . htmlspecialchars($ong['localizacao']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <div class="donation-step-header">
                        <label>2. Escolha rápida</label>
                        <div class="donation-freq-toggle" role="group" aria-label="Frequência da doação">
                            <button type="button" class="donation-freq-btn active" data-freq="unica">Única</button>
                            <button type="button" class="donation-freq-btn" data-freq="mensal">Mensal</button>
                        </div>
                    </div>

                    <div class="donation-presets" role="group" aria-label="Opções rápidas de doação">
                        <button type="button" class="donation-chip" data-valor="PIX solidário de R$ 10" data-pix="1" data-impacto="Ajuda com petiscos e cuidados básicos.">PIX R$ 10</button>
                        <button type="button" class="donation-chip" data-valor="PIX solidário de R$ 20" data-pix="1" data-impacto="Garante 2 dias de alimentação para um pet.">PIX R$ 20</button>
                        <button type="button" class="donation-chip active" data-valor="PIX solidário de R$ 50" data-pix="1" data-impacto="Ajuda a alimentar 1 pet por cerca de 15 dias.">PIX R$ 50</button>
                        <button type="button" class="donation-chip" data-valor="PIX solidário de R$ 100" data-pix="1" data-impacto="Contribui com vacinas e consultas veterinárias.">PIX R$ 100</button>
                        <button type="button" class="donation-chip" data-valor="PIX solidário de R$ 200" data-pix="1" data-impacto="Apoia castração ou tratamento completo.">PIX R$ 200</button>
                        <button type="button" class="donation-chip" data-valor="Doação de 10kg de ração" data-pix="0" data-impacto="Alimenta cães ou gatos resgatados no abrigo.">10kg de Ração</button>
                        <button type="button" class="donation-chip" data-valor="Apoio com vacinas/vermífugo" data-pix="0" data-impacto="Protege novos animais recém-resgatados.">Vacinas / Vermífugo</button>
                        <button type="button" class="donation-chip" data-valor="Doação de cobertores e camas" data-pix="0" data-impacto="Traz conforto e abrigo nos dias frios.">Cobertores / Camas</button>
                        <button type="button" class="donation-chip" data-valor="Apoio para castração" data-pix="0" data-impacto="Ajuda no controle e saúde dos resgatados.">Castração</button>
                        <button type="button" class="donation-chip" data-valor="" data-pix="0" data-impacto="Descreva abaixo como você prefere ajudar.">Outro</button>
                    </div>
                    <p class="donation-impact-hint" id="donationImpactHint">🐾 Ajuda a alimentar 1 pet por cerca de 15 dias.</p>
                </div>

                <div class="donation-pix-strip" id="donationPixStrip">
                    <div>
                        <small>Chave PIX (E-mail da ONG)</small>
                        <strong id="pixKeyText"><?= htmlspecialchars($ongsLista[0]['email'] ?? 'contato@apoiopet.org') ?></strong>
                    </div>
                    <button type="button" class="btn btn-sm btn-secondary" id="btnCopiarPix" onclick="copiarChavePix()">Copiar PIX</button>
                </div>

                <div class="form-group">
                    <label for="observacao">Descrição da doação * (máx 50 caracteres)</label>
                    <input type="text" id="observacao" name="observacao" class="form-control" maxlength="50" value="PIX solidário de R$ 50" placeholder="Ex: Doação de 10kg de ração ou PIX solidário" required>
                </div>

                <?php if ($temUsuarioLogado): ?>
                    <div class="donation-donor-summary">
                        <span>Doando como <strong><?= htmlspecialchars($usuarioLogado['nome']) ?></strong></span>
                        <button type="button" class="btn-link" onclick="document.getElementById('donorExtraFields').open = !document.getElementById('donorExtraFields').open">Editar dados</button>
                    </div>
                <?php endif; ?>

                <details class="donation-optional-details" id="donorExtraFields">
                    <summary><?= $temUsuarioLogado ? 'Dados de contato (já preenchidos)' : 'Seus dados para contato (opcional)' ?></summary>
                    <div class="donation-optional-body">
                        <div class="form-group">
                            <label for="nome">Nome (máx 30 caracteres)</label>
                            <input type="text" id="nome" name="nome" class="form-control" maxlength="30" value="<?= htmlspecialchars($usuarioLogado['nome'] ?? '') ?>" placeholder="Anônimo">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="email">E-mail</label>
                                <input type="email" id="email" name="email" class="form-control" maxlength="100" value="<?= htmlspecialchars($usuarioLogado['email'] ?? '') ?>" placeholder="seu@email.com">
                            </div>
                            <div class="form-group">
                                <label for="telefone">WhatsApp</label>
                                <input type="tel" id="telefone" name="telefone" class="form-control" maxlength="11" placeholder="11999999999">
                            </div>
                        </div>
                    </div>
                </details>

                <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 14px;">
                    Confirmar Doação ❤️
                </button>

            </form>

            <div class="auth-footer">
                <a href="index.php?pagina=home">← Voltar para a Página Inicial</a>
            </div>

        </div>
    </div>
</main>

<script>
(function() {
    const chips = document.querySelectorAll('.donation-chip');
    const freqBtns = document.querySelectorAll('.donation-freq-btn');
    const obsInput = document.getElementById('observacao');
    const pixStrip = document.getElementById('donationPixStrip');
    const impactHint = document.getElementById('donationImpactHint');

    let frequenciaAtual = 'unica';
    let valorBaseAtual = 'PIX solidário de R$ 50';

    function atualizarObservacao() {
        if (valorBaseAtual === '') {
            obsInput.value = '';
            obsInput.focus();
            return;
        }
        const texto = frequenciaAtual === 'mensal'
            ? ('Mensal: ' + valorBaseAtual).slice(0, 50)
            : valorBaseAtual.slice(0, 50);
        obsInput.value = texto;
    }

    freqBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            freqBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            frequenciaAtual = btn.getAttribute('data-freq') || 'unica';
            if (valorBaseAtual !== '') {
                atualizarObservacao();
            }
        });
    });

    chips.forEach(chip => {
        chip.addEventListener('click', () => {
            chips.forEach(c => c.classList.remove('active'));
            chip.classList.add('active');

            valorBaseAtual = chip.getAttribute('data-valor') || '';
            const ehPix = chip.getAttribute('data-pix') === '1';
            const impacto = chip.getAttribute('data-impacto') || '';

            if (pixStrip) {
                pixStrip.hidden = !ehPix;
            }
            if (impactHint && impacto) {
                impactHint.textContent = '🐾 ' + impacto;
            }

            atualizarObservacao();
        });
    });

    window.atualizarChavePix = function() {
        const select = document.getElementById('id_ong');
        const pixEl = document.getElementById('pixKeyText');
        if (!select || !pixEl) return;
        const opt = select.options[select.selectedIndex];
        pixEl.textContent = (opt && opt.getAttribute('data-pix')) || 'contato@apoiopet.org';
    };

    window.copiarChavePix = function() {
        const pixEl = document.getElementById('pixKeyText');
        const btn = document.getElementById('btnCopiarPix');
        if (!pixEl || !btn) return;
        const texto = pixEl.textContent.trim();
        if (navigator.clipboard && texto) {
            navigator.clipboard.writeText(texto).then(() => {
                const orig = btn.textContent;
                btn.textContent = 'Copiado!';
                setTimeout(() => { btn.textContent = orig; }, 1800);
            }).catch(() => {});
        }
    };
})();
</script>

<?php require_once __DIR__ . '/../assets/footer.php'; ?>
