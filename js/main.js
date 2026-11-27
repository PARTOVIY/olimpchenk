import AuthManager from './auth.js';
import RegistrationManager from './register.js';
import OlympiadCatalog from './olympiads.js';
import UserProfile from './profile.js';
import OlympiadDetail from './olympiad-detail.js';
import ParticipationPage from './participation.js';
import OlympiadSolution from './solution.js';
import SkeletonLoader from './skeleton.js';
import NotificationManager from './notification.js';
import OlympiadResultsPage from './results.js';

// Глобальные функции для вызова из HTML (onclick)
window.authUser = () => new AuthManager().authUser();
window.registerUser = () => new RegistrationManager().registerUser();
window.logoutUser = () => new AuthManager().logoutUser();

window.skeletonLoader = new SkeletonLoader();
window.notification = new NotificationManager();

class App {
    constructor() {
        this.is_auth = null;
        this.init();
    }

    async init() {
        new SkeletonLoader(); // запускаем скелетон

        await this.isAuth();
        this.setupNavigation();
        this.setupModals();
        this.setupAnimations();
        this.initPageComponents(); // ← ВАЖНО: этот метод должен быть!
    }

    setupNavigation() {
        const resource = '/' + window.location.pathname.slice(1).split('/')[0];
        document.querySelectorAll('header .hrefs a').forEach(link => {
            if (link.getAttribute('href') === resource) {
                link.classList.add('active');
            }
        });
    }

    setupModals() {
        // Открытие модалок
        document.querySelectorAll('[data-modal]').forEach(btn => {
            btn.addEventListener('click', e => {
                e.preventDefault();
                document.querySelectorAll('.modal.active').forEach(m => m.classList.remove('active'));
                const modalId = btn.getAttribute('data-modal');
                const modal = document.getElementById(modalId);
                if (modal) modal.classList.add('active');
            });
        });

        // Закрытие по кнопкам
        document.querySelectorAll('#closeModal, #cancelModal').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.modal.active').forEach(m => m.classList.remove('active'));
            });
        });

        // Закрытие по клику на фон
        window.addEventListener('mousedown', e => {
            document.querySelectorAll('.modal').forEach(modal => {
                if (e.target === modal) modal.classList.remove('active');
            });
        });
    }

    setupAnimations() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, { threshold: 0.1, rootMargin: '50px' });

        // Наблюдаем за существующими элементами
        document.querySelectorAll('.nomination-card, .animate-on-scroll').forEach(el => observer.observe(el));

        // Наблюдаем за динамически добавляемыми элементами
        new MutationObserver(mutations => {
            mutations.forEach(mutation => {
                mutation.addedNodes.forEach(node => {
                    if (node.nodeType !== 1) return;
                    if (node.matches?.('.nomination-card, .animate-on-scroll')) observer.observe(node);
                    node.querySelectorAll?.('.nomination-card, .animate-on-scroll').forEach(el => observer.observe(el));
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    }

    initPageComponents() {
        // Создаём экземпляры классов только если есть соответствующие элементы на странице
        if (document.getElementById('olympiads-container')) {
            window.olympiadCatalog = new OlympiadCatalog();
        }
        if (document.querySelector('.profile-container')) {
            window.userProfile = new UserProfile();
        }
        if (document.getElementById('olympiad-detail')) {
            window.olympiadDetail = new OlympiadDetail();
        }
        if (document.getElementById('participation-detail')) {
            window.participationPage = new ParticipationPage();
        }
        if (document.getElementById('quiz-form')) {
            window.olympiadSolution = new OlympiadSolution();
        }
        if (document.getElementById('results-container')) {
            window.olympiadResults = new OlympiadResultsPage();
        }
    }

    async isAuth(){
        try{
            const response = await fetch("/api/v2/auth/me", {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                },
            });
            this.is_auth = response.status === 200;
            const profileData = await response.json();

            const initials = this.getInitials(profileData.full_name || "");
            const avatar = document.querySelectorAll(".profile-avatar");
            if (avatar) avatar.forEach(el => {
                el.textContent = initials;
            });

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

            if (window.skeletonLoader) {
                window.skeletonLoader.updateAfterDataLoad();
            }
        }
        catch{
            this.is_auth = false;
        }
    }

    getInitials(name) {
        if (!name || typeof name !== 'string') return "—";
        const parts = name.trim().split(/\s+/);
        return (parts[0]?.charAt(0) || "") + (parts[1]?.charAt(0) || "");
    }
}

// Запуск приложения после загрузки DOM
document.addEventListener('DOMContentLoaded', () => {
    window.app = new App();
});

// Перезапуск анимаций при переходе по истории (кнопка "Назад")
window.addEventListener('pageshow', (event) => {
    if (event.persisted && window.app) {
        window.app.setupAnimations();
    }
});