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

1. 
2. 
3. 
4. 
5. R14 double les seuils si la nuit d'arrivée est en haute saison. Treize jours avant une arrivée du 14 juillet, on est dans le palier 7 à 13 jours (30 %). Treize jours avant une arrivée du 15 juillet, on est dans le palier haute saison 4 à 13 jours (70 %). Seule la nuit d'arrivée détermine la saison.
6. Une suppression définitive ferait perdre l'historique de la réservation : au minimum l'identité et les dates du séjour, ainsi que les montants financiers. La gérante ne pourrait plus justifier la pénalité et le remboursement, ni savoir qu'une réservation a été annulée. Le statut `ANNULEE` conserve ces informations sans bloquer à nouveau le bungalow.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
