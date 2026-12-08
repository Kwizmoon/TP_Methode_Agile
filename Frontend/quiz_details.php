<?php

require_once '../middleware/auth.php';

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail du Quiz</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

<?php require_once 'header.php'; ?>

<div class="dashboard quiz-details-page">

    <div id="quiz-container">
        <div class="quiz-etat-card">
            <p>Chargement du quiz...</p>
        </div>
    </div>

</div>

<script>

    const params = new URLSearchParams(window.location.search);
    const quizId = params.get("id");
    let statutQuiz = null;

    function escapeHtml(valeur) {
        if (valeur === null || valeur === undefined) return '';
        return String(valeur)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    if (!quizId) {
        document.getElementById("quiz-container").innerHTML = `
            <div class="quiz-etat-card">
                <p>Aucun quiz sélectionné.</p>
            </div>
        `;
    } else {

        fetch(`../api/get_quiz_details.php?id=${encodeURIComponent(quizId)}`)
            .then(async response => {
                const text = await response.text();

                try {
                    return JSON.parse(text);
                } catch (error) {
                    throw new Error("La réponse du serveur n'est pas un JSON valide. Vérifie la console.");
                }
            })
            .then(data => {

                if (!data.success) {
                    document.getElementById("quiz-container").innerHTML = `
                        <div class="quiz-etat-card">
                            <p>${escapeHtml(data.message)}</p>
                        </div>
                    `;
                    return;
                }

                const quiz = data.quiz;
                const nbQuestions = Array.isArray(quiz.questions) ? quiz.questions.length : 0;

                let html = `
                    <section class="quiz-header-card">
                        <div class="quiz-header-top">
                            <div>
                                <span class="quiz-badge-count">${nbQuestions} question${nbQuestions > 1 ? 's' : ''}</span>
                                <h1>${escapeHtml(quiz.titre)}</h1>
                            </div>
                            <div id="zone-statut"></div>
                        </div>

                        <p class="quiz-description">${escapeHtml(quiz.description || 'Aucune description fournie.')}</p>

                        <div class="quiz-toolbar">
                            <button class="btn" id="btn-modifier-quiz" onclick="toggleEdition()">Modifier le quiz</button>
                        </div>
                    </section>

                    <section class="quiz-questions-liste">
                `;

                if (nbQuestions === 0) {
                    html += `
                        <div class="quiz-etat-card">
                            <p>Ce quiz ne contient encore aucune question.</p>
                        </div>
                    `;
                } else {
                    quiz.questions.forEach((question, index) => {
                        html += `
                            <article class="quiz-question-card">
                                <div class="quiz-question-entete">
                                    <span class="quiz-question-num">Question ${index + 1}</span>
                                    <div class="question-actions">
                                        <button class="btn btn-sm" onclick="window.location.href='modifier_question.php?id=${encodeURIComponent(question.id)}'">Modifier</button>
                                        <button class="btn btn-sm btn-danger-outline" onclick="supprimerQuestion(${question.id})">Supprimer</button>
                                    </div>
                                </div>

                                <h2 class="quiz-question-titre">${escapeHtml(question.text)}</h2>

                                <ul class="quiz-reponses-liste">
                        `;

                        (question.reponses || []).forEach(reponse => {
                            const estVraie = reponse.est_vrai == 1;
                            html += `
                                <li class="quiz-reponse-item ${estVraie ? 'est-vraie' : ''}">
                                    <span class="reponse-texte">${escapeHtml(reponse.text)}</span>
                                    ${estVraie ? '<span class="badge-bonne-reponse">✅ Bonne réponse</span>' : ''}
                                </li>
                            `;
                        });

                        html += `
                                </ul>
                            </article>
                        `;
                    });
                }

                html += `</section>`;

                document.getElementById("quiz-container").innerHTML = html;

                statutQuiz = quiz.statut;
                afficherStatut(statutQuiz);

            })
            .catch(error => {

                console.error(error);

                document.getElementById("quiz-container").innerHTML = `
                    <div class="quiz-etat-card">
                        <p>Erreur lors du chargement du quiz.</p>
                    </div>
                `;

            });
    }

    // Affiche "Quiz publié" ou le bouton Publier selon le statut
    function afficherStatut(statut) {
        const zoneStatut = document.getElementById("zone-statut");
        if (!zoneStatut) return;

        if (statut === 'Publié') {
            zoneStatut.innerHTML = `<span class="statut-pill statut-publie">✅ Quiz publié</span>`;
        } else {
            zoneStatut.innerHTML = `
                <span class="statut-pill statut-brouillon">Brouillon</span>
                <button class="btn btn-publier" onclick="publierQuiz()">Publier</button>
            `;
        }
    }

    // Entrer / sortir du mode modification
    // En entrant, un quiz publié repasse en Brouillon (BD)
    async function toggleEdition() {
        const container = document.getElementById("quiz-container");
        const entrerEdition = !container.classList.contains("mode-edition");

        if (entrerEdition && statutQuiz === 'Publié') {
            try {
                const response = await fetch('../api/brouillon_quiz.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ quiz_id: quizId })
                });
                const result = await response.json();

                if (!result.success) {
                    alert(result.message || 'Erreur lors du changement de statut.');
                    return;
                }

                statutQuiz = 'Brouillon';
                afficherStatut(statutQuiz);
            } catch (error) {
                console.error(error);
                alert('Impossible de communiquer avec le serveur.');
                return;
            }
        }

        container.classList.toggle("mode-edition", entrerEdition);
        document.getElementById("btn-modifier-quiz").textContent =
            entrerEdition ? "Terminer la modification" : "Modifier le quiz";
    }

    // Publier le quiz (statut -> Publié)
    async function publierQuiz() {
        try {
            const response = await fetch('../api/publier_quiz.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ quiz_id: quizId })
            });
            const result = await response.json();

            if (result.success) {
                location.reload();
            } else {
                alert(result.message || 'Erreur lors de la publication.');
            }
        } catch (error) {
            console.error(error);
            alert('Impossible de communiquer avec le serveur.');
        }
    }

    // Supprimer une question après confirmation
    async function supprimerQuestion(questionId) {
        if (!confirm('Voulez-vous vraiment supprimer cette question ?')) {
            return;
        }

        try {
            const response = await fetch('../api/supprimer_question.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ question_id: questionId })
            });
            const result = await response.json();

            if (result.success) {
                location.reload();
            } else {
                alert(result.message || 'Erreur lors de la suppression.');
            }
        } catch (error) {
            console.error(error);
            alert('Impossible de communiquer avec le serveur.');
        }
    }

</script>

</body>
</html>