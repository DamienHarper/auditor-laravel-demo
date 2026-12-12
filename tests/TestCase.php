<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    /**
     * Asserts that the page reads the given phrases, in this order: its text without the tags, the whitespace
     * collapsed and none inside the quotes (the auditor phrases wrap the labels in elements of their own).
     */
    protected function assertPageReads(TestResponse $response, string ...$phrases): void
    {
        $text = preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $response->getContent()), ENT_QUOTES | ENT_HTML5));
        $text = str_replace(['“ ', ' ”', ' ’', ' ,', ' :'], ['“', '”', '’', ',', ':'], (string) $text);

        $offset = 0;
        foreach ($phrases as $phrase) {
            $position = mb_strpos($text, $phrase, $offset);
            $this->assertNotFalse($position, sprintf('The page does not read "%s" (after the phrases before it).', $phrase));
            $offset = $position + mb_strlen($phrase);
        }
    }
}
