<?php

namespace app\Application\Help;

use yii\web\ForbiddenHttpException;
use yii\web\UnauthorizedHttpException;
use yii\web\HttpException;

final class HelpGatewayCredential
{
    public function __construct(private readonly string $file,private readonly string $appRoot) {}

    public function verify(string $header,int $key,string $profile,string $permission):void
    {
        if (!preg_match('/^Bearer ([A-Za-z0-9_-]{43,128})$/D',$header,$match)) throw new UnauthorizedHttpException('Help credential required.');
        $path=realpath($this->file);$root=realpath($this->appRoot);
        $insideSource=$path && $root && str_starts_with($path,$root.DIRECTORY_SEPARATOR);
        $ignoredPrivate=$path && $root && str_starts_with($path,$root.DIRECTORY_SEPARATOR.'runtime'.DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR);
        if (!$path || !$root || !is_file($path) || ($insideSource && !$ignoredPrivate) || filesize($path)>65536) throw new HttpException(503,'Help credential unavailable.');
        // Private files may be root:www-data 0640 or 0600; never group-writable/world-readable.
        if (PHP_OS_FAMILY!=='Windows' && (fileperms($path)&0037)!==0) throw new HttpException(503,'Help credential unavailable.');
        try {$data=json_decode(file_get_contents($path),true,32,JSON_THROW_ON_ERROR);}catch(\Throwable){throw new HttpException(503,'Help credential unavailable.');}
        $hash=hash('sha256',$match[1]);
        if (!is_array($data) || !is_array($data['credentials'] ?? null)) throw new HttpException(503,'Help credential unavailable.');
        foreach($data['credentials'] as $credential){
            if (!is_array($credential) || !is_string($credential['tokenHash'] ?? null) || !hash_equals($credential['tokenHash'],$hash)) continue;
            if (isset($credential['expiresAt']) && (!is_string($credential['expiresAt']) || strtotime($credential['expiresAt'])===false || strtotime($credential['expiresAt'])<=time())) throw new UnauthorizedHttpException('Help credential expired.');
            if (($credential['publicKey'] ?? null)!==$key || ($credential['profile'] ?? null)!==$profile || !is_array($credential['permissions'] ?? null) || !in_array($permission,$credential['permissions'],true)) throw new ForbiddenHttpException('Help credential scope denied.');
            return;
        }
        throw new UnauthorizedHttpException('Help credential is invalid.');
    }
}
