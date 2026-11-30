# M.A.V.I. — configuração visual e conexão Supabase

## O que foi ajustado

- Criada uma camada final de CSS para unificar cores, tipografia, botões, formulários, cartões, cabeçalho e rodapé.
- Padronizado o cabeçalho da Home com o mesmo fundo claro das páginas internas, mantendo o destaque do hero.
- Melhorada a responsividade para telas pequenas, com navegação horizontal e formulários mais legíveis.
- Reforçada a validação de URL e de JSON no cliente PHP do Supabase.
- Criado um diagnóstico local que testa leitura, inserção, leitura do registro inserido e exclusão do registro temporário.
- A chave que estava no `.env` do arquivo recebido foi substituída por um marcador vazio. Configure sua própria chave antes de executar.

## Passo a passo para conectar ao Supabase

### 1. Criar ou abrir o projeto

1. Entre em https://supabase.com/dashboard.
2. Abra o projeto que será usado pelo M.A.V.I..
3. Em **Project Settings / API** (ou **Data API**, dependendo da interface), copie a URL HTTPS do projeto. Ela se parece com `https://SEU-PROJETO.supabase.co`.
4. Na área de chaves, copie uma chave secreta de servidor apropriada para backend. Projetos antigos podem exibir a chave legada `service_role`; projetos mais novos podem oferecer uma chave `sb_secret_...`.

**Nunca** coloque uma chave `service_role` ou `sb_secret_...` no HTML, JavaScript do navegador, repositório público ou em prints. O PHP deste projeto usa a chave apenas no servidor.

### 2. Configurar o arquivo `.env`

Na pasta `TCC`, abra `.env` e substitua os valores de exemplo:

```dotenv
SUPABASE_URL=https://SEU-PROJETO.supabase.co
SUPABASE_SERVICE_ROLE_KEY=COLE_A_CHAVE_SECRETA_AQUI
```

Não coloque espaços ao redor do `=`. Não use aspas a menos que sejam necessárias. O arquivo `.env` não deve ser enviado para o GitHub.

### 3. Criar as tabelas

1. No painel do Supabase, abra **SQL Editor**.
2. Crie uma nova consulta.
3. Abra o arquivo local `TCC/database/supabase.sql`, copie o conteúdo completo e cole no SQL Editor.
4. Execute a consulta e confira se terminou sem erro.

O script cria as tabelas utilizadas pelo site e uma tabela técnica `connection_test`, usada apenas pelo diagnóstico. Não execute `database/tcc.sql`: esse arquivo é o esquema antigo do MySQL.

Se você já tem dados importantes no Supabase, faça um backup antes de executar migrações ou alterar tabelas.

### 4. Habilitar os requisitos locais

- Use uma versão suportada do PHP (recomendado PHP 8+).
- No XAMPP, confira se a extensão `curl` está habilitada no `php.ini` e reinicie o Apache depois de alterar configurações.
- A aplicação precisa ser acessada pelo servidor PHP/Apache, não abrindo o arquivo `.php` diretamente no navegador.

Com XAMPP, coloque a pasta `TCC` dentro de `htdocs` e abra `http://localhost/TCC/`. Se a pasta estiver em outro lugar, ajuste o endereço conforme sua instalação.

### 5. Testar a conexão

Com o Apache ativo, abra:

`http://localhost/TCC/test_supabase.php`

O teste tenta:
1. Ler até três animais;
2. Inserir um registro temporário na tabela `connection_test`;
3. Consultar esse mesmo registro;
4. Excluir o registro temporário.

Se tudo estiver certo, aparecerá `RESULTADO: conexão, leitura, gravação e exclusão funcionando.`

O diagnóstico aceita somente conexões locais. **Apague `test_supabase.php` quando terminar a configuração**, especialmente antes de publicar o site.

### 6. Confirmar o funcionamento do site

Depois do teste, acesse `http://localhost/TCC/` e tente:
- visualizar a lista de animais;
- cadastrar um usuário de teste;
- sair e entrar com essa conta;
- consultar a página de ONGs.

Use uma conta de teste e uma senha exclusiva para esse ambiente.

## Solução de problemas

- **“Supabase não configurado”**: confira o nome do arquivo (`.env`, sem `.txt`), a pasta `TCC` e os nomes exatos das variáveis.
- **HTTP 401 / 403 ou `Invalid API key`**: a URL e a chave podem ser de projetos diferentes, a chave pode ter sido copiada incompleta ou ter sido revogada. Gere/copiei a chave correta no painel.
- **HTTP 404 / `relation ... does not exist`**: execute `database/supabase.sql` no projeto correto e confira os nomes das tabelas.
- **HTTP 400 / `column ... does not exist`**: o esquema do banco não corresponde às colunas que o código PHP espera. Compare as tabelas com `database/supabase.sql`.
- **Erro de rede ou timeout**: confira a conexão, a URL HTTPS e se o PHP tem `curl` habilitado.
- **Leitura funciona, mas cadastro falha**: leia a mensagem no log de erros do PHP/Apache. Confirme se a tabela e as colunas existem e se a chave usada no backend tem permissão de escrita.
- **O site está hospedado online**: cadastre as variáveis de ambiente no painel da hospedagem; não dependa de um `.env` publicado. Não deixe `test_supabase.php` acessível em produção.

## Segurança importante

O arquivo recebido continha uma chave de acesso ao Supabase. Como ela foi incluída em um arquivo compartilhado, considere-a exposta: revogue/rotacione essa chave no painel do Supabase e atualize a variável no `.env` local e no ambiente de hospedagem. O ZIP revisado não conserva o valor original.


## Armazenamento permanente das fotos dos pets

Execute também `SUPABASE_STORAGE_FOTOS.sql` no SQL Editor do Supabase. Esse script
cria/atualiza o bucket público `animais` e a coluna `doar_animal.foto_url`.
O upload é feito no backend PHP usando `SUPABASE_SERVICE_ROLE_KEY`, que deve
permanecer somente no arquivo `.env` do servidor. Nunca publique essa chave no
JavaScript ou no repositório.

Depois, teste cadastrando ou editando um pet com uma imagem JPG, PNG ou WebP
(até 5 MB). Confirme se `foto_url` foi preenchida no Supabase e reabra o site
em uma nova janela do navegador. A imagem deve continuar disponível.
