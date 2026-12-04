# Phase 5 — Queries

Run order: `schema/schema.sql` → `data/seed.sql` → `queries/queries.sql`.
Objective numbers refer to the Mission Objectives in `domain/README.md`.
Test data: `data/seed.sql` (8 players, 12 matches, 16 match results, 12 rating-history rows). Every query below was run against it; the results are in the **Test results** table at the bottom.

## How the tables connect

| From | To | Join on | Meaning |
| --- | --- | --- | --- |
| MatchResults | Matches | `MatchID` | each result belongs to one match (2 per completed match) |
| MatchResults | Players | `PlayerID` | each result belongs to one player |
| Matches | Formats | `FormatID` | each match is one game type |
| Matches | Tournaments | `TournamentID` | optional — NULL for league nights |
| RatingHistory | Players | `PlayerID` | each rating change belongs to one player |
| RatingHistory | Matches | `MatchID` | optional — NULL for manual adjustments |
| HandicapChart | Formats | `FormatID` | each chart row is for one game type |

INNER JOIN keeps only rows that match on both sides. LEFT JOIN keeps every row from the left table and fills NULL when there's no match, which is how players with no matches (Q3) and tournaments with no matches (Q9) still appear.

## Phase 5A — JOIN queries

| Query | Objective | Tables | JOIN type |
| --- | --- | --- | --- |
| Q1 | 4 — Record match schedules, table assignments and final scores | Matches, Formats, MatchResults, Players | INNER (4 tables) |
| Q2 | 6 — Log pre-match and post-match rating updates | RatingHistory, Players, Matches, Formats | INNER + LEFT |
| Q3 | 2 — Game total indicators (shows current rating) | Players, MatchResults | LEFT (zero counts) |
| Q4 | 3 — Manage tournament parameters, formats and game types | Tournaments, Matches, Formats | INNER (3 tables) |
| Q5 | 5 — Store handicap thresholds based on rating differentials | Matches, Formats, MatchResults ×2, Players ×2, HandicapChart | INNER (self-join pattern) |

**Q1 — Match scoreboard.** A match's date and table are in Matches, but the players and scores are in MatchResults, so the query joins them on `MatchID`, then Players on `PlayerID`. It shows who beat whom, in which game and on which table.

**Q2 — Rating history.** RatingHistory only stores IDs, so it joins Players on `PlayerID` for names. It uses a LEFT JOIN to Matches because manual adjustments have no match (`MatchID` is NULL). It shows which match moved each rating up or down.

**Q3 — Player activity.** A LEFT JOIN from Players to MatchResults on `PlayerID` keeps players with no matches. `COUNT(mr.MatchID)` counts only real result rows, so they show 0, and COALESCE turns their NULL sums into 0. `GamesWon = RaceTo` is 1 when the player reached the race (a win) and 0 otherwise, so SUM of it counts wins. Emma Cole has signed up but hasn't played. This query covers the *game total indicators* part of Objective 2 and only displays the current Fargo Rating; the rating itself is updated by the Phase 6 COMMIT transaction, and Q2 shows the history of those updates.

**Q4 — Tournament schedule.** Tournaments joins Matches on `TournamentID`, and Matches joins Formats on `FormatID`. It gives a director every tournament's schedule with times and table assignments: the 4 played Fall 9-Ball Open matches, plus the cancelled Halloween match and the upcoming Thanksgiving and Winter matches.

**Q5 — Handicap check.** MatchResults and Players are joined twice, once per opponent, so both ratings are on the same row. HandicapChart is joined on `FormatID` and on the rating gap falling between `MinGap` and `MaxGap`. All 7 matches between rated players followed the chart.

## Phase 5B — Aggregate & subquery queries

