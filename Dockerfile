FROM php:8.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev && docker-php-ext-install zip && rm -rf /var/lib/apt/lists/*
ENV BRIGHT_CRM_DATA=/var/lib/bright-crm
WORKDIR /var/www/crm
COPY *.php schema.sql ./
COPY public/ public/
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/crm/public|' /etc/apache2/sites-available/000-default.conf && php -r 'foreach (["pdo_sqlite","mbstring","dom","zip"] as $ext) { if (!extension_loaded($ext)) exit(1); }'
COPY docker-start.sh /usr/local/bin/bright-start
RUN sed -i 's/\r$//' /usr/local/bin/bright-start && chmod 755 /usr/local/bin/bright-start
CMD ["bright-start"]
