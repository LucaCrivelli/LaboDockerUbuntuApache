wda## Eseguire il primo container

```bash
docker run hello-world
```

Compare la scritta:

```text
Unable to find image 'hello-world:latest' locally
latest: Pulling from library/hello-world
4f55086f7dd0: Pull complete
Digest: sha256:5dd0d3e6e255913fc30f90b9f2b1d359cc2cbdb48090cc4b65f1676e203243cc
Status: Downloaded newer image for hello-world:latest

Hello from Docker!
This message shows that your installation appears to be working correctly.

To generate this message, Docker took the following steps:
 1. The Docker client contacted the Docker daemon.
 2. The Docker daemon pulled the "hello-world" image from the Docker Hub.
    (amd64)
 3. The Docker daemon created a new container from that image which runs the
    executable that produces the output you are currently reading.
 4. The Docker daemon streamed that output to the Docker client, which sent it
    to your terminal.

To try something more ambitious, you can run an Ubuntu container with:
 $ docker run -it ubuntu bash

Share images, automate workflows, and more with a free Docker ID:
 https://hub.docker.com/

For more examples and ideas, visit:
 https://docs.docker.com/get-started/
```

### Domande

- Quale client ha contattato il daemon?
- Controllare gli hash: a cosa serve l'hash?
- Il tag `latest` indica la versione più recente disponibile.
- Da dove è stata scaricata l'immagine?

Per assegnare un nome al container:

```bash
docker run --name hello hello-world
```

## Gestione dei container

### Elencare i container

Container in esecuzione:

```bash
docker ps
```

Tutti i container, anche quelli arrestati:

```bash
docker ps -a
```

### Eliminare un container

```bash
docker rm [id] o [inizio-id] o [nome]
```

## Gestione delle immagini

### Elencare le immagini

```bash
docker images
```

oppure:

```bash
docker image ls
```

### Identificare un'immagine

Un'immagine può essere identificata tramite nome, digest SHA o ID.

Esempio:

```text
sha256:1e4c05b897a751332ce85c7e9449da2d93514ea2dea6dbb0e2753c9e949b2bfa
1e4c05b897a7
```

### Eliminare un'immagine

```bash
docker image rm hello-world
```

## Avviare nuovamente un container

Eseguendo una seconda volta `docker run`, viene creato un nuovo container:

```bash
docker run --name hello hello-world
```

Per riavviare il container esistente:

```bash
docker start hello
```

Non viene mostrato alcun output perché il container produce solo la propria uscita iniziale. Per collegare il terminale al container:

```bash
docker start -a hello
```

Per visualizzare i log di tutte le esecuzioni:

```bash
docker logs hello
```

## Esperimento con Ubuntu

Cerchiamo l'immagine Ubuntu su Docker Hub e controlliamo a cosa corrisponde il tag `latest`, ad esempio `26.04`.

Scarichiamo l'immagine:

```bash
docker pull ubuntu
```

Creiamo un container:

```bash
docker run --name ubuntu1 ubuntu
```

### Cosa succede?

Il container parte e poi si arresta.

### Perché?

Il problema è che l'immagine Ubuntu non definisce un processo che rimanga in esecuzione. Di default viene eseguito il comando configurato nell'immagine: `/bin/bash`.

Poiché il container è stato avviato senza terminale interattivo (`-it`), la shell Bash non ha nulla da fare e termina immediatamente.

Quando il processo principale (PID 1) del container termina, Docker considera concluso il lavoro del container e quindi lo arresta.

Per avviare Ubuntu in modo interattivo:

```bash
docker run -it --name ubuntu1 ubuntu bash
```

All'interno del container possiamo creare un file:

```bash
echo prova > prova.txt
```

Poi usiamo `exit` per uscire dalla shell.

Per riavviare il container in modo interattivo:

```bash
docker start -ai ubuntu1
```

Non è possibile digitare direttamente con `docker start -a` se il processo non legge da stdin: questo comando resta collegato allo standard output e allo standard error. Per aprire un terminale interattivo in un container già in esecuzione:

```bash
docker exec -it ubuntu1 bash
```

Se il container non è in esecuzione, il comando restituisce un errore simile al seguente:

```text
Error response from daemon: container 30b4f459... is not running
```

## Mantenere Ubuntu attivo

Per far partire il container in modo che rimanga disponibile per una connessione successiva:

```bash
docker run -d --name ubuntu1 ubuntu sleep infinity
```

Verifichiamo che sia attivo:

```bash
docker ps
```

Apriamo una shell interattiva:

```bash
docker exec -it ubuntu1 bash
```

Dall'interno del container:

```bash
cd /home/ubuntu
ls
ll
echo ciao > prova.txt
cat prova.txt
```

Uscendo dalla shell con `exit`, il container resta attivo:

```bash
docker ps
```

Output indicativo:

```text
CONTAINER ID   IMAGE    COMMAND            CREATED         STATUS         PORTS     NAMES
75a56e5638e2   ubuntu   "sleep infinity"   2 minutes ago   Up 2 minutes             ubuntu1
```

È possibile riaprire la shell e verificare il file creato:

```bash
docker exec -it ubuntu1 bash
ls /home/ubuntu/prova.txt
```

Risultato:

```text
/home/ubuntu/prova.txt
```

## Installazione di Apache

Installiamo i pacchetti necessari:

```bash
apt update
apt install -y apache2
```

Verifichiamo l'installazione:

```bash
apache2 -v
```

L'output dovrebbe essere simile a:

```text
Server version: Apache/2.4.66 (Ubuntu)
Server built:   2026-11-25T23:19:13
```

## Esposizione della porta

Non è stata configurata una porta. Inoltre, fermando e riavviando il container con `docker start`, non è possibile aggiungere nuove opzioni di pubblicazione delle porte. La pubblicazione delle porte si configura con `docker run -p`.

Ricordiamo che `docker run` crea un nuovo container: il nuovo container non contiene necessariamente le modifiche effettuate in altri container.

