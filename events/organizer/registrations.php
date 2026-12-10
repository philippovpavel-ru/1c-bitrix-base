<?php
use Academy\Events\Access;
use Academy\Events\RegistrationTable;
use Bitrix\Iblock\Elements\ElementEventsTable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Grid\Options as GridOptions;
use Bitrix\Main\Loader;
use Bitrix\Main\Page\Asset;
use Bitrix\Main\Text\HtmlFilter;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\UI\Filter\Options as FilterOptions;
use Bitrix\Main\UI\PageNavigation;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetTitle('Заявки на мероприятия');

Loader::requireModule('academy.events');
if (!Access::isOrganizer(CurrentUser::get()))
{
    echo '<p>Недостаточно прав</p>';
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
    die();
}

Extension::load([
    'ui.buttons',
    'ui.forms',
    'ui.dialogs.messagebox',
    'main.sidepanel',
]);
Asset::getInstance()->addJs('/local/js/academy.events/organizer.js');

$gridId = 'academy_events_registrations';
$columns = [
    ['id' => 'ID', 'name' => '№', 'sort' => 'ID', 'default' => true],
    ['id' => 'EVENT_NAME', 'name' => 'Мероприятие', 'default' => true],
    ['id' => 'NAME', 'name' => 'Участник', 'default' => true],
    ['id' => 'COMPANY', 'name' => 'Компания', 'default' => true],
    ['id' => 'SEATS', 'name' => 'Мест', 'sort' => 'SEATS', 'default' => true],
    ['id' => 'STATUS', 'name' => 'Статус', 'sort' => 'STATUS', 'default' => true],
    ['id' => 'CREATED_AT', 'name' => 'Дата заявки', 'sort' => 'CREATED_AT', 'default' => true],
];

$gridOptions = new GridOptions($gridId);
$sorting = $gridOptions->getSorting(['sort' => ['CREATED_AT' => 'desc']]);
$sortField = (string)array_key_first($sorting['sort']);
if (!in_array($sortField, ['ID', 'SEATS', 'STATUS', 'CREATED_AT'], true))
{
    $sorting['sort'] = ['CREATED_AT' => 'desc'];
}

$navParams = $gridOptions->getNavParams(['nPageSize' => 20]);
$navigation = new PageNavigation('registrations');
$navigation->setPageSize((int)$navParams['nPageSize']);

$events = ['' => 'Любое'];
foreach (ElementEventsTable::query()->setSelect(['ID', 'NAME'])->setOrder(['NAME' => 'ASC'])->fetchAll() as $event)
{
    $events[$event['ID']] = $event['NAME'];
}

$statuses = [
    '' => 'Любой',
    RegistrationTable::STATUS_NEW => 'Новая',
    RegistrationTable::STATUS_CONFIRMED => 'Подтверждена',
    RegistrationTable::STATUS_CANCELLED => 'Отменена',
];

$filterFields = [
    ['id' => 'EVENT_ID', 'name' => 'Мероприятие', 'type' => 'list', 'items' => $events, 'default' => true],
    ['id' => 'STATUS', 'name' => 'Статус', 'type' => 'list', 'items' => $statuses, 'default' => true],
];

$filterValues = (new FilterOptions($gridId))->getFilter($filterFields);
$filter = [];
if ((int)($filterValues['EVENT_ID'] ?? 0) > 0)
{
    $filter['=EVENT_ID'] = (int)$filterValues['EVENT_ID'];
}
if (isset($statuses[$filterValues['STATUS'] ?? '']) && ($filterValues['STATUS'] ?? '') !== '')
{
    $filter['=STATUS'] = $filterValues['STATUS'];
}

$APPLICATION->IncludeComponent('bitrix:main.ui.filter', '', [
    'FILTER_ID' => $gridId,
    'GRID_ID' => $gridId,
    'FILTER' => $filterFields,
    'ENABLE_LABEL' => true,
]);

$navigation->setRecordCount(RegistrationTable::getCount($filter));
$navigation->initFromUri();

$rows = [];
$registrations = RegistrationTable::getList([
    'select' => ['ID', 'NAME', 'SEATS', 'STATUS', 'CREATED_AT', 'EVENT_NAME' => 'EVENT.NAME', 'COMPANY' => 'USER.UF_COMPANY'],
    'filter' => $filter,
    'order' => $sorting['sort'] + ['ID' => 'DESC'],
    'offset' => $navigation->getOffset(),
    'limit' => $navigation->getLimit(),
]);
while ($registration = $registrations->fetch())
{
    $rows[] = [
        'id' => (int)$registration['ID'],
        'data' => $registration,
        'columns' => [
            'EVENT_NAME' => HtmlFilter::encode((string)$registration['EVENT_NAME']),
            'NAME' => HtmlFilter::encode($registration['NAME']),
            'COMPANY' => HtmlFilter::encode((string)$registration['COMPANY']),
            'CREATED_AT' => (string)$registration['CREATED_AT'],
        ],
        'actions' => [
            ['text' => 'Открыть', 'onclick' => 'AcademyEventsOrganizer.open(' . (int)$registration['ID'] . ')'],
            ['text' => 'Отменить', 'onclick' => 'AcademyEventsOrganizer.cancel(' . (int)$registration['ID'] . ')'],
        ],
    ];
}

$APPLICATION->IncludeComponent('bitrix:main.ui.grid', '', [
    'GRID_ID' => $gridId,
    'COLUMNS' => $columns,
    'ROWS' => $rows,
    'SORT' => $sorting['sort'],
    'ALLOW_SORT' => true,
    'NAV_OBJECT' => $navigation,
    'TOTAL_ROWS_COUNT' => $navigation->getRecordCount(),
    'SHOW_PAGINATION' => true,
    'SHOW_TOTAL_COUNTER' => true,
    'SHOW_PAGESIZE' => true,
    'PAGE_SIZES' => [
        ['NAME' => '5', 'VALUE' => '5'],
        ['NAME' => '10', 'VALUE' => '10'],
        ['NAME' => '20', 'VALUE' => '20'],
    ],
    'AJAX_MODE' => 'Y',
    'AJAX_OPTION_JUMP' => 'N',
    'AJAX_OPTION_HISTORY' => 'N',
]);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
