FROM ubuntu:26.04
# questi creano l'immagine
RUN apt update
RUN apt install -y apache2


#il cmd server a far partire il comando principale del container
#era nel CMD del json (inspect) adella vecchia immagine
CMD apachectl -D FOREGROUND  