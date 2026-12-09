<?php
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Text\HtmlFilter;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

/**
 * @var array $arParams
 * @var array $arResult
 * @var CBitrixComponentTemplate $this
 */
?>
<div class="events-list">
    <?php if (empty($arResult['ITEMS'])): ?>
        <p class="events-list__empty"><?= Loc::getMessage('EVENTS_LIST_EMPTY') ?></p>
    <?php endif; ?>

    <?php foreach ($arResult['ITEMS'] as $item): ?>
        <?php
        $this->AddEditAction($item['ID'], $item['EDIT_LINK'], CIBlock::GetArrayByID($item['IBLOCK_ID'], 'ELEMENT_EDIT'));
        $this->AddDeleteAction($item['ID'], $item['DELETE_LINK'], CIBlock::GetArrayByID($item['IBLOCK_ID'], 'ELEMENT_DELETE'));
        ?>
        <article class="events-list__item" id="<?= $this->GetEditAreaId($item['ID']) ?>">
            <h2 class="events-list__title">
                <a href="<?= HtmlFilter::encode((string)$item['DETAIL_PAGE_URL']) ?>"><?= HtmlFilter::encode((string)$item['NAME']) ?></a>
            </h2>
            <?php if ($item['EVENT_DATE_TEXT'] !== ''): ?>
                <p class="events-list__date"><?= HtmlFilter::encode($item['EVENT_DATE_TEXT']) ?></p>
            <?php endif; ?>
            <?php if (isset($item['DISPLAY_PROPERTIES']['FORMAT'])): ?>
                <p class="events-list__format"><?= HtmlFilter::encode((string)$item['DISPLAY_PROPERTIES']['FORMAT']['DISPLAY_VALUE']) ?></p>
            <?php endif; ?>
            <div class="events-list__preview"><?= $item['PREVIEW_TEXT'] ?></div>
            <?php if (isset($item['FREE_SEATS'])): ?>
                <?php
                $freeSeats = (int)$item['FREE_SEATS'];
                $seatsClass = 'events-list__seats';
                if ($freeSeats <= 0)
                {
                    $seatsClass .= ' events-list__seats--none';
                    $seatsText = Loc::getMessage('EVENTS_LIST_SEATS_NONE');
                }
                else
                {
                    $seatsText = Loc::getMessage('EVENTS_LIST_SEATS', ['#SEATS#' => $freeSeats]);
                    if ($freeSeats <= 3)
                    {
                        $seatsClass .= ' events-list__seats--low';
                    }
                }
                ?>
                <p class="<?= $seatsClass ?>"><?= HtmlFilter::encode($seatsText) ?></p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>

    <?php if ($arParams['DISPLAY_BOTTOM_PAGER']): ?>
        <?= $arResult['NAV_STRING'] ?>
    <?php endif; ?>
</div>