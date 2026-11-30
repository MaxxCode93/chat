<?php
require_once __DIR__ . '/../bootstrap.php';

function store(): void
{
    if (count($_FILES) <= 0 || empty($_FILES["audio"])) {
        exit("Upss, no hay grabaciones");
    }
    session_start();
    $owner= $_SESSION['user_data']['user_nick']; 
    $dirRecord = $_FILES["audio"]["tmp_name"];
    $newRecord = $owner."-".uniqid() . ".wav";
    $dirNewRecord =xc_path('public/voice') . '/'.$newRecord;
    move_uploaded_file($_FILES["audio"]["tmp_name"], $dirNewRecord);
    echo $newRecord;
}
