<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Api;
final class WatermarkPreviewService {
    public function store(array $file,string $directory): array {
        if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) Api::fail('Choose an image smaller than 10 MB.');
        if(($file['size']??0)>10*1024*1024) Api::fail('Image must be 10 MB or smaller.');
        $info=@getimagesize($file['tmp_name']); $mime=$info['mime']??'';
        $types=['image/jpeg'=>IMAGETYPE_JPEG,'image/png'=>IMAGETYPE_PNG];
        if(!isset($types[$mime])||$info[2]!==$types[$mime]) Api::fail('Upload a JPG or PNG image only.');
        $raw=file_get_contents($file['tmp_name']); $image=@imagecreatefromstring($raw);
        if(!$image) Api::fail('The uploaded image could not be opened.');
        $w=imagesx($image); $h=imagesy($image); $color=imagecolorallocatealpha($image,255,255,255,55);
        $font='C:\\Windows\\Fonts\\arial.ttf';
        if(function_exists('imagettftext')&&is_file($font)) {
            for($y=80;$y<$h+200;$y+=180) for($x=-$w;$x<$w*2;$x+=360) imagettftext($image,max(12,min(28,(int)($w/35))),-28,$x,$y,$color,$font,'HUNARTEEN PREVIEW - UNPAID');
        } else {
            for($y=15;$y<$h;$y+=90) imagestring($image,5,10,$y,$y.' HUNARTEEN PREVIEW - UNPAID',$color);
        }
        if(!is_dir($directory)&&!mkdir($directory,0775,true)&&!is_dir($directory)) Api::fail('Preview storage could not be created.',500);
        $name=bin2hex(random_bytes(18)).'.'.($mime==='image/png'?'png':'jpg'); $path=rtrim($directory,'/\\').DIRECTORY_SEPARATOR.$name;
        $saved=$mime==='image/png'?imagepng($image,$path,7):imagejpeg($image,$path,88); imagedestroy($image);
        if(!$saved) Api::fail('Preview could not be saved.',500);
        return ['path'=>$path,'name'=>basename((string)$file['name']),'mime'=>$mime];
    }
}
