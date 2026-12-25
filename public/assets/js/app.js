// Простые улучшения интерфейса: подтверждение удаления и скрытие flash-сообщений.
document.addEventListener('DOMContentLoaded', function () {
    // Подтверждение опасных действий (формы с data-confirm)
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const message = form.getAttribute('data-confirm') || 'Вы уверены?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Автоматически скрываем уведомления через 6 секунд
    document.querySelectorAll('.alert').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.4s ease';
            alert.style.opacity = '0';
            setTimeout(function () {
                alert.remove();
            }, 400);
        }, 6000);
    });
});
