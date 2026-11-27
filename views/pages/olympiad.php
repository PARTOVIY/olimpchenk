<!-- Загрузка данных через JS -->
<div class="about-olympiad">
    <div class="container">
        <h1 class="section-title">ИНФОРМАЦИЯ О НОМИНАЦИИ</h1>
        <div id="olympiad-detail" class="loading">
            <div class="about-layout">
                <div class="about-main-text">
                    <h2 data-render-target="title"></h2>
                    <p data-render-target="description"></p>
                </div>
                <div class="about-side-blocks">
                    <div class="info-block">
                        <h3 class="block-title">Даты проведения</h3>
                        <p><strong>Начало:</strong> <span data-render-target="start_time"></span></p>
                        <p><strong>Окончание:</strong> <span data-render-target="end_time"></span></p>
                    </div>
                    <div class="info-block duration-highlight">
                        <h3 class="block-title">⏱ Время на выполнение</h3>
                        <div class="duration-value" data-render-target="duration_minutes"></div>
                    </div>
                    <div class="info-block registration-block">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>