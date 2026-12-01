<?php
// views/cadastro.php
$pageTitle = "M.A.V.I. – Criar Conta";
require_once __DIR__ . '/../assets/header.php';
?>

<main class="standard-page">
    <div class="auth-wrapper auth-wrapper-wide">
        <div class="auth-card">
            
            <div class="auth-header">
                <span class="auth-logo" id="cadAuthLogo"><?= ($tipo === 'ong') ? '🏛️' : '🐾' ?></span>
                <h1 id="cadAuthTitle"><?= ($tipo === 'ong') ? 'Cadastrar ONG / Abrigo' : 'Criar Minha Conta' ?></h1>
                <p id="cadAuthSubtitle"><?= ($tipo === 'ong') ? 'Cadastre sua entidade parceira para receber pedidos de adoção e apoio financeiro.' : 'Junte-se à comunidade M.A.V.I. e ajude a transformar vidas por meio da adoção responsável.' ?></p>
            </div>

            <!-- SELETOR DE PERFIL: USUÁRIO OU ONG -->
            <div class="auth-type-switch" role="tablist">
                <button type="button" class="auth-type-btn <?= ($tipo !== 'ong') ? 'active' : '' ?>" id="btnCadTabUsuario" role="tab" onclick="alternarTipoCadastro('usuario')">
                    👤 Adotante / Usuário
                </button>
                <button type="button" class="auth-type-btn <?= ($tipo === 'ong') ? 'active' : '' ?>" id="btnCadTabOng" role="tab" onclick="alternarTipoCadastro('ong')">
                    🏛️ Sou uma ONG / Abrigo
                </button>
            </div>

            <?php if (!empty($erro)): ?>
                <div class="alert alert-error">
                    <span>⚠️ <?= htmlspecialchars($erro) ?></span>
                </div>
            <?php endif; ?>

            <form action="index.php?pagina=cadastro&acao=cadastrar" method="POST" id="formCadastro">
                <input type="hidden" name="tipo_conta" id="cadTipoContaInput" value="<?= htmlspecialchars($tipo) ?>">

                <!-- CAMPOS ESPECÍFICOS DE USUÁRIO -->
                <div id="camposUsuario" style="<?= ($tipo === 'ong') ? 'display: none;' : '' ?>">
                    <div class="form-group">
                        <label for="nome">Nome Completo *</label>
                        <input type="text" id="nome" name="nome" class="form-control" placeholder="Digite seu nome completo" value="<?= htmlspecialchars($dadosForm['nome'] ?? '') ?>" <?= ($tipo !== 'ong') ? 'required' : '' ?>>
                    </div>
                </div>

                <!-- PREFERÊNCIAS DO ADOTANTE: usadas para recomendar 3 pets após o cadastro -->
                <div id="preferenciasUsuario" style="<?= ($tipo === 'ong') ? 'display: none;' : '' ?>">
                    <div class="recommendation-preferences">
                        <div class="recommendation-preferences-head">
                            <span>🐾</span>
                            <div>
                                <strong>Ajude a gente a encontrar seu match</strong>
                                <small>Escolha algumas preferências. Logo após o cadastro, vamos recomendar pets com alta afinidade para você conhecer.</small>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="preferencia_especie">Qual animal você prefere?</label>
                                <select id="preferencia_especie" name="preferencia_especie" class="form-control">
                                    <option value="qualquer" <?= (($dadosForm['preferencia_especie'] ?? 'qualquer') === 'qualquer') ? 'selected' : '' ?>>🐾 Tanto faz</option>
                                    <option value="cachorro" <?= (($dadosForm['preferencia_especie'] ?? '') === 'cachorro') ? 'selected' : '' ?>>🐶 Cachorro</option>
                                    <option value="gato" <?= (($dadosForm['preferencia_especie'] ?? '') === 'gato') ? 'selected' : '' ?>>🐱 Gato</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="preferencia_porte">Porte preferido</label>
                                <select id="preferencia_porte" name="preferencia_porte" class="form-control">
                                    <option value="qualquer" <?= (($dadosForm['preferencia_porte'] ?? 'qualquer') === 'qualquer') ? 'selected' : '' ?>>📏 Qualquer porte</option>
                                    <option value="Pequeno" <?= (($dadosForm['preferencia_porte'] ?? '') === 'Pequeno') ? 'selected' : '' ?>>Pequeno</option>
                                    <option value="Médio" <?= (($dadosForm['preferencia_porte'] ?? '') === 'Médio') ? 'selected' : '' ?>>Médio</option>
                                    <option value="Grande" <?= (($dadosForm['preferencia_porte'] ?? '') === 'Grande') ? 'selected' : '' ?>>Grande</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="preferencia_sexo">Você tem preferência por sexo?</label>
                                <select id="preferencia_sexo" name="preferencia_sexo" class="form-control">
                                    <option value="qualquer" <?= (($dadosForm['preferencia_sexo'] ?? 'qualquer') === 'qualquer') ? 'selected' : '' ?>>💛 Sem preferência</option>
                                    <option value="F" <?= (($dadosForm['preferencia_sexo'] ?? '') === 'F') ? 'selected' : '' ?>>♀ Fêmea</option>
                                    <option value="M" <?= (($dadosForm['preferencia_sexo'] ?? '') === 'M') ? 'selected' : '' ?>>♂ Macho</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="preferencia_idade">Faixa de idade</label>
                                <select id="preferencia_idade" name="preferencia_idade" class="form-control">
                                    <option value="qualquer" <?= (($dadosForm['preferencia_idade'] ?? 'qualquer') === 'qualquer') ? 'selected' : '' ?>>🎯 Qualquer idade</option>
                                    <option value="filhote" <?= (($dadosForm['preferencia_idade'] ?? '') === 'filhote') ? 'selected' : '' ?>>Filhote (até 1 ano)</option>
                                    <option value="jovem" <?= (($dadosForm['preferencia_idade'] ?? '') === 'jovem') ? 'selected' : '' ?>>Jovem (2–3 anos)</option>
                                    <option value="adulto" <?= (($dadosForm['preferencia_idade'] ?? '') === 'adulto') ? 'selected' : '' ?>>Adulto (4–7 anos)</option>
                                    <option value="idoso" <?= (($dadosForm['preferencia_idade'] ?? '') === 'idoso') ? 'selected' : '' ?>>Idoso (8+ anos)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CAMPOS ESPECÍFICOS DE ONG -->
                <div id="camposOng" style="<?= ($tipo !== 'ong') ? 'display: none;' : '' ?>">
                    <div class="form-group">
                        <label for="nome_ong">Nome da ONG / Abrigo / Razão Social * (máx 100 caracteres)</label>
                        <input type="text" id="nome_ong" name="nome_ong" class="form-control" maxlength="100" placeholder="Ex: Associação Protetora dos Pets" value="<?= htmlspecialchars($dadosForm['nome_ong'] ?? '') ?>" <?= ($tipo === 'ong') ? 'required' : '' ?>>
                    </div>
                </div>

                <!-- E-MAIL (COMUM A AMBOS) -->
                <div class="form-group">
                    <label for="email" id="labelCadEmail"><?= ($tipo === 'ong') ? 'E-mail Oficial da ONG *' : 'E-mail Principal *' ?></label>
                    <input type="email" id="email" name="email" class="form-control" maxlength="100" placeholder="<?= ($tipo === 'ong') ? 'contato@ongexemplo.org' : 'seuemail@exemplo.com' ?>" value="<?= htmlspecialchars($dadosForm['email'] ?? '') ?>" required>
                </div>

                <!-- TELEFONE E LOCALIZAÇÃO -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="telefone" id="labelCadTelefone"><?= ($tipo === 'ong') ? 'Telefone / WhatsApp (11 dígitos)' : 'Telefone / WhatsApp' ?></label>
                        <input type="tel" id="telefone" name="telefone" class="form-control" maxlength="15" placeholder="(11) 99999-9999" value="<?= htmlspecialchars($dadosForm['telefone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="localizacao" id="labelCadLocalizacao"><?= ($tipo === 'ong') ? 'Cidade / UF da Sede *' : 'Cidade / UF' ?></label>
                        <input type="text" id="localizacao" name="localizacao" class="form-control" maxlength="100" placeholder="Ex: São Paulo / SP" value="<?= htmlspecialchars($dadosForm['localizacao'] ?? '') ?>" <?= ($tipo === 'ong') ? 'required' : '' ?>>
                    </div>
                </div>

                <div class="geo-permission-bar" id="geoBannerCadastro" hidden>
                    <div class="geo-permission-text">
                        <span>📍</span>
                        <span>Permita acesso à sua localização para preencher automaticamente sua Cidade/UF e coordenadas.</span>
                    </div>
                    <div class="geo-permission-actions">
                        <button type="button" class="btn btn-sm btn-primary" id="btnPermitirGeoCadastro">Permitir</button>
                        <button type="button" class="btn btn-sm btn-link" id="btnRecusarGeoCadastro">Manual</button>
                    </div>
                </div>
                <small id="statusGeoCadastro" class="geo-status-note" style="margin-top:-6px;margin-bottom:16px;"></small>

                <!-- DISPONIBILIDADE DA ONG (SE FOR ONG) -->
                <div class="form-group" id="grupoCoordenadas" style="<?= ($tipo !== 'ong') ? 'display: none;' : '' ?>">
                    <label>Coordenadas no Mapa (Latitude e Longitude)</label>
                    <div class="form-row">
                        <input type="number" step="any" id="latitude" name="latitude" class="form-control" placeholder="Latitude (Ex: -23.5505)" value="<?= htmlspecialchars($dadosForm['latitude'] ?? '') ?>">
                        <input type="number" step="any" id="longitude" name="longitude" class="form-control" placeholder="Longitude (Ex: -46.6333)" value="<?= htmlspecialchars($dadosForm['longitude'] ?? '') ?>">
                    </div>
                    <small>Para o mapa, preencha as coordenadas da sede (preenchidas automaticamente se você permitir a localização).</small>
                </div>

                <div id="grupoDisponibilidade" class="form-group" style="<?= ($tipo !== 'ong') ? 'display: none;' : '' ?>">
                    <div class="recommendation-preferences" style="display: flex; align-items: center; gap: 12px; margin-bottom: 0;">
                        <input type="checkbox" id="disponibilidade" name="disponibilidade" value="1" <?= (!isset($dadosForm['disponibilidade']) || !empty($dadosForm['disponibilidade'])) ? 'checked' : '' ?> style="width: 20px; height: 20px; accent-color: var(--color-primary); cursor: pointer;">
                        <label for="disponibilidade" style="margin-bottom: 0; font-weight: 600; font-size: 13.5px; cursor: pointer;">
                            ONG com disponibilidade ativa para receber solicitações de adoção e apoio.
                        </label>
                    </div>
                </div>

                <!-- SENHA E CONFIRMAÇÃO -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="senha">Senha de Acesso *</label>
                        <input type="password" id="senha" name="senha" class="form-control" placeholder="Mínimo 6 caracteres" required>
                    </div>
                    <div class="form-group">
                        <label for="confirma-senha">Confirmar Senha *</label>
                        <input type="password" id="confirma-senha" name="confirma-senha" class="form-control" placeholder="Repita a senha" required>
                    </div>
                </div>

                <div class="terms-group">
                    <input type="checkbox" id="termos" required checked>
                    <label for="termos">
                        Concordo com os <a href="#">Termos de Uso</a> e as diretrizes de <a href="#">Proteção e Adoção Responsável</a> da plataforma.
                    </label>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg" id="btnCadSubmit">
                    <?= ($tipo === 'ong') ? 'Concluir Cadastro da ONG 🏛️' : 'Finalizar Cadastro e Entrar 🐾' ?>
                </button>

            </form>

            <div class="auth-footer">
                <span id="cadFooterText"><?= ($tipo === 'ong') ? 'Sua ONG já possui conta?' : 'Já possui uma conta cadastrada?' ?></span>
                <a href="index.php?pagina=login<?= ($tipo === 'ong') ? '&tipo=ong' : '' ?>" id="cadFooterLink">
                    <?= ($tipo === 'ong') ? 'Acessar Portal da ONG' : 'Fazer Login' ?>
                </a>
            </div>

        </div>
    </div>
