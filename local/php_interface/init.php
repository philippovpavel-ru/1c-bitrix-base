<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

use Bitrix\Main\Event;
use Bitrix\Main\EventManager;

// Учебный стенд: почта не настроена, письма записываем в файл вне webroot
EventManager::getInstance()->addEventHandler('main', 'OnBeforeMailSend', function (Event $event) {
    $mail = $event->getParameter(0);
    $logDirectory = defined('BX_TEMPORARY_FILES_DIRECTORY')
        ? rtrim(BX_TEMPORARY_FILES_DIRECTORY, '/')
        : sys_get_temp_dir();

    file_put_contents(
        $logDirectory . '/academy_events_mail.log',
        date('Y-m-d H:i:s') . "\nTo: " . $mail['TO'] . "\nSubject: " . $mail['SUBJECT'] . "\n\n" . $mail['BODY'] . "\n----\n",
        FILE_APPEND
    );
});