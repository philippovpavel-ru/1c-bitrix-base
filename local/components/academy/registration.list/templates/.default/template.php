<?php

use Academy\Events\RegistrationTable;
use Bitrix\Main\Text\HtmlFilter;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

/**
 * @var array $arResult
 * @var CMain $APPLICATION
 */
?>
<?php if ($arResult['ACCESS_DENIED']): ?>
    <p>Недостаточно прав</p>
<?php elseif (!$arResult['AUTHORIZED']): ?>
    <p>Войдите, чтобы увидеть заявки</p>
<?php elseif (empty($arResult['STATS'])): ?>
    <p>Заявок пока нет</p>
<?php else: ?>
    <div class="academy-registration-stats">
        <?php foreach ($arResult['STATS'] as $stat): ?>
            <span class="events-status events-status--<?= HtmlFilter::encode(strtolower($stat['STATUS'])) ?>"><?= HtmlFilter::encode($stat['STATUS']) ?> - <?= (int)$stat['CNT'] ?></span>
        <?php endforeach; ?>
    </div>
    <?php foreach ($arResult['REGISTRATIONS'] as $registration): ?>
        <?php
        $registrationId = (int)$registration->getId();
        $status = (string)$registration->getStatus();
        $eventId = (int)$registration->getEventId();
        $venue = $arResult['VENUES'][$eventId] ?? null;
        ?>
        <div class="academy-registration" data-registration-id="<?= $registrationId ?>">
            <p>
                Заявка № <?= $registrationId ?> - <?= HtmlFilter::encode($registration->getEvent()->getName()) ?>
                <span class="events-status events-status--<?= HtmlFilter::encode(strtolower($status)) ?>" data-role="status"><?= HtmlFilter::encode($status) ?></span>
            </p>
            <?php if ($venue !== null): ?>
                <p>Площадка: <?= HtmlFilter::encode((string)$venue['UF_NAME']) ?><?php if ((int)$venue['UF_CAPACITY'] > 0): ?>, <?= (int)$venue['UF_CAPACITY'] ?> мест<?php endif; ?></p>
            <?php endif; ?>
            <ul>
                <?php foreach ($registration->getParticipants() as $participant): ?>
                    <li><?= HtmlFilter::encode($participant->getName()) ?></li>
                <?php endforeach; ?>
            </ul>
            <p>
                <?php foreach ($registration->getMasterclasses() as $masterclass): ?>
                    <?= HtmlFilter::encode($masterclass->getTitle()) ?><br>
                <?php endforeach; ?>
            </p>
            <button
                class="academy-registration__cancel"
                type="button"
                data-registration-id="<?= $registrationId ?>"
                <?= $status === RegistrationTable::STATUS_CANCELLED ? 'disabled' : '' ?>
            >Отменить</button>
            <p class="academy-registration__message" role="status" aria-live="polite"></p>
        </div>
    <?php endforeach; ?>
    <?php
    $APPLICATION->IncludeComponent('bitrix:main.pagenavigation', '', [
        'NAV_OBJECT' => $arResult['NAVIGATION'],
        'SEF_MODE' => 'N',
    ]);
    ?>
<?php endif; ?>
<script>
(function () {
    if (typeof BX === 'undefined')
    {
        return;
    }

    document.querySelectorAll('.academy-registration__cancel').forEach(function (button) {
        if (button.dataset.cancelBound === 'Y')
        {
            return;
        }
        button.dataset.cancelBound = 'Y';

        button.addEventListener('click', function () {
            if (button.disabled)
            {
                return;
            }

            const card = button.closest('.academy-registration');
            const status = card.querySelector('[data-role="status"]');
            const message = card.querySelector('.academy-registration__message');

            button.disabled = true;
            message.classList.remove('academy-registration__message--error');
            message.textContent = 'Отменяем...';

            BX.ajax.runAction('academy:events.Registration.cancel', {
                data: {
                    id: parseInt(button.dataset.registrationId, 10),
                },
            }).then(
                function (response) {
                    const newStatus = response.data.status;
                    status.textContent = newStatus;
                    status.className = 'events-status events-status--' + newStatus.toLowerCase();
                    message.textContent = 'Новый статус: ' + newStatus;
                },
                function (response) {
                    message.classList.add('academy-registration__message--error');
                    message.textContent = response.errors
                        .map(function (error) {
                            return error.message;
                        })
                        .join(', ');
                    button.disabled = false;
                }
            );
        });
    });
})();
</script>
