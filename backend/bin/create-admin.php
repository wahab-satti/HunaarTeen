<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use App\Core\Config;
use App\Core\DatabaseConnection;
use App\Models\BaseUser;
Config::load(dirname(__DIR__).'/.env');
$name=trim(readline('Admin name: ')); $email=strtolower(trim(readline('Admin email: '))); $phone=trim(readline('Admin phone (03XXXXXXXXX): ')); $password=(string)readline('Admin password (8+ chars): ');
if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||!preg_match('/^03\d{9}$/',$phone)||strlen($password)<8) {fwrite(STDERR,"Invalid details. Nothing was created.\n");exit(1);}
$db=DatabaseConnection::getInstance()->getConnection(); $q=$db->prepare("INSERT INTO users(name,email,password_hash,role,phone) VALUES(?,?,?,'admin',?)");$q->execute([$name,$email,BaseUser::hashPassword($password),$phone]);echo "Admin account created.\n";
