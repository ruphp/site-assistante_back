<?php

namespace app\Application\Help;

use yii\web\BadRequestHttpException;

final class HelpActor
{
    public readonly string $contextKey;
    public readonly string $visitorKey;

    public function __construct(public readonly int $publicKey,public readonly string $profile,string $userId,string $storeId)
    {
        $uuid='/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D';
        if ($publicKey!==14 || $profile!=='shopsbox-owner' || !preg_match($uuid,$userId) || !preg_match($uuid,$storeId) || $userId==='00000000-0000-0000-0000-000000000000' || $storeId==='00000000-0000-0000-0000-000000000000') throw new BadRequestHttpException('Invalid help context.');
        $this->contextKey=hash('sha256',json_encode([$publicKey,$profile,$userId,$storeId],JSON_THROW_ON_ERROR));
        $this->visitorKey='help:shopsbox:'.$this->contextKey;
    }
}
