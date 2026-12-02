<?php
session_start();

$_SESSION['visitante'] = 'Clara';

echo "Sesión iniciada. Bienvenida " . $_SESSION['visitante']; // para probar jeje
