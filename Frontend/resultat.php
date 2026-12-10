<?php

require_once '../middleware/auth.php';

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultats des étudiants</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php require_once 'header.php'; ?>

<div class="dashboard resultats-page">

    <section class="quiz-header-card">
        <div class="quiz-header-top">
            <div>
                <span class="quiz-badge-count">Suivi pédagogique</span>
                <h1>Résultats des étudiants</h1>
            </div>
            <button type="button" class="btn btn-sm" onclick="window.location.href='<?= $_SESSION['dashboard'] ?>'">
                Retour au tableau de bord
            </button>
        </div>
        <p class="quiz-description">
            Consultez les performances des étudiants par quiz, la moyenne de la classe et les résultats validés.
        </p>

        <div class="resultats-filtres">
            <div class="filtre-groupe">
                <label for="select-quiz">Quiz</label>
                <select id="select-quiz" class="select-filtre">
                    <option value="">Chargement des quiz...</option>
                </select>
            </div>

            <div class="filtre-groupe filtre-checkbox">
                <label class="option-label">
                    <input type="checkbox" id="filtre-reussis" checked>
                    <span>Afficher uniquement les étudiants réussis (&ge; 60 %)</span>
                </label>
            </div>
        </div>
    </section>

    <section class="resultats-stats-grid" id="zone-stats">
        <div class="card stat-card">
            <span class="stat-label">Moyenne de la classe</span>
            <p class="stat-valeur" id="stat-moyenne">-- %</p>
        </div>
        <div class="card stat-card">
            <span class="stat-label">Étudiants affichés</span>
            <p class="stat-valeur" id="stat-nb-etudiants">0</p>
        </div>
        <div class="card stat-card">
            <span class="stat-label">Taux de réussite</span>
            <p class="stat-valeur" id="stat-taux-reussite">-- %</p>
        </div>
    </section>

    <section class="card resultats-table-card">
        <h2>Détail des résultats</h2>
        <div class="table-responsive">
            <table class="resultats-table">
                <thead>
                    <tr>
                        <th>Étudiant</th>
                        <th>Quiz</th>
                        <th>Score</th>
                        <th>Bonnes réponses</th>
                        <th>Mauvaises réponses</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody id="corps-resultats">
                    <tr>
                        <td colspan="6" class="etat-vide">Sélectionnez un quiz pour afficher les résultats.</td>
                    </tr>
                </tbody>
            </table>
        </div>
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

    async function chargerListeQuiz() {
        const select = document.getElementById('select-quiz');

        try {
            const response = await fetch('../api/get_quiz.php');
            const result = await response.json();

            if (!result.success || !Array.isArray(result.quiz)) {
                select.innerHTML = '<option value="">Impossible de charger les quiz</option>';
                return;
            }

            select.innerHTML = '<option value="tous">Tous mes quiz</option>';

            result.quiz.forEach(function (q) {
                const option = document.createElement('option');
                option.value = q.id;
                option.textContent = q.titre;
                select.appendChild(option);
            });

            chargerResultats();
        } catch (error) {
            console.error('Erreur chargement quiz:', error);
            select.innerHTML = '<option value="">Erreur réseau</option>';
        }
    }

    async function chargerResultats() {
        const quizId = document.getElementById('select-quiz').value;
        const uniquementReussis = document.getElementById('filtre-reussis').checked;
        const tbody = document.getElementById('corps-resultats');

        if (!quizId) return;

        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="etat-vide">Chargement des résultats...</td>
            </tr>
        `;

        try {
            const params = new URLSearchParams({
                quiz_id: quizId,
                reussis_seulement: uniquementReussis ? '1' : '0'
            });

            const response = await fetch(`../api/get_resultats.php?${params.toString()}`);
            const result = await response.json();

            if (!result.success) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="etat-vide">${escapeHtml(result.message || 'Impossible de charger les résultats.')}</td>
                    </tr>
                `;
                mettreAJourStats(null, 0);
                return;
            }

            const lignes = Array.isArray(result.resultats) ? result.resultats : [];
            mettreAJourStats(result.stats || null, lignes.length);

            if (lignes.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="etat-vide">Aucun résultat ne correspond aux critères sélectionnés.</td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = '';

            lignes.forEach(function (item) {
                const score = Number(item.score) || 0;
                const bonnes = Number(item.bonnes_reponses) || 0;
                const mauvaises = Number(item.mauvaises_reponses) || 0;
                const reussi = score >= 60;

                const tentativeId = item.tentative_id || item.id;

                const tr = document.createElement('tr');
                tr.style.cursor = 'pointer';
                tr.title = 'Cliquez pour voir le détail des réponses';
                tr.onclick = function () {
                    if (!tentativeId) return;
                    window.location.href = 'detail_etudiant.php?tentative_id=' + encodeURIComponent(tentativeId);
                };

                tr.innerHTML = `
                    <td><strong>${escapeHtml(item.etudiant_nom || item.etudiant || 'Étudiant')}</strong></td>
                    <td>${escapeHtml(item.quiz_titre || '')}</td>
                    <td><span class="score-pill ${reussi ? 'score-ok' : 'score-ko'}">${score.toFixed(1)} %</span></td>
                    <td class="texte-bonnes">${bonnes}</td>
                    <td class="texte-mauvaises">${mauvaises}</td>
                    <td>
                        <span class="badge-resultat ${reussi ? 'badge-reussi' : 'badge-echec'}">
                            ${reussi ? 'Réussi' : 'Échec'}
                        </span>
                    </td>
                `;
                tbody.appendChild(tr);
            });

        } catch (error) {
            console.error('Erreur chargement résultats:', error);
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="etat-vide">Erreur de connexion au serveur.</td>
                </tr>
            `;
        }
    }

    function mettreAJourStats(stats, nbAffiches) {
        const moyenneEl = document.getElementById('stat-moyenne');
        const nbEl = document.getElementById('stat-nb-etudiants');
        const tauxEl = document.getElementById('stat-taux-reussite');

        nbEl.textContent = String(nbAffiches);

        if (!stats || stats.moyenne_classe === null || stats.moyenne_classe === undefined) {
            moyenneEl.textContent = '-- %';
            tauxEl.textContent = '-- %';
            return;
        }

        moyenneEl.textContent = `${Number(stats.moyenne_classe).toFixed(1)} %`;
        tauxEl.textContent = `${Number(stats.taux_reussite || 0).toFixed(1)} %`;
    }

    document.getElementById('select-quiz').addEventListener('change', chargerResultats);
    document.getElementById('filtre-reussis').addEventListener('change', chargerResultats);

    chargerListeQuiz();
</script>

</body>
</html>