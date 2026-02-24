<?php
require 'db.php';

/* ================= IMAGE COMPRESSION ================= */
function compressImage($source, $destination, $quality = 70) {
    $info = getimagesize($source);

    if ($info['mime'] == 'image/jpeg') {
        $image = imagecreatefromjpeg($source);
        imagejpeg($image, $destination, $quality);
    } elseif ($info['mime'] == 'image/png') {
        $image = imagecreatefrompng($source);
        imagepng($image, $destination, 7);
    } else {
        return false;
    }
    return true;
}

/* ================= IMAGE UPLOAD ================= */
function uploadImage($file, $folder) {
    if (!isset($file) || $file['error'] != 0) {
        return null;
    }

    // 5MB limit
    if ($file['size'] > 5 * 1024 * 1024) {
        exit("<span class='text-danger'>Image size must be under 5MB</span>");
    }

    $allowed = ['jpg','jpeg','png'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        exit("<span class='text-danger'>Only JPG & PNG allowed</span>");
    }

    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    $newName = uniqid().".".$ext;
    $path = $folder.$newName;

    compressImage($file['tmp_name'], $path);

    return $path;
}

/* ================= INPUT ================= */
$vendor_name = trim($_POST['vendor_name'] ?? '');
$company_type = $_POST['company_type'] ?? '';
$address = trim($_POST['address'] ?? '');
$mobile = trim($_POST['mobile'] ?? '');
$email = trim($_POST['email'] ?? '');
$pan_no = strtoupper(trim($_POST['pan_no'] ?? ''));
$trade_license_no = trim($_POST['trade_license_no'] ?? '');

/* ================= VALIDATION ================= */
if (
    $vendor_name=='' || $company_type=='' || $address=='' ||
    $mobile=='' || $email=='' || $pan_no=='' || $trade_license_no==''
) {
    exit("<span class='text-danger'>All fields are required</span>");
}

/* ================= DUPLICATE CHECK ================= */
$check = $conn->prepare("
    SELECT id FROM vendors 
    WHERE mobile=? OR email=? OR pan_no=?
");
$check->bind_param("sss", $mobile, $email, $pan_no);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    exit("<span class='text-warning'>Record already exists</span>");
}

/* ================= IMAGE UPLOAD ================= */
$vendor_image = uploadImage($_FILES['vendor_image'], "uploads/vendors/");
$pan_image = uploadImage($_FILES['pan_image'], "uploads/pan/");

/* ================= INSERT ================= */
$insert = $conn->prepare("
INSERT INTO vendors
(vendor_name, company_type, address, mobile, email, pan_no, trade_license_no,
 vendor_image, pan_image)
VALUES (?,?,?,?,?,?,?,?,?)
");

$insert->bind_param(
    "sssssssss",
    $vendor_name,
    $company_type,
    $address,
    $mobile,
    $email,
    $pan_no,
    $trade_license_no,
    $vendor_image,
    $pan_image
);

if ($insert->execute()) {
    echo "<span class='text-success'>Registered successfully</span>";
} else {
    echo "<span class='text-danger'>Failed to Register</span>";
}
