<?php

namespace Smindel\Silverstripe\Rag\Task;

use PDO;
use SilverStripe\Assets\File;
use SilverStripe\Core\ClassInfo;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Dev\BuildTask;
use SilverStripe\ORM\DataObject;
use SilverStripe\PolyExecution\PolyOutput;
use Smindel\Silverstripe\Rag\Extension\ContentProviderExtension;
use Smindel\Silverstripe\Rag\Extension\VectorStoreBuild;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;

class Reingester extends BuildTask
{
    protected static string $commandName = 'RagReingester';

    protected string $title = 'Flush vector store and reingest pages';

    protected static string $description = 'Removes all documents, chunks and conversations. Then re-ingests the entire site.';

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        // $this->purgeVectors($output);
        $this->ingestContent($output);

        return Command::SUCCESS;
    }

    protected function ingestContent(PolyOutput $output)
    {
        // File::get()->byID(3094)->ingest();
        foreach (ClassInfo::subclassesFor(DataObject::class) as $className) {
            if (in_array(ContentProviderExtension::class, (array) Config::inst()->get($className, 'extensions', Config::UNINHERITED))) {
                if ($className == File::class) continue;
                $queue = $className::get()->filter([
                    'doNotIngest:not' => 1,
                    // 'IngestionStatus:not' => 'ok',
                ]);

                $count = $queue->count();
                foreach ($queue as $i => $contentProvider) {
                    $output->writeln("{$i} / {$count}: {$contentProvider->ID}");
                    $contentProvider->ingest();
                }
                $output->writeln("{$i} $className(s) ingested");
            }
        }
    }

    protected function purgeVectors(PolyOutput $output)
    {
        $pdo = Injector::inst()->get(PDO::class);
        $tables = ['chunks', 'documents', 'conversation_turns', 'conversations'];

        foreach ($tables as $table) {
            $pdo->exec("DROP TABLE IF EXISTS `{$table}`;");
            $output->writeln("RAG table {$table} dropped");
        }

        VectorStoreBuild::build_rag($output);
    }
}
