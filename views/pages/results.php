<div id="results-container">
        <section class="results-section">
                <div class="results-header">
                    <h1 class="results-title">Результаты олимпиады</h1>
                    <p class="results-description">Здесь вы можете увидеть свои результаты по каждой номинации, в которой участвовали.</p>
                    <btn class="btn btn-fitsize btn-backtohistory" onclick="window.history.back();">« Назад</a>
                </div>
                <div class="results-content">
                        <table>
                                <thead>
                                        <tr>
                                                <th scope="col">Вопрос</th>
                                                <th scope="col">Ваш ответ</th>
                                                <th scope="col">Правильный ответ</th>
                                                <th scope="col">Итог</th>
                                        </tr>
                                </thead>
                                <tbody>
                                </tbody>
                                <tfoot>
                                        <tr>
                                                <th scope="row" colspan="3">Баллов набрано</th>
                                                <td id="result_score">0 / 0</td>
                                        </tr>
                                </tfoot>
                        </table>
                        <button class="btn btn-results" onclick="window.OlympiadResultsPage.downloadSertificate()" disabled>Скачать сертификат (в разработке)</button>
                </div>
        </section>
</div>