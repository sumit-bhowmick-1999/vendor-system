<?php
$conn = new mysqli("localhost", "root", "", "caravan");

if ($conn->connect_error) {
    die("Database connection failed");
}
