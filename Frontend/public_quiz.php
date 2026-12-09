<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../middleware/auth.php';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Disponibles</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<?php include __DIR__ . '/header.php'; ?>

<div class="dashboard">

    <div class="welcome-card">
        <h1>Bienvenue <?= htmlspecialchars($_SESSION['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Consultez les quiz publiés et commencez votre évaluation. Les quiz déjà complétés ne peuvent pas être repassés.</p>
    </div>

    <div id="quiz-container">
        <div class="etudiant-skeleton-grid" aria-hidden="true">
            <div class="etudiant-skeleton-card"></div>
            <div class="etudiant-skeleton-card"></div>
            <div class="etudiant-skeleton-card"></div>
        </div>
    </div>

</div>

<script>
(function () {
    const container = document.getElementById('quiz-container');

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function fetchQuiz() {
        const response = await fetch('../api/get_public_quiz.php', {
            credentials: 'same-origin',
            cache: 'no-store'
        });
        const data = await response.json();

        if (!response.ok || !data.success || !Array.isArray(data.quiz)) {
            throw new Error(data.message || 'Erreur serveur');
        }
        return data.quiz;
    }

    function renderCarteDisponible(quiz) {
        return `
            <div class="card etudiant-quiz-card">
                <div>
                    <div class="etudiant-card-top">
                        <h3>${escapeHtml(quiz.titre)}</h3>
                        <span class="statut-pill statut-publie">Disponible</span>
                    </div>
                    <p class="etudiant-desc">${escapeHtml(quiz.description)}</p>
                </div>
                <div>
                    <p class="etudiant-meta"><strong>${Number(quiz.nb_questions)}</strong> question(s) • 1 tentative</p>
                    <button
                        type="button"
                        class="btn etudiant-btn-commencer btn-commencer"
                        data-quiz-id="${Number(quiz.id)}"
                    >
                        Commencer
                    </button>
                </div>
            </div>
        `;
    }

    function renderCarteDejaFaite(quiz) {
        const scoreText = (quiz.score !== null && quiz.total_questions !== null)
            ? `${Number(quiz.score)} / ${Number(quiz.total_questions)} (${Number(quiz.pourcentage ?? 0)}%)`
            : 'Complété';

        return `
            <div class="card etudiant-quiz-card etudiant-quiz-card--fait">
                <div>
                    <div class="etudiant-card-top">
                        <h3>${escapeHtml(quiz.titre)}</h3>
                        <span class="statut-pill statut-fait">Déjà fait</span>
                    </div>
                    <p class="etudiant-desc">${escapeHtml(quiz.description)}</p>
                </div>
                <div>
                    <div class="etudiant-score-badge">
                        Score : ${escapeHtml(scoreText)}
                    </div>
                    <a
                        href="confirmation_quiz.php?quiz_id=${Number(quiz.id)}"
                        class="btn etudiant-btn-resultat"
                    >
                        Voir le résultat
                    </a>
                </div>
            </div>
        `;
    }

    function renderSections(listeQuiz) {
        const disponibles = listeQuiz.filter(q => !q.deja_fait);
        const dejaFaits   = listeQuiz.filter(q => q.deja_fait);

        const blocDisponibles = `
            <section class="etudiant-section">
                <div class="etudiant-section-header">
                    <h2>Quiz disponibles</h2>
                    <span class="etudiant-count">${disponibles.length}</span>
                </div>
                ${
                    disponibles.length === 0
                        ? '<p class="etudiant-etat-vide">Aucun nouveau quiz disponible pour le moment.</p>'
                        : `<div class="etudiant-grid">${disponibles.map(renderCarteDisponible).join('')}</div>`
                }
            </section>
        `;

        const blocDejaFaits = `
            <section class="etudiant-section">
                <div class="etudiant-section-header">
                    <h2>Quiz déjà faits</h2>
                    <span class="etudiant-count">${dejaFaits.length}</span>
                </div>
                ${
                    dejaFaits.length === 0
                        ? '<p class="etudiant-etat-vide">Vous n’avez encore complété aucun quiz.</p>'
                        : `<div class="etudiant-grid">${dejaFaits.map(renderCarteDejaFaite).join('')}</div>`
                }
            </section>
        `;

        container.innerHTML = `<div class="etudiant-sections">${blocDisponibles + blocDejaFaits}</div>`;

        container.querySelectorAll('.btn-commencer').forEach((btn) => {
            btn.addEventListener('click', () => {
                commencer(Number(btn.dataset.quizId), btn);
            });
        });
    }

    async function chargerQuiz() {
        try {
            renderSections(await fetchQuiz());
        } catch (error) {
            console.error(error);
            container.innerHTML = `<p class="erreur">${escapeHtml(error.message || 'Erreur lors du chargement des quiz.')}</p>`;
        }
    }

    // Revérifie auprès du serveur juste avant de commencer
    async function commencer(id, btnEl) {
        btnEl.disabled = true;
        btnEl.textContent = 'Vérification...';

        try {
            const liste = await fetchQuiz();
            const quizActuel = liste.find(q => q.id === id);

            if (!quizActuel) {
                alert("Ce quiz n'est plus disponible.");
                renderSections(liste);
                return;
            }

            if (quizActuel.deja_fait) {
                alert('Vous avez déjà soumis ce quiz. Il ne peut pas être repassé.');
                renderSections(liste);
                return;
            }

            window.location.href = `passer_quiz.php?id=${encodeURIComponent(id)}`;
        } catch (error) {
            console.error(error);
            alert('Impossible de communiquer avec le serveur.');
            btnEl.disabled = false;
            btnEl.textContent = 'Commencer';
        }
    }

    // Retour avec « Précédent »: page restaurée du cache, on recharge la liste
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) chargerQuiz();
    });

    chargerQuiz();
})();
</script>

</body>
</html>