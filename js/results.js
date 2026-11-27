export default class OlympiadResultsPage {
    constructor() {
        this.container = document.getElementById('results-container');
        this.results_container = document.querySelector('.results-content');
        if (this.container) {
            this.init();
        }
    }

    getOlympiadIdFromUrl() {
        return window.location.pathname.split("/").filter(Boolean)[1];
    }

    async init() {
        await this.loadResults();
    }

    async loadResults() {
        try{
            const profileRes = await fetch(`/api/v2/results/${this.getOlympiadIdFromUrl()}/me`, {
                method: 'GET',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' }
            });
            if (!profileRes.ok) throw new Error(`Профиль: HTTP ${profileRes.status}`);
            const profileData = await profileRes.json();

            this.results_container.querySelector("table tbody").innerHTML = "";
            profileData.data.answers.forEach(element => {
                var checkAnswer = "";
                if (element.isCorrectAnswer) {
                    checkAnswer = "Верно";
                }
                else {
                    checkAnswer = "Неверно";
                }

                if(element.type != "radio" && element.type != "checkbox") {
                    checkAnswer = "На проверке";
                }

                this.results_container.querySelector("table tbody").innerHTML += `
                    <tr>
                            <th scope="row">${element.task_title}</th>
                            <td>${element.my_answer}</td>
                            <td>${element.correctAnswerText ?? "-"}</td>
                            <td>${checkAnswer}</td>
                    </tr>
                `;
            });
            this.results_container.querySelector("table #result_score").textContent = `${profileData.data.score} / ${profileData.data.max_score}`;
        }
        catch{

        }
    }

    async downloadSertificate(){
        
    }
}