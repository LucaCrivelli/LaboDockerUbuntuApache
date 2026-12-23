## Eseguire il primo container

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
sha256:
1e4c05b897a751332ce85c7e9449da2d93514ea2dea6dbb0e2753c9e949b2bfa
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
docker run --name ubuntu-ct-1 ubuntu
```

### Cosa succede?

Il container parte e poi si arresta.

### Perché?

Il problema è che l'immagine Ubuntu non definisce un processo che rimanga in esecuzione. Di default viene eseguito il comando configurato nell'immagine: `/bin/bash`.

Poiché il container è stato avviato senza terminale interattivo (`-it`), la shell Bash non ha nulla da fare e termina immediatamente.

Quando il processo principale (PID 1) del container termina, Docker considera concluso il lavoro del container e quindi lo arresta.

Per avviare Ubuntu in modo interattivo:

```bash
docker run -it --name ubuntu-ct-1 ubuntu bash
```

All'interno del container possiamo creare un file:

```bash
echo prova > prova.txt
```

Poi usiamo `exit` per uscire dalla shell.

Per riavviare il container in modo interattivo:

```bash
docker start -a ubuntu-ct-1
```

Non è possibile digitare direttamente con `docker start -a`, perché questo comando resta collegato soltanto allo standard output e allo standard error. Per aprire un terminale interattivo in un container già in esecuzione:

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
docker run -d --name ubuntu-ct-1 ubuntu sleep infinity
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
CONTAINER ID   IMAGE                           COMMAND            CREATED         STATUS             PORTS     NAMES
75a56e5638e2   ubuntu                          "sleep infinity"   2 minutes ago   Up 2 minutes               ubuntu1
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
apt install apache2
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

Ricordiamo che `docker run` crea un nuovo container: il nuovo container non contiene necessariamente modifiche effettuate in altri container.

### Salvare il container come immagine

```bash
docker commit ubuntu-ct-1 ubuntu-apache
```

L'immagine sarà disponibile localmente:

```bash
docker images
```

Output indicativo:

```text
IMAGE                             ID             DISK USAGE   CONTENT SIZE   EXTRA
ubuntu-apache:latest              0aebd54eea14        341MB         94.8MB
```

Avviamo un nuovo container e pubblichiamo la porta del servizio:

```bash
docker run -d --name apache-test -p 8080:80 ubuntu-apache
```

oppure:

```bash
docker run -d --name apache-test -p 1222:80 ubuntu-apache
```

Con un test di connessione verifico che Apache sia in esecuzione:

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

In questa occasione non usiamo una VM e quindi non c'è un vero boot. Nel container non viene eseguita una fase di avvio equivalente a quella di una macchina virtuale perché il suo processo principale è già attivo.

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

Per creare correttamente l'immagine, però, dobbiamo ricrearla da principio.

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

Il primo tentativo di avvio:

```bash
docker run -d --name apache-test -p 8080:80 ubuntu-apache apachectl start
```

Non funziona come previsto perché `apachectl start` non mantiene il processo come PID 1 in foreground.

La soluzione corretta è:

```bash
docker run -d --name apache-test -p 8080:80 ubuntu-apache apachectl -D FOREGROUND
```

## Impostare il comando predefinito

Il comando `apachectl -D FOREGROUND` è scomodo da ripetere ad ogni avvio. È possibile configurarlo come `CMD` nell'immagine tramite il seguente comando:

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

```text
         \o/
          |
         / \
```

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


## Come creare le immagni

nuovo file
Dockerfile

comandi usati prima 



apt update
apt install -y apache2
apachectl -D FOREGROUND  

immagine di base ubuntu:latest
che in effetti era ubuntu:26.04


```dockerfile
FROM ubuntu:26.04
# questi creano l'immagine
RUN apt update
RUN apt install -y apache2


#il cmd server a far partire il comando principale del container
#era nel CMD del json (inspect) della vecchia immagine
CMD apachectl -D FOREGROUND  

```
per creare l'immagine da VSCode server l'estensione
poi click destro sul Dockerfile > build image > dare un nome

vscode è gentile e ci mostra il comando
docker.EXE' build --pull --rm -f 'Dockerfile' -t 'ubuntu-apache:1' '.' 

ma non ci server tutto il comando, l'essenzale è questo

docker build -t ubuntu-apache:1 .

parte e vedo la pagina di apache default

modifiche, creo una pagina nuova
index.html
style.css

modifica dle dockerfile con istruzioni copy

nuova build come ubuntu-apache:1
test run, ok

modifica pagina html e css
build come ubuntu-apache:2

noto che la build salta apt install

con messaggio
 => CACHED [2/4] RUN apt-get update && apt-get install -y apache2 

 riduce il tempo di build



 probelma
 file temp di apt install
 presenti 44 MB in /var/lib/apt/lists

 che andrebbero tolti

 nuova build v3
 docker build -f ubuntu-apache:3 .
 

  => [3/6] RUN apt clean                                                                                                                                                             0.2s
 => [4/6] RUN rm -rf /var/lib/apt/lists/              


 osserviamo che le dimensioni immagine non cambiano

 come mai?

 -> layer immutabili
 eliminare con un nuovo layer non toglie i dati ma li "maschera"

 > eliminare deve essere fatto nello stesso layer di quando si aggiungono, altrimeni non si guadagna spazio

 test
 nuova build