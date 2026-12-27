<?php

namespace Tests\Feature;

use Tests\TestCase;

class MultiModelAnalysisPageTest extends TestCase
{
    public function test_page_explains_the_program_and_links_to_its_repository(): void
    {
        $response = $this->get('/multi-model-analysis');

        $response->assertOk();
        $response->assertSee('Как взаимодействуют аналитики и аудитор');
        $response->assertSee('href="https://github.com/delfinn55/multi-model-analysis"', false);
    }

    public function test_header_menu_links_to_the_page_from_the_home_page(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('href="'.route('multi-model-analysis').'"', false);
    }
}
