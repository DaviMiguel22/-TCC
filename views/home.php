<?php
// views/home.php
// As variáveis $petDestaque, $outrosPets, $estatisticas, $usuarioLogado e $flash são injetadas pelo HomeController.
$pageTitle = "M.A.V.I. – " . htmlspecialchars($petDestaque['nome']);
$pageDescription = "Conheça a história do " . $petDestaque['nome'] . " e apoie a M.A.V.I. – Missão de Amparo e Vida Inocente na adoção responsável e cuidado animal.";
$bodyClass = 'home-page';
require_once __DIR__ . '/../assets/header.php';
?>

<!-- HERO PRINCIPAL -->
<header class="hero">
    <div class="hero-bg" id="heroBg" role="img" aria-label="<?= htmlspecialchars($petDestaque['nome']) ?> disponível para adoção"></div>
    <div class="hero-overlay"></div>

    <div class="hero-inner">
        <div class="hero-content">
            <span class="status">🐾 <?= htmlspecialchars($petDestaque['status']) ?></span>

            <h1><?= htmlspecialchars($petDestaque['nome']) ?> <span>♡</span></h1>
            <p class="subtitle"><?= htmlspecialchars($petDestaque['subtitulo']) ?></p>

            <div class="badges">
                <?php foreach ($petDestaque['badges'] as $badge): ?>
                    <span><?= htmlspecialchars($badge) ?></span>
                <?php endforeach; ?>
            </div>

            <div class="hero-message">
                <span class="paw">🐾</span>
                <p>Cada patinha resgatada conta<br>uma história única de<br><strong>superação, esperança e amor.</strong></p>
            </div>
        </div>
    </div>
</header>

<!-- NAVEGAÇÃO DA PÁGINA EM ABAS -->
<nav class="tabs" aria-label="Navegação interna da página">
    <a href="#historia" class="active">📖 <span>História</span></a>
    <a href="#informacoes">ⓘ <span>Informações</span></a>
    <a href="#saude">✚ <span>Saúde</span></a>
    <a href="#galeria">▧ <span>Galeria</span></a>
    <a href="#outros-pets">🐾 <span>Outros Pets</span></a>
    <a href="#maps">📍 <span>Onde Estamos</span></a>
    <a href="#estatisticas">📊 <span>Impacto</span></a>
    <a href="#adocao">♡ <span>Adoção</span></a>
</nav>

<!-- MENSAGENS FLASH / ALERTAS -->
<?php if (!empty($flash)): ?>
    <div class="alerts-container">
        <div class="alert alert-<?= htmlspecialchars($flash['tipo'] ?? 'info') ?>">
            <span><?= htmlspecialchars($flash['texto'] ?? '') ?></span>
            <button type="button" class="btn-link" onclick="this.parentElement.remove()" aria-label="Fechar mensagem">&times;</button>
        </div>
    </div>
<?php endif; ?>

