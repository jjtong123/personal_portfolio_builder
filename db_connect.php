<?php
    //Connect to the database server
    $servername="localhost";
    $username="tj409";
    $password="jai1ahSe";
    $dbname="tj409";

    //Create the connection
    $conn= new mysqli($servername, $username, $password, $dbname);

    //Check the connection
    if ($conn->connect_error) {
        die('Connect failed '.$conn->connect_error);
    };
?>