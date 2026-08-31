<?php
// views/animais.php
$pageTitle = "Apoio Pet - Animais para Adoção";
require_once __DIR__ . '/../assets/header.php';
?>

<main style="padding: 40px 0 60px;">

    <!-- CABEÇALHO DA PÁGINA DE ANIMAIS -->
    <div class="section-heading">
        <span>🐾</span>
        <h2>Encontre Seu Novo Melhor Amigo</h2>
        <p>Todos os nossos animais são resgatados, avaliados, vacinados e cheios de amor para dar.</p>
    </div>

    <!-- CAIXA DE BUSCA E FILTROS -->
    <div class="search-filter-wrapper">
        <form class="search-box-unified" method="GET" action="index.php">
            <input type="hidden" name="pagina" value="animais">
            <span>🔍</span>
            <input type="text" name="busca" value="<?= htmlspecialchars($busca ?? '') ?>" placeholder="Busque por nome, porte (pequeno, médio, grande), sexo ou temperamento...">
            <?php if (!empty($busca)): ?>
                <a href="index.php?pagina=animais" class="btn btn-sm btn-secondary" style="margin-right: 5px;" title="Limpar busca">Limpar</a>
            <?php endif; ?>
            <button type="submit">Buscar Pet</button>
        </form>
    </div>

    <!-- GRADE DE ANIMAIS -->
    <div class="pet-grid">
        <?php if (!empty($pets)): ?>
            <?php foreach ($pets as $p): ?>
                <article class="pet-card">
                    <div class="pet-card-image-wrap">
                        <img src="<?= htmlspecialchars($p['imagem']) ?>" alt="<?= htmlspecialchars($p['nome']) ?>">
                        <span class="pet-card-badge <?= htmlspecialchars($p['status']) ?>">
                            <?= htmlspecialchars($p['status']) ?>
                        </span>
                    </div>
                    <div class="pet-card-body">
                        <h3 class="pet-card-title"><?= htmlspecialchars($p['nome']) ?></h3>
                        <div class="pet-card-meta">
                            <span><?= htmlspecialchars($p['porte']) ?></span>
                            <span><?= htmlspecialchars($p['idade']) ?></span>
                            <span><?= htmlspecialchars($p['sexo']) ?></span>
                        </div>
                        <p class="pet-card-desc"><?= htmlspecialchars($p['obs']) ?></p>
                        <div class="pet-card-actions">
                            <button class="btn btn-sm btn-primary btn-block" onclick='abrirModalPet(<?= json_encode($p) ?>)'>
                                Conhecer <?= htmlspecialchars($p['nome']) ?> ❤️
                            </button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 50px 20px; background: #fff; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                <span style="font-size: 40px; display: block; margin-bottom: 10px;">🐶🔍</span>
                <h3>Nenhum animal encontrado para "<?= htmlspecialchars($busca) ?>"</h3>
                <p style="color: var(--color-text-muted); margin: 10px 0 20px;">Tente buscar por termos mais genéricos como "Pequeno", "Fêmea", "Macho" ou "Médio".</p>
                <a href="index.php?pagina=animais" class="btn btn-secondary">Ver todos os animais</a>
            </div>
        <?php endif; ?>
    </div>

</main>

<!-- MODAL DE DETALHES DO PET -->
<div id="modalPetDetalhes" class="modal" onclick="if(event.target===this) fecharModal('modalPetDetalhes')">
    <div class="modal-content">
        <button class="modal-close" onclick="fecharModal('modalPetDetalhes')">&times;</button>
        <img id="mPetImg" class="modal-pet-img" src="" alt="Foto do pet">
        <h3 id="mPetNome" style="text-align: center; font-size: 22px; font-weight: 800; color: var(--color-dark); margin-bottom: 5px;"></h3>
        <p id="mPetStatus" style="text-align: center; font-weight: 700; margin-bottom: 15px;"></p>

        <div class="modal-info-list">
            <div class="modal-info-item">
                <span><strong>Porte:</strong></span>
                <span id="mPetPorte"></span>
            </div>
            <div class="modal-info-item">
                <span><strong>Idade:</strong></span>
                <span id="mPetIdade"></span>
            </div>
            <div class="modal-info-item">
                <span><strong>Sexo:</strong></span>
                <span id="mPetSexo"></span>
            </div>
            <div class="modal-info-item">
                <span><strong>Observações:</strong></span>
                <span id="mPetObs"></span>
            </div>
        </div>

        <button type="button" class="btn btn-primary btn-block" id="mPetBtnAdotar" onclick="iniciarAdocao()">
            Quero Adotar Este Pet ❤️
        </button>
    </div>
