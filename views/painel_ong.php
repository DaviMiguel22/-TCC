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
                        <?= htmlspecialchars($animal['status']) ?>
                    </span>
                </div>

                <!-- Corpo do card -->
                <div class="pet-card-body">
                    <h3 class="pet-card-title"><?= htmlspecialchars($animal['nome']) ?></h3>

                    <div class="pet-card-meta">
                        <span><?= htmlspecialchars($animal['especie']) ?></span>
                        <span><?= htmlspecialchars($animal['porte']) ?></span>
                        <span><?= htmlspecialchars($animal['idade']) ?></span>
                        <span><?= htmlspecialchars($animal['sexo']) ?></span>
                    </div>

                    <?php if (!empty($animal['obs'])): ?>
                        <p class="pet-card-desc"><?= htmlspecialchars($animal['obs']) ?></p>
                    <?php endif; ?>

                    <!-- Botão para abrir formulário de edição -->
                    <div class="pet-card-actions">
                        <button type="button"
                                class="btn btn-sm btn-secondary btn-block ong-toggle-edit"
                                data-target="edit-<?= (int)$animal['id'] ?>">
                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Editar Perfil
                        </button>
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
                                    <?php foreach (['Disponivel' => 'Disponível', 'Adotada' => 'Adotado(a)', 'indisponivel' => 'Indisponível'] as $value => $label): ?>
                                        <option value="<?= $value ?>" <?= $animal['status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>

                            <label class="ong-full">
                                Descrição e Observações
                                <textarea maxlength="255" rows="3" name="observacao" class="form-control"><?= htmlspecialchars($animal['obs'] ?? '') ?></textarea>
                            </label>

                            <label class="ong-full">
                                Foto (opcional — substitui a atual)
                                <input type="file" name="foto_animal"
                                       accept="image/jpeg,image/png,image/webp" class="ong-photo-input">
                                <small>JPG, PNG ou WebP, até 5 MB. Sem nova foto, a atual é preservada.</small>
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
