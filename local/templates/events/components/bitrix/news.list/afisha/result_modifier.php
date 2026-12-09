<?php
use Academy\Events\RegistrationTable;
use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Main\ORM\Fields\ExpressionField;
use Bitrix\Main\ObjectException;
use Bitrix\Main\Type\DateTime;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

/**
 * @var array $arResult
 */

// Афиша лежит в кеше компонента. Тег сбросится, когда изменятся заявки:
// в RegistrationTable есть onAfterAdd/onAfterUpdate/onAfterDelete с clearByTag().
Application::getInstance()->getTaggedCache()->registerTag('academy_events_registrations');

// Собираем ID мероприятий, чтобы посчитать занятые места одним запросом
$eventIds = [];
foreach ($arResult['ITEMS'] as $item)
{
    $eventIds[] = (int)$item['ID'];
}
$eventIds = array_values(array_unique($eventIds));

$occupiedByEvent = [];
if (!empty($eventIds) && Loader::includeModule('academy.events'))
{
    // Занятые места без отменённых заявок: SUM(SEATS) по EVENT_ID
    $rows = RegistrationTable::query()
        ->setSelect([
            'EVENT_ID',
            new ExpressionField('OCCUPIED', 'SUM(%s)', 'SEATS'),
        ])
        ->whereIn('EVENT_ID', $eventIds)
        ->where('STATUS', '!=', RegistrationTable::STATUS_CANCELLED)
        ->setGroup(['EVENT_ID'])
        ->fetchAll();

    foreach ($rows as $row)
    {
        $occupiedByEvent[(int)$row['EVENT_ID']] = (int)$row['OCCUPIED'];
    }
}

foreach ($arResult['ITEMS'] as &$item)
{
    $item['EVENT_DATE_TEXT'] = '';

    $limit = (int)($item['PROPERTIES']['SEATS_LIMIT']['VALUE'] ?? 0);
    $occupied = $occupiedByEvent[(int)$item['ID']] ?? 0;
    $item['FREE_SEATS'] = max(0, $limit - $occupied);

    $rawDate = (string)($item['PROPERTIES']['EVENT_DATE']['~VALUE'] ?? '');
    if ($rawDate === '')
    {
        continue;
    }

    try
    {
        $date = DateTime::createFromUserTime($rawDate);
        $item['EVENT_DATE_TEXT'] = FormatDate('j F Y, H:i', $date->getTimestamp());
    }
    catch (ObjectException $e)
    {
        // дата в неожиданном формате — не выводим ее
    }
}
unset($item);
