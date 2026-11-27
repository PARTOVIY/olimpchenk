export default class OlympiadCatalog {
    constructor() {
        this.participation = [];
        this.allOlympiads = [];
        this.container = document.getElementById('olympiads-container');
        if (this.container) {
            this.init();
        }
    }

    async init() {
        await this.loadOlympiads();
        this.loadFilterBtns();
    }

    async loadOlympiads() {
        const loadingEl = document.getElementById('loading');
        if (loadingEl) {
            loadingEl.textContent = 'Загрузка олимпиад...';
        }

        try {
            const response = await fetch('/api/v2/olympiads');
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const data = await response.json();
            if (response.status !== 200) throw new Error(data.message || 'Ошибка API');

            if(window.app.is_auth){
                const participation = await this.loadParticipation(data.data);
                this.participation = participation;
            }

            this.allOlympiads = data.data;

            // Проверяем наличие фильтра в URL и применяем его при загрузке
            const urlParams = new URLSearchParams(window.location.search);
            const filterValue = urlParams.get('f');
            this.renderOlympiads(this.allOlympiads, filterValue);
        } catch (error) {
            console.error('❌ Ошибка загрузки олимпиад:', error);
            this.showError();
        }
    }

    async loadParticipation(olympiads) {
        if (olympiads.length === 0) return {};

        try {
            const res = await fetch('/api/v2/participations/me');

            if (!res.ok) {
                console.warn('Статусы участия не загружены. HTTP:', res.status);
                return {};
            }

            const result = await res.json();
            return res.status === 200 ? (result.data || {}) : {};
        } catch (error) {
            console.error('Ошибка при загрузке статусов:', error);
            return {};
        }
    }

    renderOlympiads(olympiads, filterStatus = null) {
        if (!olympiads || olympiads.length === 0) {
            this.container.innerHTML = '<p class="no-data">Нет активных олимпиад.</p>';
            return;
        }

        this.container.innerHTML = '';

        olympiads.forEach((olympiad, index) => {
            let status;
            if(!window.app.is_auth){
                status = "not_authorized";
            }
            else{
                const participationRecord = this.participation.find(o => o.olympiad_id === olympiad.id);
                status = participationRecord ? participationRecord.status : 'not_registered';
            }

            // Фильтрация по статусу
            if ((!filterStatus || filterStatus !== 'all') && status == "FINISH" || olympiad.status == "INACTIVE") {
                return;
            }
            const card = this.createOlympiadCard(olympiad, status);
            this.container.appendChild(card);

            // Небольшая задержка для анимации
            setTimeout(() => {
                card.classList.add('visible');
            }, index * 100);
        });
    }

    createOlympiadCard(olympiad, status) {
        const card = document.createElement('div');
        card.className = 'nomination-card';
        card.dataset.olympiadId = olympiad.id;

        const title = this.escapeHtml(olympiad.title || 'Без названия');
        const desc = this.escapeHtml(olympiad.description || 'Описание отсутствует');
        const start_time = this.formatDate(olympiad.start_time);
        const end_time = this.formatDate(olympiad.end_time);

        let btnText = 'Регистрация';
        let btnClass = 'btn btn-primary';
        let btnAction = () => this.registerForOlympiad(olympiad.id, card);

        if (status === 'not_authorized') {
            btnText = 'Войдите для участия';
            btnClass = 'btn btn-warning';
            btnAction = () => {
                const modal = document.getElementById('authModal');
                if (modal) {
                    modal.classList.add('active');
                } else {
                    window.location.href = '/login';
                }
            };
        } else if (status === 'not_registered') {
            btnText = 'Регистрация';
            btnClass = 'btn btn-primary';
            btnAction = () => this.registerForOlympiad(olympiad.id, card);
        } else if (status === 'REGISTER') {
            btnText = 'Участвовать';
            btnClass = 'btn btn-continue';
            btnAction = () => {
                window.location.href = `/participation/${olympiad.id}`;
            };
        } else if (status === 'START') {
            btnText = 'Продолжить';
            btnClass = 'btn btn-continue';
            btnAction = () => window.location.href = `/solution/${olympiad.id}`;
        } else if (status === 'FINISH') {
            btnText = 'Результаты';
            btnClass = 'btn btn-results';
            btnAction = () => window.location.href = `/results/${olympiad.id}`;
        }

        card.innerHTML = `
            <h2 class="nomination-title">${title}</h2>
            <p class="nomination-desc">${desc}</p>
            <p><strong>Начало:</strong> ${start_time}</p>
            <p><strong>Окончание:</strong> ${end_time}</p>
            <div class="card-buttons">
                <button class="btn" onclick="window.olympiadCatalog.showOlympiadDetails(${olympiad.id})">
                    Подробнее о олимпиаде
                </button>
                <button class="${btnClass}">${btnText}</button>
            </div>
        `;

        const btn = card.querySelector('.card-buttons button:last-child');
        btn.addEventListener('click', btnAction);

        return card;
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

    async registerForOlympiad(id, cardElement) {
        const btn = cardElement.querySelector('.card-buttons button:last-child');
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
                const res = await fetch(`/api/v2/participations/${id}/me`, {
                    method: 'GET',
                    credentials: 'include',
                    headers: { 'Content-Type': 'application/json' },
                });

                const currentParticipation = await res.json();
                console.log(currentParticipation.data);

                this.participation.push(currentParticipation.data);
                window.notification.success('Вы успешно зарегистрировались на олимпиаду!');
                console.log(id);
                this.participation.find(o => o.olympiad_id == id).status = "REGISTER";

                const newBtn = document.createElement('button');
                newBtn.className = 'btn btn-success';
                newBtn.textContent = 'Участвовать';
                newBtn.addEventListener('click', () => {
                    window.location.href = `/participation/${id}`;
                });

                const parent = btn.parentElement;
                parent.replaceChild(newBtn, btn);
            } else if (data.code === 401) {
                window.notification.warning('Для участия необходимо войти.');
                const modal = document.getElementById('authModal');
                if (modal) {
                    modal.classList.add('active');
                } else {
                    window.location.href = '/login';
                }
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

    showOlympiadDetails(id) {
        if (typeof id !== 'number' && typeof id !== 'string') return;
        window.location.href = `/olympiad/${encodeURIComponent(id)}`;
    }

    escapeHtml(text) {
        if (typeof text !== 'string') return String(text);
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    showError() {
        this.container.innerHTML = `
            <div class="error-card">
                <p>Не удалось загрузить номинации.</p>
                <button class="btn btn-secondary" onclick="location.reload()">Обновить</button>
            </div>
        `;
    }

    goFilter(element, filterStatus = null){
        // Создаём объект URL на основе текущего адреса
        const url = new URL(window.location.href);
        // Добавляем или изменяем параметр
        url.searchParams.set('f', filterStatus);
        // Обновляем URL без перезагрузки (с сохранением записи в истории)
        window.history.replaceState({}, '', url);

        // Удаляем класс 'active' у всех кнопок фильтра
        const filterButtons = document.querySelectorAll('.filter-btn');
        filterButtons.forEach(btn => btn.classList.remove('active'));

        // Добавляем класс 'active' к выбранной кнопке
        if (element) {
            element.classList.add('active');
        }

        if(filterStatus == "all"){
            this.loadOlympiads(filterStatus);
            return;
        }
        else if(filterStatus == "active"){
            this.loadOlympiads(filterStatus);
            return;
        }
    }
    loadFilterBtns(){
        // Фильтрация по статусу
        // Проверяем наличие фильтра в URL и применяем его при загрузке
        const urlParams = new URLSearchParams(window.location.search);
        const filterValue = urlParams.get('f');

        if(filterValue == 'active' || !filterValue){
            document.getElementById('filter-active').classList.add('active');
        }
        else if(filterValue == 'all'){
            document.getElementById('filter-all').classList.add('active');
        }
    }
}