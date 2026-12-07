<?php
namespace tests\Unit\Infrastructure;

use app\Infrastructure\Assistant\Assistant;
use PHPUnit\Framework\TestCase;
use Yii;

final class UuidUserCompatibilityTest extends TestCase
{
    public function testExistingUuidModeIsProjectScopedAndDoesNotRenumberUsers(): void
    {
        $previous = Yii::$app;
        new \yii\console\Application(['id'=>'uuid-test','basePath'=>sys_get_temp_dir(),'components'=>[
            'db'=>['class'=>\yii\db\Connection::class,'dsn'=>'sqlite::memory:'],
            'cache'=>['class'=>\yii\caching\ArrayCache::class],
        ]]);
        try {
            $db=Yii::$app->db;
            $db->createCommand()->createTable('params',['public_key'=>'integer primary key','is_uuid'=>'integer'])->execute();
            $db->createCommand()->createTable('user_uuid',['id'=>'pk','public_key'=>'integer','uuid'=>'string'])->execute();
            $db->createCommand()->createIndex('user_uuid_pk','user_uuid',['uuid','public_key'],true)->execute();
            foreach([14,77] as $key)$db->createCommand()->insert('params',['public_key'=>$key,'is_uuid'=>1])->execute();
            $reflection=new \ReflectionClass(Assistant::class);
            $assistant=$reflection->newInstanceWithoutConstructor();
            $resolve=$reflection->getMethod('check_uuid');$resolve->setAccessible(true);
            $a='11111111-1111-4111-8111-111111111111';$b='22222222-2222-4222-8222-222222222222';
            $first=$resolve->invoke($assistant,14,$a);
            self::assertGreaterThan(0,$first);
            self::assertSame($first,$resolve->invoke($assistant,14,$a));
            self::assertNotSame($first,$resolve->invoke($assistant,77,$a));
            self::assertNotSame($first,$resolve->invoke($assistant,14,$b));
            self::assertSame(0,$resolve->invoke($assistant,14,'invalid-id'));
            self::assertSame(3,(int)$db->createCommand('SELECT COUNT(*) FROM user_uuid')->queryScalar());
            $db->createCommand()->update('params',['is_uuid'=>0],['public_key'=>14])->execute();Yii::$app->cache->flush();
            self::assertSame(42,$resolve->invoke($assistant,14,42));
            self::assertSame(0,$resolve->invoke($assistant,14,$a));
            self::assertSame($first,(int)$db->createCommand('SELECT id FROM user_uuid WHERE public_key=14 AND uuid=:uuid',[':uuid'=>$a])->queryScalar());
        } finally {
            Yii::$app->db->close();Yii::$app->errorHandler->unregister();Yii::$app=$previous;
        }
    }
}
