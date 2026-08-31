<?php
// views/home.php
// As variáveis $petDestaque, $outrosPets, $estatisticas, $usuarioLogado e $flash são injetadas pelo HomeController
$pageTitle = "Apoio Pet - " . htmlspecialchars($petDestaque['nome']) . " e Amigos";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    
    <!-- CSS unificado da pasta data/css -->
    <link rel="stylesheet" href="data/css/style.css">
</head>

<body>

    <!-- TOPO / HERO COM PARALLAX -->
    <header class="hero">
        <div class="hero-bg" id="heroBg"></div>
        <div class="hero-overlay"></div>

        <nav class="navbar">
            <a href="index.php?pagina=home" class="logo">
                <span class="logo-circle">🐶</span>
                <span>
                    <strong>APOIO <b>PET</b></strong>
                    <small>Amor que transforma ❤️</small>
                </span>
            </a>

            <div style="display: flex; align-items: center; gap: 15px;">
                <?php if (!empty($usuarioLogado['nome'])): ?>
                    <span class="user-badge" style="background: rgba(255,255,255,0.2); color: #fff; border-color: rgba(255,255,255,0.4);">
                        <span>👤</span> Olá, <strong><?= htmlspecialchars(explode(' ', $usuarioLogado['nome'])[0]) ?></strong>
                    </span>
                    <a href="index.php?pagina=login&acao=logout" class="btn btn-sm btn-danger">Sair</a>
                <?php else: ?>
                    <a href="index.php?pagina=login" class="btn btn-sm btn-secondary" style="color: white !important; border-color: white;">Entrar</a>
                    <a href="index.php?pagina=cadastro" class="btn btn-sm btn-primary">Criar Conta</a>
                <?php endif; ?>
                <button class="favorite" id="favoriteBtn" aria-label="Favoritar" onclick="toggleFavorito()">♡</button>
            </div>
        </nav>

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
                <p>Cada patinha conta<br>uma história de<br><strong>superação e amor.</strong></p>
            </div>
        </div>
    </header>

    <!-- NAVEGAÇÃO DA PÁGINA EM ABAS -->
    <div class="tabs">
        <a href="#historia" class="active">📖 <span>História</span></a>
        <a href="#informacoes">ⓘ <span>Informações</span></a>
        <a href="#saude">✚ <span>Saúde</span></a>
        <a href="#galeria">▧ <span>Galeria</span></a>
        <a href="#outros-pets">🐾 <span>Outros Pets</span></a>
        <a href="#estatisticas">📊 <span>Impacto</span></a>
        <a href="#adocao">♡ <span>Adoção</span></a>
    </div>

    <!-- MENSAGENS FLASH / ALERTAS -->
    <?php if (!empty($flash)): ?>
        <div class="alerts-container">
            <div class="alert alert-<?= htmlspecialchars($flash['tipo'] ?? 'info') ?>">
                <span><?= $flash['texto'] ?? '' ?></span>
                <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-size:18px;">&times;</button>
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
                    Com cuidados contínuos, alimentação de qualidade e muito carinho, ela começou
                    a recuperar sua vitalidade e, principalmente, a confiança nas pessoas.
                </p>

                <div class="details">
                    <div>
                        <strong>📅 <?= htmlspecialchars($petDestaque['data_resgate']) ?></strong>
                        <small>Data do resgate</small>
                    </div>
                    <div>
                        <strong>📍 <?= htmlspecialchars($petDestaque['local_resgate']) ?></strong>
                        <small>Local encontrada</small>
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
            <h2>A transformação da <?= htmlspecialchars($petDestaque['nome']) ?></h2>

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
                <img src="<?= htmlspecialchars($petDestaque['fotos']['recuperada']) ?>" alt="<?= htmlspecialchars($petDestaque['nome']) ?> recuperada">
            </div>

            <div class="adopted-text">
                <span class="section-label">TRANSFORMAÇÃO COMPLETA 🐾</span>
                <h2>O final feliz que virou um novo começo</h2>

                <p>
                    Hoje, <?= htmlspecialchars($petDestaque['nome']) ?> está completamente saudável e alegre. Ela adora brincar, passear e retribuir todo carinho recebido.
                </p>

                <p class="highlight">
                    Histórias reais como esta mostram o poder da adoção responsável e do trabalho voluntário!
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
                <h2>Informações da <?= htmlspecialchars($petDestaque['nome']) ?></h2>
                <p>Tudo o que você precisa saber sobre o perfil dela.</p>
            </div>

            <div class="info-grid">
                <article class="info-box">
                    <span>🐶</span>
                    <small>Nome</small>
                    <strong><?= htmlspecialchars($petDestaque['nome']) ?></strong>
                </article>

                <article class="info-box">
                    <span>♀</span>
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
                <h2><?= htmlspecialchars($petDestaque['nome']) ?> está 100% saudável.</h2>
                <p>
                    Após o período de reabilitação, todos os animais do projeto Apoio Pet recebem protocolo vacinal completo, esterilização cirúrgica e avaliação veterinária contínua.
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
                <h2>Momentos da <?= htmlspecialchars($petDestaque['nome']) ?></h2>
                <p>Registros da rotina e da evolução emocionante.</p>
            </div>

            <div class="gallery-grid">
                <img src="<?= htmlspecialchars($petDestaque['fotos']['resgate']) ?>" alt="Mel no resgate">
                <img src="<?= htmlspecialchars($petDestaque['fotos']['recuperada']) ?>" alt="Mel recuperada">
                <img src="<?= htmlspecialchars($petDestaque['fotos']['adotada']) ?>" alt="Mel com sua família">
            </div>
        </section>

        <!-- VITRINE DE OUTROS PETS (DADOS INJETADOS DO RESTANTE DO PROGRAMA) -->
        <section class="pet-catalog-section reveal" id="outros-pets">
            <div class="section-heading">
                <span>🐶 🐱</span>
                <h2>Conheça Outros Amigos para Adoção</h2>
                <p>Assim como a <?= htmlspecialchars($petDestaque['nome']) ?>, estes animais estão prontos para receber um novo lar.</p>
            </div>

            <div class="pet-grid">
                <?php foreach ($outrosPets as $p): ?>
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
                                    Ver Detalhes
                                </button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div style="text-align: center; margin-top: 35px;">
                <a href="index.php?pagina=animais" class="btn btn-secondary">
                    🔍 Ver Catálogo Completo de Animais
                </a>
            </div>
        </section>

        <!-- ESTATÍSTICAS DO TCC / IMPACTO SOCIAL -->
        <section class="stats-section reveal" id="estatisticas">
            <div class="section-heading">
                <span>📊</span>
                <h2>Nosso Impacto em Números</h2>
                <p>O resultado do carinho, doação e apoio de toda a comunidade.</p>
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

        <!-- CALL TO ACTION / ADOÇÃO -->
        <section class="cta reveal" id="adocao">
            <div>
                <span>❤️</span>
                <h2>Histórias como a da <?= htmlspecialchars($petDestaque['nome']) ?> podem se repetir!</h2>
                <p>Adote com responsabilidade, apoie um abrigo ou compartilhe para encontrar um lar.</p>
            </div>

            <div class="cta-buttons">
                <button class="primary" onclick="abrirModalAdocao(<?= $petDestaque['id'] ?>, '<?= htmlspecialchars($petDestaque['nome']) ?>')">
                    Quero adotar
                </button>
                <a href="index.php?pagina=animais" class="btn secondary">
                    Ver todos os pets
                </a>
                <button class="secondary" onclick="compartilhar()">
                    Compartilhar história 📢
                </button>
            </div>
        </section>

    </main>

    <!-- MODAL DE ADOÇÃO / CONFIRMAÇÃO -->
    <div id="modalAdocao" class="modal" onclick="if(event.target===this) fecharModal('modalAdocao')">
        <div class="modal-content">
            <button class="modal-close" onclick="fecharModal('modalAdocao')">&times;</button>
            <h3 style="font-size: 22px; font-weight: 800; color: var(--color-dark); margin-bottom: 10px; text-align: center;">
                Solicitação de Adoção 🐾
            </h3>
            <p style="text-align: center; color: var(--color-text-muted); margin-bottom: 20px;" id="modalAdocaoSubtitulo">
                Você está a um passo de transformar uma vida!
            </p>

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
                        <textarea class="form-control" id="obsAdocao" name="mensagem" rows="3" placeholder="Conte um pouco sobre sua rotina e experiência com pets..."></textarea>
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

    <!-- MODAL DE DETALHES DO PET (CATÁLOGO RÁPIDO) -->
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

            <button type="button" class="btn btn-primary btn-block" id="mPetBtnAdotar" onclick="iniciarAdocaoPetModal()">
                Quero Adotar Este Pet ❤️
            </button>
        </div>
    </div>

    <!-- RODAPÉ GLOBAL -->
    <?php require_once __DIR__ . '/../assets/footer.php'; ?>

    <script>
        // Variável de controle do pet selecionado no modal
        let petSelecionadoModal = null;

        // Animação de Scroll Reveal
        function verificarScroll() {
            const reveals = document.querySelectorAll('.reveal');
            const windowHeight = window.innerHeight;
            reveals.forEach(el => {
                const elementTop = el.getBoundingClientRect().top;
                if (elementTop < windowHeight - 70) {
                    el.classList.add('show');
                }
            });
        }
        window.addEventListener('scroll', verificarScroll);
        window.addEventListener('load', verificarScroll);

        // Efeito parallax no fundo do Hero
        window.addEventListener('scroll', () => {
            const heroBg = document.getElementById('heroBg');
            if (heroBg) {
                const offset = window.pageYOffset;
                heroBg.style.transform = `translateY(${offset * 0.3}px)`;
            }
        });

        // Alternância do botão de Favorito
        function toggleFavorito() {
            const btn = document.getElementById('favoriteBtn');
            btn.classList.toggle('liked');
            if (btn.classList.contains('liked')) {
                btn.innerHTML = '❤️';
                btn.style.color = '#fff';
            } else {
                btn.innerHTML = '♡';
            }
        }

        // Funções dos Modais
        function abrirModalAdocao(idAnimal, nomeAnimal) {
            document.getElementById('campoIdAnimal').value = idAnimal;
            document.getElementById('modalAdocaoSubtitulo').innerText = `Você está solicitando a adoção de: ${nomeAnimal}`;
            document.getElementById('modalAdocao').style.display = 'flex';
        }

        function abrirModalPet(pet) {
            petSelecionadoModal = pet;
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

        function iniciarAdocaoPetModal() {
            if (petSelecionadoModal) {
                fecharModal('modalPetDetalhes');
                abrirModalAdocao(petSelecionadoModal.id, petSelecionadoModal.nome);
            }
        }

        function fecharModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        // Compartilhamento
        function compartilhar() {
            if (navigator.share) {
                navigator.share({
                    title: 'Apoio Pet - Adote a Mel!',
                    text: 'Conheça a linda história da Mel no projeto Apoio Pet e ajude a transformar vidas!',
                    url: window.location.href
                }).catch(() => {});
            } else {
                navigator.clipboard.writeText(window.location.href);
                alert('Link da página copiado para a área de transferência! Compartilhe com seus amigos.');
            }
        }
    </script>
</body>
</html>
