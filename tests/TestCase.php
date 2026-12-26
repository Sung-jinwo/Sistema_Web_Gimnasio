<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function configuracionDePagina(TestResponse $response): array
    {
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$response->getContent());
        $elemento = (new \DOMXPath($document))->query('//*[@data-page-config]')->item(0);
        $this->assertNotNull($elemento, 'La página debe exponer su configuración inicial.');

        return json_decode($elemento->getAttribute('data-page-config'), true, flags: JSON_THROW_ON_ERROR);
    }
}
