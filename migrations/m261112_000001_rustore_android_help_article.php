<?php

use yii\db\Expression;
use yii\db\Migration;

class m261112_000001_rustore_android_help_article extends Migration
{
    public function safeUp(): void
    {
        $html = <<<'HTML'
<p>«SiteWidget Менеджер» для Android доступен в RuStore. Приложение уведомляет о новых обращениях и позволяет отвечать посетителям прямо с телефона.</p>
<p><a href="https://www.rustore.ru/catalog/app/com.site_assistante_rnative" target="_blank" rel="noopener noreferrer">Открыть SiteWidget Менеджер в RuStore</a></p>
<ol>
    <li>Откройте карточку на Android. Нажмите «Установить» или «Обновить», если RuStore предлагает обновление.</li>
    <li>Откройте приложение. Если потребуется, войдите в свой аккаунт SiteWidget.</li>
    <li>Разрешите уведомления и откройте вкладку «Чаты». Ответы из приложения появятся в чате на сайте.</li>
</ol>
<p>Если RuStore сообщает о несовместимой подписи, убедитесь, что можете войти в свой аккаунт, затем переустановите приложение из RuStore. История диалогов хранится в SiteWidget.</p>
HTML;
        $this->update('sw_instruction_articles', [
            'html' => $html,
            'content_bytes' => strlen($html),
            'updated_at' => new Expression('CURRENT_TIMESTAMP'),
        ], [
            'and',
            ['public_key' => 2, 'title' => 'Как установить Android-приложение'],
            ['like', 'html', '/sitewidgetmanager.apk'],
        ]);
    }

    public function safeDown(): bool
    {
        return false;
    }
}
