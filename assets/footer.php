<?php
// assets/footer.php
?>
<footer>
    <div class="footer-container">
        <div class="footer-top">
            <div class="footer-brand">
                <div class="footer-logo"><img src="assets/img/logo-mavi.jpg" alt="Logo M.A.V.I." class="footer-logo-img"> M.A.V.I. <span>• Apoio Pet</span></div>
                <p class="footer-tagline">Missão de Amparo e Vida Inocente</p>
                <p>Plataforma dedicada a resgatar, cuidar e conectar animais em vulnerabilidade a lares amorosos e famílias responsáveis em todo o Brasil.</p>
            </div>

            <div class="footer-col">
                <h4>Navegação</h4>
                <ul>
                    <li><a href="index.php?pagina=home">Início</a></li>
                    <li><a href="index.php?pagina=animais">Quero Adotar</a></li>
                    <li><a href="index.php?pagina=ongs">Rede de ONGs</a></li>
                    <li><a href="index.php?pagina=ongs#mapa-ongs">Mapa Interativo</a></li>
                    <li><a href="index.php?pagina=doacao">Como Ajudar</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Apoio & Cuidados</h4>
                <ul>
                    <li><a href="index.php?pagina=home#historia">História de Superação</a></li>
                    <li><a href="index.php?pagina=home#saude">Cuidados & Bem-Estar</a></li>
                    <li><a href="index.php?pagina=doar">Cadastrar Pet para Doação</a></li>
                    <li><a href="index.php?pagina=denunciar">Denunciar Maus-Tratos</a></li>
                    <li><a href="index.php?pagina=home#estatisticas">Nosso Impacto</a></li>
                    <li><a href="index.php?pagina=doacao">Apoiar Financeiramente</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Comunidade</h4>
                <ul>
                    <li><a href="index.php?pagina=login">Acessar Conta</a></li>
                    <li><a href="index.php?pagina=cadastro">Criar Nova Conta</a></li>
                    <li><a href="index.php?pagina=login&tipo=ong">Portal da ONG Parceira</a></li>
                    <li><a href="index.php?pagina=cadastro&tipo=ong">Cadastrar Nova ONG</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <small>© 2026 M.A.V.I. — Missão de Amparo e Vida Inocente • Trabalho de Conclusão de Curso (TCC) • Todos os direitos reservados.</small>
            <span>Feito com carinho e dedicação aos animais ❤️</span>
        </div>
    </div>
</footer>

<!-- ASSISTENTE VIRTUAL M.A.V.I. (GROQ AI) -->
<button type="button" class="mavi-assistant-fab" id="maviAssistantFab" onclick="toggleMaviAssistant()" aria-label="Abrir Assistente Virtual M.A.V.I." aria-expanded="false">
    <span class="mavi-fab-icon" aria-hidden="true">🐾</span>
    <span class="mavi-fab-label">Assistente IA</span>
</button>

<section class="mavi-assistant-panel" id="maviAssistantPanel" aria-label="Assistente Virtual M.A.V.I." hidden>
    <header class="mavi-assistant-header">
        <div class="mavi-assistant-title">
            <span class="mavi-assistant-avatar" aria-hidden="true">🐾</span>
            <div>
                <strong>Assistente Virtual M.A.V.I.</strong>
                <small>Atendimento inteligente • Groq AI</small>
            </div>
        </div>
        <button type="button" class="mavi-assistant-close" onclick="toggleMaviAssistant()" aria-label="Fechar assistente">&times;</button>
    </header>

    <div class="mavi-assistant-messages" id="maviAssistantMessages" aria-live="polite">
        <div class="mavi-msg mavi-msg-bot">
            Olá! Eu sou o assistente virtual da <strong>M.A.V.I.</strong> 🐾 Posso te ajudar a encontrar um pet ideal, explicar como funciona a adoção ou mostrar como apoiar nossas ONGs.
        </div>
    </div>

    <div class="mavi-assistant-suggestions" id="maviAssistantSuggestions">
        <button type="button" onclick="usarSugestaoAssistente('Quais pets estão disponíveis para adoção?')">Pets disponíveis</button>
        <button type="button" onclick="usarSugestaoAssistente('Como funciona o processo de adoção?')">Como adotar</button>
        <button type="button" onclick="usarSugestaoAssistente('Como posso ajudar ou doar para as ONGs?')">Como ajudar</button>
    </div>

    <form class="mavi-assistant-form" id="maviAssistantForm" onsubmit="enviarPerguntaAssistente(event)">
        <input type="text" id="maviAssistantInput" placeholder="Pergunte sobre pets, adoção ou ONGs..." maxlength="600" autocomplete="off" required>
        <button type="submit" id="maviAssistantSend" aria-label="Enviar mensagem">
            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
        </button>
    </form>