| Query | Objective | Tables | Functions | Type |
| --- | --- | --- | --- | --- |
| Q6 | 3 — Formats and game types | Formats, Matches, MatchResults | COUNT, AVG, SUM | GROUP BY, 3-table aggregate |
| Q7 | 2 — Game total indicators | Players, MatchResults | COUNT, SUM | GROUP BY + HAVING |
| Q8 | 2 — Game total indicators | Players, MatchResults | SUM, COUNT | GROUP BY + HAVING with scalar subquery |
| Q9 | 4 — Match schedules and table assignments | Tournaments, Matches | COUNT, MIN, MAX | LEFT JOIN + aggregate (zero counts) |
| Q10 | 6 — Rating updates | RatingHistory, Players (MatchResults, Matches in subquery) | COUNT, MIN, MAX | GROUP BY + IN subquery |
| Q11 | 2 — Fargo Ratings | Players | AVG | Scalar subquery in WHERE |
| Q12 | 1 — Player identity and contact records | Players, MatchResults (subquery) | — | NOT IN subquery |

**Q6 — Activity per format.** GROUP BY gives one row per format. MatchResults has one row per player, so `AVG(RaceTo)` is the average race *per player*. To get a true per-match number, `SUM(GamesWon) / COUNT(DISTINCT MatchID)` divides the total games by the number of matches, so each match counts once. 9-Ball is the most played (5 of 8 matches), with an average race of 5.1 per player and 8.6 games per match.

**Q7 — Players with 2+ wins.** SUM counts each player's wins, and HAVING keeps players with at least 2. WHERE can't do this because the win count only exists after GROUP BY. Nadia Rahimi and Sara Bennett are undefeated (2–0).

**Q8 — Above-average game totals.** The subquery divides all games won by the number of players who played to get the average per player (62 ÷ 7 = 8.9), and HAVING compares each player to it instead of a hard-coded number. Omar, Grace and Nadia win the most games.

**Q9 — Tournament workload.** The LEFT JOIN keeps tournaments with no matches, and `COUNT(m.MatchID)` returns 0 for them. The Fall 9-Ball Open had 4 matches on 2 tables, Thanksgiving has 2 scheduled, and the New Year Championship shows 0 because nothing is scheduled yet.

**Q10 — Rating ranges of tournament players.** The IN subquery finds every player who played a tournament match, and GROUP BY summarizes their rating history. Grace Kim had the most updates (4). Sara Bennett is at her highest rating (450).

**Q11 — Above-average ratings.** The inner query returns one value, the league average (534, unrated players ignored). The outer query keeps players above it: Nadia (700), Grace (610) and Omar (600).

**Q12 — Players who never played.** The inner query lists every `PlayerID` in MatchResults, and NOT IN keeps players who aren't in that list. If that list ever contained a NULL, NOT IN would return no rows at all, so the subquery filters with `WHERE PlayerID IS NOT NULL`. (PlayerID is part of the MatchResults primary key, so it can't be NULL today, but the filter keeps the query safe.) Emma Cole hasn't played, so the league can contact her using the email and phone shown.

## Test results

Run against `data/seed.sql`.

| Query | Rows | What the result shows |
| --- | --- | --- |
| Q1 | 16 | 2 rows per completed match (8 matches), winner marked Won = 1 |
| Q2 | 13 | every rating change, with manual adjustments labeled |
| Q3 | 8 | all 8 players; Emma Cole shows 0 matches |
| Q4 | 8 | tournament matches incl. cancelled and scheduled |
| Q5 | 7 | all 7 rated matchups follow the handicap chart |
| Q6 | 3 | 9-Ball 5 matches, 8-Ball 2, 10-Ball 1 |
| Q7 | 2 | Nadia Rahimi and Sara Bennett (2 wins each) |
| Q8 | 3 | Omar, Grace and Nadia above the 8.9 average |
| Q9 | 5 | every tournament; New Year Championship shows 0 |
| Q10 | 5 | rating ranges of tournament players |
| Q11 | 3 | Nadia 700, Grace 610, Omar 600 (average 534) |
| Q12 | 1 | Emma Cole |
