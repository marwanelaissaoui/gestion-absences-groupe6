<?php
require_once 'includes/fonctions.php';
session_destroy();
header('Location: login.php');
