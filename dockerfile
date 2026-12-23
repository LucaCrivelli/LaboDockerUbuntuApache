FROM php:8.2-apache


RUN docker-php-ext-install mysqli

# Copia la pagina e il foglio di stile nella directory pubblica di Apache
# per il momento saltiamo per avere bind mount  -v .:/var/www/html php:8.2-apache
COPY . /var/www/html/