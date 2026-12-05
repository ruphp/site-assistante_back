<?php

namespace app\Presentation\Http\Controller\api;

use app\Presentation\Http\Controller\BaseApiController;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

final class HelpWidgetController extends BaseApiController
{
    public function actionScript():Response
    {
        $request=Yii::$app->request;$response=Yii::$app->response;
        if(!$request->isGet&&!$request->isHead)throw new MethodNotAllowedHttpException();
        $query=$request->queryParams;
        if(array_diff(array_keys($query),['v'])!==[]||count($query)>1||isset($query['v'])&&(!is_string($query['v'])||!preg_match('/^[a-f0-9]{64}$/D',$query['v'])))throw new BadRequestHttpException('Invalid widget version.');
        $builds=require Yii::getAlias('@app/config/help-widget-builds.php');
        $version=$query['v']??($builds['current']??null);
        if(!is_string($version)||!preg_match('/^[a-f0-9]{64}$/D',$version)||!in_array($version,$builds['approved']??[],true))throw new NotFoundHttpException();
        $file=Yii::getAlias('@app/web/static/sitewidget-widget/'.$version.'.js');
        if(!is_file($file)||is_link($file)||filesize($file)>1048576||!hash_equals($version,hash_file('sha256',$file)))throw new NotFoundHttpException();
        $response->format=Response::FORMAT_RAW;
        foreach(['Content-Type'=>'application/javascript; charset=utf-8','X-Content-Type-Options'=>'nosniff','Referrer-Policy'=>'no-referrer','X-Robots-Tag'=>'noindex, nofollow','Access-Control-Allow-Origin'=>'*','Cache-Control'=>isset($query['v'])?'public, max-age=31536000, immutable':'public, max-age=0, must-revalidate','ETag'=>'"'.$version.'"','X-SiteWidget-Build'=>$version] as $name=>$value)$response->headers->set($name,$value);
        if($request->headers->get('If-None-Match')==='"'.$version.'"'){$response->statusCode=304;$response->content='';return $response;}
        $response->content=$request->isHead?'':file_get_contents($file);
        return $response;
    }
}
