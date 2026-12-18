# Journal de bord individuel

**Nom et prénom :** RAVONISON Mirado Herman Fidèle
**Numéro étudiant :** ETU4024
**Binôme avec :** MAMINIAVO Grace Tanteraka (ETU4178)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | 18/12 12h30 | 1 | Réservations chevauchées (R2) | `ac74141` | Ylang (16 → 18 janvier 2027) 2/0 : Accepté; Ylang (12 → 16 janvier 2027) 2/0 : Refus (occupé) | On prend encore en compte tous les statuts (outre que CONFIRMEE), les fermetures ne bloquent pas |
| 1 | 18/12 13h30| 1| Réservations confirmées et Fermetures (R2) | `dd3b7f5`| Vanille (2 → 4 mars 2027) 2/0 : Refus, 27 février → 1er mars 2027 Accepte, 8 → 10 mars 2027 Accepte | |
| 2 | 18/12 14h40| 1| Fixer integration frontend et normalisation des conventions des methodes| `d9caad2f7cc6cbdab43799c1fe50749136c8b4c1`| | |
| 3 | 18/12 15h20| 2 | Appliquer une remise sur un sejour de longue duree (R8) | `2b392bf630b710554872307c5fa73a1128d715e0` |  | Donnee de test est un montant fictif initialisee. |
| 4 | 18/12 16h20| 2 | Refactoriser fonction de rajout de montant, arrondi (R10) | `d479fe022b705a5cd95812191a196c36c7ed5040` |  |  |
| 5 | 18/12 16h32| 2 | Ajout de taxe pour adultes (R11) | `2ee4b785fa2ced669f6fec38c4d31dd37abbd9e6` |  | |
| 6 | 18/12 16h42| 2 | Ajout d'acompte a payer en ligne (R12) | `3c6878c6a1076170dc7d03e70a2305ad4320c892` |  | |
| 7 | 18/12 17h19| 3 | Sécuriser les réservations concurrentes (R15) | `1ce9899` | `concurrence.php` : une demande acceptée, une refusée, une réservation enregistrée | Transaction `BEGIN IMMEDIATE` avant vérification et insertion |


## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `964b4d0`| La fonction de calcul du nombre de jour existe deja mais pas encore utilisee | 9fa4959c6e6ed6319dbb9ce8a885449da5db6289 |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `33f29e91e2665c41a570af8d3eb9766845403af5` |
| 2 | `niveau-2` | `07fda78847d5dd7e23112127677bb10c0cab5bb1`|
| 3 | `niveau-3` | `35fd35743cab4b9513a0ea6a02cb9fd7c8e1be94`|
