# Guia de Deploy com Docker no Render + Atualização Automática via Antigravity IDE

Este projeto já está configurado com [`Dockerfile`](Dockerfile), [`render.yaml`](render.yaml), [`health.php`](health.php), [`.dockerignore`](.dockerignore) e automação de sincronização ([`AGENTS.md`](AGENTS.md) + [`deploy_sync.ps1`](deploy_sync.ps1)).

---

## Como funciona a atualização automática pelo Antigravity IDE

1. Você pede qualquer alteração neste projeto pelo **Antigravity IDE**.
2. A regra do projeto ([`AGENTS.md`](AGENTS.md)) instrui o agente a:
   - Validar o lint PHP e executar os testes locais;
   - Rodar [`deploy_sync.ps1`](deploy_sync.ps1), que faz `git add`, `git commit` e `git push` para o seu repositório no GitHub (garantindo que `.env` e `lixeira/` **nunca** sejam enviados).
3. Como o serviço no Render usa **`autoDeploy: true`** (configurado em [`render.yaml`](render.yaml)), cada `git push` faz o Render reconstruir a imagem Docker e publicar a nova versão automaticamente.

---

## Passo 1: Preparar o Banco no Supabase

No **SQL Editor** do seu projeto Supabase, garanta que os scripts abaixo já foram executados:

1. `database/supabase.sql` (tabelas principais do projeto)
2. `SUPABASE_AVISOS_SMS.sql` (tabela `avisos_disponibilidade` para SMS e E-mail)
3. `database/migracao_recursos_v2.sql` (tabela `denuncias_maus_tratos`, `doar_animal.id_ong` e `adocoes.mensagem`)

---

## Passo 2: Subir o Projeto para o GitHub (Configuração Única)

Se esta pasta ainda não está conectada ao GitHub, abra o terminal na pasta `c:\xampp\htdocs\TCC` e execute:

```powershell
# 1. Identifique seu usuário Git (apenas na primeira vez neste computador)
git config --global user.name "Seu Nome"
git config --global user.email "seu-email@exemplo.com"

# 2. Inicialize o repositório local na branch main
git init -b main

# 3. Confira que .env e lixeira/ NÃO aparecem na lista (devem ficar ignorados)
git status

# 4. Faça o primeiro commit
git add -A
git commit -m "Versao inicial M.A.V.I. pronta para deploy Docker no Render"

# 5. Crie um repositório vazio no GitHub (sem README) e conecte aqui:
git remote add origin https://github.com/SEU-USUARIO/SEU-REPOSITORIO.git
git push -u origin main
```

> **Segurança:** O arquivo [`.gitignore`](.gitignore) já bloqueia `.env`, `.env.*` e `lixeira/`, então suas senhas e chaves privadas nunca vão para o GitHub.

---

## Passo 3: Criar o Serviço Docker no Render

### Opção A — Usando o Blueprint `render.yaml` (Mais Rápido)
1. Acesse [dashboard.render.com](https://dashboard.render.com/) e faça login com sua conta **GitHub**.
2. Clique em **New +** → **Blueprint**.
3. Selecione o repositório do projeto no GitHub.
4. O Render lerá automaticamente o arquivo [`render.yaml`](render.yaml) (runtime **Docker**, `Dockerfile`, `healthCheckPath: /health.php`, `autoDeploy: true`).
5. Preencha as variáveis secretas solicitadas na tela e clique em **Apply**.

### Opção B — Criando Manualmente como Web Service Docker
1. No Render, clique em **New +** → **Web Service**.
2. Conecte seu repositório GitHub.
3. Em **Language / Runtime**, escolha **Docker**.
4. Confirme:
   - **Branch:** `main`
   - **Dockerfile Path:** `./Dockerfile`
   - **Health Check Path:** `/health.php`
   - **Auto-Deploy:** `Yes` (ou `On Commit`)
5. Em **Environment Variables**, cadastre manualmente os valores do seu `.env`:
   - `SUPABASE_URL` *(obrigatória)*
   - `SUPABASE_SERVICE_ROLE_KEY` *(obrigatória)*
   - `GROQ_API_KEY` *(opcional — Assistente IA e recomendações)*
   - `GROQ_MODEL` = `llama-3.3-70b-versatile`
   - `BREVO_API_KEY` *(recomendada no Render Free — API HTTPS gratuita sem domínio próprio)* ou `RESEND_API_KEY` *(ou `SMTP_*` apenas em plano pago/local)*
   - `MAIL_FROM` *(obrigatória ao usar Brevo — use o mesmo e-mail verificado como Sender na Brevo)* e `MAIL_ONG_RESPONSAVEL` *(opcional)*
   - `SMSDEV_API_KEY` *(opcional — SMS via SMSDev, recomendado no Brasil)* ou `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_FROM_NUMBER`
6. Clique em **Create Web Service**.

---

## Passo 4: Validar o Site no Ar

1. Ao terminar o build Docker, o Render exibirá a URL pública (ex.: `https://mavi-apoio-pet.onrender.com`).
2. Teste o healthcheck abrindo `https://SUA-URL.onrender.com/health.php` — deve retornar `{"status":"ok",...}`.
3. Como o Render já serve tudo em **HTTPS**, a **permissão automática de localização** (em *Denunciar*, *Cadastro* e *ONGs*) funcionará normalmente nos navegadores.

---

## Opcional: Gatilho via Deploy Hook

Se quiser também permitir disparo manual via webhook do Render:
1. No painel do Render, abra seu serviço → **Settings** → **Deploy Hook** e copie a URL.
2. Cole no seu `.env` local em `RENDER_DEPLOY_HOOK_URL=...` (sem enviar o `.env` para o Git).
3. Sempre que rodar `.\deploy_sync.ps1 -ForceHook`, ele sincroniza o Git e aciona o webhook.
