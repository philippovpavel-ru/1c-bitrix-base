window.AcademyEventsOrganizer = {
    gridId: 'academy_events_registrations',

    cancel(id) {
        BX.UI.Dialogs.MessageBox.confirm(
            'Отменить заявку № ' + id + '?',
            (messageBox) => BX.ajax.runAction('academy:events.Registration.cancel', { data: { id } })
                .then(
                    () => {
                        messageBox.close();
                        BX.Main.gridManager.getInstanceById(this.gridId).reload();
                    },
                    (response) => {
                        messageBox.close();
                        BX.UI.Dialogs.MessageBox.alert(response.errors.map((error) => error.message).join(', '));
                    }
                ),
            'Отменить заявку'
        );
    },

    open(id) {
        BX.SidePanel.Instance.open('academy-events-registration-' + id, {
            width: 600,
            cacheable: false,
            contentCallback: () => BX.ajax.runAction('academy:events.Registration.get', { data: { id } })
                .then((response) => {
                    const data = response.data;
                    const card = document.createElement('div');
                    card.className = 'academy-registration-card';
                    card.style.padding = '24px';

                    [
                        ['Заявка', '№ ' + data.ID],
                        ['Участник', data.NAME],
                        ['Email', data.EMAIL],
                        ['Мест', data.SEATS],
                        ['Статус', data.STATUS],
                    ].forEach(([label, value]) => {
                        const row = document.createElement('p');
                        row.textContent = label + ': ' + value;
                        card.append(row);
                    });

                    const noteWrap = document.createElement('div');
                    noteWrap.className = 'ui-ctl ui-ctl-textarea ui-ctl-w100';
                    noteWrap.style.marginTop = '16px';

                    const note = document.createElement('textarea');
                    note.className = 'ui-ctl-element';
                    note.name = 'note';
                    note.placeholder = 'Комментарий организатора';
                    note.value = data.UF_MANAGER_NOTE || '';
                    noteWrap.append(note);

                    const saveButton = document.createElement('button');
                    saveButton.type = 'button';
                    saveButton.className = 'ui-btn ui-btn-success';
                    saveButton.textContent = 'Сохранить';
                    saveButton.style.marginTop = '12px';
                    saveButton.addEventListener('click', () => {
                        BX.ajax.runAction('academy:events.Registration.saveNote', {
                            data: { id, note: note.value },
                        }).then(
                            () => BX.UI.Dialogs.MessageBox.alert('Комментарий сохранён'),
                            (result) => BX.UI.Dialogs.MessageBox.alert(
                                result.errors.map((error) => error.message).join(', ')
                            )
                        );
                    });

                    card.append(noteWrap);
                    card.append(saveButton);

                    return card;
                }),
        });
    },
};
