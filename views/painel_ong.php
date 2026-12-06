<?php
// views/painel_ong.php
if (empty($_SESSION['csrf_ong'])) {
    $_SESSION['csrf_ong'] = bin2hex(random_bytes(32));
}
$pageTitle = "M.A.V.I. – Painel de Gestão da ONG";
require_once __DIR__ . '/../assets/header.php';
?>

<main class="ong-panel">
    <div class="ong-panel-heading">
        <div>
            <span class="ong-kicker">ÁREA EXCLUSIVA PARA ONGS</span>
            <h1>Gerenciar Animais</h1>
            <p>Atualize os perfis, fotos e acompanhe em tempo real a situação de todos os pets cadastrados pela sua entidade.</p>
        </div>
        <a class="btn btn-primary" href="index.php?pagina=doar">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Cadastrar Animal
        </a>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['tipo'] ?? 'info') ?> ong-notice" role="status">
            <span><?= htmlspecialchars($flash['texto'] ?? '') ?></span>
        </div>
    <?php endif; ?>

    <div class="pet-grid ong-manage-grid">
        <?php foreach ($animais as $animal): ?>
            <article class="pet-card ong-pet-manage-card">

                <!-- Imagem igual ao catálogo animais.php -->
                <div class="pet-card-image-wrap">
                    <img src="<?= htmlspecialchars($animal['imagem']) ?>"
                         alt="Foto de <?= htmlspecialchars($animal['nome']) ?>"
                         loading="lazy">
                    <span class="pet-card-badge <?= htmlspecialchars($animal['status']) ?>">
                        <?= htmlspecialchars($animal['status_label'] ?? $animal['status']) ?>
                    </span>
                </div>

                <!-- Corpo do card -->
                <div class="pet-card-body">
                    <h3 class="pet-card-title"><?= htmlspecialchars($animal['nome']) ?></h3>

                    <div class="pet-card-meta">
                        <span><?= htmlspecialchars($animal['especie']) ?></span>
                        <?php if (!empty($animal['raca'])): ?>
                            <span><?= htmlspecialchars($animal['raca']) ?></span>
                        <?php endif; ?>
                        <span><?= htmlspecialchars($animal['porte']) ?></span>
                        <span><?= htmlspecialchars($animal['idade']) ?></span>
                        <span><?= htmlspecialchars($animal['sexo']) ?></span>
                    </div>

                    <?php if (!empty($animal['obs'])): ?>
                        <p class="pet-card-desc"><?= htmlspecialchars($animal['obs']) ?></p>
                    <?php endif; ?>

                    <!-- Botões para editar ou apagar o perfil do animal -->
                    <?php
                    $confirmApagarJs = htmlspecialchars(
                        json_encode(
                            'Tem certeza que deseja apagar permanentemente o perfil de ' . ($animal['nome'] ?? 'este animal') . '? Esta ação também remove histórico de adoções e avisos vinculados.',
                            JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT
                        ),
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                    <div class="pet-card-actions ong-card-manage-actions">
                        <button type="button"
                                class="btn btn-sm btn-secondary ong-toggle-edit"
                                data-target="edit-<?= (int)$animal['id'] ?>">
                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Editar Perfil
                        </button>
                        <form method="POST"
                              action="index.php?pagina=painel_ong&acao=apagar"
                              class="ong-delete-form"
                              onsubmit="return confirm(<?= $confirmApagarJs ?>);">
                            <input type="hidden" name="csrf_ong" value="<?= htmlspecialchars($_SESSION['csrf_ong']) ?>">
                            <input type="hidden" name="id_animal" value="<?= (int)$animal['id'] ?>">
                            <button type="submit"
                                    class="btn btn-sm btn-outline-danger"
                                    title="Apagar perfil de <?= htmlspecialchars($animal['nome']) ?>"
                                    aria-label="Apagar perfil de <?= htmlspecialchars($animal['nome']) ?>">
                                <i class="fa-solid fa-trash" aria-hidden="true"></i> Apagar
                            </button>
                        </form>
                    </div>

                    <!-- Formulário de edição (oculto por padrão) -->
                    <div class="ong-edit-panel" id="edit-<?= (int)$animal['id'] ?>" hidden>
                        <div class="ong-edit-panel-title">
                            <i class="fa-solid fa-sliders" aria-hidden="true"></i> Editar dados de <?= htmlspecialchars($animal['nome']) ?>
                        </div>

                        <form method="POST" action="index.php?pagina=painel_ong&acao=salvar"
                              class="ong-edit-form" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_ong" value="<?= htmlspecialchars($_SESSION['csrf_ong']) ?>">
                            <input type="hidden" name="id_animal" value="<?= (int)$animal['id'] ?>">

                            <label>
                                Nome do Pet
                                <input required maxlength="30" name="nome_animal"
                                       value="<?= htmlspecialchars($animal['nome']) ?>" class="form-control">
                            </label>

                            <label>
                                Idade estimada (anos)
                                <input required type="number" min="0" max="40" name="idade"
                                       value="<?= (int)$animal['idade_num'] ?>" class="form-control">
                            </label>

                            <label>
                                Porte
                                <select name="porte" class="form-control">
                                    <?php foreach (['Pequeno', 'Médio', 'Grande'] as $op): ?>
                                        <option value="<?= $op ?>" <?= $animal['porte'] === $op ? 'selected' : '' ?>><?= $op ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>

                            <label>
                                Sexo
                                <select name="sexo" class="form-control">
                                    <option value="F" <?= $animal['sexo_sigla'] === 'F' ? 'selected' : '' ?>>Fêmea</option>
                                    <option value="M" <?= $animal['sexo_sigla'] === 'M' ? 'selected' : '' ?>>Macho</option>
                                </select>
                            </label>

                            <label>
                                Espécie
                                <select name="cachorro" class="form-control">
                                    <option value="1" <?= $animal['cachorro'] ? 'selected' : '' ?>>Cachorro</option>
                                    <option value="0" <?= !$animal['cachorro'] ? 'selected' : '' ?>>Gato</option>
                                </select>
                            </label>

                            <label>
                                Situação
                                <select name="status" class="form-control">
                                    <?php foreach (['Disponivel' => 'Disponível', 'Adotado' => 'Adotado', 'Adotada' => 'Adotada', 'indisponivel' => 'Indisponível'] as $value => $label): ?>
                                        <option value="<?= $value ?>" <?= $animal['status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>

                            <label class="ong-full">
                                Raça (opcional — se souber)
                                <input maxlength="60" name="raca_animal"
                                       value="<?= htmlspecialchars($animal['raca'] ?? '') ?>"
                                       placeholder="Ex: SRD (Vira-lata), Labrador, Siamês..." class="form-control">
                            </label>

                            <label class="ong-full">
                                Descrição e Observações
                                <textarea maxlength="255" rows="3" name="observacao" class="form-control"><?= htmlspecialchars($animal['obs'] ?? '') ?></textarea>
                            </label>

                            <label class="ong-full">
                                Foto de perfil (opcional — substitui apenas a capa atual)
                                <input type="file" name="foto_animal"
                                       accept="image/jpeg,image/png,image/webp" class="ong-photo-input">
                                <small>JPG, PNG ou WebP, até 5 MB. Sem nova foto, a atual é preservada.</small>
                            </label>

                            <label class="ong-full">
                                Adicionar mais fotos ou vídeos à galeria (não substitui a foto de perfil)
                                <input type="file" name="midias_extras[]" multiple
                                       accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" class="ong-photo-input">
                                <small>Selecione uma ou mais fotos/vídeos para enriquecer o carrossel mantendo a foto de perfil.</small>
                            </label>

                            <div class="ong-full" style="display:flex;gap:8px;">
                                <button type="button" class="btn btn-secondary ong-toggle-edit"
                                        data-target="edit-<?= (int)$animal['id'] ?>" style="flex:0 0 auto;">
                                    Cancelar
                                </button>
                                <button class="btn btn-primary btn-block" type="submit" style="flex:1;">
                                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Salvar Alterações
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <section class="ong-denuncias-section" id="denuncias-recebidas">
        <div class="ong-panel-heading" style="margin-top: 52px;">
            <div>
                <span class="ong-kicker">PROTEÇÃO ANIMAL • OCORRÊNCIAS</span>
                <h2>Denúncias de Maus-Tratos &amp; Abandono</h2>
                <p>Acompanhe os registros enviados com endereço e coordenadas para atendimento da sua ONG.</p>
            </div>
            <a class="btn btn-secondary" href="index.php?pagina=denunciar">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Nova Denúncia
            </a>
        </div>

        <?php if (empty($denuncias)): ?>
            <div class="ongs-empty">
                <div>🛡️</div>
                <h3>Nenhuma denúncia registrada no momento</h3>
                <p>Quando usuários registrarem denúncias com localização, elas aparecerão aqui para acompanhamento.</p>
            </div>
        <?php else: ?>
            <div class="ongs-grid">
                <?php foreach ($denuncias as $d):
                    $tipoLabel = Denuncia::rotuloTipo((string)($d['tipo_denuncia'] ?? 'dono_abusivo'));
                    $situacoesLista = is_string($d['situacoes'] ?? null)
                        ? (json_decode($d['situacoes'], true) ?: [])
                        : (array)($d['situacoes'] ?? []);
                    $hasCoords = is_numeric($d['latitude'] ?? null) && is_numeric($d['longitude'] ?? null);
                    $mapsQuery = $hasCoords
                        ? ($d['latitude'] . ',' . $d['longitude'])
                        : rawurlencode(trim(($d['endereco'] ?? '') . ' ' . ($d['cidade_uf'] ?? '')));
                    $statusDen = (string)($d['status'] ?? 'pendente');
                ?>
                    <article class="ong-card denuncia-ong-card">
                        <div class="ong-card-top">
                            <span class="ong-status">
                                <i></i> <?= htmlspecialchars($tipoLabel) ?>
                            </span>
                            <span class="denuncia-urgencia-tag urgencia-<?= htmlspecialchars((string)($d['urgencia'] ?? 'alta')) ?>">
                                <?= htmlspecialchars(strtoupper((string)($d['urgencia'] ?? 'alta'))) ?>
                            </span>
                        </div>

                        <h3>
                            <?= (int)($d['quantidade_animais'] ?? 1) ?>x <?= htmlspecialchars((string)($d['especie_animal'] ?? 'Animal')) ?>
                            <small style="display:inline;font-weight:500;">(<?= htmlspecialchars($statusDen) ?>)</small>
                        </h3>

                        <p class="ong-address"><span>📍</span><?= htmlspecialchars((string)($d['endereco'] ?? '')) ?> — <?= htmlspecialchars((string)($d['cidade_uf'] ?? '')) ?></p>
                        <?php if (!empty($d['ponto_referencia'])): ?>
                            <p class="ong-phone"><span>🧭</span>Ref.: <?= htmlspecialchars((string)$d['ponto_referencia']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($situacoesLista)): ?>
                            <div class="pet-card-meta" style="margin-top:8px;">
                                <?php foreach ($situacoesLista as $sit): ?>
                                    <span><?= htmlspecialchars((string)$sit) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <p class="pet-card-desc" style="margin-top:8px;"><?= nl2br(htmlspecialchars((string)($d['descricao'] ?? ''))) ?></p>
                        <small>
                            <?= !empty($d['anonima']) ? '🕵️ Denúncia anônima' : '📞 Contato: ' . htmlspecialchars((string)(($d['contato_denunciante'] ?? '') !== '' ? $d['contato_denunciante'] : 'Não informado')) ?>
                        </small>

                        <div class="ong-card-actions" style="flex-wrap:wrap;">
                            <a class="btn-route" target="_blank" rel="noopener"
                               href="https://www.google.com/maps/search/?api=1&query=<?= htmlspecialchars($mapsQuery) ?>">
                                Ver Local no Mapa ↗
                            </a>
                            <form method="POST" action="index.php?pagina=denunciar&acao=atualizar_status" style="display:flex;gap:6px;flex:1;">
                                <input type="hidden" name="csrf_ong" value="<?= htmlspecialchars($_SESSION['csrf_ong']) ?>">
                                <input type="hidden" name="id_denuncia" value="<?= (int)($d['id_denuncia'] ?? 0) ?>">
                                <select name="status" class="form-control" style="min-height:36px;padding:4px 8px;font-size:12px;">
                                    <option value="pendente" <?= $statusDen === 'pendente' ? 'selected' : '' ?>>Pendente</option>
                                    <option value="em_analise" <?= $statusDen === 'em_analise' ? 'selected' : '' ?>>Em análise</option>
                                    <option value="resolvida" <?= $statusDen === 'resolvida' ? 'selected' : '' ?>>Resolvida</option>
                                </select>
                                <button type="submit" class="btn-map" style="flex:0 0 auto;">Atualizar</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<script>
// Toggle do painel de edição inline
document.querySelectorAll('.ong-toggle-edit').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const targetId = this.dataset.target;
        const panel = document.getElementById(targetId);
        if (!panel) return;
        const isHidden = panel.hidden;
        // Fechar todos os outros painéis abertos
        document.querySelectorAll('.ong-edit-panel').forEach(function (p) { p.hidden = true; });
        panel.hidden = !isHidden;
        if (!panel.hidden) {
            panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    });
});
</script>

<?php require_once __DIR__ . '/../assets/footer.php'; ?>
