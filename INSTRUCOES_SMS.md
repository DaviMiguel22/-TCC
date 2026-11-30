# Configurar avisos por SMS

1. Execute `SUPABASE_AVISOS_SMS.sql` no SQL Editor do seu projeto Supabase.
2. Copie `.env.example` para `.env` e configure as variáveis SUPABASE e TWILIO. **Não compartilhe `.env`.**
3. Ative a extensão PHP `curl` no servidor (`php.ini` no Windows; pacote `php-curl` no Linux). Reinicie o servidor. `mbstring` é opcional nesta versão.
4. Configure a Twilio para enviar SMS ao Brasil, com número remetente autorizado. Em conta de teste, o destinatário também pode precisar de verificação.
5. Faça login como usuário padrão, abra um animal e marque a opção de aviso por SMS, informando celular com DDD.
6. Entre como ONG e altere o animal de indisponível/adotado para `Disponivel`. O sistema tenta enviar o SMS.
7. Confira no painel da Twilio o status da mensagem (aceita, enviada, entregue ou falhou). O HTTP 2xx indica aceitação pela API, **não entrega ao celular**.

## Limitações
- Sem credenciais, o registro de interesse pode ser salvo, mas nenhum SMS real será enviado.
- Em falhas, o aviso fica pendente; é necessário criar uma rotina de reenvio segura para tentar novamente sem alterar o status do animal.
- O envio acontece durante a requisição de edição, podendo aumentar seu tempo de resposta. Para produção, recomenda-se fila assíncrona e webhook de entrega.
- Proteja e exclua os números de telefone conforme sua política de privacidade.
