<?php

namespace Tests\Feature\Components;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ModalResponsiveTest extends TestCase
{
    public function test_modal_generico_se_renderiza_sobre_body_y_por_encima_del_header(): void
    {
        $html = Blade::render('<x-modal show="abierto" title="Detalle">Contenido</x-modal>');

        $this->assertModalCubreLaInterfaz($html);
    }

    public function test_modal_de_formulario_comparte_el_mismo_contrato_responsive(): void
    {
        $html = Blade::render('<x-modal-form show="abierto" title="Formulario">Contenido</x-modal-form>');

        $this->assertModalCubreLaInterfaz($html);
    }

    private function assertModalCubreLaInterfaz(string $html): void
    {
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        $xpath = new \DOMXPath($document);

        $overlay = $xpath->query('//*[@role="dialog" and @aria-modal="true"]')->item(0);

        $this->assertNotNull($overlay, 'El componente debe exponer un diálogo modal accesible.');
        $this->assertSame('template', $overlay->parentNode?->nodeName);
        $this->assertSame('body', $overlay->parentNode?->attributes?->getNamedItem('x-teleport')?->nodeValue);

        $classes = preg_split('/\s+/', trim($overlay->attributes->getNamedItem('class')->nodeValue));
        $this->assertContains('fixed', $classes);
        $this->assertContains('inset-0', $classes);
        $this->assertContains('items-center', $classes);
        $this->assertContains('justify-center', $classes);
        $this->assertContains('z-[100]', $classes);
    }
}
