(function () {
    'use strict';

    var buttons = document.querySelectorAll('.like-btn');

    if (!buttons.length) {
        return;
    }

    var csrfMeta = document.querySelector('meta[name="like-csrf"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    if (!csrfToken) {
        console.error('Like widget: CSRF token is missing');
        return;
    }

    for (var i = 0; i < buttons.length; i++) {
        initLikeButton(buttons[i]);
    }

    function initLikeButton(button) {
        var busy = false;
        var countElement = button.querySelector('.like-btn__count');

        if (!countElement) {
            return;
        }

        button.addEventListener('click', function (event) {
            event.preventDefault();

            if (busy) {
                return;
            }

            var id = button.getAttribute('data-id');

            if (!id) {
                return;
            }

            var action = button.classList.contains('like-btn--active')
                ? 'unlike'
                : 'like';

            busy = true;
            button.disabled = true;

            var xhr = new XMLHttpRequest();

            xhr.open('POST', '/ajax/like-handler.php', true);
            xhr.setRequestHeader(
                'Content-Type',
                'application/x-www-form-urlencoded; charset=UTF-8'
            );
            xhr.setRequestHeader(
                'X-Requested-With',
                'XMLHttpRequest'
            );

            xhr.timeout = 5000;

            xhr.onreadystatechange = function () {
                if (xhr.readyState !== XMLHttpRequest.DONE) {
                    return;
                }

                finishRequest();

                if (xhr.status < 200 || xhr.status >= 300) {
                    showError('Не удалось изменить лайк.');
                    return;
                }

                var data;

                try {
                    data = JSON.parse(xhr.responseText);
                } catch (error) {
                    console.error('Like widget: invalid JSON response', error);
                    showError('Сервер вернул некорректный ответ.');
                    return;
                }

                if (!data.success) {
                    showError(data.message || 'Не удалось изменить лайк.');
                    return;
                }

                countElement.textContent = String(data.count);

                button.classList.toggle(
                    'like-btn--active',
                    data.liked === true
                );

                button.setAttribute(
                    'aria-pressed',
                    data.liked ? 'true' : 'false'
                );
            };

            xhr.onerror = function () {
                finishRequest();
                showError('Ошибка сети. Попробуйте ещё раз.');
            };

            xhr.ontimeout = function () {
                finishRequest();
                showError('Сервер не ответил вовремя.');
            };

            var body =
                'id=' + encodeURIComponent(id) +
                '&action=' + encodeURIComponent(action) +
                '&csrf=' + encodeURIComponent(csrfToken);

            xhr.send(body);
        });

        function finishRequest() {
            busy = false;
            button.disabled = false;
        }

        function showError(message) {
            console.error('Like widget:', message);
        }
    }
})();