</section>

<script>
(function() {
    const historicoAssistente = [];

    window.toggleMaviAssistant = function() {
        const panel = document.getElementById('maviAssistantPanel');
        const fab = document.getElementById('maviAssistantFab');
        if (!panel || !fab) return;
        const abrindo = panel.hasAttribute('hidden');
        if (abrindo) {
            panel.removeAttribute('hidden');
            fab.setAttribute('aria-expanded', 'true');
            const input = document.getElementById('maviAssistantInput');
            if (input) setTimeout(() => input.focus(), 60);
        } else {
            panel.setAttribute('hidden', '');
            fab.setAttribute('aria-expanded', 'false');
        }
    };

    window.usarSugestaoAssistente = function(texto) {
        const input = document.getElementById('maviAssistantInput');
        if (!input) return;
        input.value = texto;
        enviarPerguntaAssistente(new Event('submit'));
    };

    function adicionarMensagemAssistente(texto, tipo) {
        const container = document.getElementById('maviAssistantMessages');
        if (!container) return null;
        const div = document.createElement('div');
        div.className = 'mavi-msg ' + (tipo === 'user' ? 'mavi-msg-user' : 'mavi-msg-bot');
        div.textContent = texto;
        container.appendChild(div);
        container.scrollTop = container.scrollHeight;
        return div;
    }

    window.enviarPerguntaAssistente = async function(e) {
        if (e && e.preventDefault) e.preventDefault();
        const input = document.getElementById('maviAssistantInput');
        const btn = document.getElementById('maviAssistantSend');
        const suggestions = document.getElementById('maviAssistantSuggestions');
        if (!input || !btn) return;

        const mensagem = input.value.trim();
        if (!mensagem) return;

        input.value = '';
        input.disabled = true;
        btn.disabled = true;
        if (suggestions) suggestions.style.display = 'none';

        adicionarMensagemAssistente(mensagem, 'user');
        const loadingEl = adicionarMensagemAssistente('Pensando...', 'bot');
        if (loadingEl) loadingEl.classList.add('mavi-msg-loading');

        try {
            const resp = await fetch('index.php?pagina=assistente', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    mensagem: mensagem,
                    historico: historicoAssistente.slice(-8)
                })
            });
            const data = await resp.json();
            const textoResposta = (data && data.resposta)
                ? data.resposta
                : 'Não consegui responder agora. Tente novamente em instantes.';

            if (loadingEl) {
                loadingEl.classList.remove('mavi-msg-loading');
                loadingEl.textContent = textoResposta;
            }
            historicoAssistente.push({ role: 'user', content: mensagem });
            historicoAssistente.push({ role: 'assistant', content: textoResposta });
        } catch (err) {
            if (loadingEl) {
                loadingEl.classList.remove('mavi-msg-loading');
                loadingEl.textContent = 'Erro de conexão com o assistente. Verifique sua internet e tente novamente.';
            }
        } finally {
            input.disabled = false;
            btn.disabled = false;
            input.focus();
            const container = document.getElementById('maviAssistantMessages');
            if (container) container.scrollTop = container.scrollHeight;
        }
    };
})();
</script>

</body>
</html>
