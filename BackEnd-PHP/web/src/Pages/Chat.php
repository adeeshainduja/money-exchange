<?php
declare(strict_types=1);

namespace Web\Pages;

final class Chat
{
    public static function page(): never
    {
        if (empty($_SESSION['tokens']['accessToken'])) {
            redirect('/login');
        }
        render('pages/chat', ['title' => 'Group chat', 'nav' => 'chat']);
    }
}