### Salvare il container come immagine

```bash
docker commit ubuntu1 ubuntu-apache
```

L'immagine sarà disponibile localmente:

```bash
docker images
```

Output indicativo:

```text
IMAGE                  ID             DISK USAGE   CONTENT SIZE   EXTRA
ubuntu-apache:latest   0aebd54eea14   341MB        94.8MB
```

Avviamo un nuovo container e pubblichiamo la porta del servizio:

```bash
docker run -d --name apache-test -p 8080:80 ubuntu-apache
```

oppure, su una porta host diversa:

```bash
docker run -d --name apache-test -p 1222:80 ubuntu-apache
```

Con un test di connessione verifichiamo che Apache sia in esecuzione:

```bash
curl http://localhost:1222
```

Inizialmente viene restituito un errore:

```text
curl: (52) Empty reply from server
```

Apache non è quindi ancora attivo.

Apriamo una shell nel container:

```bash
docker exec -it apache-test bash
```

```bash
systemctl status apache2
```

Output:

```text
bash: systemctl: command not found
```

In questo caso non stiamo usando una VM e quindi non c'è un vero boot. Nel container non viene eseguita una fase di avvio equivalente a quella di una macchina virtuale, perché il suo processo principale è già attivo.

Durante l'installazione, `apt` ha copiato gli eseguibili e i file di configurazione di Apache, ma non ha avviato il servizio come daemon.

### Avviare manualmente Apache

```bash
apachectl
```

Output indicativo:

```text
Usage: /usr/sbin/apachectl start|stop|restart|graceful|graceful-stop|configtest|status|fullstatus|help
       /usr/sbin/apachectl <apache2 args>
       /usr/sbin/apachectl -h
```

Avviamo Apache:

```bash
apachectl start
```

Potrebbe comparire il seguente avviso:

```text
AH00558: apache2: Could not reliably determine the server's fully qualified domain name, using 172.17.0.4. Set the 'ServerName' directive globally to suppress this message
```

Controlliamo i processi:

```bash
ps -fA
```

Output indicativo:

```text
UID        PID  PPID  C STIME TTY          TIME CMD
root         1     0  0 09:27 ?        00:00:00 sleep infinity
root         7     0  0 09:28 pts/0    00:00:00 /bin/sh
root        13     0  0 09:29 pts/1    00:00:00 bash
root        42     1  0 09:34 ?        00:00:00 /usr/sbin/apache2 -k start
www-data    43    42  0 09:34 ?        00:00:00 /usr/sbin/apache2 -k start
www-data    44    42  0 09:34 ?        00:00:00 /usr/sbin/apache2 -k start
root        99    13  0 09:34 pts/1    00:00:00 ps -fA
```

A questo punto la pagina risulta disponibile nel browser.

## Configurare Apache come processo principale

Il processo principale del container è `sleep infinity` e dovrebbe essere sostituito da quello di Apache. Idealmente si può usare:

```bash
apachectl -D FOREGROUND
```

Per creare correttamente l'immagine, però, dobbiamo ricostruirla da principio.

```bash
docker run -it --name ubuntu1 ubuntu bash
```

Dentro il container:

```bash
apt update && apt install -y apache2
```

Creiamo l'immagine:

```bash
docker commit ubuntu1 ubuntu-apache
```

Primo tentativo di avvio:

```bash
docker run -d --name apache-test -p 8080:80 ubuntu-apache apachectl start
```

Non funziona come previsto perché `apachectl start` non mantiene il processo come PID 1 in foreground.

La soluzione corretta è:

```bash
docker run -d --name apache-test -p 8080:80 ubuntu-apache apachectl -D FOREGROUND
```

## Impostare il comando predefinito

Il comando `apachectl -D FOREGROUND` è scomodo da ripetere a ogni avvio. È possibile configurarlo come `CMD` nell'immagine. Verifica con:

```bash
docker image inspect ubuntu-apache-foreground
```

```json
[
  {
    "Architecture": "amd64",
    "Config": {
      "Cmd": [
        "apachectl",
        "-D",
        "FOREGROUND"
      ]
    }
  }
]
```

Avvio del container:

```bash
docker run -d --name apache-test-fg -p 1223:80 ubuntu-apache-foreground
```

**Funziona.**

## Note apprese

- I container non sono macchine virtuali: il software viene installato in modo diverso.
- Le porte vengono pubblicate con `docker run -p`; `docker start` non permette di aggiungere il mapping delle porte.
- Un container è un processo: deve essere configurato un processo che rimanga attivo.
- `apachectl -D FOREGROUND` mantiene Apache in esecuzione come processo principale.

## Conclusioni

> `docker commit` è utile per capire come funzionano immagini e container, ma raramente è lo strumento giusto per costruire immagini destinate a essere riutilizzate.

Durante l'esercizio sono emersi i problemi principali:

- Apache è stato installato manualmente dentro un container.
- È stata creata una nuova immagine con `docker commit`.
- All'avvio del nuovo container Apache non partiva automaticamente.
- È stato necessario capire quale fosse il PID 1 e come viene avviato un container.

## Come creare le immagini

Creiamo un nuovo file `Dockerfile`.

Comandi usati in precedenza:

```bash
apt update
apt install -y apache2
apachectl -D FOREGROUND
```

Immagine di base: `ubuntu:latest` (corrispondente, in questo caso, a `ubuntu:26.04`).

```dockerfile
FROM ubuntu:26.04

# Questi comandi creano i layer dell'immagine
RUN apt update
RUN apt install -y apache2

# CMD definisce il processo principale del container
# (corrisponde al campo Cmd visto con docker image inspect)
CMD ["apachectl", "-D", "FOREGROUND"]
```

Per creare l'immagine da VS Code serve l'estensione Docker: clic destro sul `Dockerfile` > **Build Image** > assegnare un nome.

VS Code mostra il comando eseguito:

