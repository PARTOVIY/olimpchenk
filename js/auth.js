export default class AuthManager {
    constructor() {
        this.init();
    }

    init() {
        this.checkAuthStatus();
    }

    async authUser() {
        const email = document.getElementById('emailAuth')?.value.trim();
        const password = document.getElementById('passwordAuth')?.value;

        if (!email || !password) {
            window.notification.warning('Пожалуйста, заполните все поля!');
            return;
        }

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            window.notification.warning('Пожалуйста, введите корректный email адрес!');
            return;
        }

        try {
            const loginData = {
                email: email,
                password: password
            };

            const response = await fetch("/api/v2/auth/login", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(loginData)
            });

            const result = await response.json();

            if (response.ok) {
                this.closeLoginModal();
                this.updateUIAfterLogin();
                location.href = "/profile";
            } else {
                window.notification.error('Ошибка входа: ' + (result.message || 'Неверные учетные данные'));
            }

        } catch (error) {
            console.error('Ошибка при авторизации:', error);
            window.notification.error('Произошла ошибка при подключении к серверу');
        }
    }

    closeLoginModal() {
        const modal = document.querySelector("#authModal");
        if (modal) {
            modal.classList.remove("active");
        }
    }

    updateUIAfterLogin() {
        const loginButton = document.querySelector('a.login-link');
        const profileButton = document.querySelector('a.profile-link');
        if (loginButton) loginButton.style.display = "none";
        if (profileButton) profileButton.style.display = "flex";
    }

    async logoutUser() {
        try {
            await fetch("/api/v1/logout", {
                method: 'POST',
                credentials: 'include'
            });
        } catch (error) {
            console.error('Ошибка при выходе:', error);
        } finally {
            this.updateUIAfterLogout();
            window.notification.success('Вы успешно вышли из системы!');
            location.href = "/";
        }
    }

    updateUIAfterLogout() {
        const loginButton = document.querySelector('a.login-link');
        const profileButton = document.querySelector('a.profile-link');
        if (loginButton) loginButton.style.display = "flex";
        if (profileButton) profileButton.style.display = "none";
    }

    async checkAuthStatus() {
        try {
            const response = await fetch("/api/v2/profile", {
                method: 'GET',
                credentials: 'include'
            });
            
            if (response.ok) {
                this.updateUIAfterLogin();
            } else {
                this.updateUIAfterLogout();
            }
        } catch (error) {
            console.error('Ошибка проверки статуса:', error);
            this.updateUIAfterLogout();
        }
    }
}