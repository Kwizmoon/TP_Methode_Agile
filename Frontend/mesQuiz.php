<?php

require_once '../middleware/auth.php';

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Quiz</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php require_once 'header.php'; ?>

<div class="dashboard">

    <section class="quiz-header-card">
        <div class="quiz-header-top">
            <div>
                <span class="quiz-badge-count" id="mes-quiz-compteur">0 quiz</span>
                <h1>Mes quiz</h1>
            </div>
            <button type="button" class="btn btn-sm" onclick="window.location.href='Dashboard.php'">Retour au tableau de bord</button>
        </div>
        <p class="quiz-description">Consultez vos quiz existants ou ouvrez leurs détails pour les modifier ou les publier.</p>
    </section>

    <section id="mes-quiz">
        <div class="dashboard-grid" id="liste-quiz"></div>
    </section>

</div>

<script>
    function escapeHtml(valeur) {
        if (valeur === null || valeur === undefined) return '';
        return String(valeur)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function chargerQuiz() {
        const liste = document.getElementById('liste-quiz');
        const compteur = document.getElementById('mes-quiz-compteur');

        liste.innerHTML = `
            <div class="card quiz-item-card">
                <p class="quiz-item-desc">Chargement de vos quiz...</p>
            </div>
        `;

        try {
            const response = await fetch('../api/get_quiz.php');
            const result = await response.json();

            if (!result.success) {
                liste.innerHTML = `
                    <div class="card quiz-item-card">
                        <p class="quiz-item-desc">Impossible de charger vos quiz.</p>
                    </div>
                `;
                return;
            }

            const nbQuiz = Array.isArray(result.quiz) ? result.quiz.length : 0;
            if (compteur) {
                compteur.textContent = `${nbQuiz} quiz`;
            }

            if (nbQuiz === 0) {
                liste.innerHTML = `
                    <div class="card quiz-item-card">
                        <p class="quiz-item-desc">Vous n'avez pas encore créé de quiz.</p>
                    </div>
                `;
                return;
            }

            liste.innerHTML = '';

            result.quiz.forEach(function (q) {
                const nbQuestions = Number(q.nb_questions) || 0;
                const estPublie = q.statut === 'Publié';
                const classeStatut = estPublie ? 'statut-publie' : 'statut-brouillon';
                const texteStatut = estPublie ? 'Publié' : 'Brouillon';

                const carte = document.createElement('article');
                carte.className = `card quiz-item-card ${classeStatut}`;
                carte.style.cursor = 'pointer';
                carte.onclick = function () {
                    window.location.href = 'quiz_details.php?id=' + encodeURIComponent(q.id);
                };

                const hautCarte = document.createElement('div');
                hautCarte.className = 'quiz-item-top';

                const ligneBadges = document.createElement('div');
                ligneBadges.className = 'quiz-item-badges';

                const badgeQuestions = document.createElement('span');
                badgeQuestions.className = 'quiz-badge-count';
                badgeQuestions.textContent = nbQuestions + (nbQuestions === 1 ? ' question' : ' questions');

                const badgeStatut = document.createElement('span');
                badgeStatut.className = 'quiz-badge-statut';
                badgeStatut.textContent = texteStatut;

                const titre = document.createElement('h2');
                titre.textContent = q.titre;

                const description = document.createElement('p');
                description.className = 'quiz-item-desc';
                description.textContent = q.description || 'Aucune description.';

                const bouton = document.createElement('button');
                bouton.type = 'button';
                bouton.className = 'btn quiz-item-btn';
                bouton.textContent = 'Voir les détails';
                bouton.onclick = function (e) {
                    e.stopPropagation();
                    window.location.href = 'quiz_details.php?id=' + encodeURIComponent(q.id);
                };

                ligneBadges.append(badgeQuestions, badgeStatut);
                hautCarte.append(ligneBadges, titre);
                carte.append(hautCarte, description, bouton);
                liste.appendChild(carte);
            });

        } catch (error) {
            console.error('Erreur réseau:', error);
            liste.innerHTML = `
                <div class="card quiz-item-card">
                    <p class="quiz-item-desc">Erreur de connexion au serveur.</p>
                </div>
            `;
        }
    }

    chargerQuiz();
</script>

</body>
</html>