<main>

    <!-- HISTÓRIA DO RESGATE -->
    <section class="story-card reveal" id="historia">
        <div class="story-text">
            <span class="section-label">APÓS O RESGATE 🐾</span>
            <h2>Uma segunda chance para <?= htmlspecialchars($petDestaque['nome']) ?></h2>

            <p><?= htmlspecialchars($petDestaque['historia']) ?></p>

            <p>
                Com cuidados contínuos, alimentação de qualidade e muito carinho, ele começou
                a recuperar sua vitalidade e, principalmente, a confiança nas pessoas.
            </p>

            <div class="details">
                <div>
                    <strong>📅 <?= htmlspecialchars($petDestaque['data_resgate']) ?></strong>
                    <small>Data do resgate</small>
                </div>
                <div>
                    <strong>📍 <?= htmlspecialchars($petDestaque['local_resgate']) ?></strong>
                    <small>Local encontrado</small>
                </div>
            </div>
        </div>

        <div class="photo-card">
            <img src="<?= htmlspecialchars($petDestaque['fotos']['resgate']) ?>" alt="<?= htmlspecialchars($petDestaque['nome']) ?> após o resgate">
            <span>Primeiros dias após o resgate</span>
        </div>
    </section>

    <!-- LINHA DO TEMPO -->
    <section class="timeline reveal">
        <h2>A jornada de transformação do <?= htmlspecialchars($petDestaque['nome']) ?></h2>

        <div class="timeline-line">
            <?php foreach ($petDestaque['timeline'] as $passo): ?>
                <div class="timeline-item">
                    <div class="timeline-dot"><?= $passo['icone'] ?></div>
                    <div>
                        <strong><?= htmlspecialchars($passo['titulo']) ?></strong>
                        <p><?= htmlspecialchars($passo['descricao']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- RECUPERADA E ADOTADA / DEPOIMENTO -->
    <section class="adopted-card reveal">
        <div class="adopted-image">
            <img src="<?= htmlspecialchars($petDestaque['fotos']['recuperada']) ?>" alt="<?= htmlspecialchars($petDestaque['nome']) ?> recuperado">
        </div>

        <div class="adopted-text">
            <span class="section-label">TRANSFORMAÇÃO COMPLETA 🐾</span>
            <h2>O final feliz que virou um novo começo</h2>

            <p>
                Hoje, <?= htmlspecialchars($petDestaque['nome']) ?> está completamente saudável e alegre. Ele adora brincar, passear e retribuir todo carinho recebido.
            </p>

            <p class="highlight">
                Histórias reais como esta mostram o poder transformador da adoção responsável e do trabalho voluntário!
            </p>

            <blockquote>
                “<?= htmlspecialchars($petDestaque['depoimento']['texto']) ?>”
                <cite>— <?= htmlspecialchars($petDestaque['depoimento']['autor']) ?></cite>
            </blockquote>
        </div>
    </section>

    <!-- INFORMAÇÕES DO ANIMAL -->
    <section class="info-section reveal" id="informacoes">
        <div class="section-heading">
            <span>🐾</span>
            <h2>Informações do <?= htmlspecialchars($petDestaque['nome']) ?></h2>
            <p>Tudo o que você precisa saber sobre o perfil e as características dele.</p>
        </div>

        <div class="info-grid">
            <article class="info-box">
                <span>🐶</span>
                <small>Nome</small>
                <strong><?= htmlspecialchars($petDestaque['nome']) ?></strong>
            </article>

            <article class="info-box">
                <span><?= ($petDestaque['sexo'] ?? '') === 'Macho' ? '♂' : '♀' ?></span>
                <small>Sexo</small>
                <strong><?= htmlspecialchars($petDestaque['sexo']) ?></strong>
            </article>

            <article class="info-box">
                <span>🎂</span>
                <small>Idade</small>
                <strong><?= htmlspecialchars($petDestaque['idade']) ?></strong>
            </article>

            <article class="info-box">
                <span>📏</span>
                <small>Porte</small>
                <strong><?= htmlspecialchars($petDestaque['porte']) ?></strong>
            </article>
        </div>
    </section>

    <!-- SAÚDE -->
    <section class="health-section reveal" id="saude">
        <div>
            <span class="section-label">SAÚDE & BEM-ESTAR</span>
            <h2><?= htmlspecialchars($petDestaque['nome']) ?> está 100% saudável</h2>
            <p>
                Após o período de reabilitação, todos os animais do projeto M.A.V.I. recebem protocolo vacinal completo, esterilização cirúrgica e avaliação veterinária contínua para garantir sua longevidade e bem-estar.
            </p>
        </div>

        <div class="health-list">
            <?php foreach ($petDestaque['saude'] as $itemSaude): ?>
                <span>✓ <?= htmlspecialchars($itemSaude) ?></span>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- GALERIA -->
    <section class="gallery reveal" id="galeria">
        <div class="section-heading">
            <span>📸</span>
            <h2>Momentos do <?= htmlspecialchars($petDestaque['nome']) ?></h2>
            <p>Registros da rotina e da evolução emocionante de um resgate cheio de amor.</p>
        </div>

        <div class="gallery-grid">
            <img src="assets/img/mel-resgate.jpg" alt="Fred no resgate">
            <img src="<?= htmlspecialchars($petDestaque['fotos']['recuperada']) ?>" alt="Fred recuperado">
            <img src="assets/img/mel-adotada.jpg" alt="Fred com sua família">
        </div>
    </section>

    <!-- VITRINE DE OUTROS PETS -->
    <section class="pet-catalog-section reveal" id="outros-pets">
        <div class="section-heading">
            <span>🐶 🐱</span>
            <h2>Conheça Outros Amigos para Adoção</h2>
            <p>Assim como o <?= htmlspecialchars($petDestaque['nome']) ?>, estes animais estão prontos para receber um novo lar cheio de carinho.</p>
        </div>

        <div class="pet-grid">
            <?php foreach ($outrosPets as $p): ?>
                <article class="pet-card">
                    <div class="pet-card-image-wrap">
                        <img src="<?= htmlspecialchars($p['imagem']) ?>" alt="<?= htmlspecialchars($p['nome']) ?>">
                        <span class="pet-card-badge <?= htmlspecialchars($p['status']) ?>">
                            <?= htmlspecialchars($p['status_label'] ?? $p['status']) ?>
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
                            <button type="button" class="btn btn-sm btn-primary btn-block" onclick='abrirModalPet(<?= json_encode($p, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'>
                                Ver Detalhes 🐾
                            </button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="section-heading" style="margin-top: 40px; margin-bottom: 0;">
            <a href="index.php?pagina=animais" class="btn btn-secondary btn-lg">
                🔍 Ver Catálogo Completo de Animais
            </a>
        </div>
    </section>

    <!-- SESSÃO DE LOCALIZAÇÃO E MAPA (MAPS) -->
    <section class="map-section reveal" id="maps">
        <div class="section-heading">
            <span>📍</span>
            <h2>Onde Estamos & Pontos de Apoio</h2>
            <p>Encontre a sede do M.A.V.I. e as ONGs parceiras mais próximas de você.</p>
        </div>

        <div class="map-wrapper">
            <iframe 
                title="Mapa M.A.V.I."
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3674.284793701234!2d-49.8711!3d-22.9789!2m3!1f0!0f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMjLCsDU4JzecLjQiUyA0OcKwNTInMTYuMCJX!5e0!3m2!1spt-BR!2sbr!4v1600000000000!5m2!1spt-BR!2sbr" 
                allowfullscreen="" 
                loading="lazy" 
                referrerpolicy="no-referrer-when-downgrade">
            </iframe>
        </div>
    </section>

    <!-- ESTATÍSTICAS / IMPACTO SOCIAL -->
    <section class="stats-section reveal" id="estatisticas">
        <div class="section-heading">
            <span>📊</span>
            <h2>Nosso Impacto em Números</h2>
            <p>O resultado do carinho, doação e apoio de toda a comunidade protetora.</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">🐾</div>
                <div class="stat-number"><?= $estatisticas['resgatados'] ?>+</div>
                <div class="stat-label">Animais Resgatados</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🏠</div>
                <div class="stat-number"><?= $estatisticas['adotados'] ?>+</div>
                <div class="stat-label">Adoções Concluídas</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🐕</div>
                <div class="stat-number"><?= $estatisticas['disponiveis'] ?></div>
                <div class="stat-label">Aguardando Adoção</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">❤️</div>
                <div class="stat-number"><?= $estatisticas['familias'] ?>+</div>
                <div class="stat-label">Famílias Felizes</div>
            </div>
        </div>
    </section>

    <!-- CALL TO ACTION / APOIO -->
    <section class="cta reveal" id="adocao">
        <div>
            <span>❤️</span>
            <h2>Histórias como a do <?= htmlspecialchars($petDestaque['nome']) ?> podem se repetir!</h2>
            <p>Adote com responsabilidade, apoie um abrigo com doações ou compartilhe para ajudar outros patudos a encontrarem uma família protetora.</p>
        </div>

        <div class="cta-buttons">
            <a href="index.php?pagina=doacao" class="btn btn-primary primary">
                Fazer uma Doação ❤️
            </a>
            <a href="index.php?pagina=animais" class="btn btn-secondary secondary">
                Ver todos os pets
            </a>
            <button type="button" class="btn btn-secondary secondary" onclick="compartilhar()">
                Compartilhar história 📢
            </button>
        </div>
    </section>

</main>

<?php if (!empty($mostrarRecomendacoes) && !empty($recomendacoes)): ?>
<!-- MODAL DE RECOMENDAÇÕES -->
<div id="modalRecomendacoes" class="modal recommendation-modal" onclick="if(event.target===this) fecharRecomendacoes()">
    <div class="modal-content recommendation-modal-content">
        <button type="button" class="modal-close" onclick="fecharRecomendacoes()" aria-label="Fechar">&times;</button>
        <div class="recommendation-modal-header">
            <span class="recommendation-icon">✨</span>
            <div>
                <span class="section-label"><?= ($origemRecomendacao ?? '') === 'groq' ? 'SEU MATCH M.A.V.I. • IA GROQ' : 'SEU MATCH M.A.V.I.' ?></span>
                <h3>Encontramos pets especiais para você!</h3>
                <p>Com base nas preferências que você informou no cadastro, nossa inteligência selecionou as melhores opções para você conhecer.</p>
            </div>
        </div>

        <div class="recommendation-grid">
            <?php foreach ($recomendacoes as $indice => $pet): ?>
                <article class="recommendation-card">
                    <div class="recommendation-image-wrap">
                        <img src="<?= htmlspecialchars($pet['imagem']) ?>" alt="<?= htmlspecialchars($pet['nome']) ?>">
                        <span>❤️ Opção <?= $indice + 1 ?></span>
                    </div>
                    <div class="recommendation-body">
                        <div class="recommendation-title-row">
                            <h4><?= htmlspecialchars($pet['nome']) ?></h4>
                            <small><?= htmlspecialchars($pet['status_label'] ?? $pet['status']) ?></small>
                        </div>
                        <div class="recommendation-meta">
                            <span>📏 <?= htmlspecialchars($pet['porte']) ?></span>
                            <span>🎂 <?= htmlspecialchars($pet['idade']) ?></span>
                            <span><?= $pet['sexo_sigla'] === 'F' ? '♀' : '♂' ?> <?= htmlspecialchars($pet['sexo']) ?></span>
                        </div>
                        <p><?= htmlspecialchars(!empty($pet['motivo_ia']) ? $pet['motivo_ia'] : $pet['obs']) ?></p>
                        <button type="button" class="btn btn-sm btn-primary btn-block" onclick='conhecerRecomendacao(<?= json_encode($pet, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'>
                            Conhecer <?= htmlspecialchars($pet['nome']) ?> 🐾
                        </button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="recommendation-footer">
            <span>💡 Nenhuma dessas opções chamou sua atenção? Tudo bem!</span>
            <div style="display: flex; gap: 10px;">
                <a href="index.php?pagina=animais" class="btn btn-sm btn-secondary" onclick="fecharRecomendacoes()">Ver todos os pets</a>
                <button type="button" class="btn btn-sm btn-link" onclick="fecharRecomendacoes()">Agora não</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- MODAL DE ADOÇÃO / CONFIRMAÇÃO -->
<div id="modalAdocao" class="modal" onclick="if(event.target===this) fecharModal('modalAdocao')">
    <div class="modal-content">
        <button type="button" class="modal-close" onclick="fecharModal('modalAdocao')" aria-label="Fechar">&times;</button>
        <div class="section-heading" style="margin-bottom: 20px;">
            <span>🐾</span>
            <h3 style="font-size: 22px; margin-bottom: 6px;">Solicitação de Adoção</h3>
            <p id="modalAdocaoSubtitulo">Você está a um passo de transformar uma vida!</p>
        </div>

        <?php if (!empty($usuarioLogado['nome'])): ?>
            <form action="index.php?pagina=home&acao=adotar" method="POST">
                <input type="hidden" name="id_animal" id="campoIdAnimal" value="1">
                
                <div class="modal-info-list">
                    <div class="modal-info-item">
                        <span><strong>Adotante:</strong></span>
                        <span><?= htmlspecialchars($usuarioLogado['nome']) ?></span>
                    </div>
                    <div class="modal-info-item">
                        <span><strong>E-mail de contato:</strong></span>
                        <span><?= htmlspecialchars($usuarioLogado['email'] ?? 'Cadastrado') ?></span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="obsAdocao">Mensagem ou dúvida para a equipe (opcional):</label>
                    <textarea class="form-control" id="obsAdocao" name="mensagem" rows="3" placeholder="Conte um pouco sobre sua rotina, residência e experiência com pets..."></textarea>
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

<!-- MODAL DE DETALHES DO PET (CATÁLOGO RÁPIDO) -->
<div id="modalPetDetalhes" class="modal" onclick="if(event.target===this) fecharModal('modalPetDetalhes')">
    <div class="modal-content">
        <button type="button" class="modal-close" onclick="fecharModal('modalPetDetalhes')" aria-label="Fechar">&times;</button>
        <img id="mPetImg" class="modal-pet-img" src="" alt="Foto do pet">
        <h3 id="mPetNome" style="text-align: center; font-size: 24px; margin-bottom: 4px;"></h3>
        <p id="mPetStatus" style="text-align: center; font-weight: 700; margin-bottom: 16px;"></p>

        <div class="modal-info-list">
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
        <button type="button" class="btn btn-primary btn-block btn-lg" id="mPetBtnAdotar" onclick="iniciarAdocaoPetModal()">
            Quero Adotar Este Pet ❤️
        </button>
    </div>
</div>

<script>
    // Variável de controle do pet selecionado no modal
    let petSelecionadoModal = null;

    // Animação de Scroll Reveal
    function verificarScroll() {
        const reveals = document.querySelectorAll('.reveal');
        const windowHeight = window.innerHeight;
        reveals.forEach(el => {
            const elementTop = el.getBoundingClientRect().top;
            if (elementTop < windowHeight - 60) {
                el.classList.add('show');
            }
        });
    }
    window.addEventListener('scroll', verificarScroll, { passive: true });
    window.addEventListener('load', verificarScroll);

    // Efeito parallax no fundo do Hero
    window.addEventListener('scroll', () => {
        const heroBg = document.getElementById('heroBg');
        if (heroBg) {
            const offset = window.pageYOffset;
            heroBg.style.transform = `translateY(${offset * 0.25}px)`;
        }
    }, { passive: true });

    // Funções dos Modais
    function abrirModalAdocao(idAnimal, nomeAnimal, idOng = null, ehDisponivel = true) {
        document.getElementById('campoIdAnimal').value = idAnimal;
        document.getElementById('modalAdocaoSubtitulo').innerText = `Você está solicitando a adoção de: ${nomeAnimal}`;
        const grupoOng = document.getElementById('grupoOngDestino');
        if (grupoOng) {
            grupoOng.hidden = Boolean(idOng);
        }
        const boxAviso = document.querySelector('#modalAdocao .aviso-notificacao-box');
        if (boxAviso) {
            boxAviso.hidden = Boolean(ehDisponivel);
            boxAviso.querySelectorAll('input').forEach(inp => { inp.disabled = Boolean(ehDisponivel); });
        }
        document.getElementById('modalAdocao').style.display = 'flex';
    }

    function abrirModalPet(pet) {
        petSelecionadoModal = pet;
        document.getElementById('mPetImg').src = pet.imagem;
        document.getElementById('mPetNome').innerText = pet.nome;
        document.getElementById('mPetStatus').innerText = pet.status_label || pet.status;
        document.getElementById('mPetStatus').className = 'pet-card-badge ' + pet.status;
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

    function iniciarAdocaoPetModal() {
        if (petSelecionadoModal) {
            if (Boolean(petSelecionadoModal.adotado) || /adotad/i.test(petSelecionadoModal.status || '')) return;
            fecharModal('modalPetDetalhes');
            const disp = Boolean(petSelecionadoModal.disponivel) || (/dispon/i.test(petSelecionadoModal.status || '') && !/indispon/i.test(petSelecionadoModal.status || ''));
            abrirModalAdocao(petSelecionadoModal.id, petSelecionadoModal.nome, petSelecionadoModal.id_ong || null, disp);
        }
    }

    function fecharModal(id) {
        document.getElementById(id).style.display = 'none';
    }

    // Recomendações personalizadas exibidas logo após o cadastro
    function conhecerRecomendacao(pet) {
        fecharRecomendacoes();
        abrirModalPet(pet);
    }

    function fecharRecomendacoes() {
        const modal = document.getElementById('modalRecomendacoes');
        if (modal) modal.style.display = 'none';
    }

    <?php if (!empty($mostrarRecomendacoes) && !empty($recomendacoes)): ?>
    window.addEventListener('load', () => {
        const modal = document.getElementById('modalRecomendacoes');
        if (modal) modal.style.display = 'flex';
    });
    <?php endif; ?>

    // Compartilhamento
    function compartilhar() {
        if (navigator.share) {
            navigator.share({
                title: 'M.A.V.I. - Conheça o Fred!',
                text: 'Conheça a linda história do Fred no projeto M.A.V.I. e ajude a transformar vidas!',
                url: window.location.href
            }).catch(() => {});
        } else {
            navigator.clipboard.writeText(window.location.href);
            alert('Link da página copiado para a área de transferência! Compartilhe com seus amigos.');
        }
    }
</script>

<!-- RODAPÉ GLOBAL -->
<?php require_once __DIR__ . '/../assets/footer.php'; ?>
