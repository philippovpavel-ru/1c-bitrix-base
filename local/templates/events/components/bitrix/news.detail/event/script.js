document.addEventListener('DOMContentLoaded', () => {
    BX.ajax.runAction('academy:events.Registration.register', {
        data: {
            eventId: 5,
            participants: ['Анна Смирнова', 'Игорь Белов'],
        },
    }).then(
        (response) => console.log(response.data.registrationId),
        (response) => console.log(response.errors.map((error) => error.message))
    );
});