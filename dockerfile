FROM ubuntu:26.04

# Installa Apache nell'immagine
RUN apt-get update && apt-get install -y apache2
# cleanup file temp di apt
RUN apt clean
RUN rm -rf /var/lib/apt/lists/

# Copia la pagina e il foglio di stile nella directory pubblica di Apache
COPY index.html /var/www/html/index.html
COPY style.css /var/www/html/style.css

# Mantiene Apache in foreground: Apache diventa il processo principale del container
CMD ["apachectl", "-D", "FOREGROUND"]