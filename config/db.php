<?php 

    function db() : PDO 
        {
            static $pdo = null;
            if($pdo === null){
                $host = 'localhost'; 
                $dbname = 'kari';
                $user = 'root';
                $pswrd = '';
                $dsn = 'mysql:host=' . $host . ';dbname=' . $dbname . ';charset=utf8mb4' ;
                try{
                    $pdo = new PDO($dsn, $user, $pswrd, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,]);
                }
                catch(PDOException $exception) {
            http_response_code(503);
            exit('Connexion à la base de données indisponible. Veuillez réessayer plus tard.');
        }
    }
            return $pdo;
        }
