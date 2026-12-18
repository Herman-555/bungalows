# Notes du binôme

**Binôme :** Grace Tanteraka MAMINIAVO (A) et Mirado Herman Fidèle RAVONISON (B)
**Groupe / classe :** P18 - A  

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | R1 , R3, R4 | R2 |
| 2 | R5 , R6, R7 | R8, R9, R10, R11, R12 |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

- `src/models/ReservationModel.php` : contient les méthodes de validation des règles R1 à R4.
- `src/Saisons.php` : contient les données des saisons et les méthodes pour déterminer la saison d'une nuit.
- `src/WeekEnds.php` : contient les données des week-ends et les méthodes pour déterminer si une date est un week-end.
- `src/Exigences.php` : contient les données des exigences et les méthodes pour déterminer les exigences d'une période.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 jours ou plus (28 ou plus en haute saison) | 0 % | 0 % |
| 7 à 13 jours (14 à 27 en haute saison) | 30 % | 30 % |
| 2 à 6 jours (4 à 13 en haute saison) | 70 % | 70 % |
| 0 ou 1 jour, ou arrivée dépassée (0 à 3 en haute saison) | 100 % | 100 % |

## Réponses aux questions

1. `WHERE r.arrivee < :depart AND r.depart > :arrivee`
2. Les séjours sont représentés par des intervalles où la date d’arrivée est incluse et la date de départ exclue
3. Dans l’exemple C, les remises de fidélité et de durée sont toutes les deux applicables, mais R10 interdit de les cumuler : on retient seulement la plus forte, ici les 10 % de longue durée plutôt que les 8 % de fidélité. Dans l’exemple E, la remise fidélité n’est pas applicable du tout, car R9 l’exclut en haute saison.
4. La taxe est calculée sur les 7 premières nuits seulement, même si le séjour dure 14 nuits. Avec 2 adultes, cela donne 7 × 2 000 × 2 = 28 000 Ar ; les enfants ne sont pas taxés.
5. R14 double les seuils si la nuit d'arrivée est en haute saison. Treize jours avant une arrivée du 14 juillet, on est dans le palier 7 à 13 jours (30 %). Treize jours avant une arrivée du 15 juillet, on est dans le palier haute saison 4 à 13 jours (70 %). Seule la nuit d'arrivée détermine la saison.
6. Une suppression définitive ferait perdre l'historique de la réservation : au minimum l'identité et les dates du séjour, ainsi que les montants financiers. La gérante ne pourrait plus justifier la pénalité et le remboursement, ni savoir qu'une réservation a été annulée. Le statut `ANNULEE` conserve ces informations sans bloquer à nouveau le bungalow.
7. Sans verrou, les deux requêtes de disponibilité peuvent avoir lieu avant la première insertion :

   ```text
   Client A                  Client B
   vérifie : libre
                             vérifie : libre
   insère sa réservation
                             insère sa réservation
   ```

   Les deux clients ont donc vu le bungalow libre et peuvent chacun insérer une réservation qui chevauche l'autre. Avec `BEGIN IMMEDIATE`, A obtient le verrou d'écriture avant sa vérification. B ne peut pas démarrer une autre transaction d'écriture en même temps : il attend (ou reçoit une erreur si le délai expire). A vérifie, insère et valide avec `COMMIT`. Quand B peut reprendre, il refait la vérification dans sa transaction et voit alors la réservation d'A ; sa demande est refusée. Il faut donc démarrer la transaction avant le contrôle de disponibilité et garder le contrôle et l'insertion dans cette même transaction.

## Bogue le plus instructif


Cinq lignes : le symptôme, la cause, la correction.
