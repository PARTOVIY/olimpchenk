<div class="modal" id="authModal">
    <div class="modal-form">
        <span class="close-btn" id="closeModal">&times;</span>
        <h2>Вход</h2>
        <div class="form-group">
            <label for="emailAuth">Email</label>
            <input type="email" id="emailAuth" placeholder="Введите email" required>
        </div>
        <div class="form-group">
            <label for="passwordAuth">Пароль</label>
            <input type="password" id="passwordAuth" placeholder="Введите пароль" required>
        </div>
        <div class="form-actions">
            <button class="btn-submit" onclick="authUser();">Войти</button>
            <button class="btn-cancel signup-link" data-modal="signupModal">Регистрация</button>
        </div>
    </div>
</div>