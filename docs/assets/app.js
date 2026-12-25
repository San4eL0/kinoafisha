(function () {
    'use strict';

    /* ---------------------------------------------------------------------
     * Константы и состояние
     * ------------------------------------------------------------------- */

    const STORAGE = {
        films: 'kinoafisha_films_v2',
        sessions: 'kinoafisha_sessions_v2',
        favorites: 'kinoafisha_favorites_v2',
        recent: 'kinoafisha_recent_v2',
        auth: 'kinoafisha_auth_v1',
        age: 'kinoafisha_birth_date_v1',
        logs: 'kinoafisha_error_log_v1',
        users: 'kinoafisha_users_v1'
    };

    const ADMIN = { login: 'admin', password: 'admin123' };
    const API_TOKEN = 'kinoafisha-api-token-2026';
    const AGE_RATINGS = [0, 6, 12, 16, 18];
    const FILM_POSTERS = {
        1: 'assets/img/poster-mayak.svg',
        2: 'assets/img/poster-space.svg',
        3: 'assets/img/poster-forest.svg',
        4: 'assets/img/poster-action.svg',
        5: 'assets/img/poster-drama.svg',
        6: 'assets/img/poster-comedy.svg'
    };
    const POSTER_FALLBACK = 'assets/img/poster-fallback.svg';

    const COMPLEX_SQL = `SELECT
    f.id,
    f.title,
    f.genre,
    f.age_rating,
    COUNT(s.id) AS sessions_count,
    ROUND(AVG(s.price), 2) AS avg_price,
    SUM(s.price) AS total_price_sum,
    MIN(s.starts_at) AS first_session,
    MAX(s.starts_at) AS last_session
FROM films f
INNER JOIN sessions s ON s.film_id = f.id
GROUP BY f.id, f.title, f.genre, f.age_rating
HAVING COUNT(s.id) >= 2 AND AVG(s.price) >= 300
ORDER BY sessions_count DESC, avg_price DESC;`;

    const SEED_FILMS = [
        { id: 1, title: 'Тайна старого маяка', genre: 'Детектив', duration_min: 112, age_rating: 12, description: 'Молодой журналист расследует исчезновение смотрителя маяка и находит старую карту.' },
        { id: 2, title: 'Космический рейс', genre: 'Фантастика', duration_min: 128, age_rating: 6, description: 'Экипаж исследовательского корабля отправляется к неизвестной планете.' },
        { id: 3, title: 'Лесные приключения', genre: 'Анимация', duration_min: 86, age_rating: 0, description: 'Весёлые зверята спасают лес от лесорубов и учатся дружбе.' },
        { id: 4, title: 'Последний рубеж', genre: 'Боевик', duration_min: 134, age_rating: 18, description: 'Отряд спецназа должен остановить контрабандистов на границе.' },
        { id: 5, title: 'Письма из прошлого', genre: 'Драма', duration_min: 118, age_rating: 16, description: 'История семьи, восстановленная по письмам, найденным на чердаке.' },
        { id: 6, title: 'Смешные каникулы', genre: 'Комедия', duration_min: 96, age_rating: 12, description: 'Две семьи случайно снимают один и тот же дом на летний отпуск.' }
    ];

    // [film_id, hall, dayOffset, time, price]
    const SEED_SESSION_ROWS = [
        [1, 'Зал 1', 0, '10:00', 350],
        [2, 'Зал 2', 0, '12:00', 420],
        [3, 'Зал 3', 0, '14:00', 280],
        [5, 'Зал 1', 0, '18:00', 450],
        [4, 'Зал 2', 0, '21:30', 550],
        [1, 'Зал 2', 1, '11:30', 380],
        [2, 'Зал 1', 1, '15:00', 450],
        [6, 'Зал 3', 1, '17:00', 300],
        [4, 'Зал 1', 1, '20:00', 600],
        [5, 'Зал 2', 1, '22:00', 480],
        [3, 'Зал 2', 2, '10:00', 270],
        [6, 'Зал 1', 2, '13:00', 320],
        [1, 'Зал 3', 2, '18:30', 400],
        [2, 'Зал 3', 2, '21:00', 470],
        [6, 'Зал 2', 3, '12:00', 310],
        [5, 'Зал 3', 3, '19:30', 500],
        [4, 'Зал 3', 4, '20:30', 580]
    ];

    let films = [];
    let sessions = [];
    let favorites = [];
    let recent = [];
    let logs = [];
    let users = [];
    let auth = null;
    let authTab = 'login';
    let birthDate = '';
    let sessionFilters = { date: '', genre: '', sort: 'time_asc' };
    let onlyFavorites = false;

    /* ---------------------------------------------------------------------
     * Утилиты DOM и форматирования
     * ------------------------------------------------------------------- */

    function $(selector, root) {
        return (root || document).querySelector(selector);
    }

    function $$(selector, root) {
        return Array.from((root || document).querySelectorAll(selector));
    }

    function esc(value) {
        return String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, function (ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function pad2(n) {
        return String(n).padStart(2, '0');
    }

    function addDays(days) {
        const d = new Date();
        d.setHours(0, 0, 0, 0);
        d.setDate(d.getDate() + days);
        return d;
    }

    function dateKey(d) {
        return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());
    }

    function todayKey() {
        return dateKey(new Date());
    }

    function tomorrowKey() {
        return dateKey(addDays(1));
    }

    function extractDate(value) {
        return String(value || '').slice(0, 10);
    }

    function formatDateTime(value) {
        const m = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
        return m ? m[3] + '.' + m[2] + '.' + m[1] + ' ' + m[4] + ':' + m[5] : String(value || '');
    }

    function formatPrice(value) {
        return Number(value).toLocaleString('ru-RU', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ₽';
    }

    function ageLabel(rating) {
        return Math.max(0, Number(rating)) + '+';
    }

    function nextId(list) {
        return list.reduce(function (max, item) { return Math.max(max, Number(item.id) || 0); }, 0) + 1;
    }

    function posterFor(film) {
        return FILM_POSTERS[Number(film.id)] || POSTER_FALLBACK;
    }

    function hashPassword(password) {
        let h = 2166136261;
        const value = 'kinoafisha:' + String(password);
        for (let i = 0; i < value.length; i++) {
            h ^= value.charCodeAt(i);
            h = Math.imul(h, 16777619);
        }
        return (h >>> 0).toString(16);
    }

    /* ---------------------------------------------------------------------
     * Хранилище и журнал ошибок
     * ------------------------------------------------------------------- */

    function rawLog(message, stack) {
        try {
            const arr = JSON.parse(localStorage.getItem(STORAGE.logs) || '[]');
            arr.unshift({
                time: new Date().toISOString(),
                message: String(message),
                stack: stack || ''
            });
            localStorage.setItem(STORAGE.logs, JSON.stringify(arr.slice(0, 100)));
        } catch (ignore) {
            /* невозможно записать даже лог */
        }
    }

    function logError(message, stack) {
        rawLog(message, stack);
        logs = readJson(STORAGE.logs, []) || [];
    }

    function readJson(key, fallback) {
        try {
            const raw = localStorage.getItem(key);
            return raw === null ? fallback : JSON.parse(raw);
        } catch (e) {
            rawLog('localStorage read error: ' + e.message, e.stack || '');
            return fallback;
        }
    }

    function writeJson(key, value) {
        try {
            localStorage.setItem(key, JSON.stringify(value));
            return true;
        } catch (e) {
            rawLog('localStorage write error: ' + e.message, e.stack || '');
            return false;
        }
    }

    function buildSeedSessions() {
        return SEED_SESSION_ROWS.map(function (row, index) {
            return {
                id: index + 1,
                film_id: row[0],
                hall: row[1],
                starts_at: dateKey(addDays(row[2])) + ' ' + row[3] + ':00',
                price: row[4]
            };
        });
    }

    function initData() {
        films = readJson(STORAGE.films, null);
        if (!Array.isArray(films)) {
            films = SEED_FILMS.map(function (f) { return Object.assign({}, f); });
            writeJson(STORAGE.films, films);
        }

        sessions = readJson(STORAGE.sessions, null);
        if (!Array.isArray(sessions)) {
            sessions = buildSeedSessions();
            writeJson(STORAGE.sessions, sessions);
        }

        favorites = (readJson(STORAGE.favorites, []) || []).map(Number);
        recent = (readJson(STORAGE.recent, []) || []).map(Number);
        logs = readJson(STORAGE.logs, []) || [];

        users = readJson(STORAGE.users, null);
        if (!Array.isArray(users) || !users.length) {
            users = [{
                id: 1,
                name: 'Администратор',
                email: 'admin@kinoafisha.local',
                login: 'admin',
                passwordHash: hashPassword('admin123'),
                phone: '',
                role: 'admin',
                createdAt: new Date().toISOString()
            }];
            writeJson(STORAGE.users, users);
        }

        auth = readJson(STORAGE.auth, null);
        if (auth && auth.role === 'admin' && !auth.userId) {
            const adminUser = users.find(function (u) { return u.role === 'admin'; });
            if (adminUser) {
                auth = { userId: adminUser.id, name: adminUser.name, login: adminUser.login, role: 'admin' };
                writeJson(STORAGE.auth, auth);
            }
        }
        if (auth && auth.userId) {
            const currentUser = users.find(function (u) { return Number(u.id) === Number(auth.userId); });
            if (!currentUser) {
                auth = null;
                localStorage.removeItem(STORAGE.auth);
            } else {
                auth = { userId: currentUser.id, name: currentUser.name, login: currentUser.login, role: currentUser.role };
            }
        }

        birthDate = localStorage.getItem(STORAGE.age) || '';

        if (!birthDate) {
            const match = document.cookie.match(/(?:^|;\s*)visitor_birth_date=([^;]+)/);
            if (match) {
                birthDate = decodeURIComponent(match[1]);
            }
        }
    }

    window.addEventListener('error', function (event) {
        logError(
            'JavaScript error: ' + (event.message || 'unknown'),
            event.error && event.error.stack ? event.error.stack : ''
        );
    });

    window.addEventListener('unhandledrejection', function (event) {
        const reason = event.reason;
        logError(
            'Unhandled rejection: ' + (reason && reason.message ? reason.message : String(reason)),
            reason && reason.stack ? reason.stack : ''
        );
    });

    /* ---------------------------------------------------------------------
     * Сессия, возрастной ценз, избранное
     * ------------------------------------------------------------------- */

    function calculateAge(birth) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(birth)) return null;
        const b = new Date(birth + 'T00:00:00');
        if (Number.isNaN(b.getTime())) return null;
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        b.setHours(0, 0, 0, 0);
        if (b > today) return null;
        let age = today.getFullYear() - b.getFullYear();
        const m = today.getMonth() - b.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < b.getDate())) {
            age--;
        }
        return age >= 0 && age <= 130 ? age : null;
    }

    function getViewerAge() {
        return birthDate ? calculateAge(birthDate) : null;
    }

    function canWatch(age, rating) {
        return age === null || age === undefined ? true : age >= Number(rating);
    }

    function setBirthDate(value) {
        const age = calculateAge(value);
        if (age === null) {
            toast('Укажите корректную дату рождения (не в будущем).', 'error');
            return false;
        }
        birthDate = value;
        localStorage.setItem(STORAGE.age, value);
        document.cookie = 'visitor_birth_date=' + encodeURIComponent(value) + '; path=/; max-age=2592000; SameSite=Lax';
        toast('Ваш возраст: ' + age + ' лет. Показ сеансов ограничен возрастным цензом.', 'success');
        return true;
    }

    function clearBirthDate() {
        birthDate = '';
        localStorage.removeItem(STORAGE.age);
        document.cookie = 'visitor_birth_date=; path=/; max-age=0; SameSite=Lax';
        toast('Возраст сброшен — показываются все сеансы.', 'info');
    }

    function toggleFavorite(id) {
        id = Number(id);
        let added = false;
        if (favorites.includes(id)) {
            favorites = favorites.filter(function (x) { return x !== id; });
            toast('Фильм удалён из избранного.', 'info');
        } else {
            favorites.push(id);
            added = true;
            toast('Фильм добавлен в избранное.', 'success');
        }
        writeJson(STORAGE.favorites, favorites);
        const modalOpen = !!$('#modal-root .modal');
        renderRoute();
        if (modalOpen) {
            openFilmDetail(id);
        } else if (added === false) {
            /* список уже перерисован */
        }
    }

    function markRecent(id) {
        id = Number(id);
        recent = [id].concat(recent.filter(function (x) { return x !== id; })).slice(0, 5);
        writeJson(STORAGE.recent, recent);
    }

    /* ---------------------------------------------------------------------
     * Авторизация и уведомления
     * ------------------------------------------------------------------- */

    function toast(message, type) {
        const root = $('#toast-root');
        if (!root) return;
        const el = document.createElement('div');
        el.className = 'toast toast-' + (type || 'info');
        el.textContent = message;
        root.appendChild(el);
        setTimeout(function () {
            el.style.transition = 'opacity 0.3s ease';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 320);
        }, 3600);
    }

    function setAuthTab(tab) {
        authTab = tab === 'register' ? 'register' : 'login';
        $$('[data-auth-tab]').forEach(function (btn) {
            const active = btn.dataset.authTab === authTab;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        $$('[data-auth-panel]').forEach(function (panel) {
            panel.hidden = panel.dataset.authPanel !== authTab;
        });
        const loginError = $('#login-error');
        const registerError = $('#register-error');
        if (loginError) loginError.hidden = true;
        if (registerError) registerError.hidden = true;
    }

    function handleLogin(event) {
        event.preventDefault();
        const login = $('#login-input').value.trim().toLowerCase();
        const password = $('#password-input').value;
        const errorBox = $('#login-error');
        const user = users.find(function (u) {
            return String(u.login).toLowerCase() === login || String(u.email).toLowerCase() === login;
        });

        if (user && user.passwordHash === hashPassword(password)) {
            auth = { userId: user.id, name: user.name, login: user.login, role: user.role };
            writeJson(STORAGE.auth, auth);
            if (errorBox) errorBox.hidden = true;
            showApp();
            toast('С возвращением, ' + user.name + '!', 'success');
        } else {
            if (errorBox) {
                errorBox.hidden = false;
                errorBox.textContent = 'Неверный логин или пароль. Демо-администратор: admin / admin123';
            }
        }
    }

    function handleRegister(event) {
        event.preventDefault();
        const name = ($('#reg-name').value || '').trim();
        const email = ($('#reg-email').value || '').trim().toLowerCase();
        const login = ($('#reg-login').value || '').trim().toLowerCase();
        const phone = ($('#reg-phone').value || '').trim();
        const password = $('#reg-password').value || '';
        const confirm = $('#reg-confirm').value || '';
        const errorBox = $('#register-error');
        const errors = [];

        if (name.length < 2) errors.push('Укажите имя (минимум 2 символа).');
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.push('Укажите корректный email.');
        if (!/^[a-z0-9_]{3,20}$/.test(login)) errors.push('Логин: 3–20 символов, латиница, цифры и _.');
        if (password.length < 6) errors.push('Пароль должен содержать минимум 6 символов.');
        if (password !== confirm) errors.push('Пароли не совпадают.');
        if (users.some(function (u) { return String(u.login).toLowerCase() === login; })) errors.push('Такой логин уже занят.');
        if (users.some(function (u) { return String(u.email).toLowerCase() === email; })) errors.push('Этот email уже зарегистрирован.');

        if (errors.length) {
            if (errorBox) {
                errorBox.hidden = false;
                errorBox.textContent = errors.join(' ');
            }
            return;
        }

        const newUser = {
            id: users.reduce(function (max, u) { return Math.max(max, Number(u.id) || 0); }, 0) + 1,
            name: name,
            email: email,
            login: login,
            phone: phone,
            passwordHash: hashPassword(password),
            role: 'user',
            createdAt: new Date().toISOString()
        };
        users.push(newUser);
        writeJson(STORAGE.users, users);
        auth = { userId: newUser.id, name: newUser.name, login: newUser.login, role: newUser.role };
        writeJson(STORAGE.auth, auth);
        if (errorBox) errorBox.hidden = true;
        event.target.reset();
        setAuthTab('login');
        showApp();
        toast('Аккаунт создан. Добро пожаловать, ' + newUser.name + '!', 'success');
    }

    function loginGuest() {
        auth = { role: 'guest', name: 'Гость' };
        writeJson(STORAGE.auth, auth);
        showApp();
        toast('Вы вошли как гость — доступен просмотр, избранное и расчёт возраста.', 'info');
    }

    function logout() {
        auth = null;
        localStorage.removeItem(STORAGE.auth);
        closeModal();
        setAuthTab('login');
        history.replaceState(null, '', '#/home');
        showLogin();
    }

    function isAdmin() {
        return !!(auth && auth.role === 'admin');
    }

    function requireAdmin() {
        if (!isAdmin()) {
            toast('Требуются права администратора. Войдите как admin / admin123.', 'error');
            return false;
        }
        return true;
    }

    function showLogin() {
        $('#app-screen').hidden = true;
        $('#login-screen').hidden = false;
        closeModal();
        setAuthTab(authTab || 'login');
        const errorBox = $('#login-error');
        if (errorBox) errorBox.hidden = true;
        const registerError = $('#register-error');
        if (registerError) registerError.hidden = true;
    }

    function showApp() {
        $('#login-screen').hidden = true;
        $('#app-screen').hidden = false;
        if (!location.hash) {
            history.replaceState(null, '', '#/home');
        }
        renderRoute();
    }

    /* ---------------------------------------------------------------------
     * Модальные окна и общие элементы
     * ------------------------------------------------------------------- */

    function openModal(html) {
        const root = $('#modal-root');
        root.innerHTML = '<div class="modal-backdrop" data-action="modal-backdrop">' +
            '<div class="modal" role="dialog" aria-modal="true">' + html + '</div></div>';
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        const root = $('#modal-root');
        if (root) root.innerHTML = '';
        document.body.style.overflow = '';
    }

    function currentRoute() {
        const raw = (location.hash || '').replace(/^#\/?/, '');
        const allowed = ['home', 'sessions', 'films', 'stats', 'api', 'logs', 'about'];
        return allowed.includes(raw) ? raw : 'home';
    }

    function updateHeader() {
        const age = getViewerAge();
        const ageBadge = $('#age-badge');
        if (ageBadge) {
            if (age !== null) {
                ageBadge.hidden = false;
                ageBadge.textContent = 'Возраст: ' + age + ' лет';
            } else {
                ageBadge.hidden = true;
            }
        }
        const favBadge = $('#fav-badge');
        if (favBadge) favBadge.textContent = '★ ' + favorites.length;
        const userBadge = $('#user-badge');
        const avatar = $('#user-avatar');
        if (userBadge && auth) {
            if (auth.role === 'admin') {
                userBadge.textContent = 'Администратор';
                userBadge.className = 'pill pill-admin';
            } else if (auth.role === 'user') {
                userBadge.textContent = auth.name || 'Пользователь';
                userBadge.className = 'pill pill-user';
            } else {
                userBadge.textContent = 'Гость';
                userBadge.className = 'pill';
            }
            if (avatar) {
                const label = auth.name || auth.role || '?';
                avatar.textContent = label.trim().charAt(0).toUpperCase() || '?';
            }
        }
        const route = currentRoute();
        $$('#main-nav a').forEach(function (a) {
            a.classList.toggle('active', a.dataset.route === route);
        });
    }

    function agePanelHtml() {
        const age = getViewerAge();
        return '<div class="age-panel">' +
            '<form class="age-form" data-form="age">' +
            '<label for="birth-date">Дата рождения (расчёт возрастного ценза):</label>' +
            '<input id="birth-date" name="birth_date" type="date" max="' + todayKey() + '" value="' + esc(birthDate) + '" required>' +
            '<button class="btn btn-sm" type="submit">Рассчитать возраст</button>' +
            '</form>' +
            '<div class="age-info">' +
            (age !== null
                ? 'Ваш возраст: <b>' + age + '</b> лет. Показываются сеансы, допустимые по возрастному цензу. ' +
                  '<button type="button" class="btn-link" data-action="clear-age">Сбросить</button>'
                : 'Возраст не указан — показываются все сеансы.') +
            '</div></div>';
    }

    function filmTitleCell(film) {
        return '<div class="film-cell">' +
            '<img class="film-thumb" src="' + esc(posterFor(film)) + '" alt="">' +
            '<div><button type="button" class="btn-link" data-action="view-film" data-id="' + Number(film.id) + '">' +
            '<strong>' + esc(film.title) + '</strong></button>' +
            '<div class="muted small">' + esc(film.genre) + ' · ' + Number(film.duration_min) + ' мин</div></div></div>';
    }

    /* ---------------------------------------------------------------------
     * Фильтрация сеансов
     * ------------------------------------------------------------------- */

    function getFilteredSessions() {
        const age = getViewerAge();
        let list = sessions.map(function (s) {
            const film = films.find(function (f) { return Number(f.id) === Number(s.film_id); });
            return film ? Object.assign({}, s, { film: film }) : null;
        }).filter(Boolean);

        if (sessionFilters.date) {
            list = list.filter(function (s) { return extractDate(s.starts_at) === sessionFilters.date; });
        }
        if (sessionFilters.genre) {
            list = list.filter(function (s) { return s.film.genre === sessionFilters.genre; });
        }

        const total = list.length;
        let hidden = 0;
        if (age !== null) {
            list = list.filter(function (s) { return canWatch(age, s.film.age_rating); });
            hidden = total - list.length;
        }

        const sorters = {
            time_asc: function (a, b) { return String(a.starts_at).localeCompare(String(b.starts_at)); },
            time_desc: function (a, b) { return String(b.starts_at).localeCompare(String(a.starts_at)); },
            price_asc: function (a, b) { return Number(a.price) - Number(b.price); },
            price_desc: function (a, b) { return Number(b.price) - Number(a.price); }
        };
        list.sort(sorters[sessionFilters.sort] || sorters.time_asc);
        return { list: list, hidden: hidden, total: total };
    }

    /* ---------------------------------------------------------------------
     * Представления (views)
     * ------------------------------------------------------------------- */

    function viewHome() {
        const age = getViewerAge();
        let upcoming = sessions.map(function (s) {
            const film = films.find(function (f) { return Number(f.id) === Number(s.film_id); });
            return film ? Object.assign({}, s, { film: film }) : null;
        }).filter(function (s) {
            return s && extractDate(s.starts_at) >= todayKey();
        });
        upcoming.sort(function (a, b) { return String(a.starts_at).localeCompare(String(b.starts_at)); });

        let hidden = 0;
        if (age !== null) {
            const before = upcoming.length;
            upcoming = upcoming.filter(function (s) { return canWatch(age, s.film.age_rating); });
            hidden = before - upcoming.length;
        }
        const shown = upcoming.slice(0, 8);

        const rows = shown.map(function (s) {
            return '<tr>' +
                '<td>' + filmTitleCell(s.film) + '</td>' +
                '<td>' + esc(formatDateTime(s.starts_at)) + '</td>' +
                '<td>' + esc(s.hall) + '</td>' +
                '<td>' + esc(formatPrice(s.price)) + '</td>' +
                '<td><span class="badge badge-age">' + esc(ageLabel(s.film.age_rating)) + '</span></td>' +
                '</tr>';
        }).join('');

        const recentFilms = recent.map(function (id) {
            return films.find(function (f) { return Number(f.id) === Number(id); });
        }).filter(Boolean);

        const recentHtml = recentFilms.length ? '<h2>Недавно просмотренные</h2><div class="cards">' +
            recentFilms.map(function (f) {
                return '<button type="button" class="stat-card" data-action="view-film" data-id="' + Number(f.id) + '" style="text-align:left;cursor:pointer;color:inherit;">' +
                    '<div class="value" style="font-size:1rem;">' + esc(f.title) + '</div>' +
                    '<div class="label">' + esc(f.genre) + ' · ' + esc(ageLabel(f.age_rating)) + '</div>' +
                    '</button>';
            }).join('') + '</div>' : '';

        const posterStrip = '<div class="poster-strip">' + films.slice().sort(function (a, b) {
            return Number(a.id) - Number(b.id);
        }).map(function (f) {
            return '<button type="button" class="poster-tile" data-action="view-film" data-id="' + Number(f.id) + '">' +
                '<img src="' + esc(posterFor(f)) + '" alt="' + esc(f.title) + '" loading="lazy">' +
                '<span class="poster-caption">' + esc(f.title) + '</span></button>';
        }).join('') + '</div>';

        return '<section class="hero">' +
            '<h1>Киноафиша</h1>' +
            '<p class="muted">Фильмы и сеансы кинотеатра. Возрастной ценз рассчитывается по дате рождения, сеансы фильтруются по дате и жанру.</p>' +
            '<div class="head-actions">' +
            '<a class="btn btn-primary" href="#/sessions">Все сеансы</a>' +
            '<a class="btn btn-outline" href="#/films">Все фильмы</a>' +
            '<a class="btn btn-outline" href="#/stats">Статистика</a>' +
            '</div></section>' +
            agePanelHtml() +
            '<h2>Афиша фильмов</h2>' + posterStrip +
            (hidden > 0 ? '<div class="notice">Скрыто сеансов по возрастному цензу: <b>' + hidden + '</b>.</div>' : '') +
            '<h2>Ближайшие сеансы</h2>' +
            (shown.length
                ? '<div class="table-wrap"><table><thead><tr><th>Фильм</th><th>Дата и время</th><th>Зал</th><th>Цена</th><th>Ценз</th></tr></thead><tbody>' + rows + '</tbody></table></div>'
                : '<div class="empty">Ближайших сеансов нет' + (age !== null ? ' с учётом вашего возраста' : '') + '.</div>') +
            recentHtml;
    }

    function viewSessions() {
        const result = getFilteredSessions();
        const list = result.list;

        const genres = Array.from(new Set(films.map(function (f) { return f.genre; }))).sort(function (a, b) {
            return String(a).localeCompare(String(b), 'ru');
        });
        const sortOptions = [
            ['time_asc', 'Сначала ранние'],
            ['time_desc', 'Сначала поздние'],
            ['price_asc', 'Цена: по возрастанию'],
            ['price_desc', 'Цена: по убыванию']
        ].map(function (pair) {
            return '<option value="' + pair[0] + '"' + (sessionFilters.sort === pair[0] ? ' selected' : '') + '>' + pair[1] + '</option>';
        }).join('');
        const genreOptions = '<option value="">Все жанры</option>' + genres.map(function (g) {
            return '<option value="' + esc(g) + '"' + (sessionFilters.genre === g ? ' selected' : '') + '>' + esc(g) + '</option>';
        }).join('');

        const rows = list.map(function (s) {
            const actions = isAdmin()
                ? '<button type="button" class="btn btn-sm" data-action="edit-session" data-id="' + Number(s.id) + '">Изменить</button>' +
                  '<button type="button" class="btn btn-sm btn-danger" data-action="delete-session" data-id="' + Number(s.id) + '">Удалить</button>'
                : '<span class="muted">—</span>';
            return '<tr>' +
                '<td>' + filmTitleCell(s.film) + '</td>' +
                '<td>' + esc(formatDateTime(s.starts_at)) + '</td>' +
                '<td>' + esc(s.hall) + '</td>' +
                '<td>' + esc(formatPrice(s.price)) + '</td>' +
                '<td><span class="badge badge-age">' + esc(ageLabel(s.film.age_rating)) + '</span></td>' +
                '<td class="actions">' + actions + '</td>' +
                '</tr>';
        }).join('');

        return '<div class="page-head"><div><h1>Сеансы</h1>' +
            '<p class="muted">Фильтр по дате и жанру, сортировка по времени и цене, учёт возрастного ценза.</p></div>' +
            '<div class="head-actions">' +
            (isAdmin() ? '<button type="button" class="btn btn-success" data-action="new-session">+ Добавить сеанс</button>' : '') +
            '<a class="btn btn-outline" href="#/films">Фильмы</a></div></div>' +
            agePanelHtml() +
            '<form class="filter-form" data-form="session-filters">' +
            '<div class="field"><label for="filter-date">Дата сеанса</label>' +
            '<input id="filter-date" name="date" type="date" value="' + esc(sessionFilters.date) + '"></div>' +
            '<div class="field"><label for="filter-genre">Жанр</label>' +
            '<select id="filter-genre" name="genre">' + genreOptions + '</select></div>' +
            '<div class="field"><label for="filter-sort">Сортировка</label>' +
            '<select id="filter-sort" name="sort">' + sortOptions + '</select></div>' +
            '<div class="btn-row">' +
            '<button type="submit" class="btn btn-primary">Применить</button>' +
            '<button type="button" class="btn btn-outline" data-action="set-filter-date" data-date="">Сбросить</button>' +
            '</div></form>' +
            '<div class="head-actions" style="margin-bottom:12px;">' +
            '<button type="button" class="btn btn-sm btn-outline" data-action="set-filter-date" data-date="' + todayKey() + '">Сегодня</button>' +
            '<button type="button" class="btn btn-sm btn-outline" data-action="set-filter-date" data-date="' + tomorrowKey() + '">Завтра</button>' +
            '</div>' +
            (result.hidden > 0 ? '<div class="notice">Скрыто сеансов по возрастному цензу: <b>' + result.hidden + '</b>.</div>' : '') +
            (list.length
                ? '<div class="table-wrap"><table><thead><tr><th>Фильм</th><th>Дата и время</th><th>Зал</th><th>Цена</th><th>Ценз</th><th>Действия</th></tr></thead><tbody>' + rows + '</tbody></table></div>'
                : '<div class="empty">Сеансов по заданным условиям не найдено.</div>');
    }

    function viewFilms() {
        const age = getViewerAge();
        const totalOnPage = films.length;
        let list = films.map(function (f) {
            return Object.assign({}, f, {
                sessions_count: sessions.filter(function (s) { return Number(s.film_id) === Number(f.id); }).length
            });
        });
        if (onlyFavorites) {
            list = list.filter(function (f) { return favorites.includes(Number(f.id)); });
        }
        list.sort(function (a, b) { return String(a.title).localeCompare(String(b.title), 'ru'); });

        const cards = list.map(function (f) {
            const isFav = favorites.includes(Number(f.id));
            const allowed = canWatch(age, f.age_rating);
            const adminActions = isAdmin()
                ? '<button type="button" class="btn btn-sm" data-action="edit-film" data-id="' + Number(f.id) + '">Изменить</button>' +
                  '<button type="button" class="btn btn-sm btn-danger" data-action="delete-film" data-id="' + Number(f.id) + '">Удалить</button>'
                : '';
            return '<article class="film-card">' +
                '<button type="button" class="film-poster" data-action="view-film" data-id="' + Number(f.id) + '" aria-label="Открыть фильм ' + esc(f.title) + '">' +
                '<img src="' + esc(posterFor(f)) + '" alt="' + esc(f.title) + '" loading="lazy">' +
                '<span class="badge badge-age">' + esc(ageLabel(f.age_rating)) + '</span></button>' +
                '<div class="film-body">' +
                '<button type="button" class="btn-link film-title" data-action="view-film" data-id="' + Number(f.id) + '">' + esc(f.title) + '</button>' +
                '<div class="film-meta muted small">' + esc(f.genre) + ' · ' + Number(f.duration_min) + ' мин · ' + Number(f.sessions_count) + ' сеансов</div>' +
                '<div class="film-tags">' +
                (age !== null && !allowed ? '<span class="badge badge-error">недоступен по возрасту</span>' : '') +
                '</div>' +
                '<div class="film-actions">' +
                '<button type="button" class="btn btn-sm ' + (isFav ? 'btn-success' : 'btn-outline') + '" data-action="toggle-favorite" data-id="' + Number(f.id) + '">' +
                (isFav ? '★ В избранном' : '☆ В избранное') + '</button>' + adminActions +
                '</div></div></article>';
        }).join('');

        return '<div class="page-head"><div><h1>Фильмы</h1>' +
            '<p class="muted">Афиша с постерами. Избранное и недавно просмотренные хранятся в браузере (аналог сессий и cookies).</p></div>' +
            '<div class="head-actions">' +
            '<button type="button" class="btn ' + (onlyFavorites ? 'btn-outline' : '') + '" data-action="toggle-favorites-filter" data-mode="all">Все фильмы</button>' +
            '<button type="button" class="btn ' + (onlyFavorites ? '' : 'btn-outline') + '" data-action="toggle-favorites-filter" data-mode="favorites">Избранное (' + favorites.length + ')</button>' +
            (isAdmin() ? '<button type="button" class="btn btn-success" data-action="new-film">+ Добавить фильм</button>' : '') +
            '</div></div>' +
            agePanelHtml() +
            (list.length
                ? '<div class="film-grid">' + cards + '</div>'
                : '<div class="empty">' + (onlyFavorites ? 'В избранном пока нет фильмов.' : 'Фильмов пока нет.') + '</div>') +
            (onlyFavorites && totalOnPage > 0 ? '<p class="muted small" style="margin-top:10px;">Показаны только избранные фильмы. Всего фильмов: ' + totalOnPage + '.</p>' : '');
    }

    function computeStats() {
        const map = new Map();
        films.forEach(function (f) {
            map.set(Number(f.id), {
                id: Number(f.id), title: f.title, genre: f.genre, age_rating: Number(f.age_rating),
                sessions_count: 0, sum: 0, min: null, max: null
            });
        });
        sessions.forEach(function (s) {
            const row = map.get(Number(s.film_id));
            if (!row) return;
            row.sessions_count += 1;
            row.sum += Number(s.price);
            if (!row.min || String(s.starts_at) < row.min) row.min = String(s.starts_at);
            if (!row.max || String(s.starts_at) > row.max) row.max = String(s.starts_at);
        });
        let arr = Array.from(map.values()).map(function (r) {
            return Object.assign({}, r, {
                avg_price: r.sessions_count ? r.sum / r.sessions_count : 0,
                total_price_sum: r.sum
            });
        });
        arr = arr.filter(function (r) { return r.sessions_count >= 2 && r.avg_price >= 300; });
        arr.sort(function (a, b) {
            return b.sessions_count - a.sessions_count || b.avg_price - a.avg_price;
        });
        return arr;
    }

    function viewStats() {
        const stats = computeStats();
        const rows = stats.map(function (r) {
            return '<tr><td>' + Number(r.id) + '</td><td>' + esc(r.title) + '</td><td>' + esc(r.genre) + '</td>' +
                '<td><span class="badge badge-age">' + esc(ageLabel(r.age_rating)) + '</span></td>' +
                '<td>' + Number(r.sessions_count) + '</td>' +
                '<td>' + esc(formatPrice(r.avg_price)) + '</td>' +
                '<td>' + esc(formatPrice(r.total_price_sum)) + '</td>' +
                '<td class="small">' + esc(formatDateTime(r.min)) + '<br>' + esc(formatDateTime(r.max)) + '</td></tr>';
        }).join('');

        const byDate = {};
        sessions.forEach(function (s) {
            const d = extractDate(s.starts_at);
            if (!byDate[d]) byDate[d] = { date: d, count: 0, sum: 0, films: new Set() };
            byDate[d].count += 1;
            byDate[d].sum += Number(s.price);
            byDate[d].films.add(Number(s.film_id));
        });
        const dateRows = Object.values(byDate).sort(function (a, b) { return a.date.localeCompare(b.date); }).map(function (d) {
            return '<tr><td>' + esc(formatDateTime(d.date)) + '</td><td>' + d.count + '</td><td>' + d.films.size + '</td><td>' + esc(formatPrice(d.sum / d.count)) + '</td></tr>';
        }).join('');

        const totalSessions = sessions.length;
        const totalFilms = films.length;
        const minPrice = totalSessions ? Math.min.apply(null, sessions.map(function (s) { return Number(s.price); })) : 0;
        const maxPrice = totalSessions ? Math.max.apply(null, sessions.map(function (s) { return Number(s.price); })) : 0;

        return '<div class="page-head"><div><h1>Статистика</h1>' +
            '<p class="muted">Аналог сложного SQL-запроса: JOIN films + sessions, GROUP BY, HAVING, агрегатные функции.</p></div></div>' +
            '<div class="cards">' +
            '<div class="stat-card"><div class="value">' + totalFilms + '</div><div class="label">Фильмов</div></div>' +
            '<div class="stat-card"><div class="value">' + totalSessions + '</div><div class="label">Сеансов</div></div>' +
            '<div class="stat-card"><div class="value">' + esc(formatPrice(minPrice)) + '</div><div class="label">Минимальная цена</div></div>' +
            '<div class="stat-card"><div class="value">' + esc(formatPrice(maxPrice)) + '</div><div class="label">Максимальная цена</div></div>' +
            '</div>' +
            '<h2>Сводка по фильмам (условия: сеансов ≥ 2 и средняя цена ≥ 300 ₽)</h2>' +
            (stats.length
                ? '<div class="table-wrap"><table><thead><tr><th>ID</th><th>Фильм</th><th>Жанр</th><th>Ценз</th><th>Сеансов</th><th>Средняя цена</th><th>Сумма</th><th>Первый / последний</th></tr></thead><tbody>' + rows + '</tbody></table></div>'
                : '<div class="empty">Нет фильмов, удовлетворяющих условиям HAVING.</div>') +
            '<h2>Сводка по датам</h2>' +
            '<div class="table-wrap"><table><thead><tr><th>Дата</th><th>Сеансов</th><th>Фильмов</th><th>Средняя цена</th></tr></thead><tbody>' + dateRows + '</tbody></table></div>' +
            '<h2>Текст SQL-запроса</h2>' +
            '<pre class="code-block">' + esc(COMPLEX_SQL) + '</pre>' +
            '<p class="muted small" style="margin-top:10px;">Исходный запрос и дамп БД находятся в файлах <code>sql/dump.sql</code> и <code>sql_dump.sql</code> репозитория.</p>';
    }

    function viewApi() {
        return '<div class="page-head"><div><h1>REST API — макет для GitHub Pages</h1>' +
            '<p class="muted">В PHP-версии проект отдаёт JSON через <code>/api/...</code> и проверяет <code>Authorization: Bearer token</code>.</p></div></div>' +
            '<div class="panel">' +
            '<p>На GitHub Pages нет серверного PHP, поэтому этот раздел — <b>клиентский макет API</b>: токен проверяется в браузере, а данные берутся из localStorage. В настоящем PHP-проекте проверка токена выполняется на сервере в <code>ApiController</code>.</p>' +
            '<form data-form="api-form">' +
            '<div class="api-bar">' +
            '<div class="field"><label for="api-token">Токен (Authorization: Bearer ...)</label>' +
            '<input id="api-token" name="token" type="text" value="' + esc(API_TOKEN) + '" autocomplete="off"></div>' +
            '<div class="field"><label for="api-endpoint">Эндпоинт (метод GET)</label>' +
            '<select id="api-endpoint" name="endpoint">' +
            '<option value="films">GET /api/films</option>' +
            '<option value="sessions">GET /api/sessions</option>' +
            '<option value="stats">GET /api/stats</option>' +
            '</select></div>' +
            '<button type="submit" class="btn btn-primary">Выполнить запрос</button>' +
            '</div></form>' +
            '<pre id="api-response">Нажмите «Выполнить запрос» — ответ появится здесь.</pre>' +
            '<h3 style="margin-top:18px;">Статические JSON-файлы</h3>' +
            '<p class="muted small">Для прямого просмотра в <code>docs/api/</code> лежат моки: ' +
            '<a href="api/films.json" target="_blank" rel="noopener">films.json</a>, ' +
            '<a href="api/sessions.json" target="_blank" rel="noopener">sessions.json</a>, ' +
            '<a href="api/stats.json" target="_blank" rel="noopener">stats.json</a>.</p>' +
            '<p class="muted small">Демо-токен: <code>' + esc(API_TOKEN) + '</code>. Неверный токен вернёт 401, метод не GET в PHP-версии вернёт 405.</p>' +
            '</div>';
    }

    function viewLogs() {
        const entries = readJson(STORAGE.logs, []) || [];
        const htmlEntries = entries.map(function (entry) {
            const stack = entry.stack ? '<details><summary>Stack trace</summary><pre>' + esc(entry.stack) + '</pre></details>' : '';
            return '<div class="log-entry">' +
                '<div class="log-time">' + esc(formatDateTime(entry.time ? entry.time.replace('T', ' ').slice(0, 19) : '')) + '</div>' +
                '<div class="log-message">' + esc(entry.message) + '</div>' + stack + '</div>';
        }).join('');

        return '<div class="page-head"><div><h1>Журнал ошибок</h1>' +
            '<p class="muted">Аналог <code>logs/error.log</code>: ошибки и stack trace сохраняются в localStorage и не показываются пользователю как трассировка.</p></div>' +
            '<div class="head-actions">' +
            '<button type="button" class="btn btn-danger" data-action="simulate-error">Смоделировать ошибку 500</button>' +
            '<button type="button" class="btn btn-outline" data-action="clear-logs">Очистить журнал</button>' +
            '</div></div>' +
            '<div class="notice">Нажмите «Смоделировать ошибку 500» — появится общее сообщение об ошибке, а подробности (включая stack trace) попадут в этот журнал.</div>' +
            (entries.length ? htmlEntries : '<div class="empty">Журнал ошибок пуст.</div>');
    }

    function viewAbout() {
        return '<div class="page-head"><div><h1>О проекте и отступлении от задания</h1>' +
            '<p class="muted">Почему часть требований реализована в браузере, а не на PHP/MySQL.</p></div>' +
            '<div class="head-actions"><button type="button" class="btn btn-danger" data-action="reset-demo">Сбросить демо-данные</button></div></div>' +
            '<div class="panel">' +
            '<div class="about-section"><h2>Почему GitHub Pages</h2>' +
            '<p>Исходное задание требует <b>PHP 8.x + MySQL + MVC</b> и виртуальный хостинг. GitHub Pages — это <b>статический</b> хостинг: он отдаёт только HTML/CSS/JS и не выполняет PHP и не предоставляет MySQL. Поэтому на Pages невозможно запустить оригинальный backend (PDO, сессии, серверные маршруты, REST API с проверкой заголовка).</p>' +
            '<p>По решению в чате проект был переведён на GitHub Pages как демо-стенд. Оригинальная PHP/MySQL-реализация <b>сохранена в репозитории</b>: папки <code>app/</code>, <code>public/</code>, <code>views/</code>, <code>config/</code>, файлы <code>sql/dump.sql</code> и <code>sql_dump.sql</code>, ветка <code>feature/api</code> с REST API. Её можно развернуть на любом PHP/MySQL-хостинге.</p></div>' +
            '<div class="about-section"><h2>Что сделано в демо-версии</h2>' +
            '<ul class="about-list">' +
            '<li><b>Регистрация и вход:</b> рабочая регистрация новых пользователей и вход по логину/email; демо-администратор <code>admin / admin123</code> подставлен, есть вход гостем в один клик.</li>' +
            '<li><b>CRUD:</b> фильмы и сеансы создаются, читаются, редактируются и удаляются; данные сохраняются в <code>localStorage</code>.</li>' +
            '<li><b>Бизнес-логика варианта 9:</b> точный расчёт возраста по дате рождения, возрастной ценз (скрытие недоступных сеансов), фильтр по дате, жанру и сортировка.</li>' +
            '<li><b>Сессии/cookies (аналог):</b> дата рождения в localStorage и cookie <code>visitor_birth_date</code>, избранное, недавно просмотренные, роль пользователя.</li>' +
            '<li><b>REST API:</b> клиентский макет эндпоинтов с проверкой Bearer-токена и статические JSON-файлы; серверный API с PDO остался в PHP-версии.</li>' +
            '<li><b>Ошибки:</b> кастомный обработчик пишет stack trace в журнал (localStorage), пользователю показывается общее сообщение 500.</li>' +
            '<li><b>Статистика:</b> аналог сложного SQL-запроса с JOIN + GROUP BY + HAVING; исходный SQL приведён на странице «Статистика».</li>' +
            '</ul></div>' +
            '<div class="about-section"><h2>Отличия от условий экзамена</h2>' +
            '<ul class="about-list">' +
            '<li>MySQL и PDO заменены на localStorage и стартовые массивы данных в JS.</li>' +
            '<li>PHP-контроллеры, роутер и сессии заменены клиентской логикой на JavaScript (страницы-разделы SPA).</li>' +
            '<li>Серверный REST API и проверка заголовка Authorization заменены макетом в браузере.</li>' +
            '<li><code>logs/error.log</code> заменён журналом ошибок в localStorage.</li>' +
            '<li>Регистрация и вход работают локально в браузере (localStorage), без серверной БД и сессий; пароли хранятся в виде хеша.</li>' +
            '</ul>' +
            '<p class="muted small">Подробное объяснение — в файле <code>DEVIATIONS.md</code> репозитория и в <code>README.md</code>.</p></div>' +
            '<div class="about-section"><h2>Где смотреть оригинальный PHP-проект</h2>' +
            '<p><a href="https://github.com/San4eL0/kinoafisha" target="_blank" rel="noopener">https://github.com/San4eL0/kinoafisha</a> — ветки <code>main</code> и <code>feature/api</code>, исходники PHP MVC, SQL-дамп и инструкция по развёртыванию на PHP/MySQL-хостинге.</p></div>' +
            '</div>';
    }

    function renderRoute() {
        if (!auth) {
            showLogin();
            return;
        }
        updateHeader();
        const root = $('#view-root');
        if (!root) return;
        switch (currentRoute()) {
            case 'sessions': root.innerHTML = viewSessions(); break;
            case 'films': root.innerHTML = viewFilms(); break;
            case 'stats': root.innerHTML = viewStats(); break;
            case 'api': root.innerHTML = viewApi(); break;
            case 'logs': root.innerHTML = viewLogs(); break;
            case 'about': root.innerHTML = viewAbout(); break;
            default: root.innerHTML = viewHome();
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    /* ---------------------------------------------------------------------
     * Модальные формы CRUD
     * ------------------------------------------------------------------- */

    function openFilmDetail(id) {
        const film = films.find(function (f) { return Number(f.id) === Number(id); });
        if (!film) {
            toast('Фильм не найден.', 'error');
            return;
        }
        markRecent(film.id);
        updateHeader();

        const age = getViewerAge();
        const allowed = canWatch(age, film.age_rating);
        const filmSessions = sessions.filter(function (s) { return Number(s.film_id) === Number(film.id); })
            .sort(function (a, b) { return String(a.starts_at).localeCompare(String(b.starts_at)); });
        const rows = filmSessions.map(function (s) {
            return '<tr><td>' + esc(formatDateTime(s.starts_at)) + '</td><td>' + esc(s.hall) + '</td><td>' + esc(formatPrice(s.price)) + '</td>' +
                '<td>' + (allowed ? '<span class="badge badge-success">Доступен</span>' : '<span class="badge badge-error">Недоступен по возрасту</span>') + '</td></tr>';
        }).join('');

        const isFav = favorites.includes(Number(film.id));
        openModal(
            '<div class="modal-header"><div><h2>' + esc(film.title) + '</h2>' +
            '<div class="muted small">' + esc(film.genre) + ' · ' + Number(film.duration_min) + ' мин · ' +
            '<span class="badge badge-age">' + esc(ageLabel(film.age_rating)) + '</span> ' +
            (allowed ? '<span class="badge badge-success">доступен</span>' : '<span class="badge badge-error">недоступен по возрасту</span>') +
            '</div></div><button type="button" class="modal-close" data-action="close-modal" aria-label="Закрыть">×</button></div>' +
            (film.description ? '<div class="description">' + esc(film.description) + '</div>' : '') +
            '<h3>Сеансы фильма</h3>' +
            (filmSessions.length
                ? '<div class="table-wrap"><table><thead><tr><th>Дата и время</th><th>Зал</th><th>Цена</th><th>Доступ</th></tr></thead><tbody>' + rows + '</tbody></table></div>'
                : '<div class="empty">Сеансов пока нет.</div>') +
            '<div class="form-actions">' +
            '<button type="button" class="btn ' + (isFav ? 'btn-success' : 'btn-outline') + '" data-action="toggle-favorite" data-id="' + Number(film.id) + '">' +
            (isFav ? '★ В избранном' : '☆ В избранное') + '</button>' +
            (isAdmin() ? '<button type="button" class="btn" data-action="edit-film" data-id="' + Number(film.id) + '">Изменить фильм</button>' : '') +
            '<button type="button" class="btn btn-outline" data-action="close-modal">Закрыть</button>' +
            '</div>'
        );
    }

    function openFilmForm(id) {
        if (!requireAdmin()) return;
        const film = id ? films.find(function (f) { return Number(f.id) === Number(id); }) : null;
        const initial = film || { id: '', title: '', genre: '', duration_min: 90, age_rating: 0, description: '' };
        const ageOptions = AGE_RATINGS.map(function (r) {
            return '<option value="' + r + '"' + (Number(initial.age_rating) === r ? ' selected' : '') + '>' + ageLabel(r) + '</option>';
        }).join('');

        openModal(
            '<div class="modal-header"><h2>' + (film ? 'Редактирование фильма' : 'Добавление фильма') + '</h2>' +
            '<button type="button" class="modal-close" data-action="close-modal" aria-label="Закрыть">×</button></div>' +
            '<form data-form="film-form" novalidate>' +
            '<div id="form-errors" class="form-errors" hidden></div>' +
            '<input type="hidden" name="id" value="' + esc(initial.id) + '">' +
            '<div class="field"><label for="film-title">Название *</label>' +
            '<input id="film-title" name="title" type="text" maxlength="255" required value="' + esc(initial.title) + '"></div>' +
            '<div class="form-row">' +
            '<div class="field"><label for="film-genre">Жанр *</label><input id="film-genre" name="genre" type="text" maxlength="100" required value="' + esc(initial.genre) + '"></div>' +
            '<div class="field"><label for="film-duration">Длительность, мин *</label><input id="film-duration" name="duration_min" type="number" min="1" max="600" required value="' + esc(initial.duration_min) + '"></div>' +
            '<div class="field"><label for="film-age">Возрастной рейтинг *</label><select id="film-age" name="age_rating">' + ageOptions + '</select></div>' +
            '</div>' +
            '<div class="field"><label for="film-desc">Описание</label><textarea id="film-desc" name="description" rows="4" maxlength="5000">' + esc(initial.description || '') + '</textarea></div>' +
            '<div class="form-actions"><button type="submit" class="btn btn-success">' + (film ? 'Сохранить изменения' : 'Добавить фильм') + '</button>' +
            '<button type="button" class="btn btn-outline" data-action="close-modal">Отмена</button></div>' +
            '</form>'
        );
    }

    function openSessionForm(id) {
        if (!requireAdmin()) return;
        if (!films.length) {
            toast('Сначала добавьте хотя бы один фильм.', 'error');
            return;
        }
        const session = id ? sessions.find(function (s) { return Number(s.id) === Number(id); }) : null;
        const initial = session || {
            id: '', film_id: films[0].id, hall: 'Зал 1',
            starts_at: todayKey() + 'T18:00', price: 350
        };
        const startsValue = String(initial.starts_at || '').replace(' ', 'T').slice(0, 16);
        const filmOptions = films.map(function (f) {
            return '<option value="' + Number(f.id) + '"' + (Number(initial.film_id) === Number(f.id) ? ' selected' : '') + '>' +
                esc(f.title) + ' (' + esc(ageLabel(f.age_rating)) + ')</option>';
        }).join('');

        openModal(
            '<div class="modal-header"><h2>' + (session ? 'Редактирование сеанса' : 'Добавление сеанса') + '</h2>' +
            '<button type="button" class="modal-close" data-action="close-modal" aria-label="Закрыть">×</button></div>' +
            '<form data-form="session-form" novalidate>' +
            '<div id="form-errors" class="form-errors" hidden></div>' +
            '<input type="hidden" name="id" value="' + esc(initial.id) + '">' +
            '<div class="field"><label for="session-film">Фильм *</label><select id="session-film" name="film_id">' + filmOptions + '</select></div>' +
            '<div class="form-row">' +
            '<div class="field"><label for="session-hall">Зал *</label><input id="session-hall" name="hall" type="text" maxlength="64" required value="' + esc(initial.hall) + '"></div>' +
            '<div class="field"><label for="session-price">Цена, ₽ *</label><input id="session-price" name="price" type="number" min="0" max="100000" step="0.01" required value="' + esc(initial.price) + '"></div>' +
            '</div>' +
            '<div class="field"><label for="session-start">Дата и время сеанса *</label><input id="session-start" name="starts_at" type="datetime-local" required value="' + esc(startsValue) + '"></div>' +
            '<div class="form-actions"><button type="submit" class="btn btn-success">' + (session ? 'Сохранить изменения' : 'Добавить сеанс') + '</button>' +
            '<button type="button" class="btn btn-outline" data-action="close-modal">Отмена</button></div>' +
            '</form>'
        );
    }

    function showFormErrors(form, errors) {
        const box = $('#form-errors', form);
        if (box) {
            box.hidden = false;
            box.textContent = errors.join(' ');
        }
    }

    function handleFilmSubmit(event) {
        event.preventDefault();
        const form = event.target;
        const fd = new FormData(form);
        const id = fd.get('id') ? Number(fd.get('id')) : null;
        const data = {
            title: String(fd.get('title') || '').trim(),
            genre: String(fd.get('genre') || '').trim(),
            duration_min: Number(fd.get('duration_min')),
            age_rating: Number(fd.get('age_rating')),
            description: String(fd.get('description') || '').trim()
        };
        const errors = [];
        if (!data.title) errors.push('Укажите название фильма.');
        else if (data.title.length > 255) errors.push('Название не должно превышать 255 символов.');
        if (!data.genre) errors.push('Укажите жанр.');
        else if (data.genre.length > 100) errors.push('Жанр не должен превышать 100 символов.');
        if (!Number.isFinite(data.duration_min) || data.duration_min < 1 || data.duration_min > 600) errors.push('Длительность должна быть от 1 до 600 минут.');
        if (!AGE_RATINGS.includes(data.age_rating)) errors.push('Выберите допустимый возрастной рейтинг.');
        if (data.description.length > 5000) errors.push('Описание не должно превышать 5000 символов.');
        if (errors.length) {
            showFormErrors(form, errors);
            return;
        }
        if (id) {
            const idx = films.findIndex(function (f) { return Number(f.id) === id; });
            if (idx === -1) return;
            films[idx] = Object.assign({}, films[idx], data);
            toast('Изменения фильма сохранены.', 'success');
        } else {
            films.push(Object.assign({ id: films.length ? Math.max.apply(null, films.map(function (f) { return Number(f.id); })) + 1 : 1 }, data));
            toast('Фильм добавлен.', 'success');
        }
        writeJson(STORAGE.films, films);
        closeModal();
        renderRoute();
    }

    function handleSessionSubmit(event) {
        event.preventDefault();
        const form = event.target;
        const fd = new FormData(form);
        const id = fd.get('id') ? Number(fd.get('id')) : null;
        const filmId = Number(fd.get('film_id'));
        const hall = String(fd.get('hall') || '').trim();
        const rawStart = String(fd.get('starts_at') || '').trim();
        const price = Number(String(fd.get('price') || '').replace(',', '.'));
        const errors = [];

        if (!films.some(function (f) { return Number(f.id) === filmId; })) errors.push('Выберите существующий фильм.');
        if (!hall) errors.push('Укажите зал.');
        else if (hall.length > 64) errors.push('Название зала не должно превышать 64 символа.');

        let normalizedStart = '';
        const m = rawStart.match(/^(\d{4}-\d{2}-\d{2})T(\d{2}:\d{2})/);
        if (m) {
            normalizedStart = m[1] + ' ' + m[2] + ':00';
        } else {
            errors.push('Укажите дату и время сеанса.');
        }
        if (!Number.isFinite(price) || price < 0 || price > 100000) errors.push('Укажите корректную цену от 0 до 100000.');

        if (errors.length) {
            showFormErrors(form, errors);
            return;
        }

        const data = { film_id: filmId, hall: hall, starts_at: normalizedStart, price: price };
        if (id) {
            const idx = sessions.findIndex(function (s) { return Number(s.id) === id; });
            if (idx === -1) return;
            sessions[idx] = Object.assign({}, sessions[idx], data);
            toast('Изменения сеанса сохранены.', 'success');
        } else {
            sessions.push(Object.assign({ id: sessions.length ? Math.max.apply(null, sessions.map(function (s) { return Number(s.id); })) + 1 : 1 }, data));
            toast('Сеанс добавлен.', 'success');
        }
        writeJson(STORAGE.sessions, sessions);
        closeModal();
        renderRoute();
    }

    function deleteFilm(id) {
        if (!requireAdmin()) return;
        id = Number(id);
        const film = films.find(function (f) { return Number(f.id) === id; });
        if (!film) return;
        if (!window.confirm('Удалить фильм «' + film.title + '» и все его сеансы?')) return;
        films = films.filter(function (f) { return Number(f.id) !== id; });
        sessions = sessions.filter(function (s) { return Number(s.film_id) !== id; });
        favorites = favorites.filter(function (x) { return Number(x) !== id; });
        recent = recent.filter(function (x) { return Number(x) !== id; });
        writeJson(STORAGE.films, films);
        writeJson(STORAGE.sessions, sessions);
        writeJson(STORAGE.favorites, favorites);
        writeJson(STORAGE.recent, recent);
        closeModal();
        toast('Фильм и его сеансы удалены.', 'success');
        renderRoute();
    }

    function deleteSession(id) {
        if (!requireAdmin()) return;
        id = Number(id);
        const session = sessions.find(function (s) { return Number(s.id) === id; });
        if (!session) return;
        if (!window.confirm('Удалить сеанс ' + formatDateTime(session.starts_at) + ' (' + session.hall + ')?')) return;
        sessions = sessions.filter(function (s) { return Number(s.id) !== id; });
        writeJson(STORAGE.sessions, sessions);
        closeModal();
        toast('Сеанс удалён.', 'success');
        renderRoute();
    }

    /* ---------------------------------------------------------------------
     * Обработчики форм и API
     * ------------------------------------------------------------------- */

    function handleAgeSubmit(event) {
        event.preventDefault();
        const form = event.target;
        const fd = new FormData(form);
        const value = String(fd.get('birth_date') || '').trim();
        if (setBirthDate(value)) {
            renderRoute();
        }
    }

    function handleSessionFilterSubmit(event) {
        event.preventDefault();
        const fd = new FormData(event.target);
        sessionFilters = {
            date: String(fd.get('date') || ''),
            genre: String(fd.get('genre') || ''),
            sort: String(fd.get('sort') || 'time_asc')
        };
        renderRoute();
    }

    function handleApiSubmit(event) {
        event.preventDefault();
        const fd = new FormData(event.target);
        const token = String(fd.get('token') || '').trim();
        const endpoint = String(fd.get('endpoint') || 'films');
        const out = $('#api-response');
        if (!out) return;

        function show(code, payload) {
            out.textContent = 'HTTP ' + code + '\n\n' + JSON.stringify(payload, null, 2);
        }

        if (token !== API_TOKEN) {
            show(401, {
                success: false,
                error: 'Unauthorized',
                message: 'Укажите корректный токен в заголовке Authorization: Bearer <token>.'
            });
            return;
        }

        if (endpoint === 'films') {
            show(200, { success: true, count: films.length, data: films });
        } else if (endpoint === 'sessions') {
            const data = sessions.map(function (s) {
                const film = films.find(function (f) { return Number(f.id) === Number(s.film_id); });
                return Object.assign({}, s, {
                    title: film ? film.title : '', genre: film ? film.genre : '',
                    age_rating: film ? Number(film.age_rating) : 0
                });
            });
            show(200, { success: true, count: data.length, data: data });
        } else {
            const stats = computeStats();
            show(200, { success: true, count: stats.length, data: stats });
        }
    }

    function simulateError() {
        try {
            const broken = null;
            broken.toString();
        } catch (e) {
            logError('EXCEPTION ' + e.name + ': ' + e.message, e.stack || '');
            openModal(
                '<div class="modal-header"><h2>500 — Внутренняя ошибка сервера</h2>' +
                '<button type="button" class="modal-close" data-action="close-modal" aria-label="Закрыть">×</button></div>' +
                '<p>Что-то пошло не так. Попробуйте позже.</p>' +
                '<p class="muted small">Подробности (stack trace) записаны в журнал ошибок и не показываются на странице.</p>' +
                '<div class="form-actions">' +
                '<button type="button" class="btn btn-outline" data-action="go-logs">Открыть журнал ошибок</button>' +
                '<button type="button" class="btn" data-action="close-modal">Понятно</button>' +
                '</div>'
            );
        }
    }

    function resetDemoData() {
        if (!window.confirm('Сбросить демо-данные: фильмы, сеансы, избранное, возраст и журнал ошибок?')) return;
        [STORAGE.films, STORAGE.sessions, STORAGE.favorites, STORAGE.recent, STORAGE.logs, STORAGE.age].forEach(function (key) {
            localStorage.removeItem(key);
        });
        birthDate = '';
        document.cookie = 'visitor_birth_date=; path=/; max-age=0; SameSite=Lax';
        sessionFilters = { date: '', genre: '', sort: 'time_asc' };
        onlyFavorites = false;
        initData();
        closeModal();
        toast('Демо-данные сброшены к исходным.', 'success');
        renderRoute();
    }

    /* ---------------------------------------------------------------------
     * Делегирование событий
     * ------------------------------------------------------------------- */

    function bindEvents() {
        const loginForm = $('#login-form');
        if (loginForm) loginForm.addEventListener('submit', handleLogin);

        const registerForm = $('#register-form');
        if (registerForm) registerForm.addEventListener('submit', handleRegister);

        $$('[data-auth-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setAuthTab(btn.dataset.authTab);
            });
        });

        const guestBtn = $('#guest-login');
        if (guestBtn) guestBtn.addEventListener('click', loginGuest);

        const logoutBtn = $('#logout-btn');
        if (logoutBtn) logoutBtn.addEventListener('click', logout);

        window.addEventListener('hashchange', function () {
            if (auth) renderRoute();
            else showLogin();
        });

        document.addEventListener('click', function (event) {
            const el = event.target.closest('[data-action]');
            if (!el) return;
            const action = el.dataset.action;

            if (action === 'modal-backdrop') {
                if (event.target === el) closeModal();
                return;
            }
            switch (action) {
                case 'close-modal': closeModal(); break;
                case 'view-film': openFilmDetail(el.dataset.id); break;
                case 'new-film': openFilmForm(null); break;
                case 'edit-film': closeModal(); openFilmForm(el.dataset.id); break;
                case 'delete-film': deleteFilm(el.dataset.id); break;
                case 'toggle-favorite': toggleFavorite(el.dataset.id); break;
                case 'toggle-favorites-filter':
                    onlyFavorites = el.dataset.mode === 'favorites' ? !onlyFavorites : false;
                    renderRoute();
                    break;
                case 'new-session': openSessionForm(null); break;
                case 'edit-session': openSessionForm(el.dataset.id); break;
                case 'delete-session': deleteSession(el.dataset.id); break;
                case 'clear-age': clearBirthDate(); renderRoute(); break;
                case 'set-filter-date':
                    sessionFilters.date = el.dataset.date || '';
                    renderRoute();
                    break;
                case 'simulate-error': simulateError(); break;
                case 'clear-logs':
                    localStorage.removeItem(STORAGE.logs);
                    logs = [];
                    toast('Журнал ошибок очищен.', 'success');
                    renderRoute();
                    break;
                case 'reset-demo': resetDemoData(); break;
                case 'go-logs':
                    closeModal();
                    location.hash = '#/logs';
                    break;
                default: break;
            }
        });

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            const kind = form.dataset.form;
            if (kind === 'age') handleAgeSubmit(event);
            else if (kind === 'session-filters') handleSessionFilterSubmit(event);
            else if (kind === 'film-form') handleFilmSubmit(event);
            else if (kind === 'session-form') handleSessionSubmit(event);
            else if (kind === 'api-form') handleApiSubmit(event);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeModal();
        });
    }

    function init() {
        initData();
        bindEvents();
        const year = $('#year');
        if (year) year.textContent = String(new Date().getFullYear());
        if (auth) {
            showApp();
        } else {
            showLogin();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
