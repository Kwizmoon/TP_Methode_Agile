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
                            <button class="btn" id="btn-ajouter-question" style="display: none;" onclick="window.location.href='ajouter_questions.php?quiz_id=${encodeURIComponent(quizId)}&edition=1'">Ajouter une question</button>
                            <button class="btn btn-danger-outline" onclick="supprimerQuiz()">Supprimer le quiz</button>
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
                                    ${estVraie ? '<span class="badge-bonne-reponse">Bonne réponse</span>' : ''}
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

    // Affiche le statut courant et le bouton qui bascule Publier <-> Brouillon
    function afficherStatut(statut) {
        const zoneStatut = document.getElementById("zone-statut");
        if (!zoneStatut) return;

        const estPublie = statut === 'Publié';

        zoneStatut.innerHTML = `
            <span class="statut-pill ${estPublie ? 'statut-publie' : 'statut-brouillon'}">
                ${estPublie ? 'Quiz publié' : 'Brouillon'}
            </span>
            <button type="button" id="btn-statut" class="btn ${estPublie ? '' : 'btn-publier'}" onclick="basculerStatut()">
                ${estPublie ? 'Repasser en brouillon' : 'Publier'}
            </button>
        `;
    }

    // Appelle l'API et met à jour le statut affiché (sans recharger la page)
    async function changerStatut(nouveauStatut) {
        const response = await fetch('../api/changer_statut.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ quiz_id: quizId, statut: nouveauStatut })
        });
        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'Erreur lors du changement de statut.');
        }

        statutQuiz = result.statut;
        afficherStatut(statutQuiz);
    }

    // Bouton toggle: Brouillon -> Publié, Publié -> Brouillon
    async function basculerStatut() {
        const bouton = document.getElementById("btn-statut");
        if (bouton) bouton.disabled = true;

        try {
            await changerStatut(statutQuiz === 'Publié' ? 'Brouillon' : 'Publié');
        } catch (error) {
            console.error(error);
            alert(error.message || 'Impossible de communiquer avec le serveur.');
            afficherStatut(statutQuiz); // réactive le bouton
        }
    }

    // Entrer / sortir du mode modification
    // En entrant, un quiz publié repasse en Brouillon (BD)
    async function toggleEdition() {
        const container = document.getElementById("quiz-container");
        const entrerEdition = !container.classList.contains("mode-edition");

        // En entrant en modification, un quiz publié repasse en Brouillon
        if (entrerEdition && statutQuiz === 'Publié') {
            try {
                await changerStatut('Brouillon');
            } catch (error) {
                console.error(error);
                alert(error.message || 'Impossible de communiquer avec le serveur.');
                return;
            }
        }

        container.classList.toggle("mode-edition", entrerEdition);
        document.getElementById("btn-ajouter-question").style.display =
            entrerEdition ? "inline-block" : "none";
        document.getElementById("btn-modifier-quiz").textContent =
            entrerEdition ? "Terminer la modification" : "Modifier le quiz";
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

    async function supprimerQuiz() {
        if (!confirm("Voulez-vous vraiment supprimer ce quiz et toutes ses données ?")) {
            return;
        }

        try {
            const response = await fetch('../api/supprimer_quiz.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ quiz_id: quizId })
            });
            const result = await response.json();

            if (result.success) {
                alert("Quiz supprimé avec succès.");
                window.location.href = "Dashboard.php";
            } else {
                alert(result.message || "Erreur lors de la suppression.");
            }
        } catch (error) {
            console.error(error);
            alert("Impossible de communiquer avec le serveur.");
        }
    }

</script>

</body>
</html>