export default class NotificationManager {
    constructor() {
        this.container = null;
        this.notifications = [];
        this.defaultDuration = 5000; // 5 секунд
        this.maxNotifications = 5; // максимум уведомлений на экране
        this.init();
    }

    init() {
        // Создаем контейнер для уведомлений, если его нет
        if (!document.getElementById('notification-container')) {
            this.container = document.createElement('div');
            this.container.id = 'notification-container';
            this.container.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
                display: flex;
                flex-direction: column;
                gap: 10px;
                max-width: 350px;
                width: 100%;
                pointer-events: none;
            `;
            document.body.appendChild(this.container);
        } else {
            this.container = document.getElementById('notification-container');
        }
    }

    /**
     * Показать уведомление
     * @param {string} message - Текст уведомления
     * @param {string} type - Тип: 'success', 'error', 'warning', 'info'
     * @param {number} duration - Время показа в мс (0 - не скрывать автоматически)
     */
    show(message, type = 'info', duration = this.defaultDuration) {
        // Создаем элемент уведомления
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        
        // Иконки для разных типов
        const icons = {
            success: '✅',
            error: '❌',
            warning: '⚠️',
            info: 'ℹ️'
        };

        // Добавляем стили для конкретного уведомления
        notification.style.cssText = `
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            padding: 16px 20px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            transform: translateX(120%);
            transition: transform 0.3s ease;
            pointer-events: auto;
            cursor: pointer;
            border-left: 4px solid ${this.getBorderColor(type)};
            animation: slideIn 0.3s forwards;
            max-width: 350px;
            word-break: break-word;
        `;

        // Добавляем содержимое
        notification.innerHTML = `
            <span style="font-size: 20px;">${icons[type]}</span>
            <span style="flex: 1; font-size: 14px; line-height: 1.5; color: #333;">${message}</span>
            <button class="notification-close" style="
                background: none;
                border: none;
                font-size: 18px;
                cursor: pointer;
                color: #999;
                padding: 0 4px;
                margin-left: 8px;
                transition: color 0.2s;
            ">×</button>
        `;

        // Добавляем в контейнер
        this.container.appendChild(notification);

        // Добавляем в массив уведомлений
        this.notifications.push(notification);

        // Контролируем количество уведомлений
        if (this.notifications.length > this.maxNotifications) {
            const oldest = this.notifications.shift();
            this.removeNotification(oldest);
        }

        // Закрытие по клику на кнопку
        const closeBtn = notification.querySelector('.notification-close');
        closeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            this.removeNotification(notification);
        });

        // Закрытие по клику на само уведомление
        notification.addEventListener('click', () => {
            this.removeNotification(notification);
        });

        // Автоматическое скрытие
        if (duration > 0) {
            setTimeout(() => {
                this.removeNotification(notification);
            }, duration);
        }
    }

    getBorderColor(type) {
        const colors = {
            success: '#4caf50',
            error: '#f44336',
            warning: '#ff9800',
            info: '#2196f3'
        };
        return colors[type] || colors.info;
    }

    removeNotification(notification) {
        if (!notification || !notification.parentNode) return;

        notification.style.animation = 'slideOut 0.3s forwards';
        
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
                // Удаляем из массива
                const index = this.notifications.indexOf(notification);
                if (index > -1) this.notifications.splice(index, 1);
            }
        }, 300);
    }

    // Удобные методы для разных типов
    success(message, duration) {
        this.show(message, 'success', duration);
    }

    error(message, duration) {
        this.show(message, 'error', duration);
    }

    warning(message, duration) {
        this.show(message, 'warning', duration);
    }

    info(message, duration) {
        this.show(message, 'info', duration);
    }

    // Очистить все уведомления
    clearAll() {
        this.notifications.forEach(notification => {
            if (notification.parentNode) {
                notification.remove();
            }
        });
        this.notifications = [];
    }
}