<!-- 
 TODO provare a stampare qualcosa di "phposo" per controllare se php fuziona davvero, magari php info?
TODO creare una  connessione php al DB usando i dati di connessione del container mysql
docker run --name miodb-mysql -v mysql-data:/var/lib/mysql -e MYSQL_ROOT_PASSWORD=pass -e MYSQL_DATABASE=labo -e MYSQL_USER=user -e MYSQL_PASSWORD=pass -d -p 3306:3306  mysql:latest

docker build -t miophp:1 .
docker run -d -p 8080:80  -v .:/var/www/html miophp:1

usiamo $servername = "host.docker.internal";
perchè "localhost" significa host del container php, non il nostro pc
-->
<p>test di connessione con variabili d'ambiente</p>
<?php
$servername = getenv("DB_HOST") ?:"host.docker.internal";
$username = getenv("DB_USER") ?: "user";
$password = getenv("DB_PASS") ?: "pass";
$dbname = getenv('DB_NAME') ?: "labo";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}
echo "Connected successfully";
?>

<p>v1</p>