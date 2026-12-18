# Journal de bord individuel

**Nom et prénom :** MAMINIAVO Grace Tanteraka
**Numéro étudiant :** ETU4178
**Binôme avec :** RAVONISON Mirado Herman Fidèle (ETU4024)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 11h19| 1 | Validation des dates de reservation (R1) | `0d1091b` | Vanille 30/02/2027->04/03/2027: refus , Vanille 2/0 10/02/2027->10/02/2027: refus,  |  |
| 2 | 18/12 12h51| 1 | Validation de la capacite (R3) | `f4eb469` | Ylang 2/1 : refus, Vanille 2/4 : accepté, Vanille 2/5 : refus | |
| 3 | 18/12 13h32| 1 | Duree max et nombre minimun d'adultes (R4) | `964b4d0` | Vanille 0/1 : refus, Vanille 10/02/2027->13/03/2027 : refus | |
| 4 | 18/12 13h55| 1 | Validation de la date d'arrivee (pas une date passée) (R1) | `a724fae` | Vanille 10/12/2026->12/12/202- : refus | |
| 5 | 18/12 15h35| 2 | Tarification selon la saison (R5) | `0233786` | | |
| 6 | 18/12 15h53| 2 | Tarification selon le week-end (R6) | `fa37276` | | |
| 7 | 18/12 16h10| 2 | Séjour minimal (R7) | `7db49b2` | | |
| 8 | 18/12 16h50 | 3 | Calcul de la pénalité et annulation logique (R13) | `b304634` | Rakoto : annulations à 14, 7 et 5 jours ; montants comparés aux résultats attendus du TP | Vérification des trois paliers, du remboursement et du reste dû |
| 9 | 18/12 17h03 | 3 | Doubler les seuils pour une arrivée en haute saison (R14) | À ajouter après commit | Vanille en août : 28, 13, 4 et 3 jours ; arrivées du 14 et du 15 juillet à 13 jours | Résultats comparés au TP ; syntaxe PHP et `git diff --check` vérifiés |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | ac74141 | Suivre le modele de remplissage du tableau d'erreur | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
