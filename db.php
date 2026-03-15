<?php

$host = "localhost";
$user = "root";
$password = "";
$database = "product_catalog";

$conn = mysqli_connect($host,$user,$password,$database);

if(!$conn){
    die("Database Connection Failed");
}

?>