```bash
docker build --pull --rm -f Dockerfile -t ubuntu-apache:1 .
```

L'essenziale è:

```bash
docker build -t ubuntu-apache:1 .
```

Dopo l'avvio del container, la pagina di default di Apache è visibile.

### Modifica dei contenuti

Creiamo una nuova pagina:

- `index.html`
- `style.css`

Modifichiamo il `Dockerfile` aggiungendo le istruzioni `COPY`, poi eseguiamo una nuova build:

```bash
docker build -t ubuntu-apache:2 .
```

Test di esecuzione: OK.

Dopo ulteriori modifiche a `index.html` e `style.css`, eseguiamo una nuova build:

```bash
docker build -t ubuntu-apache:2 .
```

Durante la build si nota che Docker riusa il layer di installazione:

```text
=> CACHED [2/4] RUN apt-get update && apt-get install -y apache2
```

Questo riduce il tempo di build.

### Problema: file temporanei di APT

I file temporanei di `apt` restano in `/var/lib/apt/lists` (circa 44 MB) e andrebbero rimossi.

Nuova build:

```bash
docker build -t ubuntu-apache:3 .
```

Output indicativo:

```text
=> [3/6] RUN apt clean                                   0.2s
=> [4/6] RUN rm -rf /var/lib/apt/lists/
```

Osserviamo però che le dimensioni dell'immagine non cambiano.

#### Perché?

I layer sono immutabili: eliminare file in un layer successivo non rimuove i dati dai layer precedenti, li "maschera" soltanto.

> La pulizia deve essere eseguita nello stesso layer in cui i file vengono creati; altrimenti non si recupera spazio.

### Correzione nello stesso layer

Nuova build:

```bash
docker build -t ubuntu-apache:4 .
```

Confronto dimensioni:

```text
REPOSITORY      TAG   IMAGE ID       CREATED          SIZE
ubuntu-apache   4     b615fd7ccd15   14 seconds ago   271MB
ubuntu-apache   3     1a557d0e24ca   8 minutes ago    348MB
ubuntu-apache   2     3f83663c1f48   33 minutes ago   348MB
ubuntu-apache   1     c5d6f1e789eb   37 minutes ago   348MB
```

La nuova immagine è più piccola della precedente.


# 2026-12-09
analizzati i tag dell'immagine httpd trixie vs alpine

la classe ha modificato il Dockerfile in modo da usare la nuova immagine httpd

avviata con 
```shell
docker run -p 2026:80 apache:1
```
l'immagine creata copia i files nel posto sbagliato
/var/www/html invece di /usr/local/apache2/htdocs/

verifichiamo il contenuto dell'immagine
o del container
```shell
docker run -p 2026:80 apache:2
```
ora mostra il contenuto corretto


proviamo a cambiare il comando di COPY

```dockerfile
FROM httpd:latest

# Copia la pagina e il foglio di stile nella directory pubblica di Apache
COPY . /usr/local/apache2/htdocs/
```

ma possiamo farlo solo con un .dockerignore
in modo da istruire COPY su cosa NON copiare nell'immagine
```dockerignore
.dockerignore
Dockerfile
docs
.git
```

**Attenzione** la cartella .git è nascosta

l'immagine ci piace tanto... e vorremmo salvarla
dove?

in un registry!

- git registry
- docker hub
- uno privato nostro...
  - es: https://hub.labosamt.ch/

```shell
docker tag apache:4 hub.labosamt.ch/gepe/apache:4
```

```shell
docker images
REPOSITORY                        TAG           IMAGE ID       CREATED          SIZE
apache                            4             604f91b16c31   13 minutes ago   175MB
hub.labosamt.ch/gepe/apache       4             604f91b16c31   13 minutes ago   175MB
```
stessa immagine (id =) ma con tag diversi


pubblichiamo
```shell
docker push hub.labosamt.ch/gepe/apache:4
The push refers to repository [hub.labosamt.ch/gepe/apache]
91aa4554c5d3: Pushed 
f41d93a815c1: Pushed 
69e7c353db91: Pushed 
f21c76bd7e63: Pushed 
abc30d91099a: Pushed 
3f2db1fea1df: Pushed 
4f4fb700ef54: Pushed 
40748add9f4f: Pushed 
4: digest: sha256:604f91b16c31781e7e8c5d8491d898d202ff468d8d3103711d62d2549e416738 size: 856
```
possiamo verificare cancellando l'immagine da locale e scaricarla di nuovo con un 
```shell
docker pull hub.labosamt.ch/gepe/apache:4
```

## registry custom locale

creo un container registry
```shell
docker run -d -p 5000:5000 --restart always --name registry registry:3
```
senza gui, solo API

tag immagine per usarlo e push
```shell
docker tag apache:4 localhost:5000/apache:4
docker push localhost:5000/apache:4
```
controllo
cancello l'immagine locale 
```shell
docker image rm localhost:5000/apache:4       
```
e download
```shell
docker pull localhost:5000/apache:4

4: Pulling from apache
Digest: sha256:c0cd9ba2874982432b9891bc7baa418bc052f3b61704bf56b2ce8335953c790f
Status: Downloaded newer image for localhost:5000/apache:4
localhost:5000/apache:4
```

il log del registry, sebbene lungo e difficile da leggere, ci mostra le nostre attività di push e pull
```shell
docker log registry
```


dove sono salvati i layer delle immagini?
esplorando il container sono in 
`/var/lib/registry/docker/registry/v2`

infatti vediamo 
`/var/lib/registry/docker/registry/v2/repositories/apache/_manifests/tags/4`

ora facciamo una cosa curiosa... cancelliamo il container
```shell
docker stop registry
docker rm registry
```
verifica
```shell
docker ps -a
```
non ce lo mostra

ne creiamo uno nuovo
```shell
docker run -d -p 5000:5000 --restart always --name registry registry:3
```

i dati sono spariti....
ma dove erano salvati prima?


dove sono salvati i dati dei container? come mai vengono cancellati se elimino il container?

