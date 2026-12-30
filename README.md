# Shift Cover

[![checks](https://github.com/shakaibarsalan/shift-cover/actions/workflows/checks.yml/badge.svg)](https://github.com/shakaibarsalan/shift-cover/actions/workflows/checks.yml)

Somebody in a small team cannot come on Friday. Usually that means a group chat, ten answers and a manager who works out who is still allowed to do it. Here the person clicks on the shift, everybody who may take it gets a mail, and the first yes gets the shift.

Built with Laravel 13, Vue 3 (Inertia), TypeScript and MySQL.

![The rota of a week. A late shift on Friday is selected. The shift and eleven hours on both sides of it are shaded through all rows, and next to every name it says whether they can take it and why not.](docs/rota.png)

Each row is one person and 168 hours. Night shifts run over midnight, and the gap between two strips is the rest somebody gets. Select a shift and its time is shaded for everybody, with the 11 hours of rest around it. Whoever has a strip in the shaded part cannot take it.

## How it goes

1. Hana selects her shift, writes "moving house" and clicks "I cannot come". The shift stays hers for now.
2. Everybody who can take it gets a mail. People who are at work then, would sleep too little, would work too many hours or are not trained for it are not bothered.
3. The link in the mail opens two big buttons on the phone, without a login. It is signed for that person and that shift, and it stops working when the shift starts.
4. The first yes gets the shift. The next one reads "Tomasz Bak said yes first. Thank you anyway!". Hana and the manager get a mail.
5. The managers get one mail if everybody has said no, or if the shift starts in less than a day and is still open.

<img src="docs/phone.png" width="300" alt="The page behind the link on a phone: Can you work, Grace Obi? Tue 12 Jan, 14:00 to 22:00. Hana Sato cannot come: moving house. Two buttons, yes and no.">

Opening the link changes nothing. Mail programs open links by themselves to check them, and that must not give anybody a shift.

## Two people say yes at the same moment

This is the part I built the project for. [`SayYes`](app/Actions/SayYes.php) locks two rows, always in the same order:

- The request. Whoever comes second waits, and then sees that the shift is gone.
- The person. Somebody can say yes to two shifts at the same moment. Each one alone may be fine, and both together leave no time to sleep.

Then it checks the rules again, because an hour may have passed since the mail. This check has to come after the locks: MySQL fixes what a transaction can see at its first ordinary read, so a check before them would work with old data.

The mails go into the queue in the same transaction. The queue is a table in the same database, so a shift never changes hands without the mails about it, or the other way round.

[`tests/Race`](tests/Race/RaceTest.php) starts real PHP processes that all press at the same moment, against a real MySQL:

| | With the locks | Lock taken out |
|---|---|---|
| 12 people say yes to one shift | 1 gets it, 11 are told who was first | all 12 are told that it is theirs |
| 1 person says yes to 6 shifts too close together | 11 hours of rest between any two that they get | the test fails |
| The last 4 people say no together | the manager gets one mail | the test fails |

I ran the first column ten times in a row with the same result, and the first row without the lock five times.

## The rules

[`Rules`](app/Rota/Rules.php) knows nothing about the database and gives its reasons in words. The defaults come from the EU working time directive (2003/88/EC): 11 hours of rest and 48 hours a week. The directive allows the 48 as an average over months. Here it is a limit for every single week, which is stricter and easier to explain. Both numbers can be set for each team.

Hours are real hours. On the night when the clocks go forward, a shift from 22:00 to 06:00 has 7 hours and a rest from 20:00 to 07:00 has 10, which is not enough. A shift over Sunday night counts in both weeks, each with its own part.

Managers have to keep the rules too when they add a shift.

## Run it

You need Docker.

```
docker compose up
```

The rota is at http://localhost:8300 and all mails land at http://localhost:8301. Nothing is sent to anybody. The demo team is invented, and everybody's password is `password`:

| | |
|---|---|
| `ruth@example.com` | manager, sees why somebody cannot take a shift and can add shifts |
| `hana@example.com`, `maya@example.com`, `omar@example.com` | members |

`docker compose down -v` removes it all again.

## API

The same steps for an app or a script, with a token for each device:

```
$ curl localhost:8300/api/token -d email=omar@example.com -d password=password -d device=terminal
$ curl localhost:8300/api/cover -H "Authorization: Bearer $TOKEN"
[{"id":2,"status":"open","asked_by":"Leo Martin","reason":"my sister gets married","covered_by":null,
  "shift":{"id":67,"starts_at":"2027-01-02T07:00:00+00:00","ends_at":"2027-01-02T15:00:00+00:00","hours":8,"skill":null}}]
$ curl localhost:8300/api/cover/1/answer -d answer=yes -H "Authorization: Bearer $TOKEN"
{"message":"You cannot take this shift. The rota says that Omar Said already works Mon 14:00 to 22:00."}
```

`GET /api/shifts` lists your own shifts, `GET /api/cover` the open ones that you could take. `POST /api/shifts/{id}/cover` asks for cover and `DELETE /api/cover/{id}` takes it back. A yes that comes too late is a 409 with the reason. Another team's shift is a 404.

## Tests

64 tests in PHP (Pest) with MySQL, and 3 in a browser (Playwright) that run against the containers above: ask on the rota, wait for the mail, open the link on a phone, say yes, look at the rota again. PHPStan runs on level 8 with Larastan. GitHub runs all of it on every push.

```
docker compose up -d
npm install && npx playwright install chromium
npm run e2e
```

For the PHP tests you need PHP 8.4 and a MySQL on port 3307 with a database `shift_cover_test`, as in [`checks.yml`](.github/workflows/checks.yml):

```
cp .env.example .env && composer install && php artisan key:generate
composer check
```

Outside production Laravel runs in strict mode, so a query that hides in a loop is an error. The rota page needs the same number of queries for 3 people as for 28, and a test holds that.

## What it does not do

- No real team has used it, and it is not online anywhere.
- Other people's changes show up when you load the page again, not by themselves.
- There is no page for people, skills or passwords. They come from the seed.
- A shift cannot be moved, only removed and added again.
- It knows rest and weekly hours. Breaks, holidays and the average over months are not in it, so it is no legal check.
- The container uses PHP's own small web server. For real use FPM or FrankenPHP belongs there.

## Where things are

| | |
|---|---|
| [`app/Rota`](app/Rota) | time, the rules, and who could take a shift |
| [`app/Actions`](app/Actions) | ask for cover, say yes, say no, take it back, plan a shift. Page, mail link and API all use these |
| [`app/Notifications`](app/Notifications) | the three mails |
| [`app/Console/Commands`](app/Console/Commands) | the check that runs every five minutes |
| [`resources/js`](resources/js) | the pages in Vue |
| [`database/migrations`](database/migrations) | the tables, with an index that allows one open request for each shift |

MIT licence. Made by [Shakaib Arsalan](https://shakaib.dev).
