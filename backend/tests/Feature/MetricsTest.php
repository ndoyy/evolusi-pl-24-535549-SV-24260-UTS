<?php

namespace Tests\Feature;

use Tests\TestCase;

class MetricsTest extends TestCase
{
    private string $berkas;

    protected function setUp(): void
    {
        parent::setUp();

        // Berkas penghitung sementara agar test tidak saling memengaruhi
        $this->berkas = sys_get_temp_dir().'/metrics-'.uniqid().'.json';
        config(['metrics.path' => $this->berkas]);
    }

    protected function tearDown(): void
    {
        @unlink($this->berkas);

        parent::tearDown();
    }

    public function test_metrics_berformat_prometheus_dan_menghitung_permintaan(): void
    {
        $this->getJson('/api/buku')->assertStatus(401);
        $this->getJson('/api/buku')->assertStatus(401);

        $respons = $this->get('/metrics');

        $respons->assertStatus(200);
        $this->assertStringContainsString('text/plain', $respons->headers->get('Content-Type'));

        $isi = $respons->getContent();
        $this->assertStringContainsString('# TYPE http_requests_total counter', $isi);
        $this->assertStringContainsString(
            'http_requests_total{method="GET",route="/api/buku",status="401"} 2',
            $isi
        );
    }

    public function test_metrics_dan_health_tidak_dihitung_sebagai_lalu_lintas_aplikasi(): void
    {
        $this->get('/health');
        $this->get('/metrics');

        $isi = $this->get('/metrics')->getContent();

        $this->assertStringNotContainsString('route="/metrics"', $isi);
        $this->assertStringNotContainsString('route="/health"', $isi);
    }
}