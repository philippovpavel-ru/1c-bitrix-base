<?php
use Academy\Events\Access;
use Academy\Events\RegistrationTable;
use Bitrix\Main\Context;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Loader;
use Bitrix\Main\Text\HtmlFilter;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetTitle('Заявки');

Loader::requireModule('academy.events');

if (!Access::isOrganizer(CurrentUser::get()))
{
    echo '<p>Недостаточно прав</p>';
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';

    return;
}

$request = Context::getCurrent()->getRequest();

if ($request->isPost() && (int)$request->getPost('cancel_id') > 0 && check_bitrix_sessid())
{
    RegistrationTable::update(
        (int)$request->getPost('cancel_id'),
        ['STATUS' => RegistrationTable::STATUS_CANCELLED]
    );
}

$allowedSort = ['ID', 'CREATED_AT', 'STATUS'];
$sort = $request->getQuery('sort');
if (!is_string($sort) || !in_array($sort, $allowedSort, true))
{
    $sort = 'CREATED_AT';
}

$rows = RegistrationTable::getList([
    'select' => ['ID', 'NAME', 'STATUS', 'UF_MANAGER_NOTE'],
    'order' => [$sort => 'DESC', 'ID' => 'DESC'],
])->fetchAll();
?>
<table>
    <tr>
        <th>Название</th>
        <th>Статус</th>
        <th>Примечание менеджера</th>
        <th>Действия</th>
    </tr>
    <?php foreach ($rows as $row): ?>
        <tr>
            <td><?= HtmlFilter::encode((string)$row['NAME']) ?></td>
            <td><?= HtmlFilter::encode((string)$row['STATUS']) ?></td>
            <td><?= HtmlFilter::encode((string)$row['UF_MANAGER_NOTE']) ?></td>
            <td>
                <form method="post">
                    <?= bitrix_sessid_post() ?>
                    <input type="hidden" name="cancel_id" value="<?= (int)$row['ID'] ?>">
                    <button type="submit">Отменить</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
