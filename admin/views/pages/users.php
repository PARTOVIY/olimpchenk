<!-- Page header -->
<div class="page-header">
    <h1 class="page-title">Участники</h1>
    <p class="page-description">Управление участниками олимпиад</p>
    <div class="page-actions">
        <button class="btn btn-primary" id="addParticipantBtn">
            <i class="bi bi-person-plus"></i> Добавить участника
        </button>
    </div>
</div>

<!-- Participants table -->
<div class="content-card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="participantsTable">
                <thead>
                    <tr>
                        <th>ФИО</th>
                        <th>Email</th>
                        <th>Образовательное учреждение</th>
                        <th>Класс</th>
                        <th>Олимпиады</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Иванов Алексей Петрович</td>
                        <td>ivanov@example.com</td>
                        <td>Школа №45</td>
                        <td>10</td>
                        <td>3</td>
                        <td><span class="status-badge status-active">Активен</span></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-sm btn-outline-primary" title="Просмотр">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-secondary" title="Редактировать">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" title="Удалить">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>Петрова Мария Сергеевна</td>
                        <td>petrova@example.com</td>
                        <td>Лицей №3</td>
                        <td>11</td>
                        <td>2</td>
                        <td><span class="status-badge status-active">Активен</span></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-sm btn-outline-primary" title="Просмотр">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-secondary" title="Редактировать">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" title="Удалить">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>Сидоров Дмитрий Иванович</td>
                        <td>sidorov@example.com</td>
                        <td>Гимназия №7</td>
                        <td>9</td>
                        <td>1</td>
                        <td><span class="status-badge status-inactive">Неактивен</span></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-sm btn-outline-primary" title="Просмотр">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-secondary" title="Редактировать">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" title="Удалить">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>