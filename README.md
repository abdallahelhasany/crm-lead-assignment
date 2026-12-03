# CRM Lead Assignment

A lead routing engine for a sales team: leads arrive from a web form, a CSV file or an API, and the
rules decide who owns each one. Caps, availability and a first-contact SLA are enforced by the engine,
and every decision is written down with the rule that fired and why.

Laravel 13 · PHP 8.3 · SQLite for the demo (migrations are MySQL compatible) · one hand-written
stylesheet, no CSS framework.

## What it does

**Ordered rules.** Each rule has a priority, a condition (`region`, `source`, `product` or "any lead")
and a rep pool with a strategy:

- `round_robin` — the rep who has gone longest without a lead takes the next one. The order is keyed on
  the id of each rep's newest assignment event, so two reps assigned inside the same second still take
  strict turns.
- `least_loaded` — fewest assignments this month, then fewest today, then the same round-robin tiebreak.
- `fixed` — always one named rep.

The first matching rule supplies the pool. If every rep in that pool is ineligible, the engine moves on
to the next matching rule instead of giving up. When nothing fits, the lead goes to the waiting queue
with the reason written down (which rule failed and which rep was skipped for what).

**Eligibility.** A rep is skipped, never assigned, when they are on leave, inactive, at their daily cap
or at their monthly cap. Caps count assignment events in the day and the month, so a lead that is
reassigned away still counts against the rep who received it — the cap is about workload received, not
about current open leads. The candidate is re-read under a row lock before the assignment is committed,
so two workers cannot both take the last slot on the same rep.

**First-contact SLA.** Assigning a lead starts a clock (`sla_minutes`, 60 by default). Logging first
contact stops it. `leads:check-sla` runs every minute: an overdue lead is marked breached, its
escalation level goes up, it is rerouted to a different rep (the previous owner is excluded), and admins
and managers get a mail notification. If nobody else is eligible it returns to the waiting queue.

**Assignment log.** Every assignment writes a row: who it came from, who it went to, which rule fired,
the strategy, the actor (a person or "the router") and a human sentence explaining the decision. Manual
reassignment requires a reason of at least 10 characters; handing a lead to a rep who is already at
their cap needs an explicit override checkbox, and the override is recorded on the event.

**Waiting queue.** Leads nobody could take, oldest first, with the reason each one is stuck, plus a live
list of which reps could take a lead right now and why the others cannot.

**Team load.** Each person's assignments against their daily and monthly cap, open leads, breached
leads, last assignment, and a one-click availability switch (a rep can only change their own; admins
can change anyone's).

**API.** `POST /api/v1/leads` with a hashed API key (`Authorization: Bearer …` or `X-Api-Key`), rate
limited to 60 requests a minute. `GET /api/v1/leads/{id}` reads one back.

```bash
curl -s -X POST http://localhost:8000/api/v1/leads \
  -H 'X-Api-Key: lra_…' -H 'Content-Type: application/json' \
  -d '{"name":"Ahmed Fathy","email":"ahmed@example.com","region":"cairo","product":"erp"}'
```

```json
{
  "data": { "id": 26, "status": "assigned", "assigned_to": { "id": 3, "name": "Sara Hassan" }, "…": "…" },
  "assignment": { "assigned": true, "rep": { "id": 3, "name": "Sara Hassan" }, "rule": "Cairo desk",
                  "reason": "Rule \"Cairo desk\" matched (Region is one of cairo, giza). Round robin across 2 eligible reps picked Sara Hassan (longest without a lead)." }
}
```

**CSV import.** Upload a file, every row goes through the same rules, and rows that fail validation are
listed by row number with the reason while the rest still import. A sample file lives at
`database/samples/leads.csv`.

## Roles

| Role | Can |
| --- | --- |
| Admin | Everything: rules, reps, settings, API keys, reassignment |
| Sales manager | See every lead, reassign, close, import, read rules |
| Sales rep | See and work only their own leads, log first contact, close, set their own availability |

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

The scheduler runs the SLA sweep:

```bash
php artisan schedule:work      # or cron: * * * * * php artisan schedule:run
```

Create an API key for the intake endpoint:

```bash
php artisan api-key:issue "Website form"
```

### Demo accounts (seeded, password `password`)

| Email | Role |
| --- | --- |
| abdallahel7asany@gmail.com | Admin |
| mona@example.com | Sales manager |
| sara@example.com, omar@example.com, nour@example.com, youssef@example.com | Sales reps |
| hala@example.com | Sales rep, on leave |

The seed builds a week of history, two leads waiting in the queue (the Delta desk has one rep and she is
on leave), and one lead that already breached its SLA and was escalated to a second rep.

## Tests

```bash
php artisan test
```

The suite covers rule priority, region matching beating a later catch-all, fall-through when a rule's
reps are unavailable, inactive rules, no-rule queues, case and spacing in matching, source and product
targeting, the fixed strategy, daily and monthly caps, on-leave and inactive reps, round-robin fairness,
least-loaded selection, SLA breach escalation, the previous owner being excluded, a contacted lead never
escalating, the notification audience, manual reassignment with a required reason, the cap override,
API key auth and validation, CSV import with bad rows, and the policies that keep reps out of each
other's leads and out of the admin pages.

## Decisions and limits

- **Caps count assignments, not open leads.** A rep who received five leads and lost all five is still at
  their daily cap. That matches "how much work arrived today"; it does not measure current pipeline.
- **The SLA clock belongs to the assignment, not the lead.** Reassigning resets it; a lead in the waiting
  queue has no clock at all.
- **Escalation is one level per breach.** A lead that breaches again after the reassignment escalates
  again (`escalation_level` 2, 3, …); there is no separate escalation ladder by seniority.
- **Round-robin fairness is per rule pool**, because the pool is what the rule chooses between.
- **Row locking is a no-op on SQLite**, which serialises writes anyway; the lock is there for MySQL.
- **The API key is shown once.** Only a SHA-256 hash is stored, so a lost key is replaced, not recovered.
