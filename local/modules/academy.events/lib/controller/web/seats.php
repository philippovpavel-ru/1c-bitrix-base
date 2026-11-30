<?php

namespace Academy\Events\Controller\Web;

use Academy\Events\RegistrationService;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Controller;

class Seats extends Controller
{
    protected function getDefaultPreFilters(): array
    {
        return [
            new HttpMethod([HttpMethod::METHOD_GET]),
        ];
    }

    public function freeAction(int $eventId, RegistrationService $service): array
    {
        return ['free' => $service->getFreeSeats($eventId)];
    }
}