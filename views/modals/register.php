<div class="modal" id="signupModal">
    <div class="modal-form">
        <span class="close-btn" id="closeModal">&times;</span>
        <h2>Регистрация</h2>
        <div class="form-group">
            <label for="FullName">ФИО</label>
            <input type="text" id="FullName" placeholder="Введите ФИО" required>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" placeholder="Введите email" required>
        </div>
        <div class="form-group">
            <label for="nameEducation">Наименование образовательного учреждения</label>
            <input type="text" id="nameEducation" placeholder="Введите образовательное учреждение" required>
        </div>
        <div class="form-group">
            <label for="class">Класс / курс</label>
            <input type="text" id="class" placeholder="Введите класс / курс" required>
        </div>
        <div class="form-group">
            <label for="password">Пароль</label>
            <input type="password" id="password" placeholder="Введите пароль" required>
        </div>
        <div class="form-group">
            <label for="confirmPassword">Подтверждение пароля</label>
            <input type="password" id="confirmPassword" placeholder="Введите пароль" required>
        </div>
        <div class="form-actions">
            <button class="btn-submit" onclick="registerUser();">Зарегистрироваться</button>
            <button class="btn-cancel login-link" data-modal="authModal">Авторизация</button>
        </div>
    </div>
</div>