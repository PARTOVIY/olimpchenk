export default class OlympiadDetail {
    constructor() {
        this.container = document.getElementById('olympiad-detail');
        this.olympiadId = this.getOlympiadIdFromUrl();
        this.init();
    }

    getOlympiadIdFromUrl() {
        const pathname = window.location.pathname;
        const parts = pathname.split('/').filter(p => p.trim() !== '');
        return parts[parts.length - 1];
    }

    async init() {
        if (!this.container) return;
        await this.loadOlympiadPage();
    }

    async loadOlympiadPage() {
        const id = this.olympiadId;

        if (!id || isNaN(Number(id))) {
            this.showError('Не указан ID олимпиады.');
            return;
        }

        try {
            const response = await fetch(`/api/v2/olympiads/${encodeURIComponent(id)}`);
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const data = await response.json();
            if (response.status !== 200) throw new Error(data.message || 'Ошибка API');

            const status = await this.loadSingleParticipationStatus(id);

            this.renderOlympiadDetail(data.data, status);
        } catch (error) {
            console.error('❌ Ошибка загрузки олимпиады:', error);
            this.showError('Не удалось загрузить данные олимпиады.');
        }
    }

    showError(message) {
        this.container.innerHTML = `
            <div class="error-card">
                <p>${message}</p>
                <button class="btn btn-secondary" onclick="history.back()">Назад</button>
            </div>
        `;
    }

    async loadSingleParticipationStatus(olympiadId) {
        try {
            const res = await fetch(`/api/v2/participations/${olympiadId}/me`, {
                method: 'GET',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
            });

            if (!res.ok) return 'not_authorized';

            const result = await res.json();

            // if(result.data.status == "FINISH"){
            //     window.location.href = `/`;
            // }

            return res.status === 200 ? (result.data.status || 'not_registered') : 'not_authorized';
        } catch (error) {
            console.error('Ошибка загрузки статуса:', error);
            return 'not_authorized';
        }
    }

    async renderOlympiadDetail(olympiad, status) {
        const startTime = olympiad.start_time ? this.formatDate(olympiad.start_time) : 'Не указано';
        const endTime = olympiad.end_time ? this.formatDate(olympiad.end_time) : 'Не указано';
        const duration = olympiad.duration_minutes ? this.formatDuration(olympiad.duration_minutes) : 'Не указано';

        const title = this.escapeHtml(olympiad.title || 'Без названия');
        const description = this.escapeHtml(olympiad.description || 'Описание отсутствует');

        let registerBtnHtml = '';
        let registerBtnAction = null;

        if (status === 'not_authorized') {
            registerBtnHtml = `<button class="btn btn-warning" id="register-btn">Войдите для участия</button>`;
            registerBtnAction = () => this.showAuthModal();
        } else if (status === 'not_registered') {
            registerBtnHtml = `<button class="btn btn-primary" id="register-btn">Зарегистрироваться</button>`;
            registerBtnAction = () => this.registerForOlympiad(olympiad.id);
        } else if (status === 'REGISTER') {
            registerBtnHtml = `<button class="btn btn-success" id="register-btn">Участвовать</button>`;
            registerBtnAction = () => window.location.href = `/participation/${olympiad.id}`;
        } else if (status === 'START') {
            registerBtnHtml = `<button class="btn btn-success" id="register-btn">Продолжить</button>`;
            registerBtnAction = () => window.location.href = `/solution/${olympiad.id}`;
        } else if (status === 'FINISH') {
            registerBtnHtml = `<button class="btn btn-success" id="register-btn" disabled>Пройдено</button>`;
        }

        document.querySelector(".info-block.registration-block").innerHTML = registerBtnHtml;

        document.querySelectorAll("[data-render-target]").forEach(el => {
            const key = el.getAttribute("data-render-target");
            if (olympiad.hasOwnProperty(key)) {
                if(key === "duration_minutes"){
                    el.textContent = this.formatDuration(olympiad[key]);
                }
                else{
                    el.textContent = olympiad[key];
                }
            }
        });

        if (window.skeletonLoader) {
            window.skeletonLoader.updateAfterDataLoad();
        }

        /* this.container.innerHTML = `
            <div class="about-layout">
                <div class="about-main-text">
                    <h2>${title}</h2>
                    <p>${description}</p>
                </div>
                <div class="about-side-blocks">
                    <div class="info-block">
                        <h3 class="block-title">Даты проведения</h3>
                        <p><strong>Начало:</strong> ${startTime}</p>
                        <p><strong>Окончание:</strong> ${endTime}</p>
                    </div>
                    <div class="info-block duration-highlight">
                        <h3 class="block-title">⏱ Время на выполнение</h3>
                        <div class="duration-value">${duration}</div>
                    </div>
                    <div class="info-block registration-block">
                        ${registerBtnHtml}
                    </div>
                </div>
            </div>
        `; */

        const registerBtn = document.getElementById('register-btn');
        if (registerBtn && registerBtnAction) {
            registerBtn.addEventListener('click', registerBtnAction);
        }
    }

    showAuthModal() {
        const modal = document.getElementById('authModal');
        if (modal) {
            modal.classList.add('active');
        } else {
            window.location.href = '/login';
        }
    }

    async registerForOlympiad(id) {
        const btn = document.getElementById('register-btn');
        if (!btn) return;

        const originalText = btn.textContent;
        const originalClass = btn.className;

        btn.disabled = true;
        btn.textContent = 'Регистрация...';

        try {
            const res = await fetch('/api/v2/participations', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ olympiad_id: id })
            });

            const data = await res.json();

            if (data.code === 200) {
                window.notification.success('Вы успешно зарегистрировались на номинацию!');

                const newBtn = document.createElement('button');
                newBtn.className = 'btn btn-success';
                newBtn.textContent = 'Участвовать';
                newBtn.addEventListener('click', () => {
                    window.location.href = `/participation/${id}`;
                });

                btn.replaceWith(newBtn);
            } else if (data.code === 401) {
                window.notification.warning('Для участия необходимо войти.');
                this.showAuthModal();
                btn.textContent = originalText;
                btn.className = originalClass;
                btn.disabled = false;
            } else {
                window.notification.error(data.message || 'Не удалось зарегистрироваться.');
                btn.textContent = originalText;
                btn.className = originalClass;
                btn.disabled = false;
            }
        } catch (error) {
            console.error('Ошибка регистрации:', error);
            window.notification.error('Ошибка подключения.');
            btn.textContent = originalText;
            btn.className = originalClass;
            btn.disabled = false;
        }
    }

    formatDate(isoString) {
        try {
            const date = new Date(isoString);
            if (isNaN(date.getTime())) return isoString;
            return date.toLocaleString('ru-RU', {
                day: '2-digit', month: '2-digit', year: 'numeric',
                hour: '2-digit', minute: '2-digit', hour12: false
            });
        } catch (e) {
            return isoString;
        }
    }

    formatDuration(minutes) {
        if (typeof minutes !== 'number' || minutes <= 0) return 'Некорректное значение';
        const hours = Math.floor(minutes / 60);
        const mins = minutes % 60;
        const parts = [];
        if (hours > 0) parts.push(`${hours} ч`);
        if (mins > 0) parts.push(`${mins} мин`);
        return parts.length > 0 ? parts.join(' ') : `${minutes} мин`;
    }

    escapeHtml(text) {
        if (typeof text !== 'string') return String(text);
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}