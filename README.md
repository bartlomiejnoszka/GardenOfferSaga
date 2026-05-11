# GardenOfferSaga MVP

Small Symfony 7 MVP showing an event-driven garden offer flow with Kafka, consumer groups, keyed ordering, a saga/process manager, retry/failure events, an outbox dispatcher, an idempotency table, and a dead-letter topic.

It is intentionally compact. No Kubernetes. No laminated enterprise mythology.

## Architecture

For deeper architecture notes, C4 diagrams, pattern explanations, and improvement ideas, see [Architecture And Patterns](docs/architecture-and-patterns.md).

```mermaid
flowchart TD
    API[Symfony API] -->|GardenOfferRequested| Kafka[(Kafka)]
    Kafka --> Saga[GardenOfferSagaProcessManager]
    Saga -->|CreateGardenProjectRequested| Kafka
    Kafka --> ProjectWorker[Project Worker]
    ProjectWorker -->|GardenProjectCreated| Kafka
    Kafka --> Saga
    Saga -->|ProposePlantsRequested| Kafka
    Kafka --> PlantWorker[Plant Proposal Worker]
    PlantWorker -->|PlantsProposed| Kafka
    Kafka --> Saga
    Saga -->|CalculatePriceRequested| Kafka
    Kafka --> PricingWorker[Pricing Worker]
    PricingWorker -->|PriceCalculated| Kafka
    Kafka --> Saga
    Saga -->|GenerateOfferPdfRequested| Kafka
    Kafka --> PdfWorker[PDF Worker]
    PdfWorker -->|OfferPdfGenerated| Kafka
    Kafka --> Saga
    Saga -->|SendOfferEmailRequested| Kafka
    Kafka --> EmailWorker[Email Worker]
    EmailWorker -->|OfferEmailSent| Kafka
    Kafka --> Saga
    Saga --> DB[(Database)]
```

## Run Locally

```bash
composer install
docker compose up -d --build
docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction
```

Kafka UI is available at http://localhost:8080.

The API and admin UI are served at http://localhost:8801.

## Kafka Topics

```bash
bin/kafka-create-topics
```

Equivalent expanded command:

```bash
for topic in \
  garden.offer.requested \
  garden.project.create_requested \
  garden.project.created \
  garden.plants.propose_requested \
  garden.plants.proposed \
  garden.price.calculate_requested \
  garden.price.calculated \
  garden.offer_pdf.generate_requested \
  garden.offer_pdf.generated \
  garden.email.send_requested \
  garden.email.sent \
  garden.offer.completed \
  garden.offer.failed \
  garden.dead_letter
do
  docker compose exec kafka /opt/kafka/bin/kafka-topics.sh \
    --bootstrap-server kafka:9092 \
    --create \
    --if-not-exists \
    --topic "$topic" \
    --partitions 3 \
    --replication-factor 1
done
```

## Consumers

Start the outbox publisher first. Application code writes events into `outbox_message`; this command publishes them to Kafka using the envelope key.

```bash
docker compose exec app php bin/console app:kafka:outbox:publish
```

Then run each consumer in its own terminal:

```bash
docker compose exec app php bin/console app:kafka:consume:saga
docker compose exec app php bin/console app:kafka:consume:project
docker compose exec app php bin/console app:kafka:consume:plants
docker compose exec app php bin/console app:kafka:consume:pricing
docker compose exec app php bin/console app:kafka:consume:pdf
docker compose exec app php bin/console app:kafka:consume:email
```

Consumer groups:

- `garden-offer-saga`
- `project-workers`
- `plant-proposal-workers`
- `pricing-workers`
- `pdf-workers`
- `email-workers`

Kafka distributes partitions across consumers in the same group. Run multiple instances of a worker command to see group balancing.

## API

Create an offer:

```bash
curl -s -X POST http://localhost:8801/api/garden-offers \
  -H 'Content-Type: application/json' \
  -d '{
    "customerEmail": "client@example.com",
    "gardenAreaM2": 25,
    "sunExposure": "partial_shade",
    "soilType": "sandy",
    "style": "naturalistic"
  }'
```

