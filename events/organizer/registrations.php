<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetTitle('Все заявки');

$APPLICATION->IncludeComponent(
    'academy:registration.list',
    '',
    ['MODE' => 'all']
);
?>
<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
?>
