# Architecture And Patterns

This document explains how GardenOfferSaga is shaped, which patterns are being demonstrated, and where the MVP should grow before anyone lets it near real customers, money, or plants with opinions.

## Architectural Intent

The app is intentionally small, but it uses production-shaped boundaries:

- `GardenOffer/Domain` owns business state and immutable integration events.
- `GardenOffer/Application` owns use cases, handlers, repository ports, and the saga/process manager.
- `GardenOffer/Infrastructure` owns Symfony controllers, console consumers, EasyAdmin, Doctrine repositories, and local fake adapters.
- `Shared/Domain` owns cross-cutting message contracts.
- `Shared/Application` owns the event publisher port.
- `Shared/Infrastructure/Kafka` owns Kafka serialization, production, consumption, outbox, idempotency, and dead-letter plumbing.

The main rule is simple: the domain and application layers can talk in business language, while Kafka, Doctrine, Symfony, and the filesystem stay at the edges.

## C4 Context

```mermaid
C4Context
    title GardenOfferSaga - System Context

    Person(customer, "Customer or Admin", "Requests a garden offer and checks status")
    System(garden, "GardenOfferSaga", "Symfony MVP that coordinates asynchronous garden offer generation")
    System_Ext(kafkaUi, "Kafka UI", "Inspects topics, partitions, messages, and consumer groups")
    System_Ext(dbClient, "Database Client", "PhpStorm, DBeaver, TablePlus, or psql")

    Rel(customer, garden, "Creates and views offers", "HTTP / EasyAdmin")
    Rel(garden, kafkaUi, "Exposes Kafka state through", "Kafka broker")
    Rel(dbClient, garden, "Reads database state from", "PostgreSQL")
```

## C4 Container View

```mermaid
C4Container
    title GardenOfferSaga - Containers

    Person(user, "User", "Uses API or no-password MVP admin")

    System_Boundary(app, "GardenOfferSaga") {
        Container(api, "Symfony API and EasyAdmin", "PHP 8.3 / Symfony 7", "Creates offers, exposes status, and provides MVP admin screens")
        Container(sagaConsumer, "Saga Consumer", "Symfony Console", "Consumes business events and decides the next step")
        Container(workerConsumers, "Worker Consumers", "Symfony Console", "Project, plant, pricing, PDF, and email workers")
        Container(outboxPublisher, "Outbox Publisher", "Symfony Console", "Publishes pending outbox rows to Kafka")
        ContainerDb(postgres, "PostgreSQL", "PostgreSQL 16", "Offers, saga state, outbox, and processed message ids")
        Container(kafka, "Kafka", "Apache Kafka in KRaft mode", "Distributed event log with keyed ordering")
        Container(kafkaUi, "Kafka UI", "Web UI", "Local topic and consumer-group inspection")
    }

    Rel(user, api, "Creates and views offers", "HTTP")
    Rel(api, postgres, "Writes offer, saga, outbox rows", "Doctrine ORM")
    Rel(outboxPublisher, postgres, "Polls pending outbox rows", "Doctrine ORM")
    Rel(outboxPublisher, kafka, "Publishes events with offerId key", "php-rdkafka")
    Rel(sagaConsumer, kafka, "Consumes events", "consumer group: garden-offer-saga")
    Rel(sagaConsumer, postgres, "Updates saga and offer state", "Doctrine ORM")
    Rel(sagaConsumer, postgres, "Queues next command in outbox", "Doctrine ORM")
    Rel(workerConsumers, kafka, "Consume requested work and publish result events", "consumer groups")
    Rel(workerConsumers, postgres, "Update offer state and queue events", "Doctrine ORM")
    Rel(kafkaUi, kafka, "Reads broker metadata and messages", "Kafka protocol")
```

## Component View

