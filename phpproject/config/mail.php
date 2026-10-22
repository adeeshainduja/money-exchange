<?php
return [
    'host'       => 'bglcapitalcorporation.com',
    'port'       => 587,
    'encryption' => 'tls',
    'username'   => 'news@bglcapitalcorporation.com',
    'password'   => 'YourStrongSmtpPassword',
    'from_email' => 'news@bglcapitalcorporation.com',
    'from_name'  => 'BGL Capital Corporation',
    // In local development or if SMTP fails, mail is logged to storage/logs/mail.log
    'log_emails' => true,
];
