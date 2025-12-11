<?php
require 'auth.php';
require 'db.php';

echo "Hello " . $_SESSION['name'] . "<br>";
echo "Your ID is: " . $_SESSION['user_id'];
