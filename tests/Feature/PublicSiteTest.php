<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    public function test_public_pages_render_in_spanish(): void
    {
        foreach (['/', '/estudios', '/el-evangelio', '/alabanzas', '/nosotros'] as $url) {
            $this->get($url)->assertOk()->assertSee('<html lang="es">', false);
        }
    }

    public function test_all_studies_are_accessible_and_unknown_studies_return_404(): void
    {
        foreach (config('content') as $slug => $study) {
            $this->get('/estudios/'.$slug)->assertOk()->assertSee($study['title']);
        }
        $this->get('/estudios/no-existe')->assertNotFound();
    }

    public function test_search_filters_studies_and_handles_no_results(): void
    {
        $this->get('/estudios?q=GRACIA')->assertOk()
            ->assertSee('La salvación por gracia')->assertDontSee('¿Quién es Jesucristo?');
        $this->get('/estudios?q=zzzzzz')->assertOk()->assertSee('No encontramos estudios');
        $this->get('/estudios?q=%3Cscript%3Ealert(1)%3C%2Fscript%3E')
            ->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }
}
