<style>
  .logo-link {
    display: flex;
    align-items: center;
    text-decoration: none !important;
    color: inherit !important;
    gap: 8px; /* Отступ между логотипом и текстом — как во втором варианте */
  }
  .logo-link:hover {
    opacity: 0.95;
  }
  .logo-text {
    display: flex;
    flex-direction: column;
    justify-content: center;
    line-height: 1.2;
  }
  .logo-text span {
    font-size: 0.9em;
    color: inherit;
  }

  .header-profile {
    display: flex;
    gap: 1rem;

    .profile-avatar-container {
        position: relative;
    }

    .profile-avatar {
        width: 2rem;
        height: 2rem;
        border-radius: 50%;
        background: #0366d6;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        font-weight: bold;
        font-family: 'Segoe UI', sans-serif;
        cursor: pointer;
        transition: transform 0.2s;
        padding: .25rem;
    }
    .profile-info {
        display: flex;
        align-items: center;
    }

    .profile-avatar:hover {
        transform: scale(1.05);
    }

    .status-dot {
        position: absolute;
        bottom: 0;
        right: 0;
        width: 12px;
        height: 12px;
        background: #28a745;
        border-radius: 50%;
        border: 2px solid white;
    }
  }
</style>

<header>
    <div class="main-header container">
        <div class="logo">
            <a href="/" class="logo-link">
                <img src="/../assets/image/logochenk.png" alt="Логотип" style="height: 40px; width: auto;">
                <div class="logo-text">
                    ОЛИМПИАДА<br><span>Челябинский энергетический колледж им. С.М. Кирова</span>
                </div>
            </a>
        </div>
        <div class="hrefs">
            <a href="/">ГЛАВНАЯ</a>
            <a href="/olympiads" class="">ОЛИМПИАДЫ</a>
            <!--
            <a href="/users" class="">УЧАСТНИКИ</a>
            -->
            <?
            if (isset($_COOKIE["access_token"])) {
            ?>  
                <a href="/profile" class="profile-link">
                    <div class="header-profile">
                        <div class="profile-avatar-container">
                            <div class="profile-avatar" id="avatar-circle" data-render-target="" data-original-text=""></div>
                            <span class="status-dot"></span>
                        </div>
                        <div class="profile-info">
                            <p class="skeleton-text profile-name" id="profile-name" data-render-target="full_name">Иванов Артём</p>
                        </div>
                    </div>
                </a>
            <?
            } else {
                ?><a href="#" class="login-link" data-modal="authModal">ВОЙТИ</a><?
            }
            ?>
        </div>
    </div>
</header>