<?php

use Academy\Events\Access;
use Academy\Events\RegistrationTable;
use Bitrix\Main\Application;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Loader;
use Bitrix\Main\ORM\Fields\ExpressionField;
use Bitrix\Main\UI\PageNavigation;
use Bitrix\Highloadblock\HighloadBlockTable;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

class AcademyRegistrationListComponent extends CBitrixComponent
{
    public function executeComponent()
    {
        if (!Loader::includeModule('academy.events'))
        {
            return;
        }

        $user = CurrentUser::get();
        $userId = (int)$user->getId();
        $mode = ($this->arParams['MODE'] ?? 'my') === 'all' ? 'all' : 'my';

        $this->arResult['MODE'] = $mode;
        $this->arResult['AUTHORIZED'] = $userId > 0;
        $this->arResult['ACCESS_DENIED'] = false;

        $filter = null;

        if ($mode === 'all')
        {
            // Права проверяем до выборки: без прав заявки не выбираются
            if (Access::isOrganizer($user))
            {
                $filter = [];
            }
            else
            {
                $this->arResult['ACCESS_DENIED'] = true;
            }
        }
        elseif ($userId > 0)
        {
            $filter = ['=USER_ID' => $userId];
        }

        if ($filter !== null)
        {
            // Pagination
            $navigation = new PageNavigation('registrations');
            $navigation
                ->setPageSize(5)
                ->setRecordCount(RegistrationTable::getCount($filter))
                ->initFromUri();

            // Get registrations with pagination
            $registrations = RegistrationTable::getList([
                'select' => ['ID', 'EVENT_ID', 'STATUS', 'CREATED_AT', 'EVENT', 'EVENT.VENUE'],
                'filter' => $filter,
                'order' => ['CREATED_AT' => 'DESC', 'ID' => 'DESC'],
                'offset' => $navigation->getOffset(),
                'limit' => $navigation->getLimit(),
            ])->fetchCollection();
            $registrations->fill(['PARTICIPANTS', 'MASTERCLASSES']);

            $venuesByCode = [];
            $cache = Application::getInstance()->getCache();

            if ($cache->initCache(86400, 'venues', '/academy.events/venues'))
            {
                $venuesByCode = (array)$cache->getVars();
            }
            elseif ($cache->startDataCache())
            {
                $venuesByCode = [];

                if (Loader::includeModule('highloadblock'))
                {
                    $block = HighloadBlockTable::getList([
                        'select' => ['ID', 'NAME', 'TABLE_NAME'],
                        'filter' => ['=NAME' => 'AcademyEventsVenue'],
                    ])->fetch();

                    if ($block)
                    {
                        $taggedCache = Application::getInstance()->getTaggedCache();
                        $taggedCache->startTagCache('/academy.events/venues');
                        $taggedCache->registerTag('academy_events_venues');

                        $entity = HighloadBlockTable::compileEntity($block);
                        $dataClass = $entity->getDataClass();
                        $venues = $dataClass::query()
                            ->setSelect(['UF_XML_ID', 'UF_NAME', 'UF_CAPACITY'])
                            ->fetchAll();

                        foreach ($venues as $venue)
                        {
                            $venuesByCode[(string)$venue['UF_XML_ID']] = $venue;
                        }

                        $taggedCache->endTagCache();
                        $cache->endDataCache($venuesByCode);
                    }
                    else
                    {
                        $cache->abortDataCache();
                    }
                }
                else
                {
                    $cache->abortDataCache();
                }
            }

            $venuesByEventId = [];
            foreach ($registrations as $registration)
            {
                $eventId = (int)$registration->getEventId();
                $venueCode = $registration->getEvent()?->get('VENUE')?->getValue();
                if ($venueCode !== null)
                {
                    $venueCode = (string)$venueCode;
                    if (isset($venuesByCode[$venueCode]))
                    {
                        $venuesByEventId[$eventId] = $venuesByCode[$venueCode];
                    }
                }
            }

            // Get statistics for the current filter
            $stats = RegistrationTable::query()
                ->setSelect([
                    'STATUS',
                    new ExpressionField('CNT', 'COUNT(*)'),
                ])
                ->setFilter($filter)
                ->setGroup(['STATUS'])
                ->fetchAll();

            // Fill arResult with data
            $this->arResult['NAVIGATION'] = $navigation;
            $this->arResult['REGISTRATIONS'] = $registrations;
            $this->arResult['STATS'] = $stats;
            $this->arResult['VENUES'] = $venuesByEventId;
        }

        $this->includeComponentTemplate();
    }
}
