<?php

namespace Tests\Feature;

use Tests\TestCase;

class IssuesPageTest extends TestCase
{
    public function test_issues_page_renders_all_verified_issues_and_priorities(): void
    {
        $response = $this->get('/issues');

        $response->assertOk();
        $response->assertSee('Проблемы и расхождения на nadoswap.com');
        $response->assertSee('Избыточная выгрузка данных в публичном API');
        $response->assertSee('Плашка AML и данные, по которым считается балл');
        $response->assertSee('«KYC обязателен» и вклад KYC в балл');
        $response->assertSee('Две модели оценки на сайте');
        $response->assertSee('Счётчики и описание TrustScore в');
        $response->assertSee('id="issue-1"', false);
        $response->assertSee('id="issue-15"', false);
        $response->assertSee('Проблемы с вёрсткой для мобильных на странице обменника');
        $response->assertSee('Несогласованная цветовая шкала в блоке «Обзор надёжности»');
        $response->assertSee('/images/issues/mobile-exchange-widget.jpg', false);
        $response->assertSee('/images/issues/mobile-trust-overview.jpg', false);
        $response->assertSee('id="issues-lightbox"', false);
    }

    public function test_header_menu_links_to_issues_page_from_home(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('href="'.route('issues').'"', false);
        $response->assertSee('Выявленные проблемы');
    }
}
