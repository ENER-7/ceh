<?php
define('CLOUDINARY_CLOUD_NAME', 'dhtr2iecv');
define('CLOUDINARY_API_KEY', '781952346961814');
define('CLOUDINARY_API_SECRET', 'BC4to-vTnl-ZE9iRIHi4qeW5Zes');

function uploadToCloudinary($file_tmp, $folder = 'ceh') {
    $url = "https://api.cloudinary.com/v1_1/" . CLOUDINARY_CLOUD_NAME . "/image/upload";
    
    $data = [
        'file' => new CURLFile($file_tmp),
        'upload_preset' => 'ceh_upload',
        'folder' => $folder
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $result = json_decode($response, true);
    return $result['secure_url'] ?? null;
}
?>