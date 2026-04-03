<?php

session_start();
session_destroy();
session_start();
$_SESSION['poruka'] = 'Uspešno ste se odjavili!';
$_SESSION['poruka_tip'] = 'success';
header('Location: index.php');
exit;
?>