```mermaid
flowchart LR
    subgraph HTTP["HTTP / Admin"]
        ApiController["RequestGardenOfferController"]
        AdminController["EasyAdmin Controllers"]
    end

    subgraph Application["GardenOffer Application"]
        RequestHandler["RequestGardenOfferHandler"]
        Saga["GardenOfferSagaProcessManager"]
        Workers["Use-case Handlers"]
        RepoPorts["Repository Interfaces"]
        EventPort["EventPublisherInterface"]
    end

    subgraph Domain["GardenOffer Domain"]
        Offer["GardenOffer"]
        SagaEntity["GardenOfferSaga"]
        Events["Immutable Events"]
        Enums["Status and Step Enums"]
    end

    subgraph Infrastructure["Infrastructure"]
        DoctrineRepos["Doctrine Repositories"]
        Outbox["OutboxEventPublisher"]
        KafkaPublisher["RdKafkaProducerClient"]
        KafkaConsumer["KafkaEventConsumer"]
        Serializer["KafkaMessageSerializer"]
        FakeFiles["Fake PDF and Email Files"]
    end

    ApiController --> RequestHandler
    AdminController --> RequestHandler
    RequestHandler --> Offer
    RequestHandler --> SagaEntity
    RequestHandler --> EventPort
    Saga --> RepoPorts
    Saga --> EventPort
    Workers --> RepoPorts
    Workers --> EventPort
    EventPort --> Outbox
    Outbox --> Serializer
    KafkaConsumer --> Serializer
    KafkaPublisher --> Kafka["Kafka"]
    DoctrineRepos --> Postgres["PostgreSQL"]
    Workers --> FakeFiles
```

## End-To-End Sequence

```mermaid
sequenceDiagram
    autonumber
    actor U as User/Admin
    participant API as Symfony API
    participant DB as PostgreSQL
    participant Outbox as Outbox Publisher
    participant K as Kafka
    participant Saga as Saga Consumer
    participant Project as Project Worker
    participant Plants as Plant Worker
    participant Pricing as Pricing Worker
    participant Pdf as PDF Worker
    participant Email as Email Worker

    U->>API: POST /api/garden-offers
    API->>DB: insert garden_offer + garden_offer_saga
    API->>DB: insert GardenOfferRequested into outbox_message
    API-->>U: 202-ish response: offerId + requested

    loop every second
        Outbox->>DB: select pending outbox rows
        Outbox->>K: publish event with key = offerId
        Outbox->>DB: mark outbox row published
    end

    K-->>Saga: GardenOfferRequested
    Saga->>DB: move saga to project_creation
    Saga->>DB: queue CreateGardenProjectCommand

    K-->>Project: CreateGardenProjectCommand
    Project->>DB: mark offer project_created
    Project->>DB: queue GardenProjectCreated

    K-->>Saga: GardenProjectCreated
    Saga->>DB: queue ProposePlantsCommand

    K-->>Plants: ProposePlantsCommand
    Plants->>DB: save plantProposal
    Plants->>DB: queue PlantsProposed

    K-->>Saga: PlantsProposed
    Saga->>DB: queue CalculatePriceCommand

    K-->>Pricing: CalculatePriceCommand
    Pricing->>DB: save calculatedPriceCents
    Pricing->>DB: queue PriceCalculated

    K-->>Saga: PriceCalculated
    Saga->>DB: queue GenerateOfferPdfCommand

    K-->>Pdf: GenerateOfferPdfCommand
    Pdf->>DB: save pdfPath
    Pdf->>DB: queue OfferPdfGenerated

    K-->>Saga: OfferPdfGenerated
    Saga->>DB: queue SendOfferEmailCommand

    K-->>Email: SendOfferEmailCommand
    Email->>DB: mark email_sent
    Email->>DB: queue OfferEmailSent

    K-->>Saga: OfferEmailSent
    Saga->>DB: mark offer and saga completed
    Saga->>DB: queue GardenOfferCompleted
```

## Offer State Machine

