export default class RegistrationManager {
    async registerUser() {
        const fullName = document.getElementById('FullName')?.value.trim();
        const email = document.getElementById('email')?.value.trim();
        const nameEducation = document.getElementById('nameEducation')?.value.trim();
        const userClass = document.getElementById('class')?.value.trim();
        const password = document.getElementById('password')?.value;
        const confirmPassword = document.getElementById('confirmPassword')?.value;

        if (!fullName || !email || !nameEducation || !userClass || !password || !confirmPassword) {
            window.notification.warning('Все поля обязательны для заполнения!');
            return;
        }

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            window.notification.warning('Пожалуйста, введите корректный email адрес!');
            return;
        }

        if (password !== confirmPassword) {
            window.notification.warning('Пароли не совпадают!');
            return;
        }

        if (password.length < 6) {
            window.notification.warning('Пароль должен содержать минимум 6 символов!');
            return;
        }

        try {
            const userData = {
                action: "register",
                full_name: fullName,
                email: email,
                school: nameEducation,
                grade: userClass,
                password: password
            };

            const response = await fetch("/api/v2/auth/register", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(userData)
            });

            const result = await response.json();

            if (response.ok) {
                window.notification.success('Регистрация прошла успешно!');
                this.closeRegisterModal();
                // Открываем окно входа
                const authModal = document.getElementById('authModal');
                if (authModal) authModal.classList.add('active');
            } else {
                window.notification.error('Ошибка регистрации: ' + result.message);
            }

        } catch (error) {
            console.error('Ошибка при регистрации:', error);
            window.notification.error('Произошла ошибка при подключении к серверу');
        }
    }

    closeRegisterModal() {
        const modal = document.querySelector("#signupModal");
        if (modal) {
            modal.classList.remove("active");
        }
    }
}