su Windows in C:\ProgramData\docker (o dentro WSL2 se usi Docker Desktop), mentre i file scritti direttamente dentro il filesystem del container restano effimeri e si perdono se il container viene rimosso.

Filesystem scrivibile del container (effimero): tutto ciò che il container crea o modifica durante l'esecuzione (file temporanei, log, cache, modifiche non montate) finisce in uno strato dedicato gestito dal runtime sull'host

Volumi e bind mount (persistenti): se configuri un volume Docker o colleghi una cartella dell'host, quei dati non stanno dentro il container ma su disco fuori dal suo ciclo di vita


I dati persistenti dei container Docker si trovano principalmente in volumi o bind mount, evitando la perdita di informazioni durante l'eliminazione del container. ⁠

Percorsi predefiniti per i dati persistenti:
- Volumi gestiti: Su Linux sono archiviati in /var/lib/docker/volumes/
                  Su Windows (con WSL2) si trovano nel filesystem WSL
                  Su macOS sono nella directory ~/Library/Containers/com.docker.docker/Data/vms/0/data/. ⁠
- Bind Mount: I dati risiedono nella directory specifica dell'host mappata esplicitamente durante l'avvio del container (es: ⁠/home/utente/app:/dati).



Su Linux, i dati gestiti direttamente dal motore Docker si trovano di solito sotto /var/lib/docker, mentre i dati persistenti dipendono da come li salvi (volumi, bind mount o livello scrivibile del container).

Dove finiscono i dati in base al tipo

• Volumi gestiti da Docker (docker volume): Su Linux vengono salvati sull'host in /var/lib/docker/volumes/<nome_volume>/_data. Restano anche se elimini il container.
• Bind mount: Li scegli tu. Una cartella del tuo computer o server viene montata direttamente dentro il container (ad esempio /home/utente/dati:/app/dati).
• Livello scrivibile del container: Se scrivi file dentro il container senza volumi o bind mount, restano nel filesystem del container (su Linux in /var/lib/docker/overlay2/...) e vengono persi quando rimuovi il container.

Se usi Windows o macOS (Docker Desktop)

Il motore Docker gira dentro una macchina virtuale Linux (o WSL2 su Windows), quindi /var/lib/docker sta dentro quel filesystem virtuale e non è un percorso diretto di Windows o macOS. Su Windows, per i container nativi Windows, i livelli si trovano in C:\ProgramData\docker