```mermaid
stateDiagram-v2
    [*] --> requested
    requested --> project_created: GardenProjectCreated
    project_created --> plants_proposed: PlantsProposed
    plants_proposed --> price_calculated: PriceCalculated
    price_calculated --> pdf_generated: OfferPdfGenerated
    pdf_generated --> email_sent: OfferEmailSent
    email_sent --> completed: Saga completes offer

    price_calculated --> failed: PDF OfferStepFailed
    pdf_generated --> ready_but_not_sent: Email OfferStepFailed
    requested --> failed: Unknown failure
    project_created --> failed: Unknown failure
    plants_proposed --> failed: Unknown failure

    completed --> [*]
    failed --> [*]
    ready_but_not_sent --> [*]
```

## Topic Flow

```mermaid
flowchart TD
    requested["garden.offer.requested"] --> saga["garden-offer-saga group"]
    saga --> createRequested["garden.project.create_requested"]
    createRequested --> projectGroup["project-workers group"]
    projectGroup --> projectCreated["garden.project.created"]
    projectCreated --> saga
    saga --> plantsRequested["garden.plants.propose_requested"]
    plantsRequested --> plantsGroup["plant-proposal-workers group"]
    plantsGroup --> plantsProposed["garden.plants.proposed"]
    plantsProposed --> saga
    saga --> priceRequested["garden.price.calculate_requested"]
    priceRequested --> pricingGroup["pricing-workers group"]
    pricingGroup --> priceCalculated["garden.price.calculated"]
    priceCalculated --> saga
    saga --> pdfRequested["garden.offer_pdf.generate_requested"]
    pdfRequested --> pdfGroup["pdf-workers group"]
    pdfGroup --> pdfGenerated["garden.offer_pdf.generated"]
    pdfGenerated --> saga
    saga --> emailRequested["garden.email.send_requested"]
    emailRequested --> emailGroup["email-workers group"]
    emailGroup --> emailSent["garden.email.sent"]
    emailSent --> saga
    saga --> completed["garden.offer.completed"]

    pdfGroup -. failure .-> failed["garden.offer.failed"]
    emailGroup -. failure .-> failed
    failed --> saga
```

## Ordering And Consumer Groups

```mermaid
flowchart LR
    OfferA["Offer A events\nkey = offer-a-id"] --> Part1["Kafka partition 1"]
    OfferB["Offer B events\nkey = offer-b-id"] --> Part2["Kafka partition 2"]
    OfferC["Offer C events\nkey = offer-c-id"] --> Part1

    Part1 --> C1["plant worker instance 1"]
    Part2 --> C2["plant worker instance 2"]

    subgraph SameGroup["Same consumer group"]
        C1
        C2
    end
```

Kafka only guarantees ordering within a partition. By using the offer id as the Kafka message key, all events for one offer are assigned to the same partition, so that single offer's lifecycle stays ordered. Different offers can still be spread across partitions and processed concurrently.

Consumer groups are how workers scale horizontally. If two plant workers use `plant-proposal-workers`, Kafka assigns partitions across them. If a completely different service uses a different group id, it gets its own copy of the topic stream.

## Outbox Pattern

```mermaid
sequenceDiagram
    autonumber
    participant Handler as Application Handler
    participant DB as PostgreSQL
    participant Outbox as Outbox Publisher
    participant Kafka as Kafka
    participant DLQ as garden.dead_letter

    Handler->>DB: commit business state and outbox row together
    Outbox->>DB: read pending outbox_message rows
    Outbox->>Kafka: publish payload with message_key = offerId
    alt publish succeeds
        Outbox->>DB: mark row published
    else publish fails
        Outbox->>DB: increment attempts and keep pending
    else max attempts exceeded
        Outbox->>DB: mark dead_lettered
        Outbox->>DLQ: publish failure context
    end
```

The outbox protects the system from the classic "database commit succeeded but Kafka publish failed" problem. A use case writes business state and the event into the same database transaction boundary. A separate publisher later sends that event to Kafka. This MVP uses a polling command, which is easy to understand and good enough locally.

## Idempotent Consumer Pattern

