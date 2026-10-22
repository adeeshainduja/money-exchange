<?php
return [
    'recaptcha_site_key'   => '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI', // Google test site key
    'recaptcha_secret'     => '6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe', // Google test secret key
    'bypass_recaptcha'     => true, // In dev mode, allows testing even if network is restricted
    'session_lifetime'     => 7200, // 2 hours
    'max_upload_size'      => 5 * 1024 * 1024, // 5MB
    'allowed_image_types'  => ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'],
    'allowed_extensions'   => ['jpg', 'jpeg', 'png', 'pdf'],
];
