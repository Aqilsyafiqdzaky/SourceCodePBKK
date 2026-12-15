<?php

namespace Tests\Feature;

use Tests\TestCase;

class HaloTest extends TestCase
{
    public function test_halaman_utama_menampilkan_hello_world(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('hello')
            ->assertSee('<h1>Hello World!</h1>', false);
    }

    public function test_halo_mengembalikan_teks_dari_closure(): void
    {
        $this->get('/halo')
            ->assertOk()
            ->assertContent('Halo, bro');
    }

    public function test_halo_juga_memakai_view_dengan_html_lengkap(): void
    {
        $this->get('/halo-juga')
            ->assertOk()
            ->assertViewIs('site.halo_juga')
            ->assertSee('halo juga, bro')
            ->assertSee('<html', false)
            ->assertSee('</body>', false);
    }

    public function test_halo_nama_meneruskan_parameter_ke_view(): void
    {
        $this->get('/halo/Aqil')
            ->assertOk()
            ->assertViewIs('site.halo_nama')
            ->assertViewHas('nama', 'Aqil')
            ->assertSee('Halo, Aqil!');
    }

    public function test_tag_html_di_parameter_di_escape(): void
    {
        $this->get('/halo/' . rawurlencode('<img src=x onerror=alert(1)>'))
            ->assertOk()
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<img src=x', false);
    }

    public function test_url_yang_tidak_terdaftar_menghasilkan_404(): void
    {
        $this->get('/tidak-ada')->assertNotFound();
    }
}