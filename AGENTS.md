# Regras do Projeto M.A.V.I. (Antigravity IDE)

Sempre que alterações forem feitas nos arquivos deste projeto no workspace `TCC`:

1. Antes de concluir a tarefa, valide que os arquivos PHP não possuem erros de sintaxe e execute os testes em `tests/test_groq_integration.php` e `tests/test_projeto_completo.php` (quando o Apache local estiver ativo) ou valide o lint PHP.
2. **Deploy automático no Render:**
   - Após confirmar que as alterações passaram na validação, verifique se o repositório Git está configurado com um remoto (`git remote -v`) executando `powershell -ExecutionPolicy Bypass -File .\deploy_sync.ps1 -Message "<resumo curto da alteração>"`.
   - Nunca faça commit ou push do arquivo `.env` nem da pasta `lixeira/` (ambos devem permanecer no `.gitignore`).
   - Caso o remoto Git ainda não esteja conectado pelo usuário, informe brevemente no final da resposta que as alterações locais foram salvas e lembre que basta conectar o repositório GitHub (conforme `DEPLOY_RENDER.md`) para o deploy automático no Render passar a disparar sozinho.


