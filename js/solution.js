export default class OlympiadSolution {
    constructor() {
        this.currentTask = 0;
        this.olympiadData = null;
        this.olympiadId = this.getOlympiadIdFromUrl();
        this.editor = null;
        this.answers = [];
        this.totalSeconds = 0;               // общее время олимпиады в секундах
        this.remainingSeconds = 0;            // оставшееся время в секундах
        this.startTime = null;                 // момент начала (timestamp)
        this.timerInterval = null;              // идентификатор интервала
        this.init();
    }

    getOlympiadIdFromUrl() {
        return window.location.pathname.split("/").filter(Boolean)[1];
    }

    async init() { 
        this.setupEventListeners(); // Накидываем обработчик на кнопку
        await this.loadOlympiad(0); // Загружаем данные об олимпиаде и отображаем первое задание
        this.addStyles(); // Доп. стили (под вопросом)
    }

    setupEventListeners() {
        const button = document.querySelector('#quiz-form #submit-btn');
        if (button) {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                this.sendAnswer();
            });
        }
    }

    async loadOlympiad(task = 0) {
        const elCountTasks = document.getElementById("total-questions");
        const elQuestionTitle = document.getElementById("question-text");
        const elQuestionDescription = document.getElementById("question-description");
        const elAnswerOptions = document.getElementById("answer-options");
        const elCurrentAnswer = document.getElementById("current-question");
        const elQuizTimer = document.getElementById("quiz-timer"); // элемент для таймера
        
        this.currentTask = task;

        try {
            const response = await fetch(`/api/v2/olympiads/${this.olympiadId}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                },
            });

            if (response.status !== 200) {
                location.href = "/";
                return;
            }

            const result = await response.json();
            this.olympiadData = result.data;

            // Инициализация данных таймера
            this.totalSeconds = this.olympiadData.duration_minutes * 60;
            const storageData = JSON.parse(localStorage.getItem("olympiad_data"));

            // Устанавливаем время начала прохождения олимпиады
            const responseParticipation = await fetch(`/api/v2/participations/${this.olympiadId}/me`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                },
            });
            const resultParticipation = await responseParticipation.json();

            this.startTime = new Date(resultParticipation.data.updated_at);
            this.startTime.setHours(this.startTime.getHours() + 2); // корректируем на UTC+0

            // Вычисляем оставшееся время
            const elapsedSeconds = Math.floor((Date.now() - this.startTime) / 1000);
            this.remainingSeconds = Math.max(0, this.totalSeconds - elapsedSeconds);

            // Если время уже вышло, завершаем олимпиаду
            if (this.remainingSeconds <= 0) {
                this.finishOlympiad();
                return;
            }

            if (task === 0) {
                this.initStorage(); // сохраняем startTime при первом задании
            }

            elCountTasks.textContent = this.olympiadData._countTasks;
            elQuestionTitle.textContent = this.olympiadData.tasks[this.currentTask].title;
            elQuestionDescription.textContent = this.olympiadData.tasks[this.currentTask].description;
            elCurrentAnswer.textContent = this.currentTask + 1;
            
            elAnswerOptions.innerHTML = '';
            this.displayTaskByType(this.olympiadData.tasks[this.currentTask], elAnswerOptions);

            // Запускаем таймер
            this.startTimer();

        } catch (error) {
            console.error('Error loading olympiad:', error);
            // location.href = "/";
        }
    }

    initStorage() {
        localStorage.setItem(
            "olympiad_data",
            JSON.stringify({
                id: this.olympiadId,
                reg_answers: []
            })
        );
    }

    startTimer() {
        if (this.timerInterval) clearInterval(this.timerInterval);
        const elQuizTimer = document.getElementById("quiz-timer");
        if (!elQuizTimer) return;

        // Обновляем отображение каждую секунду
        this.timerInterval = setInterval(() => {
            this.remainingSeconds--;
            if (this.remainingSeconds <= 0) {
                clearInterval(this.timerInterval);
                this.finishOlympiad(); // автоматическое завершение
                return;
            }
            this.updateTimerDisplay();
        }, 1000);

        // Сразу показываем начальное время
        this.updateTimerDisplay();
    }

    updateTimerDisplay() {
        const elQuizTimer = document.getElementById("quiz-timer");
        if (!elQuizTimer) return;
        const hours = Math.floor(this.remainingSeconds / 3600);
        const mins = Math.floor((this.remainingSeconds % 3600) / 60);
        const secs = this.remainingSeconds % 60;
        elQuizTimer.textContent = `${hours.toString().padStart(2, '0')}:${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
    }

    displayTaskByType(task, container) {
        const taskType = task.task_type;
        
        const handlers = {
            code: () => this.displayCodeTask(container),
            text: () => this.displayTextTask(container),
            checkbox: () => this.displayCheckboxTask(task, container),
            radio: () => this.displayRadioTask(task, container)
        };

        const handler = handlers[taskType];
        if (handler) {
            handler();
        } else {
            console.warn('Unknown task type:', taskType);
        }
    }

    displayCodeTask(container) {
        const template = `
            <textarea id="editor">console.log('Hello CodeMirror!');</textarea>
        `;
        container.innerHTML = template;
        
        setTimeout(() => {
            this.editor = CodeMirror.fromTextArea(document.getElementById('editor'), {
                mode: "sublime",
                theme: "default",
                lineNumbers: true,
                autoCloseBrackets: true,
                matchBrackets: true,
                indentUnit: 4
            });
            this.editor.focus();
        }, 0);
    }

    displayTextTask(container) {
        const template = `
            <textarea id="text-answer" class="form-control" rows="4" placeholder="Введите ваш ответ..."></textarea>
        `;
        container.innerHTML = template;
    }

    displayCheckboxTask(task, container) {
        let html = '<div class="checkbox-group">';
        task.answers.forEach(element => {
            html += `
                <div class="checkbox-item">
                    <input type="checkbox" name="answer" id="answer${element.id}" data-option="${element.id}" value="${element.option_text}">
                    <label for="answer${element.id}">${element.option_text}</label>
                </div>
            `;
        });
        html += '</div>';
        container.innerHTML = html;
    }

    displayRadioTask(task, container) {
        let html = '<div class="radio-group">';
        task.answers.forEach(element => {
            html += `
                <div class="radio-item">
                    <input type="radio" name="answer" id="answer${element.id}" data-option="${element.id}" value="${element.option_text}">
                    <label for="answer${element.id}">${element.option_text}</label>
                </div>
            `;
        });
        html += '</div>';
        container.innerHTML = html;
    }

    async sendAnswer() {
        if (!this.olympiadData) {
            console.error('Olympiad data not loaded');
            return;
        }

        const currentTaskData = this.olympiadData.tasks[this.currentTask];
        const answerContainer = document.getElementById("answer-options");
        
        const answer = this.getAnswerByType(currentTaskData.task_type, answerContainer);
        
        if (answer === null || (Array.isArray(answer) && answer.length === 0) || answer === '') {
            window.notification.warning('Пожалуйста, выберите/введите ответ');
            return;
        }

        this.saveAnswerToStorage(currentTaskData, answer);

        const nextTask = this.currentTask + 1;
        
        if (nextTask < this.olympiadData._countTasks) {
            this.currentTask = nextTask;
            await this.loadOlympiad(this.currentTask);
        } else {
            await this.finishOlympiad();
        }
    }

    getAnswerByType(type, container) {
        const answerGetters = {
            code: () => this.editor ? this.editor.getValue() : '',
            text: () => {
                const textarea = container.querySelector('textarea');
                return textarea ? textarea.value : '';
            },
            checkbox: () => {
                const checkboxes = container.querySelectorAll('input[type="checkbox"]:checked');
                return Array.from(checkboxes).map(cb => cb.dataset.option);
            },
            radio: () => {
                const radio = container.querySelector('input[type="radio"]:checked');
                return radio ? radio.dataset.option : null;
            }
        };

        const getter = answerGetters[type];
        return getter ? getter() : null;
    }

    saveAnswerToStorage(task, answer) {
        try {
            const storageData = JSON.parse(localStorage.getItem("olympiad_data"));
            
            if (storageData) {
                storageData.reg_answers.push({
                    id: task.id,
                    type: task.task_type,
                    answer: answer,
                    timestamp: new Date().toISOString()
                });
                
                localStorage.setItem("olympiad_data", JSON.stringify(storageData));
            }
        } catch (error) {
            console.error('Error saving to storage:', error);
        }
    }

    async finishOlympiad() {
        // Останавливаем таймер
        if (this.timerInterval) {
            clearInterval(this.timerInterval);
            this.timerInterval = null;
        }

        const storageData = JSON.parse(localStorage.getItem("olympiad_data"));
        
        try {
            const resultData = {
                answers: storageData.reg_answers
            };

            const response = await fetch(`/api/v2/olympiads/${storageData.id}/finish`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(resultData)
            });

            const result = await response.json();

            if (response.ok) {
                window.notification.success('Олимпиада завершена! Спасибо за участие.');
                localStorage.removeItem("olympiad_data");
                setTimeout(() => { 
                    location.href = "/profile"; 
                }, 5000);
            } else {
                window.notification.error('Ошибка: ' + (result.message || 'Не удалось завершить олимпиаду'));
            }
        } catch (error) {
            console.error('Ошибка при завершении:', error);
            window.notification.error('Произошла ошибка при подключении к серверу');
        }
    }

    addStyles() {
        // Проверяем, добавлены ли уже стили
        if (document.getElementById('olympiad-solution-styles')) return;
        
        const style = document.createElement('style');
        style.id = 'olympiad-solution-styles';
        style.textContent = `
            .checkbox-group, .radio-group {
                display: flex;
                flex-direction: column;
                gap: 10px;
                margin: 15px 0;
            }
            
            .checkbox-item, .radio-item {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            
            .checkbox-item input, .radio-item input {
                width: auto;
                margin: 0;
            }
            
            .form-control {
                width: 100%;
                padding: 8px;
                border: 1px solid #ddd;
                border-radius: 4px;
                font-size: 14px;
            }
            
            #editor {
                border: 1px solid #ddd;
                min-height: 200px;
            }
        `;
        document.head.appendChild(style);
    }
}