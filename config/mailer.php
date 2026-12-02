<?php

return [
    'class' => '\yii\symfonymailer\Mailer',
    'transport' => [
        'scheme' => 'smtps',
        'host' => $_ENV['MAIL_HOST'] ?? '',
        'username' => $_ENV['MAIL_USER'] ?? '',
        'password' => $_ENV['MAIL_PASS'] ?? '',
        'port' => 465,
        'options' => ['ssl' => true],
    ],
    'viewPath' => '@app/src/Presentation/Mail/View',
    'useFileTransport' => false,
    'messageConfig' => [
        'from' => [($_ENV['MAIL_USER'] ?? '') => 'SiteWidget'],
    ],
];