Check status:

```bash
curl -s http://localhost:8801/api/garden-offers/{offerId}
```

For the no-password MVP admin UI:

- List offers: http://localhost:8801/admin
- Create offer: http://localhost:8801/admin/garden-offers/new
- Show offer: `http://localhost:8801/admin/garden-offer/{offerId}`

## Hands-On Saga Dance

This walkthrough follows a single offer as it moves through the asynchronous flow. The important thing to notice: the HTTP request returns quickly, then Kafka, the saga, workers, and the outbox finish the work in the background.

Open one terminal for the outbox publisher:

```bash
docker compose exec app php bin/console app:kafka:outbox:publish
```

Open one terminal for the saga:

```bash
docker compose exec app php bin/console app:kafka:consume:saga
```

Open one terminal per worker:

```bash
docker compose exec app php bin/console app:kafka:consume:project
docker compose exec app php bin/console app:kafka:consume:plants
docker compose exec app php bin/console app:kafka:consume:pricing
docker compose exec app php bin/console app:kafka:consume:pdf
docker compose exec app php bin/console app:kafka:consume:email
```

Now create an offer:

```bash
curl -s -X POST http://localhost:8801/api/garden-offers \
  -H 'Content-Type: application/json' \
  -d '{
    "customerEmail": "client@example.com",
    "gardenAreaM2": 25,
    "sunExposure": "partial_shade",
    "soilType": "sandy",
    "style": "naturalistic"
  }'
```

You should get an immediate response like:

```json
{
  "offerId": "019e1681-7c30-76ec-81be-686e03a35458",
  "status": "requested"
}
```

At that point the API has only done the synchronous part:

1. Inserted a `garden_offer` row with status `requested`.
2. Inserted a `garden_offer_saga` row with status `running`.
3. Inserted a `GardenOfferRequested` message into `outbox_message`.

Then the asynchronous dance starts:

1. `app:kafka:outbox:publish` reads `outbox_message` and publishes `GardenOfferRequested` to `garden.offer.requested`.
2. `app:kafka:consume:saga` receives it in consumer group `garden-offer-saga`.
3. The saga records the current step and queues `CreateGardenProjectCommand` to `garden.project.create_requested`.
4. The project worker consumes that command and publishes `GardenProjectCreated`.
5. The saga sees `GardenProjectCreated` and asks the plant worker to propose plants.
6. The plant worker writes deterministic plants based on `sunExposure`, then publishes `PlantsProposed`.
7. The saga asks pricing to calculate the price.
8. The pricing worker calculates `gardenAreaM2 * 12000 + plantCount * 3500`, then publishes `PriceCalculated`.
9. The saga asks the PDF worker to generate the fake PDF.
10. The PDF worker writes `var/offers/{offerId}.html`, then publishes `OfferPdfGenerated`.
11. The saga asks the email worker to send the fake email.
12. The email worker writes `var/emails/{offerId}.log`, then publishes `OfferEmailSent`.
13. The saga marks the offer `completed` and publishes `GardenOfferCompleted`.

To watch the choreography in Kafka UI, open http://localhost:8080 and inspect these topics in order:

```text
garden.offer.requested
garden.project.create_requested
garden.project.created
garden.plants.propose_requested
garden.plants.proposed
garden.price.calculate_requested
garden.price.calculated
garden.offer_pdf.generate_requested
garden.offer_pdf.generated
garden.email.send_requested
garden.email.sent
garden.offer.completed
```

Each message should have:

- `eventId`: unique event id
- `aggregateId`: the offer id
- `correlationId`: the same offer id for the whole saga
- `causationId`: previous event id when the event was caused by another event
- Kafka key: the same value as `aggregateId`

That key is the quiet hero. Kafka uses it to put all messages for one offer into the same partition, so one offer's events are consumed in order even while different offers can run in parallel.

Check the offer status while workers are running:

```bash
curl -s http://localhost:8801/api/garden-offers/{offerId}
```

Early in the flow you may see `requested`, `project_created`, `plants_proposed`, `price_calculated`, or `pdf_generated`. At the end:

