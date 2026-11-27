<div class="profile-container">
    <!-- Профиль -->
    <section class="profile-section">
        <div class="profile-avatar-container">
            <div class="skeleton profile-avatar" id="avatar-circle" data-render-target=""></div>
            <span class="status-dot"></span>
        </div>
        <div class="profile-info">
            <h1 class="skeleton skeleton-title-lg profile-name" id="profile-name" data-render-target="full_name"></h1>
            <p class="skeleton skeleton-text profile-username" id="profile-username" data-render-target="role"></p>
            <p class="skeleton skeleton-text profile-bio" data-render-target="school"></p>

            <div class="profile-stats">
                <div class="stat-item">
                    <strong class="skeleton skeleton-text" data-render-target="total">0</strong> Всего
                </div>
                <div class="stat-item">
                    <strong class="skeleton skeleton-text" data-render-target="completed">0</strong> Завершено
                </div>
                <div class="stat-item">
                    <strong class="skeleton skeleton-text" data-render-target="inProgress">0</strong> В процессе
                </div>
            </div>

            <div class="profile-actions">
                <button class="btn btn-primary" disabled>Редактировать профиль <span style="font-size: 0.8em;">(в разработке)</span></button>
                <a href="/?logout" class="btn btn-outline">Выйти</a>
            </div>
        </div>
    </section>

    <!-- Навигация -->
    <div class="profile-tabs">
        <a href="#" class="tab active" data-tab="nominations">Мои олимпиады</a>
        <!-- <a href="#" class="tab" data-tab="results" disabled>Результаты</a>
        <a href="#" class="tab" data-tab="certificates" disabled>Сертификаты</a> -->
    </div>

    <!-- Номинации -->
    <section class="nominations-section">
        <!-- <h2 class="section-title">МОИ НОМИНАЦИИ</h2> -->
        <div class="nominations-grid">
            <p class="skeleton no-data" data-render-target>Загрузка...</p>
        </div>
    </section>

    <!-- Результаты -->
    <section class="results-section" style="display:none;">
        <!-- <h2 class="section-title">МОИ РЕЗУЛЬТАТЫ</h2> -->
        <div class="results-container">
            <p class="skeleton no-data">Загрузка...</p>
        </div>
    </section>

    <!-- Сертификаты -->
    <section class="certificates-section" style="display:none;">
        <!-- <h2 class="section-title">СЕРТИФИКАТЫ</h2> -->
        <div class="certificates-filter">
            <label for="certificate-year">Год:</label>
            <select id="certificate-year" class="form-select">
                <!-- Заполнится через JS -->
            </select>
        </div>
        <div class="certificates-list">
            <p class="no-data">Выберите год для отображения сертификатов.</p>
        </div>
    </section>
</div>