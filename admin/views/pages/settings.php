<!-- Page header -->
<div class="page-header">
    <h1 class="page-title">Настройки</h1>
    <p class="page-description">Управление настройками системы</p>
</div>

<!-- Settings tabs -->
<div class="content-card">
    <div class="card-body">
        <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">Основные</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="notifications-tab" data-bs-toggle="tab" data-bs-target="#notifications" type="button" role="tab">Уведомления</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab">Безопасность</button>
            </li>
        </ul>
        <div class="tab-content p-3" id="settingsTabsContent">
            <div class="tab-pane fade show active" id="general" role="tabpanel">
                <form>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="systemName" class="form-label">Название системы</label>
                            <input type="text" class="form-control" id="systemName" value="Система управления олимпиадами">
                        </div>
                        <div class="col-md-6">
                            <label for="adminEmail" class="form-label">Email администратора</label>
                            <input type="email" class="form-control" id="adminEmail" value="admin@olympiads.ru">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="timezone" class="form-label">Часовой пояс</label>
                            <select class="form-select" id="timezone">
                                <option selected>Москва (UTC+3)</option>
                                <option>Калининград (UTC+2)</option>
                                <option>Екатеринбург (UTC+5)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="language" class="form-label">Язык</label>
                            <select class="form-select" id="language">
                                <option selected>Русский</option>
                                <option>English</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="systemDescription" class="form-label">Описание системы</label>
                        <textarea class="form-control" id="systemDescription" rows="3">Система для управления олимпиадами и участниками</textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                </form>
            </div>
            <div class="tab-pane fade" id="notifications" role="tabpanel">
                <form>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="emailNotifications" checked>
                        <label class="form-check-label" for="emailNotifications">Email уведомления</label>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="newRegistration" checked>
                        <label class="form-check-label" for="newRegistration">Уведомлять о новых регистрациях</label>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="olympiadResults">
                        <label class="form-check-label" for="olympiadResults">Уведомлять о результатах олимпиад</label>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="systemUpdates" checked>
                        <label class="form-check-label" for="systemUpdates">Уведомлять об обновлениях системы</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Сохранить настройки</button>
                </form>
            </div>
            <div class="tab-pane fade" id="security" role="tabpanel">
                <form>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="currentPassword" class="form-label">Текущий пароль</label>
                            <input type="password" class="form-control" id="currentPassword">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="newPassword" class="form-label">Новый пароль</label>
                            <input type="password" class="form-control" id="newPassword">
                        </div>
                        <div class="col-md-6">
                            <label for="confirmPassword" class="form-label">Подтверждение пароля</label>
                            <input type="password" class="form-control" id="confirmPassword">
                        </div>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="twoFactorAuth">
                        <label class="form-check-label" for="twoFactorAuth">Двухфакторная аутентификация</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Обновить пароль</button>
                </form>
            </div>
        </div>
    </div>
</div>