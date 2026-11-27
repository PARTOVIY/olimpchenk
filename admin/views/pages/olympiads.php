<!-- Page header -->
<div class="page-header">
    <h1 class="page-title">Олимпиады</h1>
    <p class="page-description">Управление всеми олимпиадами системы</p>
    <div class="page-actions">
        <button class="btn btn-primary" id="addOlympiadBtn">
            <i class="bi bi-plus-circle"></i> Добавить олимпиаду
        </button>
    </div>
</div>

<!-- Filters -->
<div class="filters-card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="subjectFilter" class="form-label">Предмет</label>
                    <select class="form-select" id="subjectFilter">
                        <option value="">Все предметы</option>
                        <option value="math">Математика</option>
                        <option value="physics">Физика</option>
                        <option value="informatics">Информатика</option>
                        <option value="chemistry">Химия</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="statusFilter" class="form-label">Статус</label>
                    <select class="form-select" id="statusFilter">
                        <option value="">Все статусы</option>
                        <option value="active">Активные</option>
                        <option value="upcoming">Предстоящие</option>
                        <option value="completed">Завершенные</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="dateFilter" class="form-label">Дата</label>
                    <input type="date" class="form-control" id="dateFilter">
                </div>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-outline-secondary w-100" id="resetFilters">
                    <i class="bi bi-arrow-clockwise"></i> Сбросить
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Olympiads table -->
<div class="content-card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="olympiadsTable">
                <thead>
                    <tr>
                        <th>Название</th>
                        <th>Предмет</th>
                        <th>Дата начала</th>
                        <th>Дата окончания</th>
                        <th>Участники</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Математическая олимпиада</td>
                        <td>Математика</td>
                        <td>15.05.2023</td>
                        <td>20.05.2023</td>
                        <td>245</td>
                        <td><span class="status-badge status-active">Активна</span></td>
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
                        <td>Олимпиада по информатике</td>
                        <td>Информатика</td>
                        <td>20.05.2023</td>
                        <td>25.05.2023</td>
                        <td>189</td>
                        <td><span class="status-badge status-upcoming">Скоро</span></td>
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
                        <td>Физическая олимпиада</td>
                        <td>Физика</td>
                        <td>10.05.2023</td>
                        <td>15.05.2023</td>
                        <td>156</td>
                        <td><span class="status-badge status-completed">Завершена</span></td>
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