La posizione predefinita dei dati dei container Docker dipende dal sistema operativo in uso:
• Linux: /var/lib/docker/ (nello specifico, i dati persistenti sono in volumes/ e i file temporanei dei container in overlay2/).
• macOS (Docker Desktop): ~/Library/Containers/com.docker.docker/Data/vms/0/data/Docker.raw (racchiusi in un'unica immagine disco virtuale).
• Windows (WSL 2): %LOCALAPPDATA%\Docker\wsl\data\ext4.vhdx (accessibile da Esplora File digitando \\wsl$\docker-desktop-data\data\docker\).












Ecco dove vengono salvati nei casi più comuni:

Container Linux su Docker Desktop (WSL2): i dati, comprese immagini, layer dei container e volumi, risiedono all'interno di un disco virtuale gestito da WSL2. Generalmente si trova in C:\Users\<Utente>\AppData\Local\Docker\wsl\, all'interno di un file .vhdx. Il percorso effettivo può essere verificato da Docker Desktop, in Settings > Resources > Advanced > Disk image location.

Container Linux su Docker Desktop (Hyper-V): i dati vengono conservati in un disco virtuale .vhdx, generalmente nella directory C:\ProgramData\DockerDesktop\vm-data\, anche se il percorso può variare in base alla versione e alla configurazione di Docker Desktop.

Container nativi Windows: i dati gestiti da Docker Engine vengono normalmente archiviati in C:\ProgramData\docker, con directory dedicate a immagini, container, layer e volumi, salvo modifiche alla configurazione data-root.

Bind mount (cartelle del PC): quando viene collegata una cartella Windows al container, ad esempio C:\DockerData\progetto:/app/data, i file vengono salvati direttamente nella cartella Windows specificata e rimangono disponibili anche dopo l'eliminazione del container.

Volumi Docker: i dati vengono salvati al di fuori del filesystem del container. Con WSL2 risiedono nel disco virtuale Docker, generalmente sotto /var/lib/docker/volumes/; con Docker Engine nativo Windows si trovano normalmente sotto C:\ProgramData\docker\volumes\.

Filesystem interno del container (dati effimeri): tutti i file creati o modificati direttamente nel filesystem del container, senza utilizzare volumi o bind mount, vengono conservati nel suo layer scrivibile. Quando il container viene eliminato, questo layer viene rimosso e i dati vengono persi.

Per verificare dove Docker sta effettivamente salvando i dati, puoi utilizzare questi comandi PowerShell:

### Percorso principale dei dati Docker
docker info --format "{{.DockerRootDir}}"

### Elenco dei volumi
docker volume ls

### Dettagli di un volume specifico
docker volume inspect NOME_VOLUME

### Configurazione e mount di un container
docker inspect NOME_CONTAINER

Importante: eliminare un container non significa necessariamente eliminare i volumi associati. Tuttavia, i dati presenti esclusivamente nel filesystem interno del container vengono eliminati insieme a esso. Per evitare perdite future, è consigliabile utilizzare volumi Docker o bind mount per tutti i dati che devono essere conservati.


Su Windows, i dati di un container Docker non stanno quasi mai in una cartella "normale" e visibile subito, ma dipendono da come lo hai avviato e dal motore usato (WSL2, Hyper-V o container nativi Windows).
Ecco dove finiscono nei casi più comuni:
• Container Linux su Docker Desktop (WSL2): I dati (volumi, layer del container e immagini) risiedono dentro un disco virtuale gestito da WSL2, spesso accessibile tramite \\wsl$ o nei file del disco in C:\Users\<Utente>\AppData\Local\Docker\wsl (puoi controllare il percorso del disco nelle impostazioni di Docker Desktop su Resources > Advanced > Disk image location). Su r/docker, una discussione ha evidenziato che i dati sono in genere ospitati nel file system WSL e si possono ispezionare con comandi come docker volume ls e docker inspect.
• Container Linux su Docker Desktop (Hyper-V): Se usi il backend Hyper-V, i dati sono contenuti in un file disco virtuale .vhdx, tipicamente in C:\ProgramData\DockerDesktop\vm-data\DockerDesktop.vhdx (più utenti su Docker Desktop hanno confermato questo percorso).
• Container nativi Windows: I livelli e i dati gestiti dal motore Docker su Windows si trovano in C:\ProgramData\docker (con cartelle come image, windowsfilter e containers), a meno che tu non abbia cambiato docker-root.
• Bind mount (cartelle del tuo PC): Se hai montato una cartella locale (ad esempio C:\progetti\dati), i file salvati lì sono direttamente in quel percorso su Windows.
• Dati interni al container senza volume: Se scrivi dentro il filesystem del container senza volumi né bind mount, i dati restano nel layer scrivibile del container e vanno persi quando il container viene rimosso.
Per verificare esattamente dove punta un volume o una cartella collegata a un container specifico, puoi eseguire docker inspect <nome_o_id_container> e guardare la sezione






---

i file scritti direttamente dentro il filesystem del container restano effimeri e si perdono se il container viene rimosso.

Filesystem scrivibile del container (effimero): tutto ciò che il container crea o modifica durante l'esecuzione (file temporanei, log, cache, modifiche non montate) finisce in uno strato dedicato gestito dal runtime sull'host

Volumi e bind mount (persistenti): se configuri un volume Docker o colleghi una cartella dell'host, quei dati non stanno dentro il container ma su disco fuori dal suo ciclo di vita

Percorsi predefiniti per i dati persistenti:
- Volumi gestiti: Su Linux sono archiviati in /var/lib/docker/volumes/
                  Su Windows (con WSL2) si trovano nel filesystem WSL: %LOCALAPPDATA%\Docker\wsl\data\ext4.vhdx (accessibile da Esplora File digitando \\wsl$\docker-desktop-data\data\docker\).
                  Su macOS sono nella directory ~/Library/Containers/com.docker.docker/Data/vms/0/data/. ⁠
- Bind Mount: I dati risiedono nella directory specifica dell'host mappata esplicitamente durante l'avvio del container (es: ⁠/home/utente/app:/dati).

Dove finiscono i dati in base al tipo

• Volumi gestiti da Docker (docker volume): Su Linux vengono salvati sull'host in /var/lib/docker/volumes/<nome_volume>/_data. Restano anche se elimini il container.
• Bind mount: Li scegli tu. Una cartella del tuo computer o server viene montata direttamente dentro il container (ad esempio /home/utente/dati:/app/dati).
• Livello scrivibile del container: Se scrivi file dentro il container senza volumi o bind mount, restano nel filesystem del container (su Linux in /var/lib/docker/overlay2/...) e vengono persi quando rimuovi il container.


# Elenco dei volumi
docker volume ls

# Dettagli di un volume specifico
docker volume inspect NOME_VOLUME

# Configurazione e mount di un container
docker inspect NOME_CONTAINER

Importante: eliminare un container non significa necessariamente eliminare i volumi associati. Tuttavia, i dati presenti esclusivamente nel filesystem interno del container vengono eliminati insieme a esso. Per evitare perdite future, è consigliabile utilizzare volumi Docker o bind mount per tutti i dati che devono essere conservati.

> esistono almeno 2 modi per salvare i dati dei container
> uno effimero e uno persistente

## effimero
tutto ciò che il container crea o modifica durante l'esecuzione (file temporanei, log, cache, modifiche non montate) finisce in uno strato (layer) dedicato gestito dal runtime sull'host
questo layer viene eliminato quando il container viene rimosso

nome di questo layer:
- container layer
- top layer
- writable layer
- layer temporaneo
- layer effimero
- scratch layer

## persistente
per mantenere i dati si usano **volumi** o **bind mounts**

il docker registry è un birbantone perchè ha creato un volume senza farcelo sapere
come lo controlliamo?
il modo faciele è docker desktop > volumi

nell'immagine troviamo un'istruzione VOLUME /var/lib/registry

docker inspect registry

mostra 
```json
	"Mounts": [
		{
			"Type": "volume",
			"Name": "0fc43e6f08b8923072d347d0906b9d2d0bd832e7242228c1238f5e36647a3d3a",
			"Source": "/var/lib/docker/volumes/0fc43e6f08b8923072d347d0906b9d2d0bd832e7242228c1238f5e36647a3d3a/_data",
			"Destination": "/var/lib/registry",
			"Driver": "local",
			"Mode": "",
			"RW": true,
			"Propagation": ""
		}
	],
```

qui vedo il nome del volume, dove è salvato sul mio filesystem (source) e il mountpoint dentro il container (destination)


---
## Giochiamo con i volumi

https://hub.docker.com/r/alexta69/metube


comando di quickstart
```shell
docker run -d -p 8081:8081 -v /path/to/downloads:/downloads ghcr.io/alexta69/metube
```

analiziamolo
- -d backgroun
- -p 8081:8081; le porte
- -v /path/to/downloads:/downloads; parametro nuovo

`/path/to/downloads` percorso assoluto, da specificare in modo corretto con una cartella reale
`/downloads` percorso dentro il container, da non cambiare, dove l'applicativo salva "internamente" i dati


esploriamo il percorso di wsl


in shell > wsl
cd /mnt/host/c/DatiAllievo
mkdir downloads_metube

la cartella esiste davvero in C:\DatiAllievo\downloads_metube

cambiamo il comando di docker r

il docker registry è un birbantone perchè ha creato un volume senza farcelo sapere
come lo controlliamo?
il modo faciele è docker desktop > volumi

nell'immagine troviamo un'istruzione VOLUME /var/lib/registry

docker inspect registry

mostra 
```json
	"Mounts": [
		{
			"Type": "volume",
			"Name": "0fc43e6f08b8923072d347d0906b9d2d0bd832e7242228c1238f5e36647a3d3a",
			"Source": "/var/lib/docker/volumes/0fc43e6f08b8923072d347d0906b9d2d0bd832e7242228c1238f5e36647a3d3a/_data",
			"Destination": "/var/lib/registry",
			"Driver": "local",
			"Mode": "",
			"RW": true,
			"Propagation": ""
		}
	],
```

qui vedo il nome del volume, dove è salvato sul mio filesystem (source) e il mountpoint dentro il container (destination)


---
## Giochiamo con i volumi

https://hub.docker.com/r/alexta69/metube


comando di quickstart
```shell
docker run -d -p 8081:8081 -v /path/to/downloads:/downloads ghcr.io/alexta69/metube
```

analiziamolo
- -d backgroun
- -p 8081:8081; le porte
- -v /path/to/downloads:/downloads; parametro nuovo

`/path/to/downloads` percorso assoluto, da specificare in modo corretto con una cartella reale
`/downloads` percorso dentro il container, da non cambiare, dove l'applicativo salva "internamente" i dati


esploriamo il percorso di wsl


in shell > wsl
cd /mnt/host/c/DatiAllievo
mkdir downloads_metube

la cartella esiste davvero in C:\DatiAllievo\downloads_metube

cambiamo il comando di docker run con il path corretto

```shell
docker run -d -p 8081:8081 -v /mnt/host/c/DatiAllievo/downloads_metube:/downloads ghcr.io/alexta69/metube
```


quali altri container beneficiano di persistenza?

- db
- cartelle di upload di un sito


---
facciamo crescere il nostro sito
vogliamo qualcosa con php e un db

cosa serve
- un container basato su immagine con apche e php
- un container con un db (mysql, mariadb, postresql,...)

immagine per php
https://hub.docker.com/_/php/

dall doc impariamo due cose
la build immagine
FROM php:7.2-apache
COPY src/ /var/www/html/

permette di creare un'immagine immutabile con il nostri dati

mentre un volume bind mount
$ docker run -d -p 80:80 --name my-apache-php-app -v "$PWD":/var/www/html php:7.2-apache

ci consente di avre un server che pubblica in tempo reale le modifiche al codice

```shell
docker run -d -p 8100:80 --name my-apache-php-app -v .:/var/www/html php:7.2-apache
```



SITUAZIONE:
Ora ci serve il db
quindi controlliamo sul registry docker quali immagini ci sono a disposizione e come farle partire (comandi, parametri, persistenza)

Comando funzionante:
```bash
docker run --name some-mariadb -v /my/own/datadir:/var/lib/mysql:Z -e MARIADB_ROOT_PASSWORD=my-secret-pw -d mariadb:latest   
```
`:Z` normalmente ignorato da sistemi Ubuntu, Debian, mac e Windows. serve per cambiare la host director per sistemi SELinux


### Creare il container MySQL

Copia tutto questo comando su una sola riga:
```bash
docker run -d --name mysql-db -p 127.0.0.1:3306:3306 -e MYSQL_ROOT_PASSWORD=root123 -e MYSQL_DATABASE=i4ac -v mysql-data:/var/lib/mysql mysql:8.4
```

#### Significato dei parametri

| Parametro | Significato |
|-----------|-------------|
| `-d` | Avvia il container in background |
| `--name mysql-db` | Nome del container |
| `-p 127.0.0.1:3306:3306` | Espone MySQL localmente sulla porta 3306 |
| `-e MYSQL_ROOT_PASSWORD=root123` | Imposta la password |
| `-e MYSQL_DATABASE=i4ac` | Crea automaticamente il database |
| `-v mysql-data:/var/lib/mysql` | Configura la persistenza |
| `mysql:8.4` | Immagine utilizzatay per sis |


```bash
docker exec -it mysql-db mysql -u root -p
```

Quando ti chiede la password, inserisci:
```
root123
```


```shell
docker run --name miodb-mysql -v mysql-data:/var/lib/mysql -e MYSQL_ROOT_PASSWORD=pass123 -e MYSQL_DATABASE=labo -e MYSQL_USER=user -e MYSQL_PASSWORD=pass -d -p 3306:3306  mysql:latest
```

eseguito
connessi tramite workbench
creata tabella di test


testiamo la persistenza dei dati
supponiamo che è uscita una nuova versione di mysql
come procediamo?

- si elimina il container vecchio
```shell
docker stop miodb-mysql
docker rm miodb-mysql

o
docker rm -f miodb-mysql
```
 
- ev si elimina l'immagine vecchia
```shell
docker image rm mysql:latest
```
- si scarica quella nuova
```shell
docker pull mysql:latest
``` 

- piccolo controllo che il volume mysql-data esiste ancora
```shell
docker volume ls
DRIVER    VOLUME NAME
local     mysql-data
```
- si fa partier eun nuovo container con gli stessi parametri
```shell
docker run --name miodb-mysql -v mysql-data:/var/lib/mysql -e MYSQL_ROOT_PASSWORD=pass123 -e MYSQL_DATABASE=labo -e MYSQL_USER=user -e MYSQL_PASSWORD=pass -d -p 3306:3306  mysql:latest
```

notiamo che lo start è piÙ veloce e il log non mostra di aver creato il db
```shell
r has access to 24 logical CPUs.
2026-12-09T11:17:41.770641Z 0 [System] [MY-015603] [Server] MySQL Server has access to 16608931840 bytes of physical memory.
2026-12-09T11:17:41.776596Z 1 [System] [MY-013576] [InnoDB] InnoDB initialization has started.
2026-12-09T11:17:41.905888Z 1 [System] [MY-013577] [InnoDB] InnoDB initialization has ended.
2026-12-09T11:17:42.068658Z 0 [Warning] [MY-010068] [Server] CA certificate ca.pem is self signed.
2026-12-09T11:17:42.068689Z 0 [System] [MY-013602] [Server] Channel mysql_main configured to support TLS. Encrypted connections are now supported for this channel.
2026-12-09T11:17:42.068694Z 0 [Warning] [MY-015696] [Server] TLS channel 'mysql_main' is not configured to require post-quantum key exchange algorithms; future TLS sessions may use a non-post-quantum key exchange algorithm because force_pqc is disabled
2026-12-09T11:17:42.070570Z 0 [Warning] [MY-011810] [Server] Insecure configuration for --pid-file: Location '/var/run/mysqld' in the path is accessible to all OS users. Consider choosing a different directory.
2026-12-09T11:17:42.087476Z 0 [Warning] [MY-015696] [Server] Plugin mysqlx reported: 'TLS channel 'mysqlx' is not configured to require post-quantum key exchange algorithms; future TLS sessions may use a non-post-quantum key exchange algorithm because force_pqc is disabled'
2026-12-09T11:17:42.087618Z 0 [System] [MY-011323] [Server] X Plugin ready for connections. Bind-address: '::' port: 33060, socket: /var/run/mysqld/mysqlx.sock
2026-12-09T11:17:42.087646Z 0 [System] [MY-010931] [Server] /usr/sbin/mysqld: ready for connections. Version: '26.10.0'  socket: '/var/run/mysqld/mysqld.sock'  port: 3306  MySQL Community Server - GPL.
```

se ci colleghiamo notiamo che i dati sono ancora presenti


# 2026-12-16
le cose da fare oggi sono ancora
- immagine php
- file php che si collega al db
- test di connesione, ev insert di qualche dato

Immagine: https://hub.docker.com/_/php



FROM php:8.2-apache
i primi test sarebbe interessante farli tramite bind mount, in modo da non dover creare per forza un'immagine

```shell
docker run -d -p 80:80 --name my-apache-php-app -v "$PWD":/var/www/html php:8.2-apache
```


per utenti windows
```shell
docker run -d -p 80:80 --name my-apache-php-app -v .:/var/www/html php:8.2-apache
```

funziona ma manca la libreria mysqli
va installata con docker-php-ext-install durante il build dell'immagine

o come comando in docker run


```dockerfile
FROM php:8.2-apache

RUN docker-php-ext-install mysqli
```
build
```shell
docker build -t miophp:1 .
docker run -d -p 8080:80  -v .:/var/www/html miophp:1
```

problema, localhost non è quello che ci aspettiamo

usiamo $servername = "host.docker.internal";
perchè "localhost" significa host del container php, non il nostro pc

---
come lavorare con + container in modo professionale

Introdociamo Docker Compose


comando utile, fa partire tutto lo stack
```shell
docker compose up -d
```
esegue solo uno dei servizi definiti nello stack
```shell
docker compose up [servicename] -d
```
ferma tutto lo stack
```shell
docker compose stop
```

elimina i container dello stack
```shell
docker compose rm
```


creiamo uno stack
ci permette di lavorare con db e php con modifiche in tempo reale, utile per sviluppare
```yaml
name: stack-php-db
services:
  db:
    image: 'mysql:latest'
    ports:
      - '3306:3306'
    environment:
      - MYSQL_PASSWORD=pass
      - MYSQL_USER=user
      - MYSQL_DATABASE=labo
      - MYSQL_ROOT_PASSWORD=pass
    volumes:
      - 'mysql-data:/var/lib/mysql'
    container_name: miodb-mysql

  wweb:
    image: miophp:1 #usiamo l'immagine già costruita
    ports:
      - 8081:80
    volumes:
      - .:/var/www/html
    

volumes:
  mysql-data: # volume creato in precedenza trami il comando docker volume create mysql-data
    external: true
```

nota: il container web si chiama
 ✔ Container stack-php-db-wweb-1  Started   
 combinazione del nome dello stack + nome del servizio


 come migliorare -> far eseguie la build da docker in automatico

passiamo ad usare le varaibili d'ambiente anche per php
```yaml
name: stack-php-db
services:
  db:
    image: 'mysql:latest'
    ports:
      - '3306:3306'
    environment:
      - MYSQL_PASSWORD=pass
      - MYSQL_USER=user
      - MYSQL_DATABASE=labo
      - MYSQL_ROOT_PASSWORD=pass
    volumes:
      - 'mysql-data:/var/lib/mysql'
    container_name: miodb-mysql

  wweb:
    build: .  # usa il Dockerfile nella cartella attuale per fare la build
    # image: miophp:1 # crea l'immagine usando l'istruzione build e da questo nome (non obbligatorio)
    ports:
      - 8081:80
    environment:
      - DB_HOST=host.docker.internal
      - DB_USER=user
      - DB_PASS=pass
      - DB_NAME=labo
    volumes:
      - .:/var/www/html
    

volumes:
  mysql-data: # volume creato in precedenza trami il comando docker volume create mysql-data
    external: true
```


volendo si possono salvare le variabili in un file .env
così da non dover ripetere i valori dentro il compose
cambia un'po la sintassi e si usa ${VAR}

```shell
docker compose --env-file .stack-env up -d
```

```conf
STACK_DB_PASS=pass
STACK_DB_USER=user
STACK_DB_NAME=labo
STACK_DB_HOST=host.docker.internal
```
```yaml
name: stack-php-db
services:
  db:
    image: 'mysql:latest'
    ports:
      - '3306:3306'
    environment:
      - MYSQL_PASSWORD=${STACK_DB_PASS}
      - MYSQL_USER=${STACK_DB_USER}
      - MYSQL_DATABASE=${STACK_DB_NAME}
      - MYSQL_ROOT_PASSWORD=pass
    volumes:
      - 'mysql-data:/var/lib/mysql'
    container_name: miodb-mysql

  wweb:
    build: .  # usa il Dockerfile nella cartella attuale per fare la build
    # image: miophp:1 # crea l'immagine usando l'istruzione build e da questo nome (non obbligatorio)
    ports:
      - 8081:80
    environment:
      - DB_HOST=${STACK_DB_HOST}
      - DB_USER=${STACK_DB_USER}
      - DB_PASS=${STACK_DB_PASS}
      - DB_NAME=${STACK_DB_NAME}
    volumes:
      - .:/var/www/html
    

volumes:
  mysql-data: # volume creato in precedenza trami il comando docker volume create mysql-data
    external: true
```


impariamo che per ogni stack docker crea una rete dedicata
nella rete gli ip dei container si risolvono con il nome del servizio, es "db"
impariamo anche che le porte dei servizi sono già disponibili per la connessione, e che il port mapping, es: 3306:3306 serve a noi per collegarci al db, ma per il servizio web non sono necessari


extra
con
```shell
docker networks ls
```
vediamo il nome della rete creato da compose, che si chiama
`[nomestack]_default`

siccome non siamo mai contenti vogliamo cambiare il nome della rete

aggiungiamo 
```yaml
networks:
  net:
```
a livello di stack ma anche per ogni servizio




### compito
Come mi collego al db, dal pc, senza modificare lo stack?

**suggerimento 1**: usare un'immagine che permette di vedere il contenuto di un db... magari con interfaccia web

**suggerimento 2**: trovare un modo per collegarsi alla rete di uno stack in modo da approfittare del fatto che le porte dentro uno stack sono già "esposte"

**suggerimento 3**: usare un docker compose oppure controllare se per `docker run` esiste un parametro "network" o simile, utilizzabile per collegare il container ad una rete specifica



soluzione
```shell
docker run --network name -P adminer
```
in questo modo si collega il container alla rete voluta


## Portainer
come gestire docker via web, con i suoi vantaggi e svantaggi

guida: https://docs.portainer.io/start/install-ce/server/docker/wsl

```shell
docker volume create portainer_data
docker run -d -p 8000:8000 -p 9443:9443 --name portainer --restart=always -v /var/run/docker.sock:/var/run/docker.sock -v portainer_data:/data portainer/portainer-ce:lts
```
usare `docker logs portainer` per ottenere la chiave di onboarding

se la pw è stata persa usare il container di reset, istruzioni su https://docs.portainer.io/advanced/reset-admin


cosa notiamo di importante
- restart policy "always" interessante ma non così emozionante
- bind `/var/run/docker.sock`... cos'è?

Domanda che ci facciamo

> Come fa Portainer che è un container a gestire Docker?


### docker.sock

il file `/var/run/docker.sock` è ....


## 2026-12-13

Visti i concetti di
- microservizi
- CI/CD

prepariamo il nostro compose per il deploy tramite Portainer


va tutto bene tramite la porta, che rendiamo dinamica tramite assegnazione da variabile d'ambiente
```yaml
name: stack-php-db
services:
  db:
    image: 'mysql:latest'
    environment:
      - MYSQL_PASSWORD=${STACK_DB_PASS}
      - MYSQL_USER=${STACK_DB_USER}
      - MYSQL_DATABASE=${STACK_DB_NAME}
      - MYSQL_ROOT_PASSWORD=pass
    volumes:
      - 'mysql-data:/var/lib/mysql'
    container_name: miodb-mysql
    networks:
      - net

  wweb:
    build: .  # usa il Dockerfile nella cartella attuale per fare la build
    # image: miophp:1 # crea l'immagine usando l'istruzione build e da questo nome (non obbligatorio)
    ports:
      - ${PORT}:80
    environment:
      - DB_HOST=${STACK_DB_HOST}
      - DB_USER=${STACK_DB_USER}
      - DB_PASS=${STACK_DB_PASS}
      - DB_NAME=${STACK_DB_NAME}
    volumes:
      - .:/var/www/html
    networks:
      - net
    

networks:
  net:

volumes:
  mysql-data: # volume creato in precedenza trami il comando docker volume create mysql-data
    external: true
```

e aggiorniamo il file php per indicare la versione
facciamo il deploy da portainer dopo aver creato
- source che punta al repo
- stack basato su repo, con variabili d'ambiente
i due container partono
ma quando apro la pagina web ottengo

```
Forbidden
You don't have permission to access this resource.

Apache/2.4.71 (Debian) Server at localhost Port 9000
```


Perchè?

```yaml
  wweb:
    build: .  # usa il Dockerfile nella cartella attuale per fare la build
    # image: miophp:1 # crea l'immagine usando l'istruzione build e da questo nome (non obbligatorio)
    ports:
      - ${PORT}:80
    environment:
      - DB_HOST=${STACK_DB_HOST}
      - DB_USER=${STACK_DB_USER}
      - DB_PASS=${STACK_DB_PASS}
      - DB_NAME=${STACK_DB_NAME}
    volumes:
      - .:/var/www/html
    networks:
```

l'immagine del servizio web si aspetta i files montati tramite il bind `.:/var/www/html` ma non sappiamo dove si trova `.`

Questo va bene quando sviluppiamo per vedere in tempo reale le modifiche, ma per il deploy non va bene

dobbiamo modificare sia lo stack che il Dockerfile

togliamo il volume
```yaml
  wweb:
    build: .  # usa il Dockerfile nella cartella attuale per fare la build
    # image: miophp:1 # crea l'immagine usando l'istruzione build e da questo nome (non obbligatorio)
    ports:
      - ${PORT}:80
    environment:
      - DB_HOST=${STACK_DB_HOST}
      - DB_USER=${STACK_DB_USER}
      - DB_PASS=${STACK_DB_PASS}
      - DB_NAME=${STACK_DB_NAME}
    networks:
```

e facciamo la copia dei files nel Dockerfile
```docker

Password porteiner: Password&1**