```mermaid
sequenceDiagram
    autonumber
    participant Consumer as KafkaEventConsumer
    participant Store as processed_kafka_message
    participant Handler as Business Handler
    participant Kafka as Kafka
    participant DLQ as garden.dead_letter

    Consumer->>Store: has eventId + consumerGroup been processed?
    alt already processed
        Consumer->>Kafka: commit offset
    else new message
        Consumer->>Handler: handle event
        alt handler succeeds
            Consumer->>Store: insert eventId + consumerGroup
            Consumer->>Kafka: commit offset
        else handler throws
            Consumer->>DLQ: publish original payload and error context
            Consumer->>Kafka: commit offset
        end
    end
```

Kafka can deliver a message more than once. The `processed_kafka_message` table gives each consumer group a memory of handled event ids. That makes duplicate delivery boring instead of expensive.

## Data Model

```mermaid
erDiagram
    GARDEN_OFFER {
        uuid id PK
        string customer_email
        int garden_area_m2
        string sun_exposure
        string soil_type
        string style
        string status
        json plant_proposal
        int calculated_price_cents
        string pdf_path
        text failure_reason
        datetime created_at
        datetime updated_at
        datetime completed_at
    }

    GARDEN_OFFER_SAGA {
        uuid id PK
        uuid offer_id
        string status
        string current_step
        string correlation_id
        string last_event_id
        int retry_count
        text failure_reason
        datetime created_at
        datetime updated_at
        datetime completed_at
    }

    OUTBOX_MESSAGE {
        uuid id PK
        string event_id UK
        string topic
        string message_key
        text payload
        json headers
        string status
        int attempts
        text last_error
        datetime created_at
        datetime published_at
    }

    PROCESSED_KAFKA_MESSAGE {
        uuid id PK
        string event_id
        string consumer_group
        datetime processed_at
    }

    GARDEN_OFFER ||--o| GARDEN_OFFER_SAGA : "offer_id"
```

## Deployment View

```mermaid
flowchart TB
    subgraph LocalDocker["Local Docker Compose"]
        App["app\nPHP 8.3 + Symfony\nport 8801"]
        DB["database\nPostgreSQL 16\nport 5432"]
        Kafka["kafka\nApache Kafka KRaft\nport 9092"]
        KafkaUi["kafka-ui\nport 8080"]
    end

    Browser["Browser / curl"] --> App
    PhpStorm["PhpStorm DB tool"] --> DB
    App --> DB
    App --> Kafka
    KafkaUi --> Kafka
```

The single `app` image runs different processes depending on the command: HTTP server, saga consumer, worker consumer, or outbox publisher. That keeps the MVP small while still showing the separation of runtime responsibilities.

## Pattern Notes

### Event-Driven Architecture

The API does not directly calculate plants, pricing, PDF, and email in one request. It emits intent and result events. Each step can run later, on another process, and under its own consumer group.

Why it helps:

- The HTTP request stays fast.
- Workers can scale independently.
- Failures are isolated to one step.
- Kafka UI gives a visible audit trail of what happened.

Tradeoff:

- The flow is eventually consistent. A new offer is not immediately completed.
- Debugging requires following correlation ids across topics and database rows.

### Saga / Process Manager

`GardenOfferSagaProcessManager` is the coordinator. It does not generate plants or send emails itself. It reacts to facts and asks for the next thing:

- `GardenOfferRequested` means "ask project worker to create the project."
- `PlantsProposed` means "ask pricing worker to calculate the price."
- `OfferEmailSent` means "mark the saga completed."

This is orchestration, not choreography. The workers are simple because the saga owns the flow decisions.

What to watch:

- The saga must remain small and explicit.
- It should not become a hidden business rules landfill.
- Long-term, every transition should have focused tests.

### Kafka Message Keys

Every integration event uses:

```text
Kafka key = aggregateId = offerId
```

That gives per-offer ordering. It does not globally order every offer in the system, and it should not try to. Global ordering would slow the system and create unnecessary coupling.

### Consumer Groups

Each worker type has its own group:

