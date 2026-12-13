<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // the access log of the audit viewer is kept in memory (see accessLog()), not in storage/logs
        config(['logging.channels.auditor' => ['driver' => 'monolog', 'handler' => TestHandler::class]]);
    }

    /**
     * The lines of the access log of the audit viewer written so far.
     *
     * @return list<LogRecord>
     */
    protected function accessLog(): array
    {
        $handler = $this->app['log']->channel('auditor')->getLogger()->getHandlers()[0];
        $this->assertInstanceOf(TestHandler::class, $handler);

        return $handler->getRecords();
    }

    /**
     * Asserts that the page reads the given phrases, in this order: its text without the tags, the whitespace
     * collapsed and none inside the quotes (the auditor phrases wrap the labels in elements of their own).
     */
    protected function assertPageReads(TestResponse $response, string ...$phrases): void
    {
        $text = $this->pageText($response);

        $offset = 0;
        foreach ($phrases as $phrase) {
            $position = mb_strpos($text, $phrase, $offset);
            $this->assertNotFalse($position, sprintf('The page does not read "%s" (after the phrases before it).', $phrase));
            $offset = $position + mb_strlen($phrase);
        }
    }

    /**
     * Asserts that the page reads none of the given phrases, read as assertPageReads() reads them.
     */
    protected function assertPageDoesNotRead(TestResponse $response, string ...$phrases): void
    {
        $text = $this->pageText($response);
        foreach ($phrases as $phrase) {
            $this->assertStringNotContainsString($phrase, $text);
        }
    }

    private function pageText(TestResponse $response): string
    {
        $text = preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $response->getContent()), ENT_QUOTES | ENT_HTML5));

        return str_replace(['“ ', ' ”', ' ’', ' ,', ' :'], ['“', '”', '’', ',', ':'], (string) $text);
    }
}
