<?php

namespace Tests\Unit;

use App\Support\Site;
use PHPUnit\Framework\TestCase;

class FrenchTypographyTest extends TestCase
{
    public function test_punctuation_never_starts_a_line(): void
    {
        $this->assertSame("Chez Sarah\u{00A0}: un système", Site::fr('Chez Sarah : un système'));
        $this->assertSame("Que choisir\u{202F}?", Site::fr('Que choisir ?'));
        $this->assertSame("«\u{00A0}Bonjour\u{00A0}»", Site::fr('« Bonjour »'));
        $this->assertSame('https://edenperf.com', Site::fr('https://edenperf.com'));
    }

    public function test_html_keeps_tags_and_code_untouched(): void
    {
        $html = '<p class="a :b">Note : ok</p><code>a ? b : c</code>';
        $this->assertSame("<p class=\"a :b\">Note\u{00A0}: ok</p><code>a ? b : c</code>", Site::frHtml($html));
    }

    public function test_title_is_split_on_first_colon(): void
    {
        $this->assertSame(['Restaurant Chez Sarah', 'Un système complet'], Site::splitTitle('Restaurant Chez Sarah : un système complet'));
        $this->assertSame(["Excel\u{00A0}: tableaux de bord", null], Site::splitTitle('Excel : tableaux de bord'));
    }
}
