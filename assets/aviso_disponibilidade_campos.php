<?php
// assets/aviso_disponibilidade_campos.php
$emailPadraoAviso = htmlspecialchars((string)($usuarioLogado['email'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<?php if (!empty($ongsLista)): ?>
<div class="form-group" id="grupoOngDestino">
    <label for="id_ong_destino">ONG responsável pelo contato (opcional):</label>
    <select id="id_ong_destino" name="id_ong_destino" class="form-control">
        <option value="">Automática (ONG vinculada / Matriz M.A.V.I.)</option>
        <?php foreach ($ongsLista as $ongItem): ?>
            <option value="<?= (int)$ongItem['id_ong'] ?>">
                <?= htmlspecialchars((string)$ongItem['nome_ong']) ?><?= !empty($ongItem['localizacao']) ? ' — ' . htmlspecialchars((string)$ongItem['localizacao']) : '' ?>
            </option>
        <?php endforeach; ?>
    </select>
    <small>O e-mail de confirmação será disparado diretamente para a equipe desta ONG.</small>
</div>
<?php endif; ?>

<div class="form-group recommendation-preferences aviso-notificacao-box">
    <div class="aviso-canal-item">
        <label class="aviso-canal-label">
            <input type="checkbox" name="aviso_sms" value="1" onchange="this.closest('.aviso-canal-item').querySelector('.telefone-aviso').hidden=!this.checked">
            <span>Quero receber um <strong>SMS</strong> quando este animal voltar a ficar disponível para adoção (opcional).</span>
        </label>
        <div class="aviso-canal-fields telefone-aviso" hidden>
            <label for="celular_aviso">Celular com DDD</label>
            <input type="tel" id="celular_aviso" name="celular_aviso" class="form-control" placeholder="(11) 99999-9999" maxlength="20" autocomplete="tel">
            <small>Ao marcar, autorizo o M.A.V.I. a usar este número exclusivamente para este aviso.</small>
        </div>
    </div>

    <div class="aviso-canal-divider"></div>

    <div class="aviso-canal-item">
        <label class="aviso-canal-label">
            <input type="checkbox" name="aviso_email" value="1" onchange="this.closest('.aviso-canal-item').querySelector('.email-aviso').hidden=!this.checked">
            <span>Quero receber uma notificação por <strong>E-mail</strong> quando este animal voltar a ficar disponível para adoção (opcional).</span>
        </label>
        <div class="aviso-canal-fields email-aviso" hidden>
            <label for="email_aviso">E-mail para notificação</label>
            <input type="email" id="email_aviso" name="email_aviso" class="form-control" value="<?= $emailPadraoAviso ?>" placeholder="seuemail@exemplo.com" maxlength="120" autocomplete="email">
            <small>Ao marcar, autorizo o M.A.V.I. a usar este e-mail exclusivamente para este aviso.</small>
        </div>
    </div>
</div>
