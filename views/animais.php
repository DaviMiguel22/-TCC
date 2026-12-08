<?php
// views/animais.php
$pageTitle = "M.A.V.I. – Quero Adotar";
$pageDescription = "Conheça cães e gatos disponíveis para adoção responsável na plataforma M.A.V.I. e encontre seu novo melhor amigo.";
$bodyClass = 'animais-tiktok-body';
require_once __DIR__ . '/../assets/header.php';
$totalPets = is_array($pets ?? null) ? count($pets) : 0;
?>

<main class="tiktok-web-shell">

    <!-- BARRA LATERAL ESTILO TIKTOK WEB -->
    <aside class="tiktok-sidebar" aria-label="Navegação Quero Adotar">
        <div class="tiktok-sidebar-brand">
            <span>🐾</span>
            <div>
                <strong>Quero Adotar</strong>
                <small>Perfis em destaque</small>
            </div>
        </div>

        <form class="tiktok-search-form" method="GET" action="index.php">
            <input type="hidden" name="pagina" value="animais">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="text" name="busca" value="<?= htmlspecialchars($busca ?? '') ?>" placeholder="Buscar pet, porte..." aria-label="Pesquisar animais">
            <?php if (!empty($busca)): ?>
                <a href="index.php?pagina=animais" class="tiktok-search-clear" title="Limpar busca" aria-label="Limpar busca">&times;</a>
            <?php endif; ?>
        </form>

        <nav class="tiktok-nav-list" aria-label="Filtros rápidos">
            <button type="button" class="tiktok-nav-item active" data-filter="todos">
                <i class="fa-solid fa-house" aria-hidden="true"></i>
                <span>Para Você</span>
                <small><?= $totalPets ?></small>
            </button>
            <button type="button" class="tiktok-nav-item" data-filter="disponiveis">
                <i class="fa-solid fa-heart-circle-check" aria-hidden="true"></i>
                <span>Disponíveis</span>
            </button>
            <button type="button" class="tiktok-nav-item" data-filter="cachorros">
                <i class="fa-solid fa-dog" aria-hidden="true"></i>
                <span>Cachorros</span>
            </button>
            <button type="button" class="tiktok-nav-item" data-filter="gatos">
                <i class="fa-solid fa-cat" aria-hidden="true"></i>
                <span>Gatos</span>
            </button>
            <button type="button" class="tiktok-nav-item" data-filter="curtidos">
                <i class="fa-solid fa-heart" aria-hidden="true"></i>
                <span>Curtidos</span>
            </button>
        </nav>

        <div class="tiktok-sidebar-divider"></div>

        <div class="view-mode-toggle tiktok-view-toggle" role="group" aria-label="Modo de visualização">
            <button type="button" class="view-mode-btn active" id="btnModoReels" onclick="alternarModoVisualizacao('reels')">
                <i class="fa-solid fa-film" aria-hidden="true"></i> Feed
            </button>
            <button type="button" class="view-mode-btn" id="btnModoGrade" onclick="alternarModoVisualizacao('grade')">
                <i class="fa-solid fa-grip" aria-hidden="true"></i> Grade
            </button>
        </div>

        <p class="tiktok-sidebar-tip">
            <strong>Dica rápida:</strong><br>
            Role o mouse ↑↓ ou use as setas para navegar entre os perfis.
        </p>
    </aside>

    <!-- ÁREA PRINCIPAL -->
    <section class="tiktok-main-area">
        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['tipo'] ?? 'info') ?>" role="status">
                <span><?= htmlspecialchars($flash['texto'] ?? '') ?></span>
                <button type="button" class="btn-link" onclick="this.parentElement.remove()" aria-label="Fechar mensagem">&times;</button>
            </div>
        <?php endif; ?>

        <?php if (!empty($pets)): ?>
            <!-- MODO 1: FEED TIKTOK WEB -->
            <div class="reels-stage" id="modoReelsSection" aria-label="Feed de perfis de animais">
                <div class="tiktok-player-group">
                    <div class="reels-phone-frame">
                        <div class="reels-viewport" id="reelsViewport" tabindex="0">
                            <?php foreach ($pets as $idx => $p):
                                $ehDisponivel = !empty($p['disponivel']) || (stripos($p['status'] ?? '', 'indispon') === false && stripos($p['status'] ?? '', 'dispon') !== false);
                                $ehAdotado = !empty($p['adotado']) || stripos($p['status'] ?? '', 'adotad') !== false;
                                $statusLabel = $p['status_label'] ?? $p['status'];
                                $termoAdotado = (($p['sexo_sigla'] ?? '') === 'M') ? 'adotado' : 'adotada';
                                $especieSlug = !empty($p['cachorro']) ? 'cachorro' : 'gato';
                                $midias = !empty($p['midias']) && is_array($p['midias'])
                                    ? $p['midias']
                                    : [['tipo' => 'image', 'url' => $p['imagem']]];
                                $totalMidias = count($midias);
                                $petJson = htmlspecialchars(json_encode($p, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
                            ?>
                                <article
                                    class="reel-slide"
                                    data-id="<?= (int)$p['id'] ?>"
                                    data-status="<?= $ehDisponivel ? 'disponivel' : 'indisponivel' ?>"
                                    data-especie="<?= $especieSlug ?>"
                                    data-media-index="0"
                                    data-media-total="<?= $totalMidias ?>">

                                    <!-- CARROSSEL DE MÚLTIPLAS IMAGENS / VÍDEOS -->
                                    <div class="reel-media-track">
                                        <?php foreach ($midias as $mIdx => $m):
                                            $mTipo = ($m['tipo'] ?? 'image') === 'video' ? 'video' : 'image';
                                            $mUrl = htmlspecialchars($m['url']);
                                        ?>
                                            <div class="reel-media-item<?= $mIdx === 0 ? ' active' : '' ?>" data-media-idx="<?= $mIdx ?>">
                                                <?php if ($mTipo === 'video'): ?>
                                                    <video
                                                        class="reel-bg-img reel-video-el"
                                                        src="<?= $mUrl ?>"
                                                        playsinline
                                                        loop
                                                        muted
                                                        preload="metadata"></video>
                                                    <button type="button" class="reel-mute-btn" onclick="toggleMuteVideo(event, this)" aria-label="Ativar ou desativar som">
                                                        <i class="fa-solid fa-volume-xmark"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <img
                                                        src="<?= $mUrl ?>"
                                                        alt="<?= htmlspecialchars($p['nome']) ?> (mídia <?= $mIdx + 1 ?>)"
                                                        class="reel-bg-img"
                                                        loading="<?= ($idx < 2 && $mIdx === 0) ? 'eager' : 'lazy' ?>">
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <div class="reel-gradient-top"></div>
                                    <div class="reel-gradient-bottom"></div>
                                    <div class="reel-heart-burst" aria-hidden="true">❤️</div>

                                    <?php if ($totalMidias > 1): ?>
                                        <!-- BARRAS DE PROGRESSO SUPERIORES -->
                                        <div class="reel-media-bars" role="tablist" aria-label="Mídias de <?= htmlspecialchars($p['nome']) ?>">
                                            <?php for ($b = 0; $b < $totalMidias; $b++): ?>
                                                <button
                                                    type="button"
                                                    class="reel-media-bar<?= $b === 0 ? ' active' : '' ?>"
                                                    onclick="irParaMidiaSlide(this.closest('.reel-slide'), <?= $b ?>)"
                                                    aria-label="Ver mídia <?= $b + 1 ?> de <?= $totalMidias ?>"></button>
                                            <?php endfor; ?>
                                        </div>

                                        <!-- SETAS LATERAIS PARA TROCAR FOTO/VÍDEO -->
                                        <button type="button" class="reel-media-arrow prev" onclick="trocarMidiaSlide(this.closest('.reel-slide'), -1)" aria-label="Mídia anterior">
                                            <i class="fa-solid fa-chevron-left"></i>
                                        </button>
                                        <button type="button" class="reel-media-arrow next" onclick="trocarMidiaSlide(this.closest('.reel-slide'), 1)" aria-label="Próxima mídia">
                                            <i class="fa-solid fa-chevron-right"></i>
                                        </button>
                                    <?php endif; ?>

                                    <!-- TOPO DO PERFIL -->
                                    <div class="reel-top-bar">
                                        <span class="pet-card-badge <?= htmlspecialchars($p['status']) ?>">
                                            <?= htmlspecialchars($statusLabel) ?>
                                        </span>
                                        <div class="reel-top-pills">
                                            <?php if ($totalMidias > 1): ?>
                                                <span class="reel-counter-pill" data-media-counter>📷 1/<?= $totalMidias ?></span>
                                            <?php endif; ?>
                                            <span class="reel-counter-pill" data-counter><?= ($idx + 1) ?> / <?= $totalPets ?></span>
                                        </div>
                                    </div>

                                    <!-- LEGENDA / PERFIL DO ANIMAL -->
                                    <div class="reel-caption">
                                        <div class="reel-author-row">
                                            <span class="reel-avatar">🐾</span>
                                            <span class="reel-handle">@mavi.resgate • <?= htmlspecialchars($p['especie']) ?></span>
                                        </div>

                                        <h3 class="reel-pet-name"><?= htmlspecialchars($p['nome']) ?></h3>

                                        <div class="reel-meta-tags">
                                            <?php if (!empty($p['raca'])): ?>
                                                <span>🐾 <?= htmlspecialchars($p['raca']) ?></span>
                                            <?php endif; ?>
                                            <span>📏 <?= htmlspecialchars($p['porte']) ?></span>
                                            <span>🎂 <?= htmlspecialchars($p['idade']) ?></span>
                                            <span><?= ($p['sexo_sigla'] ?? '') === 'M' ? '♂' : '♀' ?> <?= htmlspecialchars($p['sexo']) ?></span>
                                            <span>🛡️ Vacinado</span>
                                        </div>

                                        <p class="reel-pet-desc"><?= htmlspecialchars($p['obs']) ?></p>

                                        <div class="reel-cta-row">
                                            <?php if ($ehAdotado): ?>
                                                <div class="reel-adopted-notice">
                                                    🏠 Já foi <?= $termoAdotado ?> com amor ❤️
                                                </div>
                                            <?php elseif ($ehDisponivel): ?>
                                                <button type="button" class="btn btn-primary reel-main-cta" onclick='iniciarAdocaoDireta(<?= $petJson ?>)'>
                                                    Quero Adotar <?= htmlspecialchars($p['nome']) ?> ❤️
                                                </button>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-primary reel-main-cta" onclick='iniciarAdocaoDireta(<?= $petJson ?>)'>
                                                    Solicitar / Avisar-me 🔔
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- BARRA DE AÇÕES LATERAL DIREITA (NO CELULAR FICA SOBRE O CARD, NO PC AO LADO) -->
                                    <aside class="reel-actions" aria-label="Ações do perfil de <?= htmlspecialchars($p['nome']) ?>">
                                        <button type="button" class="reel-action-btn reel-like-btn" data-like-id="<?= (int)$p['id'] ?>" onclick="toggleCurtidaReel(<?= (int)$p['id'] ?>, this)" aria-label="Curtir <?= htmlspecialchars($p['nome']) ?>">
                                            <span class="reel-action-circle"><i class="fa-regular fa-heart"></i></span>
                                            <small class="reel-like-label">Curtir</small>
                                        </button>

                                        <?php if (!$ehAdotado): ?>
                                        <button type="button" class="reel-action-btn reel-adopt-action" onclick='iniciarAdocaoDireta(<?= $petJson ?>)' aria-label="<?= $ehDisponivel ? 'Adotar' : 'Avisar-me sobre' ?> <?= htmlspecialchars($p['nome']) ?>">
                                            <span class="reel-action-circle reel-action-primary"><i class="fa-solid <?= $ehDisponivel ? 'fa-paw' : 'fa-bell' ?>"></i></span>
                                            <small><?= $ehDisponivel ? 'Adotar' : 'Avisar' ?></small>
                                        </button>
                                        <?php endif; ?>

                                        <button type="button" class="reel-action-btn" onclick='abrirModalPet(<?= $petJson ?>)' aria-label="Ver detalhes de <?= htmlspecialchars($p['nome']) ?>">
                                            <span class="reel-action-circle"><i class="fa-solid fa-circle-info"></i></span>
                                            <small>Detalhes</small>
                                        </button>

                                        <button type="button" class="reel-action-btn" onclick='compartilharPet(<?= $petJson ?>)' aria-label="Compartilhar <?= htmlspecialchars($p['nome']) ?>">
                                            <span class="reel-action-circle"><i class="fa-solid fa-share"></i></span>
                                            <small>Enviar</small>
                                        </button>
                                    </aside>
                                </article>
                            <?php endforeach; ?>
                        </div>

                        <!-- ESTADO VAZIO DO FILTRO RÁPIDO -->
                        <div class="reels-empty-filter" id="reelsEmptyFilter" hidden>
                            <span>🐾</span>
                            <p>Nenhum animal encontrado neste filtro.</p>
                            <button type="button" class="btn btn-sm btn-primary" onclick="aplicarFiltroRapido('todos')">Mostrar todos</button>
                        </div>
                    </div>
                </div>

                <!-- CONTROLES FIXOS ESTILO TIKTOK WEB (↑ / ↓) -->
                <div class="reels-nav-controls" aria-label="Navegar entre perfis">
                    <button type="button" class="reels-nav-btn" id="btnReelPrev" onclick="navegarReel(-1)" title="Perfil anterior (↑ ou roda do mouse)" aria-label="Perfil anterior">
                        <i class="fa-solid fa-arrow-up"></i>
                    </button>
                    <span class="reels-nav-hint" id="reelsNavPos">1/<?= $totalPets ?></span>
                    <button type="button" class="reels-nav-btn" id="btnReelNext" onclick="navegarReel(1)" title="Próximo perfil (↓ ou roda do mouse)" aria-label="Próximo perfil">
                        <i class="fa-solid fa-arrow-down"></i>
                    </button>
                </div>
            </div>

            <!-- MODO 2: GRADE CLÁSSICA -->
            <div class="pet-grid tiktok-grade-grid" id="modoGradeSection" hidden>
                <?php foreach ($pets as $p):
                    $ehDisponivel = !empty($p['disponivel']) || (stripos($p['status'] ?? '', 'indispon') === false && stripos($p['status'] ?? '', 'dispon') !== false);
                    $ehAdotado = !empty($p['adotado']) || stripos($p['status'] ?? '', 'adotad') !== false;
                    $statusLabel = $p['status_label'] ?? $p['status'];
                    $especieSlug = !empty($p['cachorro']) ? 'cachorro' : 'gato';
                    $midiasCount = !empty($p['midias']) && is_array($p['midias']) ? count($p['midias']) : 1;
                    $petJson = htmlspecialchars(json_encode($p, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
                ?>
                    <article
                        class="pet-card"
                        data-id="<?= (int)$p['id'] ?>"
                        data-status="<?= $ehDisponivel ? 'disponivel' : 'indisponivel' ?>"
                        data-especie="<?= $especieSlug ?>">
                        <div class="pet-card-image-wrap">
                            <img src="<?= htmlspecialchars($p['imagem']) ?>" alt="<?= htmlspecialchars($p['nome']) ?>" loading="lazy">
                            <span class="pet-card-badge <?= htmlspecialchars($p['status']) ?>">
                                <?= htmlspecialchars($statusLabel) ?>
                            </span>
                            <?php if ($midiasCount > 1): ?>
                                <span class="pet-card-media-count">📷 <?= $midiasCount ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="pet-card-body">
                            <h3 class="pet-card-title"><?= htmlspecialchars($p['nome']) ?></h3>
                            <div class="pet-card-meta">
                                <?php if (!empty($p['raca'])): ?>
                                    <span><?= htmlspecialchars($p['raca']) ?></span>
                                <?php endif; ?>
                                <span><?= htmlspecialchars($p['porte']) ?></span>
                                <span><?= htmlspecialchars($p['idade']) ?></span>
                                <span><?= htmlspecialchars($p['sexo']) ?></span>
                            </div>
                            <p class="pet-card-desc"><?= htmlspecialchars($p['obs']) ?></p>
                            <div class="pet-card-actions">
                                <button type="button" class="btn btn-sm btn-primary btn-block" onclick='abrirModalPet(<?= $petJson ?>)'>
                                    <?= $ehAdotado ? 'Ver Perfil de ' . htmlspecialchars($p['nome']) . ' 🏠' : 'Conhecer ' . htmlspecialchars($p['nome']) . ' ❤️' ?>
                                </button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="auth-card" style="text-align: center; padding: 60px 24px; max-width: 680px; margin: 24px auto;">
                <span style="font-size: 48px; display: block; margin-bottom: 12px;">🐶🔍</span>
                <h3 style="font-size: 24px; margin-bottom: 8px;">Nenhum animal encontrado para "<?= htmlspecialchars($busca ?? '') ?>"</h3>
                <p style="margin-bottom: 24px;">Tente pesquisar por termos mais abrangentes como "Pequeno", "Médio", "Fêmea", "Macho" ou confira todo o nosso catálogo.</p>
                <a href="index.php?pagina=animais" class="btn btn-primary">Ver Todos os Animais</a>
            </div>
        <?php endif; ?>
    </section>

</main>

<!-- TOAST DE FEEDBACK -->
<div id="reelsToast" class="reels-toast" role="status" aria-live="polite" hidden></div>

<!-- MODAL DE DETALHES DO PET -->
<div id="modalPetDetalhes" class="modal" onclick="if(event.target===this) fecharModal('modalPetDetalhes')">
    <div class="modal-content">
        <button type="button" class="modal-close" onclick="fecharModal('modalPetDetalhes')" aria-label="Fechar">&times;</button>
        <div id="mPetMediaWrap" class="modal-media-wrap">
            <img id="mPetImg" class="modal-pet-img" src="" alt="Foto do pet">
        </div>
        <div id="mPetThumbs" class="modal-media-thumbs" hidden></div>
        <h3 id="mPetNome" style="text-align: center; font-size: 24px; margin-bottom: 4px;"></h3>
        <p id="mPetStatus" style="text-align: center; font-weight: 700; margin-bottom: 16px;"></p>

        <div class="modal-info-list">
            <div class="modal-info-item">
                <span><strong>Espécie:</strong></span>
                <span id="mPetEspecie"></span>
            </div>
            <div class="modal-info-item">
                <span><strong>Raça:</strong></span>
                <span id="mPetRaca"></span>
            </div>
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

        <div id="mPetAdoptedNotice" class="reel-adopted-notice modal-adopted-notice" hidden></div>
        <button type="button" class="btn btn-primary btn-block btn-lg" id="mPetBtnAdotar" onclick="iniciarAdocao()">
            Quero Adotar Este Pet ❤️
        </button>
    </div>
</div>

<!-- MODAL DE ADOÇÃO -->
<div id="modalAdocao" class="modal" onclick="if(event.target===this) fecharModal('modalAdocao')">
    <div class="modal-content">
        <button type="button" class="modal-close" onclick="fecharModal('modalAdocao')" aria-label="Fechar">&times;</button>
        <div class="section-heading" style="margin-bottom: 20px;">
            <span>🐾</span>
            <h3 style="font-size: 22px; margin-bottom: 6px;">Solicitação de Adoção</h3>
            <p id="modalAdocaoSubtitulo">Preencha os dados para registrar seu interesse oficial de adoção.</p>
        </div>

        <?php if (!empty($usuarioLogado['nome'])): ?>
            <form action="index.php?pagina=animais&acao=adotar&origem=animais" method="POST">
                <input type="hidden" name="id_animal" id="campoIdAnimal" value="1">
                
                <div class="modal-info-list">
                    <div class="modal-info-item">
                        <span><strong>Adotante:</strong></span>
                        <span><?= htmlspecialchars($usuarioLogado['nome']) ?></span>
                    </div>
                    <?php if (!empty($usuarioLogado['email'])): ?>
                    <div class="modal-info-item">
                        <span><strong>E-mail de contato:</strong></span>
                        <span><?= htmlspecialchars($usuarioLogado['email']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="obsAdocao">Mensagem para a equipe da ONG (opcional):</label>
                    <textarea class="form-control" id="obsAdocao" name="mensagem" rows="3" placeholder="Fale um pouco sobre o espaço na sua residência, rotina e sua experiência prévia com animais..."></textarea>
                </div>

                <?php require __DIR__ . '/../assets/aviso_disponibilidade_campos.php'; ?>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    Confirmar Solicitação de Adoção ❤️
                </button>
            </form>
        <?php else: ?>
            <div class="recommendation-preferences" style="text-align: center; padding: 24px;">
                <p style="color: var(--color-primary); font-weight: 700; margin-bottom: 8px;">
                    Você precisa estar logado para enviar uma solicitação de adoção.
                </p>
                <p style="font-size: 13.5px; margin-bottom: 0;">
                    Crie sua conta em menos de 1 minuto ou faça login para continuar.
                </p>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 18px;">
                <a href="index.php?pagina=login" class="btn btn-secondary btn-block">Fazer Login</a>
                <a href="index.php?pagina=cadastro" class="btn btn-primary btn-block">Criar Conta</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    let petAtual = null;
    let indiceReelAtual = 0;
    let wheelLockAte = 0;
    const LIKES_STORAGE_KEY = 'mavi_pets_curtidos';

    function obterCurtidos() {
        try {
            return JSON.parse(localStorage.getItem(LIKES_STORAGE_KEY) || '[]');
        } catch (e) {
            return [];
        }
    }

    function salvarCurtidos(lista) {
        try {
            localStorage.setItem(LIKES_STORAGE_KEY, JSON.stringify(lista));
        } catch (e) {}
    }

    function atualizarEstadoVisualCurtida(btn, curtido) {
        if (!btn) return;
        const icon = btn.querySelector('i');
        const label = btn.querySelector('.reel-like-label');
        btn.classList.toggle('liked', curtido);
        if (icon) {
            icon.className = curtido ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
        }
        if (label) {
            label.textContent = curtido ? 'Curtido' : 'Curtir';
        }
    }

    function toggleCurtidaReel(id, btn, forcarCurtir = false) {
        const curtidos = obterCurtidos();
        const jaCurtido = curtidos.includes(id);
        let novoEstado = forcarCurtir ? true : !jaCurtido;

        let atualizados = curtidos;
        if (novoEstado && !jaCurtido) {
            atualizados = [...curtidos, id];
        } else if (!novoEstado && jaCurtido) {
            atualizados = curtidos.filter(x => x !== id);
        }
        salvarCurtidos(atualizados);

        const targetBtn = btn || document.querySelector(`.reel-like-btn[data-like-id="${id}"]`);
        atualizarEstadoVisualCurtida(targetBtn, novoEstado);
    }

    function mostrarToast(texto) {
        const toast = document.getElementById('reelsToast');
        if (!toast) return;
        toast.textContent = texto;
        toast.hidden = false;
        clearTimeout(window.__reelsToastTimer);
        window.__reelsToastTimer = setTimeout(() => {
            toast.hidden = true;
        }, 2200);
    }

    function renderizarMidiaModal(midia) {
        const wrap = document.getElementById('mPetMediaWrap');
        if (!wrap) return;
        if (midia.tipo === 'video') {
            wrap.innerHTML = `<video class="modal-pet-img" src="${midia.url}" controls autoplay muted playsinline></video>`;
        } else {
            wrap.innerHTML = `<img id="mPetImg" class="modal-pet-img" src="${midia.url}" alt="Foto do pet">`;
        }
    }

    function abrirModalPet(pet) {
        petAtual = pet;
        const midias = Array.isArray(pet.midias) && pet.midias.length > 0
            ? pet.midias
            : [{ tipo: 'image', url: pet.imagem }];
        renderizarMidiaModal(midias[0]);

        const thumbsEl = document.getElementById('mPetThumbs');
        if (thumbsEl) {
            if (midias.length > 1) {
                thumbsEl.innerHTML = '';
                midias.forEach((m, i) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'modal-thumb-btn' + (i === 0 ? ' active' : '');
                    btn.innerHTML = m.tipo === 'video' ? '🎬 Vídeo' : `<img src="${m.url}" alt="Miniatura ${i + 1}">`;
                    btn.onclick = () => {
                        thumbsEl.querySelectorAll('.modal-thumb-btn').forEach(b => b.classList.remove('active'));
                        btn.classList.add('active');
                        renderizarMidiaModal(m);
                    };
                    thumbsEl.appendChild(btn);
                });
                thumbsEl.hidden = false;
            } else {
                thumbsEl.hidden = true;
                thumbsEl.innerHTML = '';
            }
        }

        document.getElementById('mPetNome').innerText = pet.nome;
        document.getElementById('mPetStatus').innerText = pet.status_label || pet.status;
        document.getElementById('mPetStatus').className = 'pet-card-badge ' + pet.status;
        document.getElementById('mPetEspecie').innerText = pet.especie || 'Pet';
        document.getElementById('mPetRaca').innerText = (pet.raca && String(pet.raca).trim() !== '') ? pet.raca : 'Não informada';
        document.getElementById('mPetPorte').innerText = pet.porte;
        document.getElementById('mPetIdade').innerText = pet.idade;
        document.getElementById('mPetSexo').innerText = pet.sexo;
        document.getElementById('mPetObs').innerText = pet.obs;

        const ehAdotado = Boolean(pet.adotado) || /adotad/i.test(pet.status || '');
        const ehDisponivel = Boolean(pet.disponivel) || (/dispon/i.test(pet.status || '') && !/indispon/i.test(pet.status || ''));
        const btnAdotar = document.getElementById('mPetBtnAdotar');
        const noticeAdotado = document.getElementById('mPetAdoptedNotice');
        const termoAdotado = (pet.sexo_sigla === 'M') ? 'adotado' : 'adotada';

        if (btnAdotar && noticeAdotado) {
            if (ehAdotado) {
                btnAdotar.hidden = true;
                noticeAdotado.hidden = false;
                noticeAdotado.textContent = `🏠 ${pet.nome} já foi ${termoAdotado} e encontrou um novo lar!`;
            } else {
                btnAdotar.hidden = false;
                noticeAdotado.hidden = true;
                btnAdotar.textContent = ehDisponivel ? 'Quero Adotar Este Pet ❤️' : 'Solicitar / Avisar-me 🔔';
            }
        }
        document.getElementById('modalPetDetalhes').style.display = 'flex';
    }

    function iniciarAdocaoDireta(pet) {
        if (!pet || Boolean(pet.adotado) || /adotad/i.test(pet.status || '')) return;
        petAtual = pet;
        iniciarAdocao();
    }

    function iniciarAdocao() {
        if (!petAtual) return;
        if (Boolean(petAtual.adotado) || /adotad/i.test(petAtual.status || '')) return;
        fecharModal('modalPetDetalhes');
        const campoId = document.getElementById('campoIdAnimal');
        if (campoId) {
            campoId.value = petAtual.id;
        }
        const sub = document.getElementById('modalAdocaoSubtitulo');
        if (sub) {
            sub.innerText = `Você está solicitando a adoção de: ${petAtual.nome}`;
        }
        const grupoOng = document.getElementById('grupoOngDestino');
        if (grupoOng) {
            grupoOng.hidden = Boolean(petAtual.id_ong);
        }
        const ehDisponivel = Boolean(petAtual.disponivel) || (/dispon/i.test(petAtual.status || '') && !/indispon/i.test(petAtual.status || ''));
        const boxAviso = document.querySelector('#modalAdocao .aviso-notificacao-box');
        if (boxAviso) {
            boxAviso.hidden = ehDisponivel;
            boxAviso.querySelectorAll('input').forEach(inp => { inp.disabled = ehDisponivel; });
        }
        document.getElementById('modalAdocao').style.display = 'flex';
    }

    function fecharModal(id) {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
        if (id === 'modalPetDetalhes') {
            const wrap = document.getElementById('mPetMediaWrap');
            const v = wrap ? wrap.querySelector('video') : null;
            if (v) v.pause();
        }
    }

    function compartilharPet(pet) {
        const url = `${window.location.origin}${window.location.pathname}?pagina=animais&busca=${encodeURIComponent(pet.nome)}`;
        if (navigator.share) {
            navigator.share({
                title: `Adote ${pet.nome} na M.A.V.I.`,
                text: `Conheça ${pet.nome} (${pet.especie}, ${pet.porte}, ${pet.idade}) disponível na M.A.V.I.!`,
                url: url
            }).catch(() => {});
        } else if (navigator.clipboard) {
            navigator.clipboard.writeText(url).then(() => {
                mostrarToast(`Link do perfil de ${pet.nome} copiado!`);
            }).catch(() => {});
        }
    }

    function alternarModoVisualizacao(modo) {
        const reelsSec = document.getElementById('modoReelsSection');
        const gradeSec = document.getElementById('modoGradeSection');
        const btnReels = document.getElementById('btnModoReels');
        const btnGrade = document.getElementById('btnModoGrade');
        if (!reelsSec || !gradeSec) return;

        const ehReels = modo !== 'grade';
        reelsSec.hidden = !ehReels;
        gradeSec.hidden = ehReels;
        if (btnReels) btnReels.classList.toggle('active', ehReels);
        if (btnGrade) btnGrade.classList.toggle('active', !ehReels);
        sincronizarVideosReels();
    }

    function slidesVisiveis() {
        return Array.from(document.querySelectorAll('#reelsViewport .reel-slide')).filter(s => !s.hidden);
    }

    function sincronizarVideosReels() {
        const reelsSec = document.getElementById('modoReelsSection');
        const feedAtivo = reelsSec && !reelsSec.hidden;
        const visiveis = slidesVisiveis();

        document.querySelectorAll('#reelsViewport .reel-video-el').forEach(v => v.pause());
        if (!feedAtivo || visiveis.length === 0) return;

        const slideAtivo = visiveis[indiceReelAtual];
        if (!slideAtivo) return;
        const ativoItem = slideAtivo.querySelector('.reel-media-item.active video');
        if (ativoItem) {
            ativoItem.play().catch(() => {});
        }
    }

    function irParaMidiaSlide(slide, novoIdx) {
        if (!slide) return;
        const total = parseInt(slide.getAttribute('data-media-total') || '1', 10);
        if (total <= 1) return;
        const idx = ((novoIdx % total) + total) % total;
        slide.setAttribute('data-media-index', String(idx));

        slide.querySelectorAll('.reel-media-item').forEach((item, i) => {
            item.classList.toggle('active', i === idx);
            const v = item.querySelector('video');
            if (v) {
                if (i === idx) v.play().catch(() => {});
                else v.pause();
            }
        });
        slide.querySelectorAll('.reel-media-bar').forEach((bar, i) => {
            bar.classList.toggle('active', i === idx);
        });
        const mc = slide.querySelector('[data-media-counter]');
        if (mc) mc.textContent = `📷 ${idx + 1}/${total}`;
    }

    function trocarMidiaSlide(slide, delta) {
        if (!slide) return;
        const atual = parseInt(slide.getAttribute('data-media-index') || '0', 10);
        irParaMidiaSlide(slide, atual + delta);
    }

    function toggleMuteVideo(e, btn) {
        e.stopPropagation();
        const item = btn.closest('.reel-media-item');
        const video = item ? item.querySelector('video') : null;
        if (!video) return;
        video.muted = !video.muted;
        const icon = btn.querySelector('i');
        if (icon) {
            icon.className = video.muted ? 'fa-solid fa-volume-xmark' : 'fa-solid fa-volume-high';
        }
    }

    function atualizarPosicaoReel() {
        const viewport = document.getElementById('reelsViewport');
        const navPos = document.getElementById('reelsNavPos');
        const btnPrev = document.getElementById('btnReelPrev');
        const btnNext = document.getElementById('btnReelNext');
        if (!viewport) return;

        const visiveis = slidesVisiveis();
        const total = visiveis.length;
        if (total === 0) {
            indiceReelAtual = 0;
            if (navPos) navPos.textContent = '0/0';
            return;
        }
        const altura = viewport.clientHeight || 1;
        indiceReelAtual = Math.max(0, Math.min(total - 1, Math.round(viewport.scrollTop / altura)));
        if (navPos) navPos.textContent = `${indiceReelAtual + 1}/${total}`;
        if (btnPrev) btnPrev.disabled = indiceReelAtual <= 0;
        if (btnNext) btnNext.disabled = indiceReelAtual >= total - 1;

        visiveis.forEach((slide, i) => {
            const c = slide.querySelector('[data-counter]');
            if (c) c.textContent = `${i + 1} / ${total}`;
        });
        sincronizarVideosReels();
    }

    function navegarReel(direcao) {
        const viewport = document.getElementById('reelsViewport');
        if (!viewport) return;
        const visiveis = slidesVisiveis();
        if (visiveis.length === 0) return;

        const altura = viewport.clientHeight || 1;
        const proximo = Math.max(0, Math.min(visiveis.length - 1, indiceReelAtual + direcao));
        if (proximo === indiceReelAtual) return;

        indiceReelAtual = proximo;
        viewport.scrollTo({ top: proximo * altura, behavior: 'smooth' });
        atualizarPosicaoReel();
    }

    function aplicarFiltroRapido(filtro) {
        document.querySelectorAll('.tiktok-nav-item').forEach(c => {
            c.classList.toggle('active', c.getAttribute('data-filter') === filtro);
        });

        const curtidos = obterCurtidos();
        const corresponde = (el) => {
            const id = parseInt(el.getAttribute('data-id') || '0', 10);
            const status = el.getAttribute('data-status');
            const especie = el.getAttribute('data-especie');
            if (filtro === 'disponiveis') return status === 'disponivel';
            if (filtro === 'cachorros') return especie === 'cachorro';
            if (filtro === 'gatos') return especie === 'gato';
            if (filtro === 'curtidos') return curtidos.includes(id);
            return true;
        };

        let qtdVisiveis = 0;
        document.querySelectorAll('#reelsViewport .reel-slide').forEach(slide => {
            const ok = corresponde(slide);
            slide.hidden = !ok;
            if (ok) qtdVisiveis++;
        });
        document.querySelectorAll('#modoGradeSection .pet-card').forEach(card => {
            card.hidden = !corresponde(card);
        });

        const emptyEl = document.getElementById('reelsEmptyFilter');
        const viewport = document.getElementById('reelsViewport');
        if (emptyEl) emptyEl.hidden = qtdVisiveis > 0;
        indiceReelAtual = 0;
        if (viewport) viewport.scrollTo({ top: 0 });
        atualizarPosicaoReel();
    }

    document.addEventListener('DOMContentLoaded', () => {
        const curtidos = obterCurtidos();
        document.querySelectorAll('.reel-like-btn').forEach(btn => {
            const id = parseInt(btn.getAttribute('data-like-id'), 10);
            atualizarEstadoVisualCurtida(btn, curtidos.includes(id));
        });

        document.querySelectorAll('.tiktok-nav-item').forEach(btn => {
            btn.addEventListener('click', () => {
                aplicarFiltroRapido(btn.getAttribute('data-filter') || 'todos');
            });
        });

        // 1 movimento da roda do mouse = 1 perfil para baixo ou para cima
        const reelsStage = document.getElementById('modoReelsSection');
        if (reelsStage) {
            reelsStage.addEventListener('wheel', (e) => {
                if (reelsStage.hidden) return;
                if (Math.abs(e.deltaY) < 6) return;
                e.preventDefault();

                const agora = Date.now();
                if (agora < wheelLockAte) return;
                wheelLockAte = agora + 420;

                navegarReel(e.deltaY > 0 ? 1 : -1);
            }, { passive: false });
        }

        // Arrastar com o mouse para cima/baixo ou esquerda/direita no card
        const viewport = document.getElementById('reelsViewport');
        if (viewport) {
            let dragStartY = null;
            let dragStartX = null;

            viewport.addEventListener('pointerdown', (e) => {
                if (e.target.closest('button, a')) return;
                dragStartY = e.clientY;
                dragStartX = e.clientX;
            });

            viewport.addEventListener('pointerup', (e) => {
                if (dragStartY === null || dragStartX === null) return;
                const dy = e.clientY - dragStartY;
                const dx = e.clientX - dragStartX;
                dragStartY = null;
                dragStartX = null;

                if (Math.abs(dy) > 45 && Math.abs(dy) > Math.abs(dx)) {
                    navegarReel(dy < 0 ? 1 : -1);
                } else if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) {
                    const slide = slidesVisiveis()[indiceReelAtual];
                    trocarMidiaSlide(slide, dx < 0 ? 1 : -1);
                }
            });

            viewport.addEventListener('scroll', () => {
                clearTimeout(window.__reelScrollTimer);
                window.__reelScrollTimer = setTimeout(atualizarPosicaoReel, 80);
            }, { passive: true });
        }

        // Duplo clique na foto/vídeo para curtir (estilo TikTok / Instagram)
        document.querySelectorAll('.reel-slide').forEach(slide => {
            let ultimoToque = 0;
            slide.addEventListener('click', (e) => {
                if (e.target.closest('button, a')) return;
                const agora = Date.now();
                if (agora - ultimoToque < 280) {
                    const id = parseInt(slide.getAttribute('data-id'), 10);
                    toggleCurtidaReel(id, null, true);
                    const burst = slide.querySelector('.reel-heart-burst');
                    if (burst) {
                        burst.classList.remove('pop');
                        void burst.offsetWidth;
                        burst.classList.add('pop');
                    }
                }
                ultimoToque = agora;
            });
        });

        // Navegação por teclado (↑↓ para perfis, ←→ para fotos/vídeos)
        document.addEventListener('keydown', (e) => {
            if (e.target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
            const reelsSec = document.getElementById('modoReelsSection');
            if (!reelsSec || reelsSec.hidden) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                navegarReel(1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                navegarReel(-1);
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                trocarMidiaSlide(slidesVisiveis()[indiceReelAtual], 1);
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                trocarMidiaSlide(slidesVisiveis()[indiceReelAtual], -1);
            }
        });

        atualizarPosicaoReel();
    });
</script>

<?php require_once __DIR__ . '/../assets/footer.php'; ?>
