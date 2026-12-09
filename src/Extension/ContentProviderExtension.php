<?php

namespace Smindel\Silverstripe\Rag\Extension;

use DNADesign\Elemental\Extensions\ElementalPageExtension;
use PrinsFrank\PdfParser\PdfParser;
use SilverStripe\Assets\File;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Core\Extension;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\View\Parsers\ShortcodeParser;
use Smindel\Rag\Api\DocumentsGateway;
use SilverStripe\Forms\CheckboxField;
use Throwable;


class ContentProviderExtension extends Extension
{
    private static $db = [
        'doNotIngest' => 'Boolean',
        'Ingested' => 'DBDatetime',
        'IngestionStatus' => 'Text',
    ];

    public function updateFormFields($fields)
    {
        $fields->push(CheckboxField::create('doNotIngest'));
    }

    public function onAfterPublish()
    {
        $this->ingest();
    }

    public function onBeforeUnpublish()
    {
        Injector::inst()->get(DocumentsGateway::class)->delete($this->owner::class . ':' . $this->owner->ID);

        $this->owner->IngestionStatus = 'uningested ' . date('Y-m-d H:i:s');
        $this->owner->Ingested = null;
        $this->owner->write();
    }

    public function ingest()
    {
        if ($this->owner->doNotIngest) {
            $this->owner->extend('onSkipIngestion');
            echo sprintf(
                'I: skipped ingestion of %s:%d%s',
                $this->owner::class,
                $this->owner->ID,
                "\n",
            );
            return;
        }

        try {
            Injector::inst()->get(DocumentsGateway::class)->ingest([
                'id' => $this->owner::class . ':' . $this->owner->ID,
                'source' => $this->owner::class,
                'title' => $this->owner->title,
                'url' => $this->owner->Link(),
                'body' => $this->owner->ContentForRagChat,
            ]);
            $this->owner->IngestionStatus = 'ok';
        } catch (Throwable $e) {
            $this->owner->extend('onIngestionFailure', $e);
            $this->owner->IngestionStatus = $e->getMessage();
            echo sprintf(
                'E: %s when extracting content from %s:%d%s',
                $e->getMessage(),
                $this->owner::class,
                $this->owner->ID,
                "\n",
            );
        } finally {
            $this->owner->Ingested = date('Y-m-d H:i:s');
            $this->owner->write();
        }
    }

    public function getTitleForRagChat()
    {
        return match (true) {
            $this->owner->hasField('Title') => $this->owner->Title,
            $this->owner->hasField('Name') => $this->owner->Name,
        };
    }

    public function getLinkForRagChat()
    {
        return match (true) {
            $this->owner->hasField('Link') => $this->owner->Link,
            $this->owner->hasMethod('Link') => $this->owner->Link(),
        };
    }

    public function getContentForRagChat()
    {
        if ($this->owner instanceof File) {
            if ($this->owner->Extension == 'pdf' && file_exists($path = ASSETS_PATH . '/' . $this->owner->Filename)) {
                return (new PdfParser())->parseFile($path)->getMarkdown();
            }
        }

        $fieldName = $this->owner instanceof SiteTree
            ? 'Content'
            : array_search('HTMLText', $fields = $this->owner::config()->db);

        if ($fieldName) {
            return trim(
                strip_tags(
                    ShortcodeParser::get_active()->parse(
                        (string)$this->owner->$fieldName
                            . ($this->owner::has_extension(ElementalPageExtension::class) ? "\r\n" . $this->owner->ElementalArea()->forTemplate() : '')
                    )
                )
            );
        }
    }
}
