FROM php:8.3-apache

# Dependências e extensões PHP necessárias em produção
RUN apt-get update && apt-get install -y --no-install-recommends \
    libcurl4-openssl-dev \
    libonig-dev \
    && docker-php-ext-install curl mbstring fileinfo \
    && rm -rf /var/lib/apt/lists/*

# Módulos Apache necessários (cabeçalhos de segurança e rewrite)
RUN a2enmod headers rewrite

# Copia apenas os arquivos permitidos pelo .dockerignore
COPY --chown=www-data:www-data . /var/www/html/

# Configurações PHP de produção e suporte a uploads de até 20 MB
RUN printf "file_uploads=On\nupload_max_filesize=22M\npost_max_size=25M\nmax_execution_time=120\nmemory_limit=256M\ndisplay_errors=Off\ndisplay_startup_errors=Off\nlog_errors=On\nerror_log=/proc/self/fd/2\nsession.cookie_httponly=1\nsession.use_strict_mode=1\nsession.cookie_samesite=Lax\n" \
    > /usr/local/etc/php/conf.d/app.ini

# Segurança Apache: bloqueia acesso direto a diretórios internos e arquivos sensíveis
RUN printf "<DirectoryMatch \"^/var/www/html/(config|controllers|models|services|views|database|tests|lixeira)\">\n    Require all denied\n</DirectoryMatch>\n<FilesMatch \"^(\\.(env|git|dockerignore|gitignore)|.*\\.(sql|md|log|yaml|yml)|Dockerfile|header\\.php|footer\\.php|aviso_disponibilidade_campos\\.php)$\">\n    Require all denied\n</FilesMatch>\nHeader always set X-Content-Type-Options \"nosniff\"\nHeader always set X-Frame-Options \"SAMEORIGIN\"\nHeader always set Referrer-Policy \"strict-origin-when-cross-origin\"\n" \
    > /etc/apache2/conf-enabled/mavi-security.conf

EXPOSE 10000

# Utiliza a porta disponibilizada dinamicamente pelo Render ($PORT)
CMD ["bash", "-lc", "port=\"${PORT:-10000}\"; sed -i \"s/^Listen 80$/Listen ${port}/\" /etc/apache2/ports.conf; sed -i \"s/<VirtualHost \\*:80>/<VirtualHost *:${port}>/\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
