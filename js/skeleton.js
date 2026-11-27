export default class SkeletonLoader {
    constructor() {
        this.skeletonElements = [];
        this.init();
    }

    init() {
        this.collectSkeletonElements();
        this.setupMutationObserver();
    }

    collectSkeletonElements() {
        document.querySelectorAll("[data-render-target]").forEach((el) => {
            this.addSkeletonToElement(el);
        });
    }

    setupMutationObserver() {
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach((node) => {
                    if (node.nodeType === 1) {
                        if (node.hasAttribute && node.hasAttribute('data-render-target')) {
                            this.addSkeletonToElement(node);
                        }
                        if (node.querySelectorAll) {
                            node.querySelectorAll('[data-render-target]').forEach(el => {
                                this.addSkeletonToElement(el);
                            });
                        }
                    }
                });
            });
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }

    addSkeletonToElement(el) {
        if (this.skeletonElements.includes(el)) return;

        this.skeletonElements.push(el);

        // Добавляем базовый класс скелетона
        el.classList.add('skeleton');

        // Определяем тип скелетона из атрибута data-render-target
        const type = el.dataset.renderTarget; // например "text", "title-lg" и т.д.
        if (type) {
            // Добавляем класс-модификатор, если он существует (иначе игнорируем)
            const modifierClass = `skeleton-${type}`;
            el.classList.add(modifierClass);
        } else {
            // Если тип не указан, пробуем сохранить оригинальные размеры (как раньше)
            const computedStyle = window.getComputedStyle(el);
            if (!el.style.height && computedStyle.height !== 'auto') {
                el.style.height = computedStyle.height;
            }
        }

        // Сохраняем оригинальный текст, если он есть
        if (el.textContent && el.textContent.trim() !== '' && el.textContent !== 'Загрузка...') {
            el.dataset.originalText = el.textContent;
        }

        // Если текст пустой или 'undefined', ставим заглушку
        if (!el.textContent.trim() || el.textContent === 'undefined') {
            el.textContent = 'Загрузка...';
        }
    }

    hideSkeletonForElement(el) {
        // Удаляем все скелетон-классы
        el.classList.remove('skeleton');
        const type = el.dataset.renderTarget;
        if (type) {
            el.classList.remove(`skeleton-${type}`);
        }
        el.style.height = ''; // сбрасываем inline-высоту

        // Восстанавливаем текст, если он был заменён заглушкой
        if (el.textContent === 'Загрузка...' && el.dataset.originalText) {
            el.textContent = el.dataset.originalText;
        }
    }

    hideAllSkeletons() {
        this.skeletonElements.forEach(el => {
            if (el && el.classList) {
                this.hideSkeletonForElement(el);
            }
        });
        this.skeletonElements = [];
    }

    updateAfterDataLoad() {
        document.querySelectorAll("[data-render-target]").forEach(el => {
            if (el.textContent && 
                el.textContent !== 'Загрузка...' && 
                el.textContent.trim() !== '' &&
                el.classList.contains('skeleton')) {

                this.hideSkeletonForElement(el);
            }
        });
    }
}