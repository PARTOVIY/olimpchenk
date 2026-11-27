export default class UserProfile {
    static RU_ROLE_TRANSLATIONS = {
        'admin': 'Администратор',
        'moderator': 'Модератор',
        'user': 'Участник',
        'teacher': 'Преподаватель',
        'organizer': 'Организатор',
        'jury': 'Член жюри'
    };

    constructor() {
        this.currentUser = null;
        this.participations = [];
        this.results = [];
        this.availableYears = [];
        this.init();
    }

    async init() {
        await this.getUserData();
        this.initTabs();
        this.setupEventListeners();
    }

    setupEventListeners() {
        window.addEventListener('pageshow', () => {
            if (document.querySelector('.profile-container')) {
                this.initTabs();
            }
        });
    }

    async getUserData() {
        try {
            const profileRes = await fetch("/api/v2/auth/me", {
                method: 'GET',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' }
            });
            if (!profileRes.ok) throw new Error(`Профиль: HTTP ${profileRes.status}`);
            const profileData = await profileRes.json();
            this.currentUser = profileData;

            document.querySelectorAll("[data-render-target]").forEach(el => {
                const key = el.getAttribute("data-render-target");
                if (profileData.hasOwnProperty(key)) {
                    if(key === 'role'){
                        el.textContent = UserProfile.RU_ROLE_TRANSLATIONS[profileData[key]];
                    }
                    else {
                        el.textContent = profileData[key];
                    }
                }
            });

            const initials = this.getInitials(profileData.full_name || "");
            const avatar = document.querySelectorAll(".profile-avatar");
            if (avatar) avatar.forEach(el => {
                el.textContent = initials;
            });

            if (window.skeletonLoader) {
                window.skeletonLoader.updateAfterDataLoad();
            }

            await this.loadUserParticipations();

        } catch (error) {
            console.error("❌ Ошибка загрузки профиля:", error);
            this.showError("Не удалось загрузить профиль");
        }
    }

    getInitials(name) {
        if (!name || typeof name !== 'string') return "—";
        const parts = name.trim().split(/\s+/);
        return (parts[0]?.charAt(0) || "") + (parts[1]?.charAt(0) || "");
    }

    async loadUserParticipations() {
        try {
            const res = await fetch("/api/v2/participations/me", {
                method: 'GET',
                credentials: 'include'
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const data = await res.json();
            this.participations = data.data || [];
            
            // Загружаем данные по каждой олимпиаде
            const olympiadPromises = this.participations.map(async (p) => {
                const olympiadRes = await fetch(`/api/v2/olympiads/${p.olympiad_id}`, { credentials: 'include' });
                if (olympiadRes.ok) {
                    const olympiadData = await olympiadRes.json();
                    p.olympiad = olympiadData.data; // сохраняем объект, а не Promise
                }
            });

            await Promise.all(olympiadPromises);
            this.updateStats();
            this.renderNominations();
        } catch (error) {
            console.error("❌ Ошибка загрузки участий:", error);
            this.showError("Не удалось загрузить номинации");
        }
    }

    async loadOlympiadInfo(olympiadId) {
        try {
            const res = fetch(`/api/v2/olympiads/${olympiadId}`, {
                method: 'GET',
                credentials: 'include'
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const data = await res.json();
            return data.data;
        } catch (error) {
            console.error("❌ Ошибка загрузки участий:", error); // исправить написание
            this.showError("Не удалось загрузить номинации"); // исправить написание
        }
    }

    updateStats() {
        const total = this.participations.length;
        const completed = this.participations.filter(p => p.status === 'FINISH').length;
        const inProgress = this.participations.filter(p => p.status === 'START').length;

        const statItems = {
            total: total,
            completed: completed,
            inProgress: inProgress
        }

        document.querySelectorAll("[data-render-target]").forEach(el => {
            const key = el.getAttribute("data-render-target");
            if (statItems.hasOwnProperty(key)) {
                el.textContent = statItems[key];
            }
        });

        // const statItems = document.querySelectorAll('.stat-item strong');
        // if (statItems[0]) statItems[0].textContent = total;
        // if (statItems[1]) statItems[1].textContent = completed;
        // if (statItems[2]) statItems[2].textContent = inProgress;
    }

    renderNominations() {
        const container = document.querySelector('.nominations-grid');
        if (!container) return;

        if (this.participations.length === 0) {
            container.innerHTML = '<p class="no-data">У вас нет активных номинаций</p>';
            return;
        }

        container.innerHTML = this.participations.map(p => {
            const o = p.olympiad || {};
            const status = this.getStatusInfo(p.status);
            const action = this.getActionLink(p);

            let stageText = '—';
            const now = new Date();
            const startTime = o.start_time ? new Date(o.start_time) : null;
            const endTime = o.end_time ? new Date(o.end_time) : null;

            if (startTime && now < startTime) {
                stageText = `Начало: ${this.formatDateTime(startTime)}`;
            } else if (endTime) {
                stageText = `Окончание: ${this.formatDateTime(endTime)}`;
            }

            return `
                <div class="nomination-card">
                    <div class="nomination-header">
                        <h3>${this.escapeHtml(o.title || '—')}</h3>
                        <span class="status-badge ${status.class}">${status.text}</span>
                    </div>
                    <a href="${action.href}" class="btn ${action.btnClass}" style="text-decoration: none;">
                        ${this.escapeHtml(action.text)}
                    </a>
                </div>
            `;
        }).join('');
    }

    getStatusInfo(status) {
        const map = {
            REGISTER: { class: 'status-registred', text: 'Активна' },
            START: { class: 'status-in-progress', text: 'В процессе' },
            FINISH: { class: 'status-completed', text: 'Завершена' }
        };
        return map[status] || map.REGISTER;
    }

    getActionLink(part) {
        const id = part.olympiad_id;
        switch (part.status) {
            case 'FINISH':
                return {
                    href: `/results/${id}`,
                    text: 'Результаты',
                    btnClass: 'btn-results'
                };
            case 'START':
                return {
                    href: `/solution/${id}`,
                    text: 'Продолжить тест',
                    btnClass: 'btn-primary'
                };
            case 'REGISTER':
                return {
                    href: `/participation/${id}`,
                    text: 'Начать тест',
                    btnClass: 'btn-primary'
                };
            default:
                return {
                    href: '#',
                    text: 'Подробнее',
                    btnClass: 'btn-info'
                };
        }
    }

    initTabs() {
        const tabs = document.querySelectorAll('.profile-tabs .tab');
        const sections = {
            nominations: document.querySelector('.nominations-section'),
            results: document.querySelector('.results-section'),
            certificates: document.querySelector('.certificates-section')
        };

        tabs.forEach(tab => {
            tab.addEventListener('click', (e) => {
                e.preventDefault();
                tabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');

                Object.values(sections).forEach(s => {
                    if (s) s.style.display = 'none';
                });
                
                const target = sections[tab.dataset.tab];
                if (target) target.style.display = 'block';

                if (tab.dataset.tab === 'results' && this.results.length === 0) {
                    this.loadUserResults();
                } else if (tab.dataset.tab === 'certificates' && this.availableYears.length === 0) {
                    this.loadAvailableYears();
                }
            });
        });

        if (tabs[0]) tabs[0].click();
    }

    async loadUserResults() {
        this.results = this.participations
            .filter(p => p.status === 'completed')
            .map(p => ({
                olympiad_id: p.olympiad_id,
                rank: p.rank || '—',
                total_score: p.total_score || '—',
                olympiad: p.olympiad
            }));
        this.renderResults();
    }

    renderResults() {
        const container = document.querySelector('.results-container');
        if (!container) return;

        if (this.results.length === 0) {
            container.innerHTML = '<p class="no-data">Вы ещё не завершили ни одной олимпиады</p>';
            return;
        }

        container.innerHTML = this.results.map(r => {
            const o = r.olympiad || {};
            return `
                <div class="result-row">
                    <div class="result-info">
                        <h4>${this.escapeHtml(o.title || '—')}</h4>
                        <p><strong>Место:</strong> ${r.rank}</p>
                        <p><strong>Баллы:</strong> ${r.total_score}</p>
                    </div>
                    <div class="result-actions">
                        <a href="/results/${r.olympiad_id}" class="btn btn-sm btn-outline">Подробности</a>
                    </div>
                </div>
            `;
        }).join('');
    }

    async loadAvailableYears() {
        try {
            const completed = this.participations.filter(p => p.status === 'completed');
            const years = [...new Set(completed.map(p => {
                try {
                    return new Date(p.participated_at).getFullYear();
                } catch {
                    return new Date().getFullYear();
                }
            }))].sort((a, b) => b - a);

            this.availableYears = years.length > 0 ? years : this.getDefaultYears();
            this.renderYearFilter(this.availableYears);
            this.loadCertificatesForYear(this.availableYears[0]);
        } catch (error) {
            console.error("❌ Ошибка годов:", error);
            this.availableYears = this.getDefaultYears();
            this.renderYearFilter(this.availableYears);
            this.loadCertificatesForYear(this.availableYears[0]);
        }
    }

    getDefaultYears() {
        const now = new Date().getFullYear();
        return [now, now - 1, now - 2, now - 3];
    }

    renderYearFilter(years) {
        const select = document.getElementById('certificate-year');
        if (!select) return;

        select.innerHTML = years.map(y => `<option value="${y}">${y}</option>`).join('');
        select.addEventListener('change', (e) => {
            this.loadCertificatesForYear(Number(e.target.value));
        });
    }

    async loadCertificatesForYear(year) {
        const container = document.querySelector('.certificates-list');
        if (container) {
            container.dataset.year = year;
        }

        try {
            const completed = this.participations.filter(p => {
                if (p.status !== 'completed') return false;
                try {
                    const y = new Date(p.participated_at).getFullYear();
                    return y === year;
                } catch {
                    return false;
                }
            });
            this.renderCertificatesList(completed, year);
        } catch (error) {
            console.error(`❌ Ошибка сертификатов за ${year}:`, error);
            this.renderCertificatesList([], year);
        }
    }

    renderCertificatesList(list, year) {
        const container = document.querySelector('.certificates-list');
        if (!container) return;

        if (list.length === 0) {
            container.innerHTML = `<p class="no-data">Нет завершённых олимпиад за ${year} год</p>`;
            return;
        }

        container.innerHTML = list.map(cert => {
            const o = cert.olympiad || {};
            return `
                <div class="certificate-item">
                    <div class="certificate-info">
                        <h4>${this.escapeHtml(o.title || '—')}</h4>
                        <p><strong>Дата завершения:</strong> ${this.formatDate(cert.participated_at)}</p>
                        <p><strong>Место:</strong> ${cert.rank || '—'}</p>
                        <p><strong>Баллы:</strong> ${cert.total_score || '—'}</p>
                    </div>
                    <div class="certificate-actions">
                        <button class="btn btn-sm btn-primary" onclick="window.userProfile.downloadCertificate(${cert.olympiad_id})">
                            Скачать сертификат
                        </button>
                    </div>
                </div>
            `;
        }).join('');
    }

    async downloadCertificate(olympiadId) {
        const container = document.querySelector('.certificates-list');
        const year = container?.dataset?.year || new Date().getFullYear();
        const url = `/api/v1/certificate/download?olympiad_id=${encodeURIComponent(olympiadId)}&year=${encodeURIComponent(year)}`;

        try {
            const response = await fetch(url, { method: 'GET', credentials: 'include' });

            if (!response.ok) {
                const text = await response.text();
                try {
                    const json = JSON.parse(text);
                    window.notification.error('Ошибка: ' + (json.message || 'Не удалось загрузить сертификат'));
                } catch (e) {
                    console.error('Ошибка сервера:', text);
                    window.notification.error('Ошибка сервера при генерации сертификата. Обратитесь к администратору.');
                }
                return;
            }

            const blob = await response.blob();
            const downloadUrl = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = downloadUrl;
            a.download = `сертификат_олимпиада_${olympiadId}_${year}.jpg`;
            document.body.appendChild(a);
            a.click();
            a.remove();
            URL.revokeObjectURL(downloadUrl);
        } catch (err) {
            console.error('Сетевая ошибка:', err);
            window.notification.error('Не удалось скачать сертификат.');
        }
    }

    formatDate(dateStr) {
        try {
            return new Date(dateStr).toLocaleDateString('ru-RU');
        } catch {
            return '—';
        }
    }

    formatDateTime(date) {
        try {
            return new Date(date).toLocaleString('ru-RU', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        } catch {
            return '—';
        }
    }

    escapeHtml(text) {
        if (typeof text !== 'string') return String(text);
        const el = document.createElement('div');
        el.textContent = text;
        return el.innerHTML;
    }

    showError(message) {
        const container = document.querySelector('.profile-container');
        if (container) {
            container.innerHTML = `<div class="error-card" style="color:red;padding:20px;">${message}</div>`;
        }
    }
}