</main>

<script>
function alternarTipoCadastro(tipo) {
    const inputTipo = document.getElementById('cadTipoContaInput');
    const btnUsuario = document.getElementById('btnCadTabUsuario');
    const btnOng = document.getElementById('btnCadTabOng');
    const authLogo = document.getElementById('cadAuthLogo');
    const authTitle = document.getElementById('cadAuthTitle');
    const authSubtitle = document.getElementById('cadAuthSubtitle');
    const camposUsuario = document.getElementById('camposUsuario');
    const camposOng = document.getElementById('camposOng');
    const preferenciasUsuario = document.getElementById('preferenciasUsuario');
    const campoNome = document.getElementById('nome');
    const campoNomeOng = document.getElementById('nome_ong');
    const labelEmail = document.getElementById('labelCadEmail');
    const inputEmail = document.getElementById('email');
    const labelLocalizacao = document.getElementById('labelCadLocalizacao');
    const inputLocalizacao = document.getElementById('localizacao');
    const grupoDisp = document.getElementById('grupoDisponibilidade');
    const grupoCoordenadas = document.getElementById('grupoCoordenadas');
    const btnSubmit = document.getElementById('btnCadSubmit');
    const footerText = document.getElementById('cadFooterText');
    const footerLink = document.getElementById('cadFooterLink');

    inputTipo.value = tipo;

    if (tipo === 'ong') {
        btnUsuario.classList.remove('active');
        btnOng.classList.add('active');
        authLogo.innerText = '🏛️';
        authTitle.innerText = 'Cadastrar ONG / Abrigo';
        authSubtitle.innerText = 'Cadastre sua entidade parceira para receber pedidos de adoção e apoio financeiro.';
        camposUsuario.style.display = 'none';
        camposOng.style.display = 'block';
        preferenciasUsuario.style.display = 'none';
        campoNome.removeAttribute('required');
        campoNomeOng.setAttribute('required', 'required');
        labelEmail.innerText = 'E-mail Oficial da ONG *';
        inputEmail.placeholder = 'contato@ongexemplo.org';
        inputEmail.setAttribute('maxlength', '100');
        labelLocalizacao.innerText = 'Cidade / UF da Sede *';
        inputLocalizacao.setAttribute('required', 'required');
        grupoDisp.style.display = 'block';
        grupoCoordenadas.style.display = 'block';
        btnSubmit.innerText = 'Concluir Cadastro da ONG 🏛️';
        footerText.innerText = 'Sua ONG já possui conta? ';
        footerLink.innerText = 'Acessar Portal da ONG';
        footerLink.href = 'index.php?pagina=login&tipo=ong';
    } else {
        btnOng.classList.remove('active');
        btnUsuario.classList.add('active');
        authLogo.innerText = '🐾';
        authTitle.innerText = 'Criar Minha Conta';
        authSubtitle.innerText = 'Junte-se à comunidade M.A.V.I. e ajude a transformar vidas por meio da adoção responsável.';
        camposOng.style.display = 'none';
        preferenciasUsuario.style.display = 'block';
        camposUsuario.style.display = 'block';
        campoNomeOng.removeAttribute('required');
        campoNome.setAttribute('required', 'required');
        labelEmail.innerText = 'E-mail Principal *';
        inputEmail.placeholder = 'seuemail@exemplo.com';
        inputEmail.setAttribute('maxlength', '100');
        labelLocalizacao.innerText = 'Cidade / UF';
        inputLocalizacao.removeAttribute('required');
        grupoDisp.style.display = 'none';
        grupoCoordenadas.style.display = 'none';
        btnSubmit.innerText = 'Finalizar Cadastro e Entrar 🐾';
        footerText.innerText = 'Já possui uma conta cadastrada? ';
        footerLink.innerText = 'Fazer Login';
        footerLink.href = 'index.php?pagina=login';
    }
}
</script>
<script src="assets/js/geolocalizacao.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const locInput = document.getElementById('localizacao');
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    if (window.MaviGeo && locInput) {
        MaviGeo.iniciarLocalizacaoAutomatica({
            bannerEl: document.getElementById('geoBannerCadastro'),
            statusEl: document.getElementById('statusGeoCadastro'),
            btnPermitirEl: document.getElementById('btnPermitirGeoCadastro'),
            btnRecusarEl: document.getElementById('btnRecusarGeoCadastro'),
            solicitarAoCarregar: !locInput.value.trim(),
            aoObterCoordenadas: (lat, lng, manual) => {
                if (latInput && (manual || !latInput.value)) latInput.value = lat.toFixed(6);
                if (lngInput && (manual || !lngInput.value)) lngInput.value = lng.toFixed(6);
            },
            aoObterEndereco: (geo, sobrescrever) => {
                if ((sobrescrever || !locInput.value.trim()) && geo.cidadeUf) {
                    locInput.value = geo.cidadeUf.slice(0, 30);
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/../assets/footer.php'; ?>
