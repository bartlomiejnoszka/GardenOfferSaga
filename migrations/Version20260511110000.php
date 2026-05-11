<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260511110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create garden offer and saga tables.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE garden_offer (id UUID NOT NULL, customer_email VARCHAR(255) NOT NULL, garden_area_m2 INT NOT NULL, sun_exposure VARCHAR(50) NOT NULL, soil_type VARCHAR(50) NOT NULL, style VARCHAR(80) NOT NULL, status VARCHAR(255) NOT NULL, plant_proposal JSON DEFAULT NULL, calculated_price_cents INT DEFAULT NULL, pdf_path VARCHAR(500) DEFAULT NULL, failure_reason TEXT DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, completed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE TABLE garden_offer_saga (id UUID NOT NULL, offer_id UUID NOT NULL, status VARCHAR(50) NOT NULL, current_step VARCHAR(80) NOT NULL, correlation_id VARCHAR(100) NOT NULL, last_event_id VARCHAR(100) DEFAULT NULL, retry_count INT NOT NULL, failure_reason TEXT DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, completed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_garden_offer_saga_offer_id ON garden_offer_saga (offer_id)');
        $this->addSql('CREATE TABLE outbox_message (id UUID NOT NULL, event_id VARCHAR(100) NOT NULL, topic VARCHAR(255) NOT NULL, message_key VARCHAR(100) NOT NULL, payload TEXT NOT NULL, headers JSON NOT NULL, status VARCHAR(30) NOT NULL, attempts INT NOT NULL, last_error TEXT DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, published_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_43D25F5A71F7E88B ON outbox_message (event_id)');
        $this->addSql('CREATE INDEX idx_outbox_message_status_created ON outbox_message (status, created_at)');
        $this->addSql('CREATE TABLE processed_kafka_message (id UUID NOT NULL, event_id VARCHAR(100) NOT NULL, consumer_group VARCHAR(100) NOT NULL, processed_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_processed_kafka_message ON processed_kafka_message (event_id, consumer_group)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE processed_kafka_message');
        $this->addSql('DROP TABLE outbox_message');
        $this->addSql('DROP TABLE garden_offer_saga');
        $this->addSql('DROP TABLE garden_offer');
    }
}
