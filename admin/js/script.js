// Основной JavaScript для панели администратора

document.addEventListener('DOMContentLoaded', function() {
    // Инициализация активного пункта меню в сайдбаре
    initSidebar();
    
    // Инициализация фильтров на странице олимпиад
    if (document.getElementById('olympiadsTable')) {
        initOlympiadFilters();
    }
    
    // Инициализация вкладок на странице настроек
    if (document.getElementById('settingsTabs')) {
        initSettingsTabs();
    }
    
    // Обработчики для кнопок добавления
    const addOlympiadBtn = document.getElementById('addOlympiadBtn');
    if (addOlympiadBtn) {
        addOlympiadBtn.addEventListener('click', function() {
            showAddOlympiadModal();
        });
    }
    
    const addParticipantBtn = document.getElementById('addParticipantBtn');
    if (addParticipantBtn) {
        addParticipantBtn.addEventListener('click', function() {
            showAddParticipantModal();
        });
    }
    
    // Обработчик сброса фильтров
    const resetFiltersBtn = document.getElementById('resetFilters');
    if (resetFiltersBtn) {
        resetFiltersBtn.addEventListener('click', function() {
            resetFilters();
        });
    }
});

// Инициализация сайдбара
function initSidebar() {
    const currentPage = window.location.pathname.split('/').pop() || 'index.html';
    const navLinks = document.querySelectorAll('.sidebar .nav-link');
    
    navLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (href === currentPage) {
            link.classList.add('active');
        } else {
            link.classList.remove('active');
        }
        
        link.addEventListener('click', function() {
            navLinks.forEach(item => item.classList.remove('active'));
            this.classList.add('active');
        });
    });
}

// Инициализация фильтров олимпиад
function initOlympiadFilters() {
    const subjectFilter = document.getElementById('subjectFilter');
    const statusFilter = document.getElementById('statusFilter');
    const dateFilter = document.getElementById('dateFilter');
    
    if (subjectFilter) {
        subjectFilter.addEventListener('change', filterOlympiads);
    }
    
    if (statusFilter) {
        statusFilter.addEventListener('change', filterOlympiads);
    }
    
    if (dateFilter) {
        dateFilter.addEventListener('change', filterOlympiads);
    }
}

// Фильтрация олимпиад
function filterOlympiads() {
    const subjectValue = document.getElementById('subjectFilter').value;
    const statusValue = document.getElementById('statusFilter').value;
    const dateValue = document.getElementById('dateFilter').value;
    
    const rows = document.querySelectorAll('#olympiadsTable tbody tr');
    
    rows.forEach(row => {
        let showRow = true;
        const subject = row.cells[1].textContent.toLowerCase();
        const status = row.cells[5].querySelector('.status-badge').textContent.toLowerCase();
        const date = row.cells[2].textContent;
        
        if (subjectValue && !subject.includes(subjectValue)) {
            showRow = false;
        }
        
        if (statusValue && !status.includes(statusValue)) {
            showRow = false;
        }
        
        if (dateValue && date !== dateValue) {
            showRow = false;
        }
        
        row.style.display = showRow ? '' : 'none';
    });
}

// Сброс фильтров
function resetFilters() {
    document.getElementById('subjectFilter').value = '';
    document.getElementById('statusFilter').value = '';
    document.getElementById('dateFilter').value = '';
    
    const rows = document.querySelectorAll('#olympiadsTable tbody tr');
    rows.forEach(row => {
        row.style.display = '';
    });
}

// Инициализация вкладок настроек
function initSettingsTabs() {
    const triggerTabList = [].slice.call(document.querySelectorAll('#settingsTabs button'));
    triggerTabList.forEach(function (triggerEl) {
        const tabTrigger = new bootstrap.Tab(triggerEl);
        
        triggerEl.addEventListener('click', function (event) {
            event.preventDefault();
            tabTrigger.show();
        });
    });
}

// Модальное окно добавления олимпиады
function showAddOlympiadModal() {
    // В реальном приложении здесь будет код для показа модального окна
    alert('Функция добавления олимпиады будет реализована в бэкенде');
}

// Модальное окно добавления участника
function showAddParticipantModal() {
    // В реальном приложении здесь будет код для показа модального окна
    alert('Функция добавления участника будет реализована в бэкенде');
}

// Обновление статистики (имитация)
function updateStatistics() {
    // В реальном приложении здесь будет AJAX запрос к серверу
    const statValues = document.querySelectorAll('.stat-value');
    if (statValues.length > 0) {
        // Обновляем значения статистики
        setTimeout(() => {
            statValues[0].textContent = '20';
            statValues[1].textContent = '1,624';
            statValues[2].textContent = '1,305';
            statValues[3].textContent = '92%';
        }, 1000);
    }
}

// Инициализация при загрузке страницы
updateStatistics();