```json
{
  "offerId": "019e1681-7c30-76ec-81be-686e03a35458",
  "status": "completed",
  "plantProposal": ["hydrangea", "hosta", "fern"],
  "calculatedPriceCents": 310500,
  "pdfPath": "var/offers/019e1681-7c30-76ec-81be-686e03a35458.html",
  "failureReason": null
}
```

You can inspect the fake side effects:

```bash
ls -la var/offers
ls -la var/emails
cat var/offers/{offerId}.html
cat var/emails/{offerId}.log
```

And you can inspect the database state:

```bash
docker compose exec database psql -U app -d app -c \
  "select id, status, plant_proposal, calculated_price_cents, pdf_path from garden_offer order by created_at desc limit 5;"

docker compose exec database psql -U app -d app -c \
  "select offer_id, status, current_step, retry_count, failure_reason from garden_offer_saga order by created_at desc limit 5;"

docker compose exec database psql -U app -d app -c \
  "select topic, message_key, status, attempts from outbox_message order by created_at desc limit 10;"

docker compose exec database psql -U app -d app -c \
  "select event_id, consumer_group, processed_at from processed_kafka_message order by processed_at desc limit 10;"
```

If a worker throws, the consumer publishes a failure event. The saga then makes an explicit decision:

- PDF failure: mark the offer `failed`.
- Email failure: mark the offer `ready_but_not_sent`, because the offer exists but was not delivered.
- Unknown failure: publish to `garden.dead_letter`.

That is the whole little asynchronous dance: API writes intent, outbox reliably publishes it, Kafka routes it by offer id, consumer groups divide work, the saga chooses the next step, workers do small deterministic jobs, and idempotency keeps duplicate Kafka deliveries from double-processing the same event.

## Event Envelope

All Kafka messages use:

```json
{
  "eventId": "uuid",
  "eventName": "GardenOfferRequested",
  "aggregateId": "offer-uuid",
  "correlationId": "offer-uuid",
  "causationId": null,
  "occurredAt": "2026-05-11T10:00:00+02:00",
  "payload": {}
}
```

The Kafka message key is always `aggregateId`, which is the offer id. With Kafka partitioning, this keeps all events for a single offer ordered inside the same partition.

## Saga Flow

`GardenOfferSagaProcessManager` consumes domain events and publishes the next command request:

1. `GardenOfferRequested` -> `CreateGardenProjectCommand`
2. `GardenProjectCreated` -> `ProposePlantsCommand`
3. `PlantsProposed` -> `CalculatePriceCommand`
4. `PriceCalculated` -> `GenerateOfferPdfCommand`
5. `OfferPdfGenerated` -> `SendOfferEmailCommand`
6. `OfferEmailSent` -> mark completed and publish `GardenOfferCompleted`

Failure handling:

- PDF failure marks the offer `failed`.
- Email failure marks the offer `ready_but_not_sent`.
- Unknown failures go to `garden.dead_letter`.
- Saga retry count is recorded; outbox publishing retries up to 3 times before dead-lettering.

## Fake Business Logic

- Plant proposals are deterministic from sun exposure.
- Pricing is `gardenAreaM2 * 12000 + plantCount * 3500`.
- PDF generation writes `var/offers/{offerId}.html`.
- Email sending writes `var/emails/{offerId}.log`.

Replace those with real AI/PDF/email providers in production, behind the existing handlers.

## Hardening Included

- `outbox_message` stores produced events before Kafka publication.
- `app:kafka:outbox:publish` publishes pending outbox rows and retries failed publishes.
- `processed_kafka_message` prevents duplicate handling per `eventId` and consumer group.
- `garden.dead_letter` receives consumer exceptions and exhausted outbox messages.

## Tests

```bash
php bin/phpunit
```

Covered:

- Event envelope serialization
- Saga request transition
- Saga plant-pricing transition
- Saga completion
- Email failure status
- Kafka publisher key selection

## Limitations

- The outbox is deliberately small and polling-based.
- There is no distributed tracing backend.
- There is no schema registry.
- Consumer retry policy is minimal.
- No real PDF/email integrations are included.
- No auth, rate limiting, or public API hardening.
