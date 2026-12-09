<?php

namespace Smindel\Silverstripe\Rag\Extension;

use PDO;
use SilverStripe\Core\Extension;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\PolyExecution\PolyOutput;
use Smindel\Rag\Embedding\EmbedderInterface;
use Smindel\Rag\Embedding\LiteLlmEmbedder;

class VectorStoreBuild extends Extension
{
    public function onAfterBuild(PolyOutput $output, bool $populate, bool $testMode): void
    {
        self::build_rag($output);
    }

    public static function build_rag(PolyOutput $output)
    {
        $pdo = Injector::inst()->get(PDO::class);
        $dimensions = Injector::inst()->getServiceSpec(EmbedderInterface::class)['class']::DIMENSIONS;

        $definitions = [
            'documents' => <<<SQL
                CREATE TABLE IF NOT EXISTS documents (
                  id VARCHAR(191) PRIMARY KEY,
                  source VARCHAR(255) NULL,
                  title VARCHAR(512) NULL,
                  url VARCHAR(1024) NULL,
                  content_hash VARCHAR(64) NOT NULL,
                  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
                SQL,
            'chunks' => <<<SQL
                CREATE TABLE IF NOT EXISTS chunks (
                  pk BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                  id VARCHAR(191) NOT NULL UNIQUE,
                  document_id VARCHAR(191) NOT NULL,
                  heading_path VARCHAR(1024) NULL,
                  text LONGTEXT NOT NULL,
                  embedding VECTOR($dimensions) NOT NULL,
                  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  VECTOR INDEX (embedding) DISTANCE=cosine,
                  INDEX chunks_document_id_idx (document_id),
                  CONSTRAINT chunks_document_id_fk FOREIGN KEY (document_id)
                    REFERENCES documents(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
                SQL,
            'conversations' => <<<SQL
                CREATE TABLE IF NOT EXISTS conversations (
                  id VARCHAR(64) PRIMARY KEY,
                  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
                SQL,
            'conversation_turns' => <<<SQL
                CREATE TABLE IF NOT EXISTS conversation_turns (
                  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                  conversation_id VARCHAR(64) NOT NULL,
                  question LONGTEXT NOT NULL,
                  answer LONGTEXT NOT NULL,
                  created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
                  INDEX conversation_turns_conversation_id_idx (conversation_id, created_at),
                  CONSTRAINT conversation_turns_conversation_id_fk FOREIGN KEY (conversation_id)
                    REFERENCES conversations(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
                SQL,
        ];

        foreach ($definitions as $name => $sql) {
            $pdo->exec($sql);
            $output->writeln("RAG table {$name} created");
        }
    }
}
