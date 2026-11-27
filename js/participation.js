export default class ParticipationPage {
    constructor() {
        this.container = document.getElementById('participation-detail');
        this.olympiadId = this.getOlympiadIdFromUrl();
        this.init();
    }

    getOlympiadIdFromUrl() {
        const pathname = window.location.pathname;
        const parts = pathname.split('/').filter(part => part.trim() !== '');
        return parts[parts.length - 1];
    }

    async init() {
        if (!this.container) return;

        const idNum = Number(this.olympiadId);
        if (isNaN(idNum) || idNum <= 0 || !Number.isInteger(idNum)) {
            this.showError('Ошибка: некорректный ID номинации.');
            return;
        }

        await this.loadOlympiadData();
    }

    showError(message) {
        this.container.innerHTML = `<p class="error">${message}</p>`;
        this.container.classList.remove('loading');
    }

    async loadOlympiadData() {
        try {
            const response = await fetch(`/api/v2/olympiads/${encodeURIComponent(this.olympiadId)}`);
            const result = await response.json();

            if (response.status !== 200) {
                throw new Error(result.message || 'Не удалось загрузить данные');
            }

            this.renderParticipation(result.data);
        } catch (error) {
            console.error('Ошибка при загрузке данных о номинации:', error);
            this.showError(`Ошибка: ${error.message}`);
        } finally {
            this.container.classList.remove('loading');
        }
    }

    renderParticipation(olympiad) {
        const now = new Date();
        const startTime = olympiad.start_time ? new Date(olympiad.start_time) : null;
        const endTime = olympiad.end_time ? new Date(olympiad.end_time) : null;

        let html = `
            <h2>${this.escapeHtml(olympiad.title)}</h2>
            <p>${this.escapeHtml(olympiad.description || 'Описание отсутствует')}</p>
            <p><strong>Длительность:</strong> ${olympiad.duration_minutes} минут</p>
        `;

        if (startTime) {
            html += `<p><strong>Начало:</strong> ${startTime.toLocaleString('ru-RU')}</p>`;
        }
        if (endTime) {
            html += `<p><strong>Окончание:</strong> ${endTime.toLocaleString('ru-RU')}</p>`;
        }

        if (endTime && now > endTime) {
            html += `<p class="status error">Номинация завершена. Участие невозможно.</p>`;
        } else if (startTime && now < startTime) {
            html += `<p class="status">Номинация ещё не началась.</p>`;
        } else {
            html += `<button id="start-olympiad" class="btn btn-primary">Начать участие</button>`;
        }

        this.container.innerHTML = html;

        const startBtn = document.getElementById('start-olympiad');
        if (startBtn) {
            startBtn.addEventListener('click', () => this.startOlympiad(olympiad.id, startBtn));
        }
    }

    async startOlympiad(id, btn) {
        btn.disabled = true;
        btn.textContent = 'Запуск...';

        try {
            const res = await fetch(`/api/v2/participations`, {
                method: 'PUT',
                credentials: 'include',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ olympiad_id: id })
            });

            const data = await res.json();

            if (data.code === 200) {
                console.log(data.data);
                window.location.href = `/solution/${id}`;
            } else {
                window.notification.error('Ошибка: ' + (data.message || 'Не удалось начать номинацию'));
                btn.disabled = false;
                btn.textContent = 'Начать участие';
            }
        } catch (err) {
            console.error('Сетевая ошибка:', err);
            window.notification.error('Ошибка подключения: ' + err.message);
            btn.disabled = false;
            btn.textContent = 'Начать участие';
        }
    }

    escapeHtml(text) {
        if (typeof text !== 'string') return String(text);
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}