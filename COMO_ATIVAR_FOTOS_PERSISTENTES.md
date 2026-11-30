# Fotos permanentes dos animais

1. No Supabase > SQL Editor, execute `SUPABASE_STORAGE_FOTOS.sql`.
2. Preserve o `.env` do servidor com `SUPABASE_URL` e `SUPABASE_SERVICE_ROLE_KEY` (chave secreta apenas no PHP; nunca no navegador).
3. Publique o projeto em um servidor PHP com HTTPS, extensão `fileinfo` e `curl` ou `allow_url_fopen`.
4. Cadastre um animal com uma foto ou substitua a foto no Painel ONG. O arquivo será enviado ao bucket `animais`, e a URL será gravada em `doar_animal.foto_url`.
5. Feche e reabra o navegador: a mesma URL da foto será carregada do Supabase. Teste também em outro dispositivo.
6. Fotos antigas que existam apenas em `assets/img/animais/` continuam sendo mostradas no servidor atual, mas não migram automaticamente: para torná-las permanentes, reenvie-as pelo Painel ONG.
7. O arquivo `.env` não acompanha o ZIP. A aplicação precisa de conexão ativa ao Supabase; a permanência das fotos não depende de cookies ou localStorage.
8. As fotos do bucket são públicas para leitura. Não envie fotos com dados pessoais. Planeje uma rotina de limpeza dos arquivos antigos substituídos.

Sem executar o SQL e configurar o servidor, a gravação permanente não funcionará. Nenhuma mudança foi aplicada diretamente ao seu Supabase.

9. Segurança: se uma chave `service_role`/`sb_secret_` já foi compartilhada em ZIP,
   mensagem ou repositório, revogue-a e gere outra no painel do Supabase. Mantenha
   a nova chave apenas no `.env` privado do servidor.
