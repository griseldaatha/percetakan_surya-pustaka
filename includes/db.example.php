<?php
session_start();
$host = 'localhost';
$user = '';
$pass = '';
$dbname = 'percetakan';
$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) die("Koneksi gagal: " . $conn->connect_error);
date_default_timezone_set('Asia/Jakarta');
