document.addEventListener('DOMContentLoaded', () => {
    const block = document.querySelector('.event-registration');

    if (!block) {
        return;
    }

    const eventId = parseInt(block.dataset.eventId, 10);
    const names = block.querySelector('.event-registration__names');
    const submit = block.querySelector('.event-registration__submit');
    const message = block.querySelector('.event-registration__message');

    submit.addEventListener('click', () => {
        if (submit.disabled) {
            return;
        }

        const participants = names.value
            .split('\n')
            .map((name) => name.trim())
            .filter((name) => name !== '');

        submit.disabled = true;

        BX.ajax.runAction('academy:events.Registration.register', {
            data: {
                eventId,
                participants,
            },
        }).then(
            (response) => {
                message.classList.remove('event-registration__message--error');
                message.textContent = 'Заявка № ' + response.data.registrationId + ' принята';
                submit.disabled = false;
            },
            (response) => {
                message.classList.add('event-registration__message--error');
                message.textContent = response.errors
                    .map((error) => error.message)
                    .join(', ');
                submit.disabled = false;
            }
        );
    });
});
