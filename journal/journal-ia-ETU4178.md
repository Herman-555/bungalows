# Journal d'usage de l'IA individuel

**Nom et prénom :** Grace Tanteraka MAMINIAVO
**Numéro étudiant :** ETU4178
**Binôme avec :** Mirado Herman Fidèle RAVONISON

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | *(exemple)* 11h10 | Assistant X, modèle Y | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` après le tableau à la main | Tableau de l'énoncé : 4 cas sur 4 | `a1b2c3d` |
| 1 | 11h45| Gemini, auto | Verifier un string en format AAAA-MM-JJ que c'est une date valide | Gardée | | | `0d1091b` |
| 2 | 15h43| Gemini, auto | Fonction qui me renvoi la jour de la semainne correspondant à une date | Modifiée | Retourne un entier au lieu d'une chaîne de caractères | | `533618d` |
| 3 | 16h49 | Codex, GPT-6 | M'aider sur R13 : calculer les pénalités d'annulation et compléter les éléments correspondants des notes. | Gardée après avoir précisé de traiter R13 seul. | J'ai gardé le calcul par paliers et les formules de pénalité, remboursement et reste dû ; le doublement des seuils de R14 a été laissé de côté. | Les trois cas d'annulation hors haute saison du TP ont été comparés aux résultats attendus ; vérification de syntaxe PHP. | `b304634`|
| 4 | 17h03 | Codex, GPT-6 | Ajouter R14 en doublant les seuils de pénalité lorsque la nuit d'arrivée est en haute saison, puis mettre à jour la table et la réponse à la question 5. | Gardée, après reprise pour retirer les doublons de méthodes et de route. | J'ai gardé les seuils haute saison 28, 14 et 4 jours et la vérification de la seule nuit d'arrivée. | Exemples haute saison du TP et comparaison des arrivées des 14 et 15 juillet vérifiés ; syntaxe PHP et `git diff --check`. | À renseigner après le commit |

## Bilan personnel (trois à cinq lignes)

1. Un premier script d'essai préparé avec l'aide de l'IA n'exécutait pas l'insertion de la réservation ; le résultat « réservation inconnue » a permis de repérer et corriger l'oubli avant de vérifier les calculs.
2. J'ai utilisé l'aide de l'IA pour éviter de refaire manuellement les calculs des trois paliers R13 et confronter remboursement et reste dû aux exemples de l'énoncé.
3. R13 et R14 : la pénalité est calculée sur le net ; en haute saison, les seuils dépendent de la nuit d'arrivée et sont doublés.

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent. (Hash de la modification R14 à ajouter après le commit.)
- [ ] Je peux expliquer l'ensemble du code livré.