</div>

<!-- MODAL DE ADOÇÃO -->
<div id="modalAdocao" class="modal" onclick="if(event.target===this) fecharModal('modalAdocao')">
    <div class="modal-content">
        <button class="modal-close" onclick="fecharModal('modalAdocao')">&times;</button>
        <h3 style="font-size: 22px; font-weight: 800; color: var(--color-dark); margin-bottom: 10px; text-align: center;">
            Solicitação de Adoção 🐾
        </h3>
        <p style="text-align: center; color: var(--color-text-muted); margin-bottom: 20px;" id="modalAdocaoSubtitulo">
            Preencha os dados para registrar seu interesse.
        </p>

        <?php if (!empty($usuarioLogado['nome'])): ?>
            <form action="index.php?pagina=animais&acao=adotar&origem=animais" method="POST">
                <input type="hidden" name="id_animal" id="campoIdAnimal" value="1">
                
                <div class="modal-info-list">
                    <div class="modal-info-item">
                        <span><strong>Adotante:</strong></span>
                        <span><?= htmlspecialchars($usuarioLogado['nome']) ?></span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="obsAdocao">Mensagem para a equipe da ONG (opcional):</label>
                    <textarea class="form-control" id="obsAdocao" name="mensagem" rows="3" placeholder="Fale um pouco sobre o espaço na sua residência e sua experiência com animais..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    Confirmar Solicitação de Adoção ❤️
                </button>
            </form>
        <?php else: ?>
            <div style="background: var(--color-primary-light); padding: 20px; border-radius: var(--radius-sm); margin-bottom: 20px; text-align: center;">
                <p style="color: var(--color-primary); font-weight: 700; margin-bottom: 10px;">
                    Você precisa estar logado para enviar uma solicitação de adoção.
                </p>
                <p style="font-size: 13px; color: var(--color-text-muted);">
                    Crie sua conta em menos de 1 minuto ou faça login para continuar.
                </p>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="index.php?pagina=login" class="btn btn-secondary btn-block">Fazer Login</a>
                <a href="index.php?pagina=cadastro" class="btn btn-primary btn-block">Criar Conta</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    let petAtual = null;

    function abrirModalPet(pet) {
        petAtual = pet;
        document.getElementById('mPetImg').src = pet.imagem;
        document.getElementById('mPetNome').innerText = pet.nome;
        document.getElementById('mPetStatus').innerText = pet.status;
        document.getElementById('mPetStatus').className = pet.status;
        document.getElementById('mPetPorte').innerText = pet.porte;
        document.getElementById('mPetIdade').innerText = pet.idade;
        document.getElementById('mPetSexo').innerText = pet.sexo;
        document.getElementById('mPetObs').innerText = pet.obs;
        document.getElementById('modalPetDetalhes').style.display = 'flex';
    }

    function iniciarAdocao() {
        if (petAtual) {
            fecharModal('modalPetDetalhes');
            document.getElementById('campoIdAnimal').value = petAtual.id;
            document.getElementById('modalAdocaoSubtitulo').innerText = `Você está solicitando a adoção de: ${petAtual.nome}`;
            document.getElementById('modalAdocao').style.display = 'flex';
        }
    }

    function fecharModal(id) {
        document.getElementById(id).style.display = 'none';
    }
</script>

<?php require_once __DIR__ . '/../assets/footer.php'; ?>