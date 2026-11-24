<?php
$password_anda = "kata_laluan_baru_anda"; // Gantikan dengan KATA LALUAN yang anda mahu guna
$hash_baru = password_hash($password_anda, PASSWORD_DEFAULT);
echo $hash_baru;
?>