<?php

require_once '../middleware/auth.php';

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Détail du Quiz</title>

    <link rel="stylesheet" href="style.css">

    <style>
        .question-actions {
            display: none;
        }

        #quiz-container.mode-edition .question-actions {
            display: block;
        }
    </style>
</head>

<body>

<?php require_once 'header.php'; ?>

<div class="dashboard">

    <div id="quiz-container">
        <p>Chargement du quiz...</p>
    </div>

</div>

<script>

    const params = new URLSearchParams(window.location.search);
    const quizId = params.get("id");
    let statutQuiz = null;

    if (!quizId) {
        document.getElementById("quiz-container").innerHTML =
            "<p>Aucun quiz sélectionné.</p>";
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
                    document.getElementById("quiz-container").innerHTML =
                        `<p>${data.message}</p>`;
                    return;
                }

                const quiz = data.quiz;

                let html = `
                    <div class="welcome-card">
                        <h1>${quiz.titre}</h1>
                        <p>${quiz.description}</p>
                        <div id="zone-statut"></div>
                        <button class="btn" id="btn-modifier-quiz" onclick="toggleEdition()">Modifier le quiz</button>
                    </div>
                `;

                quiz.questions.forEach(question => {

                    html += `
                        <div class="card">
                            <h2>${question.text}</h2>
                            <ul>
                    `;

                    question.reponses.forEach(reponse => {
                        html += `
                            <li>
                                ${reponse.text}
                                ${reponse.est_vrai == 1 ? '✅' : ''}
                            </li>
                        `;
                    });

                    html += `
                            </ul>
                            <div class="question-actions">
                                <button class="btn" onclick="window.location.href='modifier_question.php?id=${question.id}'">Modifier</button>
                                <button class="btn" onclick="supprimerQuestion(${question.id})">Supprimer</button>
                            </div>
                        </div>
                    `;

                });

                document.getElementById("quiz-container").innerHTML = html;

                statutQuiz = quiz.statut;
                afficherStatut(statutQuiz);

            })
            .catch(error => {

                console.error(error);

                document.getElementById("quiz-container").innerHTML =
                    `<p>Erreur lors du chargement du quiz.</p>`;

            });
    }

    // Affiche "Quiz publié" ou le bouton Publier selon le statut
    function afficherStatut(statut) {
        document.getElementById("zone-statut").innerHTML =
            statut === 'Publié'
                ? '<p>✅ Quiz publié</p>'
                : '<button class="btn" onclick="publierQuiz()">Publier</button>';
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