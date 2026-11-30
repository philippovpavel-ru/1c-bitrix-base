<?php

use Academy\Events\Controller\Web\Seats;
use Bitrix\Main\Routing\RoutingConfigurator;

return static function (RoutingConfigurator $routes)
{
    $routes
        ->get('/events/api/seats/{eventId}', [Seats::class, 'free'])
        ->where('eventId', '\d+')
        ->name('academy.events.seats')
    ;
};