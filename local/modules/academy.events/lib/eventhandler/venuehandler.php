<?php

namespace Academy\Events\EventHandler;

use Bitrix\Main\Application;
use Bitrix\Main\Event;

class VenueHandler
{
    public static function clearCache(Event $event): void
    {
        Application::getInstance()->getTaggedCache()->clearByTag('academy_events_venues');
    }
}