- `garden-offer-saga`
- `project-workers`
- `plant-proposal-workers`
- `pricing-workers`
- `pdf-workers`
- `email-workers`

One group means one logical subscriber. Multiple instances inside that group share partitions. Different groups receive independent copies of the stream.

### Retry, Failure Events, And Dead Letter

The MVP has two layers of failure handling:

- Outbox publishing retries failed Kafka publishes up to 3 attempts.
- Consumer exceptions are sent to `garden.dead_letter`.
- Business step failures are represented with `OfferStepFailed` on `garden.offer.failed`.

The saga currently records retry count and then applies the terminal business decision for the failure event. This is readable for an MVP, but it is not a full delayed retry workflow for failed business steps.

### Outbox

`OutboxEventPublisher` stores messages in `outbox_message` instead of publishing directly from request handlers or saga handlers. This makes "save state and publish event" safer because the database write and outbox write are kept together.

Current compromise:

- Polling once per second is simple.
- Production systems usually add better scheduling, locking, metrics, and alerting.

### Idempotency

`KafkaEventConsumer` checks `processed_kafka_message` by `(event_id, consumer_group)`. If Kafka delivers the same event again, the consumer commits the offset and skips the handler.

Current compromise:

- The idempotency mark is written after the handler succeeds.
- In a crash between side effects and the mark, the event can be reprocessed.
- Production handlers should make their own writes idempotent too.

## What Could Be Improved

### Reliability

- Add real delayed retries for business step failures, probably with retry topics such as `garden.retry.1m`, `garden.retry.5m`, and `garden.retry.30m`.
- Include a dead-letter replay command that can republish selected messages after a fix.
- Add optimistic locking or version columns to `garden_offer` and `garden_offer_saga`.
- Add row-level locking for outbox batches so multiple outbox publishers can run safely.
- Wrap handler state changes and outbox writes in explicit Doctrine transactions.

### Observability

- Add OpenTelemetry tracing with `correlationId`, `eventId`, and `causationId`.
- Expose counters for consumed events, produced events, failed events, retries, dead letters, and saga duration.
- Add structured log processors so every log line includes `offerId` and `correlationId` when available.
- Add a dashboard for stuck sagas and unpublished outbox rows.

### Kafka Contracts

- Add schema validation for event payloads.
- Version integration events, for example `GardenOfferRequested.v1`.
- Consider a schema registry once multiple services own producers and consumers.
- Decide retention policies per topic instead of using broker defaults.

### Security

- Add authentication to EasyAdmin before exposing it anywhere beyond local development.
- Validate API inputs more strictly and return structured validation errors.
- Protect Kafka and PostgreSQL credentials with environment-specific secrets.
- Add rate limiting to public endpoints.

### Operations

- Split long-running consumers into supervised processes.
- Add health checks for consumers, Kafka connectivity, and outbox lag.
- Use production-ready Kafka settings with replication greater than 1.
- Add graceful shutdown handling in consumers so offsets are committed predictably.

### Domain Evolution

- Replace fake plant generation with a real recommendation adapter.
- Replace fake HTML file generation with a real PDF generator.
- Replace email log files with a real mail provider.
- Add compensation paths if later steps need to undo external side effects.
- Add an explicit "resend email" use case for `ready_but_not_sent` offers.

## Reading The Code

Start here:

- `src/GardenOffer/Application/Handler/RequestGardenOfferHandler.php`
- `src/GardenOffer/Application/Saga/GardenOfferSagaProcessManager.php`
- `src/GardenOffer/Infrastructure/Console/*WorkerCommand.php`
- `src/Shared/Infrastructure/Kafka/OutboxEventPublisher.php`
- `src/Shared/Infrastructure/Kafka/PublishOutboxMessagesCommand.php`
- `src/Shared/Infrastructure/Kafka/KafkaEventConsumer.php`
- `src/Shared/Infrastructure/Kafka/KafkaMessageSerializer.php`

That path shows the whole system: request, state change, outbox, Kafka envelope, consumer, saga transition, worker